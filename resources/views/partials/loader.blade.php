{{--
    Preloader + pengunci layar. Letakkan tepat setelah <body>; perilakunya di
    assets/js/gerak.js. Pembuka penuh hanya tampil saat aplikasi baru dibuka
    di tab ini atau setelah login, bukan di setiap perpindahan halaman.
--}}
<div class="muat muat--awal" id="muat" role="status" aria-live="polite">
    <div class="muat__kotak">
        <svg class="muat__rumah" viewBox="0 0 64 64" aria-hidden="true">
            <rect x="12" y="48" width="40" height="11" rx="2" fill="#8FB0DE"/>
            <rect x="12" y="35" width="40" height="11" rx="2" fill="#C3D6F1"/>
            <rect x="12" y="22" width="40" height="11" rx="2" fill="#FFFFFF"/>
            <path d="M7 19.5 32 5l25 14.5z" fill="#E0B95A"/>
        </svg>
        <img class="muat__merek" src="{{ $brand['logo_light_url'] }}" alt="{{ config('app.name') }}" width="185" height="44">
        <div class="muat__teks">Memuat…</div>
    </div>
</div>
<div class="muat-garis" id="muatGaris" aria-hidden="true"></div>
<script>
    (function () {
        try { if (sessionStorage.getItem('sudah-buka')) { document.getElementById('muat').hidden = true; } } catch (e) { /* mode privat */ }
    })();
</script>
<noscript><style>.muat { display: none !important; }</style></noscript>
