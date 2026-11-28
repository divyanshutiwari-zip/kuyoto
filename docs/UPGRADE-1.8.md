# Kuyoto v1.8.0 — Kuyoto ki apni design language, naya login/register, animated K

## Aapne kya kaha tha → ab kya hai

| Aapki baat | v1.8 me |
|---|---|
| Keyboard wale emojis nahi chahiye | Poore UI me emojis hata diye. Rating ab **star icons**, leaderboard/referral me **medal icons** (gold/silver/bronze), contest me trophy icon. Success messages, AI captions, notification templates aur settings help se bhi emojis hataye. `kuyoto:upgrade` aapke database (templates, CMS sections, translations) me bache emojis bhi saaf karta hai — ₹ aur हिन्दी safe rehte hain. |
| Login / Register Kuyoto ki theme me, user aur influencer ka connection bane | Naya **“Two sides. One K.”** design. Kuyoto ka K logo hi kahani hai: **hara wedge = creators**, **dark wedge = businesses**, dono ek stem par milte hain. Jo side aap chunte ho wo wedge jalta hai aur halka-halka “connect” hota rehta hai, doosra dim ho jaata hai. Saath me “Creators” (asli creator faces) aur “Businesses” (café, salon, gym… icons) ke tags. Role chunne ke liye do **interlocking ticket** buttons (brand / creator). Phone par upar dark brand band + neeche app jaisi sheet. |
| Logo animation jahan zaroorat ho | K logo ab live SVG hai: **login/register aur admin login par khud banta hai** (stem upar uthta hai, dono wedge aakar milte hain). Slow page par chhota **K loader** (sirf 0.6 s se zyada lage tab). Brand/creator home ke dark cards me halka K watermark. |
| Border designs alag, “AI se bana” na lage | Signature style (logo se liya gaya): card ke kone me **chhota hara wedge**, booking status card par **ticket notches + perforation line**, list ke beech **dashed (perforated) lines**, badges **sticker style**, buttons **“pressed”** (neeche solid edge, tap par dabte hain), section labels ke aage wedge tick. Blurry glow-blobs hata ke dot-grid texture. |
| Superadmin se har choti cheez control | **Settings → Look & feel**: card style (Ticket / Soft / Outline), button style (Pressed / Flat / Glow), corners (Sharp / Normal / Round), animations (Full / Calm / Off), K logo animation on/off, K loader on/off, texture on/off, app tab labels on/off, login design (Connect / Classic), creator faces on/off, live numbers on/off + **kitne se kam ho to number chhupao**, login ki teeno lines (business side, creator side, K ke neeche wali line). Sab bina code badle, page reload par turant. |
| Kuch naya | **Settings → App announcement**: app ke andar upar ek message bar (jaise “Diwali offer…”) — kaun dekhe (brands / creators / dono), English + Hinglish text, icon, colour, button link, close kar sakein ya nahi, **start/end time**. Close kiya hua bar us device par dobara nahi aata. |

## Upgrade (WAMP / server)

```
1. Backup (folder + database).
2. Naye files copy karo (.env aapki hi rahegi).
3. php artisan kuyoto:upgrade
   → naye settings (Look & feel, App announcement) + database se emojis ki safai
```

`public/build` ZIP me ready hai. Hosting par PHP 8.4+ chahiye (v1.7 note dekho).

## Test

- 108 automated tests pass (4 naye: look & feel switches HTML tak pahunchte hain, login copy + number threshold + classic layout, announcement audience/time window, emoji helper ₹/हिन्दी nahi todta).
- Login / creator register: phone 390px + desktop 1366px, **light aur dark dono** me screenshot se check — horizontal overflow 0.
- App screens (home, booking, Me) naye style me phone par check.
