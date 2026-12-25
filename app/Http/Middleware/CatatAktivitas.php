<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\AntiSpam;
use App\Support\Tenancy\TimAktif;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat setiap permintaan yang mengubah data, dari API maupun panel web tim.
 *
 * Sengaja dipasang sebagai middleware, bukan dipanggil satu per satu di tiap
 * controller: dengan begini endpoint baru otomatis ikut tercatat tanpa perlu
 * diingat penulisnya, dan tidak ada jalur yang lolos.
 *
 * Yang TIDAK dicatat:
 *   - permintaan GET (tidak mengubah apa pun, jumlahnya membanjiri jejak)
 *   - nilai password, token, dan isi berkas unggahan
 */
class CatatAktivitas
{
    /** Kunci yang isinya tidak boleh ikut tersimpan. */
    private const RAHASIA = [
        'password',
        'password_confirmation',
        'current_password',
        'biometric_token',
        'access_token',
        'token',
        // Bukan rahasia, tetapi tidak berguna di jejak.
        '_token',
        '_method',
        '_modal',
        '_id',
        AntiSpam::HONEYPOT,
        AntiSpam::WAKTU,
        'cf-turnstile-response',
    ];

    /** Mengirim data tanpa mengubah apa pun. */
    private const ABAIKAN_RUTE = ['tim.kontrak.pratinjau', 'tim.notifikasi.*'];

    private const ABAIKAN_METODE = ['GET', 'HEAD', 'OPTIONS'];

    public function handle(Request $request, Closure $next): Response
    {
        $mulai = microtime(true);
        // Saat logout dari web, pengguna sudah kosong setelah permintaan selesai.
        $semula = $request->hasSession() ? $request->user() : null;

        $response = $next($request);

        if (! in_array($request->method(), self::ABAIKAN_METODE, true) && ! $request->routeIs(...self::ABAIKAN_RUTE)) {
            // Pencatatan tidak boleh menggagalkan permintaan yang sudah sukses.
            try {
                $this->catat($request, $response, $mulai, $semula);
            } catch (\Throwable $e) {
                Log::warning('Gagal mencatat aktivitas: '.$e->getMessage());
            }
        }

        return $response;
    }

