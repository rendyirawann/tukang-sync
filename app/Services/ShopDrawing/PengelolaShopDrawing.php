<?php

declare(strict_types=1);

namespace App\Services\ShopDrawing;

use App\Enums\DisiplinGambar;
use App\Enums\StatusShopDrawing;
use App\Models\Kegiatan;
use App\Models\ShopDrawing;
use App\Models\ShopDrawingRevisi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Alur shop drawing: terbit R0 -> ditinjau -> (revisi R1, R2, …) -> disetujui.
 *
 * Status gambar selalu mengikuti revisi TERAKHIR. Revisi baru mengembalikan
 * gambar ke "menunggu tinjauan", walau revisi sebelumnya sudah disetujui.
 */
final class PengelolaShopDrawing
{
    /** Di bawah batas unggah server produksi (12 MB). */
    public const MAKS_KB = 10240;

    /** Ekstensi => MIME hasil pembacaan ISI berkas yang diterima. */
    public const FORMAT = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'dwg' => ['image/vnd.dwg', 'image/x-dwg', 'application/acad', 'application/x-acad', 'application/x-dwg', 'application/octet-stream'],
    ];

    public static function isiCocok(UploadedFile $berkas): bool
    {
        $ekstensi = Str::lower($berkas->getClientOriginalExtension());

        if (! in_array((string) $berkas->getMimeType(), self::FORMAT[$ekstensi] ?? [], true)) {
            return false;
        }

        // DWG bisa terbaca sebagai octet-stream; pastikan tanda "AC10xx" di awal berkas.
        return $ekstensi !== 'dwg' || str_starts_with((string) file_get_contents($berkas->getRealPath(), false, null, 0, 4), 'AC');
    }

    /** @param array<string, mixed> $data */
    public function terbitkan(Kegiatan $kegiatan, array $data, UploadedFile $berkas, User $user, ?string $catatan): ShopDrawing
    {
        return $this->denganBerkas($kegiatan->id, $berkas, function (string $path) use ($kegiatan, $data, $berkas, $user, $catatan) {
            $gambar = $kegiatan->shopDrawing()->create($data + [
                'status' => StatusShopDrawing::Diajukan,
                'created_by' => $user->id,
            ]);
            $this->catatRevisi($gambar, 0, $path, $berkas, $user, $catatan);

            return $gambar;
        });
    }

    public function tambahRevisi(ShopDrawing $gambar, UploadedFile $berkas, User $user, ?string $catatan): ShopDrawingRevisi
    {
        return $this->denganBerkas($gambar->kegiatan_id, $berkas, function (string $path) use ($gambar, $berkas, $user, $catatan) {
            // Kunci baris induk supaya dua unggahan bersamaan tidak berebut nomor.
            ShopDrawing::whereKey($gambar->id)->lockForUpdate()->first();
            $nomor = (int) $gambar->revisi()->max('nomor') + 1;
            $revisi = $this->catatRevisi($gambar, $nomor, $path, $berkas, $user, $catatan);
            $gambar->update(['status' => StatusShopDrawing::Diajukan]);

            return $revisi;
        });
    }

    public function tinjau(ShopDrawing $gambar, StatusShopDrawing $keputusan, User $user, ?string $catatan): ShopDrawingRevisi
    {
        return DB::transaction(function () use ($gambar, $keputusan, $user, $catatan) {
            /** @var ShopDrawingRevisi $revisi */
            $revisi = $gambar->revisi()->firstOrFail();
            $revisi->update([
                'status' => $keputusan,
                'catatan_tinjauan' => $catatan,
                'ditinjau_oleh' => $user->id,
                'ditinjau_pada' => now(),
            ]);
            $gambar->update(['status' => $keputusan]);

            return $revisi;
        });
    }

    /** Saran nomor berikutnya, mis. SD-STR-003. */
    public function nomorBaru(Kegiatan $kegiatan, DisiplinGambar $disiplin): string
    {
        $awalan = 'SD-'.$disiplin->kode().'-';
        $urut = ShopDrawing::withTrashed()->where('kegiatan_id', $kegiatan->id)->where('nomor', 'like', $awalan.'%')->pluck('nomor')
            ->map(fn (string $n) => (int) Str::after($n, $awalan))->max() ?? 0;

        return $awalan.sprintf('%03d', $urut + 1);
    }

    /**
     * Menyimpan berkas lalu menjalankan transaksi; berkas dibuang lagi bila
     * transaksinya gagal, supaya disk tidak menyimpan berkas yatim.
     *
     * @template T
     *
     * @param  callable(string): T  $kerja
     * @return T
     */
    private function denganBerkas(int $kegiatanId, UploadedFile $berkas, callable $kerja): mixed
    {
        // Nama acak; ekstensi dari daftar putih, bukan tebakan MIME.
        $nama = Str::random(40).'.'.Str::lower($berkas->getClientOriginalExtension());
        $path = $berkas->storeAs('shop-drawing/'.$kegiatanId, $nama, ShopDrawingRevisi::DISK);

        try {
            return DB::transaction(fn () => $kerja((string) $path));
        } catch (\Throwable $e) {
            Storage::disk(ShopDrawingRevisi::DISK)->delete((string) $path);

            throw $e;
        }
    }

    private function catatRevisi(ShopDrawing $gambar, int $nomor, string $path, UploadedFile $berkas, User $user, ?string $catatan): ShopDrawingRevisi
    {
        return $gambar->revisi()->create([
            'nomor' => $nomor,
            'status' => StatusShopDrawing::Diajukan,
            'path' => $path,
            'nama_asli' => Str::limit($berkas->getClientOriginalName(), 190, ''),
            'mime' => (string) $berkas->getMimeType(),
            'ukuran' => (int) $berkas->getSize(),
            'catatan' => $catatan,
            'uploaded_by' => $user->id,
        ]);
    }
}
