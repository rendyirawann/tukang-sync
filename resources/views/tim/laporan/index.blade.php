@extends('tim.layout.app')
@section('title', 'Laporan Harian')

@php
    use App\Support\Izin;
    $bolehIsi = Izin::isiLogHarian($user) && ! $tim->hanyaBaca();
    $disaring = array_filter($filter) !== [];
@endphp

@section('content')
<div class="kepala">
    <p class="kepala__sub mb-0">Catatan lapangan per hari dari semua proyek, siap diunduh sebagai PDF.</p>
    @if ($bolehIsi && $daftarProyek->isNotEmpty())
        <div class="kepala__aksi">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#pilihProyek"><i class="ki-outline ki-plus" aria-hidden="true"></i>Isi laporan</button>
        </div>
    @endif
</div>

<div class="card">
    <form method="GET" class="saring" data-saring>
        <div class="penuh"><label class="form-label" for="sProyek">Proyek</label>
            <select name="kegiatan_id" id="sProyek" class="form-select"><option value="">Semua proyek</option>
                @foreach ($daftarProyek as $p)<option value="{{ $p->id }}" @selected((int) ($filter['kegiatan_id'] ?? 0) === $p->id)>{{ $p->nama }}</option>@endforeach
            </select></div>
        <div><label class="form-label" for="sDari">Dari tanggal</label><input type="date" name="dari" id="sDari" value="{{ $filter['dari'] ?? '' }}" class="form-control"></div>
        <div><label class="form-label" for="sSampai">Sampai tanggal</label><input type="date" name="sampai" id="sSampai" value="{{ $filter['sampai'] ?? '' }}" class="form-control"></div>
        @if ($disaring)<div><a href="{{ route('tim.laporan.index', $tim->slug) }}" class="btn btn-light w-100">Hapus saringan</a></div>@endif
    </form>
    <div class="card-body">
        @if ($log->isEmpty())
            <x-kosong ikon="ki-notepad-edit" :judul="$disaring ? 'Tidak ada laporan yang cocok' : 'Belum ada laporan harian'" :teks="$disaring ? 'Ubah proyek atau rentang tanggalnya.' : 'Laporan berisi cuaca, tenaga kerja, pekerjaan, material, K3, dan foto lapangan.'" />
        @else
            <table class="table table-row-dashed tabel-kartu">
                <thead><tr><th>Tanggal</th><th>Proyek</th><th>Uraian</th><th class="text-end">Pekerja</th><th class="text-end sembunyi-tablet">Foto</th><th class="sembunyi-tablet">Dibuat oleh</th><th></th></tr></thead>
                <tbody>
                @foreach ($log as $l)
                    <tr>
                        <td class="utama fw-bold text-nowrap">{{ $l->tanggal->translatedFormat('D, j M Y') }}</td>
                        <td data-label="Proyek">{{ $l->kegiatan->nama }}</td>
                        <td data-label="Uraian" class="text-muted sembunyi-hp" style="min-width:180px">{{ \Illuminate\Support\Str::limit($l->uraian, 110) }}</td>
                        <td data-label="Pekerja" class="text-end">{{ $l->jumlah_pekerja ?? '-' }}</td>
                        <td data-label="Foto" class="text-end sembunyi-tablet">{{ $l->foto_count }}</td>
                        <td data-label="Dibuat oleh" class="sembunyi-tablet">{{ $l->pembuat?->name ?? 'Akun terhapus' }}</td>
                        <td class="aksi">
                            <div class="aksi-jejer">
                                <x-tombol jenis="detail" :href="route('tim.proyek.log.show', [$tim->slug, $l->kegiatan_id, $l])" />
                                <x-tombol jenis="pdf" :href="route('tim.proyek.log.pdf', [$tim->slug, $l->kegiatan_id, 'tanggal' => $l->tanggal->toDateString(), 'unduh' => 1])" data-unduh />
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            {{ $log->links() }}
        @endif
    </div>
</div>

@if ($bolehIsi)
<div class="modal fade" id="pilihProyek" tabindex="-1" aria-labelledby="judulPilih" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-4 fw-bold" id="judulPilih">Laporan untuk proyek mana?</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <label class="form-label" for="pProyek">Proyek</label>
            <select id="pProyek" class="form-select">
                @foreach ($daftarProyek as $p)<option value="{{ route('tim.proyek.log.create', [$tim->slug, $p]) }}">{{ $p->nama }}</option>@endforeach
            </select>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="button" class="btn btn-primary" id="pLanjut">Lanjut isi laporan</button></div>
    </div></div>
</div>
@push('scripts')
<script>
    document.getElementById('pLanjut').addEventListener('click', function () { Gerak.tombol(this, true); location.href = document.getElementById('pProyek').value; });
</script>
@endpush
@endif
@endsection
