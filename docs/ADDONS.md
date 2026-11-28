# v1.2 add-on features

Every feature below has its own switch in **Superadmin → Settings → Feature flags** (OFF = menu hidden and the address answers "not found" — on the website *and* in the mobile API). Numbers and limits live in **Settings → Add-on features**.

**How each was checked** — `T` = automated test passes (`tests/Feature/AddonsTest.php`, `PlatformTest.php`), `B` = page opened in a real browser at 320 px and desktop with no sideways scroll and no JavaScript error, `K` = needs a real key/account, so only the safe test mode ran here.

## For creators

| # | Feature | Switch | Default | Where | Checked |
|---|---|---|---|---|---|
| 1 | Link-in-bio page (`/l/username`) with click counts | `link_in_bio` | ON | Creator → Link in bio | T B |
| 2 | Booking calendar + phone-calendar feed (.ics for Google/Apple Calendar) | `calendar` | ON | Creator → Calendar | T B |
| 3 | Auto-reply when away + saved quick replies | `auto_reply` | ON | Chat → Quick replies | T |
| 4 | Levels (Rising → Pro → Star → Legend), lower commission at higher levels | `creator_levels` | ON | Creator → My level | T B |
| 5 | Squads: creators sell one package together, money split by share | `squads` | ON | Creator → Squads, `/squad/…` | T B |
| 6 | Income certificate PDF (for loans/visa) | `income_certificate` | ON | Earnings | T |
| 7 | Learn: short lessons with progress | `learning` | ON | Learn (both apps) | T B |
| 8 | Public leaderboard | `leaderboard` | ON | `/leaderboard` | T B |
| 9 | Barter (product-only) collabs | `barter` | ON | Rates toggle → profile booking form | T |
| 10 | Monthly packages (retainers): a booking opens every month | `retainers` | ON | Rates → "every month" · Brand → Monthly packages | T B |
| 11 | Instant payout with a fee | `instant_payout` | **OFF** | Earnings → Withdraw | T (turn on only after the payout gateway is live) |
| 12 | Advance release when work starts (e.g. 30%) | `milestone_release` | **OFF** | automatic | T |
| 13 | City ambassadors (reward when a recruited creator finishes a first booking) | `ambassadors` | ON | Superadmin → Creator → menu | T |
| 14 | Referral contests with a live board | `referral_contest` | ON | Invite & earn · Superadmin → Referral contests | T B |

## For brands

| # | Feature | Switch | Default | Where | Checked |
|---|---|---|---|---|---|
| 15 | Budget planner (best creator mix for a budget) | `budget_planner` | ON | Brand → Budget planner | T B |
| 16 | Bulk booking: one brief to many creators | `bulk_booking` | ON | Planner → Book all | T |
| 17 | Repeat a past booking in one tap | `repeat_booking` | ON | Booking page | T |
| 18 | Results report (views, likes, reach, cost per view) + PDF | `reports` | ON | Brand → Results | T B |
| 19 | Team members (manager / accountant / viewer) | `team_members` | ON | Brand → Team | T B |
| 20 | Agency mode: clients, spend per client | `agency_mode` | ON | Brand → Clients | T B |
| 21 | Draft approval before the creator posts | `draft_approval` | ON | Booking page | T |
| 22 | Store-visit check-in by location | `visit_checkin` | ON | Booking page | T (real GPS needs a phone) |
| 23 | Agreement PDF for every booking | `agreements` | ON | Booking page | T |
| 24 | Gift cards (buy from wallet, redeem by code) | `gift_cards` | ON | Wallet → Gift cards · Superadmin → Gift cards | T B |
| 25 | Wallet cashback after a completed booking | `cashback` | **OFF** | automatic | T |
| 26 | Sales links: clicks, orders, per-sale commission to the creator | `tracked_links` | ON | Sales links (both apps), `/t/CODE` | T B |
| 27 | Brief helper (writes a brief from a few words; uses AI if a key is set, otherwise a template) | `brief_helper` | ON | Booking form | T (AI itself: K) |
| 28 | Speak-to-type brief (Hindi/English) | `voice_brief` | ON | Booking form | browser feature — works in Chrome/Android, not Firefox |
| 29 | Audience-quality score on profiles | `authenticity_score` | ON | Profile (brands), Superadmin → Creator | T |

## Community and platform

