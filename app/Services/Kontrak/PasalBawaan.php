<?php

declare(strict_types=1);

namespace App\Services\Kontrak;

use App\Enums\JenisKontrak;
use App\Models\Kontrak;
use App\Services\Rab\RabCalculator;
use App\Support\Dokumen\TeksDokumen;
use App\Support\Rupiah;
use App\Support\Terbilang;
use Illuminate\Support\Carbon;

/**
 * Isi baku pasal kontrak pemborongan, diisi dari data kontrak & RAB proyek.
 *
 * Rujukan antarpasal memakai judulnya, bukan nomornya: pengguna boleh
 * menambah, menghapus, dan mengurutkan ulang pasal.
 */
final class PasalBawaan
{
    public function __construct(private readonly RabCalculator $rab) {}

    /** @return array<string, array{kunci: string, judul: string, isi: string, otomatis: bool}> */
    public function susun(Kontrak $k): array
    {
        $pasal = [
            'lingkup' => ['Lingkup Pekerjaan', $this->lingkup($k)],
            'dasar' => ['Dasar Pelaksanaan Pekerjaan', $this->dasar()],
            'nilai' => ['Jenis dan Nilai Kontrak', $this->nilai($k)],
            'pembayaran' => ['Cara Pembayaran', $this->pembayaran($k)],
            'waktu' => ['Jangka Waktu Pelaksanaan', $this->waktu($k)],
            'pemeliharaan' => ['Serah Terima dan Masa Pemeliharaan', $this->pemeliharaan($k)],
            'kewajiban1' => ['Hak dan Kewajiban PIHAK PERTAMA', $this->kewajibanPertama()],
            'kewajiban2' => ['Hak dan Kewajiban PIHAK KEDUA', $this->kewajibanKedua()],
            'bahan' => ['Bahan, Peralatan, dan Tenaga Kerja', $this->bahan()],
            'pengawasan' => ['Pengawasan dan Pelaporan', $this->pengawasan($k)],
            'tambahkurang' => ['Pekerjaan Tambah dan Kurang', $this->tambahKurang($k)],
            'k3' => ['Keselamatan dan Kesehatan Kerja', $this->k3()],
            'denda' => ['Denda Keterlambatan', $this->denda($k)],
            'kahar' => ['Keadaan Kahar (Force Majeure)', $this->kahar()],
            'pemutusan' => ['Pemutusan Perjanjian', $this->pemutusan()],
            'sengketa' => ['Penyelesaian Perselisihan', $this->sengketa($k)],
            'penutup' => ['Penutup', $this->penutup()],
        ];

        return collect($pasal)->map(fn (array $p, string $kunci) => [
            'kunci' => $kunci, 'judul' => $p[0], 'isi' => $p[1], 'otomatis' => true,
        ])->all();
    }

    private function lingkup(Kontrak $k): string
    {
        $pekerjaan = TeksDokumen::isi($k->data['pekerjaan'] ?? null);
        $lokasi = TeksDokumen::isi($k->data['lokasi'] ?? null);

        $kategori = $k->kegiatan
            ? collect($this->rab->ringkasan($k->kegiatan)['per_kategori'])->pluck('label')->values()
            : collect();

        $rincian = $kategori->isEmpty()
            ? 'a. '.TeksDokumen::KOSONG.'.'
            : $kategori->map(fn (string $label, int $i) => chr(97 + $i).'. '.$label.($i === $kategori->count() - 1 ? '.' : ';'))->implode("\n");

        return "(1) PIHAK PERTAMA memberikan tugas kepada PIHAK KEDUA, dan PIHAK KEDUA menerima serta menyanggupi untuk melaksanakan pekerjaan **{$pekerjaan}** yang berlokasi di {$lokasi}.\n"
            ."(2) Lingkup pekerjaan sebagaimana dimaksud pada ayat (1) meliputi:\n{$rincian}\n"
            .'(3) Uraian dan volume pekerjaan mengikuti lampiran, gambar kerja, dan perubahan yang disetujui tertulis oleh PARA PIHAK.';
    }

