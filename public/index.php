<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Where the rest of the site lives. Two layouts work without editing this file:
//   1. the domain points at amka-shop/public (this file's normal place)
//   2. this folder's files were copied into public_html, next to a folder called amka-shop
$base = is_file(__DIR__.'/../vendor/autoload.php') ? __DIR__.'/..' : __DIR__.'/../amka-shop';

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $base.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $base.'/bootstrap/app.php';

// Photos upload into this folder, whichever layout is used
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
