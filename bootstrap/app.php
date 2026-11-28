<?php

use App\Http\Middleware\AdminArea;
use App\Http\Middleware\AdminTwoFactor;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\HandleRedirects;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\TrackActivity;
use App\Http\Middleware\TrackAffiliate;
use App\Http\Middleware\ApiKeyAuth;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function () {
            // Public uploads without the session/cookie stack (fast) — only used when public/storage link is missing.
            \Illuminate\Support\Facades\Route::get('/storage/{path}', [\App\Http\Controllers\Web\StorageController::class, 'show'])
                ->where('path', '.*')->middleware('throttle:600,1')->name('storage.fallback');
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->encryptCookies(except: ['kuyoto_theme', 'kuyoto_geo', 'kuyoto_did']);
        $middleware->prepend(\App\Http\Middleware\ShieldMiddleware::class);
        $middleware->web(append: [
            SetLocale::class,
            HandleRedirects::class,
            TrackAffiliate::class,
            \App\Http\Middleware\Attribution::class,
            TrackActivity::class,
            HandleInertiaRequests::class,
            SecurityHeaders::class,
        ]);
        $middleware->alias([
            'admin.area' => AdminArea::class,
            'admin.2fa' => AdminTwoFactor::class,
            'account.active' => EnsureAccountActive::class,
            'api.key' => ApiKeyAuth::class,
            'flag' => \App\Http\Middleware\RequireFeature::class,
            'team' => \App\Http\Middleware\TeamAccess::class,
            'api.mirror' => \App\Http\Middleware\ApiMirror::class,
            'api.token' => \App\Http\Middleware\TokenAuth::class,
            

        ]);
       
        $middleware->prependToPriorityList(\Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class, \App\Http\Middleware\TokenAuth::class);
        $middleware->prependToPriorityList(\App\Http\Middleware\TokenAuth::class, \App\Http\Middleware\ApiMirror::class);
        $middleware->redirectGuestsTo(function (Request $request) {
            $admin = trim((string) config('kuyoto.admin_path'), '/');
            if ($admin !== '' && $request->is($admin, $admin.'/*')) {
                return route('admin.login');
            }

            return $request->is('creator', 'creator/*') ? route('creator.login') : route('login');
        });
        $middleware->redirectUsersTo(fn (Request $r) => $r->is('creator/*') ? route('creator.home') : route('brand.home'));
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->respond(function ($response, $e, Request $request) {
            $status = $response->getStatusCode();
            if (! app()->hasDebugModeEnabled() && in_array($status, [403, 404, 419, 429, 500, 503], true) && ! $request->expectsJson() && ! $request->is('api/*')) {
                return \Inertia\Inertia::render('Error', ['status' => $status])->toResponse($request)->setStatusCode($status);
            }

            return $response;
        });
    })->create();
