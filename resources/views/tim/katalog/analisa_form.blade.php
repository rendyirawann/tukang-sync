@extends('tim.layout.app')
@section('title', $analisa->exists ? 'Ubah Analisa' : 'Analisa Baru')

@php
    $items = array_values(old('items', $analisa->exists ? $analisa->items->map(fn ($i) => ['material_id' => $i->material_id, 'koefisien' => $i->koefisien])->all() : [['material_id' => '', 'koefisien' => '']]));
    $kembali = route('tim.analisa.index', $tim->slug);
@endphp

@section('content')
<a href="{{ $kembali }}" class="kepala__kembali mb-5"><i class="ki-outline ki-arrow-left" aria-hidden="true"></i>Semua analisa</a>
<form method="POST" style="max-width:980px" action="{{ $analisa->exists ? route('tim.analisa.update', [$tim->slug, $analisa]) : route('tim.analisa.store', $tim->slug) }}">
    @csrf @if ($analisa->exists) @method('PUT') @endif
    <section class="card bagian"><div class="card-body"><div class="row g-5">
        <div class="col-md-9"><label class="form-label required" for="aNama">Nama pekerjaan</label><input id="aNama" name="nama" value="{{ old('nama', $analisa->nama) }}" class="form-control" required maxlength="200"></div>
        <div class="col-md-3"><label class="form-label" for="aKode">Kode</label><input id="aKode" name="kode" value="{{ old('kode', $analisa->kode) }}" class="form-control" maxlength="30"></div>
        <div class="col-md-6"><label class="form-label required" for="aKategori">Kategori</label><select id="aKategori" name="kategori" class="form-select">@foreach ($kategori as $k => $v)<option value="{{ $k }}" @selected(old('kategori', $analisa->kategori?->value) === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label required" for="aSatuan">Per satuan</label><select id="aSatuan" name="satuan" class="form-select">@foreach ($satuan as $k => $v)<option value="{{ $k }}" @selected(old('satuan', $analisa->satuan) === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-12"><label class="form-label" for="aKet">Keterangan</label><input id="aKet" name="keterangan" value="{{ old('keterangan', $analisa->keterangan) }}" class="form-control" maxlength="255"></div>
    </div></div></section>

    <section class="card bagian"><div class="card-body" id="kebutuhan">
        <div class="bagian__kepala"><div><h2 class="bagian__judul">Kebutuhan per 1 satuan</h2><p class="bagian__ket">Koefisien boleh pecahan, mis. 0,23 zak semen.</p></div>
            <div class="text-end"><div class="text-muted fs-7">Harga satuan</div><div class="fs-3 fw-bold angka text-nowrap">Rp <span id="totalAnalisa">0</span></div></div></div>
        <div class="baris-ulang" data-ulang="kebutuhan">
            <div class="baris-ulang" data-ulang-isi>
                @foreach ($items as $i => $it)@include('tim.katalog._baris_analisa', ['i' => $i, 'it' => $it])@endforeach
            </div>
            <template>@include('tim.katalog._baris_analisa', ['i' => '__i__', 'it' => []])</template>
        </div>
        <button type="button" class="btn btn-sm btn-garis mt-4" data-tambah-baris="kebutuhan"><i class="ki-outline ki-plus" aria-hidden="true"></i>Tambah kebutuhan</button>
    </div></section>
    <div class="kaki-form"><button class="btn btn-primary flex-grow-1 flex-md-grow-0">Simpan analisa</button><a href="{{ $kembali }}" class="btn btn-garis">Batal</a></div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var wadah = document.getElementById('kebutuhan');
    var rp = function (x) { return Math.round(x).toLocaleString('id-ID'); };
    function hitung() {
        var total = 0;
        wadah.querySelectorAll('.baris-ulang__satu').forEach(function (b) {
            var o = b.querySelector('select').selectedOptions[0];
            var sub = (o && parseFloat(o.dataset.harga) || 0) * (parseFloat(b.querySelector('input').value) || 0);
            b.querySelector('[data-subtotal]').textContent = 'Rp ' + rp(sub);
            total += sub;
        });
        document.getElementById('totalAnalisa').textContent = rp(total);
    }
    wadah.addEventListener('input', hitung);
    wadah.addEventListener('change', hitung);
    hitung();
})();
</script>
@endpush
