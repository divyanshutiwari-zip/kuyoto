# Kuyoto v1.6.1 — cities, live location, CMS se API keys, security shield

## v1.6.1 me kya badla (aapke feedback ke baad)

| Problem | Ab |
|---|---|
| Signup par mobile number "+91" ke upar chadh jaata tha | Prefix ke hisaab se jagah banti hai; digits saaf dikhte hain |
| Brand aur creator ek doosre ko message kar sakte the | **Messages band** (default). Sab kuch booking page par: brief, venue, delivery link/file, revision note. Delivered file ab booking page se hi khulti hai. Kabhi chahiye to Settings → Features → "Brand ↔ creator messages" |
| Kanpur ke user ko Varanasi ke creators dikhte the | **Location-first:** home, feed, "Find creators" aur dashboard par sirf user ki city + 40 km ke andar wale creators. Doosri city dekhni ho to city chuno ya "See all cities". Radius: Settings → Cities & location → Feed area (km) |
| "Use my location" kaam nahi karta tha | Ab saaf batata hai kyu: http:// site (location sirf https:// par chalti hai — WAMP par http hai isliye nahi chalti thi), permission block, ya GPS nahi mila. Saath me **"Or choose your city"** — bina GPS ke bhi city chun sakte ho |
| Theme/colour badla, refresh par wapas purana | Colour aur light/dark account me save hote hain aur har page load par server se hi lagte hain |
| Brand account me faltu cheezein | Menu ab simple: Home · Find creators · Bookings · Saved · (Post a requirement · Results) · Wallet · Invoices · Plan · Verification · Help · Settings. Agency wale tools (budget planner, sales links, clients, team, ads, gift cards, events) chhupe hain — Settings → Features → "Brand panel: agency tools" se on kar sakte ho |
| Brand dashboard ka UI | Naya: setup progress upar, chhote number cards ek line me, "Creators in & around <city>", "How Kuyoto works" (nayi brand ke liye), categories chips |
| Feed me wahi 3 creators har row me | Ek creator ek hi row me; khaali/duplicate rows hat jaati hain |


## Upgrade (WAMP / server)

```
1. Purane folder + database (mysqldump) ka backup lo.
2. Naye files copy karo (ZIP ki .env aapki hi hai).
3. php artisan kuyoto:upgrade
   → naye migrations + settings + city coordinates + test accounts (pehli baar) + cache clear
4. Cron (live server): * * * * * php artisan schedule:run
```

`public/build` ZIP me ready hai — `npm run build` sirf tab chalao jab aap JS/CSS badlo. Rebuild se pehle ek baar `npm install` zaroor chalao (photo-check ke naye packages: tesseract.js, @vladmandic/face-api).

## Test accounts (koi restriction nahi)

`kuyoto:upgrade` pehli baar inhe khud banata hai. Dobara reset karna ho:
`php artisan kuyoto:test-accounts` (password badalna ho to `--password=NayaPass@1`).

| Type | Email | Password |
|---|---|---|
| Brand (Agency plan) | brand@test.kuyoto.in | Test@12345 |
| Brand 2 | brand2@test.kuyoto.in | Test@12345 |
| Creator (Pro, verified) — @testriya | creator@test.kuyoto.in | Test@12345 |
| Creator 2 — @testaman | creator2@test.kuyoto.in | Test@12345 |

- Sab verified hain: email, phone, KYC, bank, face.
- Sab top plan par hain aur Varanasi (live city) me hain.
- Sab **trusted** hain, yaani fake-booking limits, device check aur self-booking check inpar nahi lagte. Isliye ek hi browser me brand + creator dono chala sakte ho.
- Kisi bhi asli account ko trusted banana ho (apni team): Superadmin → Brands/Creators → account kholo → menu → **Mark trusted (tester)**.
- Launch se pehle test accounts delete ya suspend kar dena.

## Superadmin me naya kya hai

