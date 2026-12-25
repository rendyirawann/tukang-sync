<?php

declare(strict_types=1);

namespace App\Support;

final class Rupiah
{
    /** 400000000 -> "Rp400.000.000" ; negatif -> "-Rp1.000" */
    public static function format(int|float|string|null $value, bool $prefix = true): string
    {
        $n = (int) round((float) ($value ?? 0));
        $sign = $n < 0 ? '-' : '';
        $abs = number_format(abs($n), 0, ',', '.');

        return $sign.($prefix ? 'Rp' : '').$abs;
    }

    /** 96540808 -> "Rp96,5 jt" ; untuk sumbu grafik dan ruang sempit. */
    public static function singkat(int|float|string|null $value): string
    {
        $n = (float) ($value ?? 0);

        foreach ([[1e12, 'T'], [1e9, 'M'], [1e6, 'jt'], [1e3, 'rb']] as [$batas, $satuan]) {
            if (abs($n) >= $batas) {
                return ($n < 0 ? '-' : '').'Rp'.rtrim(rtrim(number_format(abs($n) / $batas, 1, ',', '.'), '0'), ',').' '.$satuan;
            }
        }

        return self::format($n);
    }

    /** 11.0 -> "11%" ; 1.75 -> "1,75%" */
    public static function persen(int|float|string|null $value, int $maxDecimals = 3): string
    {
        $f = (float) ($value ?? 0);
        $s = rtrim(rtrim(number_format($f, $maxDecimals, ',', '.'), '0'), ',');

        return ($s === '' ? '0' : $s).'%';
    }
}
