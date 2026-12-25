/**
 * Memberi kolom pencarian pada setiap <select> memakai Select2 bawaan tema.
 *
 *   PilihanCari.pasang(wadah)   setelah menambah <select> lewat JavaScript
 *   PilihanCari.segarkan(sel)   setelah mengubah value/opsi lewat JavaScript
 *
 * Lewati satu select dengan atribut data-tanpa-cari.
 */
(function (w, $) {
    'use strict';

    w.PilihanCari = { pasang: function () {}, segarkan: function () {} };
    if (!$ || !$.fn || !$.fn.select2) { return; }

    var LEWATI = '[data-tanpa-cari], [data-control="select2"], [data-kt-select2], .select2-hidden-accessible, .dataTables_length select, .dt-length select, .ql-toolbar select, .flatpickr-calendar select, .swal2-select';

    // Skrip panel tim memakai addEventListener, yang tidak menerima event
    // buatan jQuery. Panel superadmin memakai .on('change') dan tidak butuh ini.
    var native = document.documentElement.hasAttribute('data-pilihan-native');

    var bahasa = {
        noResults: function () { return 'Tidak ada yang cocok'; },
        searching: function () { return 'Mencari…'; },
        loadingMore: function () { return 'Memuat lagi…'; },
        errorLoading: function () { return 'Gagal memuat pilihan'; }
    };

    /** Semua kata harus ada, urutan bebas: "lt 2 kolom" menemukan "Kolom K1 Lantai 2". */
    function cocok(params, data) {
        if (data.element && data.element.hidden) { return null; }
        var cari = (params.term || '').trim().toLowerCase();
        if (!cari) { return data; }
        if (data.children) {
            var anak = data.children.filter(function (a) { return cocok(params, a); });
            return anak.length ? $.extend({}, data, { children: anak }) : null;
        }
        var teks = (data.text || '').toLowerCase();
        return cari.split(/\s+/).every(function (k) { return teks.indexOf(k) >= 0; }) ? data : null;
    }

    function pasangSatu(el) {
        if (el.matches(LEWATI) || el.closest('template')) { return; }
        var $el = $(el), modal = el.closest('.modal-content');

        $el.select2({
            theme: 'cari',
            width: '100%',
            minimumResultsForSearch: 0,
            language: bahasa,
            matcher: cocok,
            dropdownParent: modal ? $(modal) : $(document.body)
        });

        // Select berlebar tetap (w-200px) harus tetap selebar itu di toolbar.
        var lebar = Array.prototype.filter.call(el.classList, function (k) { return /^(w|mw|min-w)-/.test(k); });
        if (lebar.length) { $el.next('.select2').addClass(lebar.join(' ')); }

        // Label "for" menunjuk select asli yang kini tersembunyi.
        var label = el.labels && el.labels[0] ? el.labels[0].textContent.trim() : (el.getAttribute('aria-label') || '');
        if (!label && el.parentElement) {
            var l = el.parentElement.querySelector('label');
            label = l ? l.textContent.trim() : '';
        }
        if (label) { $el.next('.select2').find('.select2-selection').attr('aria-label', label); }

        if (native) {
            $el.on('select2:select select2:clear', function () {
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }
    }

    $(document).on('select2:open', function () {
        // Di layar sentuh, papan ketik jangan langsung menutupi daftar.
        if (w.matchMedia('(pointer: coarse)').matches) {
            if (document.activeElement) { document.activeElement.blur(); }
            return;
        }
        var kolom = document.querySelector('.select2-container--open .select2-search__field');
        if (kolom) { kolom.focus(); }
    });

    w.PilihanCari = {
        pasang: function (wadah) { (wadah || document).querySelectorAll('select').forEach(pasangSatu); },
        segarkan: function (el) { if (el && $(el).data('select2')) { $(el).trigger('change.select2'); } }
    };

    $(function () { w.PilihanCari.pasang(document); });
})(window, window.jQuery);
