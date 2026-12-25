<?php

namespace Tests\Feature\Tim;

use App\Enums\JenisLaporan;
use App\Enums\Peran;
use App\Models\BahanBakuItem;
use App\Models\Kegiatan;
use App\Models\Pekerjaan;
use App\Services\Laporan\LaporanProyek;
use App\Services\Laporan\PenulisPdf;
use App\Services\Rab\RabCalculator;
use App\Support\Tenancy\TimAktif;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\Attributes\DataProvider;

class EksporLaporanTest extends TimTestCase
{
    /** @return array<string, array{string, int}> jenis => [jenis, banyak lembar Excel] */
    public static function jenis(): array
    {
        return ['rab' => ['rab', 2], 'progres' => ['progres', 2], 'material' => ['material', 1], 'belanja' => ['belanja', 1], 'lengkap' => ['lengkap', 6]];
    }

    private function proyek(): Kegiatan
    {
        return Kegiatan::query()->withoutGlobalScopes()->where('team_id', $this->demo->id)->oldest('id')->firstOrFail();
    }

    private function belanja(array $ubah = []): BahanBakuItem
    {
        return BahanBakuItem::create($ubah + [
            'kegiatan_id' => $this->proyek()->id, 'nama' => 'Semen', 'satuan' => 'zak', 'qty' => 10, 'harga_satuan' => 65000,
            'tanggal_beli' => '2026-03-10', 'toko' => 'TB Maju',
        ]);
    }

    private function buku(TestResponse $r): Spreadsheet
    {
        $berkas = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($berkas, $r->getContent());

        try {
            return IOFactory::createReader('Xlsx')->load($berkas);
        } finally {
            unlink($berkas);
        }
    }

    /** Baris pertama yang kolom $kolom-nya berisi $isi. */
    private function cariBaris(Worksheet $s, string $kolom, string $isi): int
    {
        foreach (range(1, $s->getHighestRow()) as $b) {
            if ((string) $s->getCell($kolom.$b)->getValue() === $isi) {
                return $b;
            }
        }

        $this->fail("\"{$isi}\" tidak ada di kolom {$kolom} lembar {$s->getTitle()}");
    }

    #[DataProvider('jenis')]
    public function test_tiap_laporan_terunduh_sebagai_pdf_dan_excel(string $jenis, int $lembar): void
    {
        $this->actingAs($this->owner());
        $this->belanja();
        $url = $this->url("proyek/{$this->proyek()->id}/ekspor/{$jenis}");

        $pdf = $this->get("{$url}?bentuk=pdf&unduh=1")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString('attachment', (string) $pdf->headers->get('Content-Disposition'));
        $this->assertStringContainsString('inline', (string) $this->get($url)->assertOk()->headers->get('Content-Disposition'));

        $excel = $this->get("{$url}?bentuk=excel")->assertOk();
        $this->assertStringContainsString('.xlsx', (string) $excel->headers->get('Content-Disposition'));
        $this->assertSame($lembar, $this->buku($excel)->getSheetCount());
    }

    public function test_jumlah_di_excel_sama_dengan_rab_di_aplikasi(): void
    {
        $this->actingAs($this->owner());
        $k = $this->proyek();
        $r = app(RabCalculator::class)->ringkasan($k);
        $buku = $this->buku($this->get($this->url("proyek/{$k->id}/ekspor/rab?bentuk=excel")));

        $rekap = $buku->getSheetByNameOrThrow('Rekapitulasi RAB');
        $b = $this->cariBaris($rekap, 'B', 'Jumlah total');
        $this->assertSame($r['jumlah_item'], (int) $rekap->getCell("C{$b}")->getCalculatedValue());
        $this->assertEqualsWithDelta(1.0, $rekap->getCell("D{$b}")->getCalculatedValue(), 0.0001);
        $this->assertSame($r['total_rab'], (int) $rekap->getCell("E{$b}")->getCalculatedValue());

        $rinci = $buku->getSheetByNameOrThrow('Rincian RAB');
        $b = $this->cariBaris($rinci, 'B', 'Jumlah total');
        // Rumus, bukan angka mati; dan jumlah per grup tidak terhitung dua kali.
        $this->assertStringStartsWith('=SUBTOTAL(9,', (string) $rinci->getCell("G{$b}")->getValue());
        $this->assertSame($r['total_rab'], (int) $rinci->getCell("G{$b}")->getCalculatedValue());
        // Nilai yang tersimpan di berkas ikut benar, untuk pembaca yang tidak menghitung rumus (pratinjau HP).
        $this->assertSame($r['total_rab'], (int) $rinci->getCell("G{$b}")->getOldCalculatedValue());
    }

