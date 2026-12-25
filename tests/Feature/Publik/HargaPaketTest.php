<?php

namespace Tests\Feature\Publik;

use App\Models\Plan;
use App\Models\User;
use App\Services\Saas\PenyediaTim;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SaasSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HargaPaketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, SuperAdminSeeder::class, SaasSeeder::class]);
    }

    /** @return array<string, array{string}> */
    public static function paket(): array
    {
        return ['bulanan' => ['bulanan'], 'lifetime' => ['lifetime']];
    }

    private function plan(string $kode): Plan
    {
        return Plan::where('kode', $kode)->firstOrFail();
    }

    private function angka(Plan $p): string
    {
        return number_format($p->harga, 0, ',', '.');
    }

    #[DataProvider('paket')]
    public function test_paket_tampil_tanpa_harga_di_halaman_publik(string $kode): void
    {
        $p = $this->plan($kode);
        $this->assertGreaterThan(0, $p->harga);

        foreach (['/', '/daftar'] as $url) {
            $this->get($url)->assertOk()->assertSee($p->nama)->assertSee('Hubungi admin')
                ->assertDontSee($p->hargaLabel())->assertDontSee('"price"', false);
        }
    }

    #[DataProvider('paket')]
    public function test_nominal_tidak_bocor_di_status_tim_dan_langganan(string $kode): void
    {
        $p = $this->plan($kode);
        $bayar = app(PenyediaTim::class)->daftar([
            'nama_tim' => 'Tim L', 'nama' => 'L', 'email' => 'l@x.test', 'no_wa' => '08123456789', 'password' => 'password123', 'peran' => 'owner',
        ], $p);

        $this->get("/{$bayar->team->slug}/status")->assertOk()->assertSee('Diinformasikan admin')->assertDontSee($this->angka($p));

        app(PenyediaTim::class)->konfirmasi($bayar, User::whereNull('team_id')->firstOrFail());
        $langganan = $this->actingAs(User::where('email', 'l@x.test')->firstOrFail())
            ->get("/{$bayar->team->slug}/langganan")->assertOk();

        foreach (Plan::all() as $plan) {
            $langganan->assertDontSee($this->angka($plan));
        }
    }

    public function test_superadmin_tetap_melihat_harga_dan_bisa_menampilkannya_lagi(): void
    {
        $p = $this->plan('bulanan');
        $this->actingAs(User::whereNull('team_id')->firstOrFail());
        $this->get(route('saas.paket.index'))->assertOk()->assertSee($this->angka($p));

        $p->update(['is_harga_tampil' => true]);
        $this->get('/daftar')->assertSee($p->hargaLabel());
        $this->get('/')->assertSee($p->hargaLabel())->assertSee('"price":"'.$p->harga.'"', false);
    }

    public function test_paket_baru_tidak_menampilkan_harga_sebelum_dinyalakan(): void
    {
        $p = Plan::create(['kode' => 'tahunan', 'nama' => 'Tahunan', 'harga' => 512345, 'durasi_bulan' => 12, 'max_users' => 4, 'aktif' => true])->refresh();

        $this->assertFalse($p->is_harga_tampil);
        $this->get('/daftar')->assertSee('Tahunan')->assertDontSee('512.345');
    }
}
