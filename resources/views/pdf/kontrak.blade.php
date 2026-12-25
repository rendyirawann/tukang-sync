{{--
    Naskah kontrak. SATU berkas untuk pratinjau di layar ($pratinjau = true)
    dan PDF, supaya keduanya tidak pernah berbeda isi. DomPDF hanya mengenal
    CSS 2.1; aturan khusus layar dipisah di blok $pratinjau.
--}}
@php
    use App\Support\Dokumen\TeksDokumen;
    use App\Support\Rupiah;

    $t = fn ($v) => TeksDokumen::inline(TeksDokumen::isi($v));
    $angka = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
    $huruf = $fontUnicode ? "'DejaVu Serif', 'Times New Roman', serif" : "'Times-Roman', 'Times New Roman', Times, serif";
    $draft = ! $k->isFinal();
    $noLampiran = 0;
    $barisPihak = ['nama' => 'Nama', 'jabatan' => 'Jabatan', 'perusahaan' => 'Perusahaan', 'identitas' => 'NIK / NPWP', 'alamat' => 'Alamat', 'telepon' => 'Telepon', 'rekening' => 'Rekening'];
    // Nama dan alamat selalu ditulis; sisanya hanya bila terisi.
    $pihak = fn (array $p) => array_filter($barisPihak, fn ($l, $key) => in_array($key, ['nama', 'alamat'], true) || filled($p[$key] ?? null), ARRAY_FILTER_USE_BOTH);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $k->nomor }}</title>
    <style>
        @page { margin: 25mm 25mm 24mm 25mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #111; font-family: {!! $huruf !!}; font-size: {{ $fontUnicode ? '10.5pt' : '12pt' }}; line-height: 1.45; }
        p { margin: 0 0 6pt; text-align: justify; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; }
        .tengah { text-align: center; }
        h1 { margin: 0; font-size: 14pt; text-align: center; text-transform: uppercase; }
        .nomor { margin: 3pt 0 16pt; padding-bottom: 10pt; border-bottom: 1.5pt solid #111; text-align: center; }
        .pihak { margin: 4pt 0 4pt; }
        .pihak td { padding: 1pt 0; }
        .pihak .no { width: 20pt; }
        .pihak .l { width: 96pt; }
        .pihak .s { width: 10pt; }
        .pasal { margin: 14pt 0 5pt; text-align: center; font-weight: bold; page-break-after: avoid; }
        .butir { margin: 0 0 4pt; }
        .butir td { text-align: justify; }
        .butir .no { width: 24pt; text-align: left; }
        .butir.sub { margin-left: 24pt; width: 94%; }
        .butir.sub .no { width: 18pt; }
        .ttd { margin-top: 22pt; page-break-inside: avoid; }
        .ttd td { width: 50%; text-align: center; }
        .ttd .ruang { height: 88pt; vertical-align: middle; }
        .meterai { width: 74pt; margin: 0 auto; padding: 16pt 4pt; border: 0.7pt dashed #888; color: #888; font-size: 8pt; line-height: 1.3; }
        .lampiran { page-break-before: always; }
        .lampiran h2 { margin: 0 0 2pt; font-size: 12pt; text-align: center; text-transform: uppercase; }
        .lampiran .ket { margin-bottom: 10pt; text-align: center; font-size: 10pt; }
        .rinci { font-size: 9pt; line-height: 1.35; }
        .rinci th, .rinci td { padding: 3pt 5pt; border: 0.6pt solid #555; }
        .rinci th { background: #e9edf3; text-align: center; }
        .rinci .r { text-align: right; white-space: nowrap; }
        .rinci .grup td { background: #f4f6f9; font-weight: bold; }
        .cap { position: fixed; top: 38%; left: 0; width: 100%; color: #e4e7ec; font-family: Helvetica, Arial, sans-serif; font-size: 110pt; font-weight: bold; text-align: center; transform: rotate(-35deg); z-index: -1; }
    @if ($pratinjau)
        html { background: #dfe4ec; }
        body { position: relative; width: 210mm; margin: 0 auto; padding: 14px 0 28px; font-size: {{ $fontUnicode ? '10.5pt' : '12pt' }}; }
        .kertas { position: relative; overflow: hidden; min-height: 297mm; padding: 25mm; background: #fff; box-shadow: 0 4px 22px rgba(15, 29, 51, .18); }
        .kertas > * { position: relative; }
        .kertas + .kertas { margin-top: 14px; }
        .kertas.lampiran { page-break-before: auto; }
        .cap { position: absolute; top: 120mm; z-index: 0; }
        .kosong { padding: 0 2px; border-radius: 2px; background: #ffef9e; }
    @endif
    </style>
</head>
<body>
@if ($draft && ! $pratinjau)<div class="cap">DRAFT</div>@endif
<div class="kertas">
    @if ($draft && $pratinjau)<div class="cap" aria-hidden="true">DRAFT</div>@endif
    <h1>{{ $k->judul }}</h1>
    <div class="nomor">Nomor: {{ $k->nomor }}</div>

    <p>Pada hari ini, {{ $pembuka }} ({{ $k->tanggal->format('d-m-Y') }}), bertempat di {!! $t($d['kota'] ?? null) !!}, yang bertanda tangan di bawah ini:</p>

    @foreach ([['I.', 'pihak1', 'PIHAK PERTAMA', 'pemberi tugas'], ['II.', 'pihak2', 'PIHAK KEDUA', 'pelaksana pekerjaan']] as [$no, $kunci, $sebutan, $peran])
        <table class="pihak">
            @foreach ($pihak($d[$kunci] ?? []) as $kolom => $label)
                <tr><td class="no">{{ $loop->first ? $no : '' }}</td><td class="l">{{ $label }}</td><td class="s">:</td><td>@if ($kolom === 'nama')<strong>{!! $t($d[$kunci][$kolom] ?? null) !!}</strong>@else{!! $t($d[$kunci][$kolom] ?? null) !!}@endif</td></tr>
            @endforeach
            <tr><td></td><td colspan="3">selaku {{ $peran }}, selanjutnya disebut <strong>{{ $sebutan }}</strong>.</td></tr>
        </table>
    @endforeach

    <p style="margin-top:8pt">PIHAK PERTAMA dan PIHAK KEDUA secara bersama-sama disebut <strong>PARA PIHAK</strong>. PARA PIHAK sepakat mengikatkan diri dalam perjanjian pemborongan pekerjaan dengan ketentuan sebagai berikut.</p>

    @foreach ($k->pasal as $p)
        <div class="pasal">Pasal {{ $loop->iteration }}<br>{{ $p['judul'] }}</div>
        {!! TeksDokumen::html($p['isi']) !!}
    @endforeach

    <table class="ttd">
        <tr><td colspan="2" style="padding-bottom:10pt">{!! $t($d['kota'] ?? null) !!}, {{ $k->tanggal->translatedFormat('j F Y') }}</td></tr>
        <tr><td><strong>PIHAK PERTAMA</strong><br>{{ ($d['pihak1']['perusahaan'] ?? '') ?: "\u{00A0}" }}</td><td><strong>PIHAK KEDUA</strong><br>{{ ($d['pihak2']['perusahaan'] ?? '') ?: "\u{00A0}" }}</td></tr>
        <tr><td class="ruang"><div class="meterai">Meterai<br>Rp10.000</div></td><td class="ruang"><div class="meterai">Meterai<br>Rp10.000</div></td></tr>
        <tr>
            @foreach (['pihak1', 'pihak2'] as $kunci)<td><strong><u>{!! $t($d[$kunci]['nama'] ?? null) !!}</u></strong><br>{{ $d[$kunci]['jabatan'] ?? '' }}</td>@endforeach
        </tr>
    </table>
</div>

@if ($rab)
    <div class="kertas lampiran">
        <h2>Lampiran {{ ++$noLampiran }}<br>{{ $rab['harga'] ? 'Rencana Anggaran Biaya' : 'Daftar Uraian dan Volume Pekerjaan' }}</h2>
        <p class="ket">Perjanjian Nomor {{ $k->nomor }}</p>
        <table class="rinci">
            <tr><th style="width:22pt">No</th><th>Uraian pekerjaan</th><th style="width:52pt">Volume</th><th style="width:38pt">Satuan</th>@if ($rab['harga'])<th style="width:72pt">Harga satuan (Rp)</th><th style="width:78pt">Jumlah (Rp)</th>@endif</tr>
            @foreach ($rab['grup'] as $g)
                <tr class="grup"><td class="tengah">{{ chr(65 + $loop->index % 26) }}</td><td colspan="{{ $rab['harga'] ? 4 : 3 }}">{{ $g['label'] }}</td>@if ($rab['harga'])<td class="r">{{ Rupiah::format($g['total'], false) }}</td>@endif</tr>
                @foreach ($g['item'] as $i)
                    <tr><td class="tengah">{{ $loop->iteration }}</td><td>{{ $i['uraian'] }}@if ($i['lokasi'] && $i['lokasi'] !== 'Umum')<br><span style="color:#555;font-size:8pt">{{ $i['lokasi'] }}</span>@endif</td><td class="r">{{ $angka($i['volume']) }}</td><td class="tengah">{{ $i['satuan'] }}</td>@if ($rab['harga'])<td class="r">{{ Rupiah::format($i['harga'], false) }}</td><td class="r">{{ Rupiah::format($i['total'], false) }}</td>@endif</tr>
                @endforeach
            @endforeach
            @if ($rab['harga'])<tr class="grup"><td colspan="5" class="r">Jumlah</td><td class="r">{{ Rupiah::format($rab['total'], false) }}</td></tr>@endif
        </table>
    </div>
@endif

@if ($gambar)
    <div class="kertas lampiran">
        <h2>Lampiran {{ ++$noLampiran }}<br>Daftar Gambar Kerja (Shop Drawing)</h2>
        <p class="ket">Perjanjian Nomor {{ $k->nomor }}</p>
        <table class="rinci">
            <tr><th style="width:22pt">No</th><th style="width:80pt">Nomor gambar</th><th>Judul</th><th style="width:90pt">Disiplin</th><th style="width:40pt">Revisi</th><th style="width:44pt">Skala</th></tr>
            @foreach ($gambar as $g)<tr><td class="tengah">{{ $loop->iteration }}</td><td>{{ $g['nomor'] }}</td><td>{{ $g['judul'] }}</td><td>{{ $g['disiplin'] }}</td><td class="tengah">{{ $g['revisi'] }}</td><td class="tengah">{{ $g['skala'] }}</td></tr>@endforeach
        </table>
    </div>
@endif
</body>
</html>
