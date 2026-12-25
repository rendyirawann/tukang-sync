<base href="{{ url('/') }}/" />
<script>document.documentElement.setAttribute('data-pilihan-native', '');</script>
@include('partials.theme-boot')
@include('partials.meta')
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family={{ str_replace(' ', '+', $brand['font']) }}:wght@300;400;500;600;700;800&display=swap" />
<link href="{{ asset('assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
@foreach (['gerak', 'pilihan-cari', 'tim'] as $berkas)
<link href="{{ asset("assets/css/{$berkas}.css") }}?v={{ filemtime(public_path("assets/css/{$berkas}.css")) }}" rel="stylesheet" type="text/css" />
@endforeach
<style>
    :root { --bs-body-font-family: '{{ $brand['font'] }}', system-ui, sans-serif; }
    body, h1, h2, h3, h4, h5, h6 { font-family: '{{ $brand['font'] }}', system-ui, -apple-system, 'Segoe UI', sans-serif; }
</style>
