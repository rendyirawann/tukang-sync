<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tim;

use App\Http\Requests\Tim\LogHarianRequest;
use App\Models\Kegiatan;
use App\Models\Lampiran;
use App\Models\LogHarian;
use App\Services\Laporan\LaporanHarian;
use App\Services\Rab\RabCalculator;
use App\Support\Izin;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LogHarianController extends TimController
{
    /** Semua laporan harian lintas proyek. */
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'kegiatan_id' => ['nullable', 'integer'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $log = LogHarian::query()
            ->with(['kegiatan:id,nama,kode', 'pembuat:id,name'])
            ->withCount('foto')
            ->whereHas('kegiatan')
            ->when($filter['kegiatan_id'] ?? null, fn ($q, $id) => $q->where('kegiatan_id', $id))
            ->when($filter['dari'] ?? null, fn ($q, $t) => $q->whereDate('tanggal', '>=', $t))
            ->when($filter['sampai'] ?? null, fn ($q, $t) => $q->whereDate('tanggal', '<=', $t))
            ->latest('tanggal')->latest('id')
            ->paginate(20)->withQueryString();

        return view('tim.laporan.index', [
            'tim' => $this->tim(),
            'log' => $log,
            'filter' => $filter,
            'daftarProyek' => Kegiatan::query()->orderBy('nama')->get(['id', 'nama', 'kode']),
            'user' => $request->user(),
        ]);
    }

    public function create(Request $request, $tim, Kegiatan $kegiatan): View
    {
        $this->izin(Izin::isiLogHarian($request->user()));

        return $this->form($kegiatan, new LogHarian(['tanggal' => now(), 'jam_mulai' => '08:00', 'jam_selesai' => '17:00']));
    }

    public function store(LogHarianRequest $request, $tim, Kegiatan $kegiatan): RedirectResponse
    {
        $data = $this->data($request, $kegiatan);

        DB::transaction(function () use ($request, $kegiatan, $data): void {
            $log = $kegiatan->logHarian()->create($data + ['created_by' => $request->user()->id]);
            $this->simpanFoto($request, $kegiatan, $log);
        });

        return $this->kembali($kegiatan, 'Laporan harian disimpan.');
    }

    public function show(Request $request, $tim, Kegiatan $kegiatan, LogHarian $logHarian): View
    {
        $this->milik($logHarian->kegiatan_id === $kegiatan->id);

        return view('tim.laporan.show', [
            'tim' => $this->tim(),
            'proyek' => $kegiatan,
            'log' => $logHarian->load(['foto', 'pembuat:id,name']),
            'bolehUbah' => $this->bolehUbah($request, $logHarian),
        ]);
    }

    public function edit(Request $request, $tim, Kegiatan $kegiatan, LogHarian $logHarian): View
    {
        $this->cek($request, $kegiatan, $logHarian);

        return $this->form($kegiatan, $logHarian->load('foto'));
    }

    public function update(LogHarianRequest $request, $tim, Kegiatan $kegiatan, LogHarian $logHarian): RedirectResponse
    {
        $this->cek($request, $kegiatan, $logHarian);
        $data = $this->data($request, $kegiatan);

        DB::transaction(function () use ($request, $kegiatan, $logHarian, $data): void {
            $logHarian->update($data);
            $this->simpanFoto($request, $kegiatan, $logHarian);
        });

        return $this->kembali($kegiatan, 'Laporan harian diperbarui.');
    }

    public function destroy(Request $request, $tim, Kegiatan $kegiatan, LogHarian $logHarian): RedirectResponse
    {
        $this->cek($request, $kegiatan, $logHarian);
        $logHarian->delete();

        return $this->kembali($kegiatan, 'Laporan harian dihapus.');
    }

    /** Satu tanggal (?tanggal=) atau rentang (?dari=&sampai=), satu lembar per hari. */
    public function pdf(Request $request, LaporanHarian $laporan, $tim, Kegiatan $kegiatan): Response|RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['nullable', 'date', 'required_without:dari'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'required_with:dari', 'after_or_equal:dari'],
        ]);

        $dari = Carbon::parse($data['tanggal'] ?? $data['dari'])->startOfDay();
        $sampai = Carbon::parse($data['tanggal'] ?? $data['sampai'])->startOfDay();

        if ($dari->diffInDays($sampai) >= LaporanHarian::MAKS_HARI) {
            throw ValidationException::withMessages(['sampai' => 'Rentang laporan paling banyak '.LaporanHarian::MAKS_HARI.' hari per berkas.']);
        }

        $hari = $laporan->susun($kegiatan, $dari, $sampai);

        if ($hari->isEmpty()) {
            return $this->kembali($kegiatan, 'Belum ada laporan harian pada tanggal tersebut.', 'warning');
        }

        $pdf = Pdf::loadView('pdf.laporan-harian', [
            'proyek' => $kegiatan,
            'hari' => $hari,
            'kop' => $this->tim()->kopSurat(),
        ])->setPaper('a4', 'portrait')
            // Hanya huruf yang terpakai yang ditanam: 1,2 MB menjadi puluhan KB, ringan dikirim lewat WhatsApp.
            ->setOption('isFontSubsettingEnabled', true);

        $pdf->render();
        $kanvas = $pdf->getCanvas();
        $huruf = $pdf->getFontMetrics()->getFont('DejaVu Sans');
        $kanvas->page_text($kanvas->get_width() - 110, $kanvas->get_height() - 26, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $huruf, 7, [0.45, 0.5, 0.56]);

        $nama = sprintf('Laporan-Harian-%s-%s.pdf', Str::slug($kegiatan->nama, '-') ?: $kegiatan->id,
            $dari->equalTo($sampai) ? $dari->format('Ymd') : $dari->format('Ymd').'-'.$sampai->format('Ymd'));

        return $request->boolean('unduh') ? $pdf->download($nama) : $pdf->stream($nama);
    }

    public function foto($tim, Kegiatan $kegiatan, Lampiran $lampiran): StreamedResponse
    {
        $this->milik($this->fotoProyek($kegiatan, $lampiran) && $lampiran->adaBerkasnya());

        return Storage::disk(Lampiran::DISK)->response($lampiran->path, $lampiran->nama_asli, [
            'Content-Type' => $lampiran->mime,
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function hapusFoto(Request $request, $tim, Kegiatan $kegiatan, Lampiran $lampiran): RedirectResponse
    {
        $this->milik($this->fotoProyek($kegiatan, $lampiran));
        $log = LogHarian::findOrFail($lampiran->log_harian_id);
        $this->cek($request, $kegiatan, $log);
        $lampiran->delete();

        return redirect()->route('tim.proyek.log.edit', [$this->tim()->slug, $kegiatan, $log])->with('success', 'Foto dihapus.');
    }

    // ------------------------------------------------------------------

    private function fotoProyek(Kegiatan $kegiatan, Lampiran $lampiran): bool
    {
        return $lampiran->kegiatan_id === $kegiatan->id && $lampiran->konteks === Lampiran::KONTEKS_LOG_HARIAN;
    }

    /** Pembuat sendiri atau pengelola. */
    private function cek(Request $request, Kegiatan $kegiatan, LogHarian $log): void
    {
        $this->milik($log->kegiatan_id === $kegiatan->id);
        $this->izin($this->bolehUbah($request, $log));
    }

    private function bolehUbah(Request $request, LogHarian $log): bool
    {
        $u = $request->user();

        return Izin::isiLogHarian($u) && ($u->isPengelola() || $log->created_by === $u->id);
    }

    private function form(Kegiatan $kegiatan, LogHarian $log): View
    {
        return view('tim.laporan.form', [
            'tim' => $this->tim(),
            'proyek' => $kegiatan,
            'log' => $log,
            'pekerjaan' => $kegiatan->pekerjaan()->with(['bangunan:id,nama', 'lantai:id,nama', 'ruangan:id,nama'])
                ->orderBy('urutan')->orderBy('id')->get(),
            'progres' => app(RabCalculator::class)->ringkasan($kegiatan)['progres'],
        ]);
    }

    private function kembali(Kegiatan $k, string $pesan, string $jenis = 'success'): RedirectResponse
    {
        return redirect()->route('tim.proyek.show', [$this->tim()->slug, $k, 'tab' => 'log'])->with($jenis, $pesan);
    }

    /**
     * Baris tabel yang dibiarkan kosong dibuang, dan jumlah pekerja
     * diturunkan dari rincian tenaga kerja bila diisi.
     *
     * @return array<string, mixed>
     */
    private function data(LogHarianRequest $request, Kegiatan $kegiatan): array
    {
        $d = $request->validated();
        $nama = $kegiatan->pekerjaan()->pluck('nama', 'id');
        $angka = fn ($v): ?float => is_numeric($v) ? (float) $v : null;

        $tenaga = collect($d['tenaga_kerja'] ?? [])
            ->filter(fn ($t) => filled($t['jabatan'] ?? null) && (int) ($t['jumlah'] ?? 0) > 0)
            ->map(fn ($t) => ['jabatan' => trim($t['jabatan']), 'jumlah' => (int) $t['jumlah']])->values();

        $rincian = collect($d['rincian_pekerjaan'] ?? [])
            ->map(function ($p) use ($nama, $angka): array {
                $id = filled($p['pekerjaan_id'] ?? null) ? (int) $p['pekerjaan_id'] : null;

                if ($id !== null && ! $nama->has($id)) {
                    throw ValidationException::withMessages(['rincian_pekerjaan' => 'Item RAB tidak ditemukan di proyek ini.']);
                }

                return [
                    'pekerjaan_id' => $id,
                    'uraian' => trim((string) ($p['uraian'] ?? '')) ?: (string) $nama->get($id),
                    'volume' => $angka($p['volume'] ?? null),
                    'satuan' => $p['satuan'] ?? null,
                ];
            })->filter(fn (array $p) => $p['uraian'] !== '')->values();

        $material = collect($d['material'] ?? [])->filter(fn ($m) => filled($m['nama'] ?? null))
            ->map(fn ($m) => [
                'nama' => trim($m['nama']), 'qty' => $angka($m['qty'] ?? null),
                'satuan' => $m['satuan'] ?? null, 'keterangan' => $m['keterangan'] ?? null,
            ])->values();

        $alat = collect($d['alat'] ?? [])->filter(fn ($a) => filled($a['nama'] ?? null))
            ->map(fn ($a) => [
                'nama' => trim($a['nama']), 'jumlah' => (int) ($a['jumlah'] ?? 1) ?: 1, 'kondisi' => $a['kondisi'] ?? null,
            ])->values();

        $cuaca = array_filter($d['cuaca_rinci'] ?? []);

        return [
            'tanggal' => $d['tanggal'],
            // Aplikasi Android hanya mengenal satu cuaca per hari.
            'cuaca' => $d['cuaca'] ?? $cuaca['siang'] ?? $cuaca['pagi'] ?? $cuaca['sore'] ?? null,
            'cuaca_rinci' => $cuaca ?: null,
            'jam_mulai' => $d['jam_mulai'] ?? null,
            'jam_selesai' => $d['jam_selesai'] ?? null,
            'jumlah_pekerja' => $tenaga->isNotEmpty() ? $tenaga->sum('jumlah') : ($d['jumlah_pekerja'] ?? null),
            'tenaga_kerja' => $tenaga->all() ?: null,
            'rincian_pekerjaan' => $rincian->all() ?: null,
            'material' => $material->all() ?: null,
            'alat' => $alat->all() ?: null,
            'uraian' => $d['uraian'],
            'kendala' => $d['kendala'] ?? null,
            'tindak_lanjut' => $d['tindak_lanjut'] ?? null,
            'rencana_besok' => $d['rencana_besok'] ?? null,
            'catatan_k3' => $d['catatan_k3'] ?? null,
            'insiden_k3' => (int) ($d['insiden_k3'] ?? 0),
        ];
    }

    private function simpanFoto(LogHarianRequest $request, Kegiatan $kegiatan, LogHarian $log): void
    {
        $sisa = LogHarianRequest::MAKS_FOTO - $log->foto()->count();

        foreach (array_slice($request->file('foto', []), 0, max(0, $sisa)) as $foto) {
            $kegiatan->lampiran()->create([
                'log_harian_id' => $log->id,
                'konteks' => Lampiran::KONTEKS_LOG_HARIAN,
                'path' => $foto->store((string) $kegiatan->id, Lampiran::DISK),
                'nama_asli' => Str::limit($foto->getClientOriginalName(), 190, ''),
                'mime' => $foto->getMimeType(),
                'ukuran' => $foto->getSize(),
                'uploaded_by' => $request->user()->id,
            ]);
        }
    }
}
