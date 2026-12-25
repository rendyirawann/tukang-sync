<div class="card">
    <div class="card-header align-items-center">
        <div><h2 class="card-title">Kontrak proyek ini</h2><div class="text-muted fs-7">Tersusun dari data proyek, RAB, dan shop drawing yang disetujui.</div></div>
        @if (! $tim->hanyaBaca())
            <form method="POST" action="{{ route('tim.kontrak.store', $tim->slug) }}" data-loader="Menyusun draft kontrak…">@csrf<input type="hidden" name="kegiatan_id" value="{{ $proyek->id }}"><button class="btn btn-primary"><i class="ki-outline ki-plus" aria-hidden="true"></i>Buat draft kontrak</button></form>
        @endif
    </div>
    <div class="card-body">
        @if ($kontrak->isEmpty())
            <x-kosong ikon="ki-document" judul="Belum ada kontrak" teks="Lengkapi data pemberi tugas dan jadwal proyek dulu supaya draftnya langsung terisi penuh." />
        @else
            @include('tim.kontrak._tabel', ['denganProyek' => false])
        @endif
    </div>
</div>
