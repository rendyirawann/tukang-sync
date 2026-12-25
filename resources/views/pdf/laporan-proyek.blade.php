{{--
    Laporan "Proyek & RAB" (RAB, progres, material, belanja, rekap proyek).
    Isinya dari App\Services\Laporan\LaporanProyek; berkas ini hanya
    menggambar, jadi laporan baru tidak memerlukan tampilan baru.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $lembar[0]->judul }}</title>
    <style>
        @include('pdf._gaya_laporan')
        .kop .dok { width: 300px; }
        .data { margin-bottom: 4px; }
        .data.bersambung { margin-bottom: 0; }
        .data.penutup { margin-top: -0.6px; }
        .data .kecil { display: block; color: #4b5563; font-size: 7px; }
        .data .minus { color: #B42318; }
        .terbilang { margin-top: 5px; padding: 4px 6px; border: 0.6px solid #aab4c1; }
        .catatan { margin: 4px 0 0; color: #4b5563; font-size: 7.5px; }
        .ttd { margin-top: 18px; }
    </style>
</head>
<body>
@foreach ($lembar as $l)
<div class="lembar {{ $loop->last ? 'akhir' : '' }}">
    <table class="kop"><tr>
        <td><div class="nama">{{ $kop['nama'] }}</div><div class="alamat">{{ $kop['alamat'] }}<br>Telp/WA {{ $kop['telepon'] }}{{ $kop['email'] !== '-' ? ' · '.$kop['email'] : '' }}</div></td>
        <td class="dok"><b>{{ $l->judul }}</b></td>
    </tr></table>

    <table class="ident">
        @foreach (array_chunk($l->identitas, 2) as $pasang)
            <tr>@foreach ($pasang as [$label, $isi])<td class="l {{ $loop->first ? '' : 'batas' }}">{{ $label }}</td><td>@if ($loop->parent->first)<b>{{ $isi }}</b>@else{{ $isi }}@endif</td>@endforeach</tr>
        @endforeach
    </table>

    <table class="status"><tr>
        @foreach ($l->ringkasan as [$label, $isi])<td style="width:{{ 100 / count($l->ringkasan) }}%"><span>{{ $label }}</span><b>{{ $isi }}</b></td>@endforeach
    </tr></table>

    @foreach ($l->tabel as $t)
        @php
            $kolom = $t->kolomCetak();
            $lebarJudul = $t::rentangJudul($kolom);
            $setelahJudul = array_slice($kolom, 1 + $lebarJudul, null, true);
            $jumlah = $t->jumlahkan($t->baris(), $t->isiJumlah);
            // DomPDF menambahkan padding sel (2 × 5px) di luar lebar yang ditulis.
            $lebar = fn ($k) => $k->lebar ? 'width:'.($k->lebar - 2.6).'mm' : '';
            $tumpang = array_filter($t->kolom, fn ($k) => $k->menumpang !== null);
        @endphp
        <h2>{{ count($l->tabel) > 1 ? chr(64 + $loop->iteration).'. ' : '' }}{{ $t->judul }}</h2>
        <table class="data {{ $loop->last ? 'bersambung' : '' }}">
            <thead><tr>@foreach ($kolom as $k)<th class="{{ $k->tipe->kelas() }}" style="{{ $lebar($k) }}">{{ $k->judul }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($t->grup as $g)
                @isset ($g['judul'])
                    @php $isiGrup = $t->jumlahkan($g['baris'], $g['isi'] ?? []); @endphp
                    <tr class="jumlah"><td class="t">{{ $g['no'] ?? '' }}</td><td colspan="{{ $lebarJudul }}">{{ $g['judul'] }}</td>@foreach ($setelahJudul as $kunci => $k)<td class="{{ $k->tipe->kelas() }}">{{ array_key_exists($kunci, $isiGrup) ? $k->tipe->tampil($isiGrup[$kunci]) : '' }}</td>@endforeach</tr>
                @endisset
                @foreach ($g['baris'] as $baris)
                    <tr>@foreach ($kolom as $kunci => $k)<td class="{{ $k->tipe->kelas() }} {{ $k->tipe === \App\Services\Laporan\TipeKolom::Rupiah && $baris[$kunci] < 0 ? 'minus' : '' }}">{{ $k->tipe->tampil($baris[$kunci]) }}@php $kecil = implode(' · ', array_filter(array_map(fn ($x) => $tumpang[$x]->menumpang === $kunci ? $baris[$x] : null, array_keys($tumpang)))); @endphp @if ($kecil !== '')<span class="kecil">{{ $kecil }}</span>@endif</td>@endforeach</tr>
                @endforeach
            @endforeach
            @unless ($loop->last)<tr class="jumlah"><td></td><td colspan="{{ $lebarJudul }}">{{ $t->labelJumlah }}</td>@foreach ($setelahJudul as $kunci => $k)<td class="{{ $k->tipe->kelas() }}">{{ array_key_exists($kunci, $jumlah) ? $k->tipe->tampil($jumlah[$kunci]) : '' }}</td>@endforeach</tr>@endunless
            </tbody>
        </table>
    @endforeach

    {{-- Jumlah tabel terakhir dan tanda tangan satu blok: tanda tangan tidak
         boleh terlempar sendirian ke halaman kosong. --}}
    <div class="utuh">
    <table class="data penutup"><tr class="jumlah"><td class="t" style="{{ $lebar($kolom['no']) }}"></td><td>{{ $t->labelJumlah }}</td>@foreach ($setelahJudul as $kunci => $k)<td class="{{ $k->tipe->kelas() }}" style="{{ $lebar($k) }}">{{ array_key_exists($kunci, $jumlah) ? $k->tipe->tampil($jumlah[$kunci]) : '' }}</td>@endforeach</tr></table>
    @if ($t->catatan)<p class="catatan">{{ $t->catatan }}</p>@endif
    @if ($l->terbilang)<div class="terbilang">Terbilang: <i>{{ $l->terbilang }}</i></div>@endif

    @if ($l->ttd !== [])
        <table class="ttd">
            <tr>@foreach ($l->ttd as $p)<td>{{ $p['peran'] }},<br><b>{{ $p['sebagai'] }}</b></td>@endforeach</tr>
            <tr>@foreach ($l->ttd as $p)<td class="ruang"></td>@endforeach</tr>
            <tr>@foreach ($l->ttd as $p)<td><div class="garis">{{ $p['nama'] ?: "\u{00A0}" }}</div><div class="jab">{{ $p['ket'] ?: "\u{00A0}" }}</div></td>@endforeach</tr>
        </table>
    @endif
    </div>
</div>
@endforeach
</body>
</html>
