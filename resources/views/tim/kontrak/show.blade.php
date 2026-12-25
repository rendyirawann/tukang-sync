@extends('tim.layout.app')
@section('title', $kontrak->isFinal() ? 'Kontrak' : 'Draft Kontrak')

@php
    use App\Services\Kontrak\PenyusunKontrak;
    use App\Support\Rupiah;

    // Setelah gagal validasi, isi editor kembali ke ketikan pengguna.
    $v = fn (string $k, $bawaan = null) => old($k, $bawaan);
    $dv = fn (string $k) => old("data.$k", data_get($d, $k));
    $pasal = array_values(old('pasal', $kontrak->pasal));
    $termin = array_values(old('data.termin', $d['termin'] ?? []));
    $ringkas = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
@endphp

@section('content')
<div class="kepala">
    <div class="min-w-0">
        <a href="{{ $kontrak->kegiatan ? route('tim.proyek.show', [$tim->slug, $kontrak->kegiatan, 'tab' => 'kontrak']) : route('tim.kontrak.index', $tim->slug) }}" class="kepala__kembali"><i class="ki-outline ki-arrow-left" aria-hidden="true"></i>{{ $kontrak->kegiatan?->nama ?? 'Semua kontrak' }}</a>
        <h1 class="kepala__judul">{{ $kontrak->nomor }} <span class="badge badge-light-{{ $kontrak->status->warna() }} align-middle">{{ $kontrak->status->label() }}</span></h1>
        <div class="kepala__sub">{{ $kontrak->isFinal() ? 'Difinalkan '.$kontrak->difinalkan_pada?->translatedFormat('j F Y, H:i').' dan terkunci' : 'Perubahan data langsung memperbarui pasal yang belum Anda edit' }}</div>
    </div>
    <div class="kepala__aksi">
        <a href="{{ route('tim.kontrak.pdf', [$tim->slug, $kontrak]) }}" target="_blank" rel="noopener" class="btn btn-garis" data-butuh-simpan><i class="ki-outline ki-eye" aria-hidden="true"></i>Lihat PDF</a>
        <a href="{{ route('tim.kontrak.pdf', [$tim->slug, $kontrak, 'unduh' => 1]) }}" class="btn btn-garis" data-unduh data-butuh-simpan><i class="ki-outline ki-file-down" aria-hidden="true"></i>Unduh PDF</a>
        @if ($bolehUbah)
            <form method="POST" action="{{ route('tim.kontrak.status', [$tim->slug, $kontrak]) }}" data-butuh-simpan data-confirm="Finalkan kontrak ini? Isinya dikunci dan tanda DRAFT di PDF hilang. Anda masih bisa membukanya kembali." data-confirm-ya="Ya, finalkan">@csrf @method('PATCH')<input type="hidden" name="final" value="1"><button class="btn btn-gold"><i class="ki-outline ki-verify" aria-hidden="true"></i>Finalkan</button></form>
            <button class="btn btn-primary" form="formKontrak"><i class="ki-outline ki-check" aria-hidden="true"></i>Simpan</button>
        @elseif ($kontrak->isFinal() && ! $tim->hanyaBaca())
            <form method="POST" action="{{ route('tim.kontrak.status', [$tim->slug, $kontrak]) }}" data-confirm="Buka kembali kontrak ini sebagai draft? Tanda DRAFT akan muncul lagi di PDF." data-confirm-ya="Ya, buka kembali">@csrf @method('PATCH')<input type="hidden" name="final" value="0"><button class="btn btn-garis">Buka kembali</button></form>
        @endif
    </div>
</div>

@if ($bolehUbah)
    <div class="kontrak__ganti" role="group" aria-label="Tampilan editor">
        <button type="button" class="aktif" data-tampilan="edit">Isi kontrak</button>
        <button type="button" data-tampilan="lihat">Pratinjau</button>
    </div>
@endif

