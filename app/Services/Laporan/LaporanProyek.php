<?php

declare(strict_types=1);

namespace App\Services\Laporan;

use App\Enums\JenisLaporan;
use App\Enums\KategoriPekerjaan;
use App\Models\BahanBakuItem;
use App\Models\Kegiatan;
use App\Models\Material;
use App\Models\Pekerjaan;
use App\Models\User;
use App\Services\Rab\RabCalculator;
use App\Support\Rupiah;
use App\Support\Terbilang;
use Illuminate\Database\Eloquent\Collection as KoleksiModel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menyusun laporan "Proyek & RAB" menjadi bentuk netral (LembarLaporan) yang
 * lalu ditulis sebagai PDF atau Excel.
 *
 * Laporan progres sengaja tanpa rupiah: harga di RAB adalah biaya internal,
 * sedangkan laporan itu yang lazim diserahkan ke pemberi tugas.
 */
final class LaporanProyek
{
    public function __construct(private readonly RabCalculator $rab) {}

    /** @return list<LembarLaporan> hanya laporan yang ada isinya */
    public function susun(Kegiatan $proyek, JenisLaporan $jenis, User $pembuat, ?Carbon $dari = null, ?Carbon $sampai = null): array
    {
        $lembar = match ($jenis) {
            JenisLaporan::Rab => [$this->rab($proyek, $pembuat)],
            JenisLaporan::Progres => [$this->progres($proyek, $pembuat)],
            JenisLaporan::Material => [$this->material($proyek)],
            JenisLaporan::Belanja => [$this->belanja($proyek, $dari, $sampai)],
            JenisLaporan::Lengkap => [
                $this->rab($proyek, $pembuat),
                $this->progres($proyek, $pembuat),
                $this->material($proyek),
                $this->belanja($proyek),
            ],
        };

        return array_values(array_filter($lembar, fn (LembarLaporan $l) => $l->banyakBaris() > 0));
    }

    /**
     * Rekap banyak proyek untuk halaman daftar.
     *
     * @param  Collection<int, Kegiatan>  $proyek
     */
    public function rekap(Collection $proyek, string $saringan): LembarLaporan
    {
        $id = $proyek->pluck('id');
        $rab = Pekerjaan::query()->whereIn('kegiatan_id', $id)
            ->selectRaw('kegiatan_id, SUM(total) AS total, SUM(ROUND(total * progres / 100.0)) AS terlaksana')
            ->groupBy('kegiatan_id')->toBase()->get()->keyBy('kegiatan_id');
        $belanja = BahanBakuItem::query()->whereIn('kegiatan_id', $id)
            ->selectRaw('kegiatan_id, SUM(subtotal) AS total')
            ->groupBy('kegiatan_id')->toBase()->pluck('total', 'kegiatan_id');

        $baris = $proyek->values()->map(function (Kegiatan $k, int $i) use ($rab, $belanja) {
            $r = $rab->get($k->id);
            $total = (int) ($r->total ?? 0);

            return [
                'no' => $i + 1,
                'nama' => $k->nama,
                'kode' => $k->kode,
                'lokasi' => $k->lokasi,
                'klien' => $k->klien_nama,
                'status' => $k->status->label(),
                'pagu' => (int) $k->pagu,
                'rab' => $total,
                'progres' => $total > 0 ? (float) $r->terlaksana / $total * 100 : 0.0,
                'belanja' => (int) ($belanja[$k->id] ?? 0),
            ];
        })->all();

        return new LembarLaporan(
            judul: 'REKAP PROYEK',
            identitas: [['Tanggal', now()->translatedFormat('j F Y')], ['Data', $saringan]],
            ringkasan: [
                ['Jumlah proyek', (string) count($baris)],
                ['Nilai kontrak', Rupiah::format(array_sum(array_column($baris, 'pagu')))],
                ['Total RAB', Rupiah::format(array_sum(array_column($baris, 'rab')))],
                ['Realisasi belanja', Rupiah::format(array_sum(array_column($baris, 'belanja')))],
            ],
            tabel: [new TabelLaporan(
                judul: 'Daftar proyek',
                lembar: 'Rekap proyek',
                kolom: [
                    'no' => new Kolom('No', TipeKolom::Tengah, 8),
                    'nama' => new Kolom('Proyek'),
                    'kode' => new Kolom('Kode', menumpang: 'nama'),
                    'lokasi' => new Kolom('Lokasi', lebar: 42),
                    'klien' => new Kolom('Pemberi tugas', lebar: 38),
                    'status' => new Kolom('Status', TipeKolom::Tengah, 17),
                    'pagu' => new Kolom('Nilai kontrak (Rp)', TipeKolom::Rupiah, 30, dijumlah: true),
                    'rab' => new Kolom('Total RAB (Rp)', TipeKolom::Rupiah, 30, dijumlah: true),
                    'progres' => new Kolom('Progres', TipeKolom::Persen, 16),
                    'belanja' => new Kolom('Realisasi belanja (Rp)', TipeKolom::Rupiah, 32, dijumlah: true),
                ],
                grup: [['baris' => $baris]],
            )],
            mendatar: true,
        );
    }

