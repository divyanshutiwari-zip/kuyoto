# Kuyoto v1.7.0 — app jaisi screens, aasaan booking, staff roles, Site Doctor

## Aapne kya kaha tha → ab kya hai

| Aapki baat | v1.7 me |
|---|---|
| Login ke baad user/influencer ki screens **app jaisi** honi chahiye, mobile par bhi | Naya app shell: upar **back button + title** wala app bar, neeche **5 tabs** (Brand: Home · Explore · Bookings · Saved · **Me**; Creator: Home · Bookings · Rates · Earnings · **Me**). Detail screens par tab bar chhup jaata hai aur neeche **ek sticky button** aata hai (jaise Swiggy/Zomato). Screen badalne par halka animation. Desktop par sidebar + "Book a creator" button. |
| "Me" / account wala hissa messy tha | Naya **Me** tab: photo, plan, verified status, 3 numbers, aur baaki saari screens (Wallet, Invoices, Plan, Verification, Help, Settings…) list rows me — bilkul phone settings jaisa. Theme aur language bhi yahin. |
| Booking karne me maza nahi aaya, samajh nahi aata | Creator profile par ab lamba form nahi. **"Book now"** dabao → full-screen **4 step sheet**: 1) Package chuno (bade tap-cards) 2) Kya chahiye (6 ready **brief templates** — Shop visit, Opening, Offer, Food review, Product, Event — ek tap me brief bhar jaata hai) 3) Kahan & kab 4) Review → Send. Upar progress bar, har step par saaf "Continue". Galti ho to sheet seedha usi step par khulti hai. |
| Booking ke baad kya ho raha hai pata nahi chalta | Booking page ab **status card** se shuru hota hai: kya ho raha hai + aapko abhi kya karna hai (Pay / Approve / Rate). Neeche **6-step tracker** (Sent → Accepted → Paid → Working → Delivered → Done), jaise delivery app. Mobile par main button neeche sticky. History band dabbe me. |
| Bookings list | Pill tabs (Needs you · Active · Completed…), har booking par "next step" likha hota hai (jaise "Pay to confirm", "Reply now"). Jo aapke haath me hai wo green highlight. Creator ke liye mobile par board ki jagah tabs + cards. |
| — | **Book again**: complete booking par ek tap — wahi creator, wahi package, sheet seedha step 2 par. |
| Onboarding / details lena messy | Brand onboarding ab **3 chhoti screens** (Business naam + type tiles → City & category → Contact). Creator onboarding bhi app-style, neeche sticky buttons. Login/Register par mobile me asli creators ke chehre wali strip. |
| Admins ko sirf wahi module dena jo main chahu (HR, Sales, Developer, SEO, custom) | **Staff & roles → Add from template**: HR, Sales, Developer, SEO, Content editor, Marketing, Support, Moderator, Finance, Operations — ek click me role ready. Har role editable (har module par **Full / View / None**). Kisi ek insaan ko role ke upar **extra module** bhi de sakte ho ("Custom access for this person"). |
| Blog SEO ke liye ho, website par dikhe ya na dikhe | **Settings → Blog**: Blog on/off · Menus me dikhana hai ya nahi · Google index kare ya nahi · Sitemap me ho ya nahi · llms.txt me ho ya nahi. Best combo: **on + indexable, menus off** = Google par rank karega, visitors ko link nahi dikhega. Admin → Blog page par upar current status dikhta hai. |
| Website me kya dikkat hai, kya purana/naya hai, developer ki zarurat na pade, auto update, AI | **Superadmin → Site Doctor** (naya). Neeche detail. |
| Tracking/analytics accurate | **Analytics** me naya: "Where people come from" (UTM / Google / Instagram / WhatsApp… se kitne signup & booking) aur "Booking sheet drop-off" (4 steps me kahan log chhod rahe hain). |
| Emails superadmin se control | **Superadmin → Emails** (naya): kaunsa email kisko kab gaya (sirf address + subject), test email bhejo, templates & SMTP ka shortcut. |

## Site Doctor (Superadmin → Control → Site Doctor)

