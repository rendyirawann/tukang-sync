<?php

namespace Tests\Feature\Publik;

use App\Models\Plan;
use App\Models\User;
use App\Services\Saas\PenyediaTim;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SaasSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HargaPaketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, SuperAdminSeeder::class, SaasSeeder::class]);
    }

    private function lifetime(): Plan
    {
        return Plan::where('kode', 'lifetime')->firstOrFail();
    }

    public function test_paket_lifetime_tampil_tanpa_harga_di_halaman_publik(): void
    {
        $p = $this->lifetime();
        $this->assertGreaterThan(0, $p->harga);
        $angka = number_format($p->harga, 0, ',', '.');

        foreach (['/', '/daftar'] as $url) {
            $this->get($url)->assertOk()->assertSee($p->nama)->assertSee('Hubungi admin')
                ->assertDontSee($angka)->assertDontSee((string) $p->harga);
        }
    }

    public function test_paket_lain_tetap_menampilkan_harga(): void
    {
        $b = Plan::where('kode', 'bulanan')->firstOrFail();

        $this->get('/daftar')->assertSee($b->hargaLabel());
    }

    public function test_nominal_lifetime_tidak_bocor_di_status_tim_dan_langganan(): void
    {
        $p = $this->lifetime();
        $angka = number_format($p->harga, 0, ',', '.');
        $bayar = app(PenyediaTim::class)->daftar([
            'nama_tim' => 'Tim L', 'nama' => 'L', 'email' => 'l@x.test', 'no_wa' => '08123456789', 'password' => 'password123', 'peran' => 'owner',
        ], $p);

        $this->get("/{$bayar->team->slug}/status")->assertOk()->assertSee('Diinformasikan admin')->assertDontSee($angka);

        app(PenyediaTim::class)->konfirmasi($bayar, User::whereNull('team_id')->firstOrFail());
        $this->actingAs(User::where('email', 'l@x.test')->firstOrFail())
            ->get("/{$bayar->team->slug}/langganan")->assertOk()->assertDontSee($angka);
    }

    public function test_superadmin_bisa_menampilkan_harganya_lagi(): void
    {
        $p = $this->lifetime();
        $this->actingAs(User::whereNull('team_id')->firstOrFail());
        $this->get(route('saas.paket.index'))->assertOk()->assertSee(number_format($p->harga, 0, ',', '.'));

        $p->update(['is_harga_tampil' => true]);
        $this->get('/daftar')->assertSee($p->hargaLabel());
    }
}
