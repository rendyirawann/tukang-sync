@extends('tim.layout.app')
@section('title', $log->exists ? 'Ubah Laporan Harian' : 'Isi Laporan Harian')

@php
    use App\Http\Requests\Tim\LogHarianRequest;
    use App\Models\LogHarian;

    $v = fn (string $k) => old($k, $log->{$k});
    // Laporan dari aplikasi Android hanya menyimpan jumlah; jadikan satu baris agar tidak hilang saat disimpan ulang.
    $tenagaAwal = $log->tenaga_kerja ?: ($log->jumlah_pekerja
        ? [['jabatan' => 'Pekerja', 'jumlah' => $log->jumlah_pekerja]]
        : ($log->exists ? [] : [['jabatan' => 'Mandor'], ['jabatan' => 'Tukang batu'], ['jabatan' => 'Pekerja / kenek']]));
    $baris = [
        'tenaga' => old('tenaga_kerja', $tenagaAwal),
        'rincian' => old('rincian_pekerjaan', $log->rincian_pekerjaan ?? ($log->exists || $pekerjaan->isEmpty() ? [] : [[]])),
        'material' => old('material', $log->material ?? []),
        'alat' => old('alat', $log->alat ?? []),
    ];
    $cuacaSatu = $log->cuaca;
    $sisaFoto = LogHarianRequest::MAKS_FOTO - ($log->exists ? $log->foto->count() : 0);
    $kembali = $log->exists ? route('tim.proyek.log.show', [$tim->slug, $proyek, $log]) : route('tim.proyek.show', [$tim->slug, $proyek, 'tab' => 'log']);
@endphp

@section('content')
<a href="{{ $kembali }}" class="kepala__kembali mb-5"><i class="ki-outline ki-arrow-left" aria-hidden="true"></i>{{ $proyek->nama }}</a>

