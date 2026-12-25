<div class="card">
    <div class="card-header align-items-center">
        <div><h2 class="card-title">Shop drawing</h2><div class="text-muted fs-7">Hanya gambar yang disetujui boleh dipakai di lapangan.</div></div>
        @if (\App\Support\Izin::unggahShopDrawing($user) && ! $tim->hanyaBaca())
            <a href="{{ route('tim.proyek.gambar.create', [$tim->slug, $proyek]) }}" class="btn btn-primary"><i class="ki-outline ki-plus" aria-hidden="true"></i>Unggah gambar</a>
        @endif
    </div>
    <div class="card-body">
        @if ($gambar->isEmpty())
            <x-kosong ikon="ki-design-frame" judul="Belum ada shop drawing" teks="Unggah gambar kerja sebagai PDF, foto, atau DWG. Gambar baru masuk sebagai R0 dan menunggu tinjauan." />
        @else
            @include('tim.gambar._tabel', ['denganProyek' => false])
        @endif
    </div>
</div>
