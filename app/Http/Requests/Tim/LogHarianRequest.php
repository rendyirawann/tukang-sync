<?php

declare(strict_types=1);

namespace App\Http\Requests\Tim;

use App\Models\LogHarian;
use App\Support\Izin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Formulir laporan harian di panel web (lebih rinci daripada versi API). */
class LogHarianRequest extends FormRequest
{
    public const MAKS_FOTO = 6;

    private const MAKS_BARIS = 60;

    public function authorize(): bool
    {
        return Izin::isiLogHarian($this->user());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $cuaca = Rule::in(array_keys(LogHarian::CUACA));
        $baris = ['nullable', 'array', 'max:'.self::MAKS_BARIS];

        return [
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i', 'after:jam_mulai'],
            'cuaca' => ['nullable', $cuaca],
            'cuaca_rinci' => ['nullable', 'array:'.implode(',', array_keys(LogHarian::WAKTU_CUACA))],
            'cuaca_rinci.*' => ['nullable', $cuaca],
            'jumlah_pekerja' => ['nullable', 'integer', 'min:0', 'max:5000'],

            'tenaga_kerja' => $baris,
            'tenaga_kerja.*.jabatan' => ['nullable', 'string', 'max:60'],
            'tenaga_kerja.*.jumlah' => ['nullable', 'integer', 'min:0', 'max:5000'],

            'rincian_pekerjaan' => $baris,
            'rincian_pekerjaan.*.pekerjaan_id' => ['nullable', 'integer'],
            'rincian_pekerjaan.*.uraian' => ['nullable', 'string', 'max:255'],
            'rincian_pekerjaan.*.volume' => ['nullable', 'numeric', 'min:0'],
            'rincian_pekerjaan.*.satuan' => ['nullable', 'string', 'max:20'],

            'material' => $baris,
            'material.*.nama' => ['nullable', 'string', 'max:150'],
            'material.*.qty' => ['nullable', 'numeric', 'min:0'],
            'material.*.satuan' => ['nullable', 'string', 'max:20'],
            'material.*.keterangan' => ['nullable', 'string', 'max:150'],

            'alat' => $baris,
            'alat.*.nama' => ['nullable', 'string', 'max:120'],
            'alat.*.jumlah' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'alat.*.kondisi' => ['nullable', Rule::in(array_keys(LogHarian::KONDISI_ALAT))],

            'uraian' => ['required', 'string', 'max:5000'],
            'kendala' => ['nullable', 'string', 'max:5000'],
            'tindak_lanjut' => ['nullable', 'string', 'max:5000'],
            'rencana_besok' => ['nullable', 'string', 'max:5000'],
            'catatan_k3' => ['nullable', 'string', 'max:2000'],
            'insiden_k3' => ['nullable', 'integer', 'min:0', 'max:1000'],

            'foto' => ['nullable', 'array', 'max:'.self::MAKS_FOTO],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'tanggal.before_or_equal' => 'Tanggal laporan tidak boleh melewati hari ini.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'foto.max' => 'Paling banyak '.self::MAKS_FOTO.' foto per laporan.',
            'foto.*.mimes' => 'Foto harus berupa JPG, PNG, atau WEBP.',
            'foto.*.image' => 'Foto harus berupa JPG, PNG, atau WEBP.',
            'foto.*.max' => 'Ukuran tiap foto maksimal 8 MB.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['uraian' => 'uraian pekerjaan hari ini', 'jam_mulai' => 'jam mulai', 'jam_selesai' => 'jam selesai'];
    }
}