    private function dasar(): string
    {
        return "Pekerjaan dilaksanakan berdasarkan dokumen berikut yang menjadi satu kesatuan dan bagian yang tidak terpisahkan dari Perjanjian ini:\n"
            ."a. Perjanjian ini beserta addendumnya (bila ada);\n"
            ."b. Rencana Anggaran Biaya (RAB) atau daftar volume pekerjaan;\n"
            ."c. gambar kerja (shop drawing) yang telah disetujui;\n"
            ."d. spesifikasi teknis dan syarat-syarat pekerjaan;\n"
            .'e. berita acara dan instruksi tertulis selama pelaksanaan.';
    }

    private function nilai(Kontrak $k): string
    {
        $nilai = $k->nilai > 0
            ? '**'.Rupiah::format($k->nilai).',-** ('.Terbilang::rupiah($k->nilai).')'
            : 'Rp'.TeksDokumen::KOSONG;

        $ppn = match ($k->data['ppn'] ?? 'termasuk') {
            'belum' => 'belum termasuk Pajak Pertambahan Nilai (PPN), yang ditambahkan sesuai tarif yang berlaku pada saat penagihan',
            'tanpa' => 'tidak memperhitungkan Pajak Pertambahan Nilai (PPN)',
            default => 'sudah termasuk Pajak Pertambahan Nilai (PPN)',
        };

        return "(1) Perjanjian ini menggunakan jenis kontrak **{$k->jenis->label()}**, yaitu {$k->jenis->penjelasan()}.\n"
            ."(2) Nilai kontrak disepakati sebesar {$nilai}.\n"
            ."(3) Nilai kontrak tersebut {$ppn}, serta sudah mencakup biaya bahan, upah, peralatan, dan keuntungan PIHAK KEDUA.\n"
            .'(4) Pajak dan pungutan lain yang timbul dari Perjanjian ini ditanggung masing-masing pihak sesuai peraturan perundang-undangan.';
    }

    private function pembayaran(Kontrak $k): string
    {
        $termin = PenyusunKontrak::rincianTermin($k);
        $baris = [];

        foreach ($termin as $i => $t) {
            $nominal = $k->nilai > 0 ? ' atau '.Rupiah::format($t['nominal']) : '';
            $baris[] = chr(97 + $i).'. '.TeksDokumen::isi($t['nama']).' sebesar '.Rupiah::persen($t['persen'])
                .$nominal.', dibayarkan '.TeksDokumen::isi($t['syarat']).($i === count($termin) - 1 ? '.' : ';');
        }

        $rekening = trim((string) ($k->data['pihak2']['rekening'] ?? ''));
        $tujuan = $rekening !== ''
            ? "melalui transfer ke rekening PIHAK KEDUA, yaitu {$rekening}"
            : 'melalui transfer ke rekening yang ditunjuk secara tertulis oleh PIHAK KEDUA';

        return "(1) Pembayaran nilai kontrak dilakukan secara bertahap sebagai berikut:\n"
            .($baris === [] ? 'a. '.TeksDokumen::KOSONG.'.' : implode("\n", $baris))."\n"
            ."(2) Setiap pembayaran diajukan PIHAK KEDUA secara tertulis dengan melampirkan berita acara kemajuan pekerjaan dan dokumentasi yang telah diperiksa bersama.\n"
            ."(3) PIHAK PERTAMA membayar paling lambat 7 (tujuh) hari kerja sejak permohonan pembayaran diterima lengkap, {$tujuan}.\n"
            .'(4) Pembayaran dianggap sah apabila telah diterima di rekening PIHAK KEDUA atau dibuktikan dengan kuitansi yang ditandatangani.';
    }

