<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\JenisKontrak;
use App\Enums\StatusKontrak;
use App\Models\Concerns\MilikTim;
use Database\Factories\KontrakFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Surat perjanjian pemborongan untuk satu proyek.
 *
 * @property JenisKontrak $jenis
 * @property StatusKontrak $status
 * @property Carbon $tanggal
 * @property int $nilai
 * @property array<string, mixed> $data
 * @property list<array{kunci: ?string, judul: string, isi: string, otomatis: bool}> $pasal
 * @property array<string, mixed>|null $snapshot
 * @property Carbon|null $difinalkan_pada
 */
class Kontrak extends Model
{
    /** @use HasFactory<KontrakFactory> */
    use HasFactory, MilikTim, SoftDeletes;

    protected $table = 'kontrak';

    protected $fillable = [
        'team_id', 'kegiatan_id', 'nomor', 'judul', 'jenis', 'status', 'tanggal', 'nilai',
        'data', 'pasal', 'snapshot', 'difinalkan_pada', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => JenisKontrak::class,
            'status' => StatusKontrak::class,
            'tanggal' => 'date',
            'nilai' => 'integer',
            'data' => 'array',
            'pasal' => 'array',
            'snapshot' => 'array',
            'difinalkan_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<Kegiatan, $this> */
    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class);
    }

    /** @return BelongsTo<User, $this> */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isFinal(): bool
    {
        return $this->status === StatusKontrak::Final;
    }

    /** Nama berkas unduhan yang aman dan mudah dikenali. */
    public function namaBerkas(): string
    {
        return 'Kontrak-'.trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $this->nomor), '-').'.pdf';
    }
}
