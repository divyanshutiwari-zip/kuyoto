<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\SocialController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Web;
use Illuminate\Support\Facades\Route;

// Hidden superadmin first, so the CMS catch-all can never shadow it.
require __DIR__.'/admin.php';

Route::get('/', [Web\PageController::class, 'home'])->name('home');
Route::get('/robots.txt', [Web\SeoFilesController::class, 'robots']);
Route::get('/llms.txt', [Web\SeoFilesController::class, 'llms']);
Route::get('/sitemap.xml', [Web\SeoFilesController::class, 'sitemap']);
Route::get('/manifest.webmanifest', [Web\SeoFilesController::class, 'manifest']);
Route::get('/lang/{locale}', [Web\PreferenceController::class, 'locale'])->name('locale')->where('locale', '[a-z]{2,4}');
Route::post('/preferences/theme', [Web\PreferenceController::class, 'theme'])->name('preferences.theme');

Route::middleware('throttle:search')->group(function () {
    Route::get('/creators', [Web\DirectoryController::class, 'index'])->name('creators.index');
    Route::post('/geo/locate', [Web\GeoController::class, 'locate'])->name('geo.locate')->middleware('throttle:30,1');
    Route::get('/geo/cities', [Web\GeoController::class, 'cities'])->name('geo.cities');
    Route::post('/cities/vote', [Web\GeoController::class, 'vote'])->name('cities.vote')->middleware('throttle:10,1');
    Route::get('/creators.json', [Web\DirectoryController::class, 'json'])->name('creators.json');
    Route::get('/@{username}', [Web\ProfileController::class, 'show'])->name('creators.show')->where('username', '[A-Za-z0-9_.]{3,30}');
    Route::get('/city/{city}', [Web\DirectoryController::class, 'city'])->name('creators.city');
    Route::get('/category/{category}', [Web\DirectoryController::class, 'category'])->name('creators.category');
    Route::get('/{city}/{category}-influencers', [Web\DirectoryController::class, 'cityCategory'])->name('creators.city_category')->where(['city' => '[a-z0-9-]+', 'category' => '[a-z0-9-]+']);
    Route::get('/locations.json', [Web\DirectoryController::class, 'locations'])->name('locations.json');
});
// v1.2 public add-ons
Route::get('/l/{username}', [Web\CommunityController::class, 'bio'])->name('bio.show')->where('username', '[A-Za-z0-9_.]{3,30}')->middleware('flag:link_in_bio');
Route::get('/l/{username}/go/{link}', [Web\CommunityController::class, 'go'])->name('bio.go')->whereNumber('link')->middleware(['flag:link_in_bio', 'throttle:60,1']);
Route::get('/cal/{username}/{token}.ics', [Web\CommunityController::class, 'ics'])->name('calendar.ics');
Route::get('/squad/{squad}', [Web\CommunityController::class, 'squad'])->name('squads.show')->middleware('flag:squads');
Route::get('/t/{code}', [Web\CommunityController::class, 'trackGo'])->name('track.go')->where('code', '[a-z0-9]{6,16}')->middleware('throttle:120,1');
Route::match(['get', 'post'], '/t/{code}/sale', [Web\CommunityController::class, 'trackSale'])->name('track.sale')->where('code', '[a-z0-9]{6,16}')->middleware('throttle:120,1')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::middleware('flag:events')->group(function () {
    Route::get('/events', [\App\Http\Controllers\Shared\EventController::class, 'publicIndex'])->name('events.index');
    Route::get('/events/{event}', [\App\Http\Controllers\Shared\EventController::class, 'publicShow'])->name('events.show');
});
Route::get('/leaderboard', [Web\CommunityController::class, 'leaderboard'])->name('leaderboard')->middleware('flag:leaderboard');
Route::get('/work', [Web\WorkController::class, 'index'])->name('work.index');
Route::get('/work/{slug}', [Web\WorkController::class, 'show'])->name('work.show');
Route::post('/e', [\App\Http\Controllers\Shared\UiEventController::class, 'store'])->name('ui.event')->middleware('throttle:60,1');
Route::middleware(\App\Http\Middleware\BlogGate::class)->group(function () {
    Route::get('/blog', [Web\BlogController::class, 'index'])->name('blog.index');
    Route::get('/blog/category/{slug}', [Web\BlogController::class, 'category'])->name('blog.category');
    Route::get('/blog/tag/{slug}', [Web\BlogController::class, 'tag'])->name('blog.tag');
    Route::get('/blog/author/{slug}', [Web\BlogController::class, 'author'])->name('blog.author');
    Route::get('/blog/{slug}', [Web\BlogController::class, 'show'])->name('blog.show');
    Route::post('/blog/{slug}/comments', [Web\BlogController::class, 'comment'])->name('blog.comment')->middleware('throttle:forms');
});
Route::get('/help', [Web\HelpController::class, 'index'])->name('help.index');
Route::get('/help/{slug}', [Web\HelpController::class, 'show'])->name('help.show');
Route::get('/kit/{slug}', [Web\MediaKitController::class, 'show'])->name('mediakit.show');
Route::get('/ads/{ad}/go', [Web\AdClickController::class, 'go'])->name('ads.click');