| # | Feature | Switch | Default | Where | Checked |
|---|---|---|---|---|---|
| 30 | Events & meetups with tickets (free/paid), QR ticket, check-in | `events` | ON | `/events`, Events (both apps), Superadmin → Events / Event tickets | T B |
| 31 | Help answers before a ticket (understands Hinglish) | `support_bot` | ON | Help & support | T B |
| 32 | Install as app (PWA), offline page, install prompt | `pwa` | ON | whole site | files + manifest tested; install prompt itself needs HTTPS and a real phone |
| 33 | More languages: Bhojpuri, Marathi, Bengali, Tamil, Telugu, Gujarati | Settings → Languages | en, hi | language switch | T — **starter packs only** (menus + common buttons; rest falls back to English until filled in Translations) |
| 34 | WhatsApp replies: ACCEPT / REJECT / STATUS (also HAAN / NAHI) | `whatsapp_bot` | **OFF** | Meta webhook → `/webhooks/whatsapp` | T with simulated messages · K for real WhatsApp |
| 35 | Auto-fetch follower counts (YouTube; Instagram business accounts) | `social_stats` | **OFF** | daily + Superadmin → Creator → Refresh | T with a simulated YouTube answer · K |
| 36 | Instant PAN check through a KYC vendor, manual review as fallback | `kyc_auto` | **OFF** | Verification | T with test provider + simulated vendor · K |
| 37 | Phone notifications for the mobile app (FCM) | `mobile_push` | ON | automatic | T in log mode · K for real delivery |
| 38 | Results reminder to creators after N days | (part of `reports`) | ON | daily | T |
| 39 | Mobile API for a Flutter app: every screen and action as JSON | Settings → Mobile app & API | — | `/api/v1/*` | T + a full booking over real HTTP with tokens only. See `docs/API.md` |
| 40 | API docs generator + Postman collection | — | — | `php artisan kuyoto:api-docs` | run here (232 endpoints) |

## v1.3 — phone-first public site and personal home

| Feature | Switch / setting | Checked |
|---|---|---|
| Personal home after login: a brand sees search, categories, creators near them, trending, top rated, budget picks, new creators, events, lessons; a creator sees their views/balance/rating, level, to-do tips, where they stand in their category, open work, top creators in their category, trending on Kuyoto, new in their city | Flag `personal_home` · Settings → Logged-in home (rows, order, creators per row) | T B |
| After login the other side's pitches disappear: no "Join as creator/brand", no login links, brand does not see creator-only pages/sections and the reverse (menus, footer, CMS sections) | Settings → Logged-in home → "Hide the other side's pages…" | T B |
| Phone layout of the public site: one-screen hero with a single search bar, long grids turned into swipe rows, tighter spacing, app-style bottom tabs (role-aware), compact header with bell + photo, footer as fold-out lists. Guest home went from ~23 screens of scrolling to ~11 at 320 px | — | B (320 px and 1280 px, no sideways scroll, no JS errors) |
| Fixed: hero counters showed `{creators}` / `{cities}` instead of numbers | — | T |

## v1.4 — your own UPI gateway (no commission)

| Feature | Where | Checked |
|---|---|---|
| Payment driver for the self-hosted UPI Gateway: hosted pay page, signed webhook, return-page check, 2-minute safety check, amount/order verification, wallet or manual refunds, connection health | Settings → Payments · System · Refunds · `docs/UPI_GATEWAY.md` | T with a simulated gateway (formats taken from its source). Not run against a live gateway or real UPI apps. |

 "K" features (all optional — put them only in the server's `.env`)

| Feature | `.env` keys |
|---|---|
| WhatsApp replies | `WHATSAPP_DRIVER=cloud`, `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_ID`, `WHATSAPP_VERIFY_TOKEN`, `WHATSAPP_APP_SECRET` |
| Follower counts | `YOUTUBE_API_KEY` · `INSTAGRAM_TOKEN` + `INSTAGRAM_USER_ID` |
| Instant KYC | `KYC_API_URL`, `KYC_API_KEY`, then Add-on features → KYC provider = `api`. The vendor must answer `{"valid": true, "name_match": true}`; if yours answers differently, adjust `KycManager::api()` (15 lines). |
| App push | `FCM_PROJECT_ID`, `FCM_CREDENTIALS` (path to the Firebase service-account JSON) |
| AI brief | existing `AI_DRIVER` + key |

## Deliberately not built

- **Native Play Store / App Store app** — the API and PWA are ready for it; the Flutter app itself is a separate project.
- **Pay-later / credit for brands** — lending needs an NBFC licence or partner.
- **Shopify / WooCommerce plugin** — sales links work with any shop through the postback address instead.
- **UPI AutoPay for monthly packages** — monthly bookings are created automatically, but the brand pays each one.
