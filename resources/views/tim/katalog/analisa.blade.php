@extends('tim.layout.app')
@section('title', 'Analisa Harga Satuan')

@section('content')
<div class="kepala">
    <p class="kepala__sub mb-0" style="max-width:680px">Resep kebutuhan untuk 1 satuan pekerjaan, mis. 1 m² dinding bata = 70 bata + 0,23 zak semen + upah. Harganya mengikuti katalog terkini.</p>
    @if ($boleh)<div class="kepala__aksi"><a href="{{ route('tim.analisa.create', $tim->slug) }}" class="btn btn-primary"><i class="ki-outline ki-plus" aria-hidden="true"></i>Analisa baru</a></div>@endif
</div>
<div class="jarak">
@forelse ($analisa->groupBy(fn ($a) => $a->kategori?->label()) as $kat => $daftar)
    <div class="card">
        <div class="card-header align-items-center"><h2 class="card-title">{{ $kat }}</h2></div>
        <div class="card-body">
            <div class="item-rab">
            @foreach ($daftar as $a)
                <div class="item-rab__satu item-rab__satu--analisa">
                    <div class="min-w-0"><div class="fw-semibold">{{ $a->nama }}</div><div class="text-muted fs-7">{{ collect([$a->kode, $a->items->count().' kebutuhan'])->filter()->implode(' · ') }}</div></div>
                    <div class="text-nowrap"><b class="angka">{{ \App\Support\Rupiah::format($a->hargaSatuan()) }}</b> / {{ $a->satuan }}</div>
                    <div class="aksi-jejer">
                        <x-tombol jenis="detail" data-bs-toggle="collapse" data-bs-target="#rinci{{ $a->id }}" aria-expanded="false" />
                        @if ($boleh)
                            <x-tombol jenis="ubah" :href="route('tim.analisa.edit', [$tim->slug, $a])" />
                            <x-hapus :aksi="route('tim.analisa.destroy', [$tim->slug, $a])" tanya="Hapus analisa ini? Item RAB yang memakainya tetap menyimpan rinciannya." />
                        @endif
                    </div>
                    <div class="collapse item-rab__rinci" id="rinci{{ $a->id }}">
                        <table class="table table-row-dashed mb-0">
                            @foreach ($a->items as $i)
                                <tr><td>{{ $i->material?->nama ?? 'Material terhapus' }}</td><td class="text-end text-nowrap">{{ rtrim(rtrim(number_format($i->koefisien, 4, ',', '.'), '0'), ',') }} {{ $i->material?->satuan }}</td><td class="text-end text-nowrap fw-semibold">{{ \App\Support\Rupiah::format($i->koefisien * (float) $i->material?->harga) }}</td></tr>
                            @endforeach
                        </table>
                    </div>
                </div>
            @endforeach
            </div>
        </div>
    </div>
@empty
    <div class="card"><x-kosong ikon="ki-calculator" judul="Belum ada analisa" teks="Buat analisa agar harga satuan dan kebutuhan material RAB terhitung otomatis." /></div>
@endforelse
</div>
@endsection
