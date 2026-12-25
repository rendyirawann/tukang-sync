<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tim;

use App\Enums\JenisLaporan;
use App\Enums\StatusKegiatan;
use App\Models\Kegiatan;
use App\Services\Laporan\LaporanProyek;
use App\Services\Laporan\LembarLaporan;
use App\Services\Laporan\PenulisExcel;
use App\Services\Laporan\PenulisPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Ekspor laporan Proyek & RAB sebagai PDF atau Excel.
 *
 * Tanpa pembatasan peran tambahan: isinya sama dengan yang sudah bisa dilihat
 * setiap anggota tim di halaman proyek. Karena hanya membaca, ekspor juga
 * tetap jalan saat langganan habis, sehingga data pelanggan tidak tersandera.
 */
class EksporLaporanController extends TimController
{
    public function __construct(
        private readonly LaporanProyek $laporan,
        private readonly PenulisPdf $pdf,
        private readonly PenulisExcel $excel,
    ) {}

    public function proyek(Request $request, $tim, Kegiatan $kegiatan, JenisLaporan $jenis): Response|RedirectResponse
    {
        $data = $request->validate($this->aturanBentuk() + [
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);
        $tanggal = fn (string $k): ?Carbon => isset($data[$k]) ? Carbon::parse($data[$k])->startOfDay() : null;

        $lembar = $this->laporan->susun($kegiatan, $jenis, $request->user(), $tanggal('dari'), $tanggal('sampai'));
        $nama = $jenis->namaBerkas().'-'.(Str::slug($kegiatan->nama) ?: $kegiatan->id);

        return $this->kirim($request, $lembar, $nama, route('tim.proyek.show', [$this->tim()->slug, $kegiatan, 'tab' => $jenis->tab()]));
    }

    /** Rekap daftar proyek, mengikuti saringan yang sedang dipakai. */
    public function rekap(Request $request): Response|RedirectResponse
    {
        $request->validate($this->aturanBentuk());

        $cari = trim((string) $request->query('q'));
        $status = StatusKegiatan::tryFrom((string) $request->query('status'));
        $proyek = Kegiatan::query()->search($cari)->status($status?->value)->latest()->get();

        $saringan = collect([
            $status ? 'status '.mb_strtolower($status->label()) : null,
            $cari !== '' ? 'pencarian "'.$cari.'"' : null,
        ])->filter()->implode(', ');

        $lembar = $proyek->isEmpty() ? [] : [$this->laporan->rekap($proyek, $saringan === '' ? 'Semua proyek' : 'Proyek dengan '.$saringan)];

        return $this->kirim($request, $lembar, 'Rekap-Proyek', route('tim.proyek.index', $this->tim()->slug));
    }

    /** @return array<string, list<mixed>> */
    private function aturanBentuk(): array
    {
        return ['bentuk' => ['nullable', Rule::in(['pdf', 'excel'])]];
    }

    /** @param  list<LembarLaporan>  $lembar */
    private function kirim(Request $request, array $lembar, string $nama, string $kembali): Response|RedirectResponse
    {
        if ($lembar === []) {
            return redirect($kembali)->with('warning', 'Belum ada data untuk laporan ini.');
        }

        $nama .= '-'.now()->format('Ymd');
        $kop = $this->tim()->kopSurat();
        $pencetak = $request->user()->name;

        if ($request->query('bentuk') === 'excel') {
            return response($this->excel->buat($lembar, $kop, $pencetak), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$nama.'.xlsx"',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        if (array_sum(array_map(fn (LembarLaporan $l) => $l->banyakBaris(), $lembar)) > PenulisPdf::MAKS_BARIS) {
            return redirect($kembali)->with('warning', 'Datanya terlalu banyak untuk PDF. Unduh sebagai Excel, atau persempit periodenya.');
        }

        $pdf = $this->pdf->buat($lembar, $kop, $pencetak);

        return $request->boolean('unduh') ? $pdf->download($nama.'.pdf') : $pdf->stream($nama.'.pdf');
    }
}
