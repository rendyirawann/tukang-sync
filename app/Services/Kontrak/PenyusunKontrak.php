<?php

declare(strict_types=1);

namespace App\Services\Kontrak;

use App\Enums\JenisKontrak;
use App\Enums\StatusKontrak;
use App\Models\Kegiatan;
use App\Models\Kontrak;
use App\Models\Pekerjaan;
use App\Models\ShopDrawing;
use App\Models\Team;
use App\Models\User;
use App\Services\Rab\RabCalculator;
use App\Support\Dokumen\TeksDokumen;
use App\Support\Terbilang;
use Illuminate\Support\Carbon;

/**
 * Menyusun draft kontrak dari data proyek yang sudah ada, dan menjaga
 * naskahnya tetap sinkron dengan data selama masih draft.
 *
 * Tiap pasal punya penanda `otomatis`. Selama belum disentuh pengguna,
 * isinya disusun ulang setiap kali data (nilai, termin, tanggal, …) berubah.
 * Begitu diedit, isinya milik pengguna dan tidak pernah ditimpa.
 */
final class PenyusunKontrak
{
    public const PPN = ['termasuk' => 'Sudah termasuk PPN', 'belum' => 'Belum termasuk PPN', 'tanpa' => 'Tanpa PPN'];

    public const LAMPIRAN_RAB = [
        'lingkup' => 'Uraian & volume (tanpa harga)',
        'harga' => 'RAB lengkap dengan harga',
        'tanpa' => 'Tidak dilampirkan',
    ];

    /** Uang muka 30%, dua termin progres, retensi 5%: susunan yang lazim. */
    private const TERMIN_BAWAAN = [
        ['nama' => 'Uang muka', 'persen' => 30, 'syarat' => 'setelah Perjanjian ini ditandatangani'],
        ['nama' => 'Termin I', 'persen' => 35, 'syarat' => 'setelah kemajuan fisik pekerjaan mencapai 50%'],
        ['nama' => 'Termin II', 'persen' => 30, 'syarat' => 'setelah pekerjaan selesai 100% dan BAST-1 ditandatangani'],
        ['nama' => 'Retensi', 'persen' => 5, 'syarat' => 'setelah masa pemeliharaan berakhir dan BAST-2 ditandatangani'],
    ];

    public function __construct(
        private readonly RabCalculator $rab,
        private readonly PasalBawaan $pasalBawaan,
    ) {}

    public function buat(Kegiatan $kegiatan, Team $tim, User $user): Kontrak
    {
        $kontrak = new Kontrak([
            'kegiatan_id' => $kegiatan->id,
            'nomor' => $this->nomorBaru($tim),
            'judul' => 'Surat Perjanjian Pemborongan Pekerjaan',
            'jenis' => JenisKontrak::LumpSum,
            'status' => StatusKontrak::Draft,
            'tanggal' => now()->toDateString(),
            'nilai' => $this->nilaiAwal($kegiatan),
            'data' => $this->dataAwal($kegiatan, $tim),
            'created_by' => $user->id,
        ]);
        $kontrak->setRelation('kegiatan', $kegiatan);
        $kontrak->pasal = array_values($this->pasalBawaan->susun($kontrak));
        $kontrak->save();

        return $kontrak;
    }

    /**
     * Mengisi kontrak dengan masukan editor tanpa menyimpannya, supaya
     * pratinjau langsung dan penyimpanan memakai jalur yang persis sama.
     *
     * @param  array<string, mixed>  $masukan  hasil validasi KontrakRequest
     */
    public function terapkan(Kontrak $kontrak, array $masukan): Kontrak
    {
        $kontrak->fill([
            'nomor' => $masukan['nomor'],
            'judul' => $masukan['judul'],
            'jenis' => $masukan['jenis'],
            'tanggal' => $masukan['tanggal'],
            'nilai' => (int) $masukan['nilai'],
            'data' => $this->rapikanData($masukan['data'] ?? []),
        ]);

        $bawaan = $this->pasalBawaan->susun($kontrak);
        $terpakai = [];
        $pasal = [];

        foreach ($masukan['pasal'] ?? [] as $p) {
            $kunci = $p['kunci'] ?? null;
            $kunci = isset($bawaan[$kunci]) && ! isset($terpakai[$kunci]) ? $kunci : null;

            if ($kunci !== null) {
                $terpakai[$kunci] = true;

                if (! empty($p['otomatis'])) {
                    $pasal[] = $bawaan[$kunci];

                    continue;
                }
            }

            $pasal[] = [
                'kunci' => $kunci,
                'judul' => trim((string) ($p['judul'] ?? '')) ?: 'Ketentuan Lain',
                'isi' => trim(str_replace("\r\n", "\n", (string) ($p['isi'] ?? ''))),
                'otomatis' => false,
            ];
        }

        $kontrak->pasal = $pasal;

        return $kontrak;
    }

