@extends('tim.layout.app')
@section('title', 'Langganan')

@section('content')
<div class="jarak jarak--2">
    <div class="jarak align-content-start">
        <div class="paket-kini">
            <div class="paket-kini__label">Paket saat ini</div>
            <div class="paket-kini__nama">{{ $tim->plan?->nama ?? '-' }}</div>
            <div class="text-gold fw-semibold">{{ $tim->lifetime ? 'Berlaku selamanya' : 'Berlaku sampai '.$tim->masaBerlakuLabel() }}</div>
            <div class="paket-kini__kaki">
                @if (! $tim->lifetime && $tim->sisaHari() !== null)<span>Sisa <b>{{ $tim->sisaHari() }} hari</b></span>@endif
                <span>Kode tim <b>{{ $tim->slug }}</b></span>
                <span>Maksimal <b>{{ $tim->max_users }} akun</b></span>
            </div>
        </div>

        @if ($boleh)
        <div class="card"><div class="card-body">
            <div class="bagian__kepala"><h2 class="bagian__judul">{{ $tim->lifetime ? 'Ganti paket' : 'Perpanjang atau ganti paket' }}</h2></div>
            <form method="POST" action="{{ route('tim.langganan.store', $tim->slug) }}" data-loader="Membuat tagihan…">
                @csrf
                @foreach ($plans as $p)
                    <label class="pilih">
                        <input class="form-check-input" type="radio" name="plan_id" value="{{ $p->id }}" @checked($loop->first) required>
                        <span class="flex-grow-1"><span class="fw-bold d-block">{{ $p->nama }}</span><span class="text-muted fs-7">{{ $p->periodeLabel() }}</span></span>
                        <span class="fw-bold {{ $p->is_harga_tampil ? 'angka' : 'text-muted fs-7' }}">{{ $p->hargaPublik() }}</span>
                    </label>
                @endforeach
                @if ($rekening->isNotEmpty())
                    <h3 class="fs-6 fw-bold mt-6 mb-3">Transfer ke</h3>
                    @include('publik._rekening')
                @endif
                <button class="btn btn-success w-100 mt-4"><i class="ki-outline ki-whatsapp" aria-hidden="true"></i>Buat tagihan dan konfirmasi via WhatsApp</button>
            </form>
        </div></div>
        @else
            <div class="alert alert-info mb-0">Hanya owner atau kontraktor yang dapat memperpanjang langganan.</div>
        @endif
    </div>
    <div class="card align-self-start"><div class="card-header align-items-center"><h2 class="card-title">Riwayat pembayaran</h2></div>
        <div class="card-body">
            @if ($riwayat->isEmpty())
                <x-kosong ikon="ki-wallet" judul="Belum ada pembayaran" teks="Tagihan yang Anda buat beserta statusnya tampil di sini." />
            @else
            <table class="table table-row-dashed tabel-kartu">
                <thead><tr><th>Tagihan</th><th class="text-end">Nominal</th><th>Status</th><th>Periode</th></tr></thead>
                <tbody>
                @foreach ($riwayat as $b)
                    <tr><td class="utama"><div class="fw-semibold">{{ $b->plan?->nama }} · {{ $b->jenisLabel() }}</div><div class="text-muted fs-7">{{ $b->kode }}</div></td>
                        <td data-label="Nominal" class="text-end text-nowrap">{{ $b->nominalPublik() }}</td>
                        <td data-label="Status"><span class="badge badge-light-{{ $b->status->warna() }}">{{ $b->status->label() }}</span></td>
                        <td data-label="Periode" class="text-muted">{{ $b->periode_mulai ? $b->periode_mulai->translatedFormat('j M Y').' – '.($b->periode_selesai?->translatedFormat('j M Y') ?? 'selamanya') : '-' }}</td></tr>
                @endforeach
                </tbody>
            </table>
            @endif
        </div></div>
</div>
@endsection
