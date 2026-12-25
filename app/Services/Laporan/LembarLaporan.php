<?php

declare(strict_types=1);

namespace App\Services\Laporan;

/** Satu laporan utuh: judul, identitas, angka ringkas, tabel, dan tanda tangan. */
final readonly class LembarLaporan
{
    /**
     * @param  list<array{string, string}>  $identitas  [label, isi]
     * @param  list<array{string, string}>  $ringkasan  [label, isi]
     * @param  list<TabelLaporan>  $tabel
     * @param  list<array{peran: string, sebagai: string, nama: string|null, ket: string|null}>  $ttd
     */
    public function __construct(
        public string $judul,
        public array $identitas,
        public array $ringkasan,
        public array $tabel,
        public ?string $terbilang = null,
        public array $ttd = [],
        public bool $mendatar = false,
    ) {}

    public function banyakBaris(): int
    {
        return array_sum(array_map(fn (TabelLaporan $t) => count($t->baris()), $this->tabel));
    }
}
