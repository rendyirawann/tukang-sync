{{-- Keadaan kosong yang memberi tahu langkah berikutnya, bukan sekadar "tidak ada data". --}}
@props(['ikon' => 'ki-clipboard', 'judul', 'teks' => null])
<div {{ $attributes->class('kosong-kotak') }}>
    <span class="kosong-kotak__ikon"><i class="ki-outline {{ $ikon }}" aria-hidden="true"></i></span>
    <div class="kosong-kotak__judul">{{ $judul }}</div>
    @if ($teks)<p class="kosong-kotak__teks">{{ $teks }}</p>@endif
    {{ $slot }}
</div>
