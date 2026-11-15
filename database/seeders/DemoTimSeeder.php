<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\Plan;
use App\Models\Team;
use App\Models\User;
use App\Services\Saas\DataContohProyek;
use App\Services\Saas\PenyediaTim;
use Illuminate\Database\Seeder;

/**
 * Tim contoh "DEMO" yang sudah aktif, lengkap dengan proyek rumah 2 lantai
 * dan RAB-nya, supaya panel tim dan aplikasi bisa langsung dicoba.
 *
 *   URL login : /DEMO/login
 *   Owner     : owner@demo.test   / password123
 *   Mandor    : mandor@demo.test  / password123
 */
class DemoTimSeeder extends Seeder
{
    public function run(PenyediaTim $penyedia, DataContohProyek $contoh): void
    {
        if (Team::withTrashed()->where('slug', 'DEMO')->exists()) {
            return;
        }

        $admin = User::whereNull('team_id')->firstOrFail();

        $bayar = $penyedia->daftar([
            'nama_tim' => 'CV Bangun Jaya (Demo)',
            'kota' => 'Bandung',
            'nama' => 'Budi Santoso',
            'email' => 'owner@demo.test',
            'no_wa' => '081200000001',
            'password' => 'password123',
            'peran' => Peran::Owner->value,
        ], Plan::where('kode', 'lifetime')->firstOrFail());

        $tim = $bayar->team;
        $tim->update(['slug' => 'DEMO']);
        $penyedia->konfirmasi($bayar, $admin, 'Data contoh');

        User::create([
            'team_id' => $tim->id,
            'peran' => Peran::Mandor->value,
            'name' => 'Sinta Mandor',
            'email' => 'mandor@demo.test',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $contoh->isi($tim->fresh());

        $this->command?->info('Tim demo   : /DEMO/login  (owner@demo.test / password123)');
    }
}
