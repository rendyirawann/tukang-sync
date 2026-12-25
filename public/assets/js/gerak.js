/**
 * Preloader, pengunci klik saat memproses, dan garis perpindahan halaman.
 *
 *   Gerak.kunci('Mengunggah…', true)   tahan seluruh layar (true = langsung tampak)
 *   Gerak.buka()                       lepaskan
 *   Gerak.tombol(el, true|false)       putaran di satu tombol
 *
 * Otomatis: setiap formulir yang mengubah data terkunci begitu dikirim.
 *   data-loader="Pesan"    tampilkan layar pemuat sejak awal (login, unggah)
 *   data-tanpa-loader      lewati (tautan unduhan, formulir AJAX sendiri)
 *   data-unduh             tautan unduhan: berputar di tombol sampai berkas siap
 */
(function (w, d) {
    'use strict';

    var muat = d.getElementById('muat'), garis = d.getElementById('muatGaris');
    var teks = muat && muat.querySelector('.muat__teks');
    var terkunci = false, pewaktu = [];

    function nanti(f, ms) { pewaktu.push(setTimeout(f, ms)); }

    function buka() {
        pewaktu.forEach(clearTimeout);
        pewaktu = [];
        terkunci = false;
        d.body.removeAttribute('aria-busy');
        if (garis) { garis.classList.remove('jalan'); }
        if (muat) { muat.hidden = true; }
        d.querySelectorAll('.sedang-proses').forEach(function (t) { tombol(t, false); });
    }

    function kunci(pesan, segera) {
        if (!muat) { return; }
        pewaktu.forEach(clearTimeout);
        pewaktu = [];
        terkunci = true;
        teks.textContent = pesan || 'Sedang diproses…';
        muat.className = 'muat muat--jaga';
        muat.hidden = false;
        d.body.setAttribute('aria-busy', 'true');
        // Proses singkat cukup berputar di tombol; layar menyusul bila lama.
        nanti(function () { muat.classList.add('tampak'); }, segera ? 20 : 700);
        nanti(function () { teks.textContent = 'Masih diproses, koneksi Anda mungkin lambat. Jangan tutup halaman ini.'; }, 15000);
    }

    function tombol(el, sibuk) {
        if (!el) { return; }
        el.classList.toggle('sedang-proses', sibuk);
        if (sibuk) { el.setAttribute('aria-busy', 'true'); } else { el.removeAttribute('aria-busy'); }
    }

    w.Gerak = { kunci: kunci, buka: buka, tombol: tombol };

    // --- Pembuka -----------------------------------------------------------
    if (muat && !muat.hidden) {
        try { sessionStorage.setItem('sudah-buka', '1'); } catch (e) { /* mode privat */ }
        // Cukup lama untuk terbaca sebagai pembuka, tidak sampai terasa menunggu.
        setTimeout(function () {
            if (terkunci) { return; }
            muat.classList.add('pergi');
            setTimeout(function () { if (!terkunci) { muat.hidden = true; muat.classList.remove('pergi'); } }, 360);
        }, Math.max(0, 900 - performance.now()));
    }

    // --- Papan ketik ikut tertahan ---------------------------------------------
    d.addEventListener('keydown', function (e) {
        if (terkunci && e.key !== 'F5' && !e.ctrlKey && !e.metaKey) { e.preventDefault(); e.stopPropagation(); }
    }, true);

    // --- Formulir ------------------------------------------------------------------
    d.addEventListener('submit', function (e) {
        var f = e.target;
        // Ditunda sesaat: penangan lain (konfirmasi hapus, AJAX) berhak membatalkan dulu.
        if (terkunci) { e.preventDefault(); return; }
        setTimeout(function () {
            if (e.defaultPrevented || f.target === '_blank' || f.hasAttribute('data-tanpa-loader')) { return; }
            if ((f.getAttribute('method') || 'get').toLowerCase() === 'get') { pindah(); return; }
            if (f.hasAttribute('data-pembuka')) { try { sessionStorage.removeItem('sudah-buka'); } catch (x) { /* mode privat */ } }
            tombol(e.submitter || f.querySelector('button:not([type="button"]), [type="submit"]'), true);
            kunci(f.dataset.loader, f.hasAttribute('data-loader'));
        }, 0);
    });

    // --- Perpindahan halaman ----------------------------------------------------------
    function pindah() {
        if (garis) { garis.classList.remove('jalan'); void garis.offsetWidth; garis.classList.add('jalan'); }
        // Tautan yang ternyata mengunduh berkas tidak pernah meninggalkan halaman.
        setTimeout(function () { if (garis) { garis.classList.remove('jalan'); } }, 9000);
    }

    d.addEventListener('click', function (e) {
        var a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || a.target || a.hasAttribute('download')) { return; }
        if (a.hasAttribute('data-unduh')) { e.preventDefault(); unduh(a); return; }
        if (a.hasAttribute('data-tanpa-loader') || a.origin !== location.origin) { return; }
        if (a.getAttribute('href').charAt(0) === '#' || (a.hash && a.pathname === location.pathname && a.search === location.search)) { return; }
        pindah();
    });

    /** Mengunduh lewat fetch supaya tombolnya tahu kapan berkas selesai dibuat. */
    function unduh(a) {
        if (a.classList.contains('sedang-proses')) { return; }
        tombol(a, true);
        // Pengalihan tidak diikuti di sini: pesannya hanya tampil sekali, jadi
        // harus dibuka oleh halaman, bukan habis terbaca oleh fetch.
        fetch(a.href, { credentials: 'same-origin', redirect: 'manual' }).then(function (r) {
            var sifat = r.headers.get('Content-Disposition') || '';
            if (!r.ok || sifat.indexOf('attachment') < 0) { location.href = a.href; return null; }
            return r.blob().then(function (b) {
                var nama = /filename="?([^";]+)"?/.exec(sifat), t = d.createElement('a');
                t.href = URL.createObjectURL(b);
                t.download = nama ? nama[1] : 'berkas';
                t.setAttribute('data-tanpa-loader', '');
                d.body.appendChild(t);
                t.click();
                t.remove();
                setTimeout(function () { URL.revokeObjectURL(t.href); }, 10000);
            });
        }).catch(function () {
            if (w.toastr) { w.toastr.error('Berkas gagal diunduh. Periksa koneksi lalu coba lagi.'); }
        }).finally(function () { tombol(a, false); });
    }

    // Kembali lewat tombol "back": halaman tersimpan masih dalam keadaan terkunci.
    w.addEventListener('pageshow', function (e) { if (e.persisted) { buka(); } });

    // --- AJAX jQuery yang mengubah data (panel superadmin) -------------------------------
    if (w.jQuery) {
        var berjalan = 0;
        w.jQuery(d).ajaxSend(function (_e, _x, o) {
            if (/^(POST|PUT|PATCH|DELETE)$/i.test(o.type) && !o.tanpaLoader) { o._dikunci = true; if (berjalan++ === 0) { kunci(); } }
        }).ajaxComplete(function (_e, _x, o) {
            if (o._dikunci && --berjalan === 0) { buka(); }
        });
    }
})(window, document);
