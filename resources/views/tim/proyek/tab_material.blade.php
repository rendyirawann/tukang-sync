@php
    $grup = $rekap->groupBy('kategori');
    $angka = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
@endphp
<div class="card">
    <div class="card-header align-items-center"><div><h2 class="card-title">Kebutuhan material dan upah</h2><div class="text-muted fs-7">Realisasi dihitung dari belanja yang ditautkan ke material katalog.</div></div></div>
    <div class="card-body">
        @if ($rekap->isEmpty())
            <x-kosong ikon="ki-parcel" judul="Belum ada kebutuhan" teks="Pasang analisa harga satuan pada item RAB agar kebutuhan material terhitung otomatis." />
        @else
        <table class="table table-row-dashed tabel-kartu">
            <thead><tr><th>Nama</th><th class="text-end">Kebutuhan</th><th class="text-end">Biaya RAB</th><th class="text-end">Sudah dibeli</th><th class="text-end">Biaya realisasi</th><th class="text-end">Sisa anggaran</th></tr></thead>
            <tbody>
            @foreach ($grup as $kategori => $baris)
                <tr class="tabel-kartu__grup"><td colspan="6"><span class="fw-bold">{{ \App\Models\Material::KATEGORI[$kategori] ?? ucfirst((string) $kategori) }}</span> <span class="text-muted">{{ $rp($baris->sum('subtotal')) }}</span></td></tr>
                @foreach ($baris as $m)
                    <tr>
                        <td class="utama fw-semibold">{{ $m['nama'] }}</td>
                        <td data-label="Kebutuhan" class="text-end text-nowrap">{{ $angka($m['qty']) }} {{ $m['satuan'] }}</td>
                        <td data-label="Biaya RAB" class="text-end text-nowrap">{{ $rp($m['subtotal']) }}</td>
                        <td data-label="Sudah dibeli" class="text-end text-nowrap">{{ $angka($m['qty_realisasi']) }} {{ $m['satuan'] }}</td>
                        <td data-label="Biaya realisasi" class="text-end text-nowrap">{{ $rp($m['biaya_realisasi']) }}</td>
                        <td data-label="Sisa anggaran" class="text-end text-nowrap {{ $m['selisih'] < 0 ? 'text-danger fw-bold' : '' }}">{{ $rp($m['selisih']) }}</td>
                    </tr>
                @endforeach
            @endforeach
            </tbody>
            <tfoot><tr class="fw-bold">
                <td class="utama" colspan="2">Total</td>
                <td data-label="Biaya RAB" class="text-end text-nowrap">{{ $rp($rekap->sum('subtotal')) }}</td><td class="sembunyi-hp"></td>
                <td data-label="Biaya realisasi" class="text-end text-nowrap">{{ $rp($rekap->sum('biaya_realisasi')) }}</td>
                <td data-label="Sisa anggaran" class="text-end text-nowrap">{{ $rp($rekap->sum('selisih')) }}</td>
            </tr></tfoot>
        </table>
        @endif
    </div>
</div>
