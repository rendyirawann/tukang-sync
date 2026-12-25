@extends('tim.layout.app')
@section('title', 'Detail Item RAB')

@php
    $rp = fn ($n) => \App\Support\Rupiah::format($n);
    $angka = fn ($n) => rtrim(rtrim(number_format((float) $n, 4, ',', '.'), '0'), ',');
    $kelolaRab = \App\Support\Izin::kelolaRab($user) && ! $tim->hanyaBaca();
@endphp

@section('content')
<div class="kepala">
    <div class="min-w-0">
        <a href="{{ route('tim.proyek.show', [$tim->slug, $proyek, 'tab' => 'rab']) }}" class="kepala__kembali"><i class="ki-outline ki-arrow-left" aria-hidden="true"></i>{{ $proyek->nama }}</a>
        <h1 class="kepala__judul">{{ $p->nama }}</h1>
        <div class="kepala__sub">{{ collect([$p->lokasiLabel(), $p->komponen?->label(), $p->kategori?->label()])->filter()->implode(' · ') }}</div>
    </div>
    @if ($kelolaRab)
        <div class="kepala__aksi">
            <x-tombol jenis="ubah" teks="Ubah item" :href="route('tim.proyek.pekerjaan.edit', [$tim->slug, $proyek, $p])" />
            <x-hapus :aksi="route('tim.proyek.pekerjaan.destroy', [$tim->slug, $proyek, $p])" tanya="Hapus item RAB {{ $p->nama }}?" teks="Hapus item" />
        </div>
    @endif
</div>

<div class="jarak">
    <div class="jarak jarak--2">
        <div class="card"><div class="card-body">
            <div class="text-muted fs-7">Total</div>
            <div class="fs-1 fw-bold angka mb-5">{{ $rp($p->total) }}</div>
            <dl class="data-jejer">
                <div><dt>Volume{{ $p->volume_manual ? ' (manual)' : '' }}</dt><dd>{{ $angka($p->volume) }} {{ $p->satuanSimbol() }}</dd></div>
                <div><dt>Harga satuan</dt><dd>{{ $rp($p->harga_satuan) }} / {{ $p->satuanSimbol() }}</dd></div>
                <div><dt>Jumlah</dt><dd>{{ $angka($p->jumlah) }}</dd></div>
                @foreach (['panjang', 'lebar', 'tinggi'] as $d) @if ($p->{$d})<div><dt>{{ ucfirst($d) }}</dt><dd>{{ $angka($p->{$d}) }} m</dd></div>@endif @endforeach
                <div><dt>Analisa</dt><dd>{{ $p->analisa?->nama ?? 'Borongan' }}</dd></div>
                @if ($p->rencana_mulai || $p->rencana_selesai)<div><dt>Rencana</dt><dd>{{ $p->rencana_mulai?->translatedFormat('j M Y') ?? '…' }} – {{ $p->rencana_selesai?->translatedFormat('j M Y') ?? '…' }}</dd></div>@endif
                @if ($p->keterangan)<div><dt>Keterangan</dt><dd>{{ $p->keterangan }}</dd></div>@endif
            </dl>
        </div></div>
        <div class="card"><div class="card-body">
            <div class="d-flex justify-content-between align-items-baseline mb-3"><h2 class="bagian__judul">Progres</h2><span class="fs-2 fw-bold angka" id="nilaiProgres">{{ $p->progres }}%</span></div>
            <div class="progress progress-thin" style="height:10px"><div class="progress-bar" id="batangProgres" style="width:{{ $p->progres }}%"></div></div>
            <div class="text-muted fs-7 mt-3">Senilai {{ $rp($p->nilaiProgres()) }}</div>
            @if (\App\Support\Izin::isiProgres($user) && ! $tim->hanyaBaca())
                <form method="POST" action="{{ route('tim.proyek.pekerjaan.progres', [$tim->slug, $proyek, $p]) }}" class="mt-6">
                    @csrf @method('PATCH')
                    <label class="form-label" for="geserProgres">Geser untuk memperbarui</label>
                    <input type="range" min="0" max="100" step="5" name="progres" id="geserProgres" value="{{ $p->progres }}" class="form-range mb-4">
                    <button class="btn btn-gold w-100">Simpan progres</button>
                </form>
            @endif
        </div></div>
    </div>

    <div class="card"><div class="card-header align-items-center">
        <h2 class="card-title">Kebutuhan material dan upah</h2>
        @if ($kelolaRab && $p->kebutuhan->isNotEmpty())
            <form method="POST" action="{{ route('tim.proyek.pekerjaan.segarkan', [$tim->slug, $proyek, $p]) }}">@csrf<button class="btn btn-sm btn-garis">Segarkan harga dari katalog</button></form>
        @endif
    </div>
    <div class="card-body">
        @if ($p->kebutuhan->isEmpty())
            <x-kosong ikon="ki-parcel" judul="Pekerjaan borongan tanpa rincian" teks="Pilih analisa harga satuan di tombol Ubah item untuk menghitung kebutuhannya." />
        @else
        <table class="table table-row-dashed tabel-kartu">
            <thead><tr><th>Nama</th><th class="text-end">Koefisien</th><th class="text-end">Kebutuhan</th><th class="text-end">Harga satuan</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
            @foreach ($p->kebutuhan as $k)
                <tr><td class="utama"><span class="fw-semibold">{{ $k->nama }}</span> <span class="badge badge-light">{{ \App\Models\Material::KATEGORI[$k->kategori] ?? $k->kategori }}</span></td>
                    <td data-label="Koefisien" class="text-end">{{ $k->koefisien !== null ? $angka($k->koefisien) : '-' }}</td>
                    <td data-label="Kebutuhan" class="text-end text-nowrap">{{ $angka($k->qty) }} {{ $k->satuan }}</td>
                    <td data-label="Harga satuan" class="text-end text-nowrap">{{ $rp($k->harga_satuan) }}</td>
                    <td data-label="Subtotal" class="text-end fw-bold text-nowrap">{{ $rp($k->subtotal) }}</td></tr>
            @endforeach
            </tbody>
            <tfoot><tr class="fw-bold"><td colspan="4" class="sembunyi-hp">Total</td><td data-label="Total" class="text-end text-nowrap">{{ $rp($p->kebutuhan->sum('subtotal')) }}</td></tr></tfoot>
        </table>
        @endif
    </div></div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var g = document.getElementById('geserProgres');
        if (g) { g.addEventListener('input', function () { document.getElementById('nilaiProgres').textContent = g.value + '%'; document.getElementById('batangProgres').style.width = g.value + '%'; }); }
    })();
</script>
@endpush
