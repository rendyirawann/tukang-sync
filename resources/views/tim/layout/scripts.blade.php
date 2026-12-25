<script>var hostUrl = "{{ asset('assets/') }}";</script>
<script src="{{ asset('assets/plugins/global/plugins.bundle.js') }}"></script>
<script src="{{ asset('assets/js/scripts.bundle.js') }}"></script>
@include('partials.csrf-guard')
@foreach (['gerak', 'pilihan-cari', 'tim'] as $berkas)
<script src="{{ asset("assets/js/{$berkas}.js") }}?v={{ filemtime(public_path("assets/js/{$berkas}.js")) }}"></script>
@endforeach
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.toastr) {
            toastr.options = { closeButton: true, progressBar: true, positionClass: 'toastr-top-right', timeOut: 5000 };
            @if (session('success')) toastr.success(@json(session('success'))); @endif
            @if (session('error')) toastr.error(@json(session('error'))); @endif
            @if (session('warning')) toastr.warning(@json(session('warning'))); @endif
            @if (session('info')) toastr.info(@json(session('info'))); @endif
        }
    });
</script>
@stack('scripts')
