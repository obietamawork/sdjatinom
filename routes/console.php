<?php

use App\Console\Commands\AdminCreateCommand;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Register admin:create command
Artisan::command('admin:create', function () {
    $this->call(AdminCreateCommand::class);
})->purpose('Create or update an admin account');
