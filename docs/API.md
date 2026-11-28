# Kuyoto mobile API (v1) — guide for the Flutter developer

**One idea to remember:** the mobile API is a *mirror of the website*. Every screen and every button
that works on the website works at the same path under `/api/v1`, and returns JSON instead of a page.
So when a feature is added to the website, it is available to the app the same day — nothing extra to build.

- Full endpoint list (auto-generated, 230+): [API-ENDPOINTS.md](API-ENDPOINTS.md)
- Postman collection: [kuyoto-api.postman_collection.json](kuyoto-api.postman_collection.json) (set `base` and `token` variables)
- Regenerate both any time: `php artisan kuyoto:api-docs`

Base URL: `https://YOUR-DOMAIN/api/v1` (local: `http://127.0.0.1:8000/api/v1`)

---

## 1. Headers

| Header | Value |
|---|---|
| `Accept` | `application/json` |
| `Authorization` | `Bearer <token>` (after login) |
| `Accept-Language` | `en`, `hi`, `mr` … (or add `?lang=hi`) — only languages enabled in Superadmin work |

No cookies, no CSRF token. Money is always an **integer in paise** (`145960` = ₹1,459.60).

## 2. App start-up

`GET /bootstrap` — call once on launch (no login). Returns:

```json
{ "ok": true, "data": {
  "app":      { "name": "Kuyoto", "min_version": "1.0.0", "logo_dark": "…", "support_whatsapp": "…" },
  "locale":   "en",
  "locales":  { "en": "English", "hi": "हिन्दी" },
  "theme":    { "default_mode": "dark", "dark": { "brand": "#5BE584", "…": "…" }, "light": { "…": "…" } },
  "features": { "wallet": true, "barter": true, "events": true, "…": false },
  "texts":    { "nav.home": "Home", "…": "…" },
  "categories": [ { "id": 1, "slug": "food", "name": "Food", "icon": "utensils" } ],
  "deliverables": [ { "key": "reel", "label": "Reel" } ],
  "money":    { "currency": "INR", "unit": "paise", "min_rate": 50000, "min_payout": 50000 },
  "gateway":  { "driver": "razorpay", "razorpay_key": "rzp_…" }
} }
```

- `features` — hide a menu when its switch is `false` (the endpoint will answer 404 anyway).
- `theme` — colours the owner picked in Superadmin; use them so the app matches the website.
- `texts` — every label, already in the chosen language. The owner can edit them without an app update.
- `app.min_version` — if the installed app is older, show "Please update".

## 3. Sign-in

`{role}` is `brand` or `creator`.

| Call | Body |
|---|---|
| `POST /auth/{role}/login` | `login` (email / phone / username), `password`, `device_name` |
| `POST /auth/{role}/register` | brand: `name, email, password, terms=true` · creator: `name, email, password, username, city_id, category_id, terms=true` |
| `POST /auth/{role}/otp/send` | `phone` |
| `POST /auth/{role}/otp/login` | `phone`, `code`, `device_name` |
| `POST /auth/{role}/forgot-password` | `email` |

Success → `{ "ok": true, "token": "12|AbC…", "role": "creator", "user": { … } }`. Store the token in secure storage.

- `GET /me` — who am I. `POST /auth/logout` — ends this token only.
- `POST /devices` `{ token, platform: android|ios }` — register the FCM token after login; `DELETE /devices` on logout.
- A creator token cannot open brand endpoints (and the reverse) → `401`.
- Token life is set in Superadmin → Settings → *Mobile app & API* (default 90 days). On `401`, send the user to login.

## 4. The two kinds of answers

### A screen (any `GET`)

```json
{ "ok": true, "screen": "App/Creator/Bookings", "data": { "…everything the web page shows…" } }
```

`screen` names the matching web page (`resources/js/Pages/<screen>.tsx`) — open that file to see exactly
which fields exist and how the website lays them out.

### An action (`POST` / `PUT` / `DELETE`)

```json
{ "ok": true, "message": "Request sent.", "data": null, "errors": null, "redirect": "/app/bookings/BK7F2K9Q" }
```

- `message` — show it as a toast. `redirect` — the web path the site would open next (map it to your screen; the booking code is in it).
- Some actions answer with their own JSON (e.g. checkout, chat send, help answers) — same `ok` flag.

### Errors

| Status | Meaning | Body |
|---|---|---|
| 401 | Not logged in / wrong role / token expired | `{ "ok": false, "message": "Unauthenticated." }` |
| 403 | Not allowed (not yours, team role too low) | `{ "message": "…" }` |
| 404 | Not found **or the feature is switched off** | |
| 422 | Form problem | `{ "ok": false, "message": "…", "errors": { "brief": ["The brief field is required."] } }` |
| 429 | Too many calls — wait `Retry-After` seconds | |

## 5. Where things live

