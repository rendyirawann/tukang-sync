/** Perilaku bersama panel tim. Tanpa kerangka; semua lewat atribut data-*. */
(function (w, d) {
    'use strict';

    var Tim = w.Tim = {};

    // --- Sidebar di layar kecil ------------------------------------------
    var sisi = d.getElementById('tpSide'), tirai = d.getElementById('tpTirai');
    function bukaTutup(buka) {
        if (!sisi) { return; }
        var b = buka === undefined ? !sisi.classList.contains('buka') : buka;
        sisi.classList.toggle('buka', b);
        tirai.classList.toggle('buka', b);
        d.body.style.overflow = b ? 'hidden' : '';
        d.querySelectorAll('[data-buka-menu]').forEach(function (t) { t.setAttribute('aria-expanded', b ? 'true' : 'false'); });
    }
    d.querySelectorAll('[data-buka-menu]').forEach(function (t) { t.addEventListener('click', function () { bukaTutup(); }); });
    if (tirai) { tirai.addEventListener('click', function () { bukaTutup(false); }); }
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape') { bukaTutup(false); } });

    // --- Menu di header: terbuka saat disorot, tetap bisa diklik -----------
    if (w.bootstrap && w.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        d.querySelectorAll('[data-sorot]').forEach(function (bungkus) {
            var tombol = bungkus.querySelector('[data-bs-toggle="dropdown"]'), turun = w.bootstrap.Dropdown.getOrCreateInstance(tombol), jeda;
            bungkus.addEventListener('mouseenter', function () {
                clearTimeout(jeda);
                d.querySelectorAll('.tp-top [data-bs-toggle="dropdown"]').forEach(function (lain) {
                    var x = lain !== tombol && w.bootstrap.Dropdown.getInstance(lain);
                    if (x) { x.hide(); }
                });
                turun.show();
            });
            bungkus.addEventListener('mouseleave', function () { jeda = setTimeout(function () { turun.hide(); }, 220); });
            // Tanpa ini klik pertama justru menutup menu yang baru terbuka oleh sorotan.
            tombol.addEventListener('click', function (e) { if (e.detail) { e.preventDefault(); e.stopImmediatePropagation(); turun.show(); } }, true);
        });
    }

    // --- Tema: terang, gelap, atau mengikuti sistem --------------------------
    var gelap = w.matchMedia('(prefers-color-scheme: dark)');
    function simpanan() { try { return localStorage.getItem('data-bs-theme') || 'light'; } catch (e) { return 'light'; } }
    function terapkanTema() {
        var mode = simpanan();
        d.documentElement.setAttribute('data-bs-theme', mode === 'dark' || (mode === 'system' && gelap.matches) ? 'dark' : 'light');
        d.querySelectorAll('[data-tema]').forEach(function (t) { t.setAttribute('aria-pressed', t.dataset.tema === mode ? 'true' : 'false'); });
    }
    d.querySelectorAll('[data-tema]').forEach(function (t) {
        t.addEventListener('click', function (e) {
            e.stopPropagation();
            try { localStorage.setItem('data-bs-theme', t.dataset.tema); } catch (x) { /* mode privat */ }
            terapkanTema();
        });
    });
    gelap.addEventListener('change', terapkanTema);
    terapkanTema();

    // --- Lonceng: dianggap terbaca begitu dibuka --------------------------------
    var lonceng = d.querySelector('[data-lonceng]');
    if (lonceng) {
        lonceng.addEventListener('shown.bs.dropdown', function () {
            var angka = lonceng.querySelector('.tp-bulat__angka');
            if (!angka) { return; }
            angka.remove();
            w.fetch(lonceng.dataset.lonceng, { method: 'POST', credentials: 'same-origin' }).catch(function () { /* dicoba lagi di halaman berikutnya */ });
        });
    }

    // --- Angka dasbor menghitung naik ----------------------------------------------
    if (!w.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        d.querySelectorAll('[data-hitung]').forEach(function (el) {
            var akhir = el.textContent, tujuan = parseFloat(el.dataset.hitung) || 0, desimal = (el.dataset.hitung.split('.')[1] || '').length;
            if (!tujuan) { return; }
            var mulai = null;
            function langkah(t) {
                mulai = mulai === null ? t : mulai;
                var p = Math.min(1, (t - mulai) / 900), n = tujuan * (1 - Math.pow(1 - p, 3));
                el.textContent = p === 1 ? akhir : (el.dataset.awalan || '') + n.toLocaleString('id-ID', { minimumFractionDigits: desimal, maximumFractionDigits: desimal }) + (el.dataset.akhiran || '');
                if (p < 1) { requestAnimationFrame(langkah); }
            }
            requestAnimationFrame(langkah);
        });
    }

    // Menu aktif di bagian bawah sidebar bisa tersembunyi di layar pendek.
    var menu = d.querySelector('.tp-side__menu'), kini = menu && menu.querySelector('.active, .aktif, [aria-current="page"]');
    if (kini) { menu.scrollTop += Math.max(0, kini.getBoundingClientRect().bottom - menu.getBoundingClientRect().bottom + 20); }

    // Tab yang aktif bisa berada di luar layar HP.
    var tab = d.querySelector('.tab-proyek .aktif');
    if (tab) { tab.parentElement.scrollLeft = tab.offsetLeft - 24; }

    // --- Isian rupiah: tampil 450.000.000, terkirim 450000000 --------------
    function format(v) { v = String(v).replace(/\D/g, '').replace(/^0+(?=\d)/, ''); return v.replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
    function pasangRupiah(el) {
        if (el.dataset.rupiahSiap) { return; }
        el.dataset.rupiahSiap = '1';
        var asli = d.createElement('input');
        asli.type = 'hidden';
        asli.name = el.name;
        asli.value = String(el.value).split('.')[0];
        el.removeAttribute('name');
        el.type = 'text';
        el.inputMode = 'numeric';
        el.autocomplete = 'off';
        el.value = format(asli.value);
        el.insertAdjacentElement('afterend', asli);
        el.addEventListener('input', function () {
            var dariKanan = el.value.length - (el.selectionStart || 0);
            el.value = format(el.value);
            asli.value = el.value.replace(/\./g, '');
            var pos = Math.max(0, el.value.length - dariKanan);
            try { el.setSelectionRange(pos, pos); } catch (e) { /* tipe input tanpa seleksi */ }
        });
    }
    Tim.isiRupiah = function (el, nilai) { el.value = format(nilai); el.dispatchEvent(new Event('input', { bubbles: true })); };

    // --- Baris berulang ------------------------------------------------------
    // <div data-ulang="alat"><div data-ulang-isi></div><template>…__i__…</template></div>
    var urut = 1000;
    Tim.tambahBaris = function (wadah) {
        var isi = wadah.querySelector('[data-ulang-isi]');
        var bungkus = d.createElement('div');
        bungkus.innerHTML = wadah.querySelector('template').innerHTML.replace(/__i__/g, String(urut++)).trim();
        var baris = bungkus.firstElementChild;
        isi.appendChild(baris);
        Tim.pasang(baris);
        return baris;
    };

    Tim.pasang = function (wadah) {
        wadah.querySelectorAll('input[data-rupiah]').forEach(pasangRupiah);
        w.PilihanCari.pasang(wadah);
    };

    // --- Konfirmasi ------------------------------------------------------------
    Tim.konfirmasi = function (teks, opsi) {
        opsi = opsi || {};
        if (!w.Swal) { return Promise.resolve(w.confirm(teks)); }
        return w.Swal.fire({
            text: teks, icon: opsi.ikon || 'warning', showCancelButton: true, buttonsStyling: false, reverseButtons: true,
            confirmButtonText: opsi.ya || 'Ya, lanjutkan', cancelButtonText: 'Batal',
            customClass: { confirmButton: 'btn ' + (opsi.kelas || 'btn-danger'), cancelButton: 'btn btn-light me-3' }
        }).then(function (r) { return r.isConfirmed; });
    };

    d.addEventListener('submit', function (e) {
        var f = e.target;
        if (e.defaultPrevented) { return; }
        if (f.dataset.confirm && !f.dataset.sudah) {
            e.preventDefault();
            var hapus = !!f.querySelector('[name="_method"][value="DELETE"]');
            Tim.konfirmasi(f.dataset.confirm, { ya: f.dataset.confirmYa || (hapus ? 'Ya, hapus' : 'Ya, lanjutkan'), kelas: hapus ? 'btn-danger' : 'btn-primary' })
                .then(function (ya) { if (ya) { f.dataset.sudah = '1'; f.requestSubmit(); delete f.dataset.sudah; } });
        }
    });

    d.addEventListener('change', function (e) {
        var f = e.target.closest('form[data-saring]');
        if (f && e.target.matches('select, input[type="date"]')) { f.requestSubmit(); }
    });

    d.addEventListener('click', function (e) {
        var t = e.target.closest('[data-tambah-baris], [data-hapus-baris], [data-copy], [data-lihat-sandi]');
        if (!t) { return; }
        if (t.dataset.tambahBaris !== undefined) {
            var baru = Tim.tambahBaris(d.querySelector('[data-ulang="' + t.dataset.tambahBaris + '"]'));
            var kolom = baru.querySelector('input, textarea');
            if (kolom && !baru.querySelector('select')) { kolom.focus(); }
        } else if (t.dataset.hapusBaris !== undefined) {
            var baris = t.closest('.baris-ulang__satu'), induk = baris.parentElement;
            baris.remove();
            induk.dispatchEvent(new Event('input', { bubbles: true }));
        } else if (t.dataset.copy !== undefined) {
            if (navigator.clipboard) { navigator.clipboard.writeText(t.dataset.copy); }
            if (w.toastr) { w.toastr.info('Disalin: ' + t.dataset.copy); }
        } else {
            var sandi = t.parentElement.querySelector('input'), lihat = sandi.type === 'password';
            sandi.type = lihat ? 'text' : 'password';
            t.setAttribute('aria-label', lihat ? 'Sembunyikan password' : 'Tampilkan password');
            t.firstElementChild.className = 'ki-outline ' + (lihat ? 'ki-eye-slash' : 'ki-eye');
        }
    });

    // --- Foto: diperkecil di HP sebelum dikirim -------------------------------
    // Foto kamera 4–8 MB menjadi ~300 KB, supaya enam foto tetap terkirim
    // lewat sinyal seadanya dan tidak melewati batas unggah server.
    function perkecil(berkas) {
        return new Promise(function (selesai) {
            var url = URL.createObjectURL(berkas), img = new Image();
            img.onload = function () {
                var skala = Math.min(1, 1600 / Math.max(img.naturalWidth, img.naturalHeight));
                var k = d.createElement('canvas');
                k.width = Math.round(img.naturalWidth * skala);
                k.height = Math.round(img.naturalHeight * skala);
                var ctx = k.getContext('2d');
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, k.width, k.height);
                ctx.drawImage(img, 0, 0, k.width, k.height);
                URL.revokeObjectURL(url);
                k.toBlob(function (b) {
                    selesai(b ? new File([b], berkas.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : berkas);
                }, 'image/jpeg', 0.82);
            };
            img.onerror = function () { URL.revokeObjectURL(url); selesai(null); };
            img.src = url;
        });
    }

    d.querySelectorAll('[data-foto]').forEach(function (wadah) {
        var input = wadah.querySelector('input[type="file"]'), jejer = wadah.querySelector('[data-foto-jejer]');
        var sisa = parseInt(wadah.dataset.foto, 10), daftar = [], form = wadah.closest('form');

        function tulis() {
            var dt = new DataTransfer();
            daftar.forEach(function (f) { dt.items.add(f); });
            input.files = dt.files;
            jejer.innerHTML = '';
            daftar.forEach(function (f, i) {
                var kotak = d.createElement('div'), img = d.createElement('img'), x = d.createElement('button');
                kotak.className = 'foto-jejer__satu';
                img.src = URL.createObjectURL(f);
                img.alt = 'Foto ' + (i + 1);
                x.type = 'button';
                x.textContent = '×';
                x.setAttribute('aria-label', 'Buang foto ' + (i + 1));
                x.onclick = function () { daftar.splice(i, 1); tulis(); };
                kotak.append(img, x);
                jejer.appendChild(kotak);
            });
        }

        input.addEventListener('change', function () {
            var baru = Array.from(input.files), tombol = form.querySelector('.kaki-form .btn-primary');
            if (daftar.length + baru.length > sisa) {
                w.toastr && w.toastr.warning('Paling banyak ' + sisa + ' foto lagi untuk laporan ini.');
                baru = baru.slice(0, Math.max(0, sisa - daftar.length));
            }
            if (tombol) { tombol.disabled = true; }
            Promise.all(baru.map(perkecil)).then(function (hasil) {
                var gagal = hasil.filter(function (f) { return !f; }).length;
                if (gagal) { w.toastr && w.toastr.error(gagal + ' foto tidak bisa dibaca. Gunakan JPG, PNG, atau WEBP.'); }
                daftar = daftar.concat(hasil.filter(Boolean));
                tulis();
            }).finally(function () { if (tombol) { tombol.disabled = false; } });
        });
    });

    // Nama berkas yang dipilih, dan seret-lepas, untuk unggahan tunggal.
    d.querySelectorAll('[data-unggah]').forEach(function (label) {
        var input = label.querySelector('input'), teks = label.querySelector('[data-unggah-nama]');
        input.addEventListener('change', function () { if (input.files[0]) { teks.textContent = input.files[0].name; } });
        ['dragover', 'dragleave', 'drop'].forEach(function (n) {
            label.addEventListener(n, function (e) {
                e.preventDefault();
                label.classList.toggle('seret', n === 'dragover');
                if (n === 'drop' && e.dataTransfer.files.length) { input.files = e.dataTransfer.files; input.dispatchEvent(new Event('change')); }
            });
        });
    });

    d.querySelectorAll('input[data-rupiah]').forEach(pasangRupiah);
})(window, document);
