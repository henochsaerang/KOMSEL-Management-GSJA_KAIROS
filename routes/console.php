<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:check-overdue-oikos')->daily();

Schedule::command('app:reminder-leader')->everyMinute()->timezone('Asia/Makassar');

Schedule::command('kunjungan:check-expired')->dailyAt('23:59');

// FASE 1: Hitung skor dan generate antrean master (Setiap Senin jam 00:00)
Schedule::command('kunjungan:generate-priority')->weeklyOn(1, '00:00')->timezone('Asia/Makassar');

// FASE 2: Distribusi jatah ke Leader/Partner (Setiap Senin jam 00:10)
Schedule::command('kunjungan:generate-round-robin')->weeklyOn(1, '00:10')->timezone('Asia/Makassar');