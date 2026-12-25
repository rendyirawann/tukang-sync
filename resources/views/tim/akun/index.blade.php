@extends('tim.layout.app')
@section('title', 'Akun Saya')

@section('content')
<div class="jarak jarak--2" style="max-width:1080px">
    <div class="card align-self-start"><div class="card-body">
        <div class="d-flex align-items-center gap-4 mb-7">
            <span class="tp-avatar">{{ $user->initials }}</span>
            <div class="min-w-0"><h2 class="fs-4 fw-bold mb-0 text-truncate">{{ $user->name }}</h2><div class="text-muted fs-7 text-truncate">{{ $user->email }} · {{ $user->roleLabel() }}</div></div>
        </div>
        <form method="POST" action="{{ route('tim.akun.profil', $tim->slug) }}">
            @csrf @method('PUT')
            <div class="mb-5"><label class="form-label required" for="aNama">Nama</label><input id="aNama" name="name" value="{{ old('name', $user->name) }}" class="form-control" required maxlength="120" autocomplete="name"></div>
            <div class="mb-5"><label class="form-label" for="aWa">No. WhatsApp</label><input id="aWa" type="tel" name="no_wa" value="{{ old('no_wa', $user->no_wa) }}" class="form-control" maxlength="20" autocomplete="tel"></div>
            <div class="mb-6"><label class="form-label" for="aJabatan">Jabatan</label><input id="aJabatan" name="jabatan" value="{{ old('jabatan', $user->jabatan) }}" class="form-control" maxlength="100"></div>
            <button class="btn btn-primary">Simpan profil</button>
        </form>
    </div></div>
    <div class="card align-self-start"><div class="card-body">
        <div class="bagian__kepala"><div><h2 class="bagian__judul">Ganti password</h2><p class="bagian__ket">Login di aplikasi Android perlu diulang setelahnya.</p></div></div>
        <form method="POST" action="{{ route('tim.akun.password', $tim->slug) }}">
            @csrf @method('PUT')
            @foreach ([['current_password', 'Password lama', 'current-password'], ['password', 'Password baru', 'new-password'], ['password_confirmation', 'Ulangi password baru', 'new-password']] as [$n, $label, $auto])
                <div class="mb-5"><label class="form-label required" for="{{ $n }}">{{ $label }}</label>
                    <div class="sandi"><input type="password" id="{{ $n }}" name="{{ $n }}" class="form-control" required autocomplete="{{ $auto }}"><button type="button" data-lihat-sandi aria-label="Tampilkan password"><i class="ki-outline ki-eye" aria-hidden="true"></i></button></div></div>
            @endforeach
            <button class="btn btn-primary">Ganti password</button>
        </form>
    </div></div>
</div>
@endsection