    /** Mengembalikan seluruh pasal ke susunan baku dari data terkini. */
    public function susunUlang(Kontrak $kontrak): Kontrak
    {
        $kontrak->pasal = array_values($this->pasalBawaan->susun($kontrak));
        $kontrak->save();

        return $kontrak;
    }

    public function finalkan(Kontrak $kontrak): Kontrak
    {
        $kontrak->snapshot = $this->lampiranTerkini($kontrak);
        $kontrak->status = StatusKontrak::Final;
        $kontrak->difinalkan_pada = now();
        $kontrak->save();

        return $kontrak;
    }

    public function bukaKembali(Kontrak $kontrak): Kontrak
    {
        $kontrak->update(['status' => StatusKontrak::Draft, 'snapshot' => null, 'difinalkan_pada' => null]);

        return $kontrak;
    }

    /**
     * Data yang masih kosong. Draft boleh disimpan dalam keadaan ini,
     * tetapi kontrak tidak bisa difinalkan.
     *
     * @return list<string>
     */
    public function kekurangan(Kontrak $kontrak): array
    {
        $d = $kontrak->data;
        $wajib = [
            'Nama Pihak Pertama (pemberi tugas)' => $d['pihak1']['nama'] ?? null,
            'Alamat Pihak Pertama' => $d['pihak1']['alamat'] ?? null,
            'Nama Pihak Kedua (pelaksana)' => $d['pihak2']['nama'] ?? null,
            'Alamat Pihak Kedua' => $d['pihak2']['alamat'] ?? null,
            'Nama pekerjaan' => $d['pekerjaan'] ?? null,
            'Lokasi pekerjaan' => $d['lokasi'] ?? null,
            'Nilai kontrak' => $kontrak->nilai > 0 ? 'ada' : null,
            'Tanggal mulai' => $d['mulai'] ?? null,
            'Tanggal selesai' => $d['selesai'] ?? null,
            'Kota penandatanganan' => $d['kota'] ?? null,
        ];

        $kurang = array_keys(array_filter($wajib, fn ($v) => blank($v)));

        if (abs(self::totalTermin($d['termin'] ?? []) - 100) > 0.001) {
            $kurang[] = 'Total termin pembayaran harus 100%';
        }

        return $kurang;
    }

    /**
     * Data siap tampil untuk view dokumen (pratinjau maupun PDF).
     *
     * @return array<string, mixed>
     */
    public function dokumen(Kontrak $kontrak, Team $tim): array
    {
        $lampiran = $kontrak->isFinal() && $kontrak->snapshot !== null
            ? $kontrak->snapshot
            : $this->lampiranTerkini($kontrak);

        return [
            'k' => $kontrak,
            'd' => $kontrak->data,
            'kop' => $tim->kopSurat(),
            'pembuka' => Terbilang::tanggal($kontrak->tanggal),
            'rab' => $lampiran['rab'] ?? null,
            'gambar' => $lampiran['gambar'] ?? [],
            'fontUnicode' => TeksDokumen::butuhFontUnicode((string) json_encode(
                [$kontrak->judul, $kontrak->nomor, $kontrak->data, $kontrak->pasal, $lampiran, $tim->kopSurat()],
                JSON_UNESCAPED_UNICODE,
            )),
        ];
    }

