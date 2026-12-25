{{--
    Grafik batang satu seri, tanpa pustaka.
    $data: list of ['label' => 'Des', 'nilai' => 1200000, 'tampil' => 'Rp1.200.000', 'ket' => 'Desember 2026']
    Hanya nilai tertinggi yang diberi label; sisanya lewat sumbu, sorotan, dan
    tabel untuk pembaca layar.
--}}
@props(['data', 'judul', 'sumbu' => fn ($n) => number_format($n, 0, ',', '.')])
@php
    $maks = max(array_column($data, 'nilai') ?: [0]);
    // Batas atas dibulatkan ke 1/2/5 × 10^n supaya angka sumbunya bulat.
    $pangkat = $maks > 0 ? 10 ** floor(log10($maks)) : 1;
    $atas = $maks > 0 ? collect([1, 2, 4, 5, 10])->map(fn ($k) => $k * $pangkat)->first(fn ($v) => $v >= $maks) : 1;
    $puncak = collect($data)->search(fn ($d) => $d['nilai'] === $maks);
@endphp
<div {{ $attributes->class('batang') }} style="--n:{{ count($data) }}">
    <div class="batang__sumbu" aria-hidden="true"><span>{{ $sumbu($atas) }}</span><span>{{ $sumbu($atas / 2) }}</span><span>0</span></div>
    <div class="batang__bidang" aria-hidden="true">
        @foreach ($data as $i => $d)
            <div class="batang__kolom" tabindex="-1">
                <div class="batang__isi" style="height:{{ round($d['nilai'] / $atas * 100, 2) }}%;--i:{{ $i }}">
                    @if ($maks > 0 && $i === $puncak)<span class="batang__puncak">{{ $sumbu($d['nilai']) }}</span>@endif
                </div>
                <div class="batang__info"><b>{{ $d['tampil'] }}</b><span>{{ $d['ket'] }}</span></div>
            </div>
        @endforeach
    </div>
    <div class="batang__label" aria-hidden="true">@foreach ($data as $d)<span>{{ $d['label'] }}</span>@endforeach</div>
    <table class="visually-hidden"><caption>{{ $judul }}</caption>
        @foreach ($data as $d)<tr><th scope="row">{{ $d['ket'] }}</th><td>{{ $d['tampil'] }}</td></tr>@endforeach
    </table>
</div>
