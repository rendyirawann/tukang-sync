@php
    $r = $ringkasan;
    $selisih = $r['pagu'] - $r['total_rab'];
    $persenBelanja = $r['total_rab'] > 0 ? round($r['realisasi_belanja'] / $r['total_rab'] * 100, 1) : null;
@endphp
<div class="angka-kotak">
    @foreach ([
        ['Nilai kontrak / pagu', $r['pagu'], 'ki-document', $r['pagu'] ? null : 'belum diisi'],
        ['Total RAB', $r['total_rab'], 'ki-calculator', $r['jumlah_item'].' item pekerjaan'],
        ['Selisih pagu dan RAB', $selisih, 'ki-wallet', $selisih < 0 ? 'RAB melebihi pagu' : 'margin'],
        ['Realisasi belanja', $r['realisasi_belanja'], 'ki-shop', $persenBelanja !== null ? \App\Support\Rupiah::persen($persenBelanja, 1).' dari RAB' : null],
    ] as [$j, $n, $ikon, $s])
        <div class="angka-kotak__satu">
            <div class="angka-kotak__atas"><span class="angka-kotak__label">{{ $j }}</span><span class="ikon-kotak"><i class="ki-outline {{ $ikon }}" aria-hidden="true"></i></span></div>
            <div class="angka-kotak__nilai {{ $n < 0 ? 'text-danger' : 'angka' }}">{{ $rp($n) }}</div>
            @if ($s)<div class="angka-kotak__sub">{{ $s }}</div>@endif
        </div>
    @endforeach
</div>

<div class="jarak">
    <div class="card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-baseline mb-3"><h2 class="bagian__judul">Progres fisik</h2><span class="fs-3 fw-bold angka">{{ \App\Support\Rupiah::persen($r['progres'], 1) }}</span></div>
        <div class="progress progress-thin" style="height:10px"><div class="progress-bar" style="width:{{ $r['progres'] }}%"></div></div>
        <div class="text-muted fs-7 mt-3">Senilai {{ $rp($r['nilai_progres']) }} dari {{ $rp($r['total_rab']) }}</div>
    </div></div>

    <div class="jarak jarak--2">
        <div class="card"><div class="card-header align-items-center"><h2 class="card-title">Per kategori pekerjaan</h2></div>
            <div class="card-body">
                @forelse ($r['per_kategori'] as $k)
                    <div class="{{ $loop->last ? '' : 'mb-5' }}">
                        <div class="d-flex justify-content-between gap-3 mb-2"><span>{{ $k['label'] }} <span class="text-muted fs-7">{{ $k['jumlah_item'] }} item</span></span><span class="fw-bold angka text-nowrap">{{ $rp($k['total']) }}</span></div>
                        <div class="progress progress-thin" title="{{ $k['persen'] }}% dari total RAB"><div class="progress-bar" style="width:{{ $k['persen'] }}%;background:#4A7BC4"></div></div>
                    </div>
                @empty
                    <x-kosong ikon="ki-calculator" judul="Belum ada item RAB" teks="Tambahkan bangunan dan item pekerjaan di tab Struktur & RAB." class="py-6" />
                @endforelse
            </div></div>
        <div class="card"><div class="card-header align-items-center"><h2 class="card-title">Progres per lokasi</h2></div>
            <div class="card-body">
                @forelse ($r['per_lokasi'] as $l)
                    <div class="{{ $loop->last ? '' : 'mb-5' }}">
                        <div class="d-flex justify-content-between gap-3 mb-2"><span>{{ $l['lokasi'] }}</span><span class="fw-bold angka text-nowrap">{{ \App\Support\Rupiah::persen($l['progres'], 1) }}</span></div>
                        <div class="progress progress-thin"><div class="progress-bar" style="width:{{ $l['progres'] }}%"></div></div>
                        <div class="text-muted fs-7 mt-1">{{ $rp($l['total']) }}</div>
                    </div>
                @empty
                    <x-kosong ikon="ki-geolocation" judul="Belum ada lokasi" teks="Progres tiap lantai dan ruangan tampil setelah RAB diisi." class="py-6" />
                @endforelse
            </div></div>
    </div>

    <div class="card"><div class="card-header align-items-center"><h2 class="card-title">Informasi proyek</h2></div><div class="card-body">
        <dl class="data-jejer">
            <div><dt>Pemberi tugas</dt><dd>{{ $proyek->klien_nama ?: 'Belum diisi' }}</dd></div>
            <div><dt>Konsultan pengawas</dt><dd>{{ $proyek->konsultan_pengawas ?: '-' }}</dd></div>
            <div><dt>Jadwal</dt><dd>{{ $proyek->tanggal_mulai?->translatedFormat('j M Y') ?? '…' }} – {{ $proyek->tanggal_selesai?->translatedFormat('j M Y') ?? '…' }}</dd></div>
            <div><dt>Durasi</dt><dd>{{ $proyek->durasiHari() ? $proyek->durasiHari().' hari kalender' : '-' }}</dd></div>
            <div><dt>Sumber dana</dt><dd>{{ $proyek->sumber_dana ?: '-' }}</dd></div>
        </dl>
        @if ($proyek->keterangan)<p class="teks-bebas text-muted mt-5 mb-0">{{ $proyek->keterangan }}</p>@endif
    </div></div>
</div>
