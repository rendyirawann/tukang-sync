<?php

declare(strict_types=1);

namespace App\Services\Saas;

use App\Enums\Peran;
use App\Enums\StatusTim;
use App\Models\Lampiran;
use App\Models\Plan;
use App\Models\ShopDrawingRevisi;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Tim demo sekali pakai untuk calon pelanggan.
 *
 * Satu kali "generate" membuat satu tim aktif yang terisolasi (kode tim
 * sendiri, katalog sendiri, proyek contoh sendiri) dengan satu akun untuk
 * setiap peran. Tim dan seluruh datanya dihapus permanen setelah
 * MASA_BERLAKU_JAM lewat oleh perintah saas:bersihkan-demo.
 *
 * Password hanya dikembalikan sekali ke pemanggil (untuk ditampilkan dan
 * di-cache singkat); di database hanya tersimpan hash-nya.
 */
final class TimDemo
{
    public const MASA_BERLAKU_JAM = 24;

    /** Batas pembuatan demo per IP. */
    public const JEDA_PER_IP_HARI = 7;

    /** Lama kredensial boleh dibuka ulang dari halaman /demo. */
    public const CACHE_DETIK = 180;

    /** Role spatie penanda akun demo (tanpa izin panel platform). */
    public const ROLE = 'demo';

    public function __construct(
        private readonly KatalogAwal $katalog,
        private readonly DataContohProyek $contoh,
    ) {}

    /**
     * @return array{team: Team, akun: list<array{peran:string, label:string, nama:string, email:string, password:string}>}
     */
    public function buat(): array
    {
        $plan = Plan::where('kode', 'bulanan')->first() ?? Plan::query()->orderBy('urutan')->first();

        return DB::transaction(function () use ($plan) {
            $slug = Team::buatSlug();
            $kedaluwarsa = now()->addHours(self::MASA_BERLAKU_JAM);

            $tim = Team::create([
                'slug' => $slug,
                'nama' => 'Tim Demo '.$slug,
                'kota' => 'Bandung',
                'email' => 'tim-'.Str::lower($slug).'@demo.test',
                'no_wa' => '080000000000',
                'status' => StatusTim::Aktif,
                'plan_id' => $plan?->id,
                'lifetime' => false,
                'aktif_sampai' => $kedaluwarsa,
                'max_users' => max(10, (int) $plan?->max_users),
                'diaktifkan_pada' => now(),
                'catatan_admin' => 'Tim demo otomatis dari halaman /demo; dihapus '.$kedaluwarsa->format('d-m-Y H:i'),
                'is_demo' => true,
                'demo_kedaluwarsa' => $kedaluwarsa,
            ]);

            $akun = [];

            // Biasanya sudah dibuat DemoRoleSeeder; findOrCreate menjaga bila belum.
            Role::findOrCreate(self::ROLE, 'web');

            foreach ($this->daftarAkun() as [$peran, $nama]) {
                $password = $this->password();
                $email = $peran->value.'-'.Str::lower($slug).'@demo.test';

                $user = User::create([
                    'team_id' => $tim->id,
                    'peran' => $peran->value,
                    'name' => $nama,
                    'email' => $email,
                    'jabatan' => $peran->label().' (demo)',
                    'password' => $password,
                    'is_active' => true,
                ]);
                $user->assignRole(self::ROLE);

                $akun[] = [
                    'peran' => $peran->value,
                    'label' => $peran->label(),
                    'nama' => $nama,
                    'email' => $email,
                    'password' => $password,
                ];
            }

            $this->katalog->isi($tim);
            $this->contoh->isi($tim->fresh());

            return ['team' => $tim->fresh(), 'akun' => $akun];
        });
    }

    /**
     * Hapus permanen satu tim demo beserta berkas dan jejak akunnya.
     * Baris data tim (proyek, RAB, anggota, pembayaran, ...) ikut terhapus
     * lewat foreign key cascadeOnDelete pada teams.
     */
    public function hapus(Team $tim): void
    {
        if (! $tim->is_demo) {
            throw new \LogicException('Hanya tim demo yang boleh dihapus oleh TimDemo::hapus().');
        }

        $userIds = User::query()->where('team_id', $tim->id)->pluck('id');

        $lampiran = Lampiran::withoutGlobalScopes()->where('team_id', $tim->id)->pluck('path');
        $gambar = ShopDrawingRevisi::withoutGlobalScopes()->where('team_id', $tim->id)->pluck('path');
        $avatar = User::query()->where('team_id', $tim->id)->whereNotNull('avatar')->pluck('avatar');

        DB::transaction(function () use ($tim, $userIds) {
            if ($userIds->isNotEmpty()) {
                DB::table('personal_access_tokens')
                    ->where('tokenable_type', User::class)
                    ->whereIn('tokenable_id', $userIds->map(fn ($id) => (string) $id))
                    ->delete();

                DB::table(config('permission.table_names.model_has_roles', 'model_has_roles'))
                    ->where('model_type', User::class)
                    ->whereIn('model_id', $userIds->map(fn ($id) => (string) $id))
                    ->delete();
            }

            $tim->forceDelete();
        });

        foreach ($lampiran->concat($gambar) as $path) {
            Storage::disk(Lampiran::DISK)->delete($path);
        }

        foreach ($avatar as $file) {
            Storage::disk('public')->delete('user/avatar/'.$file);
        }

        Storage::disk('local')->deleteDirectory('bukti-bayar/'.$tim->id);
    }

    /** Tim demo yang sudah lewat masa berlakunya. */
    /** @return Builder<Team> */
    public static function kedaluwarsa(?Carbon $pada = null): Builder
    {
        return Team::withTrashed()
            ->where('is_demo', true)
            ->where('demo_kedaluwarsa', '<=', $pada ?? now());
    }

    /** @return list<array{0: Peran, 1: string}> */
    private function daftarAkun(): array
    {
        $nama = [
            Peran::Owner->value => 'Budi (Owner Demo)',
            Peran::Kontraktor->value => 'Rina (Kontraktor Demo)',
            Peran::Mandor->value => 'Sinta (Mandor Demo)',
            Peran::Anggota->value => 'Agus (Anggota Demo)',
            Peran::Viewer->value => 'Dewi (Viewer Demo)',
        ];

        return array_map(fn (Peran $p) => [$p, $nama[$p->value] ?? $p->label().' Demo'], Peran::cases());
    }

    /** Password acak 12 karakter, selalu berisi huruf dan angka. */
    private function password(): string
    {
        $alfabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz';
        $angka = '23456789';
        $pw = '';

        for ($i = 0; $i < 9; $i++) {
            $pw .= $alfabet[random_int(0, strlen($alfabet) - 1)];
        }
        for ($i = 0; $i < 3; $i++) {
            $pw .= $angka[random_int(0, strlen($angka) - 1)];
        }

        return str_shuffle($pw);
    }
}
