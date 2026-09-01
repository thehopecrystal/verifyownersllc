<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:prune-unverified-accounts')->daily();
Schedule::command('payments:cancel-stale')->hourly();
Schedule::command('payments:reconcile')->daily();
Schedule::command('subscriptions:expire')->daily();
