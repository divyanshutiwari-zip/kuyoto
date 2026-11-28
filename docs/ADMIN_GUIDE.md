# Superadmin guide (owner ke liye)

Kuyoto ki har cheez — text, rate, commission, theme, plans, offers — aap khud superadmin se badal sakte ho. Developer ki zarurat nahi.

## 1. Login
- Address: `https://aapki-site/<ADMIN_PATH>/login`. `ADMIN_PATH` server ki `.env` me likha secret shabd hai. Ye kisi ko mat batana.
- Website par admin ka koi link nahi hai. `/admin` khologe to 404 aayega, aur ye jaan-boojh kar hai.
- Pehli baar login par QR code aayega. Google Authenticator se scan karo. Har login par 6-digit code lagega (2FA zaroori hai).
- Password bhool gaye? Server par `php artisan kuyoto:make-superadmin --email=aap@email` chalao.
- **Ctrl/Cmd + K** dabao to search khulega. Kisi bhi creator, brand, booking ya setting par seedha jao.

## 2. Website badalna (CMS)
**Content → Pages**
- Har page sections se bana hai: hero, categories, creators, FAQ, pricing, etc.
- Section par click karo → right side me saare text, images, buttons aur colours badlo → **Save**.
- Har section me **English / हिंदी** tabs hain. Hindi khali chhodoge to English dikhegi.
- **+ Add section** se 29 types ke blocks milte hain (face-wall hero, calculator, waitlist, countdown, ad slot…).
- Drag karke order badlo. Aankh icon se hide karo. "Show from / until" se festival banner schedule karo.
- Galti ho gayi? **Revisions** se purana version wapas lao.
- **SEO panel** me title, description aur share image hain, saath me score aur tips bhi.

**Content → Menus**: header, footer aur mobile bottom tabs ke links.
**Content → Media**: saari images. Upload hote hi WebP me badal jaati hain.
**Content → Blog**: posts, categories, authors, comments.

## 3. Look & feel
- **Themes**: 8 website themes hain (Raat Bazaar, Din, Mehendi, Neon Chai, Monsoon, Diwali, Holi, Cricket Night) + panel themes. "Activate" dabao, aur "Schedule" se Diwali theme 1–5 Nov jaise auto chalao.
- **Settings → Branding**: logo, default dark/light mode, aur users ke accent colours.

## 4. Paisa (Money)
**Settings → Commission & fees**
- Brand markup % (default 15%), flat platform fee (default ₹40), creator commission % (default 10%), GST %.
- Udaharan: creator ka rate ₹500 → brand ko ₹636 dikhega (₹500 + ₹75 markup + ₹40 fee + ₹20.70 GST). Creator ko ₹450 milenge.
- Card par hamesha **sirf ek all-inclusive price** dikhti hai (D5).
- Checkout par fee line dikhani hai ya nahi → `checkout.show_fee_line`. ⚠ Ye CA/lawyer se confirm karein. GST invoice hamesha itemised banega, ye kanoon hai.

**Commission rules** (Money → Commission rules): kisi city, category ya ek creator ke liye alag rate rakh sakte ho. Sabse specific rule jeetta hai.
**Finance → Payouts**: creators ki payout requests approve/reject karo. **Ledger** me har rupaye ka hisaab hai.
**Payment gateway**: Settings → Payments → `fake` (testing) / Razorpay / Cashfree. Live keys sirf server `.env` me jaati hain.

## 5. Kaun kya kar sakta hai — Verification matrix (D2)
**Settings → Verification rules**: ek table hai — kaunsa feature (payout, booking, ads, badge…) kis verification (phone, KYC, bank, social…) ke baad khulega. Tick lagao, save karo, turant lagu.
Accounts signup par turant active hote hain (D1). Verification sirf specific features ke liye hai.

## 6. Plans & offers
- **Plans**: Brand (Starter / Growth / Agency) aur Creator (Free / Pro, 14 din trial). Har plan ke limits (shortlists, campaigns, AI, ad credits…) yahin set hote hain.
- **Coupons** aur **Offers**: festival offer banao. Offer ke saath theme bhi jod sakte ho — offer chalega to theme bhi badal jayegi.
- **Creators → Show → Plan**: kisi ko manually Pro do.

## 7. Feature switches
**Settings → Feature flags**: wallet, open campaigns, ads, creator tool, Google login, captcha, video upload (D8, default band), waitlist mode, AI…
Har flag ko sirf kuch plans, cities ya dates ke liye bhi ON kar sakte ho.
**Waitlist mode ON** = homepage par waitlist page dikhega (launch se pehle ke liye).

