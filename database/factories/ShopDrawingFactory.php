<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DisiplinGambar;
use App\Enums\StatusShopDrawing;
use App\Models\Kegiatan;
use App\Models\ShopDrawing;
use App\Support\Tenancy\TimAktif;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Hanya kepala gambarnya. Revisi beserta berkasnya dibuat lewat
 * PengelolaShopDrawing::terbitkan().
 *
 * @extends Factory<ShopDrawing>
 */
class ShopDrawingFactory extends Factory
{
    protected $model = ShopDrawing::class;

    public function definition(): array
    {
        return [
            'kegiatan_id' => Kegiatan::factory(),
            // Setelah kegiatan_id: nilainya harus sudah ada saat closure ini dijalankan.
            'team_id' => fn (array $a) => TimAktif::id() ?? Kegiatan::findOrFail($a['kegiatan_id'])->team_id,
            'nomor' => fake()->unique()->numerify('STR-###'),
            'judul' => 'Denah penulangan '.fake()->word(),
            'disiplin' => DisiplinGambar::Struktur,
            'status' => StatusShopDrawing::Diajukan,
        ];
    }
}
