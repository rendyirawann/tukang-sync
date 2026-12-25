@extends('tim.layout.app')
@section('title', 'Dasbor')

@php
    use App\Enums\StatusKegiatan;
    use App\Support\Izin;
    use App\Support\Rupiah;

    $jam = (int) now()->format('G');
    $salam = match (true) { $jam < 11 => 'Selamat pagi', $jam < 15 => 'Selamat siang', $jam < 18 => 'Selamat sore', default => 'Selamat malam' };
    $bulanIni = $belanja[count($belanja) - 1]['nilai'];
    $bulanLalu = $belanja[count($belanja) - 2]['nilai'];
    $beda = $bulanLalu > 0 ? round(($bulanIni - $bulanLalu) / $bulanLalu * 100) : null;
    $berjalan = (int) ($perStatus['berjalan'] ?? 0);
    $hariLapor = collect($lapangan)->where('nilai', '>', 0)->count();
    $bolehTulis = ! $tim->hanyaBaca();
@endphp

@section('content')
<section class="sambut">
    <div>
        <h1 class="sambut__judul">{{ $salam }}, {{ \Illuminate\Support\Str::of($user->name)->before(' ') }}</h1>
        <p class="sambut__teks">{{ now()->translatedFormat('l, j F Y') }} · {{ $berjalan > 0 ? $berjalan.' proyek sedang berjalan' : 'belum ada proyek berjalan' }}</p>
    </div>
    @if ($bolehTulis)
        <div class="sambut__aksi">
            @if (Izin::isiLogHarian($user) && $proyek->isNotEmpty())
                <a href="{{ route('tim.proyek.log.create', [$tim->slug, $belumLapor->first()?->id ?? $proyek->first()]) }}" class="btn btn-gold"><i class="ki-outline ki-notepad-edit" aria-hidden="true"></i>Isi laporan harian</a>
            @endif
            @if (Izin::kelolaKontrak($user) && $proyek->isNotEmpty())
                <a href="{{ route('tim.kontrak.index', $tim->slug) }}" class="btn btn-kaca"><i class="ki-outline ki-document" aria-hidden="true"></i>Buat kontrak</a>
            @endif
            @if (Izin::kelolaKegiatan($user))
                <a href="{{ route('tim.proyek.create', $tim->slug) }}" class="btn btn-kaca"><i class="ki-outline ki-plus" aria-hidden="true"></i>Proyek baru</a>
            @endif
        </div>
    @endif
</section>

@if ($belumLapor->isNotEmpty() || $gambarMenunggu || $gambarRevisi || $kontrakDraft)
    <div class="perhatian">
        @if ($belumLapor->isNotEmpty())
            <a href="{{ $belumLapor->count() === 1 ? route('tim.proyek.log.create', [$tim->slug, $belumLapor->first()->id]) : route('tim.laporan.index', $tim->slug) }}"><i class="ki-outline ki-notepad-edit" aria-hidden="true"></i>{{ $belumLapor->count() }} proyek belum ada laporan hari ini</a>
        @endif
        @if ($gambarMenunggu)
            <a href="{{ route('tim.gambar.index', [$tim->slug, 'status' => 'diajukan']) }}"><i class="ki-outline ki-design-frame" aria-hidden="true"></i>{{ $gambarMenunggu }} shop drawing menunggu tinjauan</a>
        @endif
        @if ($gambarRevisi)
            <a href="{{ route('tim.gambar.index', [$tim->slug, 'status' => 'revisi']) }}"><i class="ki-outline ki-design-frame" aria-hidden="true"></i>{{ $gambarRevisi }} shop drawing perlu revisi</a>
        @endif
        @if ($kontrakDraft)
            <a href="{{ route('tim.kontrak.index', [$tim->slug, 'status' => 'draft']) }}"><i class="ki-outline ki-document" aria-hidden="true"></i>{{ $kontrakDraft }} kontrak masih draft</a>
        @endif
    </div>
@endif