- **Health score** (0–100) + har check ka simple matlab aur "kya karein".
- Checks: debug mode, HTTPS, app key, staff 2FA, admin path, test accounts, PHP version & extensions, disk space, writable folders, uploads link, cache, email sending, payment gateway, pending database updates, failed background jobs, queue, **cron chal raha hai ya nahi**, atke hue requests, last 24h errors, log size, 404s, sitemap, blog, robots.txt, Kuyoto version.
- **One-click fixes** (sirf fixed, safe commands — koi free shell nahi): clear cache, speed-up cache, migrations, storage link, sitemap, failed jobs retry/delete, log archive, clean-up, trust scores, queue restart. "Fix N safe issues" button sab safe fixes ek saath.
- **Error log** tab: errors group hokar (kitni baar, kis file me, last kab).
- **Versions & updates**: Kuyoto / PHP / Laravel / DB / front-end build date + key packages (installed vs latest — "Check for newer packages").
- **Auto update**: Settings → System → "Update server" me apni `latest.json` ka link daalo:
  ```json
  {"version":"1.8.0","url":"https://your-site.com/updates/kuyoto-1.8.0.zip","notes":"Kya naya hai…","released":"2026-12-01"}
  ```
  Doctor roz check karta hai; **Install** dabao (owner password) → backup → install → migrations. Galat ho to System → Updates → Rollback. Settings → **Site Doctor & updates → Auto-install new versions** on karoge to raat ko khud install hoga.
- **AI doctor**: Integrations me AI key ho to har red/yellow item + errors ka Hinglish me matlab aur steps batata hai. Bhejne se pehle emails, phone, keys, passwords hata diye jaate hain. AI key nahi hai to built-in advice.
- **Raat ko khud** (03:40): scan → safe auto-fix → (on ho to) auto-update → kuch red ho to owner ko email.
- Permissions: `maintenance.view` (dekhna), `maintenance.run` (fix), `maintenance.update` (update check). Install sirf superadmin.

## Competitors se liye gaye ideas (Kuyoto ke hisaab se)

| Pattern (kahan common hai) | Kuyoto me |
|---|---|
| Fixed packages + seedha checkout (Collabstr jaise creator marketplaces) | 4-step booking sheet, package tiles |
| Order requirements / ready templates (Fiverr) | 6 brief templates |
| Re-order (Swiggy/Zomato) | Book again |
| Live order tracker (Zomato/Uber) | 6-step booking journey + "abhi kya karna hai" card |
| Ek clear next action (Upwork, Airbnb) | Har booking par ek primary button + list me next-step hint |
| Campaign source tracking (Upfluence, GRIN type tools) | UTM / referrer attribution |
| Funnel analytics | Booking sheet drop-off |
| Ready staff roles (Zoho/Freshworks admin) | Role templates + per-person custom access |
| Site Health + auto updates (WordPress) | Site Doctor + update server + nightly auto-fix |
| App-style tabs & "Me" profile (Instagram, Meesho) | 5-tab app shell + Me tab |

## Upgrade (WAMP / server)

```
1. Purane folder + database ka backup lo.
2. Naye files copy karo (.env aapki hi rahegi).
3. php artisan kuyoto:upgrade
   → naya migration (email log) + naye settings (Blog, Site Doctor) + naye permissions + ready-made roles
4. Live server par cron zaroor lagao:  * * * * * php /path/kuyoto/artisan schedule:run
   (Site Doctor "Scheduler (cron)" check se pata chalega cron chal raha hai ya nahi.)
```

`public/build` ZIP me ready hai — `npm run build` tabhi chalao jab JS/CSS badlo.

## Hosting note (zaroori)

ZIP ka `vendor/` (aapke WAMP wala) **PHP 8.4.1 ya usse upar** maangta hai (Symfony 8 packages). Live server/hosting par bhi PHP 8.4 chuno — warna site "Composer detected issues in your platform" error degi. Site Doctor ka "PHP version" check ye dikhata hai.

## Test

- 104 automated tests pass (9 naye v1.7 ke liye: Me screen, booking sheet se booking, role templates + custom access, blog switches, Site Doctor scan/fix/permissions, update password, secret redaction, email log, signup source).
- Browser me (phone 320px / 390px + desktop 1280px) chalaya: brand ne sheet se booking bheji → creator ne accept → brand ne pay (test gateway) → creator start + deliver → brand approve → rating. Har screen ka horizontal overflow 0.
- **Test nahi hua**: asli payment gateway, SMS/WhatsApp, asli update server se download, AI provider ka jawab (key nahi thi), packagist check (sandbox se internet band).