<form method="POST" enctype="multipart/form-data" data-loader="Menyimpan laporan dan foto…" style="max-width:1080px"
    action="{{ $log->exists ? route('tim.proyek.log.update', [$tim->slug, $proyek, $log]) : route('tim.proyek.log.store', [$tim->slug, $proyek]) }}">
    @csrf @if ($log->exists) @method('PUT') @endif

    <section class="card bagian"><div class="card-body">
        <div class="bagian__kepala"><div><h2 class="bagian__judul">Waktu &amp; cuaca</h2><p class="bagian__ket">Progres fisik proyek saat ini {{ \App\Support\Rupiah::persen($progres, 1) }}, ikut tercatat untuk laporan hari ini.</p></div></div>
        <div class="row g-5">
            <div class="col-12 col-md-4"><label class="form-label required" for="tanggal">Tanggal</label><input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', $log->tanggal?->toDateString()) }}" max="{{ now()->toDateString() }}" class="form-control" required></div>
            <div class="col-6 col-md-4"><label class="form-label" for="jamMulai">Jam mulai</label><input type="time" id="jamMulai" name="jam_mulai" value="{{ $v('jam_mulai') }}" class="form-control"></div>
            <div class="col-6 col-md-4"><label class="form-label" for="jamSelesai">Jam selesai</label><input type="time" id="jamSelesai" name="jam_selesai" value="{{ $v('jam_selesai') }}" class="form-control"></div>
            @foreach (LogHarian::WAKTU_CUACA as $waktu => $label)
                <div class="col-12 col-md-4"><label class="form-label" for="cuaca{{ $waktu }}">Cuaca {{ mb_strtolower($label) }}</label>
                    <select id="cuaca{{ $waktu }}" name="cuaca_rinci[{{ $waktu }}]" class="form-select"><option value="">Belum dicatat</option>
                        @foreach (LogHarian::CUACA as $k => $c)<option value="{{ $k }}" @selected(old("cuaca_rinci.$waktu", $log->cuaca_rinci[$waktu] ?? ($waktu === 'siang' && ! $log->cuaca_rinci ? $cuacaSatu : null)) === $k)>{{ $c }}</option>@endforeach
                    </select></div>
            @endforeach
        </div>
    </div></section>

    <section class="card bagian"><div class="card-body">
        <div class="bagian__kepala"><div><h2 class="bagian__judul">Pekerjaan hari ini</h2></div></div>
        <label class="form-label required" for="uraian">Uraian pekerjaan</label>
        <textarea id="uraian" name="uraian" rows="4" class="form-control mb-6" required maxlength="5000" placeholder="Mis. Pemasangan bata dinding kamar 1 dan 2, pengecoran kolom praktis lantai 1">{{ $v('uraian') }}</textarea>
        <div class="form-label">Volume yang diselesaikan <span class="text-muted fw-normal">(boleh dikosongkan)</span></div>
        <div data-ulang="rincian">
            <div class="baris-ulang" data-ulang-isi>@foreach ($baris['rincian'] as $i => $b)@include('tim.laporan._baris', ['jenis' => 'rincian', 'i' => $i, 'b' => $b])@endforeach</div>
            <template>@include('tim.laporan._baris', ['jenis' => 'rincian', 'i' => '__i__', 'b' => []])</template>
        </div>
        <x-tombol jenis="tambah" teks="Tambah pekerjaan" data-tambah-baris="rincian" class="mt-4" />
    </div></section>

    <section class="card bagian"><div class="card-body">
        <div class="bagian__kepala"><div><h2 class="bagian__judul">Tenaga kerja</h2></div><span class="fw-bold angka">Total <span id="totalTenaga">0</span> orang</span></div>
        <datalist id="daftarJabatan">@foreach (LogHarian::JABATAN as $j)<option value="{{ $j }}"></option>@endforeach</datalist>
        <div data-ulang="tenaga" id="wadahTenaga">
            <div class="baris-ulang" data-ulang-isi>@foreach ($baris['tenaga'] as $i => $b)@include('tim.laporan._baris', ['jenis' => 'tenaga', 'i' => $i, 'b' => $b])@endforeach</div>
            <template>@include('tim.laporan._baris', ['jenis' => 'tenaga', 'i' => '__i__', 'b' => []])</template>
        </div>
        <x-tombol jenis="tambah" teks="Tambah jabatan" data-tambah-baris="tenaga" class="mt-4" />
    </div></section>

    <section class="card bagian"><div class="card-body">
        <div class="bagian__kepala"><div><h2 class="bagian__judul">Material masuk</h2><p class="bagian__ket">Belanja bertanggal sama sudah otomatis masuk ke PDF. Isi di sini untuk material kiriman atau titipan pemilik.</p></div></div>
        <div data-ulang="material">
            <div class="baris-ulang" data-ulang-isi>@foreach ($baris['material'] as $i => $b)@include('tim.laporan._baris', ['jenis' => 'material', 'i' => $i, 'b' => $b])@endforeach</div>
            <template>@include('tim.laporan._baris', ['jenis' => 'material', 'i' => '__i__', 'b' => []])</template>
        </div>
        <x-tombol jenis="tambah" teks="Tambah material" data-tambah-baris="material" class="mt-4" />

        <div class="bagian__kepala mt-10"><h2 class="bagian__judul">Peralatan</h2></div>
        <div data-ulang="alat">
            <div class="baris-ulang" data-ulang-isi>@foreach ($baris['alat'] as $i => $b)@include('tim.laporan._baris', ['jenis' => 'alat', 'i' => $i, 'b' => $b])@endforeach</div>
            <template>@include('tim.laporan._baris', ['jenis' => 'alat', 'i' => '__i__', 'b' => []])</template>
        </div>
        <x-tombol jenis="tambah" teks="Tambah alat" data-tambah-baris="alat" class="mt-4" />
    </div></section>

    <section class="card bagian"><div class="card-body">
        <div class="bagian__kepala"><h2 class="bagian__judul">Kendala, K3 &amp; rencana</h2></div>
        <div class="row g-5">
            <div class="col-md-6"><label class="form-label" for="kendala">Kendala</label><textarea id="kendala" name="kendala" rows="3" class="form-control" maxlength="5000">{{ $v('kendala') }}</textarea></div>
            <div class="col-md-6"><label class="form-label" for="tindakLanjut">Tindak lanjut</label><textarea id="tindakLanjut" name="tindak_lanjut" rows="3" class="form-control" maxlength="5000">{{ $v('tindak_lanjut') }}</textarea></div>
            <div class="col-md-4"><label class="form-label" for="insiden">Kecelakaan kerja</label><div class="input-group"><input type="number" id="insiden" min="0" max="1000" inputmode="numeric" name="insiden_k3" value="{{ $v('insiden_k3') ?? 0 }}" class="form-control"><span class="input-group-text">kejadian</span></div></div>
            <div class="col-md-8"><label class="form-label" for="k3">Catatan K3</label><input id="k3" name="catatan_k3" value="{{ $v('catatan_k3') }}" class="form-control" maxlength="2000" placeholder="Mis. semua pekerja memakai helm dan sepatu"></div>
            <div class="col-12"><label class="form-label" for="rencana">Rencana besok</label><textarea id="rencana" name="rencana_besok" rows="3" class="form-control" maxlength="5000">{{ $v('rencana_besok') }}</textarea></div>
        </div>
    </div></section>

    <section class="card bagian"><div class="card-body">
        <div class="bagian__kepala"><div><h2 class="bagian__judul">Foto lapangan</h2><p class="bagian__ket">Paling banyak {{ LogHarianRequest::MAKS_FOTO }} foto. Ukurannya diperkecil otomatis di perangkat Anda sebelum dikirim.</p></div></div>
        @if ($log->exists && $log->foto->isNotEmpty())
            <div class="foto-jejer mb-5">
                @foreach ($log->foto as $f)
                    <div class="foto-jejer__satu"><img src="{{ route('tim.proyek.log.foto', [$tim->slug, $proyek, $f]) }}" alt="Foto lapangan {{ $loop->iteration }}" loading="lazy"><button type="submit" form="hapusFoto{{ $f->id }}" aria-label="Hapus foto {{ $loop->iteration }}">×</button></div>
                @endforeach
            </div>
        @endif
        @if ($sisaFoto > 0)
            <div data-foto="{{ $sisaFoto }}">
                <label class="unggah position-relative"><input type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple><i class="ki-outline ki-picture" aria-hidden="true"></i><span class="fw-semibold">Ambil atau pilih foto</span><span class="fs-7 text-muted">JPG, PNG, atau WEBP</span></label>
                <div class="foto-jejer mt-4" data-foto-jejer></div>
            </div>
        @endif
    </div></section>

    <div class="kaki-form">
        <button class="btn btn-primary flex-grow-1 flex-md-grow-0">Simpan laporan</button>
        <a href="{{ $kembali }}" class="btn btn-garis">Batal</a>
    </div>
