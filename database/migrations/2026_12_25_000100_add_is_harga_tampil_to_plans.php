<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Saklar "tampilkan harga" per paket.
 *
 * Paket lifetime tetap ditawarkan, tetapi harganya hanya disampaikan admin.
 * Disimpan sebagai kolom (bukan aturan di kode) supaya superadmin bisa
 * menyalakan/mematikannya per paket dari menu Langganan › Paket.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->boolean('is_harga_tampil')->default(true)->after('harga');
        });

        DB::table('plans')->whereNull('durasi_bulan')->update(['is_harga_tampil' => false]);
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropColumn('is_harga_tampil');
        });
    }
};
