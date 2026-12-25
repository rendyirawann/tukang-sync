@extends('tim.layout.app')
@section('title', $g->nomor)

@php
    use App\Enums\StatusShopDrawing;
    use App\Support\Izin;

    $tulis = ! $tim->hanyaBaca();
    $bolehTinjau = $tulis && Izin::tinjauShopDrawing($user);
    $bolehUnggah = $tulis && Izin::unggahShopDrawing($user);
    $bolehUbah = $bolehTinjau || ($bolehUnggah && $g->created_by === $user->id);
    // Revisi lama tetap bisa dibuka lewat ?revisi=
    $tampil = $g->revisi->firstWhere('nomor', (int) request('revisi', -1)) ?? $g->revisi->first();
    $terakhir = $g->revisi->first();
    $url = fn ($r, array $q = []) => route('tim.proyek.gambar.berkas', [$tim->slug, $proyek, $g, $r] + $q);
@endphp

@section('content')
<div class="kepala">
    <div class="min-w-0">
        <a href="{{ route('tim.proyek.show', [$tim->slug, $proyek, 'tab' => 'gambar']) }}" class="kepala__kembali"><i class="ki-outline ki-arrow-left" aria-hidden="true"></i>{{ $proyek->nama }}</a>
        <h1 class="kepala__judul">{{ $g->judul }}</h1>
        <div class="kepala__sub">{{ $g->nomor }} · <span class="badge badge-light-{{ $g->status->warna() }}">{{ $g->status->label() }}</span></div>
    </div>
    <div class="kepala__aksi">
        @if ($bolehUbah)<x-tombol jenis="ubah" teks="Ubah data" :href="route('tim.proyek.gambar.edit', [$tim->slug, $proyek, $g])" />@endif
        @if ($bolehTinjau)<x-hapus :aksi="route('tim.proyek.gambar.destroy', [$tim->slug, $proyek, $g])" tanya="Hapus {{ $g->nomor }} beserta semua revisinya?" />@endif
    </div>
</div>

