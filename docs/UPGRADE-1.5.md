# Kuyoto v1.5.0 — launch-ready release

Is release me pura flow (signup → onboarding → booking → payment → delivery → payout) asli browser me click karke test kiya gaya, jo toota tha wo theek kiya gaya, aur naye features add kiye gaye.

## Purane install par upgrade (WAMP / server)

```
1. Purana folder ka backup lo (aur database ka mysqldump).
2. Naye files copy karo. Apni purani .env rakho (ZIP me jo .env hai wo aapki hi hai, bas CACHE_STORE/SESSION_DRIVER = file kiya hai).
3. composer install            (vendor ZIP me already hai — sirf tab chalao jab packages badle)
4. php artisan kuyoto:upgrade  (naye migrations + naye settings + templates + cache clear — ek hi command)
5. php artisan storage:link    (Windows par admin rights chahiye; na bane to bhi photos chalegi — neeche dekho)
6. npm install && npm run build  (sirf tab jab aap JS/CSS badlo; public/build ZIP me ready hai)
```

Naya install: `php artisan migrate:fresh --seed` → `php artisan kuyoto:make-superadmin`.

**Cron zaroori hai** (live server): `* * * * * php artisan schedule:run` — analytics har minute ek saath save hote hain, interest data har 10 minute.

## Kya theek hua (bugs)

| Problem | Fix |
|---|---|
| Profile photo / logo upload ke baad dikhti nahi thi (broken image) | Photo URL ab us domain se banta hai jisse site khuli hai (APP_URL galat ho tab bhi). `public/storage` link na ho to Laravel khud photo serve karta hai. WebP support na ho to JPG. Phone ki tedhi photo seedhi hoti hai. Purani photo delete hoti hai. |
| Galat file / chhoti photo par 500 error | Ab saaf message: "Photo is too small…", "iPhone HEIC…", etc. |
| Brand ka booking page production build me 500 deta tha | Ek page doosre page ko import kar raha tha → Vite manifest me missing. Fix + `npm run build` ab har page check karta hai. |
| Signup me "I agree" ke text par tap → Terms page khul jaata tha aur form ka data ud jaata tha | Terms/Privacy ab naye tab me; checkbox bada (mobile). |
| Brand phone verify kiye bina booking nahi kar sakta tha aur pata nahi chalta tha kaise | Booking form par hi "Verify mobile" popup: number → SMS code → booking apne aap chali jaati hai. Verification page par bhi same. |
| Hero me mobile par photos sirf left side | Grid ab har screen size par poori width. |
| Hero/cards me demo (placeholder) faces hamesha | Ab sirf asli upload ki hui photos. Placeholder tabhi jab koi photo na ho (8 se kam ho to mix). |
| Notification me `{preview}` jaisa raw text | Missing values hata diye, sab templates ko sahi values milti hain. |
| Bell notifications queue worker ke bina nahi aate the | In-app notification turant save hota hai; sirf email queue me. |
| Booking states "requested · user" jaise raw | "Requested · Brand" (English / Hinglish / Hindi). |
| "Log in to book" ke baad wapas homepage | Ab login ke baad wahi creator profile khulta hai. |
| Brand onboarding "Save & find creators" dashboard par bhejta tha | Ab apne sheher ke creators khulte hain. |
| Website field me "instagram.com/x" reject | Apne aap https:// lag jaata hai. |
| Deploy guide ka Nginx `/app/` → Reverb | Isse poora brand panel band ho jaata. Ab Reverb `ws.` sub-domain par. |

## Naye features

- **Live notifications** — bell + slide-in card bina refresh (≈20 sec). Database par load nahi: kuch naya na ho to answer cache se.
- **Browser push** (Kuyoto band ho tab bhi phone/PC par notification) — apne server se, koi Firebase/extra package nahi. Keys apne aap banti hain. Login ke baad "Turn on notifications" card. Settings → Notifications me on/off + "Send me a test".
  - iPhone: Safari 16.4+, "Add to Home Screen" ke baad.
