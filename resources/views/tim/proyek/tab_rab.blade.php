@php
    $isiProgres = \App\Support\Izin::isiProgres($user) && ! $tim->hanyaBaca();
    $grup = $pekerjaan->groupBy(fn ($p) => ($p->bangunan_id ?? 0).'-'.($p->lantai_id ?? 0).'-'.($p->ruangan_id ?? 0));
    $node = fn ($b, $l, $r) => $grup->get(($b ?? 0).'-'.($l ?? 0).'-'.($r ?? 0), collect());
    $tambah = fn (array $q) => route('tim.proyek.pekerjaan.create', [$tim->slug, $proyek] + $q);
@endphp

<div class="kepala">
    <div>
        <div class="text-muted fs-7">Total RAB</div>
        <div class="fs-2 fw-bold angka">{{ $rp($ringkasan['total_rab']) }}</div>
        <div class="text-muted fs-7">Progres {{ \App\Support\Rupiah::persen($ringkasan['progres'], 1) }}</div>
    </div>
    @if ($kelolaRab)
        <div class="kepala__aksi">
            <a href="{{ $tambah([]) }}" class="btn btn-garis"><i class="ki-outline ki-plus" aria-hidden="true"></i>Item umum</a>
            <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#fBangunanBaru"><i class="ki-outline ki-plus" aria-hidden="true"></i>Bangunan</button>
        </div>
    @endif
</div>

@if ($kelolaRab)
<div class="collapse" id="fBangunanBaru"><div class="card mb-6"><div class="card-body">
    <h2 class="bagian__judul mb-5">Bangunan baru</h2>
    @include('tim.proyek._form_bangunan', ['b' => null, 'aksi' => route('tim.proyek.bangunan.store', [$tim->slug, $proyek])])
</div></div></div>
@endif

@if ($node(null, null, null)->isNotEmpty())
    <div class="card mb-6"><div class="card-header align-items-center"><h2 class="card-title">Pekerjaan umum (tanpa lokasi)</h2></div><div class="card-body">
        @include('tim.proyek._pekerjaan_rows', ['daftar' => $node(null, null, null)])
    </div></div>
@endif

