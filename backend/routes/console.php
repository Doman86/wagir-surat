<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat otomatis untuk tugas Kasi yang mendekati atau melewati tenggat.
Schedule::command('wagir:reminder-tenggat')->dailyAt('08:00');
