@extends('tim.layout.app')
@section('title', 'Shop Drawing')

@php
    $boleh = \App\Support\Izin::unggahShopDrawing($user) && ! $tim->hanyaBaca();
    $disaring = $cari !== '' || $disiplin || $status || $proyekId;
@endphp

@section('content')
<div class="kepala">
    <p class="kepala__sub mb-0">Gambar kerja semua proyek, lengkap dengan revisi dan status persetujuannya.</p>
    @if ($boleh && $daftarProyek->isNotEmpty())
        <div class="kepala__aksi"><button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#gambarBaru"><i class="ki-outline ki-plus" aria-hidden="true"></i>Unggah gambar</button></div>
    @endif
</div>

<div class="card">
    <form method="GET" class="saring" data-saring>
        <div class="penuh"><label class="form-label" for="sQ">Cari</label><input type="search" id="sQ" name="q" value="{{ $cari }}" class="form-control" placeholder="Nomor atau judul gambar"></div>
        <div class="penuh"><label class="form-label" for="sProyek">Proyek</label><select id="sProyek" name="kegiatan_id" class="form-select"><option value="">Semua proyek</option>@foreach ($daftarProyek as $p)<option value="{{ $p->id }}" @selected($proyekId === $p->id)>{{ $p->nama }}</option>@endforeach</select></div>
        <div><label class="form-label" for="sDisiplin">Disiplin</label><select id="sDisiplin" name="disiplin" class="form-select"><option value="">Semua disiplin</option>@foreach (\App\Enums\DisiplinGambar::opsi() as $k => $v)<option value="{{ $k }}" @selected($disiplin === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label class="form-label" for="sStatus">Status</label><select id="sStatus" name="status" class="form-select"><option value="">Semua status</option>@foreach (\App\Enums\StatusShopDrawing::opsi() as $k => $v)<option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="penuh"><button class="btn btn-garis w-100">Cari</button></div>
    </form>
    <div class="card-body">
        @if ($gambar->isEmpty())
            <x-kosong ikon="ki-design-frame" :judul="$disaring ? 'Tidak ada gambar yang cocok' : 'Belum ada shop drawing'" :teks="$disaring ? 'Coba kata kunci atau saringan lain.' : 'Unggah gambar kerja sebagai PDF, foto, atau DWG. Pengelola meninjau, dan setiap perubahan tersimpan sebagai revisi.'" />
        @else
            @include('tim.gambar._tabel', ['denganProyek' => true])
            {{ $gambar->links() }}
        @endif
    </div>
</div>

@if ($boleh)
<div class="modal fade" id="gambarBaru" tabindex="-1" aria-labelledby="judulGambarBaru" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-4 fw-bold" id="judulGambarBaru">Gambar untuk proyek mana?</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body"><label class="form-label" for="gProyek">Proyek</label><select id="gProyek" class="form-select">@foreach ($daftarProyek as $p)<option value="{{ route('tim.proyek.gambar.create', [$tim->slug, $p]) }}">{{ $p->nama }}</option>@endforeach</select></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="button" class="btn btn-primary" id="gLanjut">Lanjut unggah</button></div>
    </div></div>
</div>
@push('scripts')
<script>
    document.getElementById('gLanjut').addEventListener('click', function () { Gerak.tombol(this, true); location.href = document.getElementById('gProyek').value; });
</script>
@endpush
@endif
@endsection
