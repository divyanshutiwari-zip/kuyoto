# KUYOTO — MASTER BUILD PROMPT (single file, A to Z)

> Ye ek hi file me poora project hai. Ye 4 documents ko merge karke bani hai:
> (1) Kuyoto Complete Product Blueprint A–Z (30 sections), (2) CLAUDE.md project rules,
> (3) FIRST_PROMPT (kaise chalana hai), (4) Owner Requirements checklist (80 points),
> + owner ke latest decisions (Section 2).
>
> **Is file ko naye khali project folder me `CLAUDE.md` naam se rakhein.** Claude Code har session me ise padhega.
> Brand kit (logo, colors, fonts) `docs/brand/` me daalein. Baaki sab Claude banayega.

---

## PART 0 — OWNER KE STEPS (ek baar)

1. Naya **khali** folder banao, jaise `kuyoto/`. Is file ko `kuyoto/CLAUDE.md` rakho.
2. Brand kit `kuyoto/docs/brand/` me rakho (logo svg/png, colors, fonts, tagline, reference screenshots).
3. Us folder me Claude Code kholo (`claude`).
4. **Zaroori:** Claude Code / environment me ye sab allow hona chahiye: internet se package install (`composer`, `npm`), `php`, `php artisan`, `mysql`, `redis-cli`, `git` (local only), `zip/unzip`, `node`, Playwright/Chromium (screenshots). **Agar package install block hai to Claude ko kaam shuru hi nahi karna — pehle owner ko bataye kya enable karna hai.** Bina run/test kiye code deliver nahi hoga.
5. Neeche Part 17 ka **Starter Prompt** paste karo.
6. Har phase ke end me Claude local git commit + `dist/` me checkpoint ZIP banayega. Session lamba ho jaye to naya session kholo aur **Resume Prompt** paste karo.

**Owner ko sirf ye dena hai:** brand kit; Razorpay/Cashfree **test** keys (Phase E se pehle); SMS/OTP (MSG91), WhatsApp, Mail (SMTP), S3/R2 test credentials (jab Claude maange). Live keys sirf server `.env` me.

---

## PART 1 — FRESH START RULE (sabse pehle padho)

1. **Memory ekdum fresh start.** Ye project **khali folder se, scratch se** banega. Pehle ke kisi session, kisi purane ZIP, `prototype/` folder ya kisi aur project ka code/design **copy nahi karna**. Pichhle builds ko reference ya template ki tarah use nahi karna.
2. **Saari information isi file me hai.** Jo yahan likha hai wahi source of truth hai. Kuch missing lage to apne best product-judgement se deep logic banao, `docs/DECISIONS.md` me likho, aur owner ko batao.
3. **CMS ka level:** Owner ne pehle bhi Laravel CMS wale projects banwaye hain (jaise Odac Global website: poora CMS-managed site, SEO tools, careers/hiring module, role-based admin access, app ke liye API). **Kuyoto ka CMS us level se upar hona chahiye.** Uski poori list Part 12 me hai — wahi minimum hai.
4. **Design apna original hoga.** Kisi AI-builder, Bootstrap ya template jaisa nahi dikhna chahiye. Brand kit aur Part 6 ka design system hi base hai.
5. **"Thoda-thoda sab" nahi chalega.** Ek area **poora** banao (saari screens, saare states, mobile + desktop, light + dark, tests) — phir agla. Aadha bana module "done" nahi maana jayega.

---

## PART 2 — OWNER KE LATEST DECISIONS (purane rules se upar)

Ye decisions blueprint/purane CLAUDE.md me jo likha hai usse **upar** hain:

| # | Decision | Kaise implement karna hai |
|---|---|---|
| D1 | **Accounts signup par active rahenge** (brand + creator dono). Har cheez ke liye pending/approval nahi. | Signup → account turant active, dashboard use kar sake. Settings `signup.brand_auto_active=true`, `signup.creator_auto_active=true` (CMS se badle). |
| D2 | **Kuch cheezon ke liye hi verification** (owner CMS se decide karega). | Settings group **Verification Rules**: har feature ke saath toggle "verification required?" — e.g. public directory me dikhna, verified badge, booking receive karna, payout lena, ads chalana, video upload, management tool Pro. Verification types: email OTP, phone OTP, KYC (PAN), social proof (screenshot/admin check), bank/UPI. Har feature ke liye kaunsi verification chahiye — owner checkbox se chune. Default: email+phone OTP → booking receive; KYC + bank → payout; admin social check → Verified badge. |
| D3 | **Users (brands) aur creators paise dekar ads post kar sakein.** | Poora self-serve ads system (Phase I-5): ad banao → targeting → dates/budget → wallet/gateway se pay → admin approval → live → report. "Sponsored" label + `rel="sponsored"`. |
| D4 | **Sab kuch owner control karega, CMS/superadmin se.** | Koi business value, text, limit, flag, price, rule code me nahi. Har cheez settings/plans/feature-flag tables me, admin UI se editable, audit log ke saath. |
| D5 | **Fees (markup + ₹40) user/creator ko alag se na dikhe** — owner ki wish. | Card/profile par sirf **all-inclusive price**. Checkout par fee-breakup line dikhe ya nahi → setting `checkout.show_fee_line` (default **ON**), admin me legal warning ke saath ("India e-commerce / dark-pattern rules — CA/lawyer se confirm karein"). **GST invoice tax-law ke hisaab se itemised hi banega.** Creator ko payout statement me apna rate/commission/net dikhe → setting `payout.show_commission_line` (default ON). |
| D6 | **Frontend React** (speed ke liye). | Laravel + Inertia + React (TypeScript) **SSR ke saath** — dashboards, admin, aur public pages bhi (SSR se SEO safe). |
| D7 | **Libraries:** Tailwind, AOS, SweetAlert2, Font Awesome (owner ne naam liye). | npm se install karke **bundle/self-host** (CDN par depend nahi — fast + secure). Icons: sirf **Font Awesome Free**, ek hi style, mix nahi. SweetAlert2 confirm/alerts ke liye, AOS scroll animations ke liye (reduced-motion respect). |
| D8 | **Video upload nahi by default** — reels/posts links se. | Feature flag `media.video_upload_enabled` default OFF. |
| D9 | **Delivery sirf ZIP**, GitHub nahi. | Local git only, kabhi remote/push nahi. |

---

## PART 3 — PRODUCT (ek line me) + EDGE

**Kuyoto = India ka location-aware influencer marketplace.** Chhote sheher (tier 2/3/4, towns) ka creator kama sake, aur chhota local business (salon, restaurant, coaching, jeweller, shop) apne sheher ka influencer 2 minute me safe payment ke saath book kar sake.

**Edge vs bade players:** tier-2/3/4 focus · Hindi/Hinglish UI · low-ticket bookings (₹500 se) · creator ko roz kaam aane wala business tool (Management Tool).
**Har feature par filter:** "Kya ye local creator + local business ke kaam ka hai?"

**Roles:** Visitor · Brand/User · Influencer/Creator · Agency (P2) · Sub-admin (staff) · Superadmin (hidden).

**Launch strategy:** pehle 1–2 city clusters (Varanasi + Prayagraj + Mirzapur belt), manual creator onboarding + waitlist referral, phir expand.

---

## PART 4 — STACK