    /**
     * Termin beserta nominalnya. Selisih pembulatan masuk ke termin
     * terakhir, sehingga jumlahnya selalu tepat sama dengan nilai kontrak.
     *
     * @return list<array{nama: string, persen: float, syarat: string, nominal: int}>
     */
    public static function rincianTermin(Kontrak $kontrak): array
    {
        $termin = array_values($kontrak->data['termin'] ?? []);
        $genap = abs(self::totalTermin($termin) - 100) < 0.001;
        $sisa = $kontrak->nilai;
        $hasil = [];

        foreach ($termin as $i => $t) {
            $persen = (float) ($t['persen'] ?? 0);
            $nominal = $genap && $i === count($termin) - 1 ? $sisa : (int) round($kontrak->nilai * $persen / 100);
            $sisa -= $nominal;
            $hasil[] = ['nama' => (string) ($t['nama'] ?? ''), 'persen' => $persen, 'syarat' => (string) ($t['syarat'] ?? ''), 'nominal' => $nominal];
        }

        return $hasil;
    }

    /** @param array<int, array<string, mixed>> $termin */
    public static function totalTermin(array $termin): float
    {
        return (float) array_sum(array_map(fn ($t) => (float) ($t['persen'] ?? 0), $termin));
    }

    // ------------------------------------------------------------------

    private function nilaiAwal(Kegiatan $kegiatan): int
    {
        return $kegiatan->pagu > 0 ? $kegiatan->pagu : (int) $kegiatan->pekerjaan()->sum('total');
    }

    /** @return array<string, mixed> */
    private function dataAwal(Kegiatan $k, Team $tim): array
    {
        $pemilik = $tim->pemilik();

        return $this->rapikanData([
            'pekerjaan' => $k->nama,
            'lokasi' => $k->lokasi,
            'pihak1' => [
                'nama' => $k->klien_nama, 'jabatan' => $k->klien_jabatan, 'identitas' => $k->klien_identitas,
                'alamat' => $k->klien_alamat, 'telepon' => $k->klien_telepon,
            ],
            'pihak2' => [
                'nama' => $pemilik?->name, 'jabatan' => $pemilik?->jabatan, 'perusahaan' => $tim->nama,
                'alamat' => trim(implode(', ', array_filter([$tim->alamat, $tim->kota]))), 'telepon' => $tim->no_wa,
            ],
            // Pagu di perhitungan taksasi sudah mengandung PPN bila tarifnya diisi.
            'ppn' => (float) $k->rate_ppn > 0 ? 'termasuk' : 'tanpa',
            'mulai' => $k->tanggal_mulai?->toDateString(),
            'selesai' => $k->tanggal_selesai?->toDateString(),
            'termin' => self::TERMIN_BAWAAN,
            'pemeliharaan_hari' => 90,
            'denda_permil' => 1,
            'denda_maks' => 5,
            'kota' => $tim->kota,
            'pengadilan' => $tim->kota ? 'Pengadilan Negeri '.$tim->kota : null,
            // RAB di aplikasi adalah biaya internal; menampilkan harganya ke
            // klien membuka margin, jadi bawaannya hanya uraian & volume.
            'lampiran_rab' => 'lingkup',
            'lampiran_gambar' => true,
        ]);
    }

