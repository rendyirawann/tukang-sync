@php
    $u = auth()->user();
    // [route, pola aktif, ikon, label, tampil?]
    $menu = [
        'Ringkasan' => [
            ['tim.dashboard', ['tim.dashboard'], 'ki-element-11', 'Dasbor', true],
        ],
        'Pekerjaan' => [
            ['tim.proyek.index', ['tim.proyek.index', 'tim.proyek.create', 'tim.proyek.show', 'tim.proyek.edit', 'tim.proyek.pekerjaan.*'], 'ki-abstract-26', 'Proyek & RAB', true],
            ['tim.laporan.index', ['tim.laporan.*', 'tim.proyek.log.*'], 'ki-notepad-edit', 'Laporan Harian', true],
            ['tim.gambar.index', ['tim.gambar.*', 'tim.proyek.gambar.*'], 'ki-design-frame', 'Shop Drawing', true],
            ['tim.kontrak.index', ['tim.kontrak.*'], 'ki-document', 'Kontrak', \App\Support\Izin::kelolaKontrak($u)],
        ],
        'Katalog' => [
            ['tim.material.index', ['tim.material.*'], 'ki-cube-2', 'Katalog Material', true],
            ['tim.analisa.index', ['tim.analisa.*'], 'ki-calculator', 'Analisa Harga', true],
        ],
        'Tim & akun' => [
            ['tim.anggota.index', ['tim.anggota.*'], 'ki-people', 'Anggota Tim', true],
            ['tim.aktivitas.index', ['tim.aktivitas.*'], 'ki-questionnaire-tablet', 'Log Aktivitas', true],
            ['tim.langganan.index', ['tim.langganan.*'], 'ki-wallet', 'Langganan', true],
        ],
    ];
    $bawah = [
        ['tim.dashboard', ['tim.dashboard'], 'ki-element-11', 'Dasbor'],
        ['tim.proyek.index', ['tim.proyek.index', 'tim.proyek.show', 'tim.proyek.pekerjaan.*'], 'ki-abstract-26', 'Proyek'],
        ['tim.laporan.index', ['tim.laporan.*', 'tim.proyek.log.*'], 'ki-notepad-edit', 'Laporan'],
        ['tim.gambar.index', ['tim.gambar.*', 'tim.proyek.gambar.*'], 'ki-design-frame', 'Gambar'],
    ];
    $sisa = $tim->sisaHari();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('tim.layout.head')
    @stack('stylesheets')
