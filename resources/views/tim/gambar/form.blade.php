@extends('tim.layout.app')
@section('title', $g->exists ? 'Ubah Data Gambar' : 'Unggah Shop Drawing')

@php
    $disiplin = old('disiplin', $g->disiplin?->value);
    $kembali = $g->exists ? route('tim.proyek.gambar.show', [$tim->slug, $proyek, $g]) : route('tim.proyek.show', [$tim->slug, $proyek, 'tab' => 'gambar']);
@endphp

@section('content')
<a href="{{ $kembali }}" class="kepala__kembali mb-5"><i class="ki-outline ki-arrow-left" aria-hidden="true"></i>{{ $g->exists ? $g->nomor : $proyek->nama }}</a>
<form method="POST" enctype="multipart/form-data" style="max-width:860px" data-loader="{{ $g->exists ? 'Menyimpan…' : 'Mengunggah gambar…' }}"
    action="{{ $g->exists ? route('tim.proyek.gambar.update', [$tim->slug, $proyek, $g]) : route('tim.proyek.gambar.store', [$tim->slug, $proyek]) }}">
    @csrf @if ($g->exists) @method('PUT') @endif
    <div class="card"><div class="card-body">
        <div class="row g-5">
            <div class="col-md-6"><label class="form-label required" for="disiplin">Disiplin</label>
                <select id="disiplin" name="disiplin" class="form-select">@foreach (\App\Enums\DisiplinGambar::opsi() as $k => $v)<option value="{{ $k }}" @selected($disiplin === $k)>{{ $v }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label required" for="nomor">Nomor gambar</label><input id="nomor" name="nomor" value="{{ old('nomor', $g->nomor ?? $nomorSaran[$disiplin] ?? '') }}" class="form-control" required maxlength="60"></div>
            <div class="col-12"><label class="form-label required" for="judul">Judul gambar</label><input id="judul" name="judul" value="{{ old('judul', $g->judul) }}" class="form-control" required maxlength="200" placeholder="Mis. Denah penulangan pelat lantai 2"></div>
            <div class="col-md-8"><label class="form-label" for="pekerjaan">Item RAB terkait</label>
                <select id="pekerjaan" name="pekerjaan_id" class="form-select"><option value="">Tidak ditautkan</option>@foreach ($pekerjaan as $p)<option value="{{ $p->id }}" @selected((int) old('pekerjaan_id', $g->pekerjaan_id) === $p->id)>{{ $p->nama }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label" for="skala">Skala</label><input id="skala" name="skala" value="{{ old('skala', $g->skala) }}" class="form-control" maxlength="20" placeholder="1:50"></div>
            <div class="col-12"><label class="form-label" for="keterangan">Keterangan</label><input id="keterangan" name="keterangan" value="{{ old('keterangan', $g->keterangan) }}" class="form-control" maxlength="500"></div>
            @unless ($g->exists)
                <div class="col-12"><span class="form-label d-block">Berkas gambar</span>@include('tim.gambar._berkas')</div>
                <div class="col-12"><label class="form-label" for="catatan">Catatan untuk peninjau</label><textarea id="catatan" name="catatan" rows="2" class="form-control" maxlength="500">{{ old('catatan') }}</textarea></div>
            @endunless
        </div>
    </div></div>
    <div class="kaki-form">
        <button class="btn btn-primary flex-grow-1 flex-md-grow-0">{{ $g->exists ? 'Simpan perubahan' : 'Unggah gambar' }}</button>
        <a href="{{ $kembali }}" class="btn btn-garis">Batal</a>
    </div>
</form>
@endsection

@unless ($g->exists)
@push('scripts')
<script>
(function () {
    // Nomor mengikuti disiplin, selama belum diketik sendiri.
    var saran = @json($nomorSaran), nomor = document.getElementById('nomor'), disiplin = document.getElementById('disiplin');
    disiplin.addEventListener('change', function () {
        if (Object.values(saran).indexOf(nomor.value) >= 0 || !nomor.value) { nomor.value = saran[disiplin.value]; }
    });
})();
</script>
@endpush
@endunless
