<?php

declare(strict_types=1);

namespace App\Enums;

enum StatusKontrak: string
{
    case Draft = 'draft';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Final => 'Final',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Draft => 'warning',
            self::Final => 'success',
        };
    }

    /** @return array<string, string> */
    public static function opsi(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
