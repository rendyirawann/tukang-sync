<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StatusShopDrawing;
use App\Models\Concerns\MilikTim;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Satu terbitan (R0, R1, …) sebuah shop drawing beserta hasil tinjauannya.
 *
 * @property int $nomor
 * @property int $ukuran
 * @property StatusShopDrawing $status
 * @property Carbon|null $ditinjau_pada
 */
class ShopDrawingRevisi extends Model
{
    use MilikTim;

    /** Disk privat yang sama dengan foto struk; hanya lewat controller. */
    public const DISK = Lampiran::DISK;

    protected $table = 'shop_drawing_revisi';

    protected $fillable = [
        'team_id', 'shop_drawing_id', 'nomor', 'status', 'path', 'nama_asli', 'mime', 'ukuran', 'catatan',
        'catatan_tinjauan', 'ditinjau_oleh', 'ditinjau_pada', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'nomor' => 'integer',
            'ukuran' => 'integer',
            'status' => StatusShopDrawing::class,
            'ditinjau_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<ShopDrawing, $this> */
    public function shopDrawing(): BelongsTo
    {
        return $this->belongsTo(ShopDrawing::class);
    }

    /** @return BelongsTo<User, $this> */
    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** @return BelongsTo<User, $this> */
    public function peninjau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }

    public function label(): string
    {
        return 'R'.$this->nomor;
    }

    public function isGambar(): bool
    {
        return str_starts_with($this->mime, 'image/') && ! str_contains($this->mime, 'dwg');
    }

    public function isPdf(): bool
    {
        return $this->mime === 'application/pdf';
    }

    /** Bisa ditampilkan browser; selain ini (DWG) hanya bisa diunduh. */
    public function bisaDilihat(): bool
    {
        return $this->isGambar() || $this->isPdf();
    }

    public function ukuranLabel(): string
    {
        $kb = $this->ukuran / 1024;

        return $kb >= 1024 ? number_format($kb / 1024, 1, ',', '.').' MB' : number_format(max(1, $kb), 0, ',', '.').' KB';
    }

    public function adaBerkasnya(): bool
    {
        return Storage::disk(self::DISK)->exists($this->path);
    }
}
