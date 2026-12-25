@extends('tim.layout.app')
@section('title', 'Log Aktivitas')

@php
    $disaring = array_filter($filter) !== [];
    $perHari = $log->getCollection()->groupBy(fn ($l) => $l->created_at->toDateString());
    $agen = function (?string $ua): string {
        $a = new \Jenssegers\Agent\Agent;
        $a->setUserAgent((string) $ua);
        return collect([$a->browser(), $a->platform()])->filter()->implode(' di ') ?: 'Aplikasi Android';
    };
@endphp

@section('content')
<div class="kepala"><p class="kepala__sub mb-0">{{ $semua ? 'Jejak perubahan yang dilakukan seluruh anggota tim, dari web maupun aplikasi Android.' : 'Jejak perubahan yang Anda lakukan, dari web maupun aplikasi Android.' }}</p></div>

<div class="card">
    <form method="GET" class="saring" data-saring>
        <div class="penuh"><label class="form-label" for="sQ">Cari</label><input type="search" id="sQ" name="q" value="{{ $filter['q'] ?? '' }}" class="form-control" placeholder="Aksi, nama data, atau nama orang"></div>
        @if ($semua)
            <div class="penuh"><label class="form-label" for="sUser">Anggota</label><select id="sUser" name="user_id" class="form-select"><option value="">Semua anggota</option>@foreach ($anggota as $a)<option value="{{ $a->id }}" @selected(($filter['user_id'] ?? '') === $a->id)>{{ $a->name }}</option>@endforeach</select></div>
        @endif
        <div class="penuh"><label class="form-label" for="sModul">Bagian</label><select id="sModul" name="modul" class="form-select"><option value="">Semua bagian</option>@foreach ($modul as $k => $v)<option value="{{ $k }}" @selected(($filter['modul'] ?? '') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="form-label" for="sDari">Dari</label><input type="date" id="sDari" name="dari" value="{{ $filter['dari'] ?? '' }}" class="form-control"></div>
        <div><label class="form-label" for="sSampai">Sampai</label><input type="date" id="sSampai" name="sampai" value="{{ $filter['sampai'] ?? '' }}" class="form-control"></div>
        <div class="penuh"><button class="btn btn-garis w-100">Cari</button></div>
    </form>
    <div class="card-body">
        @forelse ($perHari as $tanggal => $daftar)
            <h2 class="fs-7 fw-bold text-muted {{ $loop->first ? '' : 'mt-8' }} mb-4">{{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('l, j F Y') }}</h2>
            <ul class="jejak">
                @foreach ($daftar as $l)
                    <li>
                        <span class="ikon-kotak"><i class="ki-outline {{ $l->ikon() }}" aria-hidden="true"></i></span>
                        <div class="jejak__isi">
                            <div><b>{{ $l->user_nama ?? 'Tidak dikenal' }}</b> {{ mb_strtolower(mb_substr($l->aksi, 0, 1)).mb_substr($l->aksi, 1) }}@if ($l->subjek_label): <span class="fw-semibold">{{ $l->subjek_label }}</span>@endif</div>
                            <div class="kabar__waktu">{{ $l->created_at->format('H:i') }} · {{ $modul[$l->modul] ?? 'Lain-lain' }}@unless ($l->berhasil) · <span class="text-danger fw-semibold">gagal</span>@endunless</div>
                            <div class="collapse" id="jejak{{ $l->id }}">
                                <dl class="data-jejer mt-4">
                                    <div><dt>Waktu tepat</dt><dd>{{ $l->created_at->translatedFormat('j M Y, H:i:s') }}</dd></div>
                                    <div><dt>Perangkat</dt><dd>{{ $agen($l->user_agent) }}</dd></div>
                                    <div><dt>Alamat IP</dt><dd>{{ $l->ip ?? '-' }}</dd></div>
                                    <div><dt>Peran saat itu</dt><dd>{{ $l->user_role ? ucfirst($l->user_role) : '-' }}</dd></div>
                                </dl>
                            </div>
                        </div>
                        <x-tombol jenis="detail" data-bs-toggle="collapse" data-bs-target="#jejak{{ $l->id }}" aria-expanded="false" />
                    </li>
                @endforeach
            </ul>
        @empty
            <x-kosong ikon="ki-questionnaire-tablet" :judul="$disaring ? 'Tidak ada aktivitas yang cocok' : 'Belum ada aktivitas'" :teks="$disaring ? 'Ubah kata kunci atau saringannya.' : 'Perubahan data dan login akan tercatat di sini.'" />
        @endforelse
        {{ $log->links() }}
    </div>
</div>
@endsection
