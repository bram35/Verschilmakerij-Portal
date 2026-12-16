<?php

return [
    /*
    | Grootste bestand dat iemand in "Mijn bestanden" mag zetten, in megabytes.
    | Bestanden worden in kleine stukjes geüpload, dus de PHP-limieten
    | (upload_max_filesize en post_max_size) maken hiervoor niet uit.
    */
    'max_upload_mb' => (int) env('PORTAL_MAX_UPLOAD_MB', 10240),

    /*
    | Grootte van één stukje bij het uploaden, in megabytes. Wordt automatisch
    | kleiner gemaakt als de PHP-limieten van de server lager zijn.
    */
    'chunk_mb' => (int) env('PORTAL_CHUNK_MB', 8),

    /*
    | Microsoft 365: aanwezigheid uit Outlook-agenda's (via Microsoft Graph).
    | Maak hiervoor een app-registratie in Microsoft Entra met de
    | toepassingsmachtiging Calendars.ReadBasic. Leeg laten = uitgeschakeld.
    */
    'ms365' => [
        'tenant_id' => env('MS365_TENANT_ID'),
        'client_id' => env('MS365_CLIENT_ID'),
        'client_secret' => env('MS365_CLIENT_SECRET'),
    ],

    /*
    | Tijdzone voor aanwezigheid ("vandaag", werkdagen, tijden).
    */
    'timezone' => env('PORTAL_TIMEZONE', 'Europe/Amsterdam'),
];