- **Interest engine** — har user kya dekhta/search/shortlist/book karta hai usse uski pasand (category + city) seekhta hai. Purani activity dheere-dheere kam weight (2 hafte half-life).
  - Brand home par "Picked for you".
  - Naya creator live ho → us niche + city ke brands ko ek notification. Naya campaign → us niche/city ke creators ko.
  - Har insaan ko 20 ghante me max ek suggestion alert. User Settings me band kar sakta hai aur apni history clear kar sakta hai.
  - Python ki zaroorat nahi rakhi: ye PHP me hai taaki WAMP/shared hosting par bhi chale. Baad me ML chahiye to `App\Domain\Growth\Interests` hi ek jagah hai.
- **Photo check (number / username)** — photo upload se pehle phone me hi photo padhi jaati hai (OCR, self-hosted, koi data bahar nahi jaata). Phone number, @username, link, email, "insta/whatsapp" likha ho → "Photo not approved…" error. Kapdon par chhota text chalega. Bahut zyada likha text (poster jaisa) → reject. Server par `tesseract` install ho (`OCR_DRIVER=tesseract`) to server bhi dobara check karta hai.
- **Hinglish** — language menu: English · Hinglish · हिन्दी. Main website ab proper English me. Hinglish ke shabd Superadmin → Translations (locale `hing`) se badlo, CMS sections me "Hinglish" tab.
- **CMS se Google login** — Settings → *Login & sign-up*: on/off, Client ID, Client Secret (encrypted save). .env chhune ki zaroorat nahi. Isi group me OTP login on/off, brand/creator signup on/off, MSG91 SMS keys.
- **Copy & inspect protection** — Settings → *Copy & inspect protection*: right-click, F12/Ctrl+Shift+I/Ctrl+U, copy, paste, text select, image drag — har ek alag switch; sirf website par ya dashboards par bhi. Admin panel par kabhi nahi lagta. (Ye aam logon ko rokta hai; asli security server par hai.)
- **Naya brand dashboard** — search hero, "Needs your action", live collab progress, Picked for you, category grid. **Creator dashboard** — photo + "Live in search" status + "Taking bookings" switch.
- **Phone par app jaisa** — creator profile par neeche sticky "₹… Book now" bar, bottom sheets, bade touch targets.
- **Kam database load** — cache + session `file` (ya Redis), profile-view/search analytics batch me, bell count cache me.

## Security (test kiya)
- Ek brand doosre brand ki booking/chat nahi khol sakta, creator doosre creator ki nahi (404). Guest/galat role → login.
- Push subscription sirf apne account ke liye (CSRF ke saath), sirf https endpoint.
- Uploads: type check + re-encode (andar chhupa code hat jaata hai) + random naam; storage route `..`/`.php` block.
- Google/MSG91 secrets encrypted in DB.

## Test results
- `php artisan test` — 74 tests, 1186 checks, sab pass (16 naye v1.5 tests).
- Asli Chrome (390px phone + 1280px desktop): creator signup → onboarding (photo, niche, platform, package) → public profile; brand signup → onboarding (logo) → book → phone OTP → creator ko 17 sec me live notification → accept → pay (test gateway) → start → deliver → approve → creator earnings ₹1,350; chat dono taraf live, number mask.
- 254 pages (guest/brand/creator × phone/desktop) khole: koi JS error nahi, koi 500 nahi, mobile par side-scroll nahi.

## Abhi bhi aapko karna hai (keys ke bina test nahi ho sakta)
- Payment gateway live keys (Settings → Payments). Test gateway production me band rehta hai.
- MSG91 (OTP SMS) keys — tab tak OTP sirf `storage/logs/laravel.log` me.
- Google login ke liye Google Cloud me OAuth client (Redirect URL: `https://YOUR-DOMAIN/auth/google/callback`).
- Mail (SMTP) — `.env`.
- Real phone par push notification ek baar check karo (HTTPS chahiye; localhost par bhi chalta hai).
- Legal pages (Terms/Privacy) — lawyer se review.
