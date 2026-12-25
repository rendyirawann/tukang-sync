<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\MilikTim;
use App\Services\Rab\RabCalculator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Catatan harian lapangan dari mandor/pengawas -- sumber laporan harian PDF.
 *
 * @property Carbon|null $tanggal
 * @property int|null $jumlah_pekerja
 * @property array<string, string>|null $cuaca_rinci
 * @property list<array{jabatan: string, jumlah: int}>|null $tenaga_kerja
 * @property list<array{pekerjaan_id: ?int, uraian: string, volume: ?float, satuan: ?string}>|null $rincian_pekerjaan
 * @property list<array{nama: string, qty: ?float, satuan: ?string, keterangan: ?string}>|null $material
 * @property list<array{nama: string, jumlah: ?int, kondisi: ?string}>|null $alat
 * @property int $insiden_k3
 * @property float|null $progres_fisik
 */
class LogHarian extends Model
{
    use MilikTim, SoftDeletes;

    public const CUACA = ['cerah' => 'Cerah', 'berawan' => 'Berawan', 'hujan' => 'Hujan', 'hujan_lebat' => 'Hujan lebat'];

    public const WAKTU_CUACA = ['pagi' => 'Pagi', 'siang' => 'Siang', 'sore' => 'Sore'];

    public const KONDISI_ALAT = ['baik' => 'Baik', 'perlu_servis' => 'Perlu servis', 'rusak' => 'Rusak'];

    /** Jabatan yang lazim di laporan harian; pengguna tetap bebas mengetik lain. */
    public const JABATAN = [
        'Pelaksana', 'Mandor', 'Kepala tukang', 'Tukang batu', 'Tukang besi', 'Tukang kayu', 'Tukang cat',
        'Tukang listrik', 'Tukang pipa', 'Tukang las', 'Operator alat', 'Pekerja / kenek', 'Petugas K3',
    ];

    protected $table = 'log_harian';

    protected $fillable = [
        'team_id', 'kegiatan_id', 'tanggal', 'cuaca', 'jumlah_pekerja', 'uraian', 'kendala', 'created_by',
        'jam_mulai', 'jam_selesai', 'cuaca_rinci', 'tenaga_kerja', 'rincian_pekerjaan', 'material', 'alat',
        'tindak_lanjut', 'rencana_besok', 'catatan_k3', 'insiden_k3',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah_pekerja' => 'integer',
            'cuaca_rinci' => 'array',
            'tenaga_kerja' => 'array',
            'rincian_pekerjaan' => 'array',
            'material' => 'array',
            'alat' => 'array',
            'insiden_k3' => 'integer',
            'progres_fisik' => 'float',
        ];
    }

    /**
     * Progres hanya dipotret untuk laporan hari berjalan (web maupun
     * aplikasi). Laporan yang diisi menyusul dibiarkan kosong: progres saat
     * ini bukan progres pada tanggal itu.
     */
    protected static function booted(): void
    {
        static::creating(function (self $log): void {
            if ($log->progres_fisik === null && $log->tanggal?->isToday() && $log->kegiatan) {
                $log->progres_fisik = app(RabCalculator::class)->ringkasan($log->kegiatan)['progres'];
            }
        });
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

    /** @return HasMany<Lampiran, $this> */
    public function foto(): HasMany
    {
        return $this->hasMany(Lampiran::class)->where('konteks', Lampiran::KONTEKS_LOG_HARIAN)->orderBy('id');
    }

    /** "Pagi Cerah · Siang Hujan", atau cuaca tunggal dari aplikasi lama. */
    public function cuacaLabel(): string
    {
        $rinci = collect(self::WAKTU_CUACA)
            ->filter(fn (string $label, string $waktu) => isset(self::CUACA[$this->cuaca_rinci[$waktu] ?? '']))
            ->map(fn (string $label, string $waktu) => $label.' '.mb_strtolower(self::CUACA[$this->cuaca_rinci[$waktu]]));

        return $rinci->isNotEmpty() ? $rinci->implode(' · ') : (self::CUACA[$this->cuaca] ?? '-');
    }
}
