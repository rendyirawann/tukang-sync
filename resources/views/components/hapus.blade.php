{{-- Tombol Hapus beserta formulir dan konfirmasinya: <x-hapus :aksi="route(...)" tanya="Hapus …?" /> --}}
@props(['aksi', 'tanya', 'teks' => null])
<form method="POST" action="{{ $aksi }}" data-confirm="{{ $tanya }}" {{ $attributes->class('d-inline-flex') }}>
    @csrf @method('DELETE')
    <x-tombol jenis="hapus" type="submit" :teks="$teks" />
</form>