- **Backend:** Laravel 12, PHP 8.2+, MySQL 8, Redis (cache/session/queue/rate-limit/counters), Laravel Horizon (queues).
- **Frontend:** Inertia + React + TypeScript **with SSR**, Tailwind (CSS-variable tokens), AOS, SweetAlert2, Font Awesome Free. Code-split per area (public, brand, creator, admin).
- **Search:** Meilisearch (geo + typo tolerance) with MySQL fallback.
- **Realtime:** Laravel Reverb (chat, notifications) with polling fallback.
- **Auth guards (alag sessions):** `web` (brand/user), `influencer`, `admin`.
- **Permissions:** `spatie/laravel-permission`, format `module.action`.
- **Payments:** Razorpay Route **aur** Cashfree Easy Split dono drivers, `PaymentGateway` interface ke peeche. Platform kabhi khud funds hold nahi karta.
- **Storage:** S3-compatible (Cloudflare R2), dev me local disk. Images → WebP/AVIF, multiple sizes.
- **OCR (photo me number):** Tesseract default, Google Vision driver option.
- **PWA:** manifest + service worker + push.
- **Testing:** PHPUnit/Pest feature + unit tests, Playwright smoke tests + screenshots.
- **Monitoring:** Sentry (optional DSN), slow-query log, health page.

---

## PART 5 — NON-NEGOTIABLE RULES

1. **No hardcoding.** Commission, fees, GST, limits, plans, texts, colors, SEO, flags, verification rules → `settings` / feature-flag / plan tables, helpers `setting('group.key')`, `Feature::enabled('x')`, `Limit::get('x')`. Redis cache. Har change `audit_logs` me (kisne, kab, purani/nayi value) + **rollback** option.
2. **Permissions har jagah.** `module.action` (view/create/edit/delete/approve/export/publish). Server par Policies/middleware se enforce; menu chhupana kaafi nahi (URL kholne par 403). Sensitive fields (phone, email, bank, KYC) masked jab tak permission na ho.
3. **Superadmin hidden.** Public site par admin ka koi link/naam/role nahi — footer, sitemap, robots, page source me bhi nahi. Admin path/subdomain settings/env se (default `/admin` band). Noindex header. 2FA compulsory, IP allow-list option, failed-login lockout, generic login error.
4. **Light + Dark (+ System)** har jagah: website, brand panel, creator panel, admin. Sirf CSS-variable tokens; components me `#fff`/`#000` jaise hardcoded colors nahi. **Theme flash nahi** (inline script paint se pehle `data-theme` set kare). Choice profile + localStorage me save, sab devices par same.
5. **Money = integer paise.** Har booking ke saare fees `booking_financials` me snapshot. Rule badalne se purani booking nahi badlegi. Fee display Part 2 D5 ke hisaab se.
6. **Creator privacy.** Public profile: face photo, naam, category, city, followers range, rating, starting price, work samples. Social handles/links **locked** ("Unlock after booking") jab tak booking paid na ho. Unlock `booking_unlocks` me record.
7. **Contact-bypass protection.** Bio, photos (OCR), portfolio captions, chat — phone/email/WhatsApp/Telegram/UPI/links/@handles/"DM karo" pakdo (spaced digits, number-words, "at the rate" jaise tricks bhi). Graded strikes (warn → hide N din → suspend), **exact reason** creator ko dikhe, **appeal** + "superadmin ko mail" option, admin queue. Thresholds settings se. Chat me block ya mask (`98****21`).
8. **Media:** reels/posts **links** by default (thumbnail/embed auto-fetch). Video upload flag default OFF, plan/user scoped, object storage only, DB me sirf path.
9. **Paid links/ads:** `rel="sponsored"` + visible "Sponsored/Ad" label. Ads admin approval ke baad hi live.
10. **Security:** Form Requests har input par, rate limiting (login/register/OTP/search/chat/forms), CSRF, upload validation (MIME + size + re-encode + random names + private storage), webhook signature + idempotency, **no IDOR** (hamesha ownership check), `.env` kabhi commit nahi, production `APP_DEBUG=false`, security headers (CSP, HSTS, X-Frame-Options), Turnstile captcha (flag).
11. **Scale: 10,000 concurrent users.** Filter columns par indexes (composite `(city_id, category_id, status)`), no N+1, cursor pagination, view counters Redis me batch, heavy kaam queues me (email, AI, media, OCR, payouts), **ULID public IDs**.
12. **i18n:** saara UI text translation keys me (English + Hindi launch par, Hinglish optional, regional baad me). Views/components me hardcoded text nahi.
13. **SEO:** server-rendered public pages, per-page meta/canonical/OG/schema, auto sitemap, editable robots.txt + llms.txt, hreflang, redirect manager. City+category pages tabhi index jab ≥ N creators (setting).
14. **Accessibility:** AA contrast dono themes me, keyboard navigation, focus rings, alt text, reduced-motion.
15. **Compliance hooks (India):** GST invoices, TDS/PAN payouts par, DPDP (consent, data export/delete), ASCI #ad disclosure, minors (<18) creators setting ke hisaab se, grievance officer page, takedown process. Legal text editable templates (owner CA/lawyer se confirm kare).
16. **Code quality:** one migration per concern (patch migrations nahi), thin controllers, logic `app/Domain/<Module>/Actions|Services` me.
17. **Business values invent nahi.** Sensible defaults seeders me, sab admin se editable.
18. **Sirf sandbox/test credentials.** Real payment/production keys kabhi nahi. Kabhi remote push nahi.

---

## PART 6 — DESIGN SYSTEM ("UI ekdum tagda", Gen-Z, app feel)

### 6.1 Brand source
`docs/brand/` padho. Default brand (agar kit me yehi ho): **green `#5BE584` + black `#0A0A0A` + white**, wordmark Poppins, "Find. Book. Go viral." Accents: cyan + pink pop. Tokens DB (`themes` table) se CSS variables bankar inject hon — colors bina code badle swap hon.

**Reference look (owner ke screenshots):**
- Hero: background me creators ki **face photos ki moving wall** (grayscale/blur/dark overlay), beech me bada "KUYOTO", letter-spaced tagline, green "JOIN AS CREATOR" + outline "JOIN AS BRAND".
- "Explore Categories": tall rounded photo cards, naam + green dot + "N creators", hover zoom.
- "Trending creators": 3:4 photo cards, naam + verified tick, city pin, tag chips.
Isko base maano aur **upgrade** karo — copy nahi, behtar.

### 6.2 Personality
Gen-Z, bold, confident, local-India warm: bade expressive headings, bento grids, dark par soft glows/gradients, sticker-style badges, tactile micro-interactions, smooth scroll. **Nahi:** default purple gradients, stock-icon soup, mobile par cramped tables, generic template look.

### 6.3 Tokens (`resources/css/tokens.css`, light + dark)
```
--bg --bg-elevated --surface --surface-2 --border --border-strong
--text --text-muted --text-inverse
--brand --brand-hover --brand-soft --brand-text --on-brand --accent --pop
--success --warning --danger --info (+ *-soft)
--ring --overlay --shadow-sm/md/lg --glow
--radius-xs 6 / sm 10 / md 14 / lg 20 / xl 28 / pill 999
--space-1..12 (4px scale)
--font-display --font-body --font-hindi (Noto Sans Devanagari) --font-mono
--fs-xs..--fs-5xl (fluid clamp) --lh-* --fw-*
--ease-out --ease-spring --dur-fast 120ms --dur 220ms --dur-slow 420ms
--z-nav --z-sheet --z-modal --z-toast
```
Tailwind config sirf in variables ko map kare. Fonts self-host, `font-display: swap`, display font preload. Devanagari ke liye zyada line-height.

