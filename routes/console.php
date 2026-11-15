<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pendaftaran yang tidak dibayar 30 hari melepaskan email & kode timnya.
Schedule::command('saas:bersihkan-pendaftaran')->dailyAt('02:00');

// Tim demo dari halaman /demo dihapus permanen begitu masa berlakunya lewat.
Schedule::command('saas:bersihkan-demo')->everyTenMinutes()->withoutOverlapping();
