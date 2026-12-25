<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\KategoriKas;
use App\Models\User;

/**
 * Aturan hak akses, dipusatkan di satu berkas.
 *
 * Ada dua peran:
 *
 *   superadmin — akses penuh. Hanya SATU akun, dan dialah yang membuat akun
 *                petugas.
 *   petugas    — boleh MELIHAT seluruh data, tetapi hanya boleh MENGISI bagian
 *                Biaya Pelaksanaan (bahan baku + upah pekerja) dan Administrasi.
 *
 * Dipakai di dua tempat sekaligus:
 *   1. FormRequest / controller, sebagai penjaga sesungguhnya di server.
 *   2. Resource, untuk memberi tahu aplikasi tombol mana yang perlu ditampilkan.
 *
 * Sumbernya satu, sehingga tampilan aplikasi tidak mungkin menjanjikan aksi
 * yang nanti ditolak server.
 */
final class Izin
{
    /**
     * Kategori kas yang boleh disentuh petugas.
     *
     * Upah pekerja termasuk Biaya Pelaksanaan; administrasi disebut terpisah
     * pada sheet aslinya. Selain keduanya -- termin, kewajiban, pajak, bagi
     * hasil -- hanya superadmin.
     */
    public const KATEGORI_PETUGAS = [
        'upah',
        'administrasi',
    ];

    private function __construct() {}

    // ------------------------------------------------------------------
    // Kegiatan
    // ------------------------------------------------------------------

    /** Membuat, mengubah, menghapus kegiatan beserta persentasenya. */
    public static function kelolaKegiatan(?User $user): bool
    {
        return $user?->isPengelola() ?? false;
    }

    /** Mengubah nilai default persentase di Pengaturan. */
    public static function kelolaPengaturan(?User $user): bool
    {
        return $user?->isPengelola() ?? false;
    }

    /** Membuat dan mengubah akun petugas. */
    public static function kelolaPengguna(?User $user): bool
    {
        return $user?->isPengelola() ?? false;
    }

    /**
     * Melihat jejak aktivitas AKUN LAIN.
     *
     * Riwayat sendiri selalu boleh dilihat siapa pun lewat endpoint terpisah,
     * jadi izin ini khusus untuk melihat pekerjaan orang lain.
     */
    /**
     * Mengelola daftar acuan (satuan, toko, sumber dana).
     *
     * Hanya superadmin. Petugas tetap MEMBACA daftarnya -- pilihannya
     * dibutuhkan saat mengisi bahan baku -- tetapi tidak menambah isinya,
     * supaya daftar tidak lekas penuh varian ejaan yang sama.
     */
    public static function kelolaMaster(?User $user): bool
    {
        return $user?->isPengelola() ?? false;
    }

    public static function lihatAktivitasSemua(?User $user): bool
    {
        return $user?->isPengelola() ?? false;
    }

    // ------------------------------------------------------------------
    // Biaya Pelaksanaan
    // ------------------------------------------------------------------

    /** Mengisi rincian bahan baku per item dan lampiran struknya. */
    public static function kelolaBahanBaku(?User $user): bool
    {
        return $user !== null && ($user->isPengelola() || $user->isPelaksana());
    }

    public static function kelolaLampiran(?User $user): bool
    {
        return self::kelolaBahanBaku($user);
    }

    // ------------------------------------------------------------------
    // Arus kas
    // ------------------------------------------------------------------

    /** Bolehkah pengguna mencatat/mengubah kas pada kategori tertentu. */
    public static function kelolaKas(?User $user, string|KategoriKas|null $kategori): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->isPengelola()) {
            return true;
        }

        if (! $user->isPelaksana()) {
            return false;
        }

        $nilai = $kategori instanceof KategoriKas ? $kategori->value : $kategori;

        return $nilai !== null && in_array($nilai, self::KATEGORI_PETUGAS, true);
    }

    /**
     * Daftar kategori kas yang boleh diisi pengguna ini.
     *
     * @return array<int, string>
     */
    public static function kategoriKasYangBoleh(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        if ($user->isPengelola()) {
            return array_map(
                fn (KategoriKas $k) => $k->value,
                KategoriKas::dapatDipilih(),
            );
        }

        return $user->isPelaksana() ? self::KATEGORI_PETUGAS : [];
    }

    // ------------------------------------------------------------------
    // RAB & lapangan
    // ------------------------------------------------------------------

    /**
     * Menyusun RAB: struktur bangunan/lantai/ruangan, item pekerjaan,
     * volume, analisa, dan harga. Menentukan anggaran -> hanya pengelola.
     */
    public static function kelolaRab(?User $user): bool
    {
        return $user?->isPengelola() ?? false;
    }

    /** Katalog material/upah dan template analisa (AHSP) tim. */
    public static function kelolaKatalog(?User $user): bool
    {
        return $user?->isPengelola() ?? false;
    }

    /** Memperbarui persen progres pekerjaan dari lapangan. */
    public static function isiProgres(?User $user): bool
    {
        return $user !== null && ($user->isPengelola() || $user->isPelaksana());
    }

    /** Menulis log harian lapangan. */
    public static function isiLogHarian(?User $user): bool
    {
        return $user !== null && ($user->isPengelola() || $user->isPelaksana());
    }

    /**
     * Membuka, menyusun, dan memfinalkan kontrak.
     *
     * Termasuk MELIHAT: isinya memuat identitas (NIK/NPWP) dan syarat
     * pembayaran klien, jadi tidak dibuka untuk pelaksana maupun viewer.
     */
    public static function kelolaKontrak(?User $user): bool
    {
        return $user?->isPengelola() ?? false;
    }

    /** Mengunggah shop drawing baru atau revisinya untuk ditinjau. */
    public static function unggahShopDrawing(?User $user): bool
    {
        return $user !== null && ($user->isPengelola() || $user->isPelaksana());
    }

    /** Menyetujui, meminta revisi, atau menghapus shop drawing. */
    public static function tinjauShopDrawing(?User $user): bool
    {
        return $user?->isPengelola() ?? false;
    }

    /** Mengelola langganan tim (perpanjang / ganti paket). */
    public static function kelolaLangganan(?User $user): bool
    {
        return $user?->isPengelola() ?? false;
    }

    /**
     * Ringkasan izin untuk dikirim ke aplikasi.
     *
     * @return array<string, mixed>
     */
    public static function ringkasan(?User $user): array
    {
        return [
            'kelola_rab' => self::kelolaRab($user),
            'kelola_katalog' => self::kelolaKatalog($user),
            'isi_progres' => self::isiProgres($user),
            'isi_log_harian' => self::isiLogHarian($user),
            'kelola_langganan' => self::kelolaLangganan($user),
            'kelola_kegiatan' => self::kelolaKegiatan($user),
            'kelola_pengaturan' => self::kelolaPengaturan($user),
            'kelola_pengguna' => self::kelolaPengguna($user),
            'kelola_master' => self::kelolaMaster($user),
            'lihat_aktivitas_semua' => self::lihatAktivitasSemua($user),
            'kelola_bahan_baku' => self::kelolaBahanBaku($user),
            'kelola_lampiran' => self::kelolaLampiran($user),
            'kategori_kas' => self::kategoriKasYangBoleh($user),
        ];
    }
}
