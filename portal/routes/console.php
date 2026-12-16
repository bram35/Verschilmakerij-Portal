<?php

use App\Support\Microsoft365Calendar;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Aanwezigheid uit Microsoft 365 bijwerken. Werkt ook zonder cronjob: bij het
// openen van het portaal wordt dit op de achtergrond gedaan als het nodig is.
Artisan::command('portal:agenda', function (Microsoft365Calendar $calendar) {
    if (! Microsoft365Calendar::configured()) {
        $this->error('Vul eerst MS365_TENANT_ID, MS365_CLIENT_ID en MS365_CLIENT_SECRET in je .env in.');

        return 1;
    }

    $result = $calendar->syncAll();
    $this->info("Bijgewerkt: {$result['synced']} agenda's. Niet gevonden: {$result['failed']}.");

    return 0;
})->purpose('Haal de aanwezigheid van iedereen op uit Microsoft 365');

Schedule::call(fn (Microsoft365Calendar $calendar) => $calendar->refreshWhenStale(10))
    ->everyFifteenMinutes()
    ->name('agenda-bijwerken')
    ->withoutOverlapping();
