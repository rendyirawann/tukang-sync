{{-- Satu pasal di editor. $i: indeks; $p: [kunci, judul, isi, otomatis] --}}
@php $n = "pasal[$i]"; $oto = ! empty($p['otomatis']); @endphp
<div class="pasal" data-pasal>
    <div class="pasal__kepala">
        <button type="button" class="pasal__buka" data-buka-pasal aria-expanded="false"><span>Pasal <b data-nomor>{{ is_int($i) ? $i + 1 : '' }}</b></span> · <b data-judul-pasal>{{ $p['judul'] ?? 'Pasal baru' }}</b></button>
        <span class="badge badge-light-warning {{ $oto || empty($p['kunci']) ? 'd-none' : '' }}" data-tanda-edit>Diedit</span>
        <div class="pasal__alat">
            <button type="button" data-naik aria-label="Naikkan pasal"><i class="ki-outline ki-arrow-up" aria-hidden="true"></i></button>
            <button type="button" data-turun aria-label="Turunkan pasal"><i class="ki-outline ki-arrow-down" aria-hidden="true"></i></button>
            <button type="button" data-buang aria-label="Hapus pasal"><i class="ki-outline ki-trash" aria-hidden="true"></i></button>
        </div>
    </div>
    <div class="pasal__isi">
        <input type="hidden" name="{{ $n }}[kunci]" value="{{ $p['kunci'] ?? '' }}">
        <input type="hidden" name="{{ $n }}[otomatis]" value="{{ $oto ? 1 : 0 }}" data-otomatis>
        <label class="form-label">Judul pasal</label>
        <input name="{{ $n }}[judul]" value="{{ $p['judul'] ?? '' }}" class="form-control mb-4" maxlength="200" data-judul aria-label="Judul pasal">
        <label class="form-label">Isi pasal</label>
        <textarea name="{{ $n }}[isi]" rows="9" class="form-control" maxlength="20000" data-isi aria-label="Isi pasal">{{ $p['isi'] ?? '' }}</textarea>
        <div class="d-flex justify-content-between flex-wrap gap-3 mt-3">
            <span class="form-text">Awali baris dengan (1) untuk ayat, a. untuk butir, dan apit **teks** untuk tebal.</span>
            <button type="button" class="tombol-aksi tombol-aksi--ubah {{ $oto || empty($p['kunci']) ? 'd-none' : '' }}" data-kembalikan>Kembalikan otomatis</button>
        </div>
    </div>
</div>
