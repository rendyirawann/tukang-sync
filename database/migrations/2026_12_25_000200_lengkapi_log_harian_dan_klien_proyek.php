<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data yang dibutuhkan laporan harian standar kontraktor dan draft kontrak.
 *
 * Semua kolom baru boleh kosong: aplikasi Android versi lama hanya mengirim
 * tanggal, cuaca, jumlah pekerja, uraian, dan kendala, dan harus tetap jalan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kegiatan', function (Blueprint $table): void {
            // Pemberi tugas (Pihak Pertama) dan pengawas, dipakai di kop
            // laporan harian dan otomatis mengisi draft kontrak.
            $table->string('klien_nama', 150)->nullable();
            $table->string('klien_jabatan', 100)->nullable();
            $table->string('klien_identitas', 60)->nullable();
            $table->string('klien_telepon', 30)->nullable();
            $table->string('klien_alamat', 255)->nullable();
            $table->string('konsultan_pengawas', 150)->nullable();
        });

        Schema::table('log_harian', function (Blueprint $table): void {
            $table->string('jam_mulai', 5)->nullable();
            $table->string('jam_selesai', 5)->nullable();

            // {"pagi": "cerah", "siang": "hujan", "sore": "berawan"}
            $table->json('cuaca_rinci')->nullable();
            // [{"jabatan": "Tukang batu", "jumlah": 4}]
            $table->json('tenaga_kerja')->nullable();
            // [{"pekerjaan_id": 3, "uraian": "...", "volume": 12.5, "satuan": "m2"}]
            $table->json('rincian_pekerjaan')->nullable();
            // [{"nama": "Semen", "qty": 20, "satuan": "zak", "keterangan": "..."}]
            $table->json('material')->nullable();
            // [{"nama": "Molen", "jumlah": 1, "kondisi": "baik"}]
            $table->json('alat')->nullable();

            $table->text('tindak_lanjut')->nullable();
            $table->text('rencana_besok')->nullable();
            $table->text('catatan_k3')->nullable();
            $table->unsignedSmallInteger('insiden_k3')->default(0);

            // Potret progres RAB saat laporan dibuat. Progres pekerjaan tidak
            // berriwayat, jadi tanpa ini laporan lama ikut berubah angkanya.
            $table->decimal('progres_fisik', 5, 1)->nullable();

            $table->index(['kegiatan_id', 'tanggal']);
        });

        Schema::table('lampiran', function (Blueprint $table): void {
            $table->foreignId('log_harian_id')->nullable()->constrained('log_harian')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lampiran', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('log_harian_id');
        });

        Schema::table('log_harian', function (Blueprint $table): void {
            $table->dropIndex(['kegiatan_id', 'tanggal']);
            $table->dropColumn([
                'jam_mulai', 'jam_selesai', 'cuaca_rinci', 'tenaga_kerja', 'rincian_pekerjaan', 'material',
                'alat', 'tindak_lanjut', 'rencana_besok', 'catatan_k3', 'insiden_k3', 'progres_fisik',
            ]);
        });

        Schema::table('kegiatan', function (Blueprint $table): void {
            $table->dropColumn([
                'klien_nama', 'klien_jabatan', 'klien_identitas', 'klien_telepon', 'klien_alamat', 'konsultan_pengawas',
            ]);
        });
    }
};
