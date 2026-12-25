@extends('tim.layout.app')
@section('title', 'Proyek & RAB')

@php
    use App\Support\Rupiah;
    $kelola = \App\Support\Izin::kelolaKegiatan(auth()->user()) && ! $tim->hanyaBaca();
    $warna = ['draft' => 'warning', 'berjalan' => 'primary', 'selesai' => 'success', 'batal' => 'danger'];
    $disaring = $cari !== '' || $status !== '';
@endphp

@section('content')
<div class="kepala">
    <p class="kepala__sub mb-0">Setiap proyek memuat RAB, kebutuhan material, laporan harian, shop drawing, dan kontraknya.</p>
    <div class="kepala__aksi">
        @if ($proyek->total() > 0)
            @php $rekap = fn (string $bentuk) => route('tim.proyek.ekspor.rekap', array_filter([$tim->slug, 'q' => $cari, 'status' => $status, 'bentuk' => $bentuk, 'unduh' => 1])); @endphp
            <div class="dropdown">
                <button type="button" class="btn btn-garis" data-bs-toggle="dropdown" aria-expanded="false"><i class="ki-outline ki-file-down" aria-hidden="true"></i>Ekspor rekap</button>
                <div class="dropdown-menu dropdown-menu-end turun">
                    <div class="turun__judul">{{ $disaring ? $proyek->total().' proyek hasil saringan' : 'Semua proyek' }}</div>
                    <a href="{{ $rekap('pdf') }}" class="turun__tautan" data-unduh><i class="ki-outline ki-file-down" aria-hidden="true"></i>Unduh PDF</a>
                    <a href="{{ $rekap('excel') }}" class="turun__tautan" data-unduh><i class="ki-outline ki-file-sheet" aria-hidden="true"></i>Unduh Excel</a>
                </div>
            </div>
        @endif
        @if ($kelola)<a href="{{ route('tim.proyek.create', $tim->slug) }}" class="btn btn-primary"><i class="ki-outline ki-plus" aria-hidden="true"></i>Proyek baru</a>@endif
    </div>
</div>
<div class="card">
    <form class="saring" method="GET" data-saring>
        <div class="penuh"><label class="form-label" for="sQ">Cari</label><input type="search" id="sQ" name="q" value="{{ $cari }}" class="form-control" placeholder="Nama, kode, atau lokasi"></div>
        <div><label class="form-label" for="sStatus">Status</label>
            <select name="status" id="sStatus" class="form-select">
                <option value="">Semua status</option>
                @foreach (\App\Enums\StatusKegiatan::cases() as $s)<option value="{{ $s->value }}" @selected($status === $s->value)>{{ $s->label() }}</option>@endforeach
            </select></div>
        <div><button class="btn btn-garis w-100">Cari</button></div>
    </form>
    <div class="card-body">
        @if ($proyek->isEmpty())
            <x-kosong ikon="ki-abstract-26" :judul="$disaring ? 'Tidak ada proyek yang cocok' : 'Belum ada proyek'" :teks="$disaring ? 'Coba kata kunci atau status lain.' : 'Mulai dari nama proyek dan pemberi tugasnya. RAB menyusul.'">
                @if ($kelola && ! $disaring)<a href="{{ route('tim.proyek.create', $tim->slug) }}" class="btn btn-primary">Buat proyek pertama</a>@endif
            </x-kosong>
        @else
            <table class="table table-row-dashed tabel-kartu">
                <thead><tr><th>Proyek</th><th>Lokasi</th><th>Status</th><th class="text-end">Nilai kontrak / pagu</th><th class="text-end">Total RAB</th><th></th></tr></thead>
                <tbody>
                @foreach ($proyek as $k)
                    <tr>
                        <td class="utama"><div class="fw-bold">{{ $k->nama }}</div><div class="text-muted fs-7">{{ $k->kode ?: 'Tanpa kode' }}</div></td>
                        <td data-label="Lokasi">{{ $k->lokasi ?: '-' }}</td>
                        <td data-label="Status"><span class="badge badge-light-{{ $warna[$k->status->value] }}">{{ $k->status->label() }}</span></td>
                        <td data-label="Nilai kontrak" class="text-end text-nowrap">{{ Rupiah::format($k->pagu) }}</td>
                        <td data-label="Total RAB" class="text-end fw-bold angka text-nowrap">{{ Rupiah::format($k->rab_total) }}</td>
                        <td class="aksi"><div class="aksi-jejer">
                            <x-tombol jenis="detail" :href="route('tim.proyek.show', [$tim->slug, $k])" />
                            @if ($kelola)
                                <x-tombol jenis="ubah" :href="route('tim.proyek.edit', [$tim->slug, $k])" />
                                <x-hapus :aksi="route('tim.proyek.destroy', [$tim->slug, $k])" tanya="Hapus proyek {{ $k->nama }} beserta seluruh RAB-nya?" />
                            @endif
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            {{ $proyek->links() }}
        @endif
    </div>
</div>
@endsection
