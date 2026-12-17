<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = (array) config('locales.supported', ['en']);
        $requested = $request->query('lang') ?: $request->header('Accept-Language', '');

        $locale = strtolower(substr(trim((string) $requested), 0, 2));

        if (! in_array($locale, $supported, true)) {
            $locale = (string) config('locales.default', 'en');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
