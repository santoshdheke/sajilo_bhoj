<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Prepaid subscriptions (restaurants and shops): take hourly plan charges, pause the ones that ran out.
Schedule::command('billing:settle')->hourly()->withoutOverlapping();

// Daily database backup (see App\Console\Commands\BackupDatabase).
Schedule::command('db:backup')->dailyAt('02:00')->withoutOverlapping();