<div class="angka-kotak">
    <div class="angka-kotak__satu">
        <div class="angka-kotak__atas"><span class="angka-kotak__label">Jumlah proyek</span><span class="ikon-kotak"><i class="ki-outline ki-abstract-26" aria-hidden="true"></i></span></div>
        <div class="angka-kotak__nilai angka" data-hitung="{{ $jumlahProyek }}">{{ $jumlahProyek }}</div>
        <div class="angka-kotak__sub">{{ $berjalan }} berjalan · {{ $perStatus['selesai'] ?? 0 }} selesai</div>
    </div>
    <div class="angka-kotak__satu">
        <div class="angka-kotak__atas"><span class="angka-kotak__label">Total RAB</span><span class="ikon-kotak"><i class="ki-outline ki-calculator" aria-hidden="true"></i></span></div>
        <div class="angka-kotak__nilai angka" data-hitung="{{ $totalRab }}" data-awalan="Rp">{{ Rupiah::format($totalRab) }}</div>
        <div class="angka-kotak__sub">semua proyek</div>
    </div>
    <div class="angka-kotak__satu">
        <div class="angka-kotak__atas"><span class="angka-kotak__label">Progres rata-rata</span><span class="ikon-kotak"><i class="ki-outline ki-chart-simple" aria-hidden="true"></i></span></div>
        <div class="angka-kotak__nilai angka" data-hitung="{{ $progres }}" data-akhiran="%">{{ Rupiah::persen($progres, 1) }}</div>
        <div class="progress progress-thin mt-2" role="img" aria-label="Progres {{ $progres }} persen, tertimbang nilai RAB"><div class="progress-bar" style="width:{{ $progres }}%"></div></div>
    </div>
    <div class="angka-kotak__satu">
        <div class="angka-kotak__atas"><span class="angka-kotak__label">Belanja {{ now()->translatedFormat('F') }}</span><span class="ikon-kotak"><i class="ki-outline ki-shop" aria-hidden="true"></i></span></div>
        <div class="angka-kotak__nilai angka" data-hitung="{{ $bulanIni }}" data-awalan="Rp">{{ Rupiah::format($bulanIni) }}</div>
        <div class="angka-kotak__sub">
            @if ($beda === null) bulan lalu {{ Rupiah::format($bulanLalu) }}
            @elseif ($beda == 0) sama dengan bulan lalu
            @else {{ $beda > 0 ? 'naik' : 'turun' }} {{ abs($beda) }}% dari bulan lalu
            @endif
        </div>
    </div>
</div>

