<?php

namespace Tests\Feature\Tim;

use App\Enums\Peran;
use App\Enums\StatusKontrak;
use App\Models\ActivityLog;
use App\Models\Kegiatan;
use App\Models\Kontrak;

class KontrakTest extends TimTestCase
{
    private function proyek(): Kegiatan
    {
        $k = Kegiatan::firstOrFail();
        $k->update([
            'pagu' => 450_000_000, 'lokasi' => 'Jl. Melati 5, Bandung', 'klien_nama' => 'Siti Rahma', 'klien_alamat' => 'Jl. Kenanga 1',
            'tanggal_mulai' => '2026-01-05', 'tanggal_selesai' => '2026-06-30',
        ]);

        return $k;
    }

    private function draft(): Kontrak
    {
        $this->actingAs($this->owner());
        $this->post($this->url('kontrak'), ['kegiatan_id' => $this->proyek()->id])->assertRedirect()->assertSessionHasNoErrors();

        return Kontrak::latest('id')->firstOrFail();
    }

    /** Persis yang dikirim editor bila tidak ada yang diubah. */
    private function isian(Kontrak $k, array $ubah = []): array
    {
        return array_replace_recursive([
            'nomor' => $k->nomor, 'judul' => $k->judul, 'jenis' => $k->jenis->value, 'tanggal' => $k->tanggal->toDateString(),
            'nilai' => (int) $k->nilai, 'data' => $k->data, 'pasal' => $k->pasal,
        ], $ubah);
    }

    public function test_draft_terisi_otomatis_dari_data_proyek(): void
    {
        $k = $this->draft();

        $this->assertSame(450_000_000, $k->nilai);
        $this->assertSame('Siti Rahma', $k->data['pihak1']['nama']);
        $this->assertSame('Jl. Melati 5, Bandung', $k->data['lokasi']);
        $naskah = collect($k->pasal)->pluck('isi')->implode("\n");
        $this->assertStringContainsString('450.000.000', $naskah);
        $this->assertStringContainsStringIgnoringCase('empat ratus lima puluh juta', $naskah);

        $this->get($this->url("kontrak/{$k->id}"))->assertOk()->assertSee('Siti Rahma')->assertSee($k->nomor);
    }

    public function test_pasal_otomatis_mengikuti_nilai_dan_pasal_yang_diedit_tidak_tertimpa(): void
    {
        $k = $this->draft();
        $pasal = $k->pasal;
        $pasal[0]['otomatis'] = false;
        $pasal[0]['isi'] = 'Isi yang saya tulis sendiri.';

        $this->put($this->url("kontrak/{$k->id}"), $this->isian($k, ['nilai' => 500_000_000, 'pasal' => $pasal]))
            ->assertRedirect()->assertSessionHasNoErrors();

        $k->refresh();
        $naskah = collect($k->pasal)->pluck('isi')->implode("\n");
        $this->assertSame('Isi yang saya tulis sendiri.', $k->pasal[0]['isi']);
        $this->assertStringContainsString('500.000.000', $naskah);
        $this->assertStringNotContainsString('450.000.000', $naskah);
    }

    public function test_pratinjau_memakai_isian_terbaru_tanpa_menyimpan(): void
    {
        $k = $this->draft();

        $r = $this->postJson($this->url("kontrak/{$k->id}/pratinjau"), $this->isian($k, ['judul' => 'Judul Belum Disimpan <script>x</script>']))->assertOk();
        $this->assertStringContainsString('Judul Belum Disimpan', $r->json('html'));
        $this->assertStringNotContainsString('<script>x', $r->json('html'));
        $this->assertNotSame('Judul Belum Disimpan', $k->fresh()->judul);
    }

    public function test_pdf_draft_dan_final(): void
    {
        $k = $this->draft();
        $this->assertStringStartsWith('%PDF', $this->get($this->url("kontrak/{$k->id}/pdf"))->assertOk()->getContent());

        $this->put($this->url("kontrak/{$k->id}"), $this->isian($k, ['data' => ['pihak2' => ['alamat' => '']]]))->assertSessionHasNoErrors();
        $this->patch($this->url("kontrak/{$k->id}/status"), ['final' => 1])->assertSessionHas('error');
        $this->assertSame(StatusKontrak::Draft, $k->fresh()->status);

        $this->put($this->url("kontrak/{$k->id}"), $this->isian($k, ['data' => [
            'kota' => 'Bandung', 'pihak1' => ['alamat' => 'Jl. Kenanga 1'], 'pihak2' => ['nama' => 'Budi', 'alamat' => 'Jl. Mawar 2'],
        ]]))->assertSessionHasNoErrors();
        $this->patch($this->url("kontrak/{$k->id}/status"), ['final' => 1])->assertSessionHas('success');
        $this->assertSame(StatusKontrak::Final, $k->fresh()->status);
        $this->assertStringStartsWith('%PDF', $this->get($this->url("kontrak/{$k->id}/pdf?unduh=1"))->assertOk()->getContent());
    }

    public function test_kontrak_final_terkunci_sampai_dibuka_kembali(): void
    {
        $k = $this->draft();
        $isian = $this->isian($k);
        $k->update(['status' => StatusKontrak::Final]);

        $this->put($this->url("kontrak/{$k->id}"), ['judul' => 'Diubah'] + $isian)->assertStatus(409);
        $this->delete($this->url("kontrak/{$k->id}"))->assertSessionHas('error');
        $this->assertNotSoftDeleted($k);

        $this->patch($this->url("kontrak/{$k->id}/status"), ['final' => 0])->assertSessionHas('success');
        $this->put($this->url("kontrak/{$k->id}"), ['judul' => 'Diubah'] + $isian)->assertSessionHasNoErrors();
        $this->assertSame('Diubah', $k->fresh()->judul);
    }

    public function test_hanya_pengelola_yang_boleh_membuka_kontrak(): void
    {
        $k = $this->draft();
        $this->actingAs($this->mandor());

        $this->get($this->url('kontrak'))->assertForbidden();
        $this->get($this->url("kontrak/{$k->id}"))->assertForbidden();
        $this->get($this->url("kontrak/{$k->id}/pdf"))->assertForbidden();
        $this->post($this->url('kontrak'), ['kegiatan_id' => $k->kegiatan_id])->assertForbidden();
        $this->get($this->url("proyek/{$k->kegiatan_id}?tab=kontrak"))->assertDontSee($k->nomor);
    }

    public function test_kontrak_tidak_bocor_ke_tim_lain(): void
    {
        $k = $this->draft();
        $lain = $this->timLain();
        $this->actingAs($this->anggota($lain, Peran::Owner, 'o2@x.test'));

        $this->get("/{$lain->slug}/kontrak")->assertOk()->assertDontSee($k->nomor);
        $this->get("/{$lain->slug}/kontrak/{$k->id}")->assertNotFound();
        $this->post("/{$lain->slug}/kontrak", ['kegiatan_id' => $k->kegiatan_id])->assertNotFound();
    }

    public function test_isi_kontrak_tidak_ikut_tersimpan_di_log_aktivitas(): void
    {
        $k = $this->draft();
        $this->put($this->url("kontrak/{$k->id}"), $this->isian($k, ['data' => ['pihak1' => ['identitas' => '3273999988887777']]]));
        $this->postJson($this->url("kontrak/{$k->id}/pratinjau"), $this->isian($k));

        $log = ActivityLog::where('modul', 'kontrak')->get();
        $this->assertCount(2, $log);
        $this->assertStringNotContainsString('3273999988887777', $log->toJson());
    }
}
