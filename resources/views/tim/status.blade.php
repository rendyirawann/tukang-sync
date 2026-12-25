@extends('tim.layout.polos')
@section('title', 'Status Tim '.$tim->slug)

@section('content')
<div class="pub__sempit jarak">
    <div class="card"><div class="card-body text-center py-10">
        <div class="text-muted">Kode tim Anda</div>
        <div class="kode-besar">{{ $tim->slug }}</div>
        <div class="fw-semibold fs-4 mb-3">{{ $tim->nama }}</div>
        <span class="badge badge-light-{{ $tim->status->warna() }} fs-7">{{ $tim->status->label() }}</span>
        <p class="text-muted mt-6 mb-3">Simpan kode ini. Halaman login tim Anda:</p>
        <div class="d-flex flex-wrap justify-content-center align-items-center gap-3">
            <a href="{{ route('tim.login', $tim->slug) }}" class="fw-semibold text-break">{{ route('tim.login', $tim->slug) }}</a>
            <button type="button" class="btn btn-sm btn-garis" data-copy="{{ route('tim.login', $tim->slug) }}">Salin</button>
        </div>
    </div></div>

    @if ($tim->isAktif() && ! $bayar)
        <div class="card"><div class="card-body text-center py-10">
            <h2 class="fw-bold fs-3">Tim sudah aktif</h2>
            <p class="text-muted mb-6">Masa berlaku: {{ $tim->masaBerlakuLabel() }}</p>
            <a href="{{ route('tim.login', $tim->slug) }}" class="btn btn-primary btn-lg">Masuk ke panel tim</a>
        </div></div>
    @elseif ($tim->status->value === 'ditangguhkan')
        <div class="alert alert-danger mb-0">Akses tim ini sedang ditangguhkan. Silakan hubungi admin.</div>
    @endif

    @if ($bayar)
        <div class="card"><div class="card-body">
            <h2 class="bagian__judul mb-5">Tagihan {{ mb_strtolower($bayar->jenisLabel()) }}</h2>
            <dl class="data-jejer">
                <div><dt>Paket</dt><dd>{{ $bayar->plan?->nama }}</dd></div>
                <div><dt>Nominal</dt><dd class="fs-4 fw-bold angka">{{ $bayar->nominalPublik() }}</dd></div>
                <div><dt>Nomor tagihan</dt><dd>{{ $bayar->kode }}</dd></div>
            </dl>
        </div></div>

        <div class="card"><div class="card-body">
            <h2 class="bagian__judul mb-5">Transfer ke salah satu rekening</h2>
            @if ($rekening->isEmpty())<p class="text-muted mb-0">Nomor rekening akan diberikan admin lewat WhatsApp.</p>@else @include('publik._rekening') @endif
        </div></div>

        @if ($linkWa)
            <div class="card"><div class="card-body text-center py-10">
                <p class="mb-6">Setelah transfer, kirim bukti ke WhatsApp admin{{ $kontak ? ' ('.$kontak->nama.')' : '' }}. Akun aktif setelah admin mengonfirmasi.</p>
                <a href="{{ $linkWa }}" id="tombolWa" target="_blank" rel="noopener" class="btn btn-lg btn-success"><i class="ki-outline ki-whatsapp" aria-hidden="true"></i>Konfirmasi via WhatsApp</a>
                @if ($baru)<div class="text-muted fs-7 mt-3" id="infoWa">Membuka WhatsApp otomatis…</div>@endif
            </div></div>
        @endif
    @endif
</div>
@endsection

@if ($baru && $linkWa)
@push('scripts')
<script>
    setTimeout(function () { window.location.href = @json($linkWa); }, 1500);
</script>
@endpush
@endif
