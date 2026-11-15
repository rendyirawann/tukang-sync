<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Team;
use App\Services\Saas\TimDemo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Menghapus permanen tim demo yang masa berlakunya sudah lewat.
 *
 * Dijadwalkan tiap 10 menit (routes/console.php), jadi akun demo hilang
 * paling lambat ~10 menit setelah 24 jam. Riwayat batas per IP
 * (demo_permintaan) dibiarkan agar batas mingguan tetap berlaku, lalu
 * dibuang setelah melewati masa jeda.
 */
class BersihkanDemo extends Command
{
    protected $signature = 'saas:bersihkan-demo
        {--dry-run : Hanya tampilkan, jangan hapus}';

    protected $description = 'Hapus permanen tim demo (dan akunnya) yang sudah kedaluwarsa';

    public function handle(TimDemo $demo): int
    {
        $tim = TimDemo::kedaluwarsa()->get();

        if ($tim->isNotEmpty()) {
            $this->table(['Kode', 'Nama', 'Kedaluwarsa'], $tim->map(fn (Team $t) => [
                $t->slug, $t->nama, $t->demo_kedaluwarsa?->format('d-m-Y H:i'),
            ]));
        }

        if ($this->option('dry-run')) {
            $this->warn($tim->count().' tim demo akan dihapus (dry run).');

            return self::SUCCESS;
        }

        foreach ($tim as $t) {
            $demo->hapus($t);
        }

        $lama = DB::table('demo_permintaan')
            ->where('created_at', '<', now()->subDays(TimDemo::JEDA_PER_IP_HARI + 1))
            ->delete();

        $this->info($tim->count().' tim demo dihapus; '.$lama.' catatan batas IP lama dibuang.');

        return self::SUCCESS;
    }
}
