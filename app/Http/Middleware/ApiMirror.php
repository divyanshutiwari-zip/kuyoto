<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Lets the mobile app use the SAME controllers as the website.
 * - A screen (Inertia page) comes back as  {ok, screen, data}
 * - An action (redirect + flash)  comes back as  {ok, message, data, errors}
 * So every web feature is automatically an API endpoint under /api/v1/app/* and /api/v1/creator/*.
 */
class ApiMirror
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('X-Inertia', 'true');
        $request->headers->set('Accept', 'application/json');
        $request->attributes->set('api', true);
        if (! $request->hasSession()) {
            $session = app('session')->driver('array');
            $session->start();
            $request->setLaravelSession($session);
        }
        $enabled = (array) setting('i18n.enabled_locales', array_keys(config('kuyoto.locales')));
        $lang = strtolower((string) ($request->query('lang') ?: preg_split('/[-_,;]/', (string) $request->header('Accept-Language'))[0]));
        if (in_array($lang, $enabled, true)) {
            app()->setLocale($lang);
        }

        $res = $next($request);

        if ($res instanceof JsonResponse && $res->headers->has('X-Inertia')) {
            $d = $res->getData(true);
            $props = $d['props'] ?? [];
            unset($props['errors']);

            return response()->json(['ok' => true, 'screen' => $d['component'] ?? null, 'data' => $props]);
        }
        if ($res instanceof RedirectResponse) {
            $s = $request->session();
            $errors = $s->get('errors')?->getBag('default')->toArray() ?: null;
            $error = $s->get('error');
            $path = parse_url($res->getTargetUrl(), PHP_URL_PATH) ?: '/';
            $unauth = ! $errors && ! $error && preg_match('#/login$#', $path);

            return response()->json(['ok' => ! $errors && ! $error && ! $unauth, 'message' => $error ?: $s->get('success') ?: ($unauth ? 'Unauthenticated.' : null), 'data' => $s->get('data'), 'errors' => $errors, 'redirect' => $path],
                $unauth ? 401 : ($errors || $error ? 422 : 200));
        }
        $res->headers->remove('X-Inertia');

        return $res;
    }
}
