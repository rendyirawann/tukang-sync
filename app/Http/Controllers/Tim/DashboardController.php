<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tim;

use App\Enums\StatusKegiatan;
use App\Enums\StatusKontrak;
use App\Enums\StatusShopDrawing;
use App\Models\BahanBakuItem;
use App\Models\Kegiatan;
use App\Models\Kontrak;
use App\Models\LogHarian;
use App\Models\Pekerjaan;
use App\Models\ShopDrawing;
use App\Models\User;
use App\Services\Tim\NotifikasiTim;
use App\Support\Izin;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends TimController
{
    private const HARI_LAPANGAN = 14;

    private const BULAN_BELANJA = 6;

    public function index(NotifikasiTim $notifikasi): View
    {
        $user = request()->user();

        $perStatus = Kegiatan::query()->selectRaw('status, COUNT(*) AS jml')->groupBy('status')->pluck('jml', 'status');

        $rab = Pekerjaan::query()->whereHas('kegiatan')->selectRaw('kegiatan_id, SUM(total) AS total, SUM(total * progres) AS bobot')
            ->groupBy('kegiatan_id')->get()->keyBy('kegiatan_id');

        $totalRab = (int) $rab->sum('total');
        $belanja = $this->belanjaBulanan();
        $lapangan = $this->tenagaHarian();

        return view('tim.dashboard', [
            'tim' => $this->tim(),
            'user' => $user,
            'perStatus' => $perStatus,
            'jumlahProyek' => (int) $perStatus->sum(),
            'totalRab' => $totalRab,
            'progres' => $totalRab > 0 ? round($rab->sum(fn ($r) => $r->getAttribute('bobot')) / $totalRab, 1) : 0,
            'belanja' => $belanja,
            'lapangan' => $lapangan,
            'proyek' => $this->proyek($rab),
            'langkah' => $this->langkahAwal($user, $rab->isNotEmpty()),
            'gambarMenunggu' => ShopDrawing::whereHas('kegiatan')->where('status', StatusShopDrawing::Diajukan)->count(),
            'gambarRevisi' => ShopDrawing::whereHas('kegiatan')->where('status', StatusShopDrawing::Revisi)->count(),
            'kontrakDraft' => Izin::kelolaKontrak($user) ? Kontrak::whereHas('kegiatan')->where('status', StatusKontrak::Draft)->count() : 0,
            'belumLapor' => Izin::isiLogHarian($user) ? $notifikasi->proyekBelumLapor() : collect(),
            'log' => LogHarian::query()->with(['kegiatan:id,nama', 'pembuat:id,name'])->whereHas('kegiatan')
                ->latest('tanggal')->latest('id')->take(4)->get(),
        ]);
    }

    /**
     * Proyek berjalan lebih dulu, lalu yang paling baru.
     *
     * @param  Collection<int, Pekerjaan>  $rab
     * @return Collection<int, Kegiatan>
     */
    private function proyek(Collection $rab): Collection
    {
        return Kegiatan::query()
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [StatusKegiatan::Berjalan->value])
            ->latest()->take(5)->get()
            ->each(function (Kegiatan $k) use ($rab): void {
                $r = $rab->get($k->id);
                $k->setAttribute('rab_total', (int) ($r->total ?? 0));
                $k->setAttribute('rab_progres', $r && $r->total > 0 ? round($r->getAttribute('bobot') / $r->total, 1) : 0);
            });
    }

    /** @return list<array{label: string, nilai: int, tampil: string, ket: string}> */
    private function belanjaBulanan(): array
    {
        $awal = now()->startOfMonth()->subMonths(self::BULAN_BELANJA - 1);

        $jumlah = BahanBakuItem::query()->whereHas('kegiatan')
            ->where('tanggal_beli', '>=', $awal->toDateString())
            ->selectRaw('tanggal_beli, SUM(subtotal) AS jml')->groupBy('tanggal_beli')->toBase()->get()
            ->groupBy(fn ($b) => Carbon::parse($b->tanggal_beli)->format('Y-m'))
            ->map(fn (Collection $g) => (int) $g->sum('jml'));

        return collect(range(0, self::BULAN_BELANJA - 1))->map(function (int $i) use ($awal, $jumlah): array {
            $bulan = $awal->copy()->addMonths($i);
            $nilai = $jumlah->get($bulan->format('Y-m'), 0);

            return [
                'label' => $bulan->translatedFormat('M'), 'nilai' => $nilai,
                'tampil' => Rupiah::format($nilai), 'ket' => $bulan->translatedFormat('F Y'),
            ];
        })->all();
    }

    /** @return list<array{label: string, nilai: int, tampil: string, ket: string}> */
    private function tenagaHarian(): array
    {
        $awal = now()->startOfDay()->subDays(self::HARI_LAPANGAN - 1);

        $jumlah = LogHarian::query()->whereHas('kegiatan')
            ->whereDate('tanggal', '>=', $awal->toDateString())
            ->selectRaw('tanggal, SUM(COALESCE(jumlah_pekerja, 0)) AS jml')->groupBy('tanggal')->toBase()->get()
            ->mapWithKeys(fn ($l) => [Carbon::parse($l->tanggal)->toDateString() => (int) $l->jml]);

        return collect(range(0, self::HARI_LAPANGAN - 1))->map(function (int $i) use ($awal, $jumlah): array {
            $hari = $awal->copy()->addDays($i);
            $nilai = $jumlah->get($hari->toDateString());

            return [
                'label' => $hari->format('j'), 'nilai' => $nilai ?? 0,
                'tampil' => $nilai === null ? 'Tidak ada laporan' : $nilai.' orang',
                'ket' => $hari->translatedFormat('l, j M'),
            ];
        })->all();
    }

    /**
     * Panduan untuk tim baru; hilang sendiri setelah semuanya pernah dilakukan.
     *
     * @return list<array{judul: string, teks: string, beres: bool, url: string}>
     */
    private function langkahAwal(User $user, bool $adaRab): array
    {
        if (! Izin::kelolaKegiatan($user)) {
            return [];
        }

        $slug = $this->tim()->slug;
        $pertama = Kegiatan::query()->oldest('id')->first();
        $ke = fn (string $tab): string => $pertama
            ? route('tim.proyek.show', [$slug, $pertama, 'tab' => $tab])
            : route('tim.proyek.create', $slug);

        $langkah = [
            ['judul' => 'Buat proyek', 'teks' => 'Nama, lokasi, dan pemberi tugas', 'beres' => $pertama !== null, 'url' => route('tim.proyek.create', $slug)],
            ['judul' => 'Susun RAB', 'teks' => 'Volume dan harga per ruangan', 'beres' => $adaRab, 'url' => $ke('rab')],
            ['judul' => 'Isi laporan harian', 'teks' => 'Unduh hasilnya sebagai PDF', 'beres' => LogHarian::query()->exists(), 'url' => $ke('log')],
            ['judul' => 'Unggah shop drawing', 'teks' => 'Kelola revisi dan persetujuan', 'beres' => ShopDrawing::query()->exists(), 'url' => $ke('gambar')],
            ['judul' => 'Buat draft kontrak', 'teks' => 'Tersusun otomatis dari proyek', 'beres' => Kontrak::query()->exists(), 'url' => $ke('kontrak')],
        ];

        return in_array(false, array_column($langkah, 'beres'), true) ? $langkah : [];
    }
}
