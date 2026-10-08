<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// The application lives next to this folder in development (.. = project root)
// and in `sdn1jatinom-app` beside public_html on shared hosting.
$base = is_dir(__DIR__.'/../vendor') ? __DIR__.'/..' : __DIR__.'/../sdn1jatinom-app';

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $base.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $base.'/bootstrap/app.php';

$app->handleRequest(Request::capture());
