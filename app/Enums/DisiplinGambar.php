<?php

declare(strict_types=1);

namespace App\Enums;

/** Pengelompokan shop drawing; kodenya menjadi bagian nomor gambar. */
enum DisiplinGambar: string
{
    case Arsitektur = 'arsitektur';
    case Struktur = 'struktur';
    case Sipil = 'sipil';
    case Elektrikal = 'elektrikal';
    case Mekanikal = 'mekanikal';
    case Plumbing = 'plumbing';
    case Interior = 'interior';
    case Lansekap = 'lansekap';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Arsitektur => 'Arsitektur',
            self::Struktur => 'Struktur',
            self::Sipil => 'Sipil & Infrastruktur',
            self::Elektrikal => 'Elektrikal',
            self::Mekanikal => 'Mekanikal / HVAC',
            self::Plumbing => 'Plumbing & Sanitasi',
            self::Interior => 'Interior',
            self::Lansekap => 'Lansekap',
            self::Lainnya => 'Lainnya',
        };
    }

    public function kode(): string
    {
        return match ($this) {
            self::Arsitektur => 'ARS',
            self::Struktur => 'STR',
            self::Sipil => 'SPL',
            self::Elektrikal => 'ELK',
            self::Mekanikal => 'MEK',
            self::Plumbing => 'PLB',
            self::Interior => 'INT',
            self::Lansekap => 'LSK',
            self::Lainnya => 'UMM',
        };
    }

    /** @return array<string, string> */
    public static function opsi(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $d) => [$d->value => $d->label()])->all();
    }
}
