<?php

declare(strict_types=1);

namespace App\Enums;

/** Hasil tinjauan satu revisi shop drawing. */
enum StatusShopDrawing: string
{
    case Diajukan = 'diajukan';
    case Disetujui = 'disetujui';
    case DisetujuiCatatan = 'disetujui_catatan';
    case Revisi = 'revisi';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Menunggu tinjauan',
            self::Disetujui => 'Disetujui',
            self::DisetujuiCatatan => 'Disetujui dengan catatan',
            self::Revisi => 'Perlu revisi',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Diajukan => 'warning',
            self::Disetujui => 'success',
            self::DisetujuiCatatan => 'info',
            self::Revisi => 'danger',
        };
    }

    /** Boleh dipakai sebagai acuan kerja di lapangan. */
    public function bolehDipakai(): bool
    {
        return in_array($this, [self::Disetujui, self::DisetujuiCatatan], true);
    }

    /** @return list<self> */
    public static function keputusan(): array
    {
        return [self::Disetujui, self::DisetujuiCatatan, self::Revisi];
    }

    /** @return array<string, string> */
    public static function opsi(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
