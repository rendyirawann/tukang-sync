{{-- $daftar: koleksi Pekerjaan; $isiProgres: bool --}}
@if ($daftar->isNotEmpty())
<div class="item-rab">
    @foreach ($daftar as $p)
        <div class="item-rab__satu">
            <div class="min-w-0">
                <div class="fw-semibold">{{ $p->nama }}</div>
                <div class="text-muted fs-7">{{ $p->komponen?->label() }} · {{ rtrim(rtrim(number_format($p->volume, 3, ',', '.'), '0'), ',') }} {{ $p->satuanSimbol() }}</div>
            </div>
            <div class="fw-bold angka text-nowrap item-rab__nilai">{{ $rp($p->total) }}</div>
            <div class="item-rab__progres">
                @if ($isiProgres)
                    <form method="POST" action="{{ route('tim.proyek.pekerjaan.progres', [$tim->slug, $proyek, $p]) }}">
                        @csrf @method('PATCH')
                        <div class="input-group input-group-sm"><input type="number" name="progres" min="0" max="100" inputmode="numeric" value="{{ $p->progres }}" class="form-control" aria-label="Progres {{ $p->nama }}"><span class="input-group-text">%</span><button class="btn btn-garis px-3" aria-label="Simpan progres {{ $p->nama }}"><i class="ki-outline ki-check" aria-hidden="true"></i></button></div>
                    </form>
                @else
                    <div class="progress progress-thin mb-1"><div class="progress-bar" style="width:{{ $p->progres }}%"></div></div><span class="fs-7">{{ $p->progres }}%</span>
                @endif
            </div>
            <div class="aksi-jejer">
                <x-tombol jenis="detail" :href="route('tim.proyek.pekerjaan.show', [$tim->slug, $proyek, $p])" />
                @if ($kelolaRab)
                    <x-tombol jenis="ubah" :href="route('tim.proyek.pekerjaan.edit', [$tim->slug, $proyek, $p])" />
                    <x-hapus :aksi="route('tim.proyek.pekerjaan.destroy', [$tim->slug, $proyek, $p])" tanya="Hapus item RAB {{ $p->nama }}?" />
                @endif
            </div>
        </div>
    @endforeach
</div>
@endif