    private function catat(Request $request, Response $response, float $mulai, ?User $semula): void
    {
        $user = $request->user() ?? $semula ?? $this->pelakuLogin($request);
        $status = $response->getStatusCode();
        $routeName = $request->route()?->getName();

        [$modul, $aksi] = $this->kenali($request, $routeName);

        // Login belum melewati tim.api, jadi tim diambil dari akunnya.
        $timId = TimAktif::id() ?? $user?->team_id;

        if ($timId === null) {
            return; // bukan aktivitas tim (mis. login gagal tanpa akun)
        }

        ActivityLog::create([
            'team_id' => $timId,
            'user_id' => $user?->id,
            'user_nama' => $user?->name,
            'user_role' => $user?->peran?->value,

            'aksi' => $aksi,
            'modul' => $modul,

            'subjek_tipe' => $this->subjekTipe($modul),
            'subjek_id' => $this->subjekId($request),
            'subjek_label' => $this->subjekLabel($request),

            'metode' => $request->method(),
            'path' => '/'.ltrim($request->path(), '/'),
            'route_name' => $routeName,
            'status' => $status,
            'berhasil' => $this->berhasil($request, $status),

            'payload' => $this->payloadAman($request),

            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 300),
            'durasi_ms' => (int) round((microtime(true) - $mulai) * 1000),
        ]);
    }

    /**
     * Panel web selalu menjawab dengan pengalihan, gagal maupun berhasil;
     * bedanya ada di pesan yang dititipkan ke sesi.
     */
    private function berhasil(Request $request, int $status): bool
    {
        if (! $request->hasSession() || $status < 300 || $status >= 400) {
            return $status >= 200 && $status < 300;
        }

        return ! $request->session()->has('errors') && ! $request->session()->has('error');
    }

    /**
     * Siapa yang melakukan login.
     *
     * Pada endpoint login, pengguna belum terautentikasi saat middleware
     * berjalan sehingga $request->user() masih null. Tanpa ini, baris jejak
     * "Masuk dengan password" tidak punya pemilik -- padahal justru baris
     * itu yang paling dibutuhkan saat menelusuri siapa mengakses apa.
     */
    private function pelakuLogin(Request $request): ?User
    {
        if (! $request->is('api/auth/login', 'api/auth/biometric/login') && ! $request->routeIs('tim.login.store')) {
            return null;
        }

        $email = $request->input('email');

        return $email === null
            ? null
            : User::query()->where('email', $email)
                // Login web terikat satu tim: akun tim lain bukan pelakunya.
                ->when(TimAktif::id(), fn ($q, $tim) => $q->where('team_id', $tim))
                ->first();
    }

    /**
     * Menerjemahkan nama route menjadi modul + kalimat aksi berbahasa Indonesia.
     *
     * @return array{0:string, 1:string}
     */
    private function kenali(Request $request, ?string $routeName): array
    {
        $peta = [
            'api.auth.login' => ['auth', 'Masuk dengan password'],
            'api.auth.biometric.login' => ['auth', 'Masuk dengan sidik jari'],
            'api.auth.logout' => ['auth', 'Keluar'],
            'api.auth.change-password' => ['auth', 'Mengganti password'],
            'api.auth.profil.update' => ['auth', 'Memperbarui profil'],
            'api.auth.biometric.enable' => ['auth', 'Mengaktifkan login sidik jari'],
            'api.auth.biometric.disable' => ['auth', 'Menonaktifkan login sidik jari'],

            'api.kegiatan.store' => ['kegiatan', 'Menambah kegiatan'],
            'api.kegiatan.update' => ['kegiatan', 'Mengubah kegiatan'],
            'api.kegiatan.destroy' => ['kegiatan', 'Menghapus kegiatan'],
            'api.kegiatan.preview' => ['kegiatan', 'Pratinjau perhitungan'],

            'api.bahan-baku.store' => ['bahan_baku', 'Menambah item bahan baku'],
            'api.bahan-baku.update' => ['bahan_baku', 'Mengubah item bahan baku'],
            'api.bahan-baku.destroy' => ['bahan_baku', 'Menghapus item bahan baku'],

            'api.lampiran.store' => ['lampiran', 'Mengunggah lampiran bukti'],
            'api.lampiran.destroy' => ['lampiran', 'Menghapus lampiran'],

            'api.kegiatan.cash-flows.store' => ['kas', 'Mencatat arus kas'],
            'api.cash-flows.update' => ['kas', 'Mengubah catatan kas'],
            'api.cash-flows.destroy' => ['kas', 'Menghapus catatan kas'],

            'api.pengguna.store' => ['pengguna', 'Membuat akun petugas'],
            'api.pengguna.update' => ['pengguna', 'Mengubah akun petugas'],
            'api.pengguna.destroy' => ['pengguna', 'Menonaktifkan akun petugas'],

            'api.referensi.rates.update' => ['pengaturan', 'Mengubah default persentase'],

            'api.log-harian.store' => ['laporan', 'Membuat laporan harian'],
            'api.log-harian.update' => ['laporan', 'Mengubah laporan harian'],
            'api.log-harian.destroy' => ['laporan', 'Menghapus laporan harian'],
            'api.pekerjaan.store' => ['rab', 'Menambah item RAB'],
            'api.pekerjaan.update' => ['rab', 'Mengubah item RAB'],
            'api.pekerjaan.destroy' => ['rab', 'Menghapus item RAB'],
            'api.pekerjaan.progres' => ['rab', 'Memperbarui progres'],

            'tim.login.store' => ['auth', 'Masuk ke panel web'],
            'tim.logout' => ['auth', 'Keluar dari panel web'],
            'tim.akun.profil' => ['auth', 'Memperbarui profil'],
            'tim.akun.password' => ['auth', 'Mengganti password'],

            'tim.proyek.store' => ['kegiatan', 'Membuat proyek'],
            'tim.proyek.update' => ['kegiatan', 'Mengubah proyek'],
            'tim.proyek.destroy' => ['kegiatan', 'Menghapus proyek'],

            'tim.proyek.bangunan.store' => ['rab', 'Menambah bangunan'],
            'tim.proyek.bangunan.update' => ['rab', 'Mengubah bangunan'],
            'tim.proyek.bangunan.destroy' => ['rab', 'Menghapus bangunan'],
            'tim.proyek.lantai.store' => ['rab', 'Menambah lantai'],
            'tim.proyek.lantai.update' => ['rab', 'Mengubah lantai'],
            'tim.proyek.lantai.destroy' => ['rab', 'Menghapus lantai'],
            'tim.proyek.ruangan.store' => ['rab', 'Menambah ruangan'],
            'tim.proyek.ruangan.update' => ['rab', 'Mengubah ruangan'],
            'tim.proyek.ruangan.destroy' => ['rab', 'Menghapus ruangan'],
            'tim.proyek.pekerjaan.store' => ['rab', 'Menambah item RAB'],
            'tim.proyek.pekerjaan.update' => ['rab', 'Mengubah item RAB'],
            'tim.proyek.pekerjaan.destroy' => ['rab', 'Menghapus item RAB'],
            'tim.proyek.pekerjaan.progres' => ['rab', 'Memperbarui progres'],
            'tim.proyek.pekerjaan.segarkan' => ['rab', 'Menyegarkan harga dari katalog'],

            'tim.proyek.log.store' => ['laporan', 'Membuat laporan harian'],
            'tim.proyek.log.update' => ['laporan', 'Mengubah laporan harian'],
            'tim.proyek.log.destroy' => ['laporan', 'Menghapus laporan harian'],
            'tim.proyek.log.foto.destroy' => ['laporan', 'Menghapus foto laporan'],

            'tim.proyek.gambar.store' => ['gambar', 'Mengunggah shop drawing'],
            'tim.proyek.gambar.update' => ['gambar', 'Mengubah data shop drawing'],
            'tim.proyek.gambar.revisi' => ['gambar', 'Mengunggah revisi gambar'],
            'tim.proyek.gambar.tinjau' => ['gambar', 'Meninjau shop drawing'],
            'tim.proyek.gambar.destroy' => ['gambar', 'Menghapus shop drawing'],

            'tim.kontrak.store' => ['kontrak', 'Membuat draft kontrak'],
            'tim.kontrak.update' => ['kontrak', 'Mengubah kontrak'],
            'tim.kontrak.susun-ulang' => ['kontrak', 'Menyusun ulang pasal kontrak'],
            'tim.kontrak.status' => ['kontrak', $request->boolean('final') ? 'Memfinalkan kontrak' : 'Membuka kembali kontrak'],
            'tim.kontrak.destroy' => ['kontrak', 'Menghapus draft kontrak'],

            'tim.proyek.belanja.store' => ['bahan_baku', 'Mencatat belanja'],
            'tim.proyek.belanja.destroy' => ['bahan_baku', 'Menghapus belanja'],

            'tim.material.store' => ['katalog', 'Menambah material'],
            'tim.material.update' => ['katalog', 'Mengubah material'],
            'tim.material.destroy' => ['katalog', 'Menghapus material'],
            'tim.analisa.store' => ['katalog', 'Menambah analisa'],
            'tim.analisa.update' => ['katalog', 'Mengubah analisa'],
            'tim.analisa.destroy' => ['katalog', 'Menghapus analisa'],

            'tim.anggota.store' => ['pengguna', 'Menambah anggota'],
            'tim.anggota.update' => ['pengguna', 'Mengubah anggota'],
            'tim.anggota.destroy' => ['pengguna', 'Menghapus anggota'],
            'tim.langganan.store' => ['langganan', 'Membuat tagihan langganan'],
        ];

        if ($routeName !== null && isset($peta[$routeName])) {
            return $peta[$routeName];
        }

        // Endpoint baru yang belum dipetakan tetap tercatat, memakai metode dan
        // jalurnya — lebih baik tercatat apa adanya daripada hilang.
        return ['lain', $request->method().' '.$request->path()];
    }

    private function subjekTipe(string $modul): ?string
    {
        return match ($modul) {
            'kegiatan' => 'Kegiatan',
            'bahan_baku' => 'BahanBakuItem',
            'kas' => 'CashFlow',
            'lampiran' => 'Lampiran',
            'pengguna' => 'User',
            'gambar' => 'ShopDrawing',
            'kontrak' => 'Kontrak',
            default => null,
        };
    }

    /** Ambil id sasaran dari parameter route, apa pun namanya. */
    /** ID subjek sebagai string: ID akun berupa UUID, ID lain integer. */
    private function subjekId(Request $request): ?string
    {
        foreach (['shopDrawing', 'kontrak', 'kegiatan', 'bahanBaku', 'cashFlow', 'lampiran', 'user', 'pekerjaan', 'bangunan', 'lantai', 'ruangan', 'material', 'analisa', 'logHarian'] as $nama) {
            $param = $request->route($nama);

            if ($param === null) {
                continue;
            }

            if (is_object($param) && isset($param->id)) {
                return (string) $param->id;
            }

            if (is_scalar($param)) {
                return (string) $param;
            }
        }

        return null;
    }

    /** Label singkat agar jejak terbaca tanpa perlu membuka data aslinya. */
    private function subjekLabel(Request $request): ?string
    {
        foreach (['nama', 'judul', 'uraian', 'name'] as $kunci) {
            if (is_string($request->input($kunci)) && $request->filled($kunci)) {
                return mb_substr($request->input($kunci), 0, 200);
            }
        }

        // Sasaran paling rinci lebih dulu: "Dinding bata", bukan nama proyeknya.
        foreach (['shopDrawing' => 'judul', 'kontrak' => 'nomor', 'pekerjaan' => 'nama', 'bahanBaku' => 'nama', 'ruangan' => 'nama',
            'lantai' => 'nama', 'bangunan' => 'nama', 'material' => 'nama', 'analisa' => 'nama', 'user' => 'name', 'kegiatan' => 'nama'] as $param => $kolom) {
            $model = $request->route($param);

            if (is_object($model) && isset($model->{$kolom})) {
                return mb_substr((string) $model->{$kolom}, 0, 200);
            }
        }

        return null;
    }

    /**
     * Isi permintaan tanpa data rahasia dan tanpa berkas.
     *
     * @return array<string, mixed>|null
     */
    private function payloadAman(Request $request): ?array
    {
        // Isi kontrak memuat NIK/NPWP klien dan syarat pembayarannya.
        if ($request->routeIs('tim.kontrak.*')) {
            return null;
        }

        $data = $request->except(self::RAHASIA);

        // Berkas unggahan diganti ringkasannya saja; isinya tidak masuk akal
        // disimpan di tabel jejak.
        foreach ($request->allFiles() as $kunci => $berkas) {
            $satu = is_array($berkas) ? ($berkas[0] ?? null) : $berkas;

            $data[$kunci] = $satu === null ? '[berkas]' : sprintf(
                '[berkas: %s, %s KB]',
                $satu->getClientOriginalName(),
                number_format($satu->getSize() / 1024, 0, ',', '.'),
            );
        }

        if ($data === []) {
            return null;
        }

        // Jaga agar satu baris jejak tidak membengkak tak terkendali.
        $json = json_encode($data);

        if ($json !== false && strlen($json) > 8000) {
            return ['_ringkas' => 'Payload terlalu besar untuk disimpan utuh.',
                '_kunci' => array_keys($data)];
        }

        return $data;
    }
}