    private function rab(Kegiatan $proyek, User $pembuat): LembarLaporan
    {
        $kategori = $this->perKategori($proyek);
        $total = $this->total($kategori);

        $rekap = $kategori->map(fn (array $k) => [
            'no' => $k['no'],
            'uraian' => $k['judul'],
            'item' => $k['item']->count(),
            'bobot' => $total > 0 ? $k['item']->sum('total') / $total * 100 : 0.0,
            'jumlah' => (int) $k['item']->sum('total'),
        ])->values()->all();

        return new LembarLaporan(
            judul: 'RENCANA ANGGARAN BIAYA',
            identitas: $this->identitas($proyek),
            ringkasan: [
                ['Total RAB', Rupiah::format($total)],
                ['Kelompok pekerjaan', (string) $kategori->count()],
                ['Item pekerjaan', (string) $kategori->sum(fn (array $k) => $k['item']->count())],
            ],
            tabel: [
                new TabelLaporan(
                    judul: 'Rekapitulasi',
                    lembar: 'Rekapitulasi RAB',
                    kolom: [
                        'no' => new Kolom('No', TipeKolom::Tengah, 8),
                        'uraian' => new Kolom('Uraian pekerjaan'),
                        'item' => new Kolom('Jumlah item', TipeKolom::Angka, 22, dijumlah: true),
                        'bobot' => new Kolom('Bobot', TipeKolom::Persen, 20, dijumlah: true),
                        'jumlah' => new Kolom('Jumlah (Rp)', TipeKolom::Rupiah, 36, dijumlah: true),
                    ],
                    grup: [['baris' => $rekap]],
                    labelJumlah: 'Jumlah total',
                ),
                new TabelLaporan(
                    judul: 'Rincian',
                    lembar: 'Rincian RAB',
                    kolom: [
                        'no' => new Kolom('No', TipeKolom::Tengah, 8),
                        'uraian' => new Kolom('Uraian pekerjaan'),
                        'lokasi' => new Kolom('Lokasi', menumpang: 'uraian'),
                        'volume' => new Kolom('Volume', TipeKolom::Angka, 20),
                        'satuan' => new Kolom('Satuan', TipeKolom::Tengah, 15),
                        'harga' => new Kolom('Harga satuan (Rp)', TipeKolom::Rupiah, 30),
                        'jumlah' => new Kolom('Jumlah (Rp)', TipeKolom::Rupiah, 32, dijumlah: true),
                    ],
                    grup: $kategori->map(fn (array $k) => [
                        'no' => $k['no'],
                        'judul' => $k['judul'],
                        'baris' => $k['item']->values()->map(fn (Pekerjaan $p, int $i) => [
                            'no' => $i + 1,
                            'uraian' => $p->nama,
                            'lokasi' => $p->lokasiLabel(),
                            'volume' => $p->volume,
                            'satuan' => $p->satuanSimbol(),
                            'harga' => $p->harga_satuan,
                            'jumlah' => $p->total,
                        ])->all(),
                    ])->values()->all(),
                    labelJumlah: 'Jumlah total',
                ),
            ],
            terbilang: $total > 0 ? ucfirst(Terbilang::rupiah($total)) : null,
            ttd: $this->tandaTangan($proyek, $pembuat),
        );
    }