</form>

@if ($log->exists)
    @foreach ($log->foto as $f)
        <form id="hapusFoto{{ $f->id }}" method="POST" action="{{ route('tim.proyek.log.foto.destroy', [$tim->slug, $proyek, $f]) }}" data-confirm="Hapus foto ini? Isian lain yang belum disimpan ikut hilang.">@csrf @method('DELETE')</form>
    @endforeach
@endif
@endsection

@push('scripts')
<script>
(function () {
    var wadah = document.getElementById('wadahTenaga'), total = document.getElementById('totalTenaga');
    function hitung() {
        var n = 0;
        wadah.querySelectorAll('[data-ulang-isi] [data-jumlah]').forEach(function (x) { n += parseInt(x.value, 10) || 0; });
        total.textContent = n.toLocaleString('id-ID');
    }
    wadah.addEventListener('input', hitung);
    hitung();

    // Item RAB terpilih mengisi satuannya sendiri.
    document.addEventListener('change', function (e) {
        if (!e.target.matches('[data-item-rab]')) { return; }
        var o = e.target.selectedOptions[0], satuan = e.target.closest('.baris-ulang__satu').querySelector('[data-satuan-baris]');
        if (o && o.dataset.satuan) { satuan.value = o.dataset.satuan; }
    });
})();
</script>
@endpush
