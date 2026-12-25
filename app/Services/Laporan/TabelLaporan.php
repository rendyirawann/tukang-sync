<?php

declare(strict_types=1);

namespace App\Services\Laporan;

/**
 * Satu tabel laporan, belum terikat bentuk berkasnya.
 *
 * PDF dan Excel dibuat dari objek yang sama supaya angkanya mustahil berbeda.
 * Kolom pertama selalu nomor urut (kunci "no").
 *
 * @phpstan-type Grup array{no?: string, judul?: string, baris: list<array<string, mixed>>, isi?: array<string, mixed>}
 */
final readonly class TabelLaporan
{
    /**
     * @param  string  $lembar  nama lembar Excel (paling panjang 31 huruf)
     * @param  array<string, Kolom>  $kolom
     * @param  list<Grup>  $grup  "isi" menimpa nilai yang tidak bisa sekadar dijumlah,
     *                            misalnya progres yang harus ditimbang bobot
     * @param  array<string, mixed>  $isiJumlah  seperti "isi", untuk baris jumlah
     */
    public function __construct(
        public string $judul,
        public string $lembar,
        public array $kolom,
        public array $grup,
        public array $isiJumlah = [],
        public string $labelJumlah = 'Jumlah',
        public ?string $catatan = null,
    ) {}

    /** @return list<array<string, mixed>> */
    public function baris(): array
    {
        return array_merge([], ...array_column($this->grup, 'baris'));
    }

    /** @return array<string, Kolom> kolom yang mendapat tempat sendiri di kertas */
    public function kolomCetak(): array
    {
        return array_filter($this->kolom, fn (Kolom $k) => $k->menumpang === null);
    }

    /**
     * Isi baris grup atau baris jumlah.
     *
     * @param  list<array<string, mixed>>  $baris
     * @param  array<string, mixed>  $isi
     * @return array<string, mixed>
     */
    public function jumlahkan(array $baris, array $isi = []): array
    {
        foreach ($this->kolom as $kunci => $kolom) {
            if ($kolom->dijumlah && ! array_key_exists($kunci, $isi)) {
                $isi[$kunci] = array_sum(array_column($baris, $kunci));
            }
        }

        return $isi;
    }

    /**
     * Banyaknya kolom setelah nomor yang ditempati judul grup, yaitu sampai
     * tepat sebelum kolom pertama yang dijumlahkan.
     *
     * @param  array<string, Kolom>  $kolom
     */
    public static function rentangJudul(array $kolom): int
    {
        $n = 0;

        foreach (array_slice($kolom, 1) as $k) {
            if ($k->dijumlah) {
                break;
            }
            $n++;
        }

        return $n;
    }
}
