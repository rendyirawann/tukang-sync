<?php

namespace Tests\Feature\Tim;

use App\Enums\Peran;
use App\Enums\StatusShopDrawing;
use App\Models\Kegiatan;
use App\Models\Pekerjaan;
use App\Models\ShopDrawing;
use App\Models\ShopDrawingRevisi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ShopDrawingTest extends TimTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(ShopDrawingRevisi::DISK);
    }

    /** Berkas sungguhan: UploadedFile::fake() menebak MIME dari namanya, bukan dari isinya. */
    private function berkas(string $nama, string $isi): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'sd');
        file_put_contents($path, $isi);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $nama, null, null, true);
    }

    private function pdf(): UploadedFile
    {
        return $this->berkas('denah.pdf', "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF");
    }

    /** @return array<string, mixed> */
    private function isian(array $ubah = []): array
    {
        return $ubah + ['nomor' => 'SD-STR-001', 'judul' => 'Denah pondasi', 'disiplin' => 'struktur', 'skala' => '1:100', 'berkas' => $this->pdf()];
    }

    private function terbit(): ShopDrawing
    {
        $k = Kegiatan::firstOrFail();
        $this->actingAs($this->mandor())->post($this->url("proyek/{$k->id}/shop-drawing"), $this->isian())->assertRedirect()->assertSessionHasNoErrors();

        return ShopDrawing::where('nomor', 'SD-STR-001')->firstOrFail();
    }

    private function alamat(ShopDrawing $g, string $sisa = ''): string
    {
        return $this->url("proyek/{$g->kegiatan_id}/shop-drawing/{$g->id}{$sisa}");
    }

    public function test_unggah_menjadi_r0_dan_tampil(): void
    {
        $g = $this->terbit();
        $r = $g->revisiTerakhir;

        $this->assertSame('R0', $r->label());
        $this->assertSame(StatusShopDrawing::Diajukan, $g->status);
        Storage::disk(ShopDrawingRevisi::DISK)->assertExists($r->path);
        $this->assertStringNotContainsString('denah', $r->path);

        $this->get($this->alamat($g))->assertOk()->assertSee('Denah pondasi')->assertSee('R0');
        $this->get($this->url('shop-drawing'))->assertOk()->assertSee('SD-STR-001');
        $this->get($this->alamat($g, "/revisi/{$r->id}/berkas"))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_berkas_palsu_ditolak(): void
    {
        $this->actingAs($this->mandor());
        $url = $this->url('proyek/'.Kegiatan::firstOrFail()->id.'/shop-drawing');
        $php = '<?php echo 1;';

        foreach (['shell.php', 'shell.pdf', 'shell.dwg'] as $nama) {
            $this->post($url, $this->isian(['berkas' => $this->berkas($nama, $php)]))->assertSessionHasErrors('berkas');
        }
        $this->post($url, $this->isian(['berkas' => UploadedFile::fake()->create('besar.pdf', 10241, 'application/pdf')]))->assertSessionHasErrors('berkas');
        $this->assertSame(0, ShopDrawing::count());
    }

    public function test_dwg_diterima_dan_selalu_diunduh(): void
    {
        $this->actingAs($this->mandor());
        $k = Kegiatan::firstOrFail();
        $this->post($this->url("proyek/{$k->id}/shop-drawing"), $this->isian(['berkas' => $this->berkas('denah.dwg', 'AC1032'.str_repeat("\0", 64))]))
            ->assertSessionHasNoErrors();
        $g = ShopDrawing::firstOrFail();

        $this->get($this->alamat($g))->assertOk();
        $this->get($this->alamat($g, "/revisi/{$g->revisiTerakhir->id}/berkas"))->assertOk()->assertDownload('SD-STR-001-R0.dwg');
    }

    public function test_alur_tinjau_dan_revisi(): void
    {
        $g = $this->terbit();

        // Pelaksana tidak meninjau gambarnya sendiri.
        $this->patch($this->alamat($g, '/tinjau'), ['keputusan' => 'disetujui'])->assertForbidden();

        $this->actingAs($this->owner());
        $this->patch($this->alamat($g, '/tinjau'), ['keputusan' => 'revisi'])->assertSessionHasErrors('catatan_tinjauan');
        $this->patch($this->alamat($g, '/tinjau'), ['keputusan' => 'revisi', 'catatan_tinjauan' => 'Tulangan pojok kurang'])->assertSessionHasNoErrors();
        $this->assertSame(StatusShopDrawing::Revisi, $g->fresh()->status);

        $this->actingAs($this->mandor())->get($this->alamat($g))->assertSee('Tulangan pojok kurang');
        $this->post($this->alamat($g, '/revisi'), ['berkas' => $this->pdf(), 'catatan' => 'Tulangan ditambah'])->assertSessionHasNoErrors();
        $g->refresh();
        $this->assertSame('R1', $g->revisiTerakhir->label());
        $this->assertSame(StatusShopDrawing::Diajukan, $g->status);

        $this->actingAs($this->owner())->patch($this->alamat($g, '/tinjau'), ['keputusan' => 'disetujui'])->assertSessionHasNoErrors();
        $this->assertSame(StatusShopDrawing::Disetujui, $g->fresh()->status);
        $this->assertSame(StatusShopDrawing::Revisi, $g->revisi()->where('nomor', 0)->first()->status);
    }

    public function test_nomor_kembar_dan_item_rab_proyek_lain_ditolak(): void
    {
        $g = $this->terbit();
        $url = $this->url("proyek/{$g->kegiatan_id}/shop-drawing");
        $this->post($url, $this->isian())->assertSessionHasErrors('nomor');

        $this->actingAs($this->owner())->post($this->url('proyek'), ['nama' => 'Proyek B', 'status' => 'berjalan']);
        $b = Kegiatan::where('nama', 'Proyek B')->firstOrFail();
        $this->post($this->url("proyek/{$b->id}/shop-drawing"), $this->isian(['pekerjaan_id' => Pekerjaan::firstOrFail()->id]))->assertSessionHasErrors('pekerjaan_id');
        $this->get($this->url("proyek/{$b->id}/shop-drawing/{$g->id}"))->assertNotFound();
    }

    public function test_viewer_melihat_tetapi_tidak_mengunggah_atau_menghapus(): void
    {
        $g = $this->terbit();
        $this->actingAs($this->anggota($this->demo, Peran::Viewer, 'viewer@demo.test'));

        $this->get($this->alamat($g))->assertOk()->assertDontSee('Unggah revisi');
        $this->from($this->alamat($g))->post($this->alamat($g, '/revisi'), ['berkas' => $this->pdf()])->assertSessionHas('error');
        $this->from($this->alamat($g))->delete($this->alamat($g))->assertSessionHas('error');
        $this->assertSame(1, $g->revisi()->count());
        $this->assertNotSoftDeleted($g);
    }

    public function test_gambar_tidak_bocor_ke_tim_lain(): void
    {
        $g = $this->terbit();
        $r = $g->revisiTerakhir;
        $lain = $this->timLain();
        $this->actingAs($this->anggota($lain, Peran::Owner, 'o2@x.test'));

        $this->get("/{$lain->slug}/shop-drawing")->assertOk()->assertDontSee('SD-STR-001');
        $this->get("/{$lain->slug}/proyek/{$g->kegiatan_id}/shop-drawing/{$g->id}")->assertNotFound();
        $this->get("/{$lain->slug}/proyek/{$g->kegiatan_id}/shop-drawing/{$g->id}/revisi/{$r->id}/berkas")->assertNotFound();
    }
}
