<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Draft kontrak (surat perjanjian pemborongan) per proyek.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kontrak', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('kegiatan_id')->constrained('kegiatan')->cascadeOnDelete();

            $table->string('nomor', 80);
            $table->string('judul', 200);
            $table->string('jenis', 20)->default('lumpsum');
            $table->string('status', 20)->default('draft')->index();
            $table->date('tanggal');
            $table->decimal('nilai', 18, 0)->default(0);

            // Para pihak, waktu, termin, denda, dan opsi lampiran.
            // Bentuknya didefinisikan App\Services\Kontrak\PenyusunKontrak.
            $table->json('data');

            // [{"kunci": "nilai", "judul": "...", "isi": "...", "otomatis": true}]
            $table->json('pasal');

            // Lampiran RAB & gambar dibekukan saat final, supaya kontrak yang
            // sudah disepakati tidak berubah ketika RAB direvisi.
            $table->json('snapshot')->nullable();

            $table->timestamp('difinalkan_pada')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['team_id', 'kegiatan_id']);
            $table->index(['team_id', 'nomor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kontrak');
    }
};
