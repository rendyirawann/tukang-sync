<?php

declare(strict_types=1);

namespace App\Services\Tim;

use App\Enums\StatusKegiatan;
use App\Enums\StatusShopDrawing;
use App\Models\ActivityLog;
use App\Models\Kegiatan;
use App\Models\ShopDrawing;
use App\Models\ShopDrawingRevisi;
use App\Models\Team;
use App\Models\User;
use App\Support\Izin;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Isi lonceng notifikasi panel tim.
 *
 * Dua macam: `tugas` (hal yang menunggu tindakan, tampil sampai selesai) dan
 * `kabar` (kejadian baru sejak lonceng terakhir dibuka). Pelaksana tidak
 * boleh melihat jejak anggota lain, jadi kabarnya hanya hasil tinjauan atas
 * gambar yang ia unggah sendiri.
 *
 * @phpstan-type Kabar array{ikon: string, judul: string, ket: string, waktu: CarbonInterface|null, url: string}
 */
final class NotifikasiTim
{
    private const MAKS_KABAR = 8;

    /** @return array{tugas: list<array<string, string>>, kabar: list<array<string, mixed>>, belum_dibaca: int} */
    public function untuk(User $user, Team $tim): array
    {
        $sejak = $user->notifikasi_dibaca_pada ?? now()->subWeek();
        $kabar = array_map(
            fn (array $k) => $k + ['baru' => $k['waktu']?->gt($sejak) ?? false],
            Izin::lihatAktivitasSemua($user) ? $this->aktivitasAnggota($user, $tim) : $this->hasilTinjauan($user, $tim),
        );

        return [
            'tugas' => $this->tugas($user, $tim),
            'kabar' => $kabar,
            'belum_dibaca' => count(array_filter(array_column($kabar, 'baru'))),
        ];
    }

    /** @return list<array<string, string>> */
    private function tugas(User $user, Team $tim): array
    {
        $tugas = [];
        $sisa = $tim->sisaHari();

        if (Izin::kelolaLangganan($user) && ! $tim->lifetime && $sisa !== null && $sisa <= 7) {
            $tugas[] = [
                'ikon' => 'ki-wallet', 'judul' => $sisa > 0 ? "Langganan berakhir {$sisa} hari lagi" : 'Masa langganan berakhir',
                'url' => route('tim.langganan.index', $tim->slug),
            ];
        }

        if (Izin::isiLogHarian($user) && ($n = $this->proyekBelumLapor()->count()) > 0) {
            $tugas[] = [
                'ikon' => 'ki-notepad-edit', 'judul' => "{$n} proyek berjalan belum ada laporan hari ini",
                'url' => route('tim.laporan.index', $tim->slug),
            ];
        }

        [$status, $kalimat] = Izin::tinjauShopDrawing($user)
            ? [StatusShopDrawing::Diajukan, 'shop drawing menunggu tinjauan Anda']
            : [StatusShopDrawing::Revisi, 'shop drawing perlu direvisi'];

        if (Izin::unggahShopDrawing($user) && ($n = ShopDrawing::whereHas('kegiatan')->where('status', $status)->count()) > 0) {
            $tugas[] = [
                'ikon' => 'ki-design-frame', 'judul' => "{$n} {$kalimat}",
                'url' => route('tim.gambar.index', [$tim->slug, 'status' => $status->value]),
            ];
        }

        return $tugas;
    }

    /** @return Collection<int, Kegiatan> */
    public function proyekBelumLapor(): Collection
    {
        return Kegiatan::where('status', StatusKegiatan::Berjalan)
            ->whereDoesntHave('logHarian', fn ($q) => $q->whereDate('tanggal', now()->toDateString()))
            ->orderBy('nama')->get(['id', 'nama'])->toBase();
    }

    /** @return list<Kabar> */
    private function aktivitasAnggota(User $user, Team $tim): array
    {
        $log = ActivityLog::query()
            ->where('berhasil', true)->where('modul', '!=', 'auth')
            ->whereNotNull('user_id')->where('user_id', '!=', $user->id)
            ->latest('id')->limit(self::MAKS_KABAR)->get();

        $masihAda = Kegiatan::whereKey($log->map->kegiatanId()->filter()->unique()->all())->pluck('id')->flip();

        return $log->toBase()->map(fn (ActivityLog $l) => [
            'ikon' => $l->ikon(),
            'judul' => $l->aksi.($l->subjek_label ? ': '.$l->subjek_label : ''),
            'ket' => (string) $l->user_nama,
            'waktu' => $l->created_at,
            // Proyeknya bisa saja sudah dihapus setelah kejadian ini.
            'url' => $masihAda->has($l->kegiatanId())
                ? route('tim.proyek.show', [$tim->slug, $l->kegiatanId(), 'tab' => $l->tabProyek()])
                : route('tim.aktivitas.index', $tim->slug),
        ])->values()->all();
    }

    /** @return list<Kabar> */
    private function hasilTinjauan(User $user, Team $tim): array
    {
        return ShopDrawingRevisi::query()
            ->with('shopDrawing:id,kegiatan_id,nomor,judul')
            ->whereHas('shopDrawing.kegiatan')
            ->where('uploaded_by', $user->id)
            ->whereNotNull('ditinjau_pada')
            ->latest('ditinjau_pada')->limit(self::MAKS_KABAR)->get()->toBase()
            ->map(fn (ShopDrawingRevisi $r) => [
                'ikon' => 'ki-design-frame',
                'judul' => "{$r->shopDrawing->nomor} {$r->label()}: {$r->status->label()}",
                'ket' => $r->shopDrawing->judul,
                'waktu' => $r->ditinjau_pada instanceof Carbon ? $r->ditinjau_pada : null,
                'url' => route('tim.proyek.gambar.show', [$tim->slug, $r->shopDrawing->kegiatan_id, $r->shop_drawing_id]),
            ])->values()->all();
    }
}
