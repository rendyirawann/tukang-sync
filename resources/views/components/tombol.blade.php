{{--
    Tombol aksi baku. Warna, ikon, dan katanya sama di setiap daftar, sehingga
    Detail, Ubah, dan Hapus langsung terbedakan tanpa membaca dua kali.
        <x-tombol jenis="detail" :href="route(...)" />
        <x-tombol jenis="ubah" data-bs-toggle="collapse" data-bs-target="#x" />
--}}
@props(['jenis' => 'detail', 'href' => null, 'teks' => null])
@php
    [$ikon, $bawaan] = [
        'detail' => ['ki-eye', 'Detail'],
        'ubah' => ['ki-pencil', 'Ubah'],
        'hapus' => ['ki-trash', 'Hapus'],
        'tambah' => ['ki-plus', 'Tambah'],
        'pdf' => ['ki-file-down', 'PDF'],
    ][$jenis];
    $kelas = 'tombol-aksi tombol-aksi--'.$jenis;
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($kelas) }}><i class="ki-outline {{ $ikon }}" aria-hidden="true"></i><span>{{ $teks ?? $bawaan }}</span></a>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($kelas) }}><i class="ki-outline {{ $ikon }}" aria-hidden="true"></i><span>{{ $teks ?? $bawaan }}</span></button>
@endif
