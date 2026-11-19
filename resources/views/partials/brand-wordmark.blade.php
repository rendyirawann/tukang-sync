{{-- Nama merek dua warna ("Tukang" + "sync" emas), sama seperti beranda publik.
     Nama lain dari pengaturan tetap tampil apa adanya. --}}
@php($brandName = $brand['name'] ?? config('app.name'))
@if (\Illuminate\Support\Str::endsWith(\Illuminate\Support\Str::lower($brandName), 'sync') && \Illuminate\Support\Str::length($brandName) > 4)
{{ \Illuminate\Support\Str::substr($brandName, 0, -4) }}<span class="app-brand__accent">{{ \Illuminate\Support\Str::substr($brandName, -4) }}</span>
@else
{{ $brandName }}
@endif