| Kahan | Kya kar sakte ho |
|---|---|
| **Integrations & API keys** | SMTP email, MSG91 SMS OTP, WhatsApp, Razorpay / Cashfree / apna UPI gateway, Google login, Cloudflare Turnstile, Google Maps, AI (OpenAI/Gemini), Vision OCR, S3 storage, GA4 / Meta Pixel, Instagram/YouTube API, FCM push, KYC. Har ek ka **Test** button hai. Keys encrypted save hoti hain; khali chhodo to purani key rehti hai. `.env` kholne ki zaroorat nahi. |
| **Locations** | Har city par **Make live / Coming soon** (ek-ek karke ya bulk). Votes column me dikhta hai kitne logon ne vote kiya. City live karte hi un sab voters ko notification jaata hai. |
| **Settings → Cities & location** | "Sirf live cities me booking", "Near me" radius, location maangna on/off, booking me venue location zaroori ya optional. |
| **Settings → Pricing algorithm** | Fair-price formula (K = 220), city tier / category / deliverable multipliers, "Great value" badge, first-booking discount (default 10%, max ₹500). |
| **Security shield** | 24 ghante me kitne attack block hue, banned IPs (unban / manual ban), aur **hold** hui booking requests ko *Release* ya *Turn down* karna. |
| **Settings → Security & limits** | Firewall, ban kitni der, flood limit, IP block/allow list, bot check (Turnstile), temporary email block, ek device se kitne signup, risk score kab hold/block. |
| **Translations → Languages** | Nayi language add karo (jaise Marathi), on/off karo, JSON export → translate → import. |
| **System → Updates** | Future update ZIP upload karo → pehle backup banta hai → files replace → migrations chalte hain. Kuch galat ho to **Rollback**. `.env`, `storage/` aur uploads kabhi touch nahi hote. Superadmin password maangta hai. |

## Users ke liye kya badla

- **Location ke hisaab se creators:** homepage aur search par "Near you" aata hai — paas wale creators pehle, har card par "2 km" jaisi doori. Location sirf ~1 km tak round karke cookie me rakhi jaati hai, exact location kabhi save nahi hoti.
- **Jo city live nahi hai:** wahan "Coming soon — Vote" card dikhta hai, saath me sabse paas ki live cities. Ek insaan ek city ko ek hi baar vote kar sakta hai.
- **Booking ke time live location:** brand "Visit my place" chune to **Use my current location** se GPS (accuracy ke saath) + address capture hota hai. Creator ko payment se pehle sirf area aur doori dikhti hai. Payment ke baad exact address aur Google Maps link dikhta hai (safety + fake booking se bachav).
- **Creator profile page nayi:** upar photo, verified tick, doori aur ek line ka saaf summary. Neeche "How booking works" 4 steps me, packages ke saath "Choose this" button, aur booking form 3 steps me (Package → What you need → Where & when). Mobile par neeche sticky "Book" bar hai.
- **Price algorithm:** creator jab rate daale to **"What should I charge?"** dabane par fair range milti hai (followers, engagement, city, category, aur 5+ paid bookings hone par asli market rate). "Use ₹X" se ek tap me rate set hota hai. Fair ya kam rate wale creators ko **Great value** badge milta hai, jo brands ko pehle dikhta hai. Brand ki **pehli booking par automatic 10% off** milta hai (coupon se zyada bachat ho to wahi lagta hai).
- **Face photo check:** profile photo me chehra nahi dikha (menu, logo, poster, khana) to phone par hi reject hota hai. Ye self-hosted hai aur free hai. Number / Instagram handle wala check pehle jaisa chalta hai.

## Security — hackers aur fake bookings

1. **Firewall (har request par):**
   - SQL injection, script injection, `../` path tricks, `.env` / `.git` / `wp-admin` probes aur sqlmap/nikto jaise hacking tools → 403.
   - 10 minute me 5 attack → IP 60 minute ke liye ban.
   - Ek IP se 240+ requests per minute → 429 (flood).
