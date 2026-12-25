<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kapan terakhir kali pengguna membuka lonceng notifikasi di panel tim.
 *
 * Notifikasinya sendiri tidak disimpan: isinya diturunkan dari jejak
 * aktivitas dan hasil tinjauan gambar, sehingga cukup satu penanda waktu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('notifikasi_dibaca_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('notifikasi_dibaca_pada');
        });
    }
};
