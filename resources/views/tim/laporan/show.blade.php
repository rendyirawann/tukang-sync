@extends('tim.layout.app')
@section('title', 'Laporan '.$log->tanggal->translatedFormat('j F Y'))

@php
    use App\Models\LogHarian;
    $angka = fn ($n) => $n === null ? '-' : rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
    $urlPdf = fn (array $q = []) => route('tim.proyek.log.pdf', [$tim->slug, $proyek, 'tanggal' => $log->tanggal->toDateString()] + $q);
@endphp

@section('content')
<div class="kepala">
    <div>
        <a href="{{ route('tim.proyek.show', [$tim->slug, $proyek, 'tab' => 'log']) }}" class="kepala__kembali"><i class="ki-outline ki-arrow-left" aria-hidden="true"></i>{{ $proyek->nama }}</a>
        <h1 class="kepala__judul">{{ $log->tanggal->translatedFormat('l, j F Y') }}</h1>
        <div class="kepala__sub">Dibuat oleh {{ $log->pembuat?->name ?? 'akun terhapus' }} · {{ $log->created_at?->translatedFormat('j M Y, H:i') }}</div>
    </div>
    <div class="kepala__aksi">
        <a href="{{ $urlPdf() }}" target="_blank" rel="noopener" class="btn btn-garis"><i class="ki-outline ki-eye" aria-hidden="true"></i>Lihat PDF</a>
        <a href="{{ $urlPdf(['unduh' => 1]) }}" data-unduh class="btn btn-primary"><i class="ki-outline ki-file-down" aria-hidden="true"></i>Unduh PDF</a>
        @if ($bolehUbah && ! $tim->hanyaBaca())
            <x-tombol jenis="ubah" :href="route('tim.proyek.log.edit', [$tim->slug, $proyek, $log])" />
            <x-hapus :aksi="route('tim.proyek.log.destroy', [$tim->slug, $proyek, $log])" tanya="Hapus laporan harian ini?" />
        @endif
    </div>
</div>

<div class="jarak">
    <div class="card"><div class="card-body">
        <dl class="data-jejer">
            <div><dt>Jam kerja</dt><dd>{{ $log->jam_mulai || $log->jam_selesai ? ($log->jam_mulai ?? '…').' – '.($log->jam_selesai ?? '…') : '-' }}</dd></div>
            <div><dt>Cuaca</dt><dd>{{ $log->cuacaLabel() }}</dd></div>
            <div><dt>Tenaga kerja</dt><dd>{{ $log->jumlah_pekerja !== null ? $log->jumlah_pekerja.' orang' : '-' }}</dd></div>
            <div><dt>Progres fisik</dt><dd>{{ $log->progres_fisik !== null ? \App\Support\Rupiah::persen($log->progres_fisik, 1) : '-' }}</dd></div>
            <div><dt>Kecelakaan kerja</dt><dd class="{{ $log->insiden_k3 ? 'text-danger' : '' }}">{{ $log->insiden_k3 ? $log->insiden_k3.' kejadian' : 'Nihil' }}</dd></div>
        </dl>
    </div></div>

    <div class="jarak jarak--21">
        <div class="jarak">
            <div class="card"><div class="card-header align-items-center"><h2 class="card-title">Pekerjaan hari ini</h2></div><div class="card-body">
                <p class="teks-bebas mb-0">{{ $log->uraian }}</p>
                @if ($log->rincian_pekerjaan)
                    <table class="table table-row-dashed mt-5"><thead><tr><th>Uraian</th><th class="text-end">Volume</th></tr></thead><tbody>
                        @foreach ($log->rincian_pekerjaan as $p)<tr><td>{{ $p['uraian'] }}</td><td class="text-end fw-semibold text-nowrap">{{ $angka($p['volume'] ?? null) }} {{ $p['satuan'] ?? '' }}</td></tr>@endforeach
                    </tbody></table>
                @endif
            </div></div>
            @foreach (['kendala' => 'Kendala', 'tindak_lanjut' => 'Tindak lanjut', 'rencana_besok' => 'Rencana besok', 'catatan_k3' => 'Catatan K3'] as $k => $judul)
                @if ($log->{$k})<div class="card"><div class="card-header align-items-center"><h2 class="card-title">{{ $judul }}</h2></div><div class="card-body"><p class="teks-bebas mb-0">{{ $log->{$k} }}</p></div></div>@endif
            @endforeach
            @if ($log->foto->isNotEmpty())
                <div class="card"><div class="card-header align-items-center"><h2 class="card-title">Foto lapangan</h2></div><div class="card-body">
                    <div class="foto-jejer" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr))">
                        @foreach ($log->foto as $f)<a class="foto-jejer__satu" href="{{ route('tim.proyek.log.foto', [$tim->slug, $proyek, $f]) }}" target="_blank" rel="noopener"><img src="{{ route('tim.proyek.log.foto', [$tim->slug, $proyek, $f]) }}" alt="Foto lapangan {{ $loop->iteration }}" loading="lazy"></a>@endforeach
                    </div>
                </div></div>
            @endif
        </div>
        <div class="jarak align-content-start">
            <div class="card"><div class="card-header align-items-center"><h2 class="card-title">Tenaga kerja</h2></div><div class="card-body">
                <table class="table table-row-dashed"><tbody>
                    @forelse ($log->tenaga_kerja ?? [] as $t)<tr><td>{{ $t['jabatan'] }}</td><td class="text-end fw-semibold">{{ $t['jumlah'] }}</td></tr>@empty<tr><td class="text-muted">{{ $log->jumlah_pekerja ? $log->jumlah_pekerja.' pekerja, tanpa rincian jabatan' : 'Belum dicatat' }}</td></tr>@endforelse
                </tbody></table>
            </div></div>
            <div class="card"><div class="card-header align-items-center"><h2 class="card-title">Material masuk</h2></div><div class="card-body">
                <table class="table table-row-dashed"><tbody>
                    @forelse ($log->material ?? [] as $m)<tr><td>{{ $m['nama'] }}@if (! empty($m['keterangan']))<div class="text-muted fs-7">{{ $m['keterangan'] }}</div>@endif</td><td class="text-end fw-semibold text-nowrap">{{ $angka($m['qty'] ?? null) }} {{ $m['satuan'] ?? '' }}</td></tr>@empty<tr><td class="text-muted">Tidak ada catatan material</td></tr>@endforelse
                </tbody></table>
            </div></div>
            <div class="card"><div class="card-header align-items-center"><h2 class="card-title">Peralatan</h2></div><div class="card-body">
                <table class="table table-row-dashed"><tbody>
                    @forelse ($log->alat ?? [] as $a)<tr><td>{{ $a['nama'] }}<div class="text-muted fs-7">{{ LogHarian::KONDISI_ALAT[$a['kondisi'] ?? ''] ?? '-' }}</div></td><td class="text-end fw-semibold">{{ $a['jumlah'] ?? '-' }} unit</td></tr>@empty<tr><td class="text-muted">Tidak ada catatan alat</td></tr>@endforelse
                </tbody></table>
            </div></div>
        </div>
    </div>
</div>
@endsection
