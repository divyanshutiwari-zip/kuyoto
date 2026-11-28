<?php

use App\Http\Controllers\Creator as C;
use App\Http\Controllers\Shared as S;
use Illuminate\Support\Facades\Route;

/* Creator web-app (guard: influencer). */
Route::prefix('creator')->name('creator.')->middleware(['auth:influencer', 'account.active:influencer', \App\Http\Middleware\CreatorView::class])->group(function () {
    Route::get('/', [C\HomeController::class, 'index'])->name('home');
    Route::put('/dashboard-prefs', [C\HomeController::class, 'prefs'])->name('prefs');
    Route::get('/onboarding', [C\HomeController::class, 'onboarding'])->name('onboarding');
    Route::get('/me', [S\MeController::class, 'show'])->name('me');

    Route::get('/profile', [C\ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [C\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/photo', [C\ProfileController::class, 'photo'])->name('profile.photo');
    Route::post('/profile/socials', [C\ProfileController::class, 'social'])->name('profile.social');
    Route::delete('/profile/socials/{platform}', [C\ProfileController::class, 'removeSocial'])->name('profile.social.destroy');
    Route::put('/profile/audience', [C\ProfileController::class, 'audience'])->name('profile.audience');
    Route::post('/profile/availability', [C\ProfileController::class, 'availability'])->name('profile.availability');
    Route::delete('/profile/availability/{block}', [C\ProfileController::class, 'removeBlock'])->name('profile.availability.destroy');

    Route::get('/portfolio', [C\PortfolioController::class, 'index'])->name('portfolio');
    Route::post('/portfolio', [C\PortfolioController::class, 'store'])->name('portfolio.store');
    Route::put('/portfolio/{portfolio}', [C\PortfolioController::class, 'update'])->name('portfolio.update');
    Route::delete('/portfolio/{portfolio}', [C\PortfolioController::class, 'destroy'])->name('portfolio.destroy');
    Route::post('/portfolio/reorder', [C\PortfolioController::class, 'reorder'])->name('portfolio.reorder');

    Route::get('/rates', [C\RateController::class, 'index'])->name('rates');
    Route::post('/rates', [C\RateController::class, 'store'])->name('rates.store');
    Route::delete('/rates/{rate}', [C\RateController::class, 'destroy'])->name('rates.destroy');
    Route::post('/rates/extras', [C\RateController::class, 'extra'])->name('rates.extra');
    Route::delete('/rates/extras/{extra}', [C\RateController::class, 'removeExtra'])->name('rates.extra.destroy');
    Route::get('/rates/suggest/{deliverable}', [C\RateController::class, 'suggest'])->name('rates.suggest');

    Route::get('/bookings', [C\BookingController::class, 'index'])->name('bookings');
    Route::get('/bookings/{booking}', [C\BookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking}/{action}', [C\BookingController::class, 'act'])->name('bookings.act')->where('action', 'accept|counter|reject|start|deliver|cancel|dispute|review');
    Route::get('/campaigns', [C\CampaignController::class, 'index'])->name('campaigns');
    Route::get('/campaigns/{campaign}', [C\CampaignController::class, 'show'])->name('campaigns.show');
    Route::post('/campaigns/{campaign}/apply', [C\CampaignController::class, 'apply'])->name('campaigns.apply');

    Route::get('/earnings', [C\EarningsController::class, 'index'])->name('earnings');
    Route::post('/earnings/payout', [C\EarningsController::class, 'payout'])->name('earnings.payout');
    Route::post('/earnings/accounts', [C\EarningsController::class, 'account'])->name('earnings.account');
    Route::delete('/earnings/accounts/{account}', [C\EarningsController::class, 'removeAccount'])->name('earnings.account.destroy');
    Route::post('/earnings/dues', [C\EarningsController::class, 'payDues'])->name('earnings.dues');

    Route::get('/moderation', [C\ModerationController::class, 'index'])->name('moderation');
    Route::post('/moderation/{strike}/appeal', [C\ModerationController::class, 'appeal'])->name('moderation.appeal')->middleware('throttle:forms');

    // Management tool (plan-gated, 14-day trial)
    Route::get('/tool', [C\ToolController::class, 'index'])->name('tool');
    Route::post('/tool/trial', [C\ToolController::class, 'trial'])->name('tool.trial');
    Route::get('/tool/{resource}', [C\ToolController::class, 'list'])->name('tool.list')->where('resource', 'content|deals|invoices|ledger|tasks');
    Route::post('/tool/{resource}', [C\ToolController::class, 'store'])->name('tool.store')->where('resource', 'content|deals|invoices|ledger|tasks');
    Route::put('/tool/{resource}/{id}', [C\ToolController::class, 'update'])->name('tool.update')->where('resource', 'content|deals|invoices|ledger|tasks');
    Route::delete('/tool/{resource}/{id}', [C\ToolController::class, 'destroy'])->name('tool.destroy')->where('resource', 'content|deals|invoices|ledger|tasks');
    Route::get('/tool/invoices/{id}/pdf', [C\ToolController::class, 'invoicePdf'])->name('tool.invoice.pdf');
    Route::get('/tool-media-kit', [C\ToolController::class, 'mediaKit'])->name('tool.mediakit');
    Route::put('/tool-media-kit', [C\ToolController::class, 'saveMediaKit'])->name('tool.mediakit.save');
    Route::post('/tool-ai/captions', [C\ToolController::class, 'captions'])->name('tool.ai.captions')->middleware('throttle:10,1');
    Route::get('/tool-analytics', [C\ToolController::class, 'analytics'])->name('tool.analytics');

    Route::get('/plan', [S\PlanController::class, 'show'])->name('plan');
    Route::post('/plan/{plan}', [S\PlanController::class, 'subscribe'])->name('plan.subscribe');
    Route::get('/chat', [S\ChatController::class, 'index'])->name('chat')->middleware('flag:chat');
    Route::get('/chat/{conversation}', [S\ChatController::class, 'show'])->name('chat.show')->middleware('flag:chat');
    Route::get('/chat/{conversation}/poll', [S\ChatController::class, 'poll'])->name('chat.poll')->middleware('flag:chat');
    Route::post('/chat/{conversation}', [S\ChatController::class, 'send'])->name('chat.send')->middleware('throttle:chat')->middleware('flag:chat');
    Route::get('/ads', [S\AdController::class, 'index'])->name('ads');
    Route::get('/ads/new', [S\AdController::class, 'create'])->name('ads.create');
    Route::post('/ads', [S\AdController::class, 'store'])->name('ads.store');
    Route::post('/ads/{ad}/pay', [S\AdController::class, 'pay'])->name('ads.pay');
    Route::post('/ads/{ad}/toggle', [S\AdController::class, 'toggle'])->name('ads.toggle');
    Route::post('/sponsored-posts/{package}', [S\AdController::class, 'orderPost'])->name('sponsored.order');
    Route::get('/notifications', [S\NotificationController::class, 'index'])->name('notifications');
    Route::get('/pulse', [S\PulseController::class, 'pulse'])->name('pulse')->middleware('throttle:90,1');
    Route::post('/push/subscribe', [S\PulseController::class, 'subscribe'])->name('push.subscribe')->middleware('throttle:20,1');
    Route::post('/push/unsubscribe', [S\PulseController::class, 'unsubscribe'])->name('push.unsubscribe')->middleware('throttle:20,1');
    Route::post('/push/test', [S\PulseController::class, 'test'])->name('push.test')->middleware('throttle:5,1');
    Route::delete('/interests', [S\PulseController::class, 'forgetInterests'])->name('interests.forget');
    Route::post('/notifications/read', [S\NotificationController::class, 'read'])->name('notifications.read');
    Route::get('/support', [S\SupportController::class, 'index'])->name('support');
    Route::post('/support/ask', [S\SupportController::class, 'ask'])->name('support.ask')->middleware(['flag:support_bot', 'throttle:30,1']);
    Route::post('/support', [S\SupportController::class, 'store'])->name('support.store');
    Route::get('/support/{ticket}', [S\SupportController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}', [S\SupportController::class, 'reply'])->name('support.reply');
    Route::get('/verification', [S\VerificationController::class, 'index'])->name('verification');
    Route::post('/verification', [S\VerificationController::class, 'submit'])->name('verification.submit');
    Route::post('/verification/phone/send', [S\VerificationController::class, 'phoneSend'])->name('verification.phone.send')->middleware('throttle:otp');
    Route::post('/verification/phone/verify', [S\VerificationController::class, 'phoneVerify'])->name('verification.phone.verify')->middleware('throttle:10,1');
    Route::get('/referral', [S\ReferralController::class, 'index'])->name('referral');
    Route::post('/report', [S\ReportController::class, 'store'])->name('report');
    Route::get('/settings/{tab?}', [S\SettingsController::class, 'index'])->name('settings')->where('tab', 'profile|security|notifications|appearance|privacy');
    Route::put('/settings/security', [S\SettingsController::class, 'password'])->name('settings.password');
    Route::put('/settings/preferences', [S\SettingsController::class, 'preferences'])->name('settings.preferences');
    Route::post('/settings/sessions/logout-others', [S\SettingsController::class, 'logoutOthers'])->name('settings.logout_others');
    Route::get('/settings/export', [S\SettingsController::class, 'export'])->name('settings.export');
    Route::delete('/settings/account', [S\SettingsController::class, 'destroy'])->name('settings.destroy');

    // ---------- v1.2 add-ons (each behind a feature flag) ----------
    Route::middleware('flag:link_in_bio')->group(function () {
        Route::get('/links', [C\GrowthController::class, 'links'])->name('links');
        Route::post('/links', [C\GrowthController::class, 'saveLink'])->name('links.save');
        Route::post('/links/sort', [C\GrowthController::class, 'sortLinks'])->name('links.sort');
        Route::delete('/links/{link}', [C\GrowthController::class, 'removeLink'])->name('links.destroy')->whereNumber('link');
    });
    Route::put('/barter', [C\GrowthController::class, 'barter'])->name('barter')->middleware('flag:barter');
    Route::get('/calendar', [C\GrowthController::class, 'calendar'])->name('calendar')->middleware('flag:calendar');
    Route::put('/replies', [C\GrowthController::class, 'replies'])->name('replies')->middleware('flag:auto_reply');
    Route::get('/level', [C\GrowthController::class, 'level'])->name('level')->middleware('flag:creator_levels');
    Route::get('/earnings/certificate', [C\GrowthController::class, 'certificate'])->name('earnings.certificate')->middleware('flag:income_certificate');
    Route::middleware('flag:squads')->group(function () {
        Route::get('/squads', [C\SquadController::class, 'index'])->name('squads');
        Route::post('/squads', [C\SquadController::class, 'store'])->name('squads.store');
        Route::post('/squads/members/{member}', [C\SquadController::class, 'respond'])->name('squads.respond');
        Route::post('/squads/{squad}/toggle', [C\SquadController::class, 'toggle'])->name('squads.toggle');
        Route::delete('/squads/{squad}', [C\SquadController::class, 'destroy'])->name('squads.destroy');
    });
    Route::middleware('flag:learning')->group(function () {
        Route::get('/learn', [S\LearnController::class, 'index'])->name('learn');
        Route::post('/learn/{lesson}/done', [S\LearnController::class, 'complete'])->name('learn.done');
    });

    // Booking add-ons
    Route::get('/bookings/{booking}/x/agreement', [S\BookingExtrasController::class, 'agreement'])->name('bookings.agreement');
    Route::get('/bookings/{booking}/deliverables/{deliverable}/file', [S\BookingExtrasController::class, 'deliverableFile'])->name('bookings.deliverable.file');
    Route::get('/bookings/{booking}/x/draft/{draft}/file', [S\BookingExtrasController::class, 'draftFile'])->name('bookings.draft.file');
    Route::post('/bookings/{booking}/x/draft', [S\BookingExtrasController::class, 'draft'])->name('bookings.draft');
    Route::post('/bookings/{booking}/x/metrics', [S\BookingExtrasController::class, 'metrics'])->name('bookings.metrics');
    Route::post('/bookings/{booking}/x/checkin', [S\BookingExtrasController::class, 'checkin'])->name('bookings.checkin');

    Route::get('/tracked-links', [C\GrowthController::class, 'trackedLinks'])->name('tracked')->middleware('flag:tracked_links');
    Route::middleware('flag:events')->group(function () {
        Route::get('/events', [S\EventController::class, 'index'])->name('events');
        Route::post('/events/{event}/tickets', [S\EventController::class, 'buy'])->name('events.buy');
    });
});