<div class="jarak jarak--21">
    <div class="card">
        <div class="card-header align-items-center">
            <h2 class="card-title">{{ $tampil?->label() ?? 'Berkas' }}@if ($tampil && $terakhir && $tampil->id !== $terakhir->id)<span class="badge badge-light-danger ms-3">Bukan revisi terbaru</span>@endif</h2>
            @if ($tampil)
                <div class="aksi-jejer">
                    @if ($tampil->bisaDilihat())<a href="{{ $url($tampil) }}" target="_blank" rel="noopener" class="tombol-aksi tombol-aksi--detail"><i class="ki-outline ki-eye" aria-hidden="true"></i>Buka penuh</a>@endif
                    <x-tombol jenis="pdf" teks="Unduh" :href="$url($tampil, ['unduh' => 1])" data-unduh />
                </div>
            @endif
        </div>
        <div class="card-body">
            @if (! $tampil || ! $tampil->adaBerkasnya())
                <x-kosong ikon="ki-design-frame" judul="Berkas tidak ditemukan" teks="Unggah ulang gambar ini sebagai revisi baru." />
            @elseif ($tampil->isPdf())
                <div class="gambar-lihat"><iframe src="{{ $url($tampil) }}#view=FitH" title="{{ $g->nomor }} {{ $tampil->label() }}"></iframe></div>
            @elseif ($tampil->isGambar())
                <div class="gambar-lihat"><img src="{{ $url($tampil) }}" alt="{{ $g->judul }} {{ $tampil->label() }}"></div>
            @else
                <x-kosong ikon="ki-design-frame" judul="Berkas DWG" teks="Browser tidak bisa menampilkan DWG. Unduh lalu buka dengan AutoCAD atau DWG viewer." />
            @endif
            @if ($g->skala || $g->pekerjaan || $g->keterangan)
                <dl class="data-jejer mt-6">
                    <div><dt>Disiplin</dt><dd>{{ $g->disiplin->label() }}</dd></div>
                    @if ($g->skala)<div><dt>Skala</dt><dd>{{ $g->skala }}</dd></div>@endif
                    @if ($g->pekerjaan)<div><dt>Item RAB</dt><dd>{{ $g->pekerjaan->nama }}</dd></div>@endif
                    @if ($g->keterangan)<div><dt>Keterangan</dt><dd>{{ $g->keterangan }}</dd></div>@endif
                </dl>
            @endif
        </div>
    </div>

    <div class="jarak align-content-start">
        @if ($bolehTinjau && $terakhir && $g->status === StatusShopDrawing::Diajukan)
            <div class="card"><div class="card-header align-items-center"><h2 class="card-title">Tinjau {{ $terakhir->label() }}</h2></div><div class="card-body">
                <form method="POST" action="{{ route('tim.proyek.gambar.tinjau', [$tim->slug, $proyek, $g]) }}">
                    @csrf @method('PATCH')
                    @foreach (StatusShopDrawing::keputusan() as $s)
                        <label class="pilih py-4"><input class="form-check-input" type="radio" name="keputusan" value="{{ $s->value }}" required @checked(old('keputusan') === $s->value)><span class="fw-semibold">{{ $s->label() }}</span></label>
                    @endforeach
                    <label class="form-label" for="catatanTinjauan">Catatan</label>
                    <textarea id="catatanTinjauan" name="catatan_tinjauan" rows="3" class="form-control mb-4" maxlength="1000" placeholder="Wajib diisi bila ada yang harus diperbaiki">{{ old('catatan_tinjauan') }}</textarea>
                    <button class="btn btn-primary w-100">Simpan tinjauan</button>
                </form>
            </div></div>
        @endif

        @if ($bolehUnggah)
            <div class="card"><div class="card-header align-items-center"><h2 class="card-title">Unggah revisi {{ $terakhir ? 'R'.($terakhir->nomor + 1) : 'R0' }}</h2></div><div class="card-body">
                <form method="POST" enctype="multipart/form-data" action="{{ route('tim.proyek.gambar.revisi', [$tim->slug, $proyek, $g]) }}" data-loader="Mengunggah revisi…">
                    @csrf
                    @include('tim.gambar._berkas')
                    <label class="form-label mt-4" for="catatanRevisi">Apa yang berubah?</label>
                    <textarea id="catatanRevisi" name="catatan" rows="2" class="form-control mb-4" maxlength="500">{{ old('catatan') }}</textarea>
                    <button class="btn btn-garis w-100">Unggah revisi</button>
                </form>
            </div></div>
        @endif

        <div class="card"><div class="card-header align-items-center"><h2 class="card-title">Riwayat revisi</h2></div><div class="card-body">
            <ul class="garis-waktu">
                @foreach ($g->revisi as $r)
                    <li>
                        <span class="garis-waktu__no">{{ $r->label() }}</span>
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div class="min-w-0">
                                <span class="badge badge-light-{{ $r->status->warna() }}">{{ $r->status->label() }}</span>
                                <div class="text-muted fs-7 mt-1">{{ $r->pengunggah?->name ?? 'Akun terhapus' }} · {{ $r->created_at->translatedFormat('j M Y, H:i') }} · {{ $r->ukuranLabel() }}</div>
                            </div>
                            <x-tombol jenis="detail" :href="route('tim.proyek.gambar.show', [$tim->slug, $proyek, $g, 'revisi' => $r->nomor])" aria-label="Detail {{ $r->label() }}" />
                        </div>
                        @if ($r->catatan)<p class="teks-bebas fs-7 mt-2 mb-0">{{ $r->catatan }}</p>@endif
                        @if ($r->ditinjau_pada)<p class="teks-bebas fs-7 mt-2 mb-0"><b>{{ $r->peninjau?->name ?? 'Peninjau' }}:</b> {{ $r->catatan_tinjauan ?: 'tanpa catatan' }}</p>@endif
                    </li>
                @endforeach
            </ul>
        </div></div>
    </div>
</div>
@endsection
