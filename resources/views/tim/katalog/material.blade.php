@extends('tim.layout.app')
@section('title', 'Katalog Material')

@php
    // Isian yang ditolak, supaya modalnya terbuka lagi dengan isi terakhir.
    $lama = $errors->any() && old('nama') !== null
        ? ['id' => old('_id')] + collect(old())->only(['nama', 'kode', 'kategori', 'merek', 'satuan', 'aktif', 'harga'])->all() : null;
    $aksiLama = $lama && $lama['id'] ? route('tim.material.update', [$tim->slug, (int) $lama['id']]) : null;
@endphp

@section('content')
<div class="kepala">
    <p class="kepala__sub mb-0">Dasar perhitungan semua RAB. Harga tiap daerah berbeda, sesuaikan dengan harga setempat.</p>
    @if ($boleh)<div class="kepala__aksi"><button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#mMaterial" data-baru><i class="ki-outline ki-plus" aria-hidden="true"></i>Tambah material</button></div>@endif
</div>

<div class="card">
    <form class="saring" method="GET" data-saring>
        <div class="penuh"><label class="form-label" for="sQ">Cari</label><input type="search" id="sQ" name="q" value="{{ $cari }}" class="form-control" placeholder="Nama material"></div>
        <div><label class="form-label" for="sKategori">Kategori</label><select id="sKategori" name="kategori" class="form-select"><option value="">Semua kategori</option>
            @foreach (\App\Models\Material::KATEGORI as $k => $v)<option value="{{ $k }}" @selected($kategori === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><button class="btn btn-garis w-100">Cari</button></div>
    </form>
    <div class="card-body">
        @if ($material->isEmpty())
            <x-kosong ikon="ki-parcel" judul="Tidak ada material" :teks="$cari || $kategori ? 'Coba kata kunci atau kategori lain.' : 'Tambahkan material, upah, dan alat beserta harganya.'" />
        @else
        <table class="table table-row-dashed tabel-kartu">
            <thead><tr><th>Nama</th><th>Kategori</th><th>Merek / toko</th><th class="text-end">Harga</th><th></th></tr></thead>
            <tbody>
            @foreach ($material as $m)
                <tr>
                    <td class="utama"><div class="fw-semibold">{{ $m->nama }} @unless ($m->aktif)<span class="badge badge-light-danger">Nonaktif</span>@endunless</div><div class="text-muted fs-7">{{ $m->kode }}</div></td>
                    <td data-label="Kategori">{{ $m->kategoriLabel() }}</td>
                    <td data-label="Merek / toko">{{ collect([$m->merek, $m->toko])->filter()->implode(' · ') ?: '-' }}</td>
                    <td data-label="Harga" class="text-end text-nowrap"><span><b>{{ \App\Support\Rupiah::format($m->harga) }}</b> / {{ $m->satuan }}</span></td>
                    <td class="aksi">@if ($boleh)<div class="aksi-jejer">
                        <x-tombol jenis="ubah" data-bs-toggle="modal" data-bs-target="#mMaterial" data-aksi="{{ route('tim.material.update', [$tim->slug, $m]) }}" data-isi="{{ json_encode($m->only(['id', 'nama', 'kode', 'kategori', 'merek', 'satuan', 'aktif']) + ['harga' => (int) $m->harga]) }}" />
                        <x-hapus :aksi="route('tim.material.destroy', [$tim->slug, $m])" tanya="Hapus {{ $m->nama }} dari katalog?" />
                    </div>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        {{ $material->links() }}
        @endif
    </div>
</div>

@if ($boleh)
<div class="modal fade" id="mMaterial" tabindex="-1" aria-labelledby="mMaterialJudul" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-4 fw-bold" id="mMaterialJudul">Tambah material</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">@include('tim.katalog._form_material', ['aksi' => route('tim.material.store', $tim->slug)])</div>
    </div></div>
</div>
@push('scripts')
<script>
(function () {
    // Satu formulir dipakai bersama, diisi dari baris yang tombol Ubah-nya ditekan.
    var modal = document.getElementById('mMaterial'), f = document.getElementById('fMaterial'), baru = f.getAttribute('action');
    function isi(d, aksi) {
        f.action = aksi || baru;
        f.elements._method.value = aksi ? 'PUT' : 'POST';
        f.elements._id.value = d && d.id || '';
        document.getElementById('mMaterialJudul').textContent = aksi ? 'Ubah ' + d.nama : 'Tambah material';
        ['nama', 'kode', 'merek', 'satuan'].forEach(function (k) { f.elements[k].value = d ? d[k] || '' : ''; });
        f.elements.kategori.value = d ? d.kategori : 'material';
        PilihanCari.segarkan(f.elements.kategori);
        Tim.isiRupiah(document.getElementById('mHarga'), d ? d.harga : '');
        document.getElementById('mAktif').checked = d ? !!Number(d.aktif) : true;
    }
    modal.addEventListener('show.bs.modal', function (e) {
        var t = e.relatedTarget;
        if (t) { isi(t.dataset.isi ? JSON.parse(t.dataset.isi) : null, t.dataset.aksi); }
    });
    @if ($lama)
        isi(@json($lama), @json($aksiLama));
        bootstrap.Modal.getOrCreateInstance(modal).show();
    @endif
})();
</script>
@endpush
@endif
@endsection
