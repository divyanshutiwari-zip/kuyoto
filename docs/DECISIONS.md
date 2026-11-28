# Decisions log

Owner decisions D1–D9 (CLAUDE.md Part 2) are final. Everything below was decided during the build where the spec was silent.

## Owner decisions (as implemented)
| # | Decision | Where |
|---|---|---|
| D1 | Accounts active at signup | `AuthController::register` sets `status=active` |
| D2 | Verification matrix decides feature access | `VerificationRules`, Settings → Verification rules |
| D3 | Paid self-serve ads for brands **and** creators | `AdService`, `Shared/AdController`, Admin → Ads |
| D4 | Superadmin controls everything | Settings (138 keys), flags, CMS, themes, plans, translations |
| D5 | Fees hidden on cards; `checkout.show_fee_line`; invoice itemised | `Pricing::display`, `BookingPresenter`, invoice PDF |
| D6 | Inertia + React + TS + SSR | `resources/js/app.tsx`, `ssr.tsx` |
| D7 | npm-bundled Tailwind / AOS / SweetAlert2 / Font Awesome | `package.json` |
| D8 | Video upload behind a flag (default OFF) | `features.video_upload` |
| D9 | ZIP delivery only, owner tests on own machine | `scripts/package.sh` |

## Build decisions
1. **Money in paise (int) everywhere.** Display goes through `rupees()` / `format.ts`. Double-entry ledger: every wallet movement has a balancing entry.
2. **Pricing defaults follow the spec's worked example:** 15% markup, ₹40 flat fee, 10% commission, 18% GST on fees. ₹500 rate → brand pays ₹635.70, creator nets ₹450.
3. **Coupons only eat platform revenue,** never the creator's payout (`CommissionCalculator` caps the discount at markup + fee + GST).
4. **Booking state machine is a whitelist** (`BookingStateMachine::TRANSITIONS`). Illegal moves throw.
5. **`booking_financials` is an immutable snapshot** taken at payment time, so later setting changes never rewrite old bookings.
6. **Admin is invisible:** routes exist only when `ADMIN_PATH` is set; Ziggy excludes `admin.*` on public pages; Horizon is mounted under the admin path and needs superadmin + 2FA; there are no admin strings in public bundles.
7. **2FA mandatory for every admin** (TOTP), with IP allow-list and idle timeout in settings.
8. **Separate guards** (`web` brand, `influencer` creator, `admin`) and separate password-reset tables, so one role's token can never reset another role's account.
9. **CMS content = overrides only:** sections store what changed; defaults live in `SectionRegistry`. Hindi stores text fields only; images, numbers and toggles are shared.
10. **Seeders never overwrite owner edits** (`firstOrNew` / `firstOrCreate`). Re-running `db:seed` is safe.
11. **Settings type system** (`string,int,money,percent,bool,select,list,json,matrix,html,code,image,…`) drives the admin form automatically. Feature flags are JSON, so they can be a bool or a scoped rule (plans / cities / users / dates).
12. **Lazy-loading violations log instead of throw,** so an untested N+1 can't crash a page in production.
13. **Directory uses `simplePaginate`** (page numbers) instead of cursor pagination, because the ranking uses a raw ORDER BY.
14. **Contact details in chat are masked** by default (`trust.chat_mode=mask`). Repeated attempts create strikes (configurable).
15. **Payment gateway defaults to `fake`** so nothing can charge real money until the owner switches it on.
16. **Demo data seeds only when `APP_ENV=local`.**
17. **Legal pages are seeded as clearly marked drafts.** Lawyer review is needed before launch.
18. **Headline "highlight" words render on their own line** instead of in a coloured span, to avoid the generic AI-template look.
19. **Placeholder faces are original flat SVG illustrations** (no stock photos, no real people).
20. **Payout statement commission line** is controlled by `payout.show_commission_line` (D5 companion setting).
21. **Mobile API mirrors the website** instead of being a second code base: the same controllers answer JSON under `/api/v1`. One place to fix bugs, and new web features reach the app automatically. Own small token table (no Sanctum) because Packagist was unreachable in the build sandbox and the need is simple.
22. **Every add-on is a feature flag + route guard**, so switching one off removes it from web, API and menus together.
23. **External services always have a safe mode** (log / manual / template). A failed KYC or follower lookup never rejects or overwrites anything; it falls back to a person or the old value.
24. **Instant payout, advance release and cashback ship OFF** — they move real money earlier than the default flow, so the owner turns them on knowingly.
26. **UPI Gateway is integrated as a payment driver, not merged in.** It is a separate app with its own users, database and installer; Kuyoto talks to its API and verifies its signed webhooks. Secrets stay in `.env`; refunds go to the Kuyoto wallet by default because UPI cannot be reversed by software.
25. **Regional languages ship as starter packs**, clearly marked for native review, rather than machine-translating 1,500 strings unreviewed.