2. **Signup:**
   - Temporary email (mailinator wagaira) block.
   - Ek phone/PC se 24 ghante me 3 se zyada naye account nahi.
   - Optional Turnstile "I am human" check.
   - Duplicate email ya phone par ab crash nahi hota, saaf message aata hai ("Log in instead").
3. **Har booking request ka risk score.** Ye signals dekhe jaate hain:
   - naya account;
   - unverified phone/email;
   - temporary email;
   - 1 ghante me bahut saari requests;
   - pehle ki bahut saari unpaid ya cancelled requests;
   - creator wala hi device/IP;
   - ek device par bahut saare brand accounts;
   - bekaar brief;
   - brief me phone number ya "call me".

   Score ke hisaab se:
   - **55+ → hold.** Creator ko request tab tak nahi dikhti jab tak aap Security page se release na karo.
   - **85+ → refuse.**
   - Saath hi hard limits: 6 se zyada open unpaid requests nahi, 1 ghante me 8 se zyada nahi, apne hi creator account ko book nahi kar sakte.
4. Har event `security_events` me log hota hai aur Security page par dikhta hai.

## 1 lakh+ users ke liye kya kiya

| Cheez | Pehle | Ab |
|---|---|---|
| Search (1,00,000 creators par test kiya) | ~230 ms per query (har row sort hoti thi) | **~3–10 ms** — naya index `inf_rank_idx`, featured ab simple column |
| Logged-out visitors ka search | har baar database | 60 second cache (Settings → Speed & load) |
| Profile views / search appearances | har page view par ek UPDATE | cache me count, har minute ek batch UPDATE |
| Settings | — | **Bug fix:** fresh install / migration ke time settings ka khaali cache ban jaata tha, aur fir saare features "off" lagte the. Ab aisa nahi hota. |

**Server sizing (rough):**

- 1 lakh registered users ≈ 2–5 hazaar ek saath online.
- 4 vCPU / 8 GB VPS par chalega, in settings ke saath:
  - PHP 8.4 + OPcache on, PHP-FPM `pm.max_children` ≈ 40;
  - MySQL 8 (`innodb_buffer_pool_size` = 3G);
  - **Redis** (`.env`: `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`);
  - `php artisan queue:work` (Supervisor se);
  - cron `schedule:run`;
  - images ke liye S3/R2 + Cloudflare CDN (Integrations me S3 keys daalo);
  - `php artisan optimize` deploy ke baad.
- Isse aage badhna ho to MySQL alag server par aur 2+ app servers ek load balancer ke peeche. Code already stateless hai: sessions aur cache Redis me rehte hain, files S3 par.

## Jo abhi aapki keys ke bina "test mode" me hai

Sab Superadmin → **Integrations & API keys** se lagao:

- **SMS OTP:** MSG91 key + DLT template. Tab tak codes `storage/logs/laravel.log` me jaate hain.
- **Email:** SMTP. Tab tak emails log file me jaate hain.
- **Payment:** Razorpay/Cashfree, ya apna UPI gateway URL + secret. Tab tak "fake" gateway chalta hai.
- **Google login:** Client ID/secret, aur Settings me on karo.
- **Turnstile:** site key/secret. Tab tak bot-check off rehta hai, baaki security on rehti hai.
- **AI** (brief likhna, captions): OpenAI/Gemini key.
- **Instagram/YouTube follower sync:** API keys.

## Tests

- PHPUnit me 90 tests pass hain, jinme 16 naye v1.6 tests hain. Ye cover karte hain: geo, voting, live city, venue privacy, risk hold/limits, trusted testers, firewall, ban/unban, integrations encryption, language add, updater, test accounts aur counters.
- Browser e2e (asli Chrome, 390px mobile): tester brand login → creator profile → GPS venue → request → creator accept → checkout me first-booking offer → pay → creator ko exact address + map. Saath me creator signup se "go live", city vote aur poore site ka crawl (overflow / raw keys / 500).
