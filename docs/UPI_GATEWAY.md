# UPI Gateway ko Kuyoto se jodna (bina commission ke payment)

Kuyoto me ab ek naya payment option hai: **UPI Gateway** — wahi self-hosted app jo aapne diya (`upi-gateway-production.zip`).
Brand "Pay" dabata hai → gateway ke pay page par QR / UPI apps khulte hain → paisa **seedha aapke UPI/bank** me aata hai → Kuyoto ko khabar milti hai aur booking "Paid" ho jaati hai.

Kuyoto aur gateway **do alag apps** hain. Gateway ko alag address par install karna hai (jaise `https://pay.aapkadomain.com`). Uska code Kuyoto ke andar nahi milaya gaya — isse dono alag-alag update ho sakte hain aur ek ki dikkat doosre ko nahi rokti.

## Kaun si cheez kahan badalti hai

| Kya | Kahan |
|---|---|
| UPI ID / QR, naya UPI account, daily limit, account rotation | **Gateway ka dashboard → Payment accounts** |
| Manual payment (UTR) approve karna | **Gateway ka dashboard → Orders** |
| Kaun sa gateway chalu hai (UPI / Razorpay / Cashfree / Test) | Kuyoto **Superadmin → Settings → Payments → Active payment gateway** |
| Gateway ka address, ek payment ki max limit, refund ka tareeka, pay page ka note | Kuyoto **Superadmin → Settings → Payments** (UPI wali lines) |
| API key, secret, webhook secret | Sirf server ki **`.env`** file (security ke liye admin panel me nahi) |
| Connection theek hai ya nahi, webhook URL copy karna | Kuyoto **Superadmin → System** |
| Manual refund "bhej diya" mark karna | Kuyoto **Superadmin → Refunds** |

## Setup — ek baar

1. **Gateway install karo** apne subdomain par (uski README / `docs/CPANEL.md` ke hisaab se), HTTPS ke saath. Admin login banao.
2. Gateway dashboard → **Payment accounts** → apna UPI account jodo. Teen tarah ke account hote hain:
   - **Any UPI ID (manual verify)** — koi bhi UPI ID. Commission zero. Lekin customer payment ke baad UTR number daalta hai aur **aapko har payment gateway dashboard me approve karna padta hai**. Tab tak Kuyoto me booking "payment pending" rehti hai.
   - **Paytm for Business (auto verify)** — commission zero aur payment apne aap verify. Dhyan rahe: gateway ke apne code ke mutabik ye Paytm ka *unofficial* status tareeka use karta hai jo "bina notice badal sakta hai". Chale to best; band ho jaye to manual par aa jana.
   - **PhonePe PG / Paytm PG (official)** — ye asli payment gateways hain, inki apni fees lagti hai.
3. Gateway dashboard → **API & Webhooks**:
   - **API Key** aur **API Secret** copy karo. (`test_key_…` = sandbox, asli paisa nahi; `key_…` = live.)
   - **Webhook URL** me ye daalo: `https://AAPKA-KUYOTO-DOMAIN/webhooks/upigateway` (Superadmin → System par copy button hai).
   - **Webhook signing secret** copy karo.
4. Gateway dashboard → **Settings → Allowed redirect domains** me apna Kuyoto domain jodo (jaise `kuyoto.in`). Isse payment ke baad customer apne aap Kuyoto par wapas aata hai. Na jodo to bhi payment chalega, bas wapas khud aana padega.
5. Kuyoto server ki `.env` me:
   ```
   UPI_GATEWAY_URL=https://pay.aapkadomain.com
   UPI_GATEWAY_KEY=key_xxx
   UPI_GATEWAY_SECRET=sec_xxx
   UPI_GATEWAY_WEBHOOK_SECRET=xxxx
   ```
   phir `php artisan optimize:clear`.
