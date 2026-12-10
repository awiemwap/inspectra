<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(
    'inspectra:generate-tasks',
    [
        '01m9f4n8554yk8d1ese56a4p4x',
        'inspector@example.test',
        '--limit' => 30,
    ]
)
    ->name('inspectra-generate-tasks-demo-a')
    ->everyMinute()
    ->withoutOverlapping(10);