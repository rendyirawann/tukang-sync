@php
    $bolehLog = \App\Support\Izin::isiLogHarian($user) && ! $tim->hanyaBaca();
    $ada = $log->total() > 0;
@endphp
<div class="card">
    <div class="card-header align-items-center">
        <div><h2 class="card-title">Laporan harian</h2><div class="text-muted fs-7">Satu lembar PDF per tanggal, gabungan semua catatan hari itu.</div></div>
        <div class="aksi-jejer">
            @if ($ada)<button type="button" class="btn btn-garis" data-bs-toggle="modal" data-bs-target="#unduhLaporan"><i class="ki-outline ki-file-down" aria-hidden="true"></i>Unduh PDF</button>@endif
            @if ($bolehLog)<a href="{{ route('tim.proyek.log.create', [$tim->slug, $proyek]) }}" class="btn btn-primary"><i class="ki-outline ki-plus" aria-hidden="true"></i>Isi laporan</a>@endif
        </div>
    </div>
    <div class="card-body">
        @forelse ($log as $l)
            <article class="log-satu">
                <div class="d-flex justify-content-between flex-wrap gap-4">
                    <div class="min-w-0">
                        <h3 class="fs-6 fw-bold mb-0">{{ $l->tanggal->translatedFormat('l, j F Y') }}</h3>
                        <div class="log-satu__meta"><span>{{ $l->cuacaLabel() }}</span><span>{{ $l->jumlah_pekerja ?? 0 }} pekerja</span><span>{{ $l->pembuat?->name ?? 'Akun terhapus' }}</span></div>
                    </div>
                    <div class="aksi-jejer">
                        <x-tombol jenis="detail" :href="route('tim.proyek.log.show', [$tim->slug, $proyek, $l])" />
                        <x-tombol jenis="pdf" :href="route('tim.proyek.log.pdf', [$tim->slug, $proyek, 'tanggal' => $l->tanggal->toDateString(), 'unduh' => 1])" data-unduh />
                        @if ($bolehLog && ($user->isPengelola() || $l->created_by === $user->id))
                            <x-tombol jenis="ubah" :href="route('tim.proyek.log.edit', [$tim->slug, $proyek, $l])" />
                            <x-hapus :aksi="route('tim.proyek.log.destroy', [$tim->slug, $proyek, $l])" tanya="Hapus laporan harian ini?" />
                        @endif
                    </div>
                </div>
                <p class="teks-bebas mt-3 mb-0">{{ \Illuminate\Support\Str::limit($l->uraian, 320) }}</p>
                @if ($l->kendala)<p class="teks-bebas mt-2 mb-0 text-danger">Kendala: {{ \Illuminate\Support\Str::limit($l->kendala, 200) }}</p>@endif
                @if ($l->foto->isNotEmpty())
                    <div class="foto-jejer mt-4" style="max-width:640px">
                        @foreach ($l->foto as $f)<a class="foto-jejer__satu" href="{{ route('tim.proyek.log.foto', [$tim->slug, $proyek, $f]) }}" target="_blank" rel="noopener"><img src="{{ route('tim.proyek.log.foto', [$tim->slug, $proyek, $f]) }}" alt="Foto {{ $l->tanggal->translatedFormat('j M') }} ke-{{ $loop->iteration }}" loading="lazy"></a>@endforeach
                    </div>
                @endif
            </article>
        @empty
            <x-kosong ikon="ki-notepad-edit" judul="Belum ada laporan harian" teks="Catat cuaca, tenaga kerja, pekerjaan, material, dan foto. Hasilnya bisa diunduh sebagai PDF untuk pemberi tugas." />
        @endforelse
        {{ $log->links() }}
    </div>
</div>

@if ($ada)
<div class="modal fade" id="unduhLaporan" tabindex="-1" aria-labelledby="judulUnduh" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="GET" action="{{ route('tim.proyek.log.pdf', [$tim->slug, $proyek]) }}" target="_blank" id="formUnduh">
        <div class="modal-header"><h2 class="modal-title fs-4 fw-bold" id="judulUnduh">Unduh laporan harian</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <div class="row g-4">
                <div class="col-6"><label class="form-label" for="uDari">Dari tanggal</label><input type="date" id="uDari" name="dari" value="{{ now()->startOfWeek()->toDateString() }}" class="form-control" required></div>
                <div class="col-6"><label class="form-label" for="uSampai">Sampai tanggal</label><input type="date" id="uSampai" name="sampai" value="{{ now()->toDateString() }}" class="form-control" required></div>
            </div>
            <div class="form-text mt-3">Paling banyak {{ \App\Services\Laporan\LaporanHarian::MAKS_HARI }} hari per berkas. Tanggal tanpa catatan dilewati.</div>
        </div>
        <div class="modal-footer"><button class="btn btn-garis">Lihat dulu</button><a href="#" class="btn btn-primary" id="tombolUnduh" data-unduh><i class="ki-outline ki-file-down" aria-hidden="true"></i>Unduh PDF</a></div>
    </form></div>
</div>
@push('scripts')
<script>
(function () {
    var f = document.getElementById('formUnduh'), t = document.getElementById('tombolUnduh');
    function susun() { t.href = f.action + '?unduh=1&' + new URLSearchParams(new FormData(f)); }
    f.addEventListener('input', susun);
    susun();
})();
</script>
@endpush
@endif