    public function test_progres_tertimbang_bobot_dan_tidak_memuat_harga(): void
    {
        $this->actingAs($this->owner());
        $k = $this->proyek();
        $r = app(RabCalculator::class)->ringkasan($k);
        $lembar = app(LaporanProyek::class)->susun($k, JenisLaporan::Progres, $this->owner())[0];

        foreach ($lembar->tabel as $t) {
            $jumlah = $t->jumlahkan($t->baris(), $t->isiJumlah);
            $this->assertEqualsWithDelta(100, $jumlah['bobot'], 0.001);
            $this->assertEqualsWithDelta($r['progres'], $jumlah['progres'], 0.051);
            $this->assertEqualsWithDelta($jumlah['progres'], $jumlah['tercapai'], 0.001);
        }

        // Kolom jadwal hanya muncul bila ada item yang dijadwalkan.
        $this->assertArrayNotHasKey('mulai', $lembar->tabel[1]->kolom);
        Pekerjaan::where('kegiatan_id', $k->id)->firstOrFail()->update(['rencana_mulai' => '2026-03-02']);
        $lembar = app(LaporanProyek::class)->susun($k, JenisLaporan::Progres, $this->owner())[0];
        $this->assertArrayHasKey('mulai', $lembar->tabel[1]->kolom);

        $html = view('pdf.laporan-proyek', ['lembar' => [$lembar], 'kop' => $this->demo->kopSurat()])->render();
        $this->assertStringNotContainsString('Rp', $html);
        $this->assertStringNotContainsString(number_format($r['total_rab'], 0, ',', '.'), $html);
    }

    public function test_material_membandingkan_realisasi_dan_menyebut_belanja_di_luar_rab(): void
    {
        $this->actingAs($this->owner());
        $k = $this->proyek();
        $rekap = app(RabCalculator::class)->rekapMaterial($k);
        $this->belanja(['nama' => 'Paku payung', 'qty' => 1, 'harga_satuan' => 12345]);

        $buku = $this->buku($this->get($this->url("proyek/{$k->id}/ekspor/material?bentuk=excel")));
        $s = $buku->getSheet(0);
        $b = $this->cariBaris($s, 'B', 'Jumlah');
        $this->assertSame((int) $rekap->sum('subtotal'), (int) $s->getCell("E{$b}")->getCalculatedValue());
        $this->assertStringContainsString('Belanja Rp12.345 tidak masuk', (string) $s->getCell('A'.($b + 2))->getValue());
    }

    public function test_belanja_disaring_periode_dan_dikelompokkan_per_bulan(): void
    {
        $this->actingAs($this->owner());
        $k = $this->proyek();
        BahanBakuItem::where('kegiatan_id', $k->id)->get()->each->delete();
        $this->belanja(['nama' => 'Semen Januari', 'tanggal_beli' => '2026-01-31']);
        $this->belanja(['nama' => 'Semen Maret', 'pekerjaan_id' => Pekerjaan::where('kegiatan_id', $k->id)->firstOrFail()->id]);
        $this->belanja(['nama' => 'Semen tanpa tanggal', 'tanggal_beli' => null]);
        $url = $this->url("proyek/{$k->id}/ekspor/belanja?bentuk=excel");

        $s = $this->buku($this->get($url))->getSheet(0);
        $this->assertSame(1950000, (int) $s->getCell('J'.$this->cariBaris($s, 'B', 'Jumlah'))->getCalculatedValue());
        $this->cariBaris($s, 'B', 'Januari 2026');
        $this->cariBaris($s, 'B', 'Tanpa tanggal');

        $s = $this->buku($this->get("{$url}&dari=2026-03-01&sampai=2026-03-31"))->getSheet(0);
        $this->assertSame(650000, (int) $s->getCell('J'.$this->cariBaris($s, 'B', 'Jumlah'))->getCalculatedValue());
        $this->cariBaris($s, 'C', 'Semen Maret');

        $this->get("{$url}&dari=2020-01-01&sampai=2020-01-31")->assertRedirect()->assertSessionHas('warning');
        $this->get("{$url}&dari=2026-03-31&sampai=2026-03-01")->assertSessionHasErrors('sampai');
        $this->get("{$url}&dari=bukan-tanggal")->assertSessionHasErrors('dari');
    }

    public function test_teks_pengguna_tidak_menjadi_rumus_di_excel(): void
    {
        $this->actingAs($this->owner());
        $jahat = '=HYPERLINK("http://x.test","klik")';
        $this->belanja(['nama' => $jahat, 'toko' => '+1+1']);

        $s = $this->buku($this->get($this->url("proyek/{$this->proyek()->id}/ekspor/belanja?bentuk=excel")))->getSheet(0);
        $b = $this->cariBaris($s, 'C', $jahat);
        $this->assertSame(DataType::TYPE_STRING, $s->getCell("C{$b}")->getDataType());
        $this->assertSame(DataType::TYPE_STRING, $s->getCell("D{$b}")->getDataType());
    }