6. Kuyoto **Superadmin → Settings → Payments → Active payment gateway = "UPI Gateway"**. Save.
7. Jaanch: **Superadmin → System** par "UPI Gateway" hara dikhna chahiye ("live keys · 1 UPI account(s)"). Server par `php artisan kuyoto:upi-check` bhi yahi batata hai.
8. Kuyoto ka cron chalu hona chahiye (`* * * * * php artisan schedule:run`) — har 2 minute me khule payments dobara check hote hain. Gateway ka apna cron/queue bhi uski guide ke hisaab se chalu rakho, warna webhook nahi aayenge.
9. Pehle **sandbox keys** (`test_…`) se ek poori booking karke dekho, phir ₹1–₹10 ka asli payment, tab live karo.

## Payment Kuyoto ko kaise pata chalta hai (teen raaste, koi ek kaafi hai)

1. **Webhook** — gateway turant signed message bhejta hai (`order.paid`). Kuyoto signature, 5-minute time, order aur **amount** check karta hai.
2. **Wapas aana** — customer pay page se Kuyoto par lautta hai, Kuyoto gateway server se seedha status poochta hai.
3. **Har 2 minute ka check** — agar webhook na aaye aur customer browser band kar de, tab bhi 48 ghante tak khule payments check hote rehte hain.

Teeno ek hi jagah khatam hote hain aur ek payment kabhi do baar count nahi hota.

## Zaroori baatein (seedhi)

- **Ek payment ki limit ₹1,00,000** hai (gateway ki). Kuyoto me isse kam bhi rakh sakte ho (Settings → Payments).
- **Pay link 15 minute** me expire hota hai (gateway ki setting). Expire ho jaye to brand dobara "Pay" dabaye — naya link banta hai.
- **Refund:** UPI se software paisa wapas nahi bhej sakta. Do tareeke (Settings → Payments → "UPI: refund kaise ho"):
  - *Wallet* (default) — refund turant brand ke Kuyoto wallet me, jisse wo agli booking kar sake.
  - *Manual* — refund "Pending" rehta hai; aap khud UPI se bhejo aur **Superadmin → Refunds → "I have sent this money"** dabao.
- **Creator ka payout** pehle jaisa hi hai: paisa aapke account me aata hai, creator ko aap Superadmin → Payouts se approve karke khud bhejte ho.
- **Paisa aapke apne account me rukta hai** jab tak creator ko nahi dete. Chhote scale par chalega, lekin doosron ke liye paisa collect karke rakhna India me regulated kaam hai (payment aggregator / escrow ke niyam). Bade scale se pehle ek CA ya vakeel se zaroor pooch lo. GST invoice Kuyoto pehle ki tarah banata hai.
- **Production me sandbox order** se asli booking kabhi paid nahi hoti (jaan-boojh kar roka gaya hai).
- **Keys admin panel me kyun nahi?** Admin panel ka password leak ho to bhi payment keys safe rahen, isliye sirf `.env`.

## Mobile app (Flutter)

Checkout ka jawab aisa aata hai:

```json
{ "payment": "PAY…", "checkout": { "driver": "upigateway", "url": "https://pay…/pay/ORD…", "upi_intent": "upi://pay?pa=…&am=…&tr=…", "expires_at": "…" } }
```

- `upi_intent` ho to seedha UPI app kholo (`url_launcher`); warna `url` ko WebView / browser me kholo.
- Wapas aane par `POST /api/v1/payments/{payment}/confirm` bulao jab tak `ok: true` na aaye (har 3–5 second, 2–3 minute tak), ya booking dobara load karo.

## Kya test hua, kya nahi

- **Test hua (6 automated tests):** order banana (sahi amount/format), signed webhook se paid, galat signature / purana time / galat amount / kisi aur ka order reject, duplicate webhook se double payment nahi, bina webhook ke return page aur 2-minute check se paid, UTR "review" me khula rehna, expire hone par dobara pay, wallet aur manual refund, limit, keys na hone par crash nahi.
- **Kaise:** gateway ko uske asli code se padhe gaye request/response/webhook format ke hisaab se *simulate* kiya gaya.
- **Test nahi hua:** asli chalta hua gateway (yahan MySQL nahi tha, isliye use install nahi kar paya), asli UPI apps (GPay/PhonePe/Paytm), Paytm for Business auto-verify, aur aapki hosting par cron/webhook. Isliye step 9 zaroor karna.
