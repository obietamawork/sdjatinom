<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('security.force_https') || $this->isSecure($request)) {
            return $next($request);
        }

        $baseUrl = rtrim((string) config('app.url'), '/');

        if (! str_starts_with($baseUrl, 'https://')) {
            abort(500, 'APP_URL harus menggunakan HTTPS ketika pemaksaan HTTPS aktif.');
        }

        return redirect()->away($baseUrl.$request->getRequestUri(), 308);
    }

    private function isSecure(Request $request): bool
    {
        if ($request->secure()) {
            return true;
        }

        $forwardedProtocol = strtolower((string) $request->header('X-Forwarded-Proto'));

        return in_array('https', array_map('trim', explode(',', $forwardedProtocol)), true);
    }
}
