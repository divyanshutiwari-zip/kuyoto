# Progress

**Status: v1.5.0 (launch-ready)** — see `docs/UPGRADE-1.5.md` for everything fixed/added and how it was tested.

Previous: **v1.4.0 — installed, run and tested in a sandbox (SQLite + headless Chrome).** 58 automated tests pass.
🟡 in the table now means: works in the automated tests and browser run here, but not yet used by real people on a live server. ✅ = structural. ❌ = not done.

## New in v1.4.0
- UPI Gateway payment driver (the owner's self-hosted gateway). Setup and honest limits: `docs/UPI_GATEWAY.md`. 6 new tests (58 total).
- `payments.gateway` (Settings → Payments) is now the setting that actually selects the gateway; before, the code still read the older `commerce.payment_driver`.
- Upgrade from v1.3: `npm install && npm run build`, `php artisan db:seed --class=SettingsSeeder`, `php artisan optimize:clear` (no new tables).

## New in v1.3.0
- Phone-first public site (swipe rows, one-screen hero, app-style tabs) and a personal home for logged-in brands and creators. Details and how it was checked: `docs/ADDONS.md` → "v1.3".
- Upgrade from v1.2: `npm install && npm run build`, `php artisan db:seed --class=SettingsSeeder`, `php artisan optimize:clear` (no new tables).
- Not checked: real phones (only Chrome at 320 px wide), and the Hindi wording of the new home was not reviewed by a native reader.

## New in v1.2.0
- 40 add-ons, each with a Superadmin switch — full list with how each was checked: `docs/ADDONS.md`.
- Mobile API for a Flutter app (`/api/v1`, 232 endpoints, token login) — `docs/API.md`, `docs/API-ENDPOINTS.md`, Postman collection.
- Bug found and fixed while testing over real HTTP: token calls to app screens were refused (login check ran before the token was read). The test now runs without any cookie session so this cannot hide again.
- Tested in v1.2: 24 new tests (add-ons + platform), every new page at 320 px and 1280 px in Chrome (no sideways scroll, no JS errors), a complete booking through the API with tokens only, admin pages for the new resources/settings.
- Not tested in v1.2 (needs real accounts): real WhatsApp messages, real YouTube/Instagram answers, a real KYC vendor, real FCM delivery, the PWA install prompt on a phone, real GPS check-in, voice typing on real devices.
- Upgrade from v1.1: `composer install`, `npm install && npm run build`, `php artisan migrate`, `php artisan db:seed --class=SettingsSeeder`, `php artisan db:seed --class=ContentSeeder`, `php artisan optimize:clear`.

## Tested here
- Every GET page opens for the right role (smoke test, 0 crashes).
- Money: request → accept/counter/reject/cancel → pay by test gateway or wallet → start → deliver → revision → approve → creator wallet → payout request → admin approve/paid; dispute → full refund. Amounts checked to the paisa.
- ~60 everyday actions for creators, brands and visitors (profile, rates, portfolio, tool, chat with number masking, campaigns, ads, support, verification, shortlists, waitlist, forms).
- Admin: settings change → public price changes → rollback; feature flags; verification matrix; translations; CMS page/section create-edit-reorder-publish; menus; blog; themes; staff permissions; wallet adjust; creator moderation.
- Browser: ~100 pages at 320px with no sideways scroll and no JavaScript errors; booking flow and creator signup clicked through.

## NOT tested (needs real keys or a live server)
- Razorpay / Cashfree real payments and webhooks, real payouts.
- SMS / WhatsApp OTP, email delivery, Google login.
- Realtime chat over Reverb (polling fallback is what ran), Horizon queues, SSR server process.
- AI features, OCR on photos, Meilisearch, S3 storage.
- Load (10k users), security pentest.
- Every admin form was exercised over HTTP, but not every button was clicked by hand in the browser. Visual review covered a sample of screens, not all.

## Done
- Scaffold, 3 guards, hidden admin with 2FA, permissions (5 seeded roles), settings engine (138 keys, history + rollback), feature flags, verification matrix
- Public site: CMS pages (29 section types incl. face-wall hero), directory + city/category SEO landings, creator profile, media kit, blog, help centre, waitlist, forms
- Brand app: onboarding, discover, compare, shortlists, campaigns, bookings, wallet, invoices
- Creator app: onboarding, profile, portfolio, rates, bookings, campaigns, earnings/payouts, moderation/appeals, Pro tool (content, deals, invoices, ledger, tasks, media kit, analytics)
- Shared: chat (masking, attachments, Reverb), notifications, ads, plans, support, verification, referral, settings
- Money: pricing engine, booking state machine, payments (fake/Razorpay/Cashfree), ledger, wallets, payouts, refunds, disputes, GST invoice PDF, TDS
- Admin: dashboard, analytics, CMS builder, menus, media, blog, themes, settings, creators/brands, verifications, trust, bookings/disputes, finance, plans, ads, waitlist, SEO, translations, support, staff, system + 25 generic resources
- Seeders, EN + HI language files, placeholder art, docs

## Not done / gaps (honest)
- Tests: 11 test files (50 tests). Good flow coverage, but not yet one test file per module as the spec asks.
- No Playwright screenshots, no dev component-gallery page, no visual QA.
- No load test (k6), no backup command (manual mysqldump in DEPLOY.md), white-label only stubbed.
- Legal pages are drafts.

## Manual verify steps
1. Follow `docs/SETUP_LOG.md`.
2. Creator: register → add photo → add rate card → appears in `/creators`.
3. Brand: register → book that creator → creator accepts → brand pays (fake checkout) → creator delivers → brand approves → creator earnings show the net amount → request payout → admin approves.
4. Admin: change `commerce.brand_markup_percent`, then check that the card price changes; roll back from History.
5. Admin: activate the Diwali theme, then check that the site colours change without a deploy.
6. Switch to Hindi from the footer and check the strings.

## Part 23 traceability

| # | Requirement | Status |
|---|---|---|
| 1 | Influencers ↔ brands connect | 🟡 |
| 2 | Category / niche browse | 🟡 |
| 3 | Influencer profile setup | 🟡 |
| 4 | Basic details → best-match suggest | 🟡 (AI match behind flag + key) |
| 5 | A-to-Z workflow | 🟡 |
| 6 | Public profile = face photo + basics | 🟡 |
| 7 | Contact in photo → ban (OCR) | 🟡 (`Ocr` driver; needs Google Vision key) |
| 8 | Ban reason shown | 🟡 |
| 9 | Appeal to superadmin | 🟡 |
| 10 | Socials unlock after payment | 🟡 |
| 11 | Commission dues lock | 🟡 (flag `unpaid_dues_lock`) |
| 12 | Influencer sets rates | 🟡 |
| 13 | Commission added to price | 🟡 |
| 14 | ₹40 platform fee | 🟡 (default 4000 paise) |
| 15 | Fees hidden (D5) | 🟡 |
| 16 | Commission control in superadmin | 🟡 |
| 17 | User panel full features | 🟡 |
| 18 | User panel themes + settings | 🟡 |
| 19 | Location-based discovery | 🟡 |
| 20 | Report, rating, review | 🟡 |
| 21 | Influencer panel full features | 🟡 |
| 22 | Influencer dashboard customise | 🟡 |
| 23 | Social accounts add | 🟡 |
| 24 | Work links, no video upload | 🟡 (D8 flag) |
| 25 | Management tool | 🟡 |
| 26 | Tool trial then paid | 🟡 |
| 27 | Upsell after join | 🟡 |
| 28 | Daily-life useful | 🟡 |
| 29 | Free vs paid limits from superadmin | 🟡 |
| 30 | Plans | 🟡 |
| 31 | Offers to users | 🟡 |
| 32 | Festival offers | 🟡 |
| 33 | Owner runs offers | 🟡 |
| 34 | Superadmin controls all | 🟡 |
| 35 | Earnings / activity analytics | 🟡 |
| 36 | Staff access by owner | 🟡 |
| 37 | Every module visible to superadmin | 🟡 |
| 38 | Admin login hidden | 🟡 (feature test written) |
| 39 | No superadmin trace on site | 🟡 (feature test written) |
| 40 | Influencer controls in superadmin | 🟡 |
| 41 | Main site + join landings | 🟡 |
| 42 | Separate brand / creator landings | 🟡 |
| 43 | Advanced waitlist | 🟡 |
| 44 | Pro-level landing | 🟡 |
| 45 | Work showcase | 🟡 |
| 46 | Fully dynamic CMS | 🟡 |
| 47 | 8–10 themes | 🟡 (8 website + 2 panel) |
| 48 | User paid ads | 🟡 |
| 49 | Creator paid ads | 🟡 |
| 50 | SEO from superadmin | 🟡 |
| 51 | User pages noindex, creator pages index | 🟡 |
| 52 | Technical + on-page SEO | 🟡 |
| 53 | Per-page SEO + score | 🟡 |
| 54 | robots, scripts, llms.txt | 🟡 |
| 55 | Blog | 🟡 |
| 56 | AEO + GEO | 🟡 (FAQ schema, llms.txt) |
| 57 | Affiliate program | 🟡 |
| 58 | Web-app feel | 🟡 |
| 59 | Mobile app-like | 🟡 |
| 60 | Dynamic dashboards | 🟡 |
| 61 | Gen-Z modern | 🟡 |
| 62 | Not AI-builder look | 🟡 |
| 63 | Multilanguage | 🟡 (EN + HI) |
| 64 | Small towns | 🟡 (91 cities in 24 states seeded + suggest-a-town) |
| 65 | Laravel + MySQL | ✅ |
| 66 | React | ✅ |
| 67 | SweetAlert, AOS, FA, Tailwind | ✅ |
| 68 | 10k concurrent | ❌ not load-tested |
| 69 | Never slow | ❌ not measured |
| 70 | Security | 🟡 (review done in code, no pentest) |
| 71 | API | 🟡 (`/api/v1`, keys) |
| 72 | White-label | ❌ only `Tenant` model + config stub |
| 73 | AI | 🟡 (driver `none` by default) |
| 74 | Clear structure | ✅ |
| 75 | Bug free | 🟡 23 tests + browser run pass; untested areas listed above |
| 76 | Production launch-ready | 🟡 needs live keys, gateway/SMS testing and legal review |
| 77 | No UI gaps | 🟡 checked at 320px/360px/desktop on a sample of screens |
| 78 | Feature-rich | 🟡 |
| 79 | No re-edits needed | 🟡 |
| 80 | Deep logic where owner silent | 🟡 see DECISIONS |
| 81 | Accounts active at signup (D1) | 🟡 (feature test written) |