| Area | Prefix | Login |
|---|---|---|
| Public content (home, creators list, profile, blog, help, events, leaderboard) | `/site/…` | none |
| Brand app (every `/app/...` web page) | `/app/…` | brand token |
| Creator app (every `/creator/...` web page) | `/creator/…` | creator token |
| Read-only partner API | `/partner/…` | `X-Api-Key` header |

**Home screen:** `GET /site/home` — without a token it returns the public page sections; with a brand or creator token it returns `screen: "Public/Feed"` with `data.feed` = greeting, `alerts`, `stats`, `actions` (shortcuts) and `rails` (rows to swipe: `kind` is `creators`, `categories`, `standing`, `campaigns`, `events` or `lessons`). The owner controls the rows and their order in Superadmin → Settings → Logged-in home, so build the app home from this list instead of hard-coding it.

Rule of thumb: website address `/creator/earnings` → API `GET /api/v1/creator/earnings`.

## 6. A booking, start to finish

```
Brand    GET  /site/creators?city=varanasi&category=food          → list
Brand    GET  /site/creators/aarav.eats                           → profile, data.rates[]
Brand    POST /app/bookings          { creator, rate_card_id, brief }      (+ is_barter, draft_required, client_id)
Creator  POST /creator/bookings/{code}/accept        (or /reject, /counter)
Brand    POST /app/bookings/{code}/checkout  { agree: true, coupon?, wallet? }
            → { paid: true }                        paid fully from wallet — done
            → { payment: "PAY…", checkout: { driver, key, order_id, amount, … } }
Brand    open the gateway SDK with `checkout`, then
         POST /payments/{payment}/confirm    (send what the SDK returned)
Creator  POST /creator/bookings/{code}/start
Creator  POST /creator/bookings/{code}/deliver   { url }
Brand    POST /app/bookings/{code}/approve       (or /revision { feedback })
```

`GET /app/bookings/{code}` (or `/creator/bookings/{code}`) returns `data.actions` — the list of
buttons allowed **right now** (`pay`, `approve`, `deliver`, `cancel`…). Show only those; never guess from the state.

### Payments in the app

- `checkout.driver = razorpay` → `razorpay_flutter` with `key`, `order_id`, `amount`; on success post
  `razorpay_payment_id`, `razorpay_order_id`, `razorpay_signature` to `/payments/{payment}/confirm`.
- `checkout.driver = cashfree` → Cashfree Flutter SDK with `checkout.session`; then call confirm.
- `checkout.driver = upigateway` (your own UPI gateway) → launch `checkout.upi_intent` if present, otherwise open `checkout.url` in a WebView/browser; then call confirm every few seconds until `ok: true` (UPI confirmation can take a minute; with a manual-verify UPI account it waits for the owner's approval). Details: `docs/UPI_GATEWAY.md`.
- `checkout.driver = fake` (local testing only) → open `fake_url` in a WebView and press "Pay".
- The server also listens to the gateway's webhook, so a payment is never lost if the app is closed mid-way.
  After returning to the app, reload the booking.

## 7. Uploads

Send `multipart/form-data`. For an update that the website does with `PUT`, send `POST` with a field `_method=PUT`.
Examples: profile photo, portfolio item, verification document, draft file, support screenshot.

## 8. Push notifications

1. Add Firebase to the Flutter app, get the FCM token, `POST /devices`.
2. On the server put `FCM_PROJECT_ID` and `FCM_CREDENTIALS` (path to the Firebase service-account JSON, outside `public/`) in `.env`.
3. Superadmin → Flags → "Phone notifications for the mobile app" must be ON.

Every notification the website shows in the bell is then also pushed. The push `data` has `event`
(e.g. `booking.requested`) and usually `url` — use them to open the right screen. Without the keys the
server only writes pushes to the log, so everything else can be built and tested first.
In-app list: `GET /creator/notifications` or `/app/notifications`.

## 9. Chat

- `GET /{area}/chat` — conversations · `GET /{area}/chat/{id}` — messages · `POST /{area}/chat/{id}` `{ body }` — send.
- Poll every few seconds while the chat is open (the website does the same unless Reverb is configured).
- Phone numbers / links typed in chat may be masked by the safety filter — show the returned text as is.

## 10. Good manners

- Limits: 300 calls/minute per logged-in app, 120/minute per guest IP (both editable in Superadmin).
- Cache `bootstrap` for a session; refresh it on app resume if older than ~1 hour.
- Lists are paginated: look for `data.<list>.next_page_url` / `meta`, pass `?page=2`.
- Never build a price in the app. Prices, fees and GST always come from the server (`display`, `breakdown`).

## 11. What is tested

`tests/Feature/ApiTest.php` runs against these endpoints on every test run: bootstrap, public content,
register/login/logout, token-role rules, and a complete booking (request → accept → pay → deliver → approve →
creator wallet credited) using **only tokens** — no cookies. Not tested here: the real Razorpay/Cashfree
mobile SDKs and real FCM delivery (they need live keys and a phone).