<div class="jarak">
    @if ($langkah)
        <div class="card">
            <div class="card-header align-items-center">
                <h2 class="card-title">Mulai dari sini</h2>
                <span class="text-muted fs-7">{{ collect($langkah)->where('beres', true)->count() }} dari {{ count($langkah) }} selesai</span>
            </div>
            <div class="card-body">
                <div class="langkah">
                    @foreach ($langkah as $l)
                        @if ($l['beres'])
                            <div class="langkah__satu beres"><span class="langkah__no"><i class="ki-outline ki-check text-white" aria-hidden="true"></i></span><span><span class="fw-bold d-block">{{ $l['judul'] }}</span><span class="text-muted fs-7">Selesai</span></span></div>
                        @else
                            <a href="{{ $l['url'] }}" class="langkah__satu"><span class="langkah__no">{{ $loop->iteration }}</span><span><span class="fw-bold d-block">{{ $l['judul'] }}</span><span class="text-muted fs-7">{{ $l['teks'] }}</span></span></a>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div class="jarak jarak--2">
        <div class="card">
            <div class="card-header align-items-center"><h2 class="card-title">Belanja 6 bulan terakhir</h2><span class="text-muted fs-7">Total {{ Rupiah::singkat(array_sum(array_column($belanja, 'nilai'))) }}</span></div>
            <div class="card-body">
                @if (array_sum(array_column($belanja, 'nilai')) > 0)
                    <x-batang :data="$belanja" judul="Belanja per bulan" :sumbu="fn ($n) => Rupiah::singkat($n)" />
                @else
                    <x-kosong ikon="ki-shop" judul="Belum ada belanja" teks="Belanja yang dicatat di proyek akan tergambar per bulan di sini." class="py-6" />
                @endif
            </div>
        </div>
        <div class="card">
            <div class="card-header align-items-center"><h2 class="card-title">Tenaga kerja 14 hari terakhir</h2><span class="text-muted fs-7">{{ $hariLapor }} hari terlapor</span></div>
            <div class="card-body">
                @if ($hariLapor > 0)
                    <x-batang :data="$lapangan" judul="Jumlah tenaga kerja per hari" />
                @else
                    <x-kosong ikon="ki-people" judul="Belum ada laporan lapangan" teks="Jumlah pekerja dari laporan harian akan tergambar per tanggal di sini." class="py-6" />
                @endif
            </div>
        </div>
    </div>

    <div class="jarak jarak--21">
        <div class="card">
            <div class="card-header align-items-center">
                <h2 class="card-title">Proyek</h2>
                <a href="{{ route('tim.proyek.index', $tim->slug) }}" class="btn btn-sm btn-garis">Semua proyek</a>
            </div>
            <div class="card-body">
                @forelse ($proyek as $k)
                    @php $sisaHari = $k->status === StatusKegiatan::Berjalan && $k->tanggal_selesai ? (int) now()->startOfDay()->diffInDays($k->tanggal_selesai, false) : null; @endphp
                    <div class="proyek-baris">
                        <div class="min-w-0">
                            <div class="fw-bold fs-6 text-truncate">{{ $k->nama }}</div>
                            <div class="text-muted fs-7">
                                {{ $k->lokasi ?: 'Lokasi belum diisi' }} · {{ $k->status->label() }}
                                @if ($sisaHari !== null) · <span class="{{ $sisaHari < 0 ? 'text-danger fw-semibold' : '' }}">{{ $sisaHari < 0 ? 'lewat '.abs($sisaHari).' hari' : 'sisa '.$sisaHari.' hari' }}</span>@endif
                            </div>
                        </div>
                        <x-tombol jenis="detail" :href="route('tim.proyek.show', [$tim->slug, $k])" aria-label="Detail {{ $k->nama }}" />
                        <div class="progress progress-thin"><div class="progress-bar" style="width:{{ $k->rab_progres }}%"></div></div>
                        <div class="text-muted fs-7">Progres <b class="angka">{{ Rupiah::persen($k->rab_progres, 1) }}</b></div>
                        <div class="fs-7 fw-bold angka text-end">{{ Rupiah::format($k->rab_total) }}</div>
                    </div>
                @empty
                    <x-kosong ikon="ki-abstract-26" judul="Belum ada proyek" teks="Buat proyek untuk mulai menyusun RAB, laporan harian, gambar, dan kontraknya.">
                        @if (Izin::kelolaKegiatan($user))<a href="{{ route('tim.proyek.create', $tim->slug) }}" class="btn btn-primary"><i class="ki-outline ki-plus" aria-hidden="true"></i>Buat proyek pertama</a>@endif
                    </x-kosong>
                @endforelse
            </div>
        </div>
        <div class="card">
            <div class="card-header align-items-center">
                <h2 class="card-title">Laporan terbaru</h2>
                <a href="{{ route('tim.laporan.index', $tim->slug) }}" class="btn btn-sm btn-garis">Semua</a>
            </div>
            <div class="card-body">
                @forelse ($log as $l)
                    <a href="{{ route('tim.proyek.show', [$tim->slug, $l->kegiatan_id, 'tab' => 'log']) }}" class="kabar__satu {{ $loop->first ? 'pt-0' : '' }}">
                        <i class="ki-outline ki-notepad-edit" aria-hidden="true"></i>
                        <span class="kabar__teks"><span class="fw-semibold d-block">{{ $l->kegiatan->nama }}</span><span class="d-block text-muted">{{ \Illuminate\Support\Str::limit($l->uraian, 80) }}</span><span class="kabar__waktu">{{ $l->tanggal->translatedFormat('j M Y') }} · {{ $l->pembuat?->name ?? 'Akun terhapus' }}</span></span>
                    </a>
                @empty
                    <x-kosong ikon="ki-notepad-edit" judul="Belum ada laporan" teks="Laporan harian dari lapangan tampil di sini." class="py-6" />
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
