<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\UsePublicOrigin;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../src/backend/routes/web.php', commands: __DIR__.'/../src/backend/routes/console.php', health: '/up', then: function (): void {
        RateLimiter::for('auth', fn (Request $request) => [
            Limit::perMinutes(15, 10)->by($request->path().'|'.$request->ip().'|'.strtolower(trim((string) $request->input('email')))),
            Limit::perMinutes(15, 100)->by('total|'.$request->ip()),
        ]);
    })
    ->withCommands([__DIR__.'/../src/backend/app/Console/Commands'])
    ->withMiddleware(function (Middleware $middleware): void {
        // The local tunnel terminates HTTPS and forwards requests over loopback.
        $middleware->trustProxies(at: getenv('VERCEL') ? '*' : ['127.0.0.1', '::1']);
        $middleware->append(UsePublicOrigin::class);
        $middleware->web(append: [HandleInertiaRequests::class]);
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('admin*') ? '/admin' : '/dashboard');
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin*') ? '/admin/login' : route('login'));
    })
    ->withExceptions()
    ->create();

$app->useAppPath($app->basePath('src/backend/app'));
$app->useConfigPath($app->basePath('src/backend/config'));
$app->useDatabasePath($app->basePath('src/backend/database'));

if (getenv('VERCEL')) {
    $app->useStoragePath('/tmp/storage');
}

return $app;
