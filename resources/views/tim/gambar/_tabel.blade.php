{{-- $gambar: daftar ShopDrawing; $denganProyek: tampilkan kolom proyek --}}
<table class="table table-row-dashed tabel-kartu">
    <thead><tr><th>Gambar</th>@if ($denganProyek)<th>Proyek</th>@endif<th class="sembunyi-tablet">Disiplin</th><th>Revisi</th><th>Status</th><th class="sembunyi-tablet">Diperbarui</th><th></th></tr></thead>
    <tbody>
    @foreach ($gambar as $g)
        @php $r = $g->revisiTerakhir; @endphp
        <tr>
            <td class="utama"><div class="fw-bold">{{ $g->nomor }}</div><div class="text-muted fs-7">{{ $g->judul }}</div></td>
            @if ($denganProyek)<td data-label="Proyek">{{ $g->kegiatan->nama }}</td>@endif
            <td data-label="Disiplin" class="sembunyi-tablet">{{ $g->disiplin->label() }}</td>
            <td data-label="Revisi" class="fw-bold">{{ $r?->label() ?? '-' }}</td>
            <td data-label="Status"><span class="badge badge-light-{{ $g->status->warna() }}">{{ $g->status->label() }}</span></td>
            <td data-label="Diperbarui" class="text-muted text-nowrap sembunyi-tablet">{{ $r?->created_at?->translatedFormat('j M Y') ?? '-' }}</td>
            <td class="aksi">
                <div class="aksi-jejer">
                    <x-tombol jenis="detail" :href="route('tim.proyek.gambar.show', [$tim->slug, $g->kegiatan_id, $g])" />
                    @if ($r)<x-tombol jenis="pdf" teks="Unduh" :href="route('tim.proyek.gambar.berkas', [$tim->slug, $g->kegiatan_id, $g, $r, 'unduh' => 1])" data-unduh />@endif
                </div>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
