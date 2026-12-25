<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $harga
 * @property int $durasi_bulan
 * @property int $max_users
 * @property array<int|string, mixed>|null $fitur
 * @property bool $aktif
 * @property bool $is_harga_tampil
 */
class Plan extends Model
{
    protected $fillable = [
        'kode', 'nama', 'harga', 'is_harga_tampil', 'durasi_bulan', 'max_users', 'deskripsi', 'fitur', 'aktif', 'urutan',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'is_harga_tampil' => 'boolean',
            'durasi_bulan' => 'integer',
            'max_users' => 'integer',
            'fitur' => 'array',
            'aktif' => 'boolean',
        ];
    }

    /** @return HasMany<Team, $this> */
    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('aktif', true)->orderBy('urutan')->orderBy('harga');
    }

    public function isLifetime(): bool
    {
        return $this->durasi_bulan === null;
    }

    public function periodeLabel(): string
    {
        if ($this->isLifetime()) {
            return 'sekali bayar, selamanya';
        }

        return $this->durasi_bulan === 1 ? 'per bulan' : "per {$this->durasi_bulan} bulan";
    }

    public function hargaLabel(): string
    {
        return 'Rp '.number_format($this->harga, 0, ',', '.');
    }

    /**
     * Harga untuk halaman yang dilihat pelanggan. Panel superadmin tetap
     * memakai hargaLabel().
     */
    public function hargaPublik(): string
    {
        return $this->is_harga_tampil ? $this->hargaLabel() : 'Hubungi admin';
    }
}
