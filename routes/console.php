<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Jobs\RefreshOAuthTokenJob;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new RefreshOAuthTokenJob())->everyFiveMinutes();
Schedule::command('email:sync-mailboxes')->everyFiveMinutes();
Schedule::command('email:download-pending')->everyFiveMinutes();
Schedule::command('gmail:sync')->everyFiveMinutes();