    private function progres(Kegiatan $proyek, User $pembuat): LembarLaporan
    {
        $kategori = $this->perKategori($proyek);
        $total = $this->total($kategori);
        $semua = $kategori->flatMap(fn (array $k) => $k['item']);
        $capaian = $this->capaian($semua, $total);
        $durasi = $proyek->durasiHari();
        $hariKe = $durasi !== null && $proyek->tanggal_mulai !== null && today()->gte($proyek->tanggal_mulai)
            ? (int) $proyek->tanggal_mulai->diffInDays(today()) + 1
            : null;

        // Jadwal per item jarang diisi; dua kolom berisi "-" hanya memakan tempat.
        $jadwal = $semua->contains(fn (Pekerjaan $p) => $p->rencana_mulai || $p->rencana_selesai) ? [
            'mulai' => new Kolom('Rencana mulai', TipeKolom::Tanggal, 24),
            'selesai' => new Kolom('Rencana selesai', TipeKolom::Tanggal, 26),
        ] : [];

        $lokasi = $semua
            ->groupBy(fn (Pekerjaan $p) => ($p->bangunan->nama ?? 'Umum').($p->lantai ? ' › '.$p->lantai->nama : ''))
            ->map(fn (Collection $g, string $nama) => ['nama' => $nama, 'item' => $g])
            ->values()
            ->map(fn (array $l, int $i) => [
                'no' => $i + 1,
                'uraian' => $l['nama'],
                'item' => $l['item']->count(),
            ] + $this->capaian($l['item'], $total))
            ->all();

        return new LembarLaporan(
            judul: 'LAPORAN PROGRES PEKERJAAN',
            identitas: $this->identitas($proyek),
            ringkasan: [
                ['Progres fisik', TipeKolom::Persen->tampil($capaian['progres'])],
                ['Item selesai', $semua->where('progres', '>=', 100)->count().' dari '.$semua->count()],
                ['Hari pelaksanaan ke', $hariKe !== null ? min($hariKe, $durasi).' dari '.$durasi : '-'],
                ['Sisa waktu', $hariKe !== null ? max(0, $durasi - $hariKe).' hari' : '-'],
            ],
            tabel: [
                new TabelLaporan(
                    judul: 'Progres per lokasi',
                    lembar: 'Progres per lokasi',
                    kolom: [
                        'no' => new Kolom('No', TipeKolom::Tengah, 8),
                        'uraian' => new Kolom('Lokasi'),
                        'item' => new Kolom('Jumlah item', TipeKolom::Angka, 22, dijumlah: true),
                        'bobot' => new Kolom('Bobot', TipeKolom::Persen, 22, dijumlah: true),
                        'progres' => new Kolom('Progres', TipeKolom::Persen, 22),
                        'tercapai' => new Kolom('Bobot tercapai', TipeKolom::Persen, 28, dijumlah: true),
                    ],
                    grup: [['baris' => $lokasi]],
                    isiJumlah: ['progres' => $capaian['progres']],
                ),
                new TabelLaporan(
                    judul: 'Progres per item pekerjaan',
                    lembar: 'Progres per item',
                    kolom: [
                        'no' => new Kolom('No', TipeKolom::Tengah, 8),
                        'uraian' => new Kolom('Uraian pekerjaan'),
                        'lokasi' => new Kolom('Lokasi', menumpang: 'uraian'),
                        ...$jadwal,
                        'bobot' => new Kolom('Bobot', TipeKolom::Persen, 18, dijumlah: true),
                        'progres' => new Kolom('Progres', TipeKolom::Persen, 19),
                        'tercapai' => new Kolom('Bobot tercapai', TipeKolom::Persen, 25, dijumlah: true),
                    ],
                    grup: $kategori->map(fn (array $k) => [
                        'no' => $k['no'],
                        'judul' => $k['judul'],
                        'isi' => ['progres' => $this->capaian($k['item'], $total)['progres']],
                        'baris' => $k['item']->values()->map(fn (Pekerjaan $p, int $i) => [
                            'no' => $i + 1,
                            'uraian' => $p->nama,
                            'lokasi' => $p->lokasiLabel(),
                            'mulai' => $p->rencana_mulai,
                            'selesai' => $p->rencana_selesai,
                            'bobot' => $total > 0 ? $p->total / $total * 100 : 0.0,
                            'progres' => (float) $p->progres,
                            'tercapai' => $total > 0 ? $p->nilaiProgres() / $total * 100 : 0.0,
                        ])->all(),
                    ])->values()->all(),
                    isiJumlah: ['progres' => $capaian['progres']],
                    catatan: 'Bobot adalah perbandingan nilai item terhadap total RAB. Bobot tercapai = bobot × progres.',
                ),
            ],
            ttd: $this->tandaTangan($proyek, $pembuat),
        );
    }

