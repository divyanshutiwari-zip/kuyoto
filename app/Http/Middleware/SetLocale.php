<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $enabled = (array) setting('i18n.enabled_locales', array_keys(config('kuyoto.locales')));
        $user = $request->user('influencer') ?? $request->user('web');
        $locale = $request->query('lang') ?? $request->session()->get('locale') ?? $user?->locale ?? $request->cookie('kuyoto_locale') ?? setting('i18n.default_locale', 'en');
        app()->setLocale(in_array($locale, $enabled, true) ? $locale : ($enabled[0] ?? 'en'));

        return $next($request);
    }
}
