<?php

namespace Tests\Feature\Tim;

use App\Enums\Peran;
use App\Models\ActivityLog;
use App\Models\Kegiatan;
use App\Models\Pekerjaan;
use App\Services\Tim\NotifikasiTim;
use App\Support\Tenancy\TimAktif;

class AktivitasTest extends TimTestCase
{
    private function progres(int $n): void
    {
        $p = Pekerjaan::firstOrFail();
        $this->patch($this->url("proyek/{$p->kegiatan_id}/pekerjaan/{$p->id}/progres"), ['progres' => $n])->assertRedirect();
    }

    public function test_tindakan_di_web_tercatat_tanpa_rahasia(): void
    {
        $this->post($this->url('login'), ['email' => 'owner@demo.test', 'password' => 'password123']);
        $this->put($this->url('akun/password'), ['current_password' => 'password123', 'password' => 'RahasiaBaru9', 'password_confirmation' => 'RahasiaBaru9']);
        $this->post($this->url('proyek'), ['nama' => 'Gudang Baru', 'status' => 'draft']);

        $log = ActivityLog::where('team_id', $this->demo->id)->get();
        $this->assertGreaterThanOrEqual(3, $log->count());
        $this->assertStringNotContainsString('password123', $log->toJson());
        $this->assertStringNotContainsString('RahasiaBaru9', $log->toJson());
        $this->get($this->url('aktivitas'))->assertOk()->assertSee('Gudang Baru');
    }

    public function test_isian_yang_ditolak_tercatat_gagal(): void
    {
        $this->actingAs($this->owner())->from($this->url('proyek/baru'))->post($this->url('proyek'), ['status' => 'draft']);

        $this->assertFalse(ActivityLog::latest('id')->firstOrFail()->berhasil);
    }

    public function test_pengelola_melihat_semua_dan_pelaksana_hanya_jejaknya_sendiri(): void
    {
        $this->actingAs($this->owner())->post($this->url('proyek'), ['nama' => 'Rahasia Owner', 'status' => 'draft']);
        $this->actingAs($this->mandor());
        $this->progres(35);

        $this->get($this->url('aktivitas'))->assertOk()->assertDontSee('Rahasia Owner');
        // Menyaring ke orang lain lewat URL tidak membuka jejaknya.
        $this->get($this->url('aktivitas?user_id='.$this->owner()->id))->assertOk()->assertDontSee('Rahasia Owner');
        $this->actingAs($this->owner())->get($this->url('aktivitas'))->assertSee('Rahasia Owner')->assertSee($this->mandor()->name);
    }

    public function test_aktivitas_tim_lain_tidak_terlihat(): void
    {
        $this->actingAs($this->owner())->post($this->url('proyek'), ['nama' => 'Rahasia Owner', 'status' => 'draft']);
        $lain = $this->timLain();

        $this->actingAs($this->anggota($lain, Peran::Owner, 'o2@x.test'))->get("/{$lain->slug}/aktivitas")->assertOk()->assertDontSee('Rahasia Owner');
    }

    public function test_lonceng_menghitung_kabar_baru_dan_kosong_setelah_dibuka(): void
    {
        $this->actingAs($this->mandor());
        $this->progres(40);
        $owner = $this->owner();
        $hitung = fn () => TimAktif::dengan($this->demo, fn () => app(NotifikasiTim::class)->untuk($owner->fresh(), $this->demo));

        $this->assertSame(1, $hitung()['belum_dibaca']);
        $this->actingAs($owner)->get($this->url('dashboard'))->assertOk()->assertSee($this->mandor()->name);

        $this->travel(1)->minutes();
        $this->post($this->url('notifikasi/dibaca'))->assertNoContent();
        $this->assertSame(0, $hitung()['belum_dibaca']);
    }

    public function test_viewer_dan_langganan_habis_tetap_bisa_membuka_lonceng(): void
    {
        $this->actingAs($this->anggota($this->demo, Peran::Viewer, 'viewer@demo.test'))->post($this->url('notifikasi/dibaca'))->assertNoContent();

        $this->demo->update(['lifetime' => false, 'aktif_sampai' => now()->subDay()]);
        $this->actingAs($this->owner())->post($this->url('notifikasi/dibaca'))->assertNoContent();
    }

    public function test_dasbor_tampil_untuk_tim_tanpa_proyek(): void
    {
        Kegiatan::query()->each(fn (Kegiatan $k) => $k->delete());

        $this->actingAs($this->owner())->get($this->url('dashboard'))->assertOk();
        $this->actingAs($this->anggota($this->demo, Peran::Viewer, 'viewer@demo.test'))->get($this->url('dashboard'))->assertOk();
    }
}
