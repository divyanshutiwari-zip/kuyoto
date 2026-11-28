<?php

use App\Http\Controllers\Brand as B;
use App\Http\Controllers\Shared as S;
use Illuminate\Support\Facades\Route;

/* Brand / user web-app (guard: web). URLs use ULIDs only. */
Route::prefix('app')->name('brand.')->middleware(['auth:web', 'account.active:web', 'team'])->group(function () {
    Route::get('/', [B\HomeController::class, 'index'])->name('home');
    Route::get('/onboarding', [B\HomeController::class, 'onboarding'])->name('onboarding');
    Route::get('/me', [S\MeController::class, 'show'])->name('me');
    Route::get('/discover', [B\DiscoverController::class, 'index'])->name('discover');
    Route::get('/compare', [B\DiscoverController::class, 'compare'])->name('compare');
    Route::post('/ai/match', [B\DiscoverController::class, 'aiMatch'])->name('ai.match')->middleware('throttle:10,1');
    Route::post('/saved-searches', [B\DiscoverController::class, 'saveSearch'])->name('saved.store');
    Route::delete('/saved-searches/{saved}', [B\DiscoverController::class, 'deleteSearch'])->name('saved.destroy');

    Route::get('/shortlists', [B\ShortlistController::class, 'index'])->name('shortlists');
    Route::post('/shortlists', [B\ShortlistController::class, 'store'])->name('shortlists.store');
    Route::post('/shortlists/toggle', [B\ShortlistController::class, 'toggle'])->name('shortlists.toggle');
    Route::delete('/shortlists/{shortlist}', [B\ShortlistController::class, 'destroy'])->name('shortlists.destroy');

    Route::get('/campaigns', [B\CampaignController::class, 'index'])->name('campaigns');
    Route::get('/campaigns/new', [B\CampaignController::class, 'create'])->name('campaigns.create');
    Route::post('/campaigns', [B\CampaignController::class, 'store'])->name('campaigns.store');
    Route::get('/campaigns/{campaign}', [B\CampaignController::class, 'show'])->name('campaigns.show');
    Route::get('/campaigns/{campaign}/edit', [B\CampaignController::class, 'edit'])->name('campaigns.edit');
    Route::put('/campaigns/{campaign}', [B\CampaignController::class, 'update'])->name('campaigns.update');
    Route::post('/campaigns/{campaign}/status', [B\CampaignController::class, 'status'])->name('campaigns.status');
    Route::post('/campaigns/{campaign}/invite', [B\CampaignController::class, 'invite'])->name('campaigns.invite');
    Route::post('/campaigns/{campaign}/applications/{application}', [B\CampaignController::class, 'application'])->name('campaigns.application');

    Route::get('/bookings', [B\BookingController::class, 'index'])->name('bookings');
    Route::post('/bookings', [B\BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [B\BookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking}/accept-counter', [B\BookingController::class, 'acceptCounter'])->name('bookings.accept');
    Route::post('/bookings/{booking}/checkout', [B\BookingController::class, 'checkout'])->name('bookings.checkout');
    Route::post('/bookings/{booking}/coupon', [B\BookingController::class, 'coupon'])->name('bookings.coupon');
    Route::post('/bookings/{booking}/approve', [B\BookingController::class, 'approve'])->name('bookings.approve');
    Route::post('/bookings/{booking}/revision', [B\BookingController::class, 'revision'])->name('bookings.revision');
    Route::post('/bookings/{booking}/cancel', [B\BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/dispute', [B\BookingController::class, 'dispute'])->name('bookings.dispute');
    Route::post('/bookings/{booking}/review', [B\BookingController::class, 'review'])->name('bookings.review');
    Route::post('/report', [S\ReportController::class, 'store'])->name('report');

    Route::get('/wallet', [B\BillingController::class, 'wallet'])->name('wallet');
    Route::post('/wallet/topup', [B\BillingController::class, 'topup'])->name('wallet.topup');
    Route::get('/invoices', [B\BillingController::class, 'invoices'])->name('invoices');
    Route::get('/invoices/{invoice}/pdf', [B\BillingController::class, 'pdf'])->name('invoices.pdf');
    Route::get('/plan', [S\PlanController::class, 'show'])->name('plan');
    Route::post('/plan/{plan}', [S\PlanController::class, 'subscribe'])->name('plan.subscribe');

    Route::get('/chat', [S\ChatController::class, 'index'])->name('chat')->middleware('flag:chat');
    Route::get('/chat/{conversation}', [S\ChatController::class, 'show'])->name('chat.show')->middleware('flag:chat');
    Route::get('/chat/{conversation}/poll', [S\ChatController::class, 'poll'])->name('chat.poll')->middleware('flag:chat');
    Route::post('/chat/{conversation}', [S\ChatController::class, 'send'])->name('chat.send')->middleware('throttle:chat')->middleware('flag:chat');
    Route::post('/chat/start/{username}', [S\ChatController::class, 'start'])->name('chat.start')->middleware('flag:chat');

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

    Route::get('/settings/{tab?}', [S\SettingsController::class, 'index'])->name('settings')->where('tab', 'profile|security|notifications|appearance|privacy');
    Route::put('/settings/profile', [B\HomeController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/settings/security', [S\SettingsController::class, 'password'])->name('settings.password');
    Route::put('/settings/preferences', [S\SettingsController::class, 'preferences'])->name('settings.preferences');
    Route::post('/settings/sessions/logout-others', [S\SettingsController::class, 'logoutOthers'])->name('settings.logout_others');
    Route::get('/settings/export', [S\SettingsController::class, 'export'])->name('settings.export');
    Route::delete('/settings/account', [S\SettingsController::class, 'destroy'])->name('settings.destroy');

    // ---------- v1.2 add-ons (each behind a feature flag) ----------
    Route::middleware('flag:learning')->group(function () {
        Route::get('/learn', [S\LearnController::class, 'index'])->name('learn');
        Route::post('/learn/{lesson}/done', [S\LearnController::class, 'complete'])->name('learn.done');
    });

    // Booking add-ons
    Route::get('/bookings/{booking}/x/agreement', [S\BookingExtrasController::class, 'agreement'])->name('bookings.agreement');
    Route::get('/bookings/{booking}/deliverables/{deliverable}/file', [S\BookingExtrasController::class, 'deliverableFile'])->name('bookings.deliverable.file');
    Route::get('/bookings/{booking}/x/draft/{draft}/file', [S\BookingExtrasController::class, 'draftFile'])->name('bookings.draft.file');
    Route::post('/bookings/{booking}/x/draft-review', [S\BookingExtrasController::class, 'draftReview'])->name('bookings.draft.review');
    Route::post('/bookings/{booking}/x/barter-confirm', [S\BookingExtrasController::class, 'confirmBarter'])->name('bookings.barter.confirm');
    Route::post('/bookings/{booking}/x/repeat', [S\BookingExtrasController::class, 'repeat'])->name('bookings.repeat');
    Route::put('/shop-location', [S\BookingExtrasController::class, 'shopLocation'])->name('shop.location');

    Route::post('/squads/{squad}/request', [B\ExtrasController::class, 'squadRequest'])->name('squads.request')->middleware('flag:squads');
    Route::post('/brief-helper', [B\ExtrasController::class, 'briefHelper'])->name('brief.helper')->middleware(['flag:brief_helper', 'throttle:20,1']);
    Route::post('/bookings-bulk', [B\ExtrasController::class, 'bulk'])->name('bookings.bulk')->middleware('flag:bulk_booking');
    Route::get('/planner', [B\ExtrasController::class, 'planner'])->name('planner')->middleware('flag:budget_planner');
    Route::get('/reports', [B\ExtrasController::class, 'reports'])->name('reports')->middleware('flag:reports');
    Route::middleware('flag:team_members')->group(function () {
        Route::get('/team', [B\ExtrasController::class, 'team'])->name('team');
        Route::post('/team', [B\ExtrasController::class, 'addMember'])->name('team.store');
        Route::put('/team/{member}', [B\ExtrasController::class, 'updateMember'])->name('team.update');
        Route::delete('/team/{member}', [B\ExtrasController::class, 'removeMember'])->name('team.destroy');
    });
    Route::middleware('flag:agency_mode')->group(function () {
        Route::get('/clients', [B\ExtrasController::class, 'clients'])->name('clients');
        Route::post('/clients', [B\ExtrasController::class, 'saveClient'])->name('clients.save');
        Route::delete('/clients/{client}', [B\ExtrasController::class, 'removeClient'])->name('clients.destroy')->whereNumber('client');
    });

    Route::middleware('flag:gift_cards')->group(function () {
        Route::get('/gift-cards', [B\MoneyController::class, 'giftCards'])->name('giftcards');
        Route::post('/gift-cards', [B\MoneyController::class, 'buyGiftCard'])->name('giftcards.buy');
        Route::post('/gift-cards/redeem', [B\MoneyController::class, 'redeemGiftCard'])->name('giftcards.redeem')->middleware('throttle:10,1');
    });
    Route::middleware('flag:retainers')->group(function () {
        Route::get('/retainers', [B\MoneyController::class, 'retainers'])->name('retainers');
        Route::post('/retainers', [B\MoneyController::class, 'startRetainer'])->name('retainers.store');
        Route::post('/retainers/{retainer}/status', [B\MoneyController::class, 'retainerStatus'])->name('retainers.status');
    });
    Route::middleware('flag:tracked_links')->group(function () {
        Route::get('/tracked-links', [B\MoneyController::class, 'links'])->name('tracked');
        Route::post('/tracked-links', [B\MoneyController::class, 'createLink'])->name('tracked.store');
        Route::post('/tracked-links/{link}/pay', [B\MoneyController::class, 'payLink'])->name('tracked.pay')->whereNumber('link');
        Route::post('/tracked-links/{link}/toggle', [B\MoneyController::class, 'toggleLink'])->name('tracked.toggle')->whereNumber('link');
    });
    Route::middleware('flag:events')->group(function () {
        Route::get('/events', [S\EventController::class, 'index'])->name('events');
        Route::post('/events/{event}/tickets', [S\EventController::class, 'buy'])->name('events.buy');
    });
});