    /**
     * Menyeragamkan bentuk JSON `data`, sehingga view tidak perlu menebak
     * kunci mana yang ada.
     *
     * @param  array<string, mixed>  $d
     * @return array<string, mixed>
     */
    private function rapikanData(array $d): array
    {
        $teks = fn ($v): string => trim((string) $v);
        $pihak = fn (array $p, array $kolom): array => collect($kolom)->mapWithKeys(fn (string $k) => [$k => $teks($p[$k] ?? '')])->all();

        return [
            'pekerjaan' => $teks($d['pekerjaan'] ?? ''),
            'lokasi' => $teks($d['lokasi'] ?? ''),
            'pihak1' => $pihak($d['pihak1'] ?? [], ['nama', 'jabatan', 'perusahaan', 'identitas', 'alamat', 'telepon']),
            'pihak2' => $pihak($d['pihak2'] ?? [], ['nama', 'jabatan', 'perusahaan', 'identitas', 'alamat', 'telepon', 'rekening']),
            'ppn' => isset(self::PPN[$d['ppn'] ?? '']) ? $d['ppn'] : 'termasuk',
            'mulai' => filled($d['mulai'] ?? null) ? Carbon::parse($d['mulai'])->toDateString() : null,
            'selesai' => filled($d['selesai'] ?? null) ? Carbon::parse($d['selesai'])->toDateString() : null,
            'termin' => collect($d['termin'] ?? [])
                ->map(fn ($t) => ['nama' => $teks($t['nama'] ?? ''), 'persen' => (float) ($t['persen'] ?? 0), 'syarat' => $teks($t['syarat'] ?? '')])
                ->filter(fn (array $t) => $t['nama'] !== '' || $t['persen'] > 0)
                ->values()->all(),
            'pemeliharaan_hari' => (int) ($d['pemeliharaan_hari'] ?? 0),
            'denda_permil' => (float) ($d['denda_permil'] ?? 0),
            'denda_maks' => (float) ($d['denda_maks'] ?? 0),
            'kota' => $teks($d['kota'] ?? ''),
            'pengadilan' => $teks($d['pengadilan'] ?? ''),
            'lampiran_rab' => isset(self::LAMPIRAN_RAB[$d['lampiran_rab'] ?? '']) ? $d['lampiran_rab'] : 'lingkup',
            'lampiran_gambar' => (bool) ($d['lampiran_gambar'] ?? false),
        ];
    }

    /** @return array{rab: array<string, mixed>|null, gambar: list<array<string, string>>} */
    private function lampiranTerkini(Kontrak $kontrak): array
    {
        $kegiatan = $kontrak->kegiatan;
        $mode = $kontrak->data['lampiran_rab'] ?? 'tanpa';
        $rab = null;
        $gambar = [];

        if ($kegiatan && $mode !== 'tanpa') {
            $urutan = collect($this->rab->ringkasan($kegiatan)['per_kategori'])->pluck('label', 'kategori');
            $item = $kegiatan->pekerjaan()->with(['bangunan:id,nama', 'lantai:id,nama', 'ruangan:id,nama'])
                ->orderBy('urutan')->orderBy('id')->get()
                ->groupBy(fn (Pekerjaan $p) => $p->kategori->value);

            $rab = [
                'harga' => $mode === 'harga',
                'grup' => $urutan->map(fn (string $label, string $kategori) => [
                    'label' => $label,
                    'total' => (int) $item->get($kategori)?->sum('total'),
                    'item' => $item->get($kategori)?->map(fn (Pekerjaan $p) => [
                        'uraian' => $p->nama, 'lokasi' => $p->lokasiLabel(), 'volume' => $p->volume,
                        'satuan' => $p->satuanSimbol(), 'harga' => $p->harga_satuan, 'total' => $p->total,
                    ])->values()->all() ?? [],
                ])->values()->all(),
                'total' => (int) $kegiatan->pekerjaan()->sum('total'),
            ];

            $rab = $rab['grup'] === [] ? null : $rab;
        }

        if ($kegiatan && ($kontrak->data['lampiran_gambar'] ?? false)) {
            $gambar = $kegiatan->shopDrawing()->with('revisiTerakhir')->get()
                ->filter(fn (ShopDrawing $g) => $g->status->bolehDipakai())
                ->map(fn (ShopDrawing $g) => [
                    'nomor' => $g->nomor, 'judul' => $g->judul, 'disiplin' => $g->disiplin->label(),
                    'revisi' => $g->revisiTerakhir?->label() ?? '-', 'skala' => $g->skala ?: '-',
                ])->values()->all();
        }

        return ['rab' => $rab, 'gambar' => $gambar];
    }

    /** 001/SPK/ABCD/XII/2026 -- urut per tim per tahun. */
    private function nomorBaru(Team $tim): string
    {
        $romawi = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][now()->month - 1];
        $urut = Kontrak::withTrashed()->whereYear('created_at', now()->year)->count();

        do {
            $nomor = sprintf('%03d/SPK/%s/%s/%d', ++$urut, $tim->slug, $romawi, now()->year);
        } while (Kontrak::withTrashed()->where('nomor', $nomor)->exists());

        return $nomor;
    }
}
