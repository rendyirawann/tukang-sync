<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Harga semua paket kini hanya disampaikan admin, bukan lifetime saja.
 *
 * Nilai awal kolom ikut dibalik supaya paket yang dibuat kemudian tidak
 * menampilkan harganya tanpa sengaja. Superadmin tetap bisa menyalakannya
 * per paket dari menu Langganan › Paket.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->boolean('is_harga_tampil')->default(false)->change();
        });

        DB::table('plans')->update(['is_harga_tampil' => false]);
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->boolean('is_harga_tampil')->default(true)->change();
        });

        DB::table('plans')->whereNotNull('durasi_bulan')->update(['is_harga_tampil' => true]);
    }
};
