<?php

use App\Http\Controllers\Api\AppController;
use App\Http\Controllers\Api\V1Controller;
use App\Http\Controllers\Web;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| /api/v1 — one API for the mobile app (Flutter) and partners. See docs/API.md
|--------------------------------------------------------------------------
| 1. Partner read API   : X-Api-Key header (flag `api_access`)
| 2. Mobile app         : Bearer token from /auth/{role}/login. Every brand screen/action of the website
|                         is mirrored under /api/v1/app/*, every creator one under /api/v1/creator/*.
*/

// 1) Partner read API (key required, scoped abilities, per-key rate limit).
Route::prefix('v1/partner')->middleware(['api.key', 'throttle:api'])->group(function () {
    Route::get('/creators', [V1Controller::class, 'creators']);
    Route::get('/creators/{username}', [V1Controller::class, 'creator']);
    Route::get('/categories', [V1Controller::class, 'categories']);
    Route::get('/locations', [V1Controller::class, 'locations']);
});

Route::prefix('v1')->middleware(['api.mirror', 'throttle:api'])->group(function () {
    // 2a) App start-up + sign-in
    Route::get('/bootstrap', [AppController::class, 'bootstrap']);
    Route::middleware('throttle:20,1')->where(['role' => 'brand|creator'])->group(function () {
        Route::post('/auth/{role}/login', [AppController::class, 'login']);
        Route::post('/auth/{role}/register', [AppController::class, 'register']);
        Route::post('/auth/{role}/otp/send', [AppController::class, 'otpSend']);
        Route::post('/auth/{role}/otp/login', [AppController::class, 'otpLogin']);
        Route::post('/auth/{role}/forgot-password', [\App\Http\Controllers\Auth\PasswordController::class, 'email']);
    });
    Route::middleware('api.token')->group(function () {
        Route::get('/me', [AppController::class, 'me']);
        Route::post('/auth/logout', [AppController::class, 'logout']);
        Route::post('/devices', [AppController::class, 'device']);
        Route::delete('/devices', [AppController::class, 'forgetDevice']);
    });

    // 2b) Public content (no login)
    Route::prefix('site')->middleware('api.token:optional')->group(function () {
        Route::get('/pages/{slug}', [Web\PageController::class, 'show'])->where('slug', '[a-z0-9][a-z0-9-]*');
        Route::get('/home', [Web\PageController::class, 'home']);
        Route::get('/creators', [Web\DirectoryController::class, 'index']);
        Route::get('/creators/{username}', [Web\ProfileController::class, 'show'])->where('username', '[A-Za-z0-9_.]{3,30}');
        Route::get('/city/{city}', [Web\DirectoryController::class, 'city']);
        Route::get('/category/{category}', [Web\DirectoryController::class, 'category']);
        Route::get('/locations', [Web\DirectoryController::class, 'locations']);
        Route::get('/blog', [Web\BlogController::class, 'index']);
        Route::get('/blog/{slug}', [Web\BlogController::class, 'show']);
        Route::get('/help', [Web\HelpController::class, 'index']);
        Route::get('/help/{slug}', [Web\HelpController::class, 'show']);
        Route::get('/leaderboard', [Web\CommunityController::class, 'leaderboard'])->middleware('flag:leaderboard');
        Route::get('/squads/{squad}', [Web\CommunityController::class, 'squad'])->middleware('flag:squads');
        Route::get('/bio/{username}', [Web\CommunityController::class, 'bio'])->middleware('flag:link_in_bio');
        Route::get('/events', [\App\Http\Controllers\Shared\EventController::class, 'publicIndex'])->middleware('flag:events');
        Route::get('/events/{event}', [\App\Http\Controllers\Shared\EventController::class, 'publicShow'])->middleware('flag:events');
        Route::post('/waitlist', [Web\WaitlistController::class, 'store']);
        Route::post('/forms/{slug}', [Web\FormController::class, 'submit']);
    });

    // 2c) Brand app + creator app: the full web apps, as JSON.
    Route::name('api.')->middleware('api.token:brand')->group(base_path('routes/brand.php'));
    Route::name('api.')->middleware('api.token:creator')->group(base_path('routes/creator.php'));
    Route::name('api.')->middleware('api.token')->group(function () {
        Route::post('/payments/{payment}/confirm', [\App\Http\Controllers\PaymentController::class, 'confirm'])->name('payments.confirm');
        Route::post('/otp/send', [\App\Http\Controllers\Auth\OtpController::class, 'send'])->name('otp.send');
        Route::post('/otp/verify', [\App\Http\Controllers\Auth\OtpController::class, 'verify'])->name('otp.verify');
    });
});
