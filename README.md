# Kuyoto

India's location-aware influencer marketplace. Brands find and book local creators. Creators get booked and get paid.

**Stack:** Laravel 12 · Inertia v2 · React 18 + TypeScript (SSR) · Tailwind 3.4 · MySQL 8 · Redis · Reverb.

> **Status (v1.1.0):** this build was installed and run end to end in a Linux sandbox (PHP 8.3, SQLite, Node 22, headless Chrome). 23 automated tests pass, including a smoke test that opens every page and full booking → payment → payout flows. See `docs/PROGRESS.md` for exactly what was and was not tested (real payment gateways, SMS/OTP, Google login and realtime chat were **not**).

## Quick start (local)

```bash
cp .env.example .env              # fill DB_*; keep payment keys EMPTY (test gateway is used)
composer install
npm install
php artisan key:generate
php artisan migrate --seed        # settings, themes, plans, cities, pages, demo creators (local only)
php artisan storage:link
php artisan kuyoto:make-superadmin
npm run dev                       # or: npm run build (client + SSR)
php artisan serve
```

Set `ADMIN_PATH=some-secret-word` in `.env`. Then open `http://localhost:8000/some-secret-word/login`. If `ADMIN_PATH` is empty, the admin panel does not exist.

Demo logins (local only, password `password`): creators like `aarav.eats@demo.kuyoto.test`. Brands are `chai@demo.kuyoto.test` and `glow@demo.kuyoto.test`.

## Tests

```bash
php artisan test
php artisan test --filter=SmokeTest   # opens every page as guest / brand / creator / superadmin, lists any crash
php scripts/selfcheck.php         # framework-free checks (money, CMS sanitiser, theme CSS)
php artisan kuyoto:api-docs       # rewrites docs/API-ENDPOINTS.md + the Postman collection
```

## Docs

| File | What |
|---|---|
| `docs/SETUP_LOG.md` | First-run checklist + likely issues |
| `docs/DEPLOY.md` | Server, cron, queues, SSL, backups, rollback |
| `docs/ADMIN_GUIDE.md` | Superadmin guide for the owner (Hinglish) |
| `docs/DECISIONS.md` | Product/tech decisions taken during the build |
| `docs/ADDONS.md` | The 40 v1.2 add-ons: switch name, where it is, how it was tested |
| `docs/API.md` | Mobile (Flutter) API guide · `docs/API-ENDPOINTS.md` full list · Postman collection |
| `docs/UPGRADE-1.9.md` | **v1.9**: Our work (reels, reviews, case studies, client brands), clean login, mobile search fix (Hinglish) |
| `docs/UPGRADE-1.8.md` | **v1.8**: design language, new login/register, animated K, Look & feel + announcement settings (Hinglish) |
| `docs/UPGRADE-1.7.md` | **v1.7**: app-style screens, booking sheet, role templates, blog switches, Site Doctor, emails (Hinglish) |
| `docs/UPI_GATEWAY.md` | Connecting your own UPI gateway (Hinglish) |
| `docs/PROGRESS.md` | What is done, what is partial, and the 81-point traceability table |
| `CLAUDE.md` | The original master spec |

## Layout

```
app/Admin          Generic admin resource engine (Registry + Resources)
app/Domain/*       Business logic: Booking, Payments, Ledger, Pricing, Cms, Trust, Ads, …
app/Http/Controllers/{Admin,Web,Auth,Brand,Creator,Shared,Api}
resources/js/{Layouts,Components,Sections,Pages/{Public,Auth,App,Admin}}
routes/{web,brand,creator,admin,api,console}.php
database/seeders   Settings, Catalog, Content, Demo
```
