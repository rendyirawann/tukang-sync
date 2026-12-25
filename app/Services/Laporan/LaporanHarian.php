<?php

declare(strict_types=1);

namespace App\Services\Laporan;

use App\Models\BahanBakuItem;
use App\Models\Kegiatan;
use App\Models\Lampiran;
use App\Models\LogHarian;
use App\Support\Dokumen\FotoDokumen;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menyatukan semua catatan satu tanggal menjadi satu laporan harian.
 *
 * Dalam sehari bisa ada beberapa catatan (mandor, pengawas), sedangkan
 * dokumen yang diserahkan ke pemberi tugas satu lembar per hari. Belanja
 * bertanggal sama ikut dimuat sebagai material masuk, tanpa harganya.
 */
final class LaporanHarian
{
    public const MAKS_HARI = 31;

    private const MAKS_FOTO = 12;

    /** @return Collection<int, array<string, mixed>> satu elemen per tanggal yang ada catatannya */
    public function susun(Kegiatan $kegiatan, Carbon $dari, Carbon $sampai): Collection
    {
        $log = LogHarian::query()
            ->where('kegiatan_id', $kegiatan->id)
            ->whereBetween('tanggal', [$dari->toDateString(), $sampai->toDateString()])
            ->with(['pembuat:id,name,jabatan,peran', 'foto'])
            ->orderBy('tanggal')->orderBy('id')
            ->get()
            ->groupBy(fn (LogHarian $l) => $l->tanggal->toDateString());

        $belanja = BahanBakuItem::query()
            ->where('kegiatan_id', $kegiatan->id)
            ->whereBetween('tanggal_beli', [$dari->toDateString(), $sampai->toDateString()])
            ->orderBy('id')->get()
            ->groupBy(fn (BahanBakuItem $b) => Carbon::parse($b->tanggal_beli)->toDateString());

        return $log->map(fn (Collection $catatan, string $tanggal) => $this->hari(
            $kegiatan, Carbon::parse($tanggal), $catatan, $belanja->get($tanggal, collect()),
        ))->values();
    }

    /**
     * @param  Collection<int, LogHarian>  $catatan
     * @param  Collection<int, BahanBakuItem>  $belanja
     * @return array<string, mixed>
     */
    private function hari(Kegiatan $k, Carbon $tanggal, Collection $catatan, Collection $belanja): array
    {
        $hariKe = $k->tanggal_mulai && $tanggal->gte($k->tanggal_mulai)
            ? (int) $k->tanggal_mulai->diffInDays($tanggal) + 1
            : null;
        $durasi = $k->durasiHari();
        $tenaga = $this->tenagaKerja($catatan);

        return [
            'nomor' => 'LH/'.($k->kode ?: 'PRJ-'.$k->id).'/'.$tanggal->format('Ymd'),
            'tanggal' => $tanggal,
            'hari_ke' => $hariKe,
            'minggu_ke' => $hariKe ? (int) ceil($hariKe / 7) : null,
            'durasi' => $durasi,
            'sisa' => $hariKe && $durasi ? max(0, $durasi - $hariKe) : null,
            'progres' => $catatan->max('progres_fisik'),
            'jam' => $this->jamKerja($catatan),
            'cuaca' => $this->cuaca($catatan),
            'tenaga' => $tenaga,
            'total_tenaga' => (int) $tenaga->sum('jumlah'),
            'pekerjaan' => $catatan->flatMap(fn (LogHarian $l) => $l->rincian_pekerjaan ?? [])->values(),
            'uraian' => $this->teks($catatan, 'uraian'),
            'material' => $this->material($catatan, $belanja),
            'alat' => $catatan->flatMap(fn (LogHarian $l) => $l->alat ?? [])->values(),
            'kendala' => $this->teks($catatan, 'kendala'),
            'tindak_lanjut' => $this->teks($catatan, 'tindak_lanjut'),
            'rencana' => $this->teks($catatan, 'rencana_besok'),
            'k3' => $this->teks($catatan, 'catatan_k3'),
            'insiden' => (int) $catatan->sum('insiden_k3'),
            'foto' => $catatan->flatMap->foto->take(self::MAKS_FOTO)
                ->map(fn (Lampiran $f) => ['src' => FotoDokumen::dataUri($f), 'keterangan' => $f->keterangan])
                ->filter(fn (array $f) => $f['src'] !== null)->values(),
            'pembuat' => $catatan->pluck('pembuat')->filter()->unique('id')->values(),
        ];
    }

    /**
     * Jabatan yang sama dari beberapa catatan dijumlahkan. Catatan tanpa
     * rincian (dari aplikasi Android) tetap terhitung sebagai "Pekerja".
     *
     * @param  Collection<int, LogHarian>  $catatan
     * @return Collection<int, array{jabatan: string, jumlah: int}>
     */
    private function tenagaKerja(Collection $catatan): Collection
    {
        return $catatan
            ->flatMap(fn (LogHarian $l) => $l->tenaga_kerja
                ?: ($l->jumlah_pekerja ? [['jabatan' => 'Pekerja', 'jumlah' => $l->jumlah_pekerja]] : []))
            ->groupBy(fn (array $t) => mb_strtolower($t['jabatan']))
            ->map(fn (Collection $g) => ['jabatan' => $g->first()['jabatan'], 'jumlah' => (int) $g->sum('jumlah')])
            ->values();
    }

    /**
     * @param  Collection<int, LogHarian>  $catatan
     * @param  Collection<int, BahanBakuItem>  $belanja
     * @return Collection<int, array{nama: string, qty: ?float, satuan: ?string, keterangan: ?string}>
     */
    private function material(Collection $catatan, Collection $belanja): Collection
    {
        return $belanja->toBase()
            ->map(fn (BahanBakuItem $b) => [
                'nama' => $b->nama, 'qty' => (float) $b->qty, 'satuan' => $b->satuan, 'keterangan' => $b->toko,
            ])
            ->concat($catatan->flatMap(fn (LogHarian $l) => $l->material ?? []))
            ->values();
    }

    /**
     * @param  Collection<int, LogHarian>  $catatan
     * @return array<string, string> waktu => label cuaca
     */
    private function cuaca(Collection $catatan): array
    {
        return collect(LogHarian::WAKTU_CUACA)->mapWithKeys(function (string $label, string $waktu) use ($catatan) {
            $nilai = $catatan->map(fn (LogHarian $l) => $l->cuaca_rinci[$waktu] ?? null)->filter()->first()
                ?? $catatan->pluck('cuaca')->filter()->first();

            return [$label => LogHarian::CUACA[$nilai] ?? '-'];
        })->all();
    }

    /** @param Collection<int, LogHarian> $catatan */
    private function jamKerja(Collection $catatan): string
    {
        $mulai = $catatan->pluck('jam_mulai')->filter()->min();
        $selesai = $catatan->pluck('jam_selesai')->filter()->max();

        return $mulai || $selesai ? ($mulai ?? '…').' – '.($selesai ?? '…') : '-';
    }

    /**
     * @param  Collection<int, LogHarian>  $catatan
     * @return Collection<int, non-falsy-string>
     */
    private function teks(Collection $catatan, string $kolom): Collection
    {
        return $catatan->pluck($kolom)->map(fn ($t) => trim((string) $t))->filter()->unique()->values();
    }
}
