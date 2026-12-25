<?php

declare(strict_types=1);

namespace App\Enums;

/** Laporan proyek yang bisa diekspor (laporan harian punya jalurnya sendiri). */
enum JenisLaporan: string
{
    case Rab = 'rab';
    case Progres = 'progres';
    case Material = 'material';
    case Belanja = 'belanja';
    case Lengkap = 'lengkap';

    public function label(): string
    {
        return match ($this) {
            self::Rab => 'Rencana Anggaran Biaya (RAB)',
            self::Progres => 'Progres pekerjaan',
            self::Material => 'Kebutuhan material dan upah',
            self::Belanja => 'Realisasi belanja',
            self::Lengkap => 'Laporan lengkap',
        };
    }

    public function keterangan(): string
    {
        return match ($this) {
            self::Rab => 'Rekapitulasi dan rincian volume, harga satuan, dan jumlah.',
            self::Progres => 'Bobot dan capaian tiap item. Tanpa harga, bisa dikirim ke pemberi tugas.',
            self::Material => 'Daftar belanja: kebutuhan, yang sudah dibeli, dan sisa anggaran.',
            self::Belanja => 'Semua pembelian per bulan. Periodenya bisa dipilih.',
            self::Lengkap => 'Keempat laporan di atas dalam satu berkas.',
        };
    }

    public function ikon(): string
    {
        return match ($this) {
            self::Rab => 'ki-calculator',
            self::Progres => 'ki-chart-line-up',
            self::Material => 'ki-parcel',
            self::Belanja => 'ki-shop',
            self::Lengkap => 'ki-some-files',
        };
    }

    /** Awalan nama berkas unduhan. */
    public function namaBerkas(): string
    {
        return match ($this) {
            self::Rab => 'RAB',
            self::Progres => 'Progres',
            self::Material => 'Kebutuhan-Material',
            self::Belanja => 'Belanja',
            self::Lengkap => 'Laporan-Proyek',
        };
    }

    /** Tab proyek tempat data laporan ini diisi. */
    public function tab(): string
    {
        return match ($this) {
            self::Progres, self::Lengkap => 'ringkasan',
            default => $this->value,
        };
    }

    /** Laporan yang paling mungkin dicari dari tab proyek yang sedang dibuka. */
    public static function untukTab(string $tab): self
    {
        return match ($tab) {
            'rab' => self::Rab,
            'material' => self::Material,
            'belanja' => self::Belanja,
            default => self::Progres,
        };
    }
}