@forelse ($proyek->bangunan as $b)
    <div class="card mb-6">
        <div class="card-header align-items-center">
            <div class="d-flex align-items-center gap-4 min-w-0"><span class="ikon-kotak"><i class="ki-outline ki-home-2" aria-hidden="true"></i></span>
                <div class="min-w-0"><h2 class="card-title">{{ $b->nama }}</h2>
                <div class="text-muted fs-7">{{ collect([$b->jenisLabel(), $b->luas_bangunan ? 'luas bangunan '.$b->luas_bangunan.' m²' : null, $b->luas_tanah ? 'luas tanah '.$b->luas_tanah.' m²' : null])->filter()->implode(' · ') }}</div></div></div>
            @if ($kelolaRab)
                <div class="aksi-jejer">
                    <x-tombol jenis="tambah" teks="Item" :href="$tambah(['bangunan_id' => $b->id])" />
                    <x-tombol jenis="tambah" teks="Lantai" data-bs-toggle="collapse" data-bs-target="#fLantai{{ $b->id }}" />
                    <x-tombol jenis="ubah" data-bs-toggle="collapse" data-bs-target="#fEditB{{ $b->id }}" />
                    <x-hapus :aksi="route('tim.proyek.bangunan.destroy', [$tim->slug, $proyek, $b])" tanya="Hapus bangunan, lantai, ruangan, dan item RAB di dalamnya?" />
                </div>
            @endif
        </div>
        <div class="card-body">
            @if ($kelolaRab)
                <div class="collapse" id="fEditB{{ $b->id }}"><div class="lipat">@include('tim.proyek._form_bangunan', ['b' => $b, 'aksi' => route('tim.proyek.bangunan.update', [$tim->slug, $proyek, $b])])</div></div>
                <div class="collapse" id="fLantai{{ $b->id }}"><div class="lipat">@include('tim.proyek._form_lantai', ['l' => null, 'aksi' => route('tim.proyek.lantai.store', [$tim->slug, $proyek, $b]), 'nomor' => $b->lantai->count() + 1])</div></div>
            @endif

            @include('tim.proyek._pekerjaan_rows', ['daftar' => $node($b->id, null, null)])

            @foreach ($b->lantai as $l)
                <section class="lantai">
                    <div class="lantai__kepala">
                        <div><h3 class="fs-6 fw-bold mb-0">{{ $l->nama }}</h3><div class="text-muted fs-7">{{ collect([$l->luas ? $l->luas.' m²' : null, $l->tinggi ? 'tinggi '.$l->tinggi.' m' : null])->filter()->implode(' · ') }}</div></div>
                        @if ($kelolaRab)
                            <div class="aksi-jejer">
                                <x-tombol jenis="tambah" teks="Item" :href="$tambah(['bangunan_id' => $b->id, 'lantai_id' => $l->id])" />
                                <x-tombol jenis="tambah" teks="Ruangan" data-bs-toggle="collapse" data-bs-target="#fRuang{{ $l->id }}" />
                                <x-tombol jenis="ubah" data-bs-toggle="collapse" data-bs-target="#fEditL{{ $l->id }}" />
                                <x-hapus :aksi="route('tim.proyek.lantai.destroy', [$tim->slug, $proyek, $l])" tanya="Hapus lantai beserta ruangan dan item RAB-nya?" />
                            </div>
                        @endif
                    </div>
                    @if ($kelolaRab)
                        <div class="collapse" id="fEditL{{ $l->id }}"><div class="lipat">@include('tim.proyek._form_lantai', ['l' => $l, 'aksi' => route('tim.proyek.lantai.update', [$tim->slug, $proyek, $l]), 'nomor' => $l->nomor])</div></div>
                        <div class="collapse" id="fRuang{{ $l->id }}"><div class="lipat">@include('tim.proyek._form_ruangan', ['r' => null, 'aksi' => route('tim.proyek.ruangan.store', [$tim->slug, $proyek, $l])])</div></div>
                    @endif

                    @include('tim.proyek._pekerjaan_rows', ['daftar' => $node($b->id, $l->id, null)])

                    @foreach ($l->ruangan as $r)
                        <div class="ruang">
                            <div class="lantai__kepala">
                                <div><h4 class="fs-6 fw-semibold mb-0">{{ $r->nama }}</h4><div class="text-muted fs-7">{{ collect([$r->luasLantai() ? 'lantai '.$r->luasLantai().' m²' : null, $r->luasDinding() ? 'dinding '.$r->luasDinding().' m²' : null])->filter()->implode(' · ') }}</div></div>
                                @if ($kelolaRab)
                                    <div class="aksi-jejer">
                                        <x-tombol jenis="tambah" teks="Item" :href="$tambah(['bangunan_id' => $b->id, 'lantai_id' => $l->id, 'ruangan_id' => $r->id])" />
                                        <x-tombol jenis="ubah" data-bs-toggle="collapse" data-bs-target="#fEditR{{ $r->id }}" />
                                        <x-hapus :aksi="route('tim.proyek.ruangan.destroy', [$tim->slug, $proyek, $r])" tanya="Hapus ruangan beserta item RAB-nya?" />
                                    </div>
                                @endif
                            </div>
                            @if ($kelolaRab)
                                <div class="collapse" id="fEditR{{ $r->id }}"><div class="lipat">@include('tim.proyek._form_ruangan', ['r' => $r, 'aksi' => route('tim.proyek.ruangan.update', [$tim->slug, $proyek, $r])])</div></div>
                            @endif
                            @include('tim.proyek._pekerjaan_rows', ['daftar' => $node($b->id, $l->id, $r->id)])
                        </div>
                    @endforeach
                </section>
            @endforeach
        </div>
    </div>
@empty
    <div class="card"><x-kosong ikon="ki-home-2" judul="Belum ada bangunan" teks="Tambahkan bangunan, lalu lantai dan ruangannya, kemudian item pekerjaan seperti pondasi, kolom, dinding, pintu, dan jendela." /></div>
@endforelse
