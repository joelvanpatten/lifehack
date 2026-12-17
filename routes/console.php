<?php

// use Illuminate\Foundation\Inspiring;
// use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Artisan::command('inspire', function () {
//     $this->comment(Inspiring::quote());
// })->purpose('Display an inspiring quote');

Schedule::command('quotes:calculate-and-store-ratios')->dailyAt('01:00');

// Monthly closes only change once a month; this run is self-guarding and makes
// at most one API call per resource per 24 hours.
Schedule::command('quotes:sync-monthly')->weeklyOn(0, '01:15');
