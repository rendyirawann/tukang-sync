<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tim demo sekali pakai: dibuat dari halaman /demo, otomatis dihapus
 * setelah masa berlakunya lewat (saas:bersihkan-demo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table): void {
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamp('demo_kedaluwarsa')->nullable()->index();
        });

        // Satu baris per pembuatan demo, untuk membatasi 1x per IP per 7 hari.
        // IP disimpan sebagai HMAC (bukan IP mentah).
        Schema::create('demo_permintaan', function (Blueprint $table): void {
            $table->id();
            $table->string('ip_hash', 64)->index();
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_permintaan');

        Schema::table('teams', function (Blueprint $table): void {
            $table->dropIndex(['is_demo']);
            $table->dropIndex(['demo_kedaluwarsa']);
            $table->dropColumn(['is_demo', 'demo_kedaluwarsa']);
        });
    }
};
