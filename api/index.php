<?php

$defaults = [
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'SESSION_DRIVER' => 'cookie',
    'SESSION_SECURE_COOKIE' => 'true',
    'CACHE_STORE' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'ADMIN_EMAIL' => 'admin@pawsandstay.test',
    'ADMIN_PASSWORD' => 'PawsAdmin#2026',
    'LOG_CHANNEL' => 'stderr',
    'APP_PACKAGES_CACHE' => '/tmp/bootstrap/packages.php',
    'APP_SERVICES_CACHE' => '/tmp/bootstrap/services.php',
    'APP_CONFIG_CACHE' => '/tmp/bootstrap/config.php',
    'APP_ROUTES_CACHE' => '/tmp/bootstrap/routes.php',
    'APP_EVENTS_CACHE' => '/tmp/bootstrap/events.php',
];
if (empty(getenv('APP_URL')) || str_contains((string) getenv('APP_URL'), '127.0.0.1')) {
    $host = getenv('VERCEL_PROJECT_PRODUCTION_URL') ?: getenv('VERCEL_URL');
    if ($host) {
        $defaults['APP_URL'] = 'https://'.$host;
    }
}
$external = getenv('DB_CONNECTION') && getenv('DB_CONNECTION') !== 'sqlite';
if (! $external) {
    $defaults['DB_CONNECTION'] = 'sqlite';
    $defaults['DB_DATABASE'] = '/tmp/pawsandstay.sqlite';
}
if (empty(getenv('APP_KEY'))) {
    $seed = getenv('VERCEL_PROJECT_ID') ?: 'pawsandstay';
    $defaults['APP_KEY'] = 'base64:'.base64_encode(hash('sha256', 'pawsandstay|'.$seed, true));
}
foreach ($defaults as $key => $value) {
    if (getenv($key) === false || getenv($key) === '') {
        putenv("$key=$value");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

foreach (['/tmp/bootstrap', '/tmp/storage/framework/views', '/tmp/storage/framework/cache/data', '/tmp/storage/framework/sessions', '/tmp/storage/logs', '/tmp/storage/app/private'] as $dir) {
    is_dir($dir) || mkdir($dir, 0775, true);
}

define('LARAVEL_START', microtime(true));

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';

$database = (string) getenv('DB_DATABASE');
if (! $external && ! is_file($database)) {
    touch($database);
    $app->make(Illuminate\Contracts\Console\Kernel::class)->call('migrate', ['--force' => true]);
} elseif ($external && getenv('AUTO_MIGRATE') === '1') {
    $app->make(Illuminate\Contracts\Console\Kernel::class)->call('migrate', ['--force' => true]);
}

$app->handleRequest(Illuminate\Http\Request::capture());
