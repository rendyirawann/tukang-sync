@extends('tim.layout.app')
@section('title', $proyek->nama)

@php
    use App\Support\Izin;

    $rp = fn ($n) => \App\Support\Rupiah::format($n);
    $kelolaRab = Izin::kelolaRab($user) && ! $tim->hanyaBaca();
    $tabs = ['ringkasan' => 'Ringkasan', 'rab' => 'Struktur & RAB', 'material' => 'Kebutuhan Material', 'log' => 'Laporan Harian', 'gambar' => 'Shop Drawing', 'belanja' => 'Belanja'];
    if (Izin::kelolaKontrak($user)) {
        $tabs['kontrak'] = 'Kontrak';
    }
    $warna = ['draft' => 'warning', 'berjalan' => 'primary', 'selesai' => 'success', 'batal' => 'danger'];
@endphp

@section('content')
<div class="kepala">
    <div class="min-w-0">
        <a href="{{ route('tim.proyek.index', $tim->slug) }}" class="kepala__kembali"><i class="ki-outline ki-arrow-left" aria-hidden="true"></i>Semua proyek</a>
        <h1 class="kepala__judul">{{ $proyek->nama }} <span class="badge badge-light-{{ $warna[$proyek->status->value] }} align-middle">{{ $proyek->status->label() }}</span></h1>
        <div class="kepala__sub">{{ collect([$proyek->kode, $proyek->lokasi ?: 'Lokasi belum diisi', $proyek->klien_nama])->filter()->implode(' · ') }}</div>
    </div>
    <div class="kepala__aksi">
        <x-tombol jenis="pdf" teks="Ekspor laporan" data-bs-toggle="modal" data-bs-target="#ekspor" />
        @if (Izin::kelolaKegiatan($user) && ! $tim->hanyaBaca())
            <x-tombol jenis="ubah" teks="Ubah proyek" :href="route('tim.proyek.edit', [$tim->slug, $proyek])" />
            <x-hapus :aksi="route('tim.proyek.destroy', [$tim->slug, $proyek])" tanya="Hapus proyek ini beserta seluruh RAB-nya?" teks="Hapus proyek" />
        @endif
    </div>
</div>

<nav class="tab-proyek" aria-label="Bagian proyek">
    @foreach ($tabs as $k => $label)
        <a href="{{ route('tim.proyek.show', [$tim->slug, $proyek, 'tab' => $k]) }}" class="{{ $tab === $k ? 'aktif' : '' }}" @if ($tab === $k) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>

@includeWhen(array_key_exists($tab, $tabs), 'tim.proyek.tab_'.$tab)
@include('tim.proyek._ekspor')
@endsection
