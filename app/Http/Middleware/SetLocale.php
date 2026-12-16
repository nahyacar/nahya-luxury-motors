<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Resolve the interface language from (in order):
     *  1. an explicit ?locale= query parameter,
     *  2. the session (web requests),
     *  3. the Accept-Language header (API requests only),
     *  4. the application default (Arabic).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->query('locale')
            ?? ($request->hasSession() ? $request->session()->get('locale') : null)
            ?? ($request->is('api/*') ? $this->fromAcceptLanguage($request) : null)
            ?? showroom_default_locale();

        if (! in_array($locale, config('app.available_locales', []), true)) {
            $locale = showroom_default_locale();
        }

        App::setLocale($locale);

        if ($request->hasSession() && $request->session()->get('locale') !== $locale) {
            $request->session()->put('locale', $locale);
        }

        return $next($request);
    }

    private function fromAcceptLanguage(Request $request): ?string
    {
        $header = strtolower($request->header('Accept-Language', ''));

        foreach (explode(',', $header) as $part) {
            $candidate = substr(trim(explode(';', $part)[0]), 0, 2);

            if (in_array($candidate, config('app.available_locales', []), true)) {
                return $candidate;
            }
        }

        return null;
    }
}