## 8. Trust & safety
- **Verifications** queue: KYC, social proof, bank → approve/reject (reason ke saath).
- **Trust**: strikes, appeals, reports. 1 strike = warning, 2 = search se hide, 3 = suspend. Ye numbers Settings → Trust me badal sakte ho.
- **Messages**: chat me number/UPI share karne ki koshish yahan flag hoti hai.
- **Blacklist**: email, phone ya IP block karo.

## 9. Bookings & disputes
**Bookings**: har booking ka timeline. **Disputes**: dono ka evidence dekho → Full refund / Partial refund / Release to creator.

## 10. Ads (D3)
- **Ads**: brands aur creators khud paid ads banate hain. Aap approve/reject/pause karte ho.
- **Ad slots**: kahan ads dikhenge aur rate kya hoga (homepage banner, directory, profile…).
- **Sponsored posts**: blog par paid article packages.

## 11. SEO
**SEO**: title template, robots.txt, llms.txt (AI search ke liye), Google Analytics ID, head/body scripts, redirects, 404 log.

## 12. Bhasha (Languages)
**Translations**: website ka har chhota text (buttons, messages) yahan English/Hindi me edit karo.

## 13. Staff
**Staff & roles**: team member add karo aur role do (Content editor, Moderator, Finance, Support) ya apna role banao. Staff ko sirf wahi modules dikhte hain jinki permission hai. Har badlaav **Audit log** me jata hai (kisne, kab, kya).

## 14. Settings history
Har setting change ka record hai. **History → Rollback** se ek click me purani value wapas.

## 15. Add-on features (v1.2)
- **Settings → Feature flags**: har naya feature ka apna switch hai. OFF karte hi menu chhup jaata hai — website aur mobile app dono me. Poori list: `docs/ADDONS.md`.
- **Settings → Add-on features**: numbers yahan badlo — level ke rules aur commission chhoot, advance kitna %, instant payout fee, cashback %, ambassador inaam, squad me kitne log, check-in kitne metre tak, KYC provider.
- **Lessons / Events / Event tickets / Gift cards / Referral contests**: left menu me naye pages. Event ticket par "Check in" button entry ke time dabao. Gift card yahan se free me bhi bana sakte ho (promo ke liye).
- **Creators → kisi creator ko kholo → menu**: "Make city ambassador", "Recalculate level", "Refresh follower counts".
- Jo switch abhi OFF rakhe hain aur kyun: **Instant payout** aur **Advance release** (payout gateway live hone ke baad), **Cashback** (aapka margin decide karega), **WhatsApp replies / Follower counts / Instant KYC** (keys chahiye).

## 16. Mobile app & API
- **Settings → Mobile app & API**: app login kitne din chale, minimum app version (purani app ko "update karo" dikhega), per-minute limit.
- **Settings → Languages**: kaun si bhashayein dikhen. Marathi, Bengali, Tamil, Telugu, Gujarati, Bhojpuri ke sirf menu/button translate hain — baaki **Translations** page se bharo aur kisi native speaker se check karwao.
- Flutter developer ko `docs/API.md` de do. Usme sab likha hai.

## 17. Login ke baad ka home (v1.3)
- **Settings → Logged-in home**: brand aur creator ke home par kaun si rows dikhen aur kis order me — list me naam aage-peeche karo ya hata do. "Creators per row" se ek row me kitne creators.
- "Hide the other side's pages…" ON rahe to login ke baad brand ko creator-join wali cheezein nahi dikhti aur creator ko brand wali.
- **Feature flags → Personal home after login** OFF karoge to sabko purana marketing home hi dikhega.
- Login ke baad bhi marketing page dekhna ho to address me `/?site=1` lagao.

## 18. UPI Gateway (v1.4)
Poori guide: `docs/UPI_GATEWAY.md`. Chhote me — **Settings → Payments** me gateway chuno aur address daalo; UPI ID gateway ke apne dashboard me badlo; **System** par connection aur webhook URL; **Refunds** par manual refund tick karo.

## Zaroori yaad rakhne wali baatein
- `.env` file kabhi kisi ko mat bhejo, kahin upload mat karo.
- Live payment keys tabhi daalo jab test mode me poora booking flow chal gaya ho.
- Legal pages (Terms, Privacy, Refund) draft hain. Launch se pehle lawyer se check karwao.
