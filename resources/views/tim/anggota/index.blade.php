@extends('tim.layout.app')
@section('title', 'Anggota Tim')

@php $sisaKuota = $tim->max_users - $anggota->count(); @endphp

@section('content')
<div class="kepala">
    <p class="kepala__sub mb-0"><b>{{ $anggota->count() }} dari {{ $tim->max_users }} akun</b> terpakai, termasuk owner.</p>
    @if ($boleh && $sisaKuota > 0)
        <div class="kepala__aksi"><button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#mAnggotaBaru"><i class="ki-outline ki-plus" aria-hidden="true"></i>Tambah anggota</button></div>
    @endif
</div>

<div class="kisi-kartu">
    @foreach ($anggota as $a)
        <div class="card"><div class="card-body d-flex flex-column">
            <div class="d-flex gap-4 align-items-center mb-4">
                <span class="tp-avatar">{{ $a->initials }}</span>
                <div class="min-w-0"><div class="fw-bold text-truncate">{{ $a->name }}@if ($a->id === auth()->id()) <span class="text-muted fw-normal">(Anda)</span>@endif</div>
                    <div class="text-muted fs-7 text-truncate">{{ $a->email }}</div></div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <span class="badge {{ $a->isPengelola() ? 'badge-light-warning' : 'badge-light-primary' }}">{{ $a->peran?->label() }}</span>
                @if ($a->jabatan)<span class="badge badge-light">{{ $a->jabatan }}</span>@endif
                @unless ($a->is_active)<span class="badge badge-light-danger">Nonaktif</span>@endunless
            </div>
            <p class="text-muted fs-7 mt-3 mb-0">{{ $a->peran?->keterangan() }}</p>
            @if ($boleh)
                <div class="aksi-jejer justify-content-start mt-auto pt-5">
                    <x-tombol jenis="ubah" data-bs-toggle="modal" data-bs-target="#mAnggota{{ $loop->index }}" />
                    @if ($a->id !== auth()->id())<x-hapus :aksi="route('tim.anggota.destroy', [$tim->slug, $a])" tanya="Hapus akun {{ $a->name }}?" />@endif
                </div>
            @endif
        </div></div>
    @endforeach
</div>

@if ($boleh)
    @foreach ($anggota->prepend(null) as $a)
        @php $idModal = $a ? 'mAnggota'.($loop->index - 1) : 'mAnggotaBaru'; @endphp
        <div class="modal fade" id="{{ $idModal }}" tabindex="-1" aria-labelledby="{{ $idModal }}Judul" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg"><div class="modal-content">
                <div class="modal-header"><h2 class="modal-title fs-4 fw-bold" id="{{ $idModal }}Judul">{{ $a ? 'Ubah '.$a->name : 'Tambah anggota' }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="modal-body">@include('tim.anggota._form', ['u' => $a, 'idModal' => $idModal, 'aksi' => $a ? route('tim.anggota.update', [$tim->slug, $a]) : route('tim.anggota.store', $tim->slug)])</div>
            </div></div>
        </div>
    @endforeach
    @if ($errors->any() && old('_modal'))
        @push('scripts')
        <script>
            (function () { var m = document.getElementById(@json(old('_modal'))); if (m) { bootstrap.Modal.getOrCreateInstance(m).show(); } })();
        </script>
        @endpush
    @endif
@endif
@endsection
