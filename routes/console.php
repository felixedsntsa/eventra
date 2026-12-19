<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('queue:monitor default --max=1000')
    ->everyFiveMinutes()
    ->description('Monitor default queue backlog');

Schedule::command('queue:prune-failed --hours=168')
    ->daily()
    ->description('Prune failed jobs older than 7 days');

Schedule::command('queue:prune-batches --hours=48')
    ->daily()
    ->description('Prune completed job batches older than 48 hours');
