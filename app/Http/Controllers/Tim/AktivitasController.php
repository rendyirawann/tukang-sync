<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tim;

use App\Http\Resources\ActivityLogResource;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Izin;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Log aktivitas tim di panel web.
 *
 * Aturannya sama dengan API: pengelola melihat jejak seluruh anggota,
 * selain itu hanya jejaknya sendiri.
 */
class AktivitasController extends TimController
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'modul' => ['nullable', 'string', 'max:40'],
            'user_id' => ['nullable', 'uuid'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $user = $request->user();
        $semua = Izin::lihatAktivitasSemua($user);

        return view('tim.aktivitas.index', [
            'tim' => $this->tim(),
            'log' => ActivityLog::query()
                ->untukUser($semua ? ($filter['user_id'] ?? null) : $user->id)
                ->modul($filter['modul'] ?? null)
                ->periode($filter['dari'] ?? null, $filter['sampai'] ?? null)
                ->search($filter['q'] ?? null)
                ->latest('id')
                ->paginate(30)->withQueryString(),
            'filter' => $filter,
            'semua' => $semua,
            'modul' => ActivityLogResource::daftarModul(),
            'anggota' => $semua ? User::anggotaTim($this->tim()->id)->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    /** Dipanggil saat lonceng dibuka. */
    public function dibaca(Request $request): Response
    {
        $request->user()->forceFill(['notifikasi_dibaca_pada' => now()])->save();

        return response()->noContent();
    }
}
