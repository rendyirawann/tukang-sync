<?php

declare(strict_types=1);

namespace App\Services\Laporan;

final readonly class Kolom
{
    /**
     * @param  int|null  $lebar  milimeter di kertas; null = mengambil sisa lebar
     * @param  bool  $dijumlah  ikut dijumlahkan di baris grup dan baris jumlah
     * @param  string|null  $menumpang  kunci kolom lain: di PDF isinya ditulis kecil di
     *                                  bawah kolom itu karena lebar kertas terbatas, di
     *                                  Excel tetap kolom sendiri supaya bisa disaring
     */
    public function __construct(
        public string $judul,
        public TipeKolom $tipe = TipeKolom::Teks,
        public ?int $lebar = null,
        public bool $dijumlah = false,
        public ?string $menumpang = null,
    ) {}
}
