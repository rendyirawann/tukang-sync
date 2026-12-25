@extends('tim.layout.app')
@section('title', $proyek->exists ? 'Ubah Proyek' : 'Proyek Baru')

@php
    $v = fn (string $k) => old($k, $proyek->{$k});
    $kembali = $proyek->exists ? route('tim.proyek.show', [$tim->slug, $proyek]) : route('tim.proyek.index', $tim->slug);
@endphp

@section('content')
<a href="{{ $kembali }}" class="kepala__kembali mb-5"><i class="ki-outline ki-arrow-left" aria-hidden="true"></i>{{ $proyek->exists ? $proyek->nama : 'Semua proyek' }}</a>
<form method="POST" style="max-width:980px" action="{{ $proyek->exists ? route('tim.proyek.update', [$tim->slug, $proyek]) : route('tim.proyek.store', $tim->slug) }}">
    @csrf
    @if ($proyek->exists) @method('PUT') @endif
    <section class="card bagian"><div class="card-body">
        <div class="bagian__kepala"><h2 class="bagian__judul">Data proyek</h2></div>
        <div class="row g-5">
            <div class="col-md-8"><label class="form-label required" for="nama">Nama proyek</label><input id="nama" name="nama" value="{{ $v('nama') }}" class="form-control" required maxlength="150" placeholder="Mis. Rumah Tinggal 2 Lantai"></div>
            <div class="col-md-4"><label class="form-label" for="kode">Kode</label><input id="kode" name="kode" value="{{ $v('kode') }}" class="form-control" maxlength="40" placeholder="PRJ-001"></div>
            <div class="col-12"><label class="form-label" for="lokasi">Lokasi</label><input id="lokasi" name="lokasi" value="{{ $v('lokasi') }}" class="form-control" maxlength="150"></div>
            <div class="col-6 col-md-4"><label class="form-label" for="mulai">Tanggal mulai</label><input type="date" id="mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai', $proyek->tanggal_mulai?->format('Y-m-d')) }}" class="form-control"></div>
            <div class="col-6 col-md-4"><label class="form-label" for="selesai">Tanggal selesai</label><input type="date" id="selesai" name="tanggal_selesai" value="{{ old('tanggal_selesai', $proyek->tanggal_selesai?->format('Y-m-d')) }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label required" for="status">Status</label>
                <select name="status" id="status" class="form-select">
                    @foreach (\App\Enums\StatusKegiatan::cases() as $s)<option value="{{ $s->value }}" @selected(old('status', $proyek->status?->value ?? $proyek->status) === $s->value)>{{ $s->label() }}</option>@endforeach
                </select></div>
            <div class="col-md-6"><label class="form-label" for="pagu">Nilai kontrak / pagu (Rp)</label><input id="pagu" name="pagu" value="{{ old('pagu', (int) $proyek->pagu) }}" class="form-control" data-rupiah></div>
            <div class="col-md-6"><label class="form-label" for="dana">Sumber dana</label><input id="dana" name="sumber_dana" value="{{ $v('sumber_dana') }}" class="form-control" maxlength="100" placeholder="Mis. Pribadi, KPR, APBD"></div>
            <div class="col-12"><label class="form-label" for="ket">Keterangan</label><textarea id="ket" name="keterangan" rows="3" class="form-control" maxlength="2000">{{ $v('keterangan') }}</textarea></div>
        </div>
    </div></section>
    <section class="card bagian"><div class="card-body">
        <div class="bagian__kepala"><div><h2 class="bagian__judul">Pemberi tugas</h2><p class="bagian__ket">Dipakai otomatis di draft kontrak dan kolom tanda tangan laporan harian.</p></div></div>
        <div class="row g-5">
            <div class="col-md-6"><label class="form-label" for="kNama">Nama</label><input id="kNama" name="klien_nama" value="{{ $v('klien_nama') }}" class="form-control" maxlength="150"></div>
            <div class="col-md-6"><label class="form-label" for="kJabatan">Jabatan</label><input id="kJabatan" name="klien_jabatan" value="{{ $v('klien_jabatan') }}" class="form-control" maxlength="100" placeholder="Mis. Pemilik rumah, Direktur"></div>
            <div class="col-md-6"><label class="form-label" for="kIdentitas">NIK / NPWP</label><input id="kIdentitas" name="klien_identitas" value="{{ $v('klien_identitas') }}" class="form-control" maxlength="60"></div>
            <div class="col-md-6"><label class="form-label" for="kTelepon">Telepon</label><input id="kTelepon" type="tel" name="klien_telepon" value="{{ $v('klien_telepon') }}" class="form-control" maxlength="30"></div>
            <div class="col-12"><label class="form-label" for="kAlamat">Alamat</label><input id="kAlamat" name="klien_alamat" value="{{ $v('klien_alamat') }}" class="form-control" maxlength="255"></div>
            <div class="col-12"><label class="form-label" for="konsultan">Konsultan pengawas</label><input id="konsultan" name="konsultan_pengawas" value="{{ $v('konsultan_pengawas') }}" class="form-control" maxlength="150" placeholder="Kosongkan bila tidak ada"></div>
        </div>
    </div></section>
    <div class="kaki-form">
        <button class="btn btn-primary flex-grow-1 flex-md-grow-0">Simpan proyek</button>
        <a href="{{ $kembali }}" class="btn btn-garis">Batal</a>
    </div>
</form>
@endsection
