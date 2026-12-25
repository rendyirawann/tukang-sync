{{--
    Laporan harian lapangan, satu lembar per tanggal.
    DomPDF hanya mengenal CSS 2.1: tata letak memakai tabel. Bagian tanpa isi
    ditulis "Nihil", bukan dikosongkan, agar jelas memang tidak ada.
--}}
@php
    use App\Support\Rupiah;
    $angka = fn ($n) => $n === null ? '-' : rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
    $isi = fn ($t) => filled($t) ? $t : '-';
    $banyakHari = $hari->count();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Harian {{ $proyek->nama }}</title>
    <style>
        @include('pdf._gaya_laporan')
        .status td { width: 14.28%; }
        .dua > tbody > tr > td { width: 50%; }
        .dua .kiri { padding-right: 5px; }
        .dua .kanan { padding-left: 5px; }
        .kotak { min-height: 24px; padding: 4px 6px; border: 0.6px solid #aab4c1; }
        .kotak p { margin: 0 0 2px; }

        .foto { margin-top: 2px; }
        .foto td { width: 33.33%; padding: 3px; text-align: center; }
        .foto .bingkai { height: 118px; padding: 3px; border: 0.6px solid #aab4c1; }
        .foto img { max-width: 100%; max-height: 111px; }

    </style>
</head>
<body>
@foreach ($hari as $h)
<div class="lembar {{ $loop->last ? 'akhir' : '' }}">
    <table class="kop"><tr>
        <td><div class="nama">{{ $kop['nama'] }}</div><div class="alamat">{{ $kop['alamat'] }}<br>Telp/WA {{ $kop['telepon'] }}{{ $kop['email'] !== '-' ? ' · '.$kop['email'] : '' }}</div></td>
        <td class="dok"><b>LAPORAN HARIAN</b>No. {{ $h['nomor'] }}</td>
    </tr></table>

    <table class="ident">
        <tr><td class="l">Pekerjaan</td><td><b>{{ $proyek->nama }}</b></td><td class="l batas">Hari, tanggal</td><td><b>{{ $h['tanggal']->translatedFormat('l, j F Y') }}</b></td></tr>
        <tr><td class="l">Lokasi</td><td>{{ $isi($proyek->lokasi) }}</td><td class="l batas">Hari ke / minggu ke</td><td>{{ $h['hari_ke'] ? $h['hari_ke'].($h['durasi'] ? ' dari '.$h['durasi'].' hari' : '').' / '.$h['minggu_ke'] : '-' }}</td></tr>
        <tr><td class="l">Pemberi tugas</td><td>{{ $isi($proyek->klien_nama) }}</td><td class="l batas">Sisa waktu</td><td>{{ $h['sisa'] !== null ? $h['sisa'].' hari kalender' : '-' }}</td></tr>
        <tr><td class="l">Konsultan pengawas</td><td>{{ $isi($proyek->konsultan_pengawas) }}</td><td class="l batas">Pelaksana</td><td>{{ $kop['nama'] }}</td></tr>
    </table>

    <table class="status"><tr>
        <td><span>Jam kerja</span><b>{{ $h['jam'] }}</b></td>
        @foreach ($h['cuaca'] as $waktu => $cuaca)<td><span>Cuaca {{ mb_strtolower($waktu) }}</span><b>{{ $cuaca }}</b></td>@endforeach
        <td><span>Tenaga kerja</span><b>{{ $h['total_tenaga'] }} orang</b></td>
        <td><span>Progres fisik</span><b>{{ $h['progres'] !== null ? Rupiah::persen($h['progres'], 1) : '-' }}</b></td>
        <td><span>Kecelakaan kerja</span><b>{{ $h['insiden'] ? $h['insiden'].' kejadian' : 'Nihil' }}</b></td>
    </tr></table>

    <h2>A. Pekerjaan yang dilaksanakan</h2>
    @if ($h['uraian']->isNotEmpty())
        <div class="kotak" style="margin-bottom:4px">@foreach ($h['uraian'] as $t)<p>{!! nl2br(e($t)) !!}</p>@endforeach</div>
    @endif
    <table class="data">
        <tr><th class="n">No</th><th>Uraian pekerjaan</th><th style="width:80px" class="r">Volume</th><th style="width:60px" class="t">Satuan</th></tr>
        @forelse ($h['pekerjaan'] as $p)
            <tr><td class="n">{{ $loop->iteration }}</td><td>{{ $p['uraian'] }}</td><td class="r">{{ $angka($p['volume'] ?? null) }}</td><td class="t">{{ $isi($p['satuan'] ?? null) }}</td></tr>
        @empty
            <tr><td colspan="4" class="nihil">Volume tidak dirinci pada hari ini.</td></tr>
        @endforelse
    </table>

    <table class="dua"><tr>
        <td class="kiri">
            <h2>B. Tenaga kerja</h2>
            <table class="data">
                <tr><th class="n">No</th><th>Jabatan</th><th style="width:55px" class="r">Jumlah</th></tr>
                @forelse ($h['tenaga'] as $t)
                    <tr><td class="n">{{ $loop->iteration }}</td><td>{{ $t['jabatan'] }}</td><td class="r">{{ $t['jumlah'] }}</td></tr>
                @empty
                    <tr><td colspan="3" class="nihil">Nihil</td></tr>
                @endforelse
                @if ($h['tenaga']->isNotEmpty())<tr class="jumlah"><td colspan="2">Jumlah</td><td class="r">{{ $h['total_tenaga'] }}</td></tr>@endif
            </table>
        </td>
        <td class="kanan">
            <h2>C. Peralatan</h2>
            <table class="data">
                <tr><th class="n">No</th><th>Alat</th><th style="width:45px" class="r">Unit</th><th style="width:70px">Kondisi</th></tr>
                @forelse ($h['alat'] as $a)
                    <tr><td class="n">{{ $loop->iteration }}</td><td>{{ $a['nama'] }}</td><td class="r">{{ $a['jumlah'] ?? '-' }}</td><td>{{ \App\Models\LogHarian::KONDISI_ALAT[$a['kondisi'] ?? ''] ?? '-' }}</td></tr>
                @empty
                    <tr><td colspan="4" class="nihil">Nihil</td></tr>
                @endforelse
            </table>
        </td>
    </tr></table>

    <h2>D. Material masuk</h2>
    <table class="data">
        <tr><th class="n">No</th><th>Material</th><th style="width:80px" class="r">Jumlah</th><th style="width:60px" class="t">Satuan</th><th style="width:150px">Keterangan</th></tr>
        @forelse ($h['material'] as $m)
            <tr><td class="n">{{ $loop->iteration }}</td><td>{{ $m['nama'] }}</td><td class="r">{{ $angka($m['qty'] ?? null) }}</td><td class="t">{{ $isi($m['satuan'] ?? null) }}</td><td>{{ $isi($m['keterangan'] ?? null) }}</td></tr>
        @empty
            <tr><td colspan="5" class="nihil">Nihil</td></tr>
        @endforelse
    </table>

    <table class="dua"><tr>
        @foreach ([['E. Kendala di lapangan', 'kendala', 'kiri'], ['F. Tindak lanjut', 'tindak_lanjut', 'kanan']] as [$judul, $kunci, $sisi])
            <td class="{{ $sisi }}"><h2>{{ $judul }}</h2><div class="kotak">@forelse ($h[$kunci] as $t)<p>{!! nl2br(e($t)) !!}</p>@empty<span class="nihil">Nihil</span>@endforelse</div></td>
        @endforeach
    </tr><tr>
        @foreach ([['G. Keselamatan kerja (K3)', 'k3', 'kiri'], ['H. Rencana esok hari', 'rencana', 'kanan']] as [$judul, $kunci, $sisi])
            <td class="{{ $sisi }}"><h2>{{ $judul }}</h2><div class="kotak">@forelse ($h[$kunci] as $t)<p>{!! nl2br(e($t)) !!}</p>@empty<span class="nihil">Nihil</span>@endforelse</div></td>
        @endforeach
    </tr></table>

    @if ($h['foto']->isNotEmpty())
        @foreach ($h['foto']->chunk(3) as $deret)
            <div class="utuh">
                @if ($loop->first)<h2>I. Dokumentasi</h2>@endif
                <table class="foto"><tr>
                    @foreach ($deret as $f)<td><div class="bingkai"><img src="{{ $f['src'] }}" alt=""></div>{{ $f['keterangan'] }}</td>@endforeach
                    @for ($i = $deret->count(); $i < 3; $i++)<td></td>@endfor
                </tr></table>
            </div>
        @endforeach
    @endif

    <table class="ttd">
        <tr><td>Dibuat oleh,<br><b>Pelaksana lapangan</b></td><td>Diperiksa oleh,<br><b>Konsultan pengawas</b></td><td>Disetujui oleh,<br><b>Pemberi tugas</b></td></tr>
        <tr><td class="ruang"></td><td></td><td></td></tr>
        <tr>
            <td><div class="garis">{{ $h['pembuat']->first()?->name ?? "\u{00A0}" }}</div><div class="jab">{{ $h['pembuat']->first()?->jabatan ?: $kop['nama'] }}</div></td>
            <td><div class="garis">&nbsp;</div><div class="jab">{{ $isi($proyek->konsultan_pengawas) }}</div></td>
            <td><div class="garis">{{ $proyek->klien_nama ?: "\u{00A0}" }}</div><div class="jab">{{ $isi($proyek->klien_jabatan) }}</div></td>
        </tr>
    </table>
</div>
@endforeach
</body>
</html>