<div class="kontrak {{ $bolehUbah ? '' : 'kontrak--baca' }}" id="kontrak" data-tampil="{{ $bolehUbah ? 'edit' : 'lihat' }}">
    @if ($bolehUbah)
    <div class="kontrak__edit">
        <div class="alert alert-warning mb-6 {{ $kurang ? '' : 'd-none' }}" id="kurang">
            <div class="fw-bold mb-1">Lengkapi sebelum difinalkan:</div><ul class="mb-0 ps-5" id="daftarKurang">@foreach ($kurang as $x)<li>{{ $x }}</li>@endforeach</ul>
        </div>

        <form method="POST" action="{{ route('tim.kontrak.update', [$tim->slug, $kontrak]) }}" id="formKontrak" data-pratinjau="{{ route('tim.kontrak.pratinjau', [$tim->slug, $kontrak]) }}">
            @csrf @method('PUT')

            <section class="card bagian"><div class="card-body">
                <div class="bagian__kepala"><h2 class="bagian__judul">Dokumen</h2></div>
                <div class="row g-5">
                    <div class="col-12"><label class="form-label required" for="judul">Judul</label><input id="judul" name="judul" value="{{ $v('judul', $kontrak->judul) }}" class="form-control" required maxlength="200"></div>
                    <div class="col-md-6"><label class="form-label required" for="nomor">Nomor kontrak</label><input id="nomor" name="nomor" value="{{ $v('nomor', $kontrak->nomor) }}" class="form-control" required maxlength="80"></div>
                    <div class="col-md-6"><label class="form-label required" for="tanggal">Tanggal</label><input type="date" id="tanggal" name="tanggal" value="{{ $v('tanggal', $kontrak->tanggal->toDateString()) }}" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label" for="kota">Kota penandatanganan</label><input id="kota" name="data[kota]" value="{{ $dv('kota') }}" class="form-control" maxlength="80"></div>
                    <div class="col-md-6"><label class="form-label" for="pengadilan">Penyelesaian sengketa di</label><input id="pengadilan" name="data[pengadilan]" value="{{ $dv('pengadilan') }}" class="form-control" maxlength="150" placeholder="Pengadilan Negeri …"></div>
                </div>
            </div></section>

            @foreach ([['pihak1', 'Pihak pertama (pemberi tugas)'], ['pihak2', 'Pihak kedua (pelaksana)']] as [$pihak, $judulPihak])
                <section class="card bagian"><div class="card-body">
                    <div class="bagian__kepala"><h2 class="bagian__judul">{{ $judulPihak }}</h2></div>
                    <div class="row g-5">
                        @foreach (['nama' => ['Nama', 6], 'jabatan' => ['Jabatan', 6], 'perusahaan' => ['Perusahaan / instansi', 6], 'identitas' => ['NIK / NPWP', 6], 'telepon' => ['Telepon', 6], 'alamat' => ['Alamat', 12], 'rekening' => ['Rekening pembayaran', 12]] as $kolom => [$label, $lebar])
                            @continue($kolom === 'rekening' && $pihak === 'pihak1')
                            <div class="col-md-{{ $lebar }}"><label class="form-label" for="{{ $pihak.$kolom }}">{{ $label }}</label><input id="{{ $pihak.$kolom }}" name="data[{{ $pihak }}][{{ $kolom }}]" value="{{ $dv("$pihak.$kolom") }}" class="form-control" maxlength="255" @if ($kolom === 'rekening') placeholder="Bank, nomor, atas nama" @endif></div>
                        @endforeach
                    </div>
                </div></section>
            @endforeach

            <section class="card bagian"><div class="card-body">
                <div class="bagian__kepala"><h2 class="bagian__judul">Pekerjaan &amp; nilai</h2></div>
                <div class="row g-5">
                    <div class="col-12"><label class="form-label" for="pekerjaan">Nama pekerjaan</label><input id="pekerjaan" name="data[pekerjaan]" value="{{ $dv('pekerjaan') }}" class="form-control" maxlength="255"></div>
                    <div class="col-12"><label class="form-label" for="lokasi">Lokasi</label><input id="lokasi" name="data[lokasi]" value="{{ $dv('lokasi') }}" class="form-control" maxlength="255"></div>
                    <div class="col-md-6"><label class="form-label required" for="nilai">Nilai kontrak (Rp)</label><input id="nilai" name="nilai" value="{{ $v('nilai', $kontrak->nilai) }}" class="form-control" required data-rupiah></div>
                    <div class="col-md-6"><label class="form-label required" for="ppn">PPN</label><select id="ppn" name="data[ppn]" class="form-select">@foreach (PenyusunKontrak::PPN as $k => $l)<option value="{{ $k }}" @selected($dv('ppn') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label required" for="jenis">Jenis kontrak</label><select id="jenis" name="jenis" class="form-select">@foreach ($jenis as $k => $l)<option value="{{ $k }}" @selected($v('jenis', $kontrak->jenis->value) === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label required" for="lampiranRab">Lampiran RAB</label><select id="lampiranRab" name="data[lampiran_rab]" class="form-select">@foreach (PenyusunKontrak::LAMPIRAN_RAB as $k => $l)<option value="{{ $k }}" @selected($dv('lampiran_rab') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-12 d-none" id="ingatRab"><div class="alert alert-warning mb-0">Total RAB di aplikasi {{ Rupiah::format($totalRab) }}, berbeda dari nilai kontrak. Melampirkan harga akan memperlihatkan selisihnya kepada klien.</div></div>
                    <div class="col-12"><label class="form-check"><input type="hidden" name="data[lampiran_gambar]" value="0"><input class="form-check-input" type="checkbox" name="data[lampiran_gambar]" value="1" @checked($dv('lampiran_gambar'))> <span class="form-check-label">Lampirkan daftar shop drawing yang sudah disetujui</span></label></div>
                </div>
            </div></section>

            <section class="card bagian"><div class="card-body">
                <div class="bagian__kepala"><h2 class="bagian__judul">Jadwal &amp; pembayaran</h2><span class="fw-bold angka">Termin <span id="totalTermin">0</span>%</span></div>
                <div class="row g-5 mb-6">
                    <div class="col-6"><label class="form-label" for="mulai">Mulai</label><input type="date" id="mulai" name="data[mulai]" value="{{ $dv('mulai') }}" class="form-control"></div>
                    <div class="col-6"><label class="form-label" for="selesai">Selesai</label><input type="date" id="selesai" name="data[selesai]" value="{{ $dv('selesai') }}" class="form-control"></div>
                </div>
                <div class="form-label">Termin pembayaran</div>
                <div data-ulang="termin" id="wadahTermin">
                    <div class="baris-ulang" data-ulang-isi>
                        @foreach ($termin as $i => $t)
                            <div class="baris-ulang__satu" style="--kolom:1fr 90px 1.6fr 40px">
                                <input name="data[termin][{{ $i }}][nama]" value="{{ $t['nama'] ?? '' }}" class="form-control" maxlength="80" aria-label="Nama termin">
                                <input type="number" step="any" min="0" max="100" inputmode="decimal" name="data[termin][{{ $i }}][persen]" value="{{ isset($t['persen']) ? $ringkas($t['persen']) : '' }}" class="form-control" aria-label="Persen" data-persen>
                                <input name="data[termin][{{ $i }}][syarat]" value="{{ $t['syarat'] ?? '' }}" class="form-control lebar" maxlength="255" aria-label="Syarat pembayaran">
                                <button type="button" class="baris-ulang__hapus" data-hapus-baris aria-label="Hapus termin ini"><i class="ki-outline ki-trash" aria-hidden="true"></i></button>
                            </div>
                        @endforeach
                    </div>
                    <template>
                        <div class="baris-ulang__satu" style="--kolom:1fr 90px 1.6fr 40px">
                            <input name="data[termin][__i__][nama]" class="form-control" maxlength="80" placeholder="Termin" aria-label="Nama termin">
                            <input type="number" step="any" min="0" max="100" inputmode="decimal" name="data[termin][__i__][persen]" class="form-control" placeholder="%" aria-label="Persen" data-persen>
                            <input name="data[termin][__i__][syarat]" class="form-control lebar" maxlength="255" placeholder="Syarat, mis. setelah progres 50%" aria-label="Syarat pembayaran">
                            <button type="button" class="baris-ulang__hapus" data-hapus-baris aria-label="Hapus termin ini"><i class="ki-outline ki-trash" aria-hidden="true"></i></button>
                        </div>
                    </template>
                </div>
                <x-tombol jenis="tambah" teks="Tambah termin" data-tambah-baris="termin" class="mt-4 mb-6" />
                <div class="row g-5">
                    <div class="col-md-4"><label class="form-label" for="pelihara">Masa pemeliharaan</label><div class="input-group"><input type="number" id="pelihara" min="0" max="3650" name="data[pemeliharaan_hari]" value="{{ $dv('pemeliharaan_hari') }}" class="form-control"><span class="input-group-text">hari</span></div></div>
                    <div class="col-6 col-md-4"><label class="form-label" for="denda">Denda per hari</label><div class="input-group"><input type="number" step="any" id="denda" min="0" name="data[denda_permil]" value="{{ $dv('denda_permil') }}" class="form-control"><span class="input-group-text">‰</span></div></div>
                    <div class="col-6 col-md-4"><label class="form-label" for="dendaMaks">Denda maksimal</label><div class="input-group"><input type="number" step="any" id="dendaMaks" min="0" max="100" name="data[denda_maks]" value="{{ $dv('denda_maks') }}" class="form-control"><span class="input-group-text">%</span></div></div>
                </div>
            </div></section>

            <section class="card bagian"><div class="card-body">
                <div class="bagian__kepala"><div><h2 class="bagian__judul">Pasal-pasal</h2><p class="bagian__ket">Buka pasal untuk mengeditnya. Pasal yang sudah Anda edit tidak ditimpa lagi.</p></div></div>
                <div id="daftarPasal">@foreach ($pasal as $i => $p)@include('tim.kontrak._pasal', ['i' => $i, 'p' => $p])@endforeach</div>
                <template id="cetakPasal">@include('tim.kontrak._pasal', ['i' => '__i__', 'p' => []])</template>
                <x-tombol jenis="tambah" teks="Tambah pasal" id="tambahPasal" class="mt-4" />
            </div></section>
        </form>

        <div class="card bagian"><div class="card-body d-flex flex-wrap gap-4 align-items-center justify-content-between">
            <div class="text-muted fs-7" style="max-width:420px">Naskah ini templat umum. Minta ahli hukum memeriksanya untuk pekerjaan bernilai besar.</div>
            <div class="aksi-jejer">
                <form method="POST" action="{{ route('tim.kontrak.susun-ulang', [$tim->slug, $kontrak]) }}" data-confirm="Kembalikan semua pasal ke susunan otomatis? Suntingan dan pasal tambahan Anda hilang." data-confirm-ya="Ya, susun ulang">@csrf<button class="tombol-aksi tombol-aksi--ubah">Susun ulang semua pasal</button></form>
                <x-hapus :aksi="route('tim.kontrak.destroy', [$tim->slug, $kontrak])" tanya="Hapus draft kontrak ini?" teks="Hapus draft" />
            </div>
        </div></div>
    </div>
    @endif

    <div class="kontrak__lihat">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fw-bold">Pratinjau</span><span class="status-simpan" id="statusLihat" role="status"></span>
        </div>
        <div class="kertas-bingkai" id="bingkai"><div id="tatakan" style="overflow:hidden"><iframe id="kertas" title="Pratinjau kontrak" sandbox="allow-same-origin" srcdoc="{{ $dokumen }}"></iframe></div></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';
    var kertas = document.getElementById('kertas'), bingkai = document.getElementById('bingkai'), tatakan = document.getElementById('tatakan');
    var LEBAR = 822; // 210mm + tepi

    // Kertas A4 dikecilkan agar muat selebar panel, seperti di pembaca PDF.
    function paskan() {
        var dok = kertas.contentDocument;
        if (!dok || !dok.body || !bingkai.clientWidth) { return; }
        var skala = Math.min(1.15, bingkai.clientWidth / LEBAR);
        kertas.style.width = LEBAR + 'px';
        var tinggi = dok.body.scrollHeight;
        kertas.style.height = tinggi + 'px';
        kertas.style.transform = 'scale(' + skala + ')';
        tatakan.style.height = Math.ceil(tinggi * skala) + 'px';
    }
    kertas.addEventListener('load', paskan);
    new ResizeObserver(paskan).observe(bingkai);
    paskan();

    var form = document.getElementById('formKontrak');
    if (!form) { return; }

    var status = document.getElementById('statusLihat'), daftar = document.getElementById('daftarPasal');
    var berubah = {{ $errors->any() ? 'true' : 'false' }}, mengirim = false, jeda, ke = 0;

    // --- Urutan pasal: nama isian mengikuti urutan di layar ---
    function urutkan() {
        daftar.querySelectorAll('[data-pasal]').forEach(function (p, i) {
            p.querySelector('[data-nomor]').textContent = i + 1;
            p.querySelectorAll('[name^="pasal["]').forEach(function (el) { el.name = el.name.replace(/^pasal\[[^\]]*\]/, 'pasal[' + i + ']'); });
        });
    }
    function tandaiManual(p, manual) {
        p.querySelector('[data-otomatis]').value = manual ? 0 : 1;
        var punyaBawaan = !!p.querySelector('[name$="[kunci]"]').value;
        p.querySelector('[data-tanda-edit]').classList.toggle('d-none', !manual || !punyaBawaan);
        p.querySelector('[data-kembalikan]').classList.toggle('d-none', !manual || !punyaBawaan);
    }
    function hitung() {
        var n = 0;
        document.querySelectorAll('#wadahTermin [data-ulang-isi] [data-persen]').forEach(function (x) { n += parseFloat(x.value) || 0; });
        n = Math.round(n * 100) / 100;
        var el = document.getElementById('totalTermin');
        el.textContent = n.toLocaleString('id-ID');
        el.parentElement.classList.toggle('text-danger', n !== 100);
        var nilai = parseInt(form.querySelector('[name="nilai"]').value, 10) || 0;
        document.getElementById('ingatRab').classList.toggle('d-none', !(document.getElementById('lampiranRab').value === 'harga' && nilai !== {{ $totalRab }}));
    }

    function perbarui() {
        var urutan = ++ke, isi = new FormData(form);
        isi.delete('_method'); // rute pratinjau memakai POST murni
        status.textContent = 'Memperbarui…';
        fetch(form.dataset.pratinjau, { method: 'POST', body: isi, headers: { Accept: 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (h) {
                if (urutan !== ke) { return; } // jawaban lama, sudah ada ketikan baru
                if (!h.ok) {
                    var galat = h.j.errors ? Object.values(h.j.errors)[0][0] : h.j.message;
                    status.textContent = galat || 'Pratinjau belum bisa diperbarui';
                    return;
                }
                var gulir = bingkai.scrollTop;
                kertas.addEventListener('load', function () { bingkai.scrollTop = gulir; }, { once: true });
                kertas.srcdoc = h.j.html;
                daftar.querySelectorAll('[data-pasal]').forEach(function (p, i) {
                    if (h.j.pasal[i] && h.j.pasal[i].otomatis) {
                        p.querySelector('[data-judul]').value = h.j.pasal[i].judul;
                        p.querySelector('[data-isi]').value = h.j.pasal[i].isi;
                        p.querySelector('[data-judul-pasal]').textContent = h.j.pasal[i].judul;
                    }
                });
                var ul = document.getElementById('daftarKurang');
                ul.innerHTML = '';
                h.j.kurang.forEach(function (x) { var li = document.createElement('li'); li.textContent = x; ul.appendChild(li); });
                document.getElementById('kurang').classList.toggle('d-none', !h.j.kurang.length);
                status.textContent = 'Belum disimpan';
            })
            .catch(function () { if (urutan === ke) { status.textContent = 'Pratinjau gagal dimuat, periksa koneksi'; } });
    }
    function ubah() {
        berubah = true;
        hitung();
        clearTimeout(jeda);
        jeda = setTimeout(perbarui, 600);
    }

    form.addEventListener('input', function (e) {
        var p = e.target.closest('[data-pasal]');
        if (p && e.target.matches('[data-judul], [data-isi]')) {
            tandaiManual(p, true);
            p.querySelector('[data-judul-pasal]').textContent = p.querySelector('[data-judul]').value || 'Pasal baru';
        }
        ubah();
    });
    form.addEventListener('change', ubah);

    daftar.addEventListener('click', function (e) {
        var t = e.target.closest('button'), p = e.target.closest('[data-pasal]');
        if (!t || !p) { return; }
        if (t.hasAttribute('data-buka-pasal')) { t.setAttribute('aria-expanded', p.classList.toggle('buka') ? 'true' : 'false'); return; }
        if (t.hasAttribute('data-naik') && p.previousElementSibling) { p.previousElementSibling.before(p); urutkan(); ubah(); }
        if (t.hasAttribute('data-turun') && p.nextElementSibling) { p.nextElementSibling.after(p); urutkan(); ubah(); }
        if (t.hasAttribute('data-kembalikan')) { tandaiManual(p, false); ubah(); }
        if (t.hasAttribute('data-buang')) {
            Tim.konfirmasi('Hapus pasal "' + p.querySelector('[data-judul-pasal]').textContent + '"?', { ya: 'Ya, hapus' }).then(function (ya) {
                if (ya) { p.remove(); urutkan(); ubah(); }
            });
        }
    });
    document.getElementById('tambahPasal').addEventListener('click', function () {
        var w = document.createElement('div');
        w.innerHTML = document.getElementById('cetakPasal').innerHTML.trim();
        var p = w.firstElementChild;
        p.classList.add('buka');
        daftar.appendChild(p);
        urutkan();
        p.querySelector('[data-judul]').focus();
        ubah();
    });

    // --- Jangan sampai suntingan hilang ---
    form.addEventListener('submit', function () { mengirim = true; });
    window.addEventListener('beforeunload', function (e) { if (berubah && !mengirim) { e.preventDefault(); } });
    document.querySelectorAll('[data-butuh-simpan]').forEach(function (el) {
        el.addEventListener(el.tagName === 'FORM' ? 'submit' : 'click', function (e) {
            if (!berubah) { return; }
            e.preventDefault();
            e.stopImmediatePropagation();
            toastr.warning('Simpan perubahan dulu supaya PDF memuat isi terbaru.');
        });
    });

    document.querySelectorAll('[data-tampilan]').forEach(function (t) {
        t.addEventListener('click', function () {
            document.getElementById('kontrak').dataset.tampil = t.dataset.tampilan;
            document.querySelectorAll('[data-tampilan]').forEach(function (x) { x.classList.toggle('aktif', x === t); });
            paskan();
        });
    });
    hitung();
})();
</script>
@endpush
