<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\JenisKontrak;
use App\Enums\StatusKontrak;
use App\Models\Kegiatan;
use App\Models\Kontrak;
use App\Support\Tenancy\TimAktif;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Baris minimal tanpa pasal. Untuk naskah lengkap pakai PenyusunKontrak::buat().
 *
 * @extends Factory<Kontrak>
 */
class KontrakFactory extends Factory
{
    protected $model = Kontrak::class;

    public function definition(): array
    {
        return [
            'kegiatan_id' => Kegiatan::factory(),
            // Setelah kegiatan_id: nilainya harus sudah ada saat closure ini dijalankan.
            'team_id' => fn (array $a) => TimAktif::id() ?? Kegiatan::findOrFail($a['kegiatan_id'])->team_id,
            'nomor' => fake()->unique()->numerify('###/SPP/TES/XII/2026'),
            'judul' => 'Surat Perjanjian Pemborongan Pekerjaan',
            'jenis' => JenisKontrak::LumpSum,
            'status' => StatusKontrak::Draft,
            'tanggal' => now()->toDateString(),
            'nilai' => 100_000_000,
            'data' => [],
            'pasal' => [],
        ];
    }
}
