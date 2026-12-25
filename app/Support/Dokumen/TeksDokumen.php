<?php

declare(strict_types=1);

namespace App\Support\Dokumen;

/**
 * Mengubah teks biasa yang diketik pengguna menjadi HTML dokumen.
 *
 * Isi pasal disimpan sebagai teks, bukan HTML: mudah diedit dari HP, dan
 * tidak ada markup pengguna yang perlu disaring sebelum masuk ke DomPDF.
 *
 *   (1) atau 1.   -> ayat
 *   a. atau -     -> butir di bawah ayat
 *   **teks**      -> tebal
 *   baris lain    -> paragraf
 */
final class TeksDokumen
{
    /** Penanda bagian yang belum diisi; ditandai kuning di pratinjau. */
    public const KOSONG = '........................';

    public static function html(string $teks): string
    {
        $hasil = '';

        foreach (preg_split('/\R/u', trim($teks)) ?: [] as $baris) {
            $baris = trim($baris);

            if ($baris === '') {
                continue;
            }

            $hasil .= match (true) {
                (bool) preg_match('/^(\(\d{1,2}\)|\d{1,2}[.)])\s+(.+)$/u', $baris, $m) => self::butir('ayat', $m[1], $m[2]),
                (bool) preg_match('/^([a-z][.)])\s+(.+)$/u', $baris, $m) => self::butir('sub', $m[1], $m[2]),
                (bool) preg_match('/^([-•])\s+(.+)$/u', $baris, $m) => self::butir('sub', '•', $m[2]),
                default => '<p>'.self::inline($baris).'</p>',
            };
        }

        return $hasil;
    }

    /** Teks satu baris: di-escape, lalu **tebal** dan bagian kosong ditandai. */
    public static function inline(?string $teks): string
    {
        $aman = e((string) $teks);
        $aman = (string) preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $aman);

        return (string) preg_replace('/\.{8,}/', '<span class="kosong">$0</span>', $aman);
    }

    /** Nilai isian, atau titik-titik bila kosong. */
    public static function isi(?string $nilai): string
    {
        $nilai = trim((string) $nilai);

        return $nilai === '' ? self::KOSONG : $nilai;
    }

    /**
     * Font inti PDF (Times) hanya mengenal Windows-1252. Bila ada huruf di
     * luar itu, dokumen memakai DejaVu supaya tidak tercetak sebagai "?".
     */
    public static function butuhFontUnicode(string $teks): bool
    {
        return preg_match('/[^\x{0009}-\x{007E}\x{00A0}-\x{00FF}\x{2013}\x{2014}\x{2018}\x{2019}\x{201C}\x{201D}\x{2022}\x{2026}\x{2030}\x{2039}\x{203A}\x{20AC}]/u', $teks) === 1;
    }

    // DomPDF hanya mendukung CSS 2.1; nomor menggantung dibuat dengan tabel.
    private static function butir(string $kelas, string $nomor, string $isi): string
    {
        return '<table class="butir '.$kelas.'"><tr><td class="no">'.e($nomor).'</td><td>'.self::inline($isi).'</td></tr></table>';
    }
}
