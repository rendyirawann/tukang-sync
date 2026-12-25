<?php

declare(strict_types=1);

namespace App\Enums;

/** Cara harga kontrak mengikat, menentukan bunyi pasal nilai & tambah-kurang. */
enum JenisKontrak: string
{
    case LumpSum = 'lumpsum';
    case HargaSatuan = 'harga_satuan';
    case Gabungan = 'gabungan';

    public function label(): string
    {
        return match ($this) {
            self::LumpSum => 'Lump Sum',
            self::HargaSatuan => 'Harga Satuan',
            self::Gabungan => 'Gabungan Lump Sum dan Harga Satuan',
        };
    }

    public function penjelasan(): string
    {
        return match ($this) {
            self::LumpSum => 'jumlah harga pasti dan tetap untuk seluruh lingkup pekerjaan, sehingga risiko perbedaan volume ditanggung PIHAK KEDUA selama tidak ada perubahan lingkup',
            self::HargaSatuan => 'harga satuan pasti dan tetap untuk setiap satuan pekerjaan, sedangkan jumlah akhir dihitung dari hasil pengukuran bersama atas volume yang benar-benar dilaksanakan',
            self::Gabungan => 'harga pasti dan tetap untuk bagian pekerjaan yang volumenya sudah jelas, dan harga satuan berdasarkan pengukuran bersama untuk bagian pekerjaan yang volumenya belum dapat dipastikan',
        };
    }

    /** @return array<string, string> */
    public static function opsi(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $j) => [$j->value => $j->label()])->all();
    }
}
