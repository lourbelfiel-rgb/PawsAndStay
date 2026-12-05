<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function handle(Request $request, Closure $next): Response
    {
        $response = parent::handle($request, $next);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');

        return $response;
    }

    public function version(Request $request): ?string
    {
        $manifest = public_path('assets/manifest.json');

        return is_file($manifest) ? hash_file('sha256', $manifest) : null;
    }

    public function share(Request $request): array
    {
        return [...parent::share($request),
            'auth' => Inertia::always(fn () => ['user' => Auth::guard('web')->user(), 'admin' => Auth::guard('admin')->check()]),
            'flash' => fn () => $request->session()->get('message'),
            'services' => fn () => DB::table('services')->where('active', true)->orderBy('id')->get(),
        ];
    }
}
