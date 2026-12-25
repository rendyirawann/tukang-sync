<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\MilikTim;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris jejak aktivitas.
 *
 * Bersifat catatan riwayat: hanya ditulis, tidak pernah diubah. Karena itu
 * tidak ada softDeletes dan tidak ada kolom updated-by.
 */
class ActivityLog extends Model
{
    use MilikTim;

    protected $table = 'activity_logs';

    protected $fillable = [
        'team_id', 'user_id', 'user_nama', 'user_role',
        'aksi', 'modul',
        'subjek_tipe', 'subjek_id', 'subjek_label',
        'metode', 'path', 'route_name', 'status', 'berhasil',
        'payload', 'ip', 'user_agent', 'durasi_ms',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'berhasil' => 'boolean',
            'status' => 'integer',
            'durasi_ms' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** ID proyek tempat kejadian ini, dibaca dari jalurnya. */
    public function kegiatanId(): ?int
    {
        return preg_match('~/(?:proyek|kegiatan)/(\d+)~', (string) $this->path, $m) === 1 ? (int) $m[1] : null;
    }

    /** Tab proyek yang memuat hasil kejadian ini. */
    public function tabProyek(): string
    {
        return match ($this->modul) {
            'rab' => 'rab',
            'laporan' => 'log',
            'gambar' => 'gambar',
            'bahan_baku' => 'belanja',
            default => 'ringkasan',
        };
    }

    public function ikon(): string
    {
        return match ($this->modul) {
            'auth' => 'ki-exit-right',
            'kegiatan' => 'ki-abstract-26',
            'rab', 'katalog' => 'ki-calculator',
            'laporan' => 'ki-notepad-edit',
            'gambar' => 'ki-design-frame',
            'kontrak' => 'ki-document',
            'bahan_baku' => 'ki-shop',
            'kas', 'langganan' => 'ki-wallet',
            'lampiran' => 'ki-paper-clip',
            'pengguna' => 'ki-people',
            default => 'ki-notification-status',
        };
    }

    // ------------------------------------------------------------------
    // Scopes
    // ------------------------------------------------------------------

    public function scopeUntukUser(Builder $q, ?string $userId): Builder
    {
        return $userId === null ? $q : $q->where('user_id', $userId);
    }

    public function scopeModul(Builder $q, ?string $modul): Builder
    {
        return blank($modul) ? $q : $q->where('modul', $modul);
    }

    public function scopePeriode(Builder $q, ?string $dari, ?string $sampai): Builder
    {
        return $q
            ->when(filled($dari), fn (Builder $b) => $b->whereDate('created_at', '>=', $dari))
            ->when(filled($sampai), fn (Builder $b) => $b->whereDate('created_at', '<=', $sampai));
    }

    public function scopeHanyaGagal(Builder $q, bool $hanyaGagal): Builder
    {
        return $hanyaGagal ? $q->where('berhasil', false) : $q;
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        if (blank($term)) {
            return $q;
        }

        $term = '%'.strtolower($term).'%';

        return $q->where(function (Builder $b) use ($term) {
            $b->whereRaw('LOWER(aksi) LIKE ?', [$term])
                ->orWhereRaw('LOWER(COALESCE(subjek_label, \'\')) LIKE ?', [$term])
                ->orWhereRaw('LOWER(COALESCE(user_nama, \'\')) LIKE ?', [$term]);
        });
    }
}
