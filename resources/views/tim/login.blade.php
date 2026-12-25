@extends('tim.layout.polos')
@section('title', 'Masuk · '.$tim->nama)

@section('layar')
<div class="masuk">
    <section class="masuk__cerita">
        <a href="{{ route('beranda') }}"><img src="{{ $brand['logo_light_url'] }}" alt="{{ config('app.name') }}" width="190" height="45"></a>
        {{-- pathLength=1: setiap garis tergambar utuh dengan satu animasi yang sama. --}}
        <svg class="masuk__gambar" viewBox="0 0 480 300" aria-hidden="true">
            <path pathLength="1" d="M10 280H470"/>
            <path pathLength="1" d="M70 280V130H270V280"/>
            <path pathLength="1" d="M70 205H270"/>
            <path pathLength="1" class="emas" d="M52 134 170 62l118 72"/>
            <path pathLength="1" class="rinci" d="M94 230h36v28H94zM94 155h36v28H94zM210 155h36v28h-36z"/>
            <path pathLength="1" class="rinci" d="M190 280v-52h34v52"/>
            <path pathLength="1" d="M350 280V40M366 280V40M350 40h16"/>
            <path pathLength="1" class="rinci" d="m350 270 16-20-16-20 16-20-16-20 16-20-16-20 16-20-16-20 16-20-16-20 16-20"/>
            <path pathLength="1" class="emas" d="M210 40H440M358 14 210 40M358 14l82 26M358 14v26"/>
            <path pathLength="1" class="rinci" d="M70 292v-6M270 292v-6M70 289h200"/>
            <path pathLength="1" class="emas kait" d="M372 40v96M358 136h28v18h-28z"/>
        </svg>
        <div>
            <h1>Kendali proyek, dari RAB sampai serah terima.</h1>
            <ul class="masuk__poin">
                <li><i class="ki-outline ki-notepad-edit" aria-hidden="true"></i>Laporan harian siap cetak PDF</li>
                <li><i class="ki-outline ki-document" aria-hidden="true"></i>Draft kontrak tersusun dari data proyek</li>
                <li><i class="ki-outline ki-design-frame" aria-hidden="true"></i>Shop drawing dengan revisi dan persetujuan</li>
            </ul>
        </div>
    </section>

    <main class="masuk__form">
        <div class="masuk__kotak {{ $errors->any() ? 'masuk__galat' : '' }}">
            <a href="{{ route('beranda') }}" class="masuk__logo-hp"><img src="{{ $brand['logo_light_url'] }}" alt="{{ config('app.name') }}" width="150" height="36"></a>
            <div class="mb-8">
                <span class="kode-badge fs-6">{{ $tim->slug }}</span>
                <h2>{{ $tim->nama }}</h2>
                <div class="text-muted">Masuk untuk membuka panel tim.</div>
            </div>
            @if ($errors->any())
                <div class="alert alert-danger d-flex gap-3 mb-6" role="alert"><i class="ki-outline ki-information-5 fs-3 text-danger" aria-hidden="true"></i><span>{{ $errors->first('email') ?: $errors->first() }}</span></div>
            @endif
            <form method="POST" action="{{ route('tim.login.store', $tim->slug) }}" data-loader="Memeriksa akun Anda…" data-pembuka>
                @csrf
                <x-honeypot />
                <div class="mb-5">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control form-control-lg" required autofocus autocomplete="username" inputmode="email" placeholder="nama@email.com">
                </div>
                <div class="mb-5">
                    <label class="form-label" for="password">Password</label>
                    <div class="sandi">
                        <input type="password" id="password" name="password" class="form-control form-control-lg" required autocomplete="current-password">
                        <button type="button" data-lihat-sandi aria-label="Tampilkan password"><i class="ki-outline ki-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <label class="form-check mb-7"><input class="form-check-input" type="checkbox" name="remember" value="1" @checked(old('remember'))> <span class="form-check-label">Ingat saya di perangkat ini</span></label>
                <button class="btn btn-primary btn-lg w-100">Masuk</button>
            </form>
            <div class="masuk__lain">
                <a href="{{ route('tim.status', $tim->slug) }}">Cek status pendaftaran &amp; pembayaran</a>
                <a href="{{ route('beranda') }}#masuk">Bukan tim Anda? Ganti kode tim</a>
            </div>
            <div class="masuk__kaki">&copy; {{ now()->year }} {{ config('app.name') }} &middot; Part of <a href="https://mdt-solution.site" target="_blank" rel="noopener">MDT Solution</a></div>
        </div>
    </main>
</div>
@endsection
