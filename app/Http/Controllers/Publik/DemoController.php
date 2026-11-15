<?php

declare(strict_types=1);

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Services\Saas\TimDemo;
use App\Support\AntiSpam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman /demo: calon pelanggan membuat tim demo sekali pakai.
 *
 * Kredensial hanya ditampilkan dari cache selama TimDemo::CACHE_DETIK
 * (kunci cache disimpan di sesi pembuatnya), lalu hilang -- password tidak
 * pernah disimpan dalam bentuk asli di database. Satu IP hanya boleh membuat
 * demo sekali per TimDemo::JEDA_PER_IP_HARI hari agar tidak dibanjiri.
 */
class DemoController extends Controller
{
    private const SESI = 'demo_hasil';

    public function show(Request $request): View
    {
        $hasil = $this->hasil($request);

        return view('publik.demo', [
            'hasil' => $hasil,
            'bolehLagiPada' => $hasil ? null : $this->bolehLagiPada($request),
            'masaJam' => TimDemo::MASA_BERLAKU_JAM,
            'cacheMenit' => intdiv(TimDemo::CACHE_DETIK, 60),
            'jedaHari' => TimDemo::JEDA_PER_IP_HARI,
        ]);
    }

    public function store(Request $request, TimDemo $demo): RedirectResponse
    {
        if (! AntiSpam::lolos($request)) {
            return redirect()->route('demo')->withErrors(['demo' => 'Permintaan tidak dapat diproses. Muat ulang halaman lalu coba lagi.']);
        }

        $ipHash = $this->ipHash($request);

        // Kunci per IP mencegah dua klik bersamaan lolos dari batas mingguan.
        $kunci = Cache::lock('demo:buat:'.$ipHash, 30);

        if (! $kunci->get()) {
            return redirect()->route('demo')->withErrors(['demo' => 'Akun demo sedang dibuat. Tunggu sebentar lalu muat ulang halaman.']);
        }

        try {
            if ($this->bolehLagiPada($request) !== null) {
                return redirect()->route('demo');
            }

            $hasil = $demo->buat();
            $tim = $hasil['team'];

            DB::table('demo_permintaan')->insert([
                'ip_hash' => $ipHash,
                'team_id' => $tim->id,
                'created_at' => now(),
            ]);
        } finally {
            $kunci->release();
        }

        $token = Str::random(40);
        $kedaluwarsaCache = now()->addSeconds(TimDemo::CACHE_DETIK);

        Cache::put('demo:hasil:'.$token, [
            'kode' => $tim->slug,
            'nama_tim' => $tim->nama,
            'login_web' => route('tim.login', $tim->slug),
            'login_api' => url('/api/auth/login'),
            'berlaku_sampai' => $tim->demo_kedaluwarsa?->toIso8601String(),
            'cache_sampai' => $kedaluwarsaCache->toIso8601String(),
            'akun' => $hasil['akun'],
        ], $kedaluwarsaCache);

        $request->session()->put(self::SESI, $token);

        return redirect()->route('demo', ['baru' => 1]);
    }

    /** Unduh daftar akun demo sebagai .txt (selama cache masih ada). */
    public function unduh(Request $request): Response
    {
        $hasil = $this->hasil($request);

        abort_if($hasil === null, 404);

        return response($this->teks($hasil), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="akun-demo-'.$hasil['kode'].'.txt"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * Teks yang sama untuk tombol salin dan berkas .txt.
     *
     * @param  array<string, mixed>  $hasil
     */
    public static function teks(array $hasil): string
    {
        $berlaku = Carbon::parse($hasil['berlaku_sampai'])->timezone(config('app.timezone'))->translatedFormat('d M Y H:i');

        $baris = [
            config('app.name').' - Akun Demo',
            str_repeat('=', 40),
            'Kode tim      : '.$hasil['kode'],
            'Login web     : '.$hasil['login_web'],
            'Login aplikasi: masukkan kode tim '.$hasil['kode'].' + email + password',
            'Berlaku sampai: '.$berlaku.' (setelah itu akun & data dihapus otomatis)',
            '',
        ];

        foreach ($hasil['akun'] as $a) {
            $baris[] = str_pad($a['label'], 22).' '.$a['email'].'  /  '.$a['password'];
        }

        return implode("\n", $baris)."\n";
    }

    /** @return array<string, mixed>|null */
    private function hasil(Request $request): ?array
    {
        $token = $request->session()->get(self::SESI);

        if (! is_string($token) || $token === '') {
            return null;
        }

        $hasil = Cache::get('demo:hasil:'.$token);

        if (! is_array($hasil)) {
            $request->session()->forget(self::SESI);

            return null;
        }

        return $hasil;
    }

    /** Waktu IP ini boleh membuat demo lagi, atau null bila sudah boleh. */
    private function bolehLagiPada(Request $request): ?Carbon
    {
        $terakhir = DB::table('demo_permintaan')
            ->where('ip_hash', $this->ipHash($request))
            ->where('created_at', '>', now()->subDays(TimDemo::JEDA_PER_IP_HARI))
            ->max('created_at');

        return $terakhir ? Carbon::parse($terakhir)->addDays(TimDemo::JEDA_PER_IP_HARI) : null;
    }

    /** IP tidak disimpan mentah; HMAC dengan APP_KEY cukup untuk mencocokkan. */
    private function ipHash(Request $request): string
    {
        return hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));
    }
}
