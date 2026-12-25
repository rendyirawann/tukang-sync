<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tim;

use App\Enums\JenisKontrak;
use App\Enums\StatusKontrak;
use App\Http\Requests\Tim\KontrakRequest;
use App\Models\Kegiatan;
use App\Models\Kontrak;
use App\Services\Kontrak\PenyusunKontrak;
use App\Support\Izin;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Draft kontrak: dibuat otomatis dari proyek, diedit, lalu difinalkan. */
class KontrakController extends TimController
{
    public function __construct(private readonly PenyusunKontrak $penyusun) {}

    public function index(Request $request): View
    {
        $this->izin(Izin::kelolaKontrak($request->user()));

        $cari = trim((string) $request->query('q'));
        $status = StatusKontrak::tryFrom((string) $request->query('status'));

        $kontrak = Kontrak::query()
            ->with('kegiatan:id,nama,kode')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($cari !== '', function ($q) use ($cari): void {
                $like = '%'.mb_strtolower($cari).'%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(nomor) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(judul) LIKE ?', [$like])
                    ->orWhereHas('kegiatan', fn ($k) => $k->whereRaw('LOWER(nama) LIKE ?', [$like])));
            })
            ->latest('id')->paginate(15)->withQueryString();

        return view('tim.kontrak.index', [
            'tim' => $this->tim(),
            'kontrak' => $kontrak,
            'cari' => $cari,
            'status' => $status?->value,
            'daftarProyek' => Kegiatan::query()->orderBy('nama')->get(['id', 'nama', 'kode']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->izin(Izin::kelolaKontrak($request->user()));

        $data = $request->validate(['kegiatan_id' => ['required', 'integer']], [], ['kegiatan_id' => 'proyek']);
        $kontrak = $this->penyusun->buat(Kegiatan::findOrFail($data['kegiatan_id']), $this->tim(), $request->user());

        return $this->ke($kontrak, 'Draft kontrak dibuat dari data proyek. Periksa dan sesuaikan isinya.');
    }

    public function show(Request $request, $tim, Kontrak $kontrak): View
    {
        $this->izin(Izin::kelolaKontrak($request->user()));

        return view('tim.kontrak.show', [
            'tim' => $this->tim(),
            'kontrak' => $kontrak->load('kegiatan'),
            'd' => $kontrak->data,
            'kurang' => $this->penyusun->kekurangan($kontrak),
            'jenis' => JenisKontrak::opsi(),
            'dokumen' => $this->html($kontrak),
            'totalRab' => (int) $kontrak->kegiatan?->pekerjaan()->sum('total'),
            'bolehUbah' => ! $kontrak->isFinal() && ! $this->tim()->hanyaBaca(),
        ]);
    }

    public function update(KontrakRequest $request, $tim, Kontrak $kontrak): RedirectResponse
    {
        $this->pastikanDraft($kontrak);
        $kontrak->updated_by = $request->user()->id;
        $this->penyusun->terapkan($kontrak, $request->validated())->save();

        return $this->ke($kontrak, 'Kontrak disimpan.');
    }

    /** Pratinjau isi editor yang BELUM disimpan. */
    public function pratinjau(KontrakRequest $request, $tim, Kontrak $kontrak): JsonResponse
    {
        $this->pastikanDraft($kontrak);
        $this->penyusun->terapkan($kontrak, $request->validated());

        return response()->json([
            'html' => $this->html($kontrak),
            'pasal' => $kontrak->pasal,
            'kurang' => $this->penyusun->kekurangan($kontrak),
        ]);
    }

    public function pdf(Request $request, $tim, Kontrak $kontrak): Response
    {
        $this->izin(Izin::kelolaKontrak($request->user()));

        $data = $this->penyusun->dokumen($kontrak, $this->tim());
        $pdf = Pdf::loadView('pdf.kontrak', $data + ['pratinjau' => false])->setPaper('a4', 'portrait')
            ->setOption('isFontSubsettingEnabled', true);

        $pdf->render();
        $kanvas = $pdf->getCanvas();
        $huruf = $pdf->getFontMetrics()->getFont('Helvetica');
        $kanvas->page_text(71, $kanvas->get_height() - 40, $kontrak->nomor, $huruf, 8, [0.4, 0.4, 0.4]);
        $kanvas->page_text($kanvas->get_width() - 140, $kanvas->get_height() - 40, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $huruf, 8, [0.4, 0.4, 0.4]);

        return $request->boolean('unduh') ? $pdf->download($kontrak->namaBerkas()) : $pdf->stream($kontrak->namaBerkas());
    }

    public function susunUlang(Request $request, $tim, Kontrak $kontrak): RedirectResponse
    {
        $this->izin(Izin::kelolaKontrak($request->user()));
        $this->pastikanDraft($kontrak);
        $this->penyusun->susunUlang($kontrak);

        return $this->ke($kontrak, 'Semua pasal dikembalikan ke susunan otomatis.');
    }

    public function status(Request $request, $tim, Kontrak $kontrak): RedirectResponse
    {
        $this->izin(Izin::kelolaKontrak($request->user()));
        $final = $request->boolean('final');

        if (! $final) {
            $this->penyusun->bukaKembali($kontrak);

            return $this->ke($kontrak, 'Kontrak dibuka kembali sebagai draft.');
        }

        $this->pastikanDraft($kontrak);
        $kurang = $this->penyusun->kekurangan($kontrak);

        if ($kurang !== []) {
            return $this->ke($kontrak, 'Belum bisa difinalkan. Lengkapi: '.implode(', ', $kurang).'.', 'error');
        }

        $this->penyusun->finalkan($kontrak);

        return $this->ke($kontrak, 'Kontrak difinalkan dan dikunci. PDF tidak lagi bertanda DRAFT.');
    }

    public function destroy(Request $request, $tim, Kontrak $kontrak): RedirectResponse
    {
        $this->izin(Izin::kelolaKontrak($request->user()));

        if ($kontrak->isFinal()) {
            return $this->ke($kontrak, 'Kontrak final tidak bisa dihapus. Buka kembali sebagai draft lebih dulu.', 'error');
        }

        $kontrak->delete();

        return redirect()->route('tim.kontrak.index', $this->tim()->slug)->with('success', 'Draft kontrak dihapus.');
    }

    // ------------------------------------------------------------------

    private function pastikanDraft(Kontrak $kontrak): void
    {
        abort_if($kontrak->isFinal(), 409, 'Kontrak sudah final dan terkunci.');
    }

    private function html(Kontrak $kontrak): string
    {
        return view('pdf.kontrak', $this->penyusun->dokumen($kontrak, $this->tim()) + ['pratinjau' => true])->render();
    }

    private function ke(Kontrak $kontrak, string $pesan, string $jenis = 'success'): RedirectResponse
    {
        return redirect()->route('tim.kontrak.show', [$this->tim()->slug, $kontrak])->with($jenis, $pesan);
    }
}
