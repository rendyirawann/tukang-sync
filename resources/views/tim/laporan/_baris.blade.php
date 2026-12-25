{{-- Satu baris isian berulang. $jenis: tenaga|rincian|material|alat ; $i: indeks ; $b: isi lama --}}
@php
    $n = ['tenaga' => 'tenaga_kerja', 'rincian' => 'rincian_pekerjaan', 'material' => 'material', 'alat' => 'alat'][$jenis]."[$i]";
    $kolom = ['tenaga' => '1fr 130px 40px', 'rincian' => '1.2fr 1.3fr 110px 100px 40px', 'material' => '1.5fr 110px 100px 1.2fr 40px', 'alat' => '1fr 110px 170px 40px'][$jenis];
@endphp
<div class="baris-ulang__satu" style="--kolom:{{ $kolom }}">
    @if ($jenis === 'tenaga')
        <input name="{{ $n }}[jabatan]" value="{{ $b['jabatan'] ?? '' }}" class="form-control lebar" list="daftarJabatan" maxlength="60" placeholder="Jabatan, mis. Tukang batu" aria-label="Jabatan">
        <input type="number" min="0" max="5000" inputmode="numeric" name="{{ $n }}[jumlah]" value="{{ $b['jumlah'] ?? '' }}" class="form-control" placeholder="Orang" aria-label="Jumlah orang" data-jumlah>
    @elseif ($jenis === 'rincian')
        <select name="{{ $n }}[pekerjaan_id]" class="form-select lebar" aria-label="Item RAB" data-item-rab>
            <option value="">Di luar RAB / ketik sendiri</option>
            @foreach ($pekerjaan as $p)<option value="{{ $p->id }}" data-satuan="{{ $p->satuanSimbol() }}" @selected((int) ($b['pekerjaan_id'] ?? 0) === $p->id)>{{ $p->nama }}{{ $p->lokasiLabel() ? ' · '.$p->lokasiLabel() : '' }}</option>@endforeach
        </select>
        <input name="{{ $n }}[uraian]" value="{{ $b['uraian'] ?? '' }}" class="form-control lebar" maxlength="255" placeholder="Uraian yang dikerjakan" aria-label="Uraian pekerjaan">
        <input type="number" step="any" min="0" inputmode="decimal" name="{{ $n }}[volume]" value="{{ $b['volume'] ?? '' }}" class="form-control" placeholder="Volume" aria-label="Volume">
        <input name="{{ $n }}[satuan]" value="{{ $b['satuan'] ?? '' }}" class="form-control" maxlength="20" placeholder="Satuan" aria-label="Satuan" data-satuan-baris>
    @elseif ($jenis === 'material')
        <input name="{{ $n }}[nama]" value="{{ $b['nama'] ?? '' }}" class="form-control lebar" maxlength="150" placeholder="Nama material" aria-label="Nama material">
        <input type="number" step="any" min="0" inputmode="decimal" name="{{ $n }}[qty]" value="{{ $b['qty'] ?? '' }}" class="form-control" placeholder="Jumlah" aria-label="Jumlah">
        <input name="{{ $n }}[satuan]" value="{{ $b['satuan'] ?? '' }}" class="form-control" maxlength="20" placeholder="Satuan" aria-label="Satuan">
        <input name="{{ $n }}[keterangan]" value="{{ $b['keterangan'] ?? '' }}" class="form-control lebar" maxlength="150" placeholder="Pemasok / catatan" aria-label="Keterangan material">
    @else
        <input name="{{ $n }}[nama]" value="{{ $b['nama'] ?? '' }}" class="form-control lebar" maxlength="120" placeholder="Nama alat, mis. Molen" aria-label="Nama alat">
        <input type="number" min="0" max="1000" inputmode="numeric" name="{{ $n }}[jumlah]" value="{{ $b['jumlah'] ?? '' }}" class="form-control" placeholder="Unit" aria-label="Jumlah unit">
        <select name="{{ $n }}[kondisi]" class="form-select" aria-label="Kondisi alat">
            @foreach (\App\Models\LogHarian::KONDISI_ALAT as $k => $v)<option value="{{ $k }}" @selected(($b['kondisi'] ?? 'baik') === $k)>{{ $v }}</option>@endforeach
        </select>
    @endif
    <button type="button" class="baris-ulang__hapus" data-hapus-baris aria-label="Hapus baris ini"><i class="ki-outline ki-trash" aria-hidden="true"></i></button>
</div>
