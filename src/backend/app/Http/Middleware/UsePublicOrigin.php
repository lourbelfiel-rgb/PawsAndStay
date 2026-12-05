<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UsePublicOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        $origin = parse_url((string) config('app.url'));
        // Tunnelmole can omit TLS metadata; use the configured origin only on its local connection.
        if (in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            && ($origin['scheme'] ?? null) === 'https'
            && $request->getHost() === ($origin['host'] ?? null)) {
            $request->headers->set('X-Forwarded-Proto', 'https');
            $request->headers->set('X-Forwarded-Port', (string) ($origin['port'] ?? 443));
        }

        return $next($request);
    }
}
