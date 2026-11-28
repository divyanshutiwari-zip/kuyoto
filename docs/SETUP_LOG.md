# Setup log

## What was run (v1.1.0, 10 Nov 2026)

Environment: Linux sandbox, PHP 8.3, SQLite, Node 22, headless Chrome. The owner separately ran migrations + seeders on MySQL 8 / PHP 8.5 (WAMP, Windows) successfully.

| Check | Result |
|---|---|
| `composer install`, `npm install` | OK |
| `npx tsc --noEmit` | 0 errors |
| `npm run build` (client + SSR bundle) | OK |
| `php artisan migrate:fresh --seed` | OK (SQLite here, MySQL on owner's machine) |
| `php artisan test` | 23 tests, all pass |
| Smoke test | every GET page opens for guest / brand / creator / superadmin, 0 crashes |
| Browser run at 320px, 360px and desktop | ~100 pages, no JavaScript errors, no sideways scroll at 320px |
| Booking flow clicked in a real browser | request → accept → pay (test gateway) → start → deliver → approve → creator wallet |
| Creator signup clicked at 320px | OK, lands on onboarding |
| Admin: login, 2FA setup, all menu pages, theme switch | OK; site colours change after activating a theme |

## Bugs found and fixed in this round

1. **Creator panel sent every menu click to the brand login page.** The creator home (`/creator`) was treated as a public page, so it showed the brand menu. Fixed in `HandleInertiaRequests`.
2. Theme activation did not change site colours (CSS order). Fixed in `ThemeCss`.
3. White screen on Windows with `npm run dev` (Vite on IPv6 blocked by CSP). Fixed in `vite.config.ts` + `SecurityHeaders`.
4. CMS builder live preview was blocked by CSP (`frame-src`). Fixed.
5. CMS "Add section" crashed when no position was sent. Fixed.
6. `/creators` crashed on follower ranges; three other seeded settings had the wrong shape. Fixed.
7. Creator earnings + tool analytics used MySQL-only SQL (broke tests on SQLite). Now portable.
8. Creator onboarding skipped the photo step for people with no photo. Fixed.
9. Mobile 320px: grids, file inputs, referral code, admin tables/menus/analytics overflowed. Fixed, plus global guards in `app.css`.
10. Raw labels on dashboards ("bio", "phone", "relevance", "kyc"). Now proper text.
11. Windows: `composer install` failed on `ext-pcntl` (Horizon). `composer.json` now allows it.

## First run on your machine

```
copy .env.example .env        (defaults already suit WAMP: no Redis needed)
composer install
npm install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
php artisan kuyoto:make-superadmin --name="Owner"
npm run dev        (second terminal: php artisan serve)
php artisan test
```

If you copy files over an older copy, run `composer dump-autoload` and `php artisan optimize:clear` afterwards.

## v1.2.0 notes
- After copying the new files: `composer install`, `npm install`, `npm run build`, `php artisan migrate`, `php artisan db:seed --class=SettingsSeeder`, `php artisan db:seed --class=ContentSeeder`, `php artisan optimize:clear`. (Fresh local install: `php artisan migrate:fresh --seed` as before.)
- New optional `.env` keys are at the bottom of `.env.example`. Leave them empty to stay in test mode.
- The install-as-app prompt and service worker only run on the built site (`npm run build`), over HTTPS or on localhost — not under `npm run dev`.
- WhatsApp webhook address for the Meta dashboard: `https://YOUR-DOMAIN/webhooks/whatsapp`.

