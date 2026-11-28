<?php

use App\Http\Controllers\Admin as A;
use Illuminate\Support\Facades\Route;

/*
| Hidden superadmin. Path comes from ADMIN_PATH in .env only; empty = panel disabled.
| Nothing on the public site links here. Unknown IPs (when allow-list set) get a plain 404.
*/
$path = trim((string) config('kuyoto.admin_path'), '/');
if ($path === '') {
    return;
}

Route::prefix($path)->name('admin.')->middleware('admin.area')->group(function () {
    Route::get('/login', [A\AuthController::class, 'show'])->name('login');
    Route::post('/login', [A\AuthController::class, 'login'])->middleware('throttle:admin');
    Route::post('/logout', [A\AuthController::class, 'logout'])->name('logout');
    Route::middleware('auth:admin')->group(function () {
        Route::get('/2fa/setup', [A\AuthController::class, 'setup'])->name('2fa.setup');
        Route::post('/2fa/setup', [A\AuthController::class, 'confirmSetup'])->middleware('throttle:admin');
        Route::get('/2fa', [A\AuthController::class, 'challenge'])->name('2fa');
        Route::post('/2fa', [A\AuthController::class, 'verify'])->middleware('throttle:admin');
    });

    Route::middleware(['auth:admin', 'admin.2fa'])->group(function () {
        Route::get('/', [A\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/search', [A\DashboardController::class, 'search'])->name('search');
        Route::get('/lookup/{type}', [A\DashboardController::class, 'lookup'])->name('lookup')->where('type', 'creators|brands|locations|pages|posts');
        Route::get('/analytics', [A\DashboardController::class, 'analytics'])->name('analytics')->middleware('can:analytics.view');
        Route::get('/me', [A\AccountController::class, 'show'])->name('me');
        Route::put('/me', [A\AccountController::class, 'update'])->name('me.update');

        // ---- Generic resource engine (permission checked per resource inside) ----
        Route::get('/r/{resource}', [A\ResourceController::class, 'index'])->name('r.index');
        Route::get('/r/{resource}/export', [A\ResourceController::class, 'export'])->name('r.export');
        Route::get('/r/{resource}/create', [A\ResourceController::class, 'create'])->name('r.create');
        Route::post('/r/{resource}', [A\ResourceController::class, 'store'])->name('r.store');
        Route::post('/r/{resource}/bulk', [A\ResourceController::class, 'bulk'])->name('r.bulk');
        Route::get('/r/{resource}/{id}', [A\ResourceController::class, 'edit'])->name('r.edit');
        Route::put('/r/{resource}/{id}', [A\ResourceController::class, 'update'])->name('r.update');
        Route::post('/r/{resource}/{id}/action/{action}', [A\ResourceController::class, 'action'])->name('r.action');
        Route::delete('/r/{resource}/{id}', [A\ResourceController::class, 'destroy'])->name('r.destroy');

        // ---- CMS ----
        Route::middleware('can:cms.view')->group(function () {
            Route::get('/cms/pages', [A\CmsController::class, 'index'])->name('cms.pages');
            Route::get('/cms/pages/{page}', [A\CmsController::class, 'builder'])->name('cms.builder');
            Route::get('/cms/pages/{page}/preview', [A\CmsController::class, 'preview'])->name('cms.preview');
            Route::get('/cms/library', [A\CmsController::class, 'library'])->name('cms.library');
            Route::get('/cms/menus', [A\MenuController::class, 'index'])->name('menus');
            Route::get('/media', [A\MediaController::class, 'index'])->name('media');
            Route::get('/media/browse', [A\MediaController::class, 'browse'])->name('media.browse');
        });
        Route::middleware('can:cms.edit')->group(function () {
            Route::post('/cms/pages', [A\CmsController::class, 'store'])->name('cms.pages.store');
            Route::put('/cms/pages/{page}', [A\CmsController::class, 'updatePage'])->name('cms.pages.update');
            Route::post('/cms/pages/{page}/duplicate', [A\CmsController::class, 'duplicatePage'])->name('cms.pages.duplicate');
            Route::delete('/cms/pages/{page}', [A\CmsController::class, 'destroyPage'])->name('cms.pages.destroy');
            Route::post('/cms/pages/{page}/sections', [A\CmsController::class, 'addSection'])->name('cms.sections.store');
            Route::put('/cms/sections/{section}', [A\CmsController::class, 'updateSection'])->name('cms.sections.update');
            Route::post('/cms/sections/{section}/duplicate', [A\CmsController::class, 'duplicateSection'])->name('cms.sections.duplicate');
            Route::post('/cms/sections/{section}/toggle', [A\CmsController::class, 'toggleSection'])->name('cms.sections.toggle');
            Route::delete('/cms/sections/{section}', [A\CmsController::class, 'destroySection'])->name('cms.sections.destroy');
            Route::post('/cms/pages/{page}/reorder', [A\CmsController::class, 'reorder'])->name('cms.sections.reorder');
            Route::post('/cms/pages/{page}/publish', [A\CmsController::class, 'publish'])->name('cms.publish');
            Route::post('/cms/revisions/{revision}/restore', [A\CmsController::class, 'restore'])->name('cms.restore');
            Route::put('/cms/pages/{page}/seo', [A\CmsController::class, 'seo'])->name('cms.seo');
            Route::post('/cms/menus', [A\MenuController::class, 'store'])->name('menus.store');
            Route::put('/cms/menus/{menu}', [A\MenuController::class, 'update'])->name('menus.update');
            Route::post('/media', [A\MediaController::class, 'upload'])->name('media.upload');
            Route::put('/media/{media}', [A\MediaController::class, 'update'])->name('media.update');
            Route::delete('/media/{media}', [A\MediaController::class, 'destroy'])->name('media.destroy');
        });

        // ---- Blog editor (rich) ----
        Route::middleware('can:blog.edit')->group(function () {
            Route::get('/blog', [A\BlogController::class, 'index'])->name('blog');
            Route::get('/blog/new', [A\BlogController::class, 'create'])->name('blog.create');
            Route::post('/blog', [A\BlogController::class, 'store'])->name('blog.store');
            Route::get('/blog/{post}', [A\BlogController::class, 'edit'])->name('blog.edit');
            Route::put('/blog/{post}', [A\BlogController::class, 'update'])->name('blog.update');
            Route::delete('/blog/{post}', [A\BlogController::class, 'destroy'])->name('blog.destroy');
            Route::post('/blog-ai/draft', [A\BlogController::class, 'aiDraft'])->name('blog.ai')->middleware('throttle:10,1');
        });

        // ---- Appearance ----
        Route::middleware('can:appearance.edit')->group(function () {
            Route::get('/themes', [A\ThemeController::class, 'index'])->name('themes');
            Route::get('/themes/{theme}', [A\ThemeController::class, 'edit'])->name('themes.edit');
            Route::put('/themes/{theme}', [A\ThemeController::class, 'update'])->name('themes.update');
            Route::post('/themes/{theme}/activate', [A\ThemeController::class, 'activate'])->name('themes.activate');
            Route::post('/themes/{theme}/duplicate', [A\ThemeController::class, 'duplicate'])->name('themes.duplicate');
        });

        // ---- Settings, flags, verification matrix ----
        Route::middleware('can:settings.view')->group(function () {
            Route::get('/settings/{group?}', [A\SettingsController::class, 'index'])->name('settings');
            Route::get('/settings-history', [A\SettingsController::class, 'history'])->name('settings.history');
            Route::get('/flags', [A\SettingsController::class, 'flags'])->name('flags');
            Route::get('/verification-rules', [A\SettingsController::class, 'matrix'])->name('matrix');
        });
        Route::middleware('can:settings.edit')->group(function () {
            Route::put('/settings/{group}', [A\SettingsController::class, 'update'])->name('settings.update');
            Route::get('/integrations', [A\IntegrationController::class, 'index'])->name('integrations');
            Route::put('/integrations/{id}', [A\IntegrationController::class, 'update'])->name('integrations.update');
            Route::post('/integrations/{id}/test', [A\IntegrationController::class, 'test'])->name('integrations.test')->middleware('throttle:20,1');
            Route::post('/settings-history/{history}/rollback', [A\SettingsController::class, 'rollback'])->name('settings.rollback');
            Route::put('/flags', [A\SettingsController::class, 'updateFlags'])->name('flags.update');
            Route::put('/verification-rules', [A\SettingsController::class, 'updateMatrix'])->name('matrix.update');
            Route::post('/system/cache', [A\SystemController::class, 'clearCache'])->name('system.cache');
        });

        // ---- People ----
        Route::get('/creators', [A\CreatorController::class, 'index'])->name('creators')->middleware('can:creators.view');
        Route::get('/creators/{influencer}', [A\CreatorController::class, 'show'])->name('creators.show')->middleware('can:creators.view');
        Route::post('/creators/{influencer}/{action}', [A\CreatorController::class, 'act'])->name('creators.act')->middleware('can:creators.edit');
        Route::put('/creators/{influencer}', [A\CreatorController::class, 'update'])->name('creators.update')->middleware('can:creators.edit');
        Route::get('/brands', [A\BrandController::class, 'index'])->name('brands')->middleware('can:brands.view');
        Route::get('/brands/{user}', [A\BrandController::class, 'show'])->name('brands.show')->middleware('can:brands.view');
        Route::post('/brands/{user}/{action}', [A\BrandController::class, 'act'])->name('brands.act')->middleware('can:brands.edit');
        Route::get('/verifications', [A\VerificationController::class, 'index'])->name('verifications')->middleware('can:verification.view');
        Route::post('/verifications/{verification}', [A\VerificationController::class, 'decide'])->name('verifications.decide')->middleware('can:verification.decide');
        Route::get('/verifications/{verification}/document', [A\VerificationController::class, 'document'])->name('verifications.document')->middleware('can:verification.view');

        // ---- Trust & safety ----
        Route::middleware('can:trust.view')->group(function () {
            Route::get('/trust', [A\TrustController::class, 'index'])->name('trust');
            Route::get('/trust/messages', [A\TrustController::class, 'messages'])->name('trust.messages');
        });
        Route::middleware('can:trust.act')->group(function () {
            Route::post('/trust/appeals/{appeal}', [A\TrustController::class, 'appeal'])->name('trust.appeal');
            Route::post('/trust/strikes/{strike}/lift', [A\TrustController::class, 'lift'])->name('trust.lift');
            Route::post('/trust/reports/{report}', [A\TrustController::class, 'report'])->name('trust.report');
        });

        // ---- Bookings & disputes ----
        Route::get('/bookings', [A\BookingController::class, 'index'])->name('bookings')->middleware('can:bookings.view');
        Route::get('/bookings/{booking}', [A\BookingController::class, 'show'])->name('bookings.show')->middleware('can:bookings.view');
        Route::post('/bookings/{booking}/{action}', [A\BookingController::class, 'act'])->name('bookings.act')->middleware('can:bookings.edit')->where('action', 'cancel|release|refund|note');
        Route::get('/disputes', [A\BookingController::class, 'disputes'])->name('disputes')->middleware('can:disputes.view');
        Route::post('/disputes/{dispute}', [A\BookingController::class, 'resolve'])->name('disputes.resolve')->middleware('can:disputes.decide');

        // ---- Finance ----
        Route::middleware('can:finance.view')->group(function () {
            Route::get('/finance', [A\FinanceController::class, 'index'])->name('finance');
            Route::get('/finance/payouts', [A\FinanceController::class, 'payouts'])->name('finance.payouts');
            Route::get('/finance/ledger', [A\FinanceController::class, 'ledger'])->name('finance.ledger');
            Route::get('/finance/tds.csv', [A\FinanceController::class, 'tds'])->name('finance.tds');
            Route::get('/finance/calculator', [A\FinanceController::class, 'calculator'])->name('finance.calculator');
        });
        Route::middleware('can:finance.act')->group(function () {
            Route::post('/finance/payouts/{payout}/{action}', [A\FinanceController::class, 'payout'])->name('finance.payout')->where('action', 'approve|paid|reject');
            Route::post('/finance/wallet-adjust', [A\FinanceController::class, 'adjust'])->name('finance.adjust');
        });

        // ---- Plans, ads, growth ----
        Route::get('/plans', [A\PlanController::class, 'index'])->name('plans')->middleware('can:plans.view');
        Route::put('/plans/{plan}', [A\PlanController::class, 'update'])->name('plans.update')->middleware('can:plans.edit');
        Route::post('/plans', [A\PlanController::class, 'store'])->name('plans.store')->middleware('can:plans.edit');
        Route::get('/ads', [A\AdController::class, 'index'])->name('ads')->middleware('can:ads.view');
        Route::post('/ads/{ad}/{action}', [A\AdController::class, 'act'])->name('ads.act')->middleware('can:ads.approve')->where('action', 'approve|reject|pause|resume');
        Route::get('/sponsored', [A\AdController::class, 'sponsored'])->name('sponsored')->middleware('can:ads.view');
        Route::post('/sponsored/{order}/{action}', [A\AdController::class, 'sponsoredAct'])->name('sponsored.act')->middleware('can:ads.approve')->where('action', 'approve|reject|publish');
        Route::get('/waitlist', [A\WaitlistController::class, 'index'])->name('waitlist')->middleware('can:growth.view');
        Route::post('/waitlist/invite', [A\WaitlistController::class, 'invite'])->name('waitlist.invite')->middleware('can:growth.edit');
        Route::get('/waitlist/export', [A\WaitlistController::class, 'export'])->name('waitlist.export')->middleware('can:growth.view');

        // ---- SEO & translations ----
        Route::get('/seo', [A\SeoController::class, 'index'])->name('seo')->middleware('can:seo.view');
        Route::put('/seo/files', [A\SeoController::class, 'files'])->name('seo.files')->middleware('can:seo.edit');
        Route::get('/translations', [A\TranslationController::class, 'index'])->name('translations')->middleware('can:translations.edit');
        Route::put('/translations', [A\TranslationController::class, 'update'])->name('translations.update')->middleware('can:translations.edit');
        Route::post('/translations/languages', [A\TranslationController::class, 'addLanguage'])->name('translations.languages.add')->middleware('can:translations.edit');
        Route::post('/translations/languages/toggle', [A\TranslationController::class, 'toggleLanguage'])->name('translations.languages.toggle')->middleware('can:translations.edit');
        Route::get('/translations/export', [A\TranslationController::class, 'export'])->name('translations.export')->middleware('can:translations.edit');
        Route::post('/translations/import', [A\TranslationController::class, 'import'])->name('translations.import')->middleware('can:translations.edit');

        // ---- Support ----
        Route::get('/support', [A\SupportController::class, 'index'])->name('support')->middleware('can:support.view');
        Route::get('/support/{ticket}', [A\SupportController::class, 'show'])->name('support.show')->middleware('can:support.view');
        Route::post('/support/{ticket}', [A\SupportController::class, 'reply'])->name('support.reply')->middleware('can:support.reply');

        // ---- Our work (v1.9) ----
        Route::middleware('can:showcase.edit')->group(function () {
            Route::get('/our-work', [A\ShowcaseController::class, 'index'])->name('showcase');
            Route::get('/our-work/new', [A\ShowcaseController::class, 'create'])->name('showcase.create');
            Route::post('/our-work', [A\ShowcaseController::class, 'store'])->name('showcase.store');
            Route::get('/our-work/{item:public_id}/edit', [A\ShowcaseController::class, 'edit'])->name('showcase.edit');
            Route::put('/our-work/{item:public_id}', [A\ShowcaseController::class, 'update'])->name('showcase.update');
            Route::post('/our-work/{item:public_id}/quick', [A\ShowcaseController::class, 'quick'])->name('showcase.quick');
            Route::delete('/our-work/{item:public_id}', [A\ShowcaseController::class, 'destroy'])->name('showcase.destroy');
        });

        // ---- Emails (v1.7) ----
        Route::get('/emails', [A\EmailController::class, 'index'])->name('emails')->middleware('can:emails.view');
        Route::post('/emails/test', [A\EmailController::class, 'test'])->name('emails.test')->middleware(['can:emails.send', 'throttle:6,1']);

        // ---- Site Doctor (v1.7) ----
        Route::middleware('can:maintenance.view')->group(function () {
            Route::get('/doctor', [A\DoctorController::class, 'index'])->name('doctor');
            Route::post('/doctor/scan', [A\DoctorController::class, 'scan'])->name('doctor.scan')->middleware('throttle:10,1');
            Route::post('/doctor/advise', [A\DoctorController::class, 'advise'])->name('doctor.advise')->middleware('throttle:6,1');
        });
        Route::middleware('can:maintenance.run')->group(function () {
            Route::post('/doctor/fix', [A\DoctorController::class, 'fix'])->name('doctor.fix')->middleware('throttle:20,1');
            Route::post('/doctor/auto-fix', [A\DoctorController::class, 'autoFix'])->name('doctor.autofix')->middleware('throttle:6,1');
        });
        Route::middleware('can:maintenance.update')->group(function () {
            Route::post('/doctor/packages', [A\DoctorController::class, 'packages'])->name('doctor.packages')->middleware('throttle:4,1');
            Route::post('/doctor/check-update', [A\DoctorController::class, 'checkUpdate'])->name('doctor.check')->middleware('throttle:6,1');
            Route::post('/doctor/install', [A\DoctorController::class, 'install'])->name('doctor.install')->middleware('throttle:3,1');
        });

        // ---- Staff & roles (superadmin) ----
        Route::middleware('can:staff.manage')->group(function () {
            Route::get('/staff', [A\StaffController::class, 'index'])->name('staff');
            Route::post('/staff', [A\StaffController::class, 'store'])->name('staff.store');
            Route::put('/staff/{admin}', [A\StaffController::class, 'update'])->name('staff.update');
            Route::post('/staff/{admin}/reset-2fa', [A\StaffController::class, 'reset2fa'])->name('staff.reset2fa');
            Route::post('/roles', [A\StaffController::class, 'storeRole'])->name('roles.store');
            Route::put('/roles/{role}', [A\StaffController::class, 'updateRole'])->name('roles.update');
            Route::post('/roles/preset', [A\StaffController::class, 'presetRole'])->name('roles.preset');
            Route::delete('/roles/{role}', [A\StaffController::class, 'destroyRole'])->name('roles.destroy');
        });

        // ---- System ----
        Route::middleware('can:system.view')->group(function () {
            Route::get('/system', [A\SystemController::class, 'index'])->name('system');
            Route::post('/system/api-keys', [A\SystemController::class, 'issueKey'])->name('system.keys');
            Route::get('/security', [A\SecurityController::class, 'index'])->name('security');
            Route::post('/security/bookings/{booking}', [A\SecurityController::class, 'review'])->name('security.review');
            Route::post('/security/ban', [A\SecurityController::class, 'ban'])->name('security.ban');
            Route::post('/system/update/upload', [A\SystemController::class, 'uploadUpdate'])->name('system.update.upload')->middleware('throttle:10,1');
            Route::post('/system/update/apply', [A\SystemController::class, 'applyUpdate'])->name('system.update.apply')->middleware('throttle:5,1');
            Route::post('/system/update/rollback', [A\SystemController::class, 'rollbackUpdate'])->name('system.update.rollback')->middleware('throttle:5,1');
            Route::post('/system/api-keys/{key}/revoke', [A\SystemController::class, 'revokeKey'])->name('system.keys.revoke');
        });
    });
});
