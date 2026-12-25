<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Models\Team;
use App\Models\User;
use App\Services\Tim\NotifikasiTim;
use Illuminate\View\View;

/** Mengisi lonceng notifikasi di kepala panel tim. */
class PanelTimComposer
{
    public function __construct(private readonly NotifikasiTim $notifikasi) {}

    public function compose(View $view): void
    {
        $user = auth()->user();
        $tim = $view->getData()['tim'] ?? null;

        $view->with('notifikasi', $user instanceof User && $tim instanceof Team
            ? $this->notifikasi->untuk($user, $tim)
            : ['tugas' => [], 'kabar' => [], 'belum_dibaca' => 0]);
    }
}