Route::middleware('throttle:forms')->group(function () {
    Route::post('/waitlist', [Web\WaitlistController::class, 'store'])->name('waitlist.store');
    Route::post('/forms/{slug}', [Web\FormController::class, 'submit'])->name('forms.submit');
    Route::post('/newsletter', [Web\FormController::class, 'newsletter'])->name('newsletter');
    Route::post('/affiliates', [Web\AffiliateController::class, 'store'])->name('affiliates.store');
    Route::post('/locations/suggest', [Web\DirectoryController::class, 'suggestTown'])->name('locations.suggest');
});
Route::get('/waitlist/you/{entry}', [Web\WaitlistController::class, 'show'])->name('waitlist.show');

// ---------- Auth (brand = web guard, creator = influencer guard) ----------
Route::middleware('guest:web')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->defaults('role', 'brand');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->defaults('role', 'brand');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register')->defaults('role', 'brand');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->defaults('role', 'brand');
});
Route::middleware('guest:influencer')->prefix('creator')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('creator.login')->defaults('role', 'creator');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->defaults('role', 'creator');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('creator.register')->defaults('role', 'creator');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->defaults('role', 'creator');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->defaults('role', 'brand');
Route::post('/creator/logout', [AuthController::class, 'logout'])->name('creator.logout')->defaults('role', 'creator');
Route::post('/otp/login', [OtpController::class, 'login'])->name('otp.login')->middleware('throttle:otp');
Route::post('/otp/send', [OtpController::class, 'send'])->name('otp.send')->middleware('throttle:otp');
Route::post('/otp/verify', [OtpController::class, 'verify'])->name('otp.verify')->middleware('throttle:otp');
Route::get('/forgot-password/{role}', [PasswordController::class, 'request'])->name('password.request')->where('role', 'brand|creator');
Route::post('/forgot-password/{role}', [PasswordController::class, 'email'])->name('password.email')->middleware('throttle:otp')->where('role', 'brand|creator');
Route::get('/reset-password/{role}/{token}', [PasswordController::class, 'reset'])->name('password.reset')->where('role', 'brand|creator');
Route::post('/reset-password/{role}', [PasswordController::class, 'update'])->name('password.update')->middleware('throttle:otp')->where('role', 'brand|creator');
Route::get('/auth/google/{role}', [SocialController::class, 'redirect'])->name('google.redirect')->where('role', 'brand|creator');
Route::get('/auth/google/callback', [SocialController::class, 'callback'])->name('google.callback');

// ---------- Payments ----------
Route::post('/payments/{payment}/confirm', [PaymentController::class, 'confirm'])->name('payments.confirm');
Route::get('/payments/{payment}/return', [PaymentController::class, 'return'])->name('payments.return');
Route::get('/payments/{payment}/fake', [PaymentController::class, 'fake'])->name('payments.fake');
Route::get('/webhooks/whatsapp', [Web\WhatsAppController::class, 'verify'])->middleware('flag:whatsapp_bot');
Route::post('/webhooks/whatsapp', [Web\WhatsAppController::class, 'receive'])->name('webhooks.whatsapp')->middleware(['flag:whatsapp_bot', 'throttle:240,1']);
Route::post('/webhooks/{gateway}', [PaymentController::class, 'webhook'])->name('webhooks.payment')->where('gateway', 'razorpay|cashfree|upigateway|fake');
Route::get('/chat/attachment/{message}', [\App\Http\Controllers\ChatAttachmentController::class, 'show'])->name('chat.attachment');

require __DIR__.'/brand.php';
require __DIR__.'/creator.php';

// ---------- CMS pages (for-brands, for-creators, waitlist, about, legal, …) — keep last ----------
Route::get('/{slug}', [Web\PageController::class, 'show'])->name('page')->where('slug', '[a-z0-9][a-z0-9-]*');
