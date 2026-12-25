@php
    $bolehBelanja = \App\Support\Izin::kelolaBahanBaku($user) && ! $tim->hanyaBaca();
    $angka = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
@endphp
@if ($bolehBelanja)
<div class="card mb-6">
    <div class="card-header align-items-center"><h2 class="card-title">Catat belanja</h2></div>
    <div class="card-body">
    <form method="POST" action="{{ route('tim.proyek.belanja.store', [$tim->slug, $proyek]) }}" class="row g-5 align-items-end">
        @csrf
        <div class="col-md-6"><label class="form-label" for="pilihMaterial">Material dari katalog</label>
            <select name="material_id" id="pilihMaterial" class="form-select"><option value="">Tidak ada di katalog, ketik sendiri</option>
                @foreach ($materials as $m)<option value="{{ $m->id }}" data-nama="{{ $m->nama }}" data-satuan="{{ $m->satuan }}" data-harga="{{ (int) $m->harga }}" @selected((int) old('material_id') === $m->id)>{{ $m->nama }}</option>@endforeach
            </select></div>
        <div class="col-md-6"><label class="form-label" for="belanjaNama">Nama barang</label><input name="nama" id="belanjaNama" value="{{ old('nama') }}" class="form-control" maxlength="150"></div>
        <div class="col-6 col-md-3"><label class="form-label required" for="bQty">Jumlah</label><input type="number" step="0.001" min="0" inputmode="decimal" name="qty" id="bQty" value="{{ old('qty') }}" class="form-control" required></div>
        <div class="col-6 col-md-3"><label class="form-label" for="belanjaSatuan">Satuan</label><input name="satuan" id="belanjaSatuan" value="{{ old('satuan') }}" class="form-control" maxlength="30"></div>
        <div class="col-6 col-md-3"><label class="form-label required" for="belanjaHarga">Harga satuan (Rp)</label><input name="harga_satuan" id="belanjaHarga" value="{{ old('harga_satuan') }}" class="form-control" data-rupiah required></div>
        <div class="col-6 col-md-3"><label class="form-label" for="bTanggal">Tanggal</label><input type="date" name="tanggal_beli" id="bTanggal" value="{{ old('tanggal_beli', now()->toDateString()) }}" class="form-control"></div>
        <div class="col-md-6"><label class="form-label" for="bItem">Untuk item RAB</label>
            <select name="pekerjaan_id" id="bItem" class="form-select"><option value="">Tidak ditautkan</option>@foreach ($pekerjaan as $p)<option value="{{ $p->id }}" @selected((int) old('pekerjaan_id') === $p->id)>{{ $p->nama }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label" for="bToko">Toko</label><input name="toko" id="bToko" value="{{ old('toko') }}" class="form-control" maxlength="120"></div>
        <div class="col-md-9"><label class="form-label" for="bKet">Keterangan</label><input name="keterangan" id="bKet" value="{{ old('keterangan') }}" class="form-control"></div>
        <div class="col-md-3"><button class="btn btn-primary w-100">Catat belanja</button></div>
    </form>
</div></div>
@endif

<div class="card">
    <div class="card-header align-items-center"><h2 class="card-title">Riwayat belanja</h2></div>
    <div class="card-body">
    @if (! $belanja || $belanja->isEmpty())
        <x-kosong ikon="ki-shop" judul="Belum ada belanja tercatat" teks="Belanja yang ditautkan ke material katalog langsung dibandingkan dengan kebutuhan di RAB." />
    @else
    <table class="table table-row-dashed tabel-kartu">
        <thead><tr><th>Barang</th><th>Tanggal</th><th class="text-end">Jumlah</th><th class="text-end">Harga satuan</th><th class="text-end">Subtotal</th><th></th></tr></thead>
        <tbody>
        @foreach ($belanja as $b)
            <tr>
                <td class="utama"><div class="fw-semibold">{{ $b->nama }}</div>@if ($b->toko)<div class="text-muted fs-7">{{ $b->toko }}</div>@endif</td>
                <td data-label="Tanggal" class="text-nowrap">{{ $b->tanggal_beli?->translatedFormat('j M Y') ?? '-' }}</td>
                <td data-label="Jumlah" class="text-end text-nowrap">{{ $angka($b->qty) }} {{ $b->satuan }}</td>
                <td data-label="Harga satuan" class="text-end text-nowrap">{{ $rp($b->harga_satuan) }}</td>
                <td data-label="Subtotal" class="text-end fw-bold text-nowrap">{{ $rp($b->subtotal) }}</td>
                <td class="aksi">@if ($bolehBelanja)<div class="aksi-jejer"><x-hapus :aksi="route('tim.proyek.belanja.destroy', [$tim->slug, $proyek, $b])" tanya="Hapus belanja {{ $b->nama }}?" /></div>@endif</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    {{ $belanja->links() }}
    @endif
</div></div>

@if ($bolehBelanja)
@push('scripts')
<script>
(function () {
    var s = document.getElementById('pilihMaterial');
    s.addEventListener('change', function () {
        var o = s.selectedOptions[0];
        if (!o || !o.value) { return; }
        document.getElementById('belanjaNama').value = o.dataset.nama;
        document.getElementById('belanjaSatuan').value = o.dataset.satuan;
        Tim.isiRupiah(document.getElementById('belanjaHarga'), o.dataset.harga);
    });
})();
</script>
@endpush
@endif
