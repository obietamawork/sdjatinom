<?php

use App\Console\Commands\AdminCreateCommand;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Register admin:create command
Artisan::command('admin:create', function () {
    $this->call(AdminCreateCommand::class);
})->purpose('Create or update an admin account');

// Delete abandoned PPDB drafts and their private documents. On shared hosting this
// runs from a cPanel cron entry calling `php artisan schedule:run` (see docs/40).
Schedule::command('model:prune')->daily();