    private function waktu(Kontrak $k): string
    {
        $mulai = $this->tanggal($k->data['mulai'] ?? null);
        $selesai = $this->tanggal($k->data['selesai'] ?? null);
        $hari = $mulai && $selesai && $selesai->gte($mulai) ? (int) $mulai->diffInDays($selesai) + 1 : null;

        $durasi = $hari !== null ? "{$hari} (".Terbilang::angka($hari).')' : TeksDokumen::KOSONG;

        return "(1) Pekerjaan dilaksanakan dalam waktu {$durasi} hari kalender, terhitung sejak tanggal "
            .($mulai?->translatedFormat('d F Y') ?? TeksDokumen::KOSONG).' sampai dengan tanggal '
            .($selesai?->translatedFormat('d F Y') ?? TeksDokumen::KOSONG).".\n"
            ."(2) PIHAK KEDUA menyerahkan jadwal pelaksanaan (time schedule) kepada PIHAK PERTAMA paling lambat 7 (tujuh) hari setelah Perjanjian ini ditandatangani.\n"
            ."(3) Perpanjangan waktu hanya dapat diberikan atas persetujuan tertulis PIHAK PERTAMA, antara lain karena:\na. pekerjaan tambah atau perubahan gambar atas permintaan PIHAK PERTAMA;\nb. keterlambatan pembayaran atau penyerahan lahan oleh PIHAK PERTAMA;\nc. keadaan kahar.";
    }

    private function pemeliharaan(Kontrak $k): string
    {
        $hari = (int) ($k->data['pemeliharaan_hari'] ?? 0);

        if ($hari <= 0) {
            return "(1) Setelah pekerjaan selesai 100% (seratus persen), PARA PIHAK memeriksa hasil pekerjaan bersama-sama dan menandatangani Berita Acara Serah Terima (BAST).\n"
                .'(2) Cacat atau kekurangan yang ditemukan saat pemeriksaan wajib diperbaiki PIHAK KEDUA sebelum BAST ditandatangani.';
        }

        return "(1) Setelah pekerjaan selesai 100% (seratus persen), PARA PIHAK memeriksa hasil pekerjaan bersama-sama dan menandatangani Berita Acara Serah Terima Pertama (BAST-1).\n"
            ."(2) Masa pemeliharaan ditetapkan selama {$hari} (".Terbilang::angka($hari).") hari kalender sejak BAST-1 ditandatangani.\n"
            ."(3) Selama masa pemeliharaan, PIHAK KEDUA wajib memperbaiki cacat atau kerusakan akibat mutu bahan maupun pelaksanaan atas biayanya sendiri, kecuali kerusakan karena kesalahan pemakaian.\n"
            .'(4) Setelah masa pemeliharaan berakhir dan seluruh perbaikan selesai, PARA PIHAK menandatangani Berita Acara Serah Terima Kedua (BAST-2).';
    }

    private function kewajibanPertama(): string
    {
        return "(1) PIHAK PERTAMA berhak:\na. mengawasi dan memeriksa pelaksanaan pekerjaan;\nb. menerima laporan kemajuan pekerjaan secara berkala;\nc. menolak bahan atau hasil pekerjaan yang tidak sesuai dengan gambar dan spesifikasi.\n"
            ."(2) PIHAK PERTAMA berkewajiban:\na. menyerahkan lokasi pekerjaan dalam keadaan siap dan bebas sengketa;\nb. menyediakan gambar, data, dan keputusan yang diperlukan tepat waktu;\nc. membayar pekerjaan sesuai ketentuan Cara Pembayaran;\nd. mengurus perizinan bangunan yang menjadi kewajiban pemilik.";
    }

    private function kewajibanKedua(): string
    {
        return "(1) PIHAK KEDUA berhak:\na. menerima pembayaran sesuai ketentuan Cara Pembayaran;\nb. memperoleh akses ke lokasi serta data yang diperlukan untuk pelaksanaan pekerjaan;\nc. mengajukan perpanjangan waktu dan biaya atas perubahan yang diminta PIHAK PERTAMA.\n"
            ."(2) PIHAK KEDUA berkewajiban:\na. melaksanakan pekerjaan sesuai gambar, spesifikasi, mutu, dan waktu yang disepakati;\nb. menempatkan penanggung jawab lapangan yang cakap selama pekerjaan berlangsung;\nc. menjaga kebersihan, keamanan, dan ketertiban lokasi pekerjaan;\nd. tidak mengalihkan seluruh pekerjaan kepada pihak lain tanpa persetujuan tertulis PIHAK PERTAMA.";
    }

