<?php

use App\Services\LicenseService;
use App\Services\UpdateService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('scheduler:heartbeat', function () {
    Cache::put('scheduler_last_ran_at', now());
})->purpose('Record a heartbeat used to verify the scheduler is running')
    ->everyMinute();

// With QUEUE_CONNECTION=database every queued job (SMS, emails, notifications)
// just sits in the jobs table until a worker runs. Hosts without Supervisor
// only have the schedule:run cron, so drain the queue from here each minute;
// a Supervisor worker can run alongside safely. Site Settings → Queue Setup
// shows whether a worker is actually checking in.
// The queue name follows .env (e.g. DB_QUEUE for the database driver), the
// same value Advance → Queue Setup shows.
Schedule::command('queue:work --queue='.config('queue.connections.'.config('queue.default').'.queue', 'default')
        .' --stop-when-empty --max-time=55 --sleep=3')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->runInBackground();

Artisan::command('license:check', function () {
    app(LicenseService::class)->check();
})->purpose('Re-validate the license with the remote server')
    ->daily();

Artisan::command('app:auto-update', function () {
    app(UpdateService::class)->run();
})->purpose('Check for and automatically apply application updates')
    ->hourly()
    ->withoutOverlapping();
