<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DisiplinGambar;
use App\Enums\StatusShopDrawing;
use App\Models\Concerns\MilikTim;
use Database\Factories\ShopDrawingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Satu lembar shop drawing; berkasnya ada di tiap revisi.
 *
 * @property DisiplinGambar $disiplin
 * @property StatusShopDrawing $status
 */
class ShopDrawing extends Model
{
    /** @use HasFactory<ShopDrawingFactory> */
    use HasFactory, MilikTim, SoftDeletes;

    protected $fillable = [
        'team_id', 'kegiatan_id', 'pekerjaan_id', 'nomor', 'judul', 'disiplin', 'skala', 'keterangan', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return ['disiplin' => DisiplinGambar::class, 'status' => StatusShopDrawing::class];
    }

    /** @return BelongsTo<Kegiatan, $this> */
    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class);
    }

    /** @return BelongsTo<Pekerjaan, $this> */
    public function pekerjaan(): BelongsTo
    {
        return $this->belongsTo(Pekerjaan::class);
    }

    /** @return HasMany<ShopDrawingRevisi, $this> */
    public function revisi(): HasMany
    {
        return $this->hasMany(ShopDrawingRevisi::class)->orderByDesc('nomor');
    }

    /** @return HasOne<ShopDrawingRevisi, $this> */
    public function revisiTerakhir(): HasOne
    {
        return $this->hasOne(ShopDrawingRevisi::class)->ofMany('nomor', 'max');
    }

    /** @return BelongsTo<User, $this> */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
