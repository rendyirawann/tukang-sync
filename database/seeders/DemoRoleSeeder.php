<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\Saas\TimDemo;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Role spatie "demo": penanda akun dari halaman /demo.
 *
 * Sengaja TANPA izin apa pun. Hak akses di dalam tim tetap ditentukan
 * kolom users.peran (App\Support\Izin); role ini hanya menandai akun
 * sekali pakai dan memastikan tidak ada jalan ke panel platform.
 * Idempoten -- aman dijalankan berulang.
 */
class DemoRoleSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate(['name' => TimDemo::ROLE, 'guard_name' => 'web']);
        $role->syncPermissions([]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
