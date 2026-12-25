@extends('tim.layout.app')
@section('title', 'Kontrak')

@php $disaring = $cari !== '' || $status; @endphp

@section('content')
<div class="kepala">
    <p class="kepala__sub mb-0">Draft surat perjanjian tersusun otomatis dari data proyek, lalu bisa Anda edit sebelum difinalkan.</p>
    @if (! $tim->hanyaBaca() && $daftarProyek->isNotEmpty())
        <div class="kepala__aksi"><button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#kontrakBaru"><i class="ki-outline ki-plus" aria-hidden="true"></i>Buat draft kontrak</button></div>
    @endif
</div>

<div class="card">
    <form method="GET" class="saring" data-saring>
        <div class="penuh"><label class="form-label" for="sQ">Cari</label><input type="search" id="sQ" name="q" value="{{ $cari }}" class="form-control" placeholder="Nomor, judul, atau nama proyek"></div>
        <div><label class="form-label" for="sStatus">Status</label>
            <select name="status" id="sStatus" class="form-select"><option value="">Semua status</option>@foreach (\App\Enums\StatusKontrak::opsi() as $k => $v)<option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><button class="btn btn-garis w-100">Cari</button></div>
    </form>
    <div class="card-body">
        @if ($kontrak->isEmpty())
            <x-kosong ikon="ki-document" :judul="$disaring ? 'Tidak ada kontrak yang cocok' : 'Belum ada kontrak'"
                :teks="$disaring ? 'Coba kata kunci atau status lain.' : ($daftarProyek->isEmpty() ? 'Buat proyek lebih dulu; kontraknya disusun dari data proyek itu.' : 'Pilih proyek, dan pasal, nilai, jadwal, serta terminnya terisi otomatis.')">
                @if (! $disaring && $daftarProyek->isEmpty() && ! $tim->hanyaBaca())<a href="{{ route('tim.proyek.create', $tim->slug) }}" class="btn btn-primary">Buat proyek</a>@endif
            </x-kosong>
        @else
            @include('tim.kontrak._tabel', ['denganProyek' => true])
            {{ $kontrak->links() }}
        @endif
    </div>
</div>

<div class="modal fade" id="kontrakBaru" tabindex="-1" aria-labelledby="judulKontrakBaru" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" action="{{ route('tim.kontrak.store', $tim->slug) }}" data-loader="Menyusun draft kontrak…">
        @csrf
        <div class="modal-header"><h2 class="modal-title fs-4 fw-bold" id="judulKontrakBaru">Buat draft kontrak</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <label class="form-label" for="kProyek">Proyek</label>
            <select id="kProyek" name="kegiatan_id" class="form-select" required>@foreach ($daftarProyek as $p)<option value="{{ $p->id }}">{{ $p->nama }}</option>@endforeach</select>
            <div class="form-text mt-3">Nama pekerjaan, lokasi, nilai, jadwal, para pihak, dan lampiran diambil dari proyek ini.</div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Buat draft</button></div>
    </form></div>
</div>
@endsection