    private function bahan(): string
    {
        return "(1) Bahan, peralatan, dan tenaga kerja disediakan oleh PIHAK KEDUA, kecuali yang secara tertulis dinyatakan disediakan PIHAK PERTAMA.\n"
            ."(2) Bahan yang digunakan harus sesuai spesifikasi dan disetujui PIHAK PERTAMA sebelum dipasang.\n"
            ."(3) Bahan yang ditolak wajib dikeluarkan dari lokasi paling lambat 2 (dua) hari sejak penolakan.\n"
            .'(4) Penggantian merek atau jenis bahan karena kelangkaan harus mendapat persetujuan tertulis dan bermutu sekurang-kurangnya setara.';
    }

    private function pengawasan(Kontrak $k): string
    {
        $konsultan = trim((string) ($k->kegiatan->konsultan_pengawas ?? ''));
        $pengawas = $konsultan !== '' ? "{$konsultan} selaku konsultan pengawas" : 'wakil yang ditunjuk secara tertulis';

        return "(1) Pengawasan pekerjaan dilakukan oleh PIHAK PERTAMA atau {$pengawas}.\n"
            ."(2) PIHAK KEDUA membuat laporan harian yang memuat jumlah tenaga kerja, bahan, peralatan, cuaca, pekerjaan yang dilaksanakan, kendala, dan dokumentasi.\n"
            .'(3) Pekerjaan mengacu pada gambar kerja (shop drawing) revisi terakhir yang telah disetujui.';
    }

    private function tambahKurang(Kontrak $k): string
    {
        $dasar = $k->jenis === JenisKontrak::LumpSum
            ? 'Karena kontrak bersifat lump sum, perbedaan volume tanpa perubahan lingkup, gambar, atau spesifikasi tidak menjadi pekerjaan tambah maupun kurang.'
            : 'Selisih volume hasil pengukuran bersama terhadap daftar volume diperhitungkan memakai harga satuan yang disepakati.';

        return "(1) Pekerjaan tambah atau kurang hanya sah apabila diperintahkan atau disetujui secara tertulis oleh PIHAK PERTAMA sebelum dilaksanakan.\n"
            ."(2) Harga pekerjaan tambah atau kurang dihitung berdasarkan harga satuan dalam RAB; pekerjaan yang belum ada harga satuannya disepakati lebih dahulu oleh PARA PIHAK.\n"
            ."(3) {$dasar}\n"
            .'(4) Perubahan nilai dan waktu akibat pekerjaan tambah atau kurang dituangkan dalam addendum.';
    }

    private function k3(): string
    {
        return "(1) PIHAK KEDUA wajib menerapkan keselamatan dan kesehatan kerja (K3) serta menyediakan alat pelindung diri bagi seluruh pekerjanya.\n"
            ."(2) PIHAK KEDUA mengikutsertakan pekerjanya dalam program jaminan sosial ketenagakerjaan sesuai peraturan yang berlaku.\n"
            .'(3) Kecelakaan kerja dan kerugian pihak ketiga akibat kelalaian PIHAK KEDUA menjadi tanggung jawab PIHAK KEDUA.';
    }