    private function material(Kegiatan $proyek): LembarLaporan
    {
        $rekap = $this->rab->rekapMaterial($proyek);
        $urutan = array_keys(Material::KATEGORI);
        $no = 0;

        $grup = $rekap
            ->groupBy('kategori')
            ->sortBy(fn (Collection $g, string $k) => ($i = array_search($k, $urutan, true)) === false ? count($urutan) : $i)
            ->map(function (Collection $g, string $kategori) use (&$no) {
                return [
                    'judul' => Material::KATEGORI[$kategori] ?? ucfirst($kategori),
                    'baris' => $g->values()->map(function (array $m) use (&$no) {
                        return [
                            'no' => ++$no,
                            'nama' => $m['nama'],
                            'satuan' => $m['satuan'],
                            'qty' => $m['qty'],
                            'biaya' => $m['subtotal'],
                            'dibeli' => $m['qty_realisasi'],
                            'realisasi' => $m['biaya_realisasi'],
                            'sisa' => $m['selisih'],
                        ];
                    })->all(),
                ];
            })->values()->all();

        $diluar = (int) BahanBakuItem::query()
            ->where('kegiatan_id', $proyek->id)
            ->where(fn ($q) => $q->whereNull('material_id')->orWhereNotIn('material_id', $rekap->pluck('material_id')->filter()->unique()))
            ->sum('subtotal');

        return new LembarLaporan(
            judul: 'KEBUTUHAN MATERIAL DAN UPAH',
            identitas: $this->identitas($proyek),
            ringkasan: [
                ['Biaya menurut RAB', Rupiah::format($rekap->sum('subtotal'))],
                ['Sudah dibelanjakan', Rupiah::format($rekap->sum('biaya_realisasi'))],
                ['Sisa anggaran', Rupiah::format($rekap->sum('selisih'))],
            ],
            tabel: [new TabelLaporan(
                judul: 'Rincian kebutuhan',
                lembar: 'Kebutuhan material',
                kolom: [
                    'no' => new Kolom('No', TipeKolom::Tengah, 8),
                    'nama' => new Kolom('Nama'),
                    'satuan' => new Kolom('Satuan', TipeKolom::Tengah, 14),
                    'qty' => new Kolom('Kebutuhan', TipeKolom::Angka, 19),
                    'biaya' => new Kolom('Biaya RAB (Rp)', TipeKolom::Rupiah, 25, dijumlah: true),
                    'dibeli' => new Kolom('Sudah dibeli', TipeKolom::Angka, 20),
                    'realisasi' => new Kolom('Realisasi (Rp)', TipeKolom::Rupiah, 25, dijumlah: true),
                    'sisa' => new Kolom('Sisa (Rp)', TipeKolom::Rupiah, 25, dijumlah: true),
                ],
                grup: $grup,
                catatan: $diluar > 0
                    ? 'Belanja '.Rupiah::format($diluar).' tidak masuk tabel ini karena barangnya tidak ditautkan ke kebutuhan di RAB. Rinciannya ada di laporan Realisasi belanja.'
                    : null,
            )],
        );
    }

