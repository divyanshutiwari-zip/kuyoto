# Kuyoto v1.9.0 — "Our work" (reels, reviews, case studies, client brands), saaf login, mobile search fix

## Aapne kya kaha tha → ab kya hai

| Aapki baat | v1.9 me |
|---|---|
| Search screen mobile par sahi nahi (filter wala hissa aadhi screen le raha tha) | Ab sirf **ek patli search bar** upar chipakti hai (search + filter button). City, “Near me”, sort aur categories normal scroll hote hain. Tablet (768px) par bhi sab ek line me fit. App ke andar “Find creators” bhi isi tarah compact. |
| Cards me star chadha hua | Creator card ka neeche wala hissa naye sire se: **line 1 = city + doori**, **line 2 = price + rating** (kabhi overlap nahi), “Great value” ek chhota tag, badge icons sirf jab jagah ho. Ticket ke kate kinare ab har screen size par theek perforation line par aate hain. |
| Login screen me logo hi logo, ajeeb lag raha | Bade apps jaisa: **sirf ek logo** (upar), saaf form, brand/creator ka ek simple switch (store / star icon). Desktop par right side me **asli proof**: creators ki photos, ek client review ya reel, aur “Brands that booked through Kuyoto” logos. Phone par sirf form + ek patli line (“Trusted by Sharma Sweets, Chai Adda & 6 more”). |
| Humare reels review, clients ke brands, kiye hue collabs ka koi section nahi | Naya module **Superadmin → Website & CMS → Our work**. 5 type: **Reel / video review**, **Client review** (quote + photo + stars + optional reel), **Case study** (apna page /work/naam: kahani, numbers, gallery, reel, client quote), **Client brand** (logo), **Campaign photo**. Har item par: featured, draft/published, order, aur **kahan dikhe** (Homepage / Our work page / Login / For brands / For creators). |
| Homepage par dikhna chahiye | Homepage par 4 naye sections apne aap lag gaye (Trending creators ke baad): **client brands ki moving strip**, **reel reviews**, **case studies**, **client reviews**. Content “Our work” se aata hai — page builder me kuch type nahi karna. Section khali ho to chhup jaata hai. Purane typed testimonials/work blocks hide kiye (page builder se wapas on kar sakte ho). |
| — | Naya page **/work** (filters: Reels / Case studies / Reviews / Photos) + har case study ka page. Header aur footer menu me “Our work” link. Sitemap me add. |
| Mobile / desktop alag sizes | 320, 360, 390, 768, 1024, 1366 par check kiya — kahin side-scroll nahi. |

## Superadmin controls
- **Our work** (naya menu): add / edit / feature / hide / order / delete.
- **Settings → Our work**: page on/off, menus me dikhana, page title/sub-title, login par proof dikhana.
- Staff permission **“Our work”** (`showcase.edit`) — Content editor, SEO, Marketing, Sales templates me pehle se.

## Pehle kya daalein (launch ke liye best)
1. 6–8 **client brand logos** (transparent PNG/SVG).
2. 3–5 **reel reviews** (Instagram/YouTube link + 9:16 cover photo + ek number, jaise “48K views”).
3. 2–3 **client reviews** (photo + 1–2 line).
4. 1–2 **case studies** (title, brand, numbers, short kahani).

## Upgrade
```
php artisan kuyoto:upgrade
```
→ naya table (Our work) + settings + homepage sections + menu links + permissions. Dobara chalana safe hai.
Local demo me sample items (demo brand logos) aate hain — live server par nahi.

## Test
- 111 automated tests pass (3 naye: admin me type-wise checks + script safai, /work aur case study page + homepage sections + sitemap, login proof sirf “Login” wale items).
