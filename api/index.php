<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$isVercel = isset($_SERVER['VERCEL']) || isset($_ENV['VERCEL']) || getenv('VERCEL') !== false;

if ($isVercel) {
    // Prevent Symfony Request::getBaseUrl() from stripping '/api' on '/api/*' requests
    // because Vercel invokes this entrypoint at '/api/index.php'.
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['PHP_SELF'] = '/index.php';

    $writableDirectories = [
        '/tmp/storage/app/private',
        '/tmp/storage/app/public',
        '/tmp/storage/framework/cache/data',
        '/tmp/storage/framework/sessions',
        '/tmp/storage/framework/views',
        '/tmp/storage/logs',
        '/tmp/bootstrap/cache',
    ];

    foreach ($writableDirectories as $directory) {
        if (! is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }
    }

    $runtimeEnvDefaults = [
        'VIEW_COMPILED_PATH' => '/tmp/storage/framework/views',
        'APP_CONFIG_CACHE' => '/tmp/bootstrap/cache/config.php',
        'APP_ROUTES_CACHE' => '/tmp/bootstrap/cache/routes-v7.php',
        'APP_EVENTS_CACHE' => '/tmp/bootstrap/cache/events.php',
        'APP_SERVICES_CACHE' => '/tmp/bootstrap/cache/services.php',
    ];

    foreach ($runtimeEnvDefaults as $key => $value) {
        if (getenv($key) === false && ! isset($_ENV[$key]) && ! isset($_SERVER[$key])) {
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
}

if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

if ($isVercel) {
    $app->useStoragePath('/tmp/storage');
}

$app->handleRequest(Request::capture());