### 6.4 Component library (Phase A me banao, sab jagah reuse)
Button (primary/secondary/ghost/danger/loading), IconButton, Input/Textarea/Select/**Combobox (city search)**, OTP input, Checkbox/Radio/Switch, Chips/Filter pills, Tabs, Badges (Verified, Top Rated, Fast Responder, New Rising, Sponsored, Pro), Avatar, Rating stars, Cards (creator, stat, booking, campaign, ad), Bento tile, Modal, **Bottom sheet**, Drawer, Toast, SweetAlert2 wrappers, Skeleton loaders, illustrated Empty states, Stepper, Timeline (booking states), Data table (mobile par cards), **Kanban**, **Calendar**, Charts (lightweight), Dropzone, Price breakdown, Map view, Command palette (Cmd/Ctrl+K), Theme switcher, Language switcher, Locked/blurred social chip, Onboarding wizard, Upgrade/Paywall card, Notification center, Rich text editor, Media picker, Color picker, Drag-sort list, Date-range picker.

### 6.5 Layouts
- **Public site:** sticky glass navbar, mega footer, bold hero + search (city + category), live counters, city map/marquee, spotlight creators, process, testimonials/reels, FAQ, CTA. LCP < 2.5s.
- **Login ke baad poora design badle (app shell):** marketing navbar/footer hat jaye.
  - Desktop: collapsible **sidebar + topbar** (search, notifications, theme, language, profile).
  - Mobile: **fixed bottom navigation**, bottom-sheet modals/filters, swipe cards, sticky action bars, pull-to-refresh, page transitions, safe-area padding, 44px touch targets.
  - Brand aur creator ke **alag shells**, alag menu, alag accent.
  - Pehli login par **onboarding wizard**; har list ke designed empty states.
  - Logged-in user public home par aaye to "Go to dashboard".
- **Admin shell:** dense, keyboard-friendly, command palette, breadcrumbs, saved filters, bulk actions, light/dark.

### 6.6 Motion
Spring micro-interactions, skeletons (spinner nahi), optimistic UI jahan safe, animated counters, AOS reveal, confetti pehli booking/payout par. `prefers-reduced-motion` respect. JS lean, code-split.

### 6.7 UI quality bar (har screen pass kare)
Light AND dark · 360px mobile AND 1440px desktop · empty/loading/error states designed · Hindi text fit · keyboard accessible · no layout shift · spacing tokens se.
**Har phase ke end me Playwright screenshots** (light/dark × mobile/desktop) `docs/screens/<phase>/` me save karo, khud review karke defects fix karo, aur owner ko dikhao.

---

## PART 7 — DATA MODEL (normalized, FK + indexes, soft deletes, ULIDs)

users, influencers, admins, roles, permissions,
locations (parent_id tree: country > state > district > city/town > area/pincode; lat/lng; user-suggested towns admin approval ke saath),
categories (parent_id), category_influencer, influencer_cities (kin sheheron me kaam), social_accounts, audience_insights, portfolios, rate_cards, rate_card_extras, availability, verifications (type, status, documents),
campaigns, campaign_applications, campaign_invites, bookings (sirf IDs — **duplicate names nahi**), booking_financials, booking_unlocks, deliverables, revisions,
reviews, disputes, dispute_evidence, reports, strikes, appeals, blacklist,
wallets, wallet_transactions, payments, payouts, ledger_entries (double-entry), invoices, commission_rules, tds_records,
plans, subscriptions, features, plan_features, limits, credits (ad/post/boost credits), coupons, coupon_redemptions, offers (festival), referrals, affiliates, affiliate_clicks, affiliate_conversions,
conversations, messages, message_flags, notifications, notification_templates, push_subscriptions, support_tickets, ticket_replies,
pages, page_sections, page_revisions, menus, menu_items, media, forms, form_submissions, blogs, blog_categories, blog_tags, authors, comments, sponsored_post_orders,
ad_slots, ads, ad_targets, ad_impressions/ad_clicks (aggregated), ad_invoices,
seo_meta, redirects, not_found_logs, translations, settings, setting_history, themes, theme_schedules,
waitlist, api_keys, webhooks, webhook_deliveries, analytics_events, audit_logs,
mgmt_content_plans, mgmt_deals, mgmt_invoices, mgmt_expenses, mgmt_tasks, mgmt_media_kits, ai_usage,
tenants (P3).

Rules: `followers_count` integer · categories pivot se (JSON text nahi) · money paise int · composite indexes filter columns par · counters Redis me.

Code structure:
```
app/Domain/<Module>/Actions|Services   (Booking, Payment, Influencer, Brand, Ads, Cms, Seo, Affiliate, Billing, Moderation, Mgmt, Ai…)
app/Http/Controllers/{Web,Brand,Influencer,Admin,Api}   (thin)
app/Http/Requests/  app/Policies/  app/Jobs/  app/Events/  app/Listeners/
resources/js/{public,brand,creator,admin,components,lib}  (React + TS)
resources/views/ (SSR root / emails)
routes/{web,brand,influencer,admin,api}.php
tests/{Feature,Unit}  e2e/ (Playwright)
```

---

## PART 8 — CORE BUSINESS LOGIC

### 8.1 Pricing & commission (sab admin se editable)
Rules: global %, category %, city %, city+category %, influencer override, flat booking fee. Resolution: **influencer > city+category > city > category > global**.

Worked example (paise me, har booking par snapshot):
```
influencer_rate       = 500
brand_markup_percent  = 15%  -> 75
platform_fee_flat     = 40
gst_on_fees           = 18% of (75 + 40) = 20.70
brand_pays_total      = 500 + 75 + 40 + 20.70 = 635.70
influencer_commission = 10% of 500 = 50
influencer_net_payout = 450
platform_revenue      = 75 + 40 + 50 = 165
```
Display rules: Part 2 D5. Test me ye exact numbers match hone chahiye.

### 8.2 Escrow-style flow (licensed split payment)
Brand pays via gateway → funds gateway ke paas hold (Route/Easy Split) → creator deliver kare → brand approve (ya **auto-approve 72h**, setting) → platform net payout release kare, commission rakhe. Webhooks signature-verified + idempotent. Refund/dispute paths. Double-entry `ledger_entries` se har rupaya trace ho.
**Offline/direct-pay mode** (flag): commission-due ledger, reminders, unpaid dues par naye bookings **lock** (owner requirement #11).

### 8.3 Booking state machine
```
Draft → Requested → Accepted | Rejected | Expired | Countered
→ Payment Pending → Paid (escrow) → In Progress → Delivered → Revision Requested
→ Approved → Payout Released → Completed
Cancelled | Disputed → Refunded | Resolved
```
Har transition: guard (policy + valid from-state), event, notification (in-app/email/WhatsApp/push), audit entry, timers (request auto-expire, delivery auto-approve). Explicit state-machine class + har legal/illegal transition ka test. Booking terms me usage-rights duration + cancellation/refund policy snapshot.

### 8.4 Social handles unlock
`Paid` hone tak locked. Payment success par `booking_unlocks` record, sirf us brand + us booking ke liye unlock.

### 8.5 Reviews & trust
Sirf completed + paid booking ke baad review. Two-way (brand ↔ creator). Report/flag, dispute center (evidence upload, admin decision), fake-review heuristics, review par reply. Trust score = completion rate + rating + response time + repeat clients (weights settings me). Badges engine (Verified, Top Rated, Fast Responder, New Rising) rules settings se.

### 8.6 Verification engine (Part 2 D2)
`verifications` table + rules matrix (feature × required verification types) admin se. Har gated action se pehle `Verification::passes($user, 'payout.request')` check; fail hone par friendly "Verify karo" sheet (kya chahiye, kaise).

---

## PART 9 — BUILD ORDER (step by step, ek-ek area poora)

> Har phase: (1) spec padho → (2) short plan post karo (files, migrations, risks) → (3) implement → (4) feature tests → (5) `php artisan migrate:fresh --seed` + `php artisan test` green → (6) `npm run build` + SSR build ok → (7) Playwright screenshots + self-review → (8) `docs/PROGRESS.md` update (done / next / gaps / manual verify steps) → (9) local git commit + `dist/` checkpoint ZIP → (10) owner ko summary + verify steps.
> **"Done when" pura hue bina agla phase shuru nahi.** No TODO stubs, no debug code, no secrets.

| Phase | Area | Kya banega |
|---|---|---|
| **A** | Foundation | Scaffold, design system, settings engine, audit, themes, roles/2FA/hidden admin, i18n, locations, categories, auth |
| **B** | **Website (public)** | Saare public pages + SEO + waitlist |
| **C** | **User / Brand panel** | Poora brand app |
| **D** | **Influencer panel + Management Tool** | Poora creator app |
| **E** | Booking + payments | Commission, escrow, wallet, payouts, invoices |
| **F** | Chat + notifications + moderation | Realtime chat, masking, strikes, appeals, OCR |
| **G** | Reviews, reports, disputes, trust | |
| **H** | **Superadmin / CMS control room** | Har module, analytics, CMS (Part 12) |
| **I** | Growth & monetisation | Plans, coupons, festival offers, affiliate, **self-serve paid ads**, blogs, guest posts |
| **J** | AI features | |
| **K** | API + white-label (extension points) | |
| **L** | Performance, security audit, release | Final ZIP |

Note: Phase H ka admin foundation (settings, roles, CMS core) Phase A–B me hi banega taaki har phase ka admin side saath me bane. **Har phase apne admin screens ke saath complete hoga** (jaise Phase C ke saath "Brands management" admin module).

---

## PART 10 — PHASE A: FOUNDATION

**A1. Scaffold:** Laravel 12, Inertia + React + TS + SSR, Tailwind + tokens, AOS, SweetAlert2, Font Awesome Free, component library (6.4) + dev-only component gallery page, 3 layouts (public, app shell, admin shell), Redis/Horizon/Meilisearch config with fallbacks, PHPUnit/Pest, Playwright, `composer test`, `scripts/package.sh`, docs skeleton (`SETUP_LOG`, `PROGRESS`, `DECISIONS`).

**A2. Settings engine + audit + themes:** `settings` table (group, key, value, type, label, help, options) + `setting()` helper + Redis cache + generic admin editor; `setting_history` + rollback; feature flags (`Feature::enabled`, scope: all/plan/city/user, schedule start–end); limits helper; `audit_logs` har change par; `themes` table → CSS vars inject; **8–10 website themes** (light+dark variants each) + panel themes; live preview; one-click activate; seasonal auto-schedule.

**A3. Roles/permissions/2FA/hidden admin:** spatie `module.action`; role templates seeded — Superadmin, SEO Manager, Content/CMS Manager, User (Brand) Manager, Influencer Manager, Verification Officer, Booking/Ops Manager, Finance Manager, Reports/Analyst (read-only), Support Agent, Marketing Manager, Trust & Safety; custom role builder (naam + checkbox grid); per-admin extra/kam permissions; TOTP 2FA compulsory; IP allow-list; lockout; login history; session limit; one-click disable; admin path from env/settings; **maker-checker** approvals for risky actions (refund, payout release, ban/unban, commission change); impersonate ("login as") audited; sensitive-field masking.

**A4. Auth (teeno guards alag):** brand + creator signup — email/phone **OTP** (MSG91 driver + log driver dev ke liye), Google login (flag), forgot password, email verification, Turnstile (flag), rate limits (login/register/OTP), **accounts auto-active (D1)**, verification rules engine (D2), session/device list, logout all devices, DPDP consent capture.

**A5. Locations + categories:** self-referencing locations, seed: saare states/UTs + districts + major cities/towns; **pincode/town CSV import command** (India Post dataset) for chhote se chhote town; user-suggested towns + admin approval; lat/lng; categories + sub-categories + niche tags, images, accent colors, Hindi names.

**A6. i18n:** translation keys, English + Hindi, language switcher (navbar + settings), user profile me save, locale-wise number/date/currency.

**Done when:** app boots, component gallery light+dark mobile+desktop render; settings/theme admin se badalne par site bina deploy badle aur audit ho; sub-admin sirf granted modules dekhe (tests per module); public site par admin ka koi trace nahi; OTP + throttles tests se proven; guards isolated; `migrate:fresh --seed` + tests green.

---

## PART 11 — PHASE B: WEBSITE (PUBLIC)

Saare pages **CMS sections** se bane (Part 12), SSR, per-page SEO, light/dark, en/hi, mobile app-feel (bottom bar).

**B1. Pages:**
| Page | Kya hona chahiye |
|---|---|
| Home `/` | Face-wall hero + city/category search + counters · categories grid · trending creators · how it works (brand/creator tabs) · stats · brands vs creators split · **work showcase (reels/posts links embed)** · cities map/marquee ("city par tap karo") · testimonials · FAQ · CTA |
| `/for-brands` | Brand landing: benefits, process, top-rated nearby, pricing plans, case studies, FAQ, CTA |
| `/for-creators` | Creator landing: **earning calculator**, management tool showcase + free trial, process, showcase, FAQ, CTA |
| `/waitlist` | Advanced waitlist: role (brand/creator) + city + phone/email, referral link, **live position**, leaderboard, invite batches, launch countdown, perks per milestone, WhatsApp share, DPDP consent |
| `/creators` | Directory: search (name/niche/hashtag), filters (category/sub-category, state > district > city > town, followers range, price range, language, gender, rating, verified, availability, platform), sort (relevance/price/rating/followers/response speed/**near me**), map + list toggle, cursor pagination, sponsored slots |
| `/{city}/{category}-influencers` | Programmatic SEO: unique intro, top creators, price range, FAQ (AEO), internal links, breadcrumbs; **noindex jab < N creators** |
| `/@username` | Public profile: face photo, naam, category, city, followers range, rating, starting all-inclusive price, badges, work samples, packages, reviews, **locked social chips**, sticky "Book now", report button; ProfilePage/Person schema; indexable |
| Category page, City page | Listings + SEO content |
| Pricing, How it works, FAQ, About, Contact (form → admin inbox), Help center (searchable articles), Case studies / Success stories, Affiliate program page, Advertise with us (ad packages), Blog index/post/category/tag/author | |
| Legal: Terms, Privacy, Refund, Community guidelines, Grievance officer, Ad policy | Editable templates |
| 404 / 500 / maintenance | Designed, 404 logged |

**B2. SEO/AEO/GEO (public side):** title/meta/canonical/OG/Twitter/robots per page, JSON-LD (Organization, WebSite+SearchAction, Person/ProfilePage, BreadcrumbList, FAQPage, Article, AggregateRating, LocalBusiness), bulk title templates (`{influencer} - {category} in {city} | Kuyoto`), hreflang, auto sitemap (pages, creators, cities, categories, city×category, blogs, lastmod), robots.txt + llms.txt from admin, AI-bot allow/block, redirects + 404 monitor, pagination SEO, original-data pages (city price reports, "micro influencer cost in Lucknow?"), Core Web Vitals (lazy images, WebP/AVIF, CDN-ready, font preload). **Brand/user pages kabhi index nahi.**

**B3. PWA:** installable, offline basic shell, push permission prompt (after value moment).

**Done when:** har page CMS se edit hota hai; Lighthouse mobile Perf ≥ 85, A11y ≥ 95, SEO ≥ 95 key pages par; privacy test (handle/phone/email HTML/JSON me leak nahi); sitemap/robots valid; schema validates; 10k seeded creators par search < 200ms p95; screenshots reviewed.

---

## PART 12 — CMS (Phase B me core, Phase H me complete) — "Odac se tagda"

Owner website ka **har ek text, heading, image, button, section, order, visibility** admin se badal sake, bina code.

1. **Page builder:** pages create/duplicate/delete/draft/publish/schedule; **revision history + restore**; preview link; per-page template; starter templates (landing, legal, blank).
2. **Section library (min 20):** hero face-wall, hero split, categories grid (cards/bento/pills), creators spotlight (trending/top-rated/new/featured/city/category filter), stats band, how-it-works tabs, audience split, work showcase (reels/posts links), cities marquee/map, testimonials, earning calculator, pricing plans (plans table se), FAQ (auto FAQ schema), CTA banner (styles), image + text, rich text, logo cloud, waitlist form, ad slot, blog posts feed, video embed (link), countdown, comparison table, custom form, newsletter, team/about, case study.
3. **Har section:** field-level editor (text, textarea, rich text, image via media picker, button = text + link + style, repeater rows add/remove/reorder, toggles, numbers, selects, colors) · **per-language tabs** (Hindi me sirf text, images shared, empty = English fallback) · background/spacing/alignment/animation · device visibility (mobile/desktop) · audience visibility (guest/brand/creator) · schedule (show from / hide after) · anchor id · drag-drop order · show/hide · duplicate · delete · admin label.
4. **Global blocks:** header (logo light/dark, menu, CTA buttons), mobile menu, footer (columns, about text, socials, legal links), announcement bar.
5. **Menus/footer builder:** multi-level, EN/HI labels, badges ("NEW"), new-tab, visibility.
6. **Media library:** upload (auto WebP + sizes + random names), folders, alt text (per language), search, usage tracking, unused cleanup, storage dashboard.
7. **Forms builder:** contact/lead forms, fields, submissions inbox, CSV export, email notification, spam protection.
8. **Blog:** rich editor/blocks, categories, tags, author profiles, featured image, reading time, TOC, related posts, schedule/draft/publish, comments (moderated), newsletter signup, multi-language + hreflang, per-post SEO panel + score, internal-link suggestions, auto creator/city/category cards; roles: writer → SEO review → publish.
9. **SEO manager:** per-page + per-post meta, **SEO score dashboard** with fix-list, bulk templates, robots.txt/llms.txt editors, AI bots, redirects (301/302) + 404 monitor, sitemap settings, schema editor, **script manager** (GSC, GA4, Meta Pixel, custom head/body).
10. **Appearance:** themes (8–10), colors/fonts/logo/favicon, panel themes, seasonal schedule, live preview.
11. **Translation manager:** edit keys, missing-keys list, AI auto-translate + human review, add new language.
12. **Templates editor:** email/SMS/WhatsApp/push with variables + preview + test send.
13. **Site settings:** name, contact, socials, legal name, grievance officer, maintenance mode, signup on/off, waitlist-only mode, invite-only.
14. **CMS API** (read-only JSON) future mobile app ke liye.

**Done when:** owner bina code ke kisi bhi public section ka text/image/button/order/visibility badal sake (har language me); revision restore kaam kare; sab changes audit log me.

---

## PART 13 — PHASE C: USER / BRAND PANEL (poora app)

**Shell:** desktop sidebar + topbar; mobile bottom nav (Home, Discover, Campaigns, Chat, Profile). Onboarding wizard pehli login par.

1. **Onboarding & profile:** brand type (Local business/Startup/Agency/Individual), business naam, category, city, GST (optional), website, logo, **profile completion bar**, verification status (D2).
2. **Home dashboard:** active bookings, pending actions (approve delivery, pay), spend this month, recommended creators (city-based), offers/festival banner, plan usage meters (bookings left, shortlist), quick search.
3. **Discover:** full search/filters/sort (B1 directory jaise) + **near me** (geolocation + pincode fallback) + map view, **saved searches** (alerts), **shortlist/wishlist** (lists), **compare 2–3 creators** side by side, AI brief → top-10 suggestions (Phase J), creator quick-view sheet.
4. **Campaigns:** quick booking (ek reel/post), **campaign brief** (budget, deliverables, dates, do/don't, hashtags, reference links), **open campaign** (creators apply, brand shortlist), multi-creator invite/bulk booking, package bundles (Reel+Story+Post), status tracker, **calendar view**, duplicate campaign.
5. **Bookings:** list + detail with **timeline** (state machine), counter-offer accept, pay, deliverable review (approve / request revision with notes), usage-rights info, cancel/refund request, dispute raise, unlocked socials of booked creator.
6. **Payments & billing:** UPI/cards/netbanking/wallet, **wallet top-up**, payment history, **GST invoices download**, refund status, coupons apply, saved billing details.
7. **Chat:** per booking/campaign conversation, attachments, masking, read receipts, typing.
8. **Notifications:** center + preferences (in-app/email/push/WhatsApp per event).
9. **Reviews & reports:** rate creator after completion, **campaign report** (reach/views/likes from proof, cost per view, ROI), report/flag creator.
10. **Ads (D3):** create ad, my ads, reports, credits (Phase I-5).
11. **Plans:** current plan, usage, upgrade/downgrade, invoices.
12. **Support:** help center search, tickets create/track.
13. **Settings:** profile/company/KYC, notifications, **theme (light/dark/system + accent)**, language, team members (P2), security (password, 2FA, active sessions, logout all), **data export + account delete (DPDP)**.
14. **Referral:** apna link, rewards.

**Admin side (same phase):** Brands management — search/filter, profile view (masked contacts), suspend/unblock, notes, impersonate, CSV export, activity, spend.

**Done when:** brand signup → discover → shortlist → campaign/booking request → (Phase E ke baad pay) poora flow UI me chale; har screen ke empty/loading/error states; limits server-side enforce; tests (happy + forbidden + validation + IDOR); screenshots reviewed.

---

## PART 14 — PHASE D: INFLUENCER PANEL + MANAGEMENT TOOL (poora app)

**Shell:** desktop sidebar + topbar; mobile bottom nav (Home, Requests, Tool, Earnings, Profile). Onboarding wizard (photo → city → categories → socials → rates → first work sample). **Dashboard customise** (owner requirement #22): widgets reorder/hide, accent color, compact/comfortable density, saved per user.

1. **Profile:** naam, **face photo (required, OCR + face check)**, bio (contact-scan), home city + travel radius + "kin sheharon me kaam" multi-select, languages, category + niche tags, gender, age band, public URL `/@username`, **profile strength score + nudges**, preview as brand.
2. **Socials:** Instagram/YouTube/ShareChat/Moj/LinkedIn/etc., follower verification (screenshot + admin check now, OAuth/Graph API later), followers sync, **private until paid**.
3. **Audience insights:** top cities, age, gender split (screenshot upload + admin check).
4. **Portfolio:** reel/post **links** with auto thumbnail/embed, captions, showcase toggle (homepage par aaye), reorder; optional upload only if flag on (D8); plan limits.
5. **Rate card:** reel/post/story/video/bundle, city-wise / urgent / usage-rights extras, delivery days, **price preview** ("brand ko ₹X dikhega, aapko ₹Y milega" — D5 setting ke hisaab se), market-rate suggestion (AI, Phase J).
6. **Availability:** calendar, blocked dates, **vacation mode**.
7. **Verification & trust:** email + phone OTP, KYC (PAN; Aadhaar via partner later), bank/UPI verify, badges progress (Verified, Top Rated, Fast Responder, New Rising), what-unlocks-what (D2).
8. **Work:** requests inbox (accept / reject / **counter-offer**), **Kanban** (New > In progress > Delivered > Paid), deliverable submit (link/file), revisions, chat, calendar, reminders.
9. **Earnings:** wallet (pending vs released), payout request (bank/UPI, min payout from settings), payout history, **TDS statement**, earnings charts (best month, best category), per-booking commission breakup.
10. **Growth:** profile views, search appearances, conversion rate, nudges, **academy guides**, referral bonus.
11. **Moderation centre:** strikes list with **exact reason**, appeal form, "email superadmin" option, status banner (warning / hidden till / suspended).
12. **Ads (D3):** promote my profile (sponsored slot / boost), banners, reports.
13. **Settings:** theme, language, notifications, security, sessions, data export/delete.

### 14.1 Influencer Management Tool (retention hathiyaar — daily use)
- **Content planner/calendar:** ideas → scripted → shot → posted, platform, due dates, drag-drop.
- **Brand deals CRM:** leads (Kuyoto + outside), stages (lead/negotiation/closed/won/lost), values, follow-ups.
- **Invoice generator:** GST/non-GST, logo, PDF, share link, paid/unpaid tracking.
- **Income + expense tracker:** categories, monthly P&L, export.
- **Media kit builder:** one-click public link + PDF (stats, audience, rates, work).
- **AI caption + hashtag generator, best time to post, script/hook ideas** (plan limits + cache).
- **Analytics:** followers growth, engagement (manual/proof/API), goals.
- **Tasks/reminders:** checklist, push/WhatsApp reminders.
- **Trial & upsell:** 14-day free trial (days from settings), trial banner + countdown, paywall cards on Pro features, "lelo isko" upsell after join, plan-gated features (Plans, Phase I).

**Admin side (same phase):** Creators management — queue (D2 verifications), approve/reject/suspend/ban with reason templates, verify/feature, strikes + appeals, blacklist numbers/devices, impersonate, CSV export, KYC queue (masked).

**Done when:** creator signup → active account (D1) → onboarding → profile 100% → visible in directory (as per verification rules) → requests inbox → (Phase E ke baad) earnings; management tool har module kaam kare with trial → paywall; tests; screenshots reviewed.

---

## PART 15 — PHASE E–G: BOOKING, PAYMENTS, CHAT, TRUST

**E. Booking + payments + commission:** state machine (8.3), `PaymentGateway` interface + Razorpay Route + Cashfree drivers (sandbox), commission engine + rule resolver + `booking_financials` snapshot, checkout (D5), **GST invoice PDF**, ledger, wallet + top-up, payouts queue (maker-checker), refunds, auto-expire/auto-approve jobs, unlock on payment, payout statement, TDS records, webhooks (signature + idempotency), offline mode + commission-due lock (#11), coupons at checkout.
**Done when:** happy path + cancel/refund/dispute green with fake gateway; sandbox end-to-end documented; totals = worked example.

**F. Chat + notifications + moderation:** conversations/messages (Reverb + polling fallback), attachments, detection → block/mask, repeated tries flag, strike ladder, exact reason, appeal → admin queue, blacklist, OCR on photos (queue), notifications (in-app/email/push/WhatsApp driver interface), templates.
**Done when:** bypass attempts in chat/bio/photo/captions caught; strike + appeal lifecycle tested; thresholds from settings.

**G. Reviews, reports, disputes:** verified-booking two-way reviews, reply, report/flag, dispute center with evidence, admin decision + audit, trust score, badges engine, fake-review heuristics.
**Done when:** sirf completed-paid booking review kar sake; dispute refund/release sahi resolve kare.

---

## PART 16 — PHASE H: SUPERADMIN / CONTROL ROOM (har module, har permission)

Sidebar groups (jo permission nahi, wo dikhe hi nahi + 403):

1. **Dashboard / Analytics:** GMV, revenue, take rate, active brands/creators, signups, conversion funnel, refund rate, live online users, pending approvals, failed payments, cohort/retention, **city heat-map**, category revenue, **top earners**, **kaun kitna active (DAU/MAU, last active)**, supply-demand per city, time-to-first-booking, repeat rate; date ranges, exports; analytics events from day one.
2. **Brands:** list/search/filter/bulk, detail (activity, spend, bookings), suspend/unblock, notes, impersonate, export.
3. **Creators:** list/filter, detail (earnings, bookings, strikes, verifications), approve/reject/suspend/ban (reason templates), verify/feature, rate-card review, impersonate, export.
4. **Verification centre:** queues per type (KYC, social proof, bank, face photo), **verification rules matrix (D2)**.
5. **Trust & Safety:** reports/flags, bypass flags (chat/bio/OCR), strikes, appeals (+ email inbox), blacklist (phones/devices/emails), banned words/patterns, thresholds.
6. **Bookings & campaigns:** all bookings with states, interventions, disputes centre, refunds (maker-checker).
7. **Finance:** commission rules (global/category/city/city×category/creator), payouts queue, refunds, ledger, invoices, GST + TDS reports, wallet adjustments (maker-checker), payment gateway settings (encrypted), fee display settings (D5).
8. **Plans & entitlements:** plans (price, duration, brand/creator), features on/off, limits, credits, trials, subscriptions list. Seed defaults: Free Brand (3 bookings/mo, shortlist 10, 20 profile views/day) · Pro Brand (unlimited, shortlist 200) · Free Creator (6 portfolio items, tool trial) · Pro Creator (50 items, full tool, search priority).
9. **Marketing:** coupons (flat/percent, first booking, user-specific, min amount, expiry, usage limit), **festival campaign scheduler** (Diwali/Holi/Eid/Raksha Bandhan/IPL: banner + code + theme auto on/off), flash sales, referral rewards, loyalty/cashback, segmented email/WhatsApp/push campaigns (city, category, inactive 30 days).
10. **Ads manager (D3):** placements, pricing models (fixed/CPC/CPM), slots, rotation, free quota per plan, **approval queue** with rejection reasons, ad policy, click-fraud checks, revenue reports.
11. **Affiliate:** affiliates approve, commission rules, clicks/conversions, fraud checks, payouts.
12. **CMS:** poora Part 12.
13. **SEO manager:** Part 12 #9.
14. **Blog & guest posts:** posts, sponsored/guest post packages (price, links, word limit, turnaround, approval), outreach tracker, link report.
15. **Appearance:** themes, schedule, panel themes.
16. **Languages:** translation manager.
17. **Templates:** email/SMS/WhatsApp/push.
18. **Support:** tickets (SLA, assign, canned replies), help-center articles, contact-form inbox.
19. **Waitlist:** list, positions, batches invite, CSV export.
20. **Master data:** categories, locations (approve suggested towns, import), badges, reason templates, languages list.
21. **Settings & feature flags:** Part 18 list, scope + schedule, history + rollback.
22. **Staff & roles:** roles builder, staff, permissions, login history, 2FA reset, maker-checker config.
23. **System:** audit log (filter + diff), health page, queue monitor (Horizon), error logs, backups (run/download/restore test), cache clear, maintenance mode, storage dashboard, API keys + webhooks (Phase K).

**Done when:** har module ka permission test; owner bina code ke har business cheez badal sake; command palette se har module 2 keystrokes me.

---

## PART 17 — PHASE I–L

**I. Growth & monetisation:**
- I-1 Plans/subscriptions/entitlements (server-side limits everywhere).
- I-2 Coupons engine + redemptions (audited math).
- I-3 Festival offers scheduler.
- I-4 Referral + **affiliate** (cookie tracking, per-signup/per-booking commission, dashboard, fraud checks, payouts).
- I-5 **Self-serve ads (D3)** — placements: home hero banner, category/city top, sponsored creator slot ("Featured"), between results, sidebar/footer, dashboard banner, newsletter/push slot. Flow: create (image, title, link, targeting city/category/language/device, dates, budget) → pricing model → pay via wallet/gateway → **admin approval** → live with "Sponsored" + `rel="sponsored"` → report (impressions, clicks, CTR, spend) → pause/resume/edit. Credits from plans. Brands **aur** creators dono.
- I-6 Blog + **guest/sponsored post packages** (Free listing, Sponsored post, Guest post, Featured in roundup, Newsletter mention) with `rel="sponsored"`.
- **Done when:** limits server-side enforce; coupon math audited; ad bina approval live na ho; affiliate fraud tests.

**J. AI features (plan-wise limits, caching, queue):** brief → top-10 creators (brand), price suggestion (creator), caption/hashtag/script generator (creator), fake-follower/engagement estimate (brand + admin), bypass/fraud detection assist (admin), auto-translate profiles & messages, SEO meta/blog/FAQ drafts (admin), support chatbot (FAQ + ticket), campaign report summary (brand). Provider behind interface; owner approval before any paid API.

**K. API + white-label (extension points, P3):** public REST API with API keys, rate limits, webhooks (booking events), OpenAPI docs, sandbox; multi-tenancy design (tenant_id / stancl/tenancy) — per-tenant brand/domain/theme/commission. Tables + interfaces now, full build later.

**L. Performance + security + release:** load test (k6/Artillery) toward 10k concurrent, slow-query review, Redis/queues/Meilisearch/CDN, Octane option, security checklist (Part 5 #10 + breached-password check + CORS strict + login alerts + encrypted backups + least-privilege DB user), **IDOR test sweep**, backups command + restore test, health page, a11y pass, final UI polish pass, `docs/DEPLOY.md` + `docs/ADMIN_GUIDE.md` (Hinglish) complete, **final production ZIP** + fresh-unzip verification.

---

## PART 18 — MASTER FEATURE FLAGS (superadmin toggles; scope: all / plan / city / user; schedule; audit)

| Group | Flags |
|---|---|
| Signup | Brand signup, creator signup, **auto-active (D1)**, waitlist-only mode, invite-only, Google login, Turnstile |
| Verification | Rules matrix per feature (D2) |
| Media | Video upload, max size/length/count/storage, image limit, link embeds |
| Booking | Bookings on/off, escrow, counter-offer, open campaigns, bulk booking, offline mode, unpaid-dues lock |
| Money | Commission, platform fee, GST, fee display (D5), wallet, coupons, payouts, min payout |
| Content | Blogs, guest posts, comments, newsletter |
| Ads | Ads on/off, placement-wise, free quota, models (fixed/CPC/CPM), who can buy (brand/creator) |
| SEO | Programmatic city pages, min creators to index, indexing per page, sponsored link rules |
| Trust | Auto number-detection, OCR, strike limits, chat filter mode (mask/block) |
| AI | Recommendations, caption tool, chatbot, plan-wise limits |
| UI | Default theme/mode, available themes, language list, PWA |
| System | Maintenance mode, API access, white-label, admin URL |

---

## PART 19 — TESTING & QUALITY GATES

- Har phase: Form Requests, Policies, feature tests (happy + forbidden + validation + **IDOR**).
- Money: commission resolution, paise rounding, GST, refunds, snapshot immutability, worked example.
- State machine: exhaustive legal/illegal transitions.
- Privacy: locked handles/phone/email kabhi public HTML/JSON me nahi.
- Security: throttles, CSRF, webhook signature, upload validation.
- Performance: list pages par query-count assertions (no N+1).
- UI: Playwright smoke + screenshots (light/dark × 360/1440) har key flow.
- **Commit se pehle gates:** `php artisan test` green · `npm run build` (+SSR) ok · `migrate:fresh --seed` ok · koi `dd()/dump()/console.log` nahi · koi secret nahi.
- **Kabhi bhi "done" mat bolo agar tests run nahi hue.** Environment block ho to owner ko saaf batao.

---

## PART 20 — DELIVERY (ZIP only)

- `scripts/package.sh` (ya `php artisan kuyoto:package`) → `dist/kuyoto-vX.Y.Z-YYYYMMDD.zip`.
- **Include:** source, `public/build` (compiled assets + SSR bundle), migrations, seeders, `.env.example` (har key commented), `composer.json/lock`, `package.json/lock`, docs.
- **Exclude:** `.env`, `node_modules`, `.git`, `storage/logs/*`, caches, local DB files, secrets.
- `docs/DEPLOY.md`: server requirements, VPS + cPanel steps, Nginx/PHP-FPM/OPcache, cron, queue worker + Horizon (supervisor), Redis, Meilisearch, Reverb, SSL, object storage + CDN, backups, `.env` keys list, post-deploy checklist, rollback.
- `docs/ADMIN_GUIDE.md`: owner har cheez superadmin se kaise control kare — simple Hinglish.
- Zip ke baad: temp folder me unzip → `composer install --no-dev` → `php artisan migrate --seed` → tests → verify.
- Har phase ke end checkpoint ZIP; Phase L ke baad final ZIP.

---

## PART 21 — ENV & CREDENTIALS (owner deta hai, test keys only)

Razorpay Route **aur/ya** Cashfree test keys + webhook secret · SMTP/Mail · SMS/OTP (MSG91) · WhatsApp provider (optional) · S3/R2 bucket · Cloudflare Turnstile · Google OAuth (optional) · Meilisearch key · Sentry DSN (optional) · Google Vision (optional) · AI provider key (owner approval ke baad). Key missing ho to dev me fake/log drivers se poora app chale.

---

## PART 22 — LEGAL CHECKLIST (owner CA/lawyer se confirm kare)

Company + GST registration, platform fee par GST invoice · RBI payment-aggregator rules → licensed split-payment partner · creator payouts par TDS + PAN · DPDP Act 2023 (privacy policy, consent, export/delete, data minimisation) · ASCI influencer guidelines (#ad / #sponsored), fake reviews nahi · Consumer Protection (E-commerce) Rules + dark-pattern guidelines (fee display — D5) · IT Rules: grievance officer, takedown · Terms: platform-bypass clause, refund/cancellation, dispute resolution, community guidelines · minors (<18) policy.

---

## PART 23 — OWNER REQUIREMENTS TRACEABILITY (80 points — har ek ka phase)

Har phase ke end me Claude ye table `docs/PROGRESS.md` me update kare (✅/🟡/❌). Final release tabhi jab sab ✅ (ya owner ne explicitly defer kiya ho).

| # | Owner requirement | Phase |
|---|---|---|
| 1 | Influencers ↔ brands connect | B, C, D, E |
| 2 | Category / business niche se browse | B, C |
| 3 | Influencer profile/account setup | D |
| 4 | Basic se basic detail lena, best match suggest | D, J |
| 5 | A-to-Z workflow | C, D, E |
| 6 | Public profile par sirf face photo + basic | B |
| 7 | Photo par number/contact → ban (OCR) | F |
| 8 | Ban ka reason dikhe | D, F |
| 9 | Superadmin ko mail karke ban hatwana (appeal) | D, F, H |
| 10 | Social accounts payment ke baad hi | B, E |
| 11 | Collab ke baad platform dues check, nahi to booking band | E |
| 12 | Influencer rate set kare | D |
| 13 | User ko commission add hokar price (₹500 → ~₹600) | E |
| 14 | ₹40 platform charge per booking | E |
| 15 | Fees dono ko pata na chale | E (D5 setting) |
| 16 | Commission control superadmin se | H |
| 17 | User panel me saare features | C |
| 18 | User panel themes + settings | C |
| 19 | Location ke hisaab se influencers | B, C |
| 20 | Flag/report, rating, review | G |
| 21 | Influencer panel me saare features | D |
| 22 | Influencer dashboard UI customise | D |
| 23 | Social accounts add | D |
| 24 | Work links (reels/posts), video upload nahi | D |
| 25 | Influencer Management Tool | D |
| 26 | Tool free demo/trial phir paid | D, I |
| 27 | Join ke baad upsell | D |
| 28 | Daily life useful | D |
| 29 | Free vs paid, limits superadmin se | I, H |
| 30 | Packages/plans banana | I |
| 31 | Users ko offers | I |
| 32 | Festival offers | I |
| 33 | Owner khud offers chalaye | I |
| 34 | Superadmin sab control (website, users, creators) | H |
| 35 | Kaun kitna kama raha / kitna active — analytics | H |
| 36 | Staff access owner decide kare | A |
| 37 | Har module superadmin dekh sake | H |
| 38 | Admin login website par na dikhe; CMS website se nahi | A |
| 39 | Website par superadmin ka role na dikhe | A, B |
| 40 | Influencer ke controls superadmin se | H |
| 41 | Main website + join landing pages | B |
| 42 | Alag user landing, alag creator landing, main website | B |
| 43 | Waitlist page (advanced) | B |
| 44 | Landing dashboard ke andar nahi, pro-level | B |
| 45 | Work showcase (reels/images/posts) | B |
| 46 | Website + panels poore dynamic, CMS se edit | B, H (Part 12) |
| 47 | 8–10 themes | A |
| 48 | Users promotion/banners (paid ads) | I |
| 49 | Influencers bhi promotion/banners | I |
| 50 | Poora SEO superadmin se | B, H |
| 51 | User pages noindex, creator pages index (username) | B |
| 52 | Technical + on-page SEO | B |
| 53 | Per-page SEO + score | B, H |
| 54 | robots.txt, scripts, llms.txt | B, H |
| 55 | Blogs | I |
| 56 | AEO + GEO | B, I |
| 57 | Affiliate program | I |
| 58 | Full web-app feel | A, C, D |
| 59 | Mobile me app jaisa, desktop bhi | A, C, D |
| 60 | Dashboards dynamic, effects | C, D, H |
| 61 | Simple, attractive, modern, Gen-Z | All |
| 62 | AI-builder jaisa design nahi | All |
| 63 | Language change, multilanguage | A, H |
| 64 | Chhote se chhote sheher/town | A |
| 65 | Laravel + PHP + MySQL | A |
| 66 | React frontend | A |
| 67 | SweetAlert, AOS, Font Awesome, Tailwind | A |
| 68 | 10,000 concurrent, no lag | A, L |
| 69 | Kahin slow nahi | L |
| 70 | Security must | All, L |
| 71 | API | K |
| 72 | White-label | K |
| 73 | AI implement | J |
| 74 | Clear file structure | A |
| 75 | Bug free | All (tests) |
| 76 | Live production launch-ready | L |
| 77 | Frontend UI me koi kami nahi | All |
| 78 | "Best platform" jaisa feature load | All |
| 79 | Dubara edit na karwana pade | All |
| 80 | Owner ne chhoda ho to Claude deep logic add kare | All |
| 81 | **(new)** Accounts signup par active | A (D1) |
| 82 | **(new)** Verification sirf chosen features ke liye, CMS se control | A, H (D2) |
| 83 | **(new)** Users/creators paise dekar ads post karein | I (D3) |

**Extra (blueprint "aapne jo nahi socha"):** cold-start onboarding tools (bulk invite, manual creator add by admin), dispute rules, fake-follower checks, usage rights in booking, cancellation policy, trust badges, WhatsApp support, analytics events day one, business metrics dashboard, PWA first then native.

---

## PART 24 — PROMPTS (copy-paste)

### Starter prompt (pehla session)
```
Tum Kuyoto ke lead engineer + senior product designer ho. CLAUDE.md poora padho — ye hi master spec hai.
Ye FRESH START hai: khali folder se scratch me banana hai. Kisi purane build, ZIP, prototype ya
dusre project ka code/design copy nahi karna. Saari info CLAUDE.md me hai. docs/brand/ me brand kit hai.

Step 0: Environment check karo — composer, npm, php, mysql, redis, node, Playwright. Agar package
install ya koi tool block hai to kaam shuru mat karo; mujhe exactly batao kya enable karna hai.

Step 1: Ek hi batch me clarifying questions pucho (max 10). Jinka sensible default hai wo khud lo
aur docs/DECISIONS.md me likho. Part 2 ke owner decisions final hain.

Step 2: Mere jawab ke baad Phase A se Phase L tak Part 9 ke order me, Part 9 ke per-phase steps ke
hisaab se banao. Har phase: plan -> implement -> tests -> migrate:fresh --seed -> npm run build ->
Playwright screenshots + self-review -> PROGRESS.md (Part 23 table bhi) -> local git commit ->
dist/ checkpoint ZIP -> mujhe summary + manual verify steps + screenshots.
Ek area poora karo, phir agla. UI ekdum premium, original, Gen-Z, light+dark, mobile app-feel,
Hindi-ready. Koi hardcoded business value nahi — sab superadmin se control.
Sirf tab ruko jab credentials/legal confirmation chahiye ya koi real blocker ho.

Abhi Step 0 se shuru karo.
```

### Resume prompt (naya session)
```
CLAUDE.md padho, docs/PROGRESS.md aur docs/DECISIONS.md dekho, aur jahan chhoda tha wahin se
current phase poora karo, phir agla phase. Fresh-start rule yaad rakho: kahin aur se copy nahi.
```

### Ek specific phase ke liye
```
Context: CLAUDE.md Part <N> padho.
Task: Phase <letter + naam>.
Pehle plan batao, phir implement karo, phir tests + screenshots.
Rules: sab values settings se, permissions module.action, light/dark tokens, Form Requests +
Policies + feature tests, en/hi keys.
Done criteria: us phase ki "Done when" line.
```

### Final ZIP prompt
```
Ab final production ZIP banao CLAUDE.md Part 20 ke hisaab se. Package script chalao, ZIP ko temp
folder me unzip karke composer install --no-dev, migrate --seed aur tests verify karo, phir
docs/DEPLOY.md aur docs/ADMIN_GUIDE.md ke saath dist/ me final ZIP do.
```

---

## PART 25 — OWNER TIPS

- Ek session me 1 phase (bade phase ho to 2 sessions). Khatam par commit + ZIP, phir naya session.
- Kuch galat dikhe to screenshot ya error seedha paste karo.
- Har phase ke screenshots dekh ke "haan" ya "ye badlo" bolo — design tabhi aapke hisaab se banega.
- Payment gateway test account Phase E se pehle bana lo.
- Legal text (Terms, Privacy, Refund, fee display, TDS) launch se pehle CA/lawyer se confirm karwao.
- Third-party keys Claude nahi bana sakta; test keys do, live keys sirf server `.env` me.
- "Bug free / live-ready" ke liye staging server testing, gateway KYC/approval, security test aur real-user feedback bhi chahiye — pehle 1–2 city clusters me launch.
