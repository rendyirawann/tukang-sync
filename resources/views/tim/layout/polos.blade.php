<!DOCTYPE html>
<html lang="id">
<head>
    @include('tim.layout.head')
    @stack('stylesheets')
</head>
<body class="app-blank">
    @include('partials.loader')
    @hasSection('layar')
        {{-- Halaman yang mengatur seluruh layarnya sendiri (login). --}}
        @yield('layar')
    @else
        <div class="pub">
            <nav class="pub-nav">
                <div class="pub-nav__isi">
                    <a href="{{ route('beranda') }}"><img src="{{ $brand['logo_light_url'] }}" alt="{{ config('app.name') }}" width="150" height="36"></a>
                    <div class="d-flex gap-2">
                        <a href="{{ route('beranda') }}#masuk" class="btn btn-sm btn-kaca">Masuk</a>
                        <a href="{{ route('daftar') }}" class="btn btn-sm btn-gold">Daftar</a>
                    </div>
                </div>
            </nav>
            <main class="pub__isi masuk-bertahap">
                @yield('content')
            </main>
            <footer class="pub__kaki">&copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved. &middot; Part of <a href="https://mdt-solution.site" target="_blank" rel="noopener" class="fw-semibold">MDT Solution</a></footer>
        </div>
    @endif
    @include('tim.layout.scripts')
    @include('partials.field-errors')
</body>
</html>
