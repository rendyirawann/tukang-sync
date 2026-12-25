{{-- $kontrak: daftar Kontrak; $denganProyek: tampilkan kolom proyek --}}
<table class="table table-row-dashed tabel-kartu">
    <thead><tr><th>Kontrak</th>@if ($denganProyek)<th>Proyek</th>@endif<th class="sembunyi-tablet">Pihak pertama</th><th class="sembunyi-tablet">Tanggal</th><th class="text-end">Nilai</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @foreach ($kontrak as $k)
        <tr>
            <td class="utama"><div class="fw-bold">{{ $k->nomor }}</div><div class="text-muted fs-7">{{ $k->judul }}</div></td>
            @if ($denganProyek)<td data-label="Proyek">{{ $k->kegiatan?->nama ?? 'Proyek dihapus' }}</td>@endif
            <td data-label="Pihak pertama" class="sembunyi-tablet">{{ ($k->data['pihak1']['nama'] ?? '') ?: 'Belum diisi' }}</td>
            <td data-label="Tanggal" class="text-nowrap sembunyi-tablet">{{ $k->tanggal->translatedFormat('j M Y') }}</td>
            <td data-label="Nilai" class="text-end fw-bold angka text-nowrap">{{ \App\Support\Rupiah::format($k->nilai) }}</td>
            <td data-label="Status"><span class="badge badge-light-{{ $k->status->warna() }}">{{ $k->status->label() }}</span></td>
            <td class="aksi">
                <div class="aksi-jejer">
                    @if ($k->isFinal() || $tim->hanyaBaca())
                        <x-tombol jenis="detail" :href="route('tim.kontrak.show', [$tim->slug, $k])" />
                    @else
                        <x-tombol jenis="ubah" :href="route('tim.kontrak.show', [$tim->slug, $k])" />
                    @endif
                    <x-tombol jenis="pdf" :href="route('tim.kontrak.pdf', [$tim->slug, $k, 'unduh' => 1])" data-unduh />
                    @if (! $k->isFinal() && ! $tim->hanyaBaca())
                        <x-hapus :aksi="route('tim.kontrak.destroy', [$tim->slug, $k])" tanya="Hapus draft kontrak {{ $k->nomor }}?" />
                    @endif
                </div>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