    private function belanja(Kegiatan $proyek, ?Carbon $dari = null, ?Carbon $sampai = null): LembarLaporan
    {
        $item = BahanBakuItem::query()
            ->where('kegiatan_id', $proyek->id)
            ->when($dari, fn ($q) => $q->whereDate('tanggal_beli', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal_beli', '<=', $sampai))
            ->with('pekerjaan:id,nama')
            ->orderBy('tanggal_beli')->orderBy('id')
            ->get();

        $no = 0;
        $grup = $item
            ->groupBy(fn (BahanBakuItem $b) => $b->tanggal_beli?->translatedFormat('F Y') ?? 'Tanpa tanggal')
            ->map(function (Collection $g, string $bulan) use (&$no) {
                return [
                    'judul' => $bulan,
                    'baris' => $g->values()->map(function (BahanBakuItem $b) use (&$no) {
                        return [
                            'no' => ++$no,
                            'tanggal' => $b->tanggal_beli,
                            'nama' => $b->nama,
                            'toko' => $b->toko,
                            'untuk' => $b->pekerjaan?->nama,
                            'ket' => $b->keterangan,
                            'qty' => $b->qty,
                            'satuan' => $b->satuan,
                            'harga' => $b->harga_satuan,
                            'jumlah' => $b->subtotal,
                        ];
                    })->all(),
                ];
            })->values()->all();

        $total = (int) $item->sum('subtotal');
        $rab = (int) $proyek->pekerjaan()->sum('total');

        $periode = match (true) {
            $dari !== null && $sampai !== null => $dari->translatedFormat('j M Y').' s.d. '.$sampai->translatedFormat('j M Y'),
            $dari !== null => 'Sejak '.$dari->translatedFormat('j M Y'),
            $sampai !== null => 'Sampai '.$sampai->translatedFormat('j M Y'),
            default => 'Semua tanggal',
        };

        return new LembarLaporan(
            judul: 'REALISASI BELANJA',
            identitas: $this->identitas($proyek),
            ringkasan: [
                ['Periode', $periode],
                ['Jumlah pembelian', (string) $item->count()],
                ['Total belanja', Rupiah::format($total)],
                ['Terhadap total RAB', $rab > 0 ? TipeKolom::Persen->tampil($total / $rab * 100) : '-'],
            ],
            tabel: [new TabelLaporan(
                judul: 'Rincian belanja',
                lembar: 'Realisasi belanja',
                kolom: [
                    'no' => new Kolom('No', TipeKolom::Tengah, 8),
                    'tanggal' => new Kolom('Tanggal', TipeKolom::Tanggal, 20),
                    'nama' => new Kolom('Barang'),
                    'toko' => new Kolom('Toko', menumpang: 'nama'),
                    'untuk' => new Kolom('Untuk item RAB', menumpang: 'nama'),
                    'ket' => new Kolom('Keterangan', menumpang: 'nama'),
                    'qty' => new Kolom('Jumlah', TipeKolom::Angka, 19),
                    'satuan' => new Kolom('Satuan', TipeKolom::Tengah, 15),
                    'harga' => new Kolom('Harga satuan (Rp)', TipeKolom::Rupiah, 29),
                    'jumlah' => new Kolom('Subtotal (Rp)', TipeKolom::Rupiah, 31, dijumlah: true),
                ],
                grup: $grup,
                catatan: $proyek->totalUpah() > 0 ? 'Upah yang dibayar lewat catatan kas tidak termasuk.' : null,
            )],
        );
    }

    /**
     * Item RAB per kategori menurut urutan lazim RAB, diberi huruf A, B, C, …
     * Hurufnya sama di rekapitulasi, rincian, dan laporan progres.
     *
     * @return Collection<int, array{no: string, judul: string, item: KoleksiModel<int, Pekerjaan>}>
     */
    private function perKategori(Kegiatan $proyek): Collection
    {
        $item = $proyek->pekerjaan()
            ->with(['bangunan:id,nama', 'lantai:id,nama', 'ruangan:id,nama'])
            ->orderBy('urutan')->orderBy('id')
            ->get()
            ->groupBy(fn (Pekerjaan $p) => $p->kategori->value ?? 'lainnya');

        return collect(KategoriPekerjaan::cases())
            ->filter(fn (KategoriPekerjaan $k) => $item->has($k->value))
            ->values()
            ->map(fn (KategoriPekerjaan $k, int $i) => [
                'no' => chr(65 + $i),
                'judul' => $k->label(),
                'item' => $item->get($k->value) ?? new KoleksiModel,
            ]);
    }

    /** @param  Collection<int, array{no: string, judul: string, item: KoleksiModel<int, Pekerjaan>}>  $kategori */
    private function total(Collection $kategori): int
    {
        return (int) $kategori->sum(fn (array $k) => $k['item']->sum('total'));
    }

    /**
     * Bobot, progres tertimbang, dan bobot tercapai sekelompok item.
     *
     * @param  Collection<int, Pekerjaan>  $item
     * @return array{bobot: float, progres: float, tercapai: float}
     */
    private function capaian(Collection $item, int $totalRab): array
    {
        $nilai = (int) $item->sum('total');
        $terlaksana = (int) $item->sum(fn (Pekerjaan $p) => $p->nilaiProgres());

        return [
            'bobot' => $totalRab > 0 ? $nilai / $totalRab * 100 : 0.0,
            'progres' => $nilai > 0 ? $terlaksana / $nilai * 100 : 0.0,
            'tercapai' => $totalRab > 0 ? $terlaksana / $totalRab * 100 : 0.0,
        ];
    }

    /** @return list<array{string, string}> */
    private function identitas(Kegiatan $p): array
    {
        $waktu = $p->tanggal_mulai
            ? $p->tanggal_mulai->translatedFormat('j M Y').($p->tanggal_selesai ? ' s.d. '.$p->tanggal_selesai->translatedFormat('j M Y').' ('.$p->durasiHari().' hari)' : '')
            : '-';

        return [
            ['Pekerjaan', $p->nama],
            ['Tanggal laporan', now()->translatedFormat('j F Y')],
            ['Lokasi', $p->lokasi ?: '-'],
            ['Kode proyek', $p->kode ?: '-'],
            ['Pemberi tugas', $p->klien_nama ?: '-'],
            ['Waktu pelaksanaan', $waktu],
        ];
    }

    /** @return list<array{peran: string, sebagai: string, nama: string|null, ket: string|null}> */
    private function tandaTangan(Kegiatan $p, User $pembuat): array
    {
        return [
            ['peran' => 'Dibuat oleh', 'sebagai' => 'Pelaksana', 'nama' => $pembuat->name, 'ket' => $pembuat->jabatan ?: $pembuat->team?->nama],
            ['peran' => 'Diperiksa oleh', 'sebagai' => 'Konsultan pengawas', 'nama' => null, 'ket' => $p->konsultan_pengawas],
            ['peran' => 'Disetujui oleh', 'sebagai' => 'Pemberi tugas', 'nama' => $p->klien_nama, 'ket' => $p->klien_jabatan],
        ];
    }
}