    public function test_rekap_proyek_mengikuti_saringan(): void
    {
        $this->actingAs($this->owner());
        Kegiatan::factory()->create(['nama' => 'Ruko Selatan', 'status' => 'selesai', 'pagu' => 125_000_000]);

        $s = $this->buku($this->get($this->url('proyek/ekspor?bentuk=excel')))->getSheet(0);
        $b = $this->cariBaris($s, 'B', 'Jumlah');
        $this->assertSame((int) Kegiatan::sum('pagu'), (int) $s->getCell("G{$b}")->getCalculatedValue());
        $this->assertSame((int) Pekerjaan::sum('total'), (int) $s->getCell("H{$b}")->getCalculatedValue());

        $s = $this->buku($this->get($this->url('proyek/ekspor?bentuk=excel&status=selesai&q=ruko')))->getSheet(0);
        $this->assertSame(125_000_000, (int) $s->getCell('G'.$this->cariBaris($s, 'B', 'Jumlah'))->getCalculatedValue());

        $this->get($this->url('proyek/ekspor?bentuk=pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get($this->url('proyek/ekspor?q=tidak-ada-sama-sekali'))->assertRedirect()->assertSessionHas('warning');
    }

    public function test_proyek_kosong_dan_bentuk_tak_dikenal_ditolak_dengan_pesan(): void
    {
        $this->actingAs($this->owner());
        $kosong = Kegiatan::factory()->create();

        foreach (['rab' => 'rab', 'progres' => 'ringkasan', 'material' => 'material', 'belanja' => 'belanja', 'lengkap' => 'ringkasan'] as $jenis => $tab) {
            $this->get($this->url("proyek/{$kosong->id}/ekspor/{$jenis}"))
                ->assertRedirect($this->url("proyek/{$kosong->id}?tab={$tab}"))->assertSessionHas('warning');
        }

        $this->get($this->url("proyek/{$kosong->id}/ekspor/rab?bentuk=csv"))->assertSessionHasErrors('bentuk');
        $this->get($this->url("proyek/{$kosong->id}/ekspor/laba"))->assertNotFound();
    }

    public function test_pdf_yang_terlalu_panjang_diarahkan_ke_excel(): void
    {
        $this->actingAs($this->owner());
        $k = $this->proyek();
        $baris = ['team_id' => $this->demo->id, 'kegiatan_id' => $k->id, 'nama' => 'Bata', 'satuan' => 'bh', 'qty' => 1, 'harga_satuan' => 1000, 'subtotal' => 1000, 'urutan' => 0];
        collect(array_fill(0, PenulisPdf::MAKS_BARIS + 1, $baris))->chunk(500)->each(fn ($b) => BahanBakuItem::insert($b->all()));

        $this->get($this->url("proyek/{$k->id}/ekspor/belanja?bentuk=pdf"))->assertRedirect()->assertSessionHas('warning');
        $this->get($this->url("proyek/{$k->id}/ekspor/belanja?bentuk=excel"))->assertOk();
    }

    public function test_viewer_dan_mandor_boleh_ekspor_dan_tombolnya_tampil(): void
    {
        $k = $this->proyek();

        foreach ([$this->mandor(), $this->anggota($this->demo, Peran::Viewer, 'viewer@demo.test')] as $user) {
            $this->actingAs($user);
            $this->get($this->url("proyek/{$k->id}?tab=rab"))->assertOk()->assertSee('Ekspor laporan')->assertSee("proyek/{$k->id}/ekspor/rab", false);
            $this->get($this->url('proyek'))->assertOk()->assertSee('Ekspor rekap');
            $this->get($this->url("proyek/{$k->id}/ekspor/rab?bentuk=excel"))->assertOk();
        }
    }

    public function test_langganan_habis_tetap_bisa_ekspor(): void
    {
        $k = $this->proyek();
        $this->demo->update(['lifetime' => false, 'aktif_sampai' => now()->subDays(3)]);

        $this->actingAs($this->owner());
        $this->get($this->url("proyek/{$k->id}/ekspor/rab?bentuk=excel"))->assertOk();
    }

    public function test_proyek_tim_lain_tidak_bisa_diekspor(): void
    {
        $lain = $this->timLain();
        $asing = TimAktif::dengan($lain, fn () => Kegiatan::factory()->create(['nama' => 'Rahasia Tim Lain']));
        $this->assertSame($lain->id, $asing->team_id);

        $this->actingAs($this->owner());
        $this->get($this->url("proyek/{$asing->id}/ekspor/rab"))->assertNotFound();

        $s = $this->buku($this->get($this->url('proyek/ekspor?bentuk=excel')))->getSheet(0);
        $this->assertNotContains('Rahasia Tim Lain', array_column($s->toArray(), 1));
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get($this->url("proyek/{$this->proyek()->id}/ekspor/rab"))->assertRedirect();
        $this->assertGuest();
    }
}
