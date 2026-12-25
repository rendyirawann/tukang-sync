@extends('tim.layout.polos')
@section('title', 'Daftar Tim')

@section('content')
<div class="pub__lebar">
    <h1 class="pub__judul">Daftarkan tim Anda</h1>
    <p class="pub__ket">Setelah formulir dikirim, Anda diarahkan ke WhatsApp admin untuk konfirmasi pembayaran. Akun aktif setelah pembayaran dikonfirmasi.</p>

    @if ($errors->any())
        <div class="alert alert-danger mb-6"><ul class="mb-0 ps-4">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('daftar.store') }}" data-loader="Membuat akun tim Anda…">
        @csrf
        <x-honeypot />
        <div class="jarak jarak--21">
            <div class="jarak align-content-start">
                <section class="card"><div class="card-body">
                    <h2 class="bagian__judul mb-5">Data tim</h2>
                    <div class="row g-5">
                        <div class="col-12"><label class="form-label required" for="nama_tim">Nama tim / usaha</label>
                            <input id="nama_tim" name="nama_tim" value="{{ old('nama_tim') }}" class="form-control" required maxlength="120" placeholder="Mis. CV Bangun Jaya" autocomplete="organization"></div>
                        <div class="col-md-5"><label class="form-label" for="kota">Kota</label><input id="kota" name="kota" value="{{ old('kota') }}" class="form-control" maxlength="80"></div>
                        <div class="col-md-7"><label class="form-label" for="alamat">Alamat</label><input id="alamat" name="alamat" value="{{ old('alamat') }}" class="form-control" maxlength="255"></div>
                    </div>
                </div></section>

                <section class="card"><div class="card-body">
                    <h2 class="bagian__judul mb-5">Akun penanggung jawab</h2>
                    <div class="row g-5">
                        <div class="col-12"><span class="form-label required d-block">Peran Anda</span>
                            <div class="pilih-dua">
                                @foreach ($peran as $p)
                                    <label class="pilih mb-0">
                                        <input class="form-check-input" type="radio" name="peran" value="{{ $p->value }}" @checked(old('peran', 'owner') === $p->value)>
                                        <span class="fw-semibold">{{ $p->label() }}</span>
                                    </label>
                                @endforeach
                            </div></div>
                        <div class="col-12"><label class="form-label required" for="nama">Nama lengkap</label><input id="nama" name="nama" value="{{ old('nama') }}" class="form-control" required maxlength="120" autocomplete="name"></div>
                        <div class="col-md-6"><label class="form-label required" for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" required autocomplete="email"></div>
                        <div class="col-md-6"><label class="form-label required" for="no_wa">No. WhatsApp</label><input type="tel" id="no_wa" name="no_wa" value="{{ old('no_wa') }}" class="form-control" required placeholder="08xxxxxxxxxx" autocomplete="tel"></div>
                        @foreach (['password' => 'Password', 'password_confirmation' => 'Ulangi password'] as $n => $label)
                            <div class="col-md-6"><label class="form-label required" for="{{ $n }}">{{ $label }}</label>
                                <div class="sandi"><input type="password" id="{{ $n }}" name="{{ $n }}" class="form-control" required autocomplete="new-password"><button type="button" data-lihat-sandi aria-label="Tampilkan password"><i class="ki-outline ki-eye" aria-hidden="true"></i></button></div></div>
                        @endforeach
                        <div class="col-12 mt-2 text-muted fs-7">Password minimal 8 karakter, berisi huruf dan angka.</div>
                    </div>
                </div></section>
            </div>

            <div class="jarak align-content-start">
                <section class="card"><div class="card-body">
                    <h2 class="bagian__judul mb-5">Paket</h2>
                    @foreach ($plans as $plan)
                        <label class="pilih">
                            <input class="form-check-input" type="radio" name="plan_id" value="{{ $plan->id }}" @checked((int) old('plan_id', $pilih?->id) === $plan->id)>
                            <span class="flex-grow-1"><span class="fw-bold d-block">{{ $plan->nama }}</span><span class="text-muted fs-7">{{ $plan->periodeLabel() }}</span></span>
                            <span class="fw-bold {{ $plan->is_harga_tampil ? 'angka' : 'text-muted fs-7' }}">{{ $plan->hargaPublik() }}</span>
                        </label>
                    @endforeach
                </div></section>

                <section class="card"><div class="card-body">
                    <h2 class="bagian__judul mb-5">Transfer ke rekening</h2>
                    @if ($rekening->isEmpty())<p class="text-muted">Nomor rekening diinformasikan admin lewat WhatsApp.</p>@else @include('publik._rekening') @endif
                    <p class="text-muted fs-7 mb-0">Kirim bukti transfer ke WhatsApp admin setelah mendaftar, sebutkan kode tim Anda.</p>
                </div></section>

                <button class="btn btn-gold btn-lg w-100">Daftar dan konfirmasi via WhatsApp</button>
            </div>
        </div>
    </form>
</div>
@endsection
