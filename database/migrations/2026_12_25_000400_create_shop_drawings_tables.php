<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Register shop drawing (gambar kerja) beserta riwayat revisinya.
 *
 * Berkas menempel di revisi, bukan di gambarnya: revisi lama tidak pernah
 * ditimpa, sehingga selalu bisa ditelusuri gambar mana yang dipakai di
 * lapangan pada tanggal tertentu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_drawings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('kegiatan_id')->constrained('kegiatan')->cascadeOnDelete();
            $table->foreignId('pekerjaan_id')->nullable()->constrained('pekerjaan')->nullOnDelete();

            $table->string('nomor', 60);
            $table->string('judul', 200);
            $table->string('disiplin', 20)->default('arsitektur');
            $table->string('skala', 20)->nullable();
            $table->string('keterangan', 500)->nullable();

            // Status revisi terakhir, disalin ke sini agar daftar bisa
            // disaring tanpa subquery ke tabel revisi.
            $table->string('status', 20)->default('diajukan');

            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['team_id', 'status']);
            $table->index(['kegiatan_id', 'disiplin']);
        });

        Schema::create('shop_drawing_revisi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('shop_drawing_id')->constrained('shop_drawings')->cascadeOnDelete();

            // 0 = R0 (terbitan pertama), 1 = R1, dst.
            $table->unsignedSmallInteger('nomor');
            $table->string('status', 20)->default('diajukan');
            $table->string('path');
            $table->string('nama_asli', 200);
            $table->string('mime', 100);
            $table->unsignedBigInteger('ukuran')->default(0);
            $table->string('catatan', 500)->nullable();

            $table->string('catatan_tinjauan', 1000)->nullable();
            $table->foreignUuid('ditinjau_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditinjau_pada')->nullable();

            $table->foreignUuid('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['shop_drawing_id', 'nomor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_drawing_revisi');
        Schema::dropIfExists('shop_drawings');
    }
};
