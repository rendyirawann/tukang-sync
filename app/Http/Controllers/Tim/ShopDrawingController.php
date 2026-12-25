<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tim;

use App\Enums\DisiplinGambar;
use App\Enums\StatusShopDrawing;
use App\Models\Kegiatan;
use App\Models\Pekerjaan;
use App\Models\ShopDrawing;
use App\Models\ShopDrawingRevisi;
use App\Services\ShopDrawing\PengelolaShopDrawing;
use App\Support\Izin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Register shop drawing: unggah, revisi (R0, R1, …), dan persetujuan. */
class ShopDrawingController extends TimController
{
    public function __construct(private readonly PengelolaShopDrawing $pengelola) {}

    /** Semua gambar lintas proyek. */
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q'));
        $disiplin = DisiplinGambar::tryFrom((string) $request->query('disiplin'));
        $status = StatusShopDrawing::tryFrom((string) $request->query('status'));
        $proyekId = (int) $request->query('kegiatan_id');

        $gambar = ShopDrawing::query()
            ->with(['kegiatan:id,nama', 'revisiTerakhir'])
            ->whereHas('kegiatan')
            ->when($proyekId > 0, fn ($q) => $q->where('kegiatan_id', $proyekId))
            ->when($disiplin, fn ($q) => $q->where('disiplin', $disiplin))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($cari !== '', function ($q) use ($cari): void {
                $like = '%'.mb_strtolower($cari).'%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(nomor) LIKE ?', [$like])->orWhereRaw('LOWER(judul) LIKE ?', [$like]));
            })
            ->latest('updated_at')->latest('id')
            ->paginate(20)->withQueryString();

        return view('tim.gambar.index', [
            'tim' => $this->tim(),
            'gambar' => $gambar,
            'cari' => $cari,
            'disiplin' => $disiplin?->value,
            'status' => $status?->value,
            'proyekId' => $proyekId,
            'daftarProyek' => Kegiatan::query()->orderBy('nama')->get(['id', 'nama', 'kode']),
            'user' => $request->user(),
        ]);
    }

    public function create(Request $request, $tim, Kegiatan $kegiatan): View
    {
        $this->izin(Izin::unggahShopDrawing($request->user()));

        return $this->form($kegiatan, new ShopDrawing(['disiplin' => DisiplinGambar::Arsitektur]));
    }

    public function store(Request $request, $tim, Kegiatan $kegiatan): RedirectResponse
    {
        $this->izin(Izin::unggahShopDrawing($request->user()));

        $data = $this->data($request, $kegiatan);
        $berkas = $this->berkasSah($request);
        $gambar = $this->pengelola->terbitkan($kegiatan, $data, $berkas, $request->user(), $request->input('catatan'));

        return $this->ke($gambar, "Shop drawing {$gambar->nomor} (R0) diunggah dan menunggu tinjauan.");
    }

    public function show(Request $request, $tim, Kegiatan $kegiatan, ShopDrawing $shopDrawing): View
    {
        $this->milik($shopDrawing->kegiatan_id === $kegiatan->id);

        return view('tim.gambar.show', [
            'tim' => $this->tim(),
            'proyek' => $kegiatan,
            'g' => $shopDrawing->load(['revisi.pengunggah:id,name', 'revisi.peninjau:id,name', 'pekerjaan', 'pembuat:id,name']),
            'user' => $request->user(),
        ]);
    }

    public function edit(Request $request, $tim, Kegiatan $kegiatan, ShopDrawing $shopDrawing): View
    {
        $this->cek($request, $kegiatan, $shopDrawing);

        return $this->form($kegiatan, $shopDrawing);
    }

    public function update(Request $request, $tim, Kegiatan $kegiatan, ShopDrawing $shopDrawing): RedirectResponse
    {
        $this->cek($request, $kegiatan, $shopDrawing);
        $shopDrawing->update($this->data($request, $kegiatan, $shopDrawing));

        return $this->ke($shopDrawing, 'Data gambar diperbarui.');
    }

    public function revisi(Request $request, $tim, Kegiatan $kegiatan, ShopDrawing $shopDrawing): RedirectResponse
    {
        $this->izin(Izin::unggahShopDrawing($request->user()));
        $this->milik($shopDrawing->kegiatan_id === $kegiatan->id);

        $request->validate(['catatan' => ['nullable', 'string', 'max:500']]);
        $revisi = $this->pengelola->tambahRevisi($shopDrawing, $this->berkasSah($request), $request->user(), $request->input('catatan'));

        return $this->ke($shopDrawing, "Revisi {$revisi->label()} diunggah dan menunggu tinjauan.");
    }

    public function tinjau(Request $request, $tim, Kegiatan $kegiatan, ShopDrawing $shopDrawing): RedirectResponse
    {
        $this->izin(Izin::tinjauShopDrawing($request->user()));
        $this->milik($shopDrawing->kegiatan_id === $kegiatan->id);

        $data = $request->validate([
            'keputusan' => ['required', Rule::in(array_column(StatusShopDrawing::keputusan(), 'value'))],
            // Tanpa catatan, pengunggah tidak tahu apa yang harus diperbaiki.
            'catatan_tinjauan' => ['nullable', 'required_unless:keputusan,disetujui', 'string', 'max:1000'],
        ], ['catatan_tinjauan.required_unless' => 'Tulis catatan agar pembuat gambar tahu apa yang perlu diperbaiki.']);

        $revisi = $this->pengelola->tinjau($shopDrawing, StatusShopDrawing::from($data['keputusan']), $request->user(), $data['catatan_tinjauan'] ?? null);

        return $this->ke($shopDrawing, "{$shopDrawing->nomor} {$revisi->label()}: {$revisi->status->label()}.");
    }

    public function berkas(Request $request, $tim, Kegiatan $kegiatan, ShopDrawing $shopDrawing, ShopDrawingRevisi $revisi): StreamedResponse
    {
        $this->milik($shopDrawing->kegiatan_id === $kegiatan->id && $revisi->shop_drawing_id === $shopDrawing->id && $revisi->adaBerkasnya());

        $nama = $shopDrawing->nomor.'-'.$revisi->label().'.'.pathinfo($revisi->path, PATHINFO_EXTENSION);
        $disk = Storage::disk(ShopDrawingRevisi::DISK);

        // Selain PDF & gambar (mis. DWG) selalu diunduh, tidak dibuka browser.
        return $request->boolean('unduh') || ! $revisi->bisaDilihat()
            ? $disk->download($revisi->path, $nama)
            : $disk->response($revisi->path, $nama, ['Content-Type' => $revisi->mime]);
    }

    public function destroy(Request $request, $tim, Kegiatan $kegiatan, ShopDrawing $shopDrawing): RedirectResponse
    {
        $this->izin(Izin::tinjauShopDrawing($request->user()));
        $this->milik($shopDrawing->kegiatan_id === $kegiatan->id);
        $shopDrawing->delete();

        return redirect()->route('tim.proyek.show', [$this->tim()->slug, $kegiatan, 'tab' => 'gambar'])->with('success', 'Shop drawing dihapus.');
    }

    // ------------------------------------------------------------------

    /** Pengelola, atau pembuatnya sendiri. */
    private function cek(Request $request, Kegiatan $kegiatan, ShopDrawing $gambar): void
    {
        $this->milik($gambar->kegiatan_id === $kegiatan->id);
        $u = $request->user();
        $this->izin(Izin::tinjauShopDrawing($u) || (Izin::unggahShopDrawing($u) && $gambar->created_by === $u->id));
    }

    private function form(Kegiatan $kegiatan, ShopDrawing $gambar): View
    {
        return view('tim.gambar.form', [
            'tim' => $this->tim(),
            'proyek' => $kegiatan,
            'g' => $gambar,
            'nomorSaran' => collect(DisiplinGambar::cases())->mapWithKeys(
                fn (DisiplinGambar $d) => [$d->value => $this->pengelola->nomorBaru($kegiatan, $d)]
            )->all(),
            'pekerjaan' => $kegiatan->pekerjaan()->orderBy('urutan')->orderBy('id')->get(['id', 'nama']),
        ]);
    }

    /** @return array<string, mixed> */
    private function data(Request $request, Kegiatan $kegiatan, ?ShopDrawing $gambar = null): array
    {
        $data = $request->validate([
            'nomor' => ['required', 'string', 'max:60', Rule::unique('shop_drawings', 'nomor')
                ->where('kegiatan_id', $kegiatan->id)->whereNull('deleted_at')->ignore($gambar?->id)],
            'judul' => ['required', 'string', 'max:200'],
            'disiplin' => ['required', Rule::enum(DisiplinGambar::class)],
            'skala' => ['nullable', 'string', 'max:20'],
            'pekerjaan_id' => ['nullable', 'integer'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], ['nomor.unique' => 'Nomor gambar ini sudah dipakai di proyek ini. Untuk gambar yang sama, unggah sebagai revisi.'], [
            'nomor' => 'nomor gambar', 'judul' => 'judul gambar',
        ]);

        if (filled($data['pekerjaan_id'] ?? null) && Pekerjaan::find($data['pekerjaan_id'])?->kegiatan_id !== $kegiatan->id) {
            throw ValidationException::withMessages(['pekerjaan_id' => 'Item RAB tidak ditemukan di proyek ini.']);
        }

        return $data;
    }

    private function berkasSah(Request $request): UploadedFile
    {
        $request->validate([
            'berkas' => ['required', 'file', 'max:'.PengelolaShopDrawing::MAKS_KB, 'extensions:'.implode(',', array_keys(PengelolaShopDrawing::FORMAT))],
        ], [
            'berkas.required' => 'Pilih berkas gambar terlebih dahulu.',
            'berkas.max' => 'Ukuran berkas maksimal 10 MB.',
            'berkas.uploaded' => 'Berkas gagal diunggah. Ukuran maksimal 10 MB.',
            'berkas.extensions' => 'Berkas harus berupa PDF, JPG, PNG, WEBP, atau DWG.',
        ]);

        $berkas = $request->file('berkas');

        // Ekstensi mudah dipalsukan: isi berkasnya harus benar-benar cocok.
        if (! PengelolaShopDrawing::isiCocok($berkas)) {
            throw ValidationException::withMessages(['berkas' => 'Isi berkas tidak sesuai dengan jenisnya. Ekspor ulang gambar lalu unggah kembali.']);
        }

        return $berkas;
    }

    private function ke(ShopDrawing $gambar, string $pesan): RedirectResponse
    {
        return redirect()->route('tim.proyek.gambar.show', [$this->tim()->slug, $gambar->kegiatan_id, $gambar])->with('success', $pesan);
    }
}