</head>
<body class="app-blank">
    @include('partials.loader')

    <aside class="tp-side" id="tpSide" aria-label="Menu utama">
        <div class="tp-side__merek kaca">
            <a href="{{ route('tim.dashboard', $tim->slug) }}"><img src="{{ $brand['logo_light_url'] }}" alt="{{ config('app.name') }}" width="160" height="38"></a>
            <div class="tp-side__tim">
                <span class="text-white fw-semibold text-truncate">{{ $tim->nama }}</span>
                <span class="kode-badge fs-8">{{ $tim->slug }}</span>
            </div>
        </div>
        <nav class="tp-side__menu kaca">
            @foreach ($menu as $grup => $isi)
                <div class="tp-side__grup">{{ $grup }}</div>
                @foreach ($isi as [$route, $pola, $ikon, $label, $tampil])
                    @continue(! $tampil)
                    @php $aktif = request()->routeIs(...$pola); @endphp
                    <a href="{{ route($route, $tim->slug) }}" class="tp-side__tautan {{ $aktif ? 'aktif' : '' }}" @if ($aktif) aria-current="page" @endif>
                        <i class="ki-outline {{ $ikon }}" aria-hidden="true"></i>{{ $label }}
                    </a>
                @endforeach
            @endforeach
        </nav>
        <form method="POST" action="{{ route('tim.logout', $tim->slug) }}" class="tp-side__kaki kaca" data-loader="Keluar dari akun…">
            @csrf
            <button class="tp-side__keluar"><i class="ki-outline ki-exit-right" aria-hidden="true"></i><span>Keluar</span></button>
        </form>
    </aside>
    <div class="tp-tirai" id="tpTirai"></div>

    <div class="tp-main">
        <header class="tp-top">
            <div class="tp-top__isi">
                <div class="min-w-0">
                    <div class="tp-top__judul">@yield('title', 'Dasbor')</div>
                    <div class="tp-top__sub">{{ $tim->nama }}</div>
                </div>
                <div class="tp-top__alat">
                    @if ($tim->hanyaBaca())
                        <a href="{{ route('tim.langganan.index', $tim->slug) }}" class="tp-tanda tp-tanda--habis d-none d-md-inline">Masa habis, hanya baca</a>
                    @elseif (! $tim->lifetime)
                        <a href="{{ route('tim.langganan.index', $tim->slug) }}" class="tp-tanda {{ $sisa !== null && $sisa <= 7 ? 'tp-tanda--awas' : '' }} d-none d-md-inline">Sisa {{ $sisa }} hari</a>
                    @endif

                    {{-- Notifikasi --}}
                    <div class="dropdown" data-lonceng="{{ route('tim.notifikasi.dibaca', $tim->slug) }}">
                        <button type="button" class="tp-bulat" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifikasi">
                            <i class="ki-outline ki-notification-on" aria-hidden="true"></i>
                            @if ($notifikasi['belum_dibaca'] > 0)<span class="tp-bulat__angka">{{ $notifikasi['belum_dibaca'] }}<span class="visually-hidden"> belum dibaca</span></span>@endif
                        </button>
                        <div class="dropdown-menu dropdown-menu-end turun turun--lebar">
                            <div class="turun__judul">Notifikasi</div>
                            <div class="kabar">
                                @foreach ($notifikasi['tugas'] as $t)
                                    <a href="{{ $t['url'] }}" class="kabar__satu kabar__satu--tugas">
                                        <i class="ki-outline {{ $t['ikon'] }}" aria-hidden="true"></i>
                                        <span class="kabar__teks"><span class="fw-semibold d-block">{{ $t['judul'] }}</span><span class="kabar__waktu">Perlu tindakan</span></span>
                                    </a>
                                @endforeach
                                @foreach ($notifikasi['kabar'] as $k)
                                    <a href="{{ $k['url'] }}" class="kabar__satu">
                                        <i class="ki-outline {{ $k['ikon'] }}" aria-hidden="true"></i>
                                        <span class="kabar__teks"><span class="d-block">{{ \Illuminate\Support\Str::limit($k['judul'], 90) }}</span><span class="kabar__waktu">{{ $k['ket'] }} · {{ $k['waktu']?->diffForHumans() }}</span></span>
                                        @if ($k['baru'])<span class="kabar__baru" title="Baru"></span>@endif
                                    </a>
                                @endforeach
                                @if ($notifikasi['tugas'] === [] && $notifikasi['kabar'] === [])
                                    <x-kosong ikon="ki-notification-status" judul="Belum ada notifikasi" teks="Kabar dari tim dan hal yang perlu ditindaklanjuti muncul di sini." class="py-6" />
                                @endif
                            </div>
                            <div class="turun__garis"></div>
                            <a href="{{ route('tim.aktivitas.index', $tim->slug) }}" class="turun__tautan justify-content-center fw-semibold">Lihat log aktivitas</a>
                        </div>
                    </div>

                    {{-- Akun & tema --}}
                    <div class="dropdown" data-sorot>
                        <button type="button" class="tp-akun" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Menu akun {{ $u->name }}">
                            <span class="tp-akun__foto" aria-hidden="true">{{ $u->initials }}</span>
                            <span class="d-none d-md-block"><span class="tp-akun__nama d-block">{{ $u->name }}</span><span class="tp-akun__peran d-block">{{ $u->roleLabel() }}</span></span>
                            <i class="ki-outline ki-down d-none d-md-block" aria-hidden="true"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end turun">
                            <div class="turun__akun">
                                <span class="tp-akun__foto" aria-hidden="true">{{ $u->initials }}</span>
                                <span class="min-w-0"><span class="fw-bold d-block text-truncate">{{ $u->name }}</span><span class="text-muted fs-7 d-block text-truncate">{{ $u->email }}</span></span>
                            </div>
                            <a href="{{ route('tim.akun.index', $tim->slug) }}" class="turun__tautan"><i class="ki-outline ki-user" aria-hidden="true"></i>Akun saya</a>
                            <a href="{{ route('tim.aktivitas.index', $tim->slug) }}" class="turun__tautan"><i class="ki-outline ki-questionnaire-tablet" aria-hidden="true"></i>Log aktivitas</a>
                            <a href="{{ route('tim.langganan.index', $tim->slug) }}" class="turun__tautan"><i class="ki-outline ki-wallet" aria-hidden="true"></i>Langganan</a>
                            <div class="turun__garis"></div>
                            <div class="px-3 pt-1 fs-7 fw-semibold text-muted" id="labelTema">Tema tampilan</div>
                            <div class="tema" role="group" aria-labelledby="labelTema">
                                <button type="button" data-tema="light" aria-pressed="true"><i class="ki-outline ki-sun" aria-hidden="true"></i>Terang</button>
                                <button type="button" data-tema="dark" aria-pressed="false"><i class="ki-outline ki-moon" aria-hidden="true"></i>Gelap</button>
                                <button type="button" data-tema="system" aria-pressed="false"><i class="ki-outline ki-screen" aria-hidden="true"></i>Sistem</button>
                            </div>
                            <div class="turun__garis"></div>
                            <form method="POST" action="{{ route('tim.logout', $tim->slug) }}" data-loader="Keluar dari akun…">
                                @csrf
                                <button class="turun__tautan turun__tautan--merah"><i class="ki-outline ki-exit-right" aria-hidden="true"></i>Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        <main class="tp-isi">
            @if ($tim->hanyaBaca())
                <div class="alert alert-danger d-flex justify-content-between align-items-center flex-wrap gap-3 mb-6">
                    <span>Masa langganan berakhir {{ $tim->masaBerlakuLabel() }}. Data tetap bisa dilihat, tetapi tidak bisa ditambah atau diubah.</span>
                    <a href="{{ route('tim.langganan.index', $tim->slug) }}" class="btn btn-sm btn-danger">Perpanjang</a>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger mb-6" role="alert">
                    <div class="fw-bold mb-1">Periksa kembali isian Anda:</div>
                    <ul class="mb-0 ps-5">
                        @foreach (array_unique($errors->all()) as $pesanGalat)
                            <li>{{ $pesanGalat }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="masuk-bertahap">
                @yield('content')
            </div>
        </main>
    </div>

    <nav class="tp-bawah" aria-label="Menu cepat">
        @foreach ($bawah as [$route, $pola, $ikon, $label])
            <a href="{{ route($route, $tim->slug) }}" class="{{ request()->routeIs(...$pola) ? 'aktif' : '' }}"><i class="ki-outline {{ $ikon }}" aria-hidden="true"></i>{{ $label }}</a>
        @endforeach
        <button type="button" data-buka-menu aria-controls="tpSide" aria-expanded="false"><i class="ki-outline ki-burger-menu-2" aria-hidden="true"></i>Menu</button>
    </nav>

    @include('tim.layout.scripts')
    @include('partials.field-errors')
</body>
</html>
