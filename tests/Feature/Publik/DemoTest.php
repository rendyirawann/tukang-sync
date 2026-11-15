<?php

declare(strict_types=1);

namespace Tests\Feature\Publik;

use App\Enums\Peran;
use App\Models\Kegiatan;
use App\Models\Team;
use App\Models\User;
use App\Services\Saas\TimDemo;
use App\Support\Tenancy\TimAktif;
use Database\Seeders\DemoRoleSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SaasSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, SuperAdminSeeder::class, SaasSeeder::class, DemoRoleSeeder::class]);
    }

    public function test_beranda_menautkan_halaman_demo(): void
    {
        $this->get('/')->assertOk()->assertSee('Masuk sebagai Demo')->assertSee(route('demo'), false);
        $this->get('/demo')->assertOk()->assertSee('Generate akun demo');
    }

    public function test_generate_membuat_tim_demo_aktif_dengan_akun_tiap_peran_dan_data_contoh(): void
    {
        $this->post('/demo')->assertRedirect(route('demo', ['baru' => 1]));

        $tim = Team::where('is_demo', true)->sole();
        $this->assertTrue($tim->langgananBerlaku());
        $this->assertTrue($tim->demo_kedaluwarsa->between(now()->addHours(23), now()->addHours(25)));

        $akun = User::anggotaTim($tim->id)->get();
        $this->assertEqualsCanonicalizing(Peran::cases(), $akun->pluck('peran')->all());
        $this->assertTrue($akun->every(fn (User $u) => $u->is_active && $u->hasRole(TimDemo::ROLE)));

        $this->assertSame(1, TimAktif::dengan($tim, fn () => Kegiatan::count()));

        // Kredensial tampil di modal dan bisa diunduh; password asli tidak ada di DB.
        $halaman = $this->get('/demo?baru=1')->assertOk()->assertSee('Akun demo berhasil dibuat')->assertSee($tim->slug);
        $txt = $this->get('/demo/akun.txt')->assertOk();
        $this->assertStringContainsString('Kode tim      : '.$tim->slug, $txt->getContent());
        preg_match('/owner-[a-z0-9]+@demo\.test  \/  (\S+)/', $txt->getContent(), $m);
        $this->assertNotEmpty($m[1] ?? null);
        $this->assertNotSame($m[1], User::where('email', 'like', 'owner-%@demo.test')->value('password'));
        $halaman->assertSee($m[1]);
    }

    public function test_akun_demo_bisa_login_web_dan_api_tapi_bukan_panel_platform(): void
    {
        $this->post('/demo');
        $tim = Team::where('is_demo', true)->sole();
        preg_match('/owner-[a-z0-9]+@demo\.test  \/  (\S+)/', $this->get('/demo/akun.txt')->getContent(), $m);
        $email = 'owner-'.strtolower($tim->slug).'@demo.test';

        $this->postJson('/api/auth/login', ['kode_tim' => $tim->slug, 'email' => $email, 'password' => $m[1]])
            ->assertOk()->assertJsonPath('success', true);

        $owner = User::where('email', $email)->sole();
        $this->actingAs($owner)->get('/admin/dashboard')->assertRedirect(route('tim.dashboard', $tim->slug));
    }

    public function test_satu_ip_hanya_sekali_per_tujuh_hari(): void
    {
        $this->post('/demo');
        $this->flushSession();

        $this->post('/demo')->assertRedirect(route('demo'));
        $this->assertSame(1, Team::where('is_demo', true)->count());
        $this->get('/demo')->assertOk()->assertSee('baru bisa dibuat lagi pada');

        $this->travel(TimDemo::JEDA_PER_IP_HARI)->days();
        $this->travel(1)->minutes();
        $this->post('/demo');
        $this->assertSame(2, Team::withTrashed()->where('is_demo', true)->count());
    }

    public function test_kredensial_hilang_setelah_tiga_menit(): void
    {
        $this->post('/demo');
        $this->get('/demo/akun.txt')->assertOk();

        $this->travel(TimDemo::CACHE_DETIK + 1)->seconds();
        $this->get('/demo/akun.txt')->assertNotFound();
        $this->get('/demo')->assertOk()->assertDontSee('Akun demo berhasil dibuat');
    }

    public function test_pembersihan_menghapus_tim_demo_kedaluwarsa_saja(): void
    {
        $this->post('/demo');
        $demo = Team::where('is_demo', true)->sole();
        $asli = Team::factory()->create();

        $this->artisan('saas:bersihkan-demo')->assertSuccessful();
        $this->assertNotNull(Team::find($demo->id));

        $this->travel(TimDemo::MASA_BERLAKU_JAM + 1)->hours();
        $this->artisan('saas:bersihkan-demo')->assertSuccessful();

        $this->assertNull(Team::withTrashed()->find($demo->id));
        $this->assertSame(0, User::where('team_id', $demo->id)->count());
        $this->assertSame(0, DB::table('kegiatan')->where('team_id', $demo->id)->count());
        $this->assertNotNull(Team::find($asli->id));
        // Catatan batas IP tetap ada agar jeda mingguan tetap berlaku.
        $this->assertSame(1, DB::table('demo_permintaan')->count());
    }
}
