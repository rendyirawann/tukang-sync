<?php

namespace Tests\Feature\Tim;

use App\Enums\Peran;
use App\Models\Kegiatan;
use App\Models\Lampiran;
use App\Models\LogHarian;
use App\Models\Pekerjaan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class LaporanHarianTest extends TimTestCase
{
    /** @return array<string, mixed> */
    private function isian(array $ubah = []): array
    {
        return $ubah + [
            'tanggal' => now()->toDateString(), 'jam_mulai' => '08:00', 'jam_selesai' => '17:00',
            'cuaca_rinci' => ['pagi' => 'cerah', 'siang' => 'hujan'],
            'tenaga_kerja' => [['jabatan' => 'Tukang batu', 'jumlah' => 4], ['jabatan' => 'Pekerja', 'jumlah' => 6], ['jabatan' => '', 'jumlah' => '']],
            'rincian_pekerjaan' => [['pekerjaan_id' => Pekerjaan::firstOrFail()->id, 'uraian' => '', 'volume' => '2.5', 'satuan' => 'm3']],
            'material' => [['nama' => 'Semen', 'qty' => 20, 'satuan' => 'zak']],
            'alat' => [['nama' => 'Molen', 'jumlah' => 1, 'kondisi' => 'baik']],
            'uraian' => 'Cor kolom lantai 1', 'kendala' => 'Hujan sejak siang', 'tindak_lanjut' => 'Cor dilanjut malam',
        ];
    }

    public function test_laporan_lengkap_tersimpan_dan_jumlah_pekerja_dihitung_dari_rincian(): void
    {
        $this->actingAs($this->mandor());
        $k = Kegiatan::firstOrFail();

        $this->post($this->url("proyek/{$k->id}/log-harian"), $this->isian())->assertRedirect()->assertSessionHasNoErrors();

        $log = LogHarian::where('uraian', 'Cor kolom lantai 1')->firstOrFail();
        $this->assertSame(10, $log->jumlah_pekerja);
        $this->assertCount(2, $log->tenaga_kerja);
        // Uraian kosong memakai nama item RAB, dan cuaca ringkas tetap ada untuk aplikasi Android.
        $this->assertSame(Pekerjaan::firstOrFail()->nama, $log->rincian_pekerjaan[0]['uraian']);
        $this->assertSame('hujan', $log->cuaca);

        $this->get($this->url("proyek/{$k->id}/log-harian/{$log->id}"))->assertOk()
            ->assertSee('Cor kolom lantai 1')->assertSee('Tukang batu')->assertSee('Cor dilanjut malam');
    }

    public function test_pdf_harian_dan_rentang_terunduh(): void
    {
        $this->actingAs($this->owner());
        $k = Kegiatan::firstOrFail();
        $this->post($this->url("proyek/{$k->id}/log-harian"), $this->isian());

        $hari = now()->toDateString();
        $r = $this->get($this->url("proyek/{$k->id}/laporan-harian/pdf?tanggal={$hari}&unduh=1"))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $r->getContent());
        $this->assertStringContainsString('attachment', (string) $r->headers->get('Content-Disposition'));

        $dari = now()->subDays(6)->toDateString();
        $this->get($this->url("proyek/{$k->id}/laporan-harian/pdf?dari={$dari}&sampai={$hari}"))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_pdf_menolak_tanggal_kosong_dan_rentang_terlalu_panjang(): void
    {
        $this->actingAs($this->owner());
        $k = Kegiatan::firstOrFail();

        $this->get($this->url("proyek/{$k->id}/laporan-harian/pdf?tanggal=2001-01-01"))->assertRedirect()->assertSessionHas('warning');
        $this->get($this->url("proyek/{$k->id}/laporan-harian/pdf?dari=2020-01-01&sampai=2026-01-01"))->assertSessionHasErrors('sampai');
    }

    public function test_foto_tersimpan_privat_dan_dibatasi(): void
    {
        Storage::fake(Lampiran::DISK);
        $this->actingAs($this->mandor());
        $k = Kegiatan::firstOrFail();
        $url = $this->url("proyek/{$k->id}/log-harian");

        $this->post($url, $this->isian(['foto' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')]]))->assertSessionHasNoErrors();
        $foto = Lampiran::where('konteks', Lampiran::KONTEKS_LOG_HARIAN)->get();
        $this->assertCount(2, $foto);
        Storage::disk(Lampiran::DISK)->assertExists($foto[0]->path);
        $this->get(route('tim.proyek.log.foto', ['DEMO', $k, $foto[0]]))->assertOk();

        $this->post($url, $this->isian(['foto' => [UploadedFile::fake()->create('skrip.php', 5, 'text/x-php')]]))->assertSessionHasErrors('foto.0');
        $this->post($url, $this->isian(['foto' => array_fill(0, 7, UploadedFile::fake()->image('x.jpg'))]))->assertSessionHasErrors('foto');
    }

    public function test_item_rab_proyek_lain_dan_tanggal_mendatang_ditolak(): void
    {
        $this->actingAs($this->owner());
        $item = Pekerjaan::firstOrFail();
        $this->post($this->url('proyek'), ['nama' => 'Proyek B', 'status' => 'berjalan']);
        $b = Kegiatan::where('nama', 'Proyek B')->firstOrFail();

        $this->post($this->url("proyek/{$b->id}/log-harian"), $this->isian(['rincian_pekerjaan' => [['pekerjaan_id' => $item->id]]]))
            ->assertSessionHasErrors('rincian_pekerjaan');
        $this->post($this->url("proyek/{$b->id}/log-harian"), $this->isian(['rincian_pekerjaan' => [], 'tanggal' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('tanggal');
        $this->assertSame(0, $b->logHarian()->count());
    }

    public function test_pelaksana_hanya_mengubah_laporannya_sendiri_dan_viewer_hanya_melihat(): void
    {
        $k = Kegiatan::firstOrFail();
        $this->actingAs($this->owner())->post($this->url("proyek/{$k->id}/log-harian"), $this->isian(['uraian' => 'Punya owner']));
        $log = LogHarian::where('uraian', 'Punya owner')->firstOrFail();
        $url = $this->url("proyek/{$k->id}/log-harian/{$log->id}");

        $this->actingAs($this->mandor())->get($url)->assertOk();
        $this->put($url, $this->isian(['uraian' => 'Diubah mandor']))->assertForbidden();
        $this->delete($url)->assertForbidden();

        $this->actingAs($this->anggota($this->demo, Peran::Viewer, 'viewer@demo.test'))->get($url)->assertOk();
        $this->from($url)->delete($url)->assertRedirect($url)->assertSessionHas('error');
        $this->assertSame('Punya owner', $log->fresh()->uraian);
    }

    public function test_laporan_tim_lain_tidak_terlihat(): void
    {
        $k = Kegiatan::firstOrFail();
        $log = $k->logHarian()->create(['tanggal' => now()->toDateString(), 'uraian' => 'Cor', 'team_id' => $k->team_id]);
        $lain = $this->timLain();
        $this->actingAs($this->anggota($lain, Peran::Owner, 'o2@x.test'));

        $this->get("/{$lain->slug}/laporan-harian")->assertOk()->assertDontSee($k->nama);
        $this->get("/{$lain->slug}/proyek/{$k->id}/log-harian/{$log->id}")->assertNotFound();
        $this->get("/{$lain->slug}/proyek/{$k->id}/laporan-harian/pdf?tanggal=".$log->tanggal->toDateString())->assertNotFound();
    }
}
