<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Angka menjadi kata Bahasa Indonesia, untuk nilai dan tanggal di dokumen
 * perjanjian (angka dalam kontrak wajib disertai terbilangnya).
 */
final class Terbilang
{
    private const SATUAN = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    private const TINGKAT = [
        1_000_000_000_000 => 'triliun',
        1_000_000_000 => 'miliar',
        1_000_000 => 'juta',
        1_000 => 'ribu',
    ];

    public static function angka(int $n): string
    {
        if ($n === 0) {
            return 'nol';
        }

        return $n < 0 ? 'minus '.self::susun(-$n) : self::susun($n);
    }

    /** 1500000 -> "satu juta lima ratus ribu rupiah" */
    public static function rupiah(int $n): string
    {
        return self::angka($n).' rupiah';
    }

    /** "Jumat, tanggal dua puluh lima bulan Desember tahun dua ribu dua puluh enam" */
    public static function tanggal(Carbon $t): string
    {
        return sprintf(
            '%s, tanggal %s bulan %s tahun %s',
            $t->translatedFormat('l'),
            self::angka($t->day),
            $t->translatedFormat('F'),
            self::angka($t->year),
        );
    }

    private static function susun(int $n): string
    {
        return trim((string) preg_replace('/\s+/', ' ', self::bagi($n)));
    }

    private static function bagi(int $n): string
    {
        foreach (self::TINGKAT as $nilai => $nama) {
            if ($n >= $nilai) {
                $depan = intdiv($n, $nilai);
                // "seribu", bukan "satu ribu" -- tetapi tetap "satu juta".
                $awal = $nilai === 1_000 && $depan === 1 ? 'seribu' : self::bagi($depan).' '.$nama;

                return $awal.' '.self::bagi($n % $nilai);
            }
        }

        return match (true) {
            $n < 12 => self::SATUAN[$n],
            $n < 20 => self::SATUAN[$n - 10].' belas',
            $n < 100 => self::SATUAN[intdiv($n, 10)].' puluh '.self::bagi($n % 10),
            $n < 200 => 'seratus '.self::bagi($n - 100),
            default => self::SATUAN[intdiv($n, 100)].' ratus '.self::bagi($n % 100),
        };
    }
}