    private function denda(Kontrak $k): string
    {
        $permil = (float) ($k->data['denda_permil'] ?? 0);
        $maks = (float) ($k->data['denda_maks'] ?? 0);

        if ($permil <= 0) {
            return 'Keterlambatan yang disebabkan kelalaian salah satu pihak diselesaikan secara musyawarah berdasarkan kerugian nyata yang timbul.';
        }

        $angka = str_replace('%', '', Rupiah::persen($permil));
        $perHari = $k->nilai > 0 ? ' atau '.Rupiah::format($k->nilai * $permil / 1000) : '';
        $batas = $maks > 0 ? ', dengan jumlah denda paling banyak '.Rupiah::persen($maks).' dari nilai kontrak' : '';

        return "(1) Apabila PIHAK KEDUA terlambat menyelesaikan pekerjaan karena kelalaiannya, PIHAK KEDUA dikenakan denda sebesar {$angka}‰ (per mil) dari nilai kontrak{$perHari} untuk setiap hari keterlambatan{$batas}.\n"
            ."(2) Denda diperhitungkan dengan pembayaran yang belum dilakukan.\n"
            .'(3) Apabila PIHAK PERTAMA terlambat membayar melebihi batas waktu dalam ketentuan Cara Pembayaran, waktu pelaksanaan diperpanjang sekurang-kurangnya selama keterlambatan tersebut.';
    }

    private function kahar(): string
    {
        return "(1) Keadaan kahar adalah peristiwa di luar kekuasaan PARA PIHAK yang secara langsung menghambat pekerjaan, antara lain bencana alam, kebakaran, wabah, huru-hara, dan kebijakan pemerintah.\n"
            ."(2) Pihak yang mengalami keadaan kahar memberitahukan secara tertulis kepada pihak lainnya paling lambat 7 (tujuh) hari kalender sejak kejadian, disertai bukti yang layak.\n"
            .'(3) Kewajiban yang tertunda karena keadaan kahar tidak dikenakan denda, dan penyesuaian waktu maupun biaya disepakati bersama.';
    }

    private function pemutusan(): string
    {
        return "(1) PIHAK PERTAMA dapat memutuskan Perjanjian ini setelah 3 (tiga) kali peringatan tertulis dengan jarak masing-masing 7 (tujuh) hari kalender, apabila PIHAK KEDUA:\na. tidak memulai pekerjaan tanpa alasan yang dapat diterima;\nb. menghentikan pekerjaan lebih dari 14 (empat belas) hari kalender berturut-turut;\nc. berulang kali tidak memenuhi mutu yang disepakati.\n"
            ."(2) PIHAK KEDUA dapat menghentikan pekerjaan atau memutuskan Perjanjian ini setelah 3 (tiga) kali peringatan tertulis apabila PIHAK PERTAMA tidak memenuhi kewajiban pembayarannya.\n"
            .'(3) Dalam hal pemutusan, PARA PIHAK menghitung bersama prestasi pekerjaan yang telah selesai dan menyelesaikan hak serta kewajiban masing-masing berdasarkan hasil perhitungan tersebut.';
    }

    private function sengketa(Kontrak $k): string
    {
        $pengadilan = TeksDokumen::isi($k->data['pengadilan'] ?? null);

        return "(1) Perselisihan yang timbul dari Perjanjian ini diselesaikan terlebih dahulu secara musyawarah untuk mufakat.\n"
            ."(2) Apabila musyawarah tidak mencapai mufakat dalam 30 (tiga puluh) hari kalender, PARA PIHAK sepakat memilih penyelesaian melalui {$pengadilan}.\n"
            .'(3) Selama proses penyelesaian perselisihan, PARA PIHAK tetap melaksanakan kewajiban yang tidak dipersengketakan.';
    }

    private function penutup(): string
    {
        return "(1) Hal-hal yang belum diatur atau perlu diubah dituangkan dalam addendum yang ditandatangani PARA PIHAK dan menjadi bagian yang tidak terpisahkan dari Perjanjian ini.\n"
            ."(2) Perjanjian ini tunduk pada hukum Republik Indonesia, termasuk Undang-Undang Nomor 2 Tahun 2017 tentang Jasa Konstruksi beserta perubahannya.\n"
            .'(3) Perjanjian ini dibuat dalam rangkap 2 (dua) bermeterai cukup yang masing-masing mempunyai kekuatan hukum yang sama, dan mulai berlaku sejak ditandatangani PARA PIHAK dalam keadaan sadar serta tanpa paksaan.';
    }

    private function tanggal(?string $nilai): ?Carbon
    {
        return filled($nilai) ? Carbon::parse($nilai) : null;
    }
}
