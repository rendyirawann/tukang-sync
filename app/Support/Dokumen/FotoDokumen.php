<?php

declare(strict_types=1);

namespace App\Support\Dokumen;

use App\Models\Lampiran;
use Illuminate\Support\Facades\Storage;

/**
 * Foto lampiran sebagai data URI JPEG berukuran kecil untuk PDF.
 *
 * Foto asli dari HP bisa 4000 px; memasukkannya apa adanya membuat PDF
 * puluhan megabita dan DomPDF kehabisan memori.
 */
final class FotoDokumen
{
    public static function dataUri(Lampiran $foto, int $lebarMaks = 720): ?string
    {
        $isi = Storage::disk(Lampiran::DISK)->get($foto->path);

        if ($isi === null || $isi === '') {
            return null;
        }

        // @: berkas rusak menghasilkan warning, cukup dilewati.
        $gambar = @imagecreatefromstring($isi);

        if ($gambar === false) {
            return null;
        }

        $gambar = self::luruskan($gambar, $isi);
        $lebar = imagesx($gambar);
        $tinggi = imagesy($gambar);
        $skala = min(1, $lebarMaks / max($lebar, $tinggi));
        $w = max(1, (int) round($lebar * $skala));
        $h = max(1, (int) round($tinggi * $skala));

        $kanvas = imagecreatetruecolor($w, $h);
        // PNG transparan akan hitam di JPEG tanpa latar putih.
        imagefill($kanvas, 0, 0, (int) imagecolorallocate($kanvas, 255, 255, 255));
        imagecopyresampled($kanvas, $gambar, 0, 0, 0, 0, $w, $h, $lebar, $tinggi);

        ob_start();
        imagejpeg($kanvas, null, 78);

        return 'data:image/jpeg;base64,'.base64_encode((string) ob_get_clean());
    }

    /** Kamera HP menyimpan arah foto di EXIF, bukan memutar pikselnya. */
    private static function luruskan(\GdImage $gambar, string $isi): \GdImage
    {
        if (! function_exists('exif_read_data') || ! str_starts_with($isi, "\xFF\xD8")) {
            return $gambar;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($isi));
        $sudut = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $sudut === 0 ? $gambar : (imagerotate($gambar, $sudut, 0) ?: $gambar);
    }
}
