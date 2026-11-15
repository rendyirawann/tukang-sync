@extends('tim.layout.polos')
@section('title', 'Coba Demo')

@section('content')
<div class="container py-10" style="max-width:880px">
    <h1 class="fw-bold mb-2">Coba {{ config('app.name') }} dengan akun demo</h1>
    <p class="text-muted mb-8">
        Satu klik membuat tim demo pribadi lengkap dengan proyek contoh "Rumah Tinggal 2 Lantai" beserta RAB-nya,
        dan satu akun untuk setiap peran (Owner, Kontraktor, Mandor, Anggota, Viewer). Akun bisa dipakai di web
        maupun aplikasi Android.
    </p>

    @if ($errors->has('demo'))
        <div class="alert alert-danger">{{ $errors->first('demo') }}</div>
    @endif

    <div class="card shadow-sm mb-6"><div class="card-body p-8">
        <h4 class="fw-bold mb-4">Ketentuan akun demo</h4>
        <ul class="text-gray-700 mb-6">
            <li>Akun dan seluruh datanya <b>dihapus otomatis {{ $masaJam }} jam</b> setelah dibuat.</li>
            <li>Daftar akun &amp; password hanya bisa dilihat ulang selama <b>{{ $cacheMenit }} menit</b> &mdash; segera salin atau unduh.</li>
            <li>Satu perangkat/jaringan hanya bisa membuat akun demo <b>sekali per {{ $jedaHari }} hari</b>.</li>
            <li>Jangan isi data asli atau rahasia di tim demo.</li>
        </ul>

        @if ($hasil)
            <button type="button" class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#demoModal">Lihat akun demo saya</button>
        @elseif ($bolehLagiPada)
            <div class="alert alert-warning mb-0">
                Anda sudah membuat akun demo dalam {{ $jedaHari }} hari terakhir. Akun demo baru bisa dibuat lagi pada
                <b>{{ $bolehLagiPada->timezone(config('app.timezone'))->translatedFormat('l, d F Y \p\u\k\u\l H:i') }}</b>.
                Ingin langsung memakai {{ config('app.name') }}? <a href="{{ route('daftar') }}" class="fw-bold">Daftarkan tim Anda</a>.
            </div>
        @else
            <form method="POST" action="{{ route('demo.store') }}" id="demoForm">
                @csrf
                <x-honeypot />
                <button class="btn btn-gold btn-lg" id="demoTombol">
                    <span class="indicator-label">Generate akun demo</span>
                </button>
            </form>
        @endif
    </div></div>

    <p class="text-muted fs-7">Sudah yakin? <a href="{{ route('daftar') }}">Daftarkan tim Anda</a> &mdash; data tim asli tidak pernah dihapus otomatis.</p>
</div>

@if ($hasil)
<div class="modal fade" id="demoModal" tabindex="-1" aria-labelledby="demoModalJudul" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title fw-bold" id="demoModalJudul">Akun demo berhasil dibuat</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning py-3">
                    Simpan sekarang: daftar ini hilang dalam <b id="demoSisa">{{ $cacheMenit }}:00</b>.
                    Akun berlaku sampai <b>{{ \Illuminate\Support\Carbon::parse($hasil['berlaku_sampai'])->timezone(config('app.timezone'))->translatedFormat('d M Y H:i') }}</b>.
                </div>

                <div class="d-flex flex-wrap gap-6 mb-5">
                    <div><div class="text-muted fs-7">Kode tim</div><div class="fs-2 fw-bolder font-monospace">{{ $hasil['kode'] }}</div></div>
                    <div><div class="text-muted fs-7">Login web</div><a href="{{ $hasil['login_web'] }}" class="fw-bold">{{ $hasil['login_web'] }}</a></div>
                </div>

                <div class="table-responsive">
                    <table class="table table-row-bordered align-middle fs-6 mb-0">
                        <thead><tr class="text-muted fw-bold fs-7 text-uppercase"><th>Peran</th><th>Email</th><th>Password</th></tr></thead>
                        <tbody>
                        @foreach ($hasil['akun'] as $a)
                            <tr>
                                <td class="fw-semibold">{{ $a['label'] }}</td>
                                <td class="font-monospace">{{ $a['email'] }}</td>
                                <td class="font-monospace">{{ $a['password'] }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="text-muted fs-7 mt-4 mb-0">Di aplikasi Android: masukkan kode tim <b>{{ $hasil['kode'] }}</b>, email, dan password di atas.</p>
                <textarea id="demoTeks" class="d-none" readonly>{{ \App\Http\Controllers\Publik\DemoController::teks($hasil) }}</textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" id="demoSalin">Salin semua</button>
                <a href="{{ route('demo.unduh') }}" class="btn btn-light">Unduh .txt</a>
                <a href="{{ $hasil['login_web'] }}" class="btn btn-primary">Masuk sekarang</a>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    var form = document.getElementById('demoForm');
    if (form) {
        // Anti-spam menolak formulir yang dikirim < 3 detik setelah halaman dimuat.
        // Pengunjung wajar sering langsung klik, jadi tunggu sisa waktunya lalu kirim sendiri.
        var dimuat = Date.now(), MIN = {{ (int) config('security.antispam.min_seconds', 3) }} * 1000 + 600, terkirim = false;
        form.addEventListener('submit', function (e) {
            var t = document.getElementById('demoTombol');
            if (terkirim) { e.preventDefault(); return; }
            var sisa = MIN - (Date.now() - dimuat);
            t.disabled = true;
            t.innerText = 'Membuat akun demo...';
            if (sisa > 0) {
                e.preventDefault();
                setTimeout(function () { terkirim = true; form.submit(); }, sisa);
            } else {
                terkirim = true;
            }
        });
    }

    var modal = document.getElementById('demoModal');
    if (!modal) { return; }

    if (window.bootstrap && @json(request()->boolean('baru'))) {
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }

    var salin = document.getElementById('demoSalin');
    salin.addEventListener('click', function () {
        var teks = document.getElementById('demoTeks').value;
        var selesai = function () { salin.innerText = 'Tersalin ✓'; setTimeout(function () { salin.innerText = 'Salin semua'; }, 2000); };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(teks).then(selesai);
        } else {
            var ta = document.getElementById('demoTeks');
            ta.classList.remove('d-none'); ta.select(); document.execCommand('copy'); ta.classList.add('d-none'); selesai();
        }
    });

    // Hitung mundur sampai cache kredensial habis.
    var akhir = new Date(@json($hasil['cache_sampai'] ?? null)).getTime();
    var sisa = document.getElementById('demoSisa');
    var tik = function () {
        var d = Math.max(0, Math.floor((akhir - Date.now()) / 1000));
        sisa.innerText = Math.floor(d / 60) + ':' + String(d % 60).padStart(2, '0');
        if (d <= 0) { sisa.innerText = 'sudah habis'; clearInterval(id); }
    };
    var id = setInterval(tik, 1000); tik();
})();
</script>
@endpush
