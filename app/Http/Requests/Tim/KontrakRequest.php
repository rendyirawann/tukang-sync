<?php

declare(strict_types=1);

namespace App\Http\Requests\Tim;

use App\Enums\JenisKontrak;
use App\Services\Kontrak\PenyusunKontrak;
use App\Support\Izin;
use App\Support\Tenancy\TimAktif;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Isi editor kontrak, dipakai untuk menyimpan dan untuk pratinjau.
 *
 * Data para pihak sengaja tidak wajib: draft boleh disimpan setengah jadi.
 * Kelengkapannya diperiksa saat difinalkan (PenyusunKontrak::kekurangan).
 */
class KontrakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Izin::kelolaKontrak($this->user());
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $teks = fn (int $maks) => ['nullable', 'string', 'max:'.$maks];

        return [
            'nomor' => ['required', 'string', 'max:80', Rule::unique('kontrak', 'nomor')
                ->where('team_id', TimAktif::id())->whereNull('deleted_at')->ignore($this->route('kontrak'))],
            'judul' => ['required', 'string', 'max:200'],
            'jenis' => ['required', Rule::enum(JenisKontrak::class)],
            'tanggal' => ['required', 'date'],
            'nilai' => ['required', 'integer', 'min:0', 'max:999999999999999'],

            'data' => ['required', 'array'],
            'data.pekerjaan' => $teks(255),
            'data.lokasi' => $teks(255),
            'data.pihak1' => ['nullable', 'array'],
            'data.pihak2' => ['nullable', 'array'],
            'data.pihak1.*' => $teks(255),
            'data.pihak2.*' => $teks(255),
            'data.ppn' => ['required', Rule::in(array_keys(PenyusunKontrak::PPN))],
            'data.mulai' => ['nullable', 'date'],
            'data.selesai' => ['nullable', 'date', 'after_or_equal:data.mulai'],
            'data.termin' => ['nullable', 'array', 'max:20'],
            'data.termin.*.nama' => $teks(80),
            'data.termin.*.persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'data.termin.*.syarat' => $teks(255),
            'data.pemeliharaan_hari' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'data.denda_permil' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'data.denda_maks' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'data.kota' => $teks(80),
            'data.pengadilan' => $teks(150),
            'data.lampiran_rab' => ['required', Rule::in(array_keys(PenyusunKontrak::LAMPIRAN_RAB))],
            'data.lampiran_gambar' => ['nullable', 'boolean'],

            'pasal' => ['required', 'array', 'min:1', 'max:60'],
            'pasal.*.kunci' => $teks(30),
            'pasal.*.judul' => $teks(200),
            'pasal.*.isi' => $teks(20000),
            'pasal.*.otomatis' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'nomor' => 'nomor kontrak', 'judul' => 'judul kontrak', 'nilai' => 'nilai kontrak', 'tanggal' => 'tanggal kontrak',
            'data.mulai' => 'tanggal mulai', 'data.selesai' => 'tanggal selesai',
        ];
    }
}
