@extends('tim.layout.app')
@section('title', $p->exists ? 'Ubah Item RAB' : 'Item RAB Baru')

@php
    $v = fn ($f) => old($f, $p->{$f} instanceof \BackedEnum ? $p->{$f}->value : $p->{$f});
    $struktur = $proyek->bangunan->map(fn ($b) => [
        'id' => $b->id, 'nama' => $b->nama,
        'lantai' => $b->lantai->map(fn ($l) => ['id' => $l->id, 'nama' => $l->nama,
            'ruangan' => $l->ruangan->map(fn ($r) => ['id' => $r->id, 'nama' => $r->nama])->values()])->values(),
    ])->values();
    $kembali = route('tim.proyek.show', [$tim->slug, $proyek, 'tab' => 'rab']);
@endphp

@section('content')
<a href="{{ $kembali }}" class="kepala__kembali mb-5"><i class="ki-outline ki-arrow-left" aria-hidden="true"></i>{{ $proyek->nama }}</a>
<form method="POST" action="{{ $p->exists ? route('tim.proyek.pekerjaan.update', [$tim->slug, $proyek, $p]) : route('tim.proyek.pekerjaan.store', [$tim->slug, $proyek]) }}">
    @csrf @if ($p->exists) @method('PUT') @endif
    <div class="jarak jarak--21">
        <div class="jarak align-content-start">
            <section class="card"><div class="card-body">
                <div class="bagian__kepala"><h2 class="bagian__judul">Pekerjaan</h2></div>
                <div class="row g-5">
                    <div class="col-md-4"><label class="form-label" for="fB">Bangunan</label><select name="bangunan_id" id="fB" class="form-select"></select></div>
                    <div class="col-md-4"><label class="form-label" for="fL">Lantai</label><select name="lantai_id" id="fL" class="form-select"></select></div>
                    <div class="col-md-4"><label class="form-label" for="fR">Ruangan</label><select name="ruangan_id" id="fR" class="form-select"></select></div>
                    <div class="col-md-6"><label class="form-label required" for="fKomponen">Komponen</label>
                        <select name="komponen" id="fKomponen" class="form-select">
                            @foreach ($komponen as $k => $o)<option value="{{ $k }}" @selected($v('komponen') === $k)>{{ $o['label'] }}</option>@endforeach
                        </select></div>
                    <div class="col-md-6"><label class="form-label required" for="fKategori">Kategori</label>
                        <select name="kategori" id="fKategori" class="form-select">
                            @foreach ($kategori as $k => $l)<option value="{{ $k }}" @selected($v('kategori') === $k)>{{ $l }}</option>@endforeach
                        </select></div>
                    <div class="col-12"><label class="form-label required" for="fNama">Nama pekerjaan</label><input id="fNama" name="nama" value="{{ $v('nama') }}" class="form-control" required maxlength="200" placeholder="Mis. Pintu kamar panel kayu 0,9 × 2,1 m"></div>
                </div>
            </div></section>

            <section class="card"><div class="card-body">
                <div class="bagian__kepala"><div><h2 class="bagian__judul">Volume</h2><p class="bagian__ket" id="rumus"></p></div></div>
                <div class="row g-5">
                    <div class="col-6 col-md-4"><label class="form-label required" for="fSatuan">Satuan</label>
                        <select name="satuan" id="fSatuan" class="form-select">
                            @foreach ($satuan as $k => $o)<option value="{{ $k }}" @selected($v('satuan') === $k)>{{ $o['label'] }}</option>@endforeach
                        </select></div>
                    <div class="col-6 col-md-4"><label class="form-label required" for="fJumlah">Jumlah (buah)</label><input type="number" step="0.01" min="0" inputmode="decimal" id="fJumlah" name="jumlah" value="{{ $v('jumlah') ?? 1 }}" class="form-control" required></div>
                    <div class="w-100 d-none d-md-block"></div>
                    @foreach (['panjang' => 'Panjang (m)', 'lebar' => 'Lebar (m)', 'tinggi' => 'Tinggi (m)'] as $k => $label)
                        <div class="col-4 dim" data-dim="{{ $k }}"><label class="form-label text-nowrap" for="f{{ $k }}">{{ $label }}</label><input type="number" step="0.001" min="0" inputmode="decimal" id="f{{ $k }}" name="{{ $k }}" value="{{ $v($k) }}" class="form-control"></div>
                    @endforeach
                    <div class="col-md-4 align-self-center">
                        <label class="form-check form-switch"><input type="hidden" name="volume_manual" value="0">
                            <input class="form-check-input" type="checkbox" name="volume_manual" value="1" id="fManual" @checked(old('volume_manual', $p->volume_manual))>
                            <span class="form-check-label">Isi volume manual</span></label></div>
                    <div class="col-md-4" id="boxVolume"><label class="form-label" for="fVolume">Volume</label><input type="number" step="0.0001" min="0" inputmode="decimal" id="fVolume" name="volume" value="{{ $v('volume') }}" class="form-control"></div>
                </div>
            </div></section>
        </div>

        <div class="jarak align-content-start">
            <section class="card"><div class="card-body">
                <div class="bagian__kepala"><div><h2 class="bagian__judul">Harga</h2><p class="bagian__ket">Dengan analisa, kebutuhan material dan upah dihitung otomatis.</p></div></div>
                <label class="form-label" for="fAnalisa">Analisa harga satuan</label>
                <select name="analisa_id" id="fAnalisa" class="form-select">
                    <option value="">Tanpa analisa (borongan)</option>
                    @foreach ($analisa as $a)<option value="{{ $a->id }}" data-satuan="{{ $a->satuan }}" @selected((int) old('analisa_id', $p->analisa_id) === $a->id)>{{ $a->nama }} (/{{ $a->satuan }})</option>@endforeach
                </select>
                <div id="boxHarga" class="mt-5"><label class="form-label" for="fHarga">Harga satuan borongan (Rp)</label><input id="fHarga" name="harga_satuan" value="{{ (int) $v('harga_satuan') }}" class="form-control" data-rupiah></div>
            </div></section>
            <section class="card"><div class="card-body">
                <div class="bagian__kepala"><h2 class="bagian__judul">Jadwal dan progres</h2></div>
                <div class="row g-5">
                    <div class="col-6"><label class="form-label" for="fMulai">Rencana mulai</label><input type="date" id="fMulai" name="rencana_mulai" value="{{ old('rencana_mulai', $p->rencana_mulai?->format('Y-m-d')) }}" class="form-control"></div>
                    <div class="col-6"><label class="form-label" for="fSelesai">Rencana selesai</label><input type="date" id="fSelesai" name="rencana_selesai" value="{{ old('rencana_selesai', $p->rencana_selesai?->format('Y-m-d')) }}" class="form-control"></div>
                    <div class="col-12"><label class="form-label" for="fProgres">Progres (%)</label><input type="number" min="0" max="100" inputmode="numeric" id="fProgres" name="progres" value="{{ $v('progres') ?? 0 }}" class="form-control"></div>
                    <div class="col-12"><label class="form-label" for="fKet">Keterangan</label><input id="fKet" name="keterangan" value="{{ $v('keterangan') }}" class="form-control" maxlength="255"></div>
                </div>
            </div></section>
        </div>
    </div>
    <div class="kaki-form">
        <button class="btn btn-primary flex-grow-1 flex-md-grow-0">Simpan item RAB</button>
        <a href="{{ $kembali }}" class="btn btn-garis">Batal</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var struktur = @json($struktur), komponen = @json($komponen), satuan = @json($satuan);
    var awal = { b: @json((string) old('bangunan_id', $p->bangunan_id)), l: @json((string) old('lantai_id', $p->lantai_id)), r: @json((string) old('ruangan_id', $p->ruangan_id)) };
    var fB = document.getElementById('fB'), fL = document.getElementById('fL'), fR = document.getElementById('fR');
    function isi(sel, daftar, kosong, pilih) {
        sel.innerHTML = '';
        sel.add(new Option(kosong, ''));
        (daftar || []).forEach(function (x) { var o = new Option(x.nama, x.id); if (String(x.id) === String(pilih)) { o.selected = true; } sel.add(o); });
        PilihanCari.segarkan(sel);
    }
    function cari(d, id) { return (d || []).find(function (x) { return String(x.id) === String(id); }); }
    function ubahB() { var b = cari(struktur, fB.value); isi(fL, b && b.lantai, 'Seluruh bangunan', awal.l); awal.l = ''; ubahL(); }
    function ubahL() { var b = cari(struktur, fB.value), l = b && cari(b.lantai, fL.value); isi(fR, l && l.ruangan, 'Seluruh lantai', awal.r); awal.r = ''; }
    isi(fB, struktur, 'Umum (tanpa lokasi)', awal.b); ubahB();
    fB.addEventListener('change', ubahB); fL.addEventListener('change', ubahL);

    var fS = document.getElementById('fSatuan'), fK = document.getElementById('fKomponen'), fKat = document.getElementById('fKategori');
    var fM = document.getElementById('fManual'), fA = document.getElementById('fAnalisa');
    function ubahSatuan() {
        var s = satuan[fS.value] || { dimensi: [] };
        document.querySelectorAll('.dim').forEach(function (el) { el.style.display = s.dimensi.indexOf(el.dataset.dim) >= 0 ? '' : 'none'; });
        if (fS.value === 'm2') { document.querySelector('[data-dim="tinggi"]').style.display = ''; }
        var r = { unit: 'Volume = jumlah', titik: 'Volume = jumlah', ls: 'Volume = jumlah', m1: "Volume (m') = jumlah × panjang", m2: 'Volume (m²) = jumlah × panjang × lebar. Untuk dinding, kosongkan lebar dan isi tinggi.', m3: 'Volume (m³) = jumlah × panjang × lebar × tinggi', kg: 'Isi volume manual (kg)' };
        document.getElementById('rumus').textContent = r[fS.value] || '';
        if (s.otomatis === false) { fM.checked = true; }
        ubahManual(); saringAnalisa();
    }
    function ubahManual() { document.getElementById('boxVolume').style.display = fM.checked ? '' : 'none'; }
    function saringAnalisa() {
        Array.from(fA.options).forEach(function (o) { if (o.value) { o.hidden = o.dataset.satuan !== fS.value; } });
        if (fA.selectedOptions[0] && fA.selectedOptions[0].hidden) { fA.value = ''; PilihanCari.segarkan(fA); }
        document.getElementById('boxHarga').style.display = fA.value ? 'none' : '';
    }
    fK.addEventListener('change', function () {
        var k = komponen[fK.value];
        if (!k) { return; }
        fS.value = k.satuan; fKat.value = k.kategori;
        PilihanCari.segarkan(fS); PilihanCari.segarkan(fKat);
        ubahSatuan();
    });
    fS.addEventListener('change', ubahSatuan); fM.addEventListener('change', ubahManual); fA.addEventListener('change', saringAnalisa);
    ubahSatuan();
})();
</script>
@endpush
