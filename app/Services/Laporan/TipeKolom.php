<?php

declare(strict_types=1);

namespace App\Services\Laporan;

use App\Support\Rupiah;
use Carbon\CarbonInterface;

/** Jenis isi kolom laporan: menentukan perataan, bentuk di PDF, dan format sel Excel. */
enum TipeKolom
{
    case Teks;
    case Tengah;
    case Angka;
    case Rupiah;
    case Persen;
    case Tanggal;

    /** Tulisan untuk PDF. Kosong ditulis "-" agar jelas memang tidak ada isinya. */
    public function tampil(mixed $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return '-';
        }

        return match ($this) {
            self::Teks, self::Tengah => (string) $nilai,
            self::Angka => rtrim(rtrim(number_format((float) $nilai, 3, ',', '.'), '0'), ','),
            self::Rupiah => Rupiah::format($nilai, false),
            self::Persen => number_format((float) $nilai, 2, ',', '.').'%',
            self::Tanggal => $nilai instanceof CarbonInterface ? $nilai->format('d-m-Y') : (string) $nilai,
        };
    }

    /** Kelas perataan di PDF: kanan, tengah, atau bawaan (kiri). */
    public function kelas(): string
    {
        return match ($this) {
            self::Teks => '',
            self::Tengah, self::Tanggal => 't',
            default => 'r',
        };
    }
}
