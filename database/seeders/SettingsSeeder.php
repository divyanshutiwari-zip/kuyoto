<?php

namespace Database\Seeders;

use App\Domain\Settings\SettingCaster;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Every business value the code reads via setting('group.key'). Idempotent: existing values
 * are NOT overwritten (so re-seeding never undoes the owner's changes), only labels/help/options refresh.
 * Money is stored in paise. Edit everything in Superadmin → Settings.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $sort = 0;
        foreach ($this->rows() as $r) {
            [$key, $value, $type, $label] = $r;
            $help = $r[4] ?? null;
            $options = $r[5] ?? null;
            [$group, $k] = explode('.', $key, 2);
            $row = Setting::firstOrNew(['group' => $group, 'key' => $k]);
            if (! $row->exists) {
                $row->value = SettingCaster::store($value, $type);
            }
            $row->fill(['type' => $type, 'label' => $label, 'help' => $help, 'options' => $options ? json_encode($options, JSON_UNESCAPED_UNICODE) : null, 'sort' => ++$sort])->save();
        }
        // v1.5: Hinglish joins the language menu on existing installs too (only if the owner never changed the list).
        $rails = Setting::where('group', 'home')->where('key', 'brand_rails')->first();
        if ($rails && json_decode((string) $rails->value, true) === ['categories', 'nearby', 'trending', 'top_rated', 'budget', 'new', 'events', 'learn']) {
            $rails->update(['value' => json_encode(['for_you', 'categories', 'nearby', 'trending', 'top_rated', 'budget', 'new', 'events', 'learn'])]);
        }
        $loc = Setting::where('group', 'i18n')->where('key', 'enabled_locales')->first();
        if ($loc && json_decode((string) $loc->value, true) === ['en', 'hi']) {
            $loc->update(['value' => json_encode(['en', 'hing', 'hi'])]);
        }
        app(\App\Domain\Settings\Settings::class)->flush();
        \Illuminate\Support\Facades\Cache::forget('features.keys');
    }

    private function rows(): array
    {
        $robots = "User-agent: *\nAllow: /\nDisallow: /app\nDisallow: /creator\nDisallow: /pay\nDisallow: /api";

        return [
            // ---------- Site ----------
            ['site.name', 'Kuyoto', 'string', 'Site name'],
            ['site.legal_name', 'Kuyoto', 'string', 'Legal / company name', 'Invoices aur footer me'],
            ['site.tagline', 'India\'s location-aware influencer marketplace', 'string', 'Tagline'],
            ['site.support_email', 'support@kuyoto.in', 'email', 'Support email'],
            ['site.support_whatsapp', '', 'string', 'Support WhatsApp number', 'Format: 9198XXXXXXXX. Khali = WhatsApp button hidden'],
            ['site.footer_about_en', 'Kuyoto connects local businesses with creators in their own city — from metros to mohallas.', 'textarea', 'Footer about (English)'],
            ['site.footer_about_hi', 'Kuyoto लोकल बिज़नेस को उनके अपने शहर के क्रिएटर्स से जोड़ता है — मेट्रो से मोहल्ले तक।', 'textarea', 'Footer about (Hindi)'],
            ['site.made_in_en', 'Made in Bharat, for Bharat.', 'string', 'Footer line (English)'],
            ['site.made_in_hi', 'भारत में बना, भारत के लिए।', 'string', 'Footer line (Hindi)'],
            ['site.social_links', ['instagram' => 'https://instagram.com/kuyoto.in', 'youtube' => '', 'x' => '', 'linkedin' => '', 'facebook' => ''], 'json', 'Social links', 'Khali link = icon hidden'],

            // ---------- Appearance ----------
            // ---------- Our work (v1.9) ----------
            ['work.enabled', true, 'bool', '“Our work” page is on', '/work page + case study pages'],
            ['work.show_in_menus', true, 'bool', 'Show “Our work” in website menus'],
            ['work.page_title', 'Our work — reels, results & reviews', 'string', 'Our work page title'],
            ['work.page_subtitle', 'Collabs we have done for local businesses, the reels that came out of them, and what our clients say.', 'textarea', 'Our work page sub-title'],
            ['work.login_proof', true, 'bool', 'Show our work on login / register', 'Client brands + one review or reel (only items you tick for “Login / register”)'],
            // ---------- Look & feel (v1.8) — every visual detail switchable without code ----------
            ['ui.card_style', 'ticket', 'select', 'Card style', 'Ticket = Kuyoto signature (perforated edges, crisp borders). Soft = rounded shadow cards. Outline = flat lines only', ['ticket' => 'Ticket (signature)', 'soft' => 'Soft', 'outline' => 'Outline']],
            ['ui.button_style', 'pressed', 'select', 'Button style', 'Pressed = solid button with a hard offset edge that presses down on tap', ['pressed' => 'Pressed (signature)', 'flat' => 'Flat', 'glow' => 'Glow']],
            ['ui.radius', 'normal', 'select', 'Corner roundness', null, ['sharp' => 'Sharp', 'normal' => 'Normal', 'round' => 'Round']],
            ['ui.motion', 'full', 'select', 'Animations', 'Calm = fewer, shorter animations. Off = no animation anywhere', ['full' => 'Full', 'calm' => 'Calm', 'off' => 'Off']],
            ['ui.logo_motion', true, 'bool', 'Animate the K logo', 'Logo builds itself on login/register and loading screens'],
            ['ui.page_loader', true, 'bool', 'Show K loader on slow pages', 'Small animated K appears only if a page takes longer than 0.6 s'],
            ['ui.texture', true, 'bool', 'Film-grain texture on dark hero areas'],
            ['ui.tab_labels', true, 'bool', 'Show labels under app tab icons (phone)'],
            ['ui.auth_layout', 'connect', 'select', 'Login / register design', 'Connect = brand + creator “two halves of the K” design. Classic = simple form with photo wall', ['connect' => 'Connect (new)', 'classic' => 'Classic']],
            ['ui.auth_show_faces', true, 'bool', 'Show creator faces on login / register'],
            ['ui.auth_show_stats', true, 'bool', 'Show live numbers on login / register', 'Real counts: creators, businesses, live cities'],
            ['ui.auth_stats_min', 20, 'int', 'Hide a number until it reaches', 'e.g. 20 = “creators” count shows only after 20 creators join'],
            ['ui.auth_brand_title', 'Your city’s creators, one tap away', 'string', 'Login/register big line — business side'],
            ['ui.auth_creator_title', 'Local brands are looking for you', 'string', 'Login/register big line — creator side'],
            ['ui.auth_connect_line', 'Two sides. One K.', 'string', 'Line under the animated K'],
            // ---------- In-app announcement (v1.8) ----------
            ['announce.enabled', false, 'bool', 'Show announcement bar in the app', 'Top bar inside the brand / creator app (after login)'],
            ['announce.audience', 'all', 'select', 'Who sees it', null, ['all' => 'Brands + creators', 'brand' => 'Brands only', 'creator' => 'Creators only']],
            ['announce.text_en', '', 'string', 'Message (English)'],
            ['announce.text_hing', '', 'string', 'Message (Hinglish)', 'Empty = English shown'],
            ['announce.icon', 'bullhorn', 'string', 'Icon name (Font Awesome)', 'e.g. bullhorn, gift, bolt, calendar-day, circle-info'],
            ['announce.tone', 'brand', 'select', 'Colour', null, ['brand' => 'Green', 'accent' => 'Yellow', 'info' => 'Blue', 'pop' => 'Coral', 'danger' => 'Red']],
            ['announce.link', '', 'string', 'Button link (optional)', 'e.g. /app/plan or https://…'],
            ['announce.link_label', '', 'string', 'Button text (optional)'],
            ['announce.dismissible', true, 'bool', 'People can close it'],
            ['announce.starts_at', '', 'string', 'Start (optional)', 'YYYY-MM-DD HH:MM — empty = now'],
            ['announce.ends_at', '', 'string', 'End (optional)', 'YYYY-MM-DD HH:MM — empty = until you switch it off'],
            ['appearance.default_mode', 'dark', 'select', 'Default colour mode', 'Visitor ka system setting na mile to', ['dark' => 'Dark (Raat)', 'light' => 'Light (Din)', 'system' => 'Follow device']],
            ['appearance.logo_dark', 'brand/kuyoto-logo-dark-bg.svg', 'image', 'Logo (dark background)'],
            ['appearance.logo_light', 'brand/kuyoto-logo-light-bg.svg', 'image', 'Logo (light background)'],
            ['appearance.user_accents', ['#5BE584', '#FF6B6B', '#7C5CFF', '#FFB020', '#22C3EE', '#FF5FA2'], 'list', 'Accent colours users can pick', 'Ek line me ek hex colour'],

            // ---------- Commerce ----------
            ['commerce.brand_markup_percent', 15, 'percent', 'Brand markup %', 'Creator ke rate ke upar brand se. Cards par hidden (D5)'],
            ['commerce.platform_fee_flat', 4000, 'money', 'Flat platform fee per booking (₹)'],
            ['commerce.influencer_commission_percent', 10, 'percent', 'Creator commission %', 'Creator ki kamai se kata jata hai'],
            ['commerce.gst_percent', 18, 'percent', 'GST % on platform fee'],
            ['commerce.tds_percent', 1, 'percent', 'TDS % (194-O)'],
            ['commerce.min_rate', 50000, 'money', 'Minimum package price (₹)'],
            ['commerce.min_payout', 50000, 'money', 'Minimum payout (₹)'],
            ['commerce.max_commission_due', 0, 'money', 'Max unpaid commission before lock (₹)', '0 = koi limit nahi. "unpaid_dues_lock" flag ke saath'],
            ['commerce.payment_driver', 'razorpay', 'select', 'Payment gateway (legacy)', 'payments.gateway use hota hai', ['razorpay' => 'Razorpay', 'cashfree' => 'Cashfree', 'fake' => 'Test']],
            ['commerce.deliverable_types', ['reel', 'story', 'post', 'carousel', 'youtube_video', 'youtube_short', 'visit', 'event', 'ugc'], 'list', 'Deliverable types'],
            ['commerce.default_revisions', 1, 'int', 'Default revisions per package'],
            ['commerce.default_usage_days', 30, 'int', 'Default usage rights (days)'],
            ['commerce.chat_before_booking_free', true, 'bool', 'Free plan brands can chat before booking'],
            ['commerce.booking_terms', '', 'html', 'Booking terms (shown at checkout)'],
            ['commerce.cancellation_policy', '', 'html', 'Cancellation policy (shown at checkout)'],

            // ---------- Booking ----------
            ['commerce.request_expiry_hours', 48, 'int', 'Request expires after (hours)', 'Creator jawab na de to'],
            ['commerce.payment_window_hours', 72, 'int', 'Brand must pay within (hours)'],
            ['commerce.auto_approve_hours', 72, 'int', 'Auto-approve delivery after (hours)'],
            ['commerce.cancel_refund_percent_after_start', 50, 'percent', 'Refund % if brand cancels after work started'],

            // ---------- Checkout (D5) ----------
            ['checkout.show_fee_line', true, 'bool', 'Checkout par fee line dikhao', 'Dhyan do: India e-commerce / dark-pattern rules — CA/lawyer se confirm karein. Cards par fee kabhi alag nahi dikhti. GST invoice hamesha itemised'],
            ['payout.show_commission_line', true, 'bool', 'Creator payout statement me commission line dikhao'],

            // ---------- Payments ----------
            ['payments.gateway', 'fake', 'select', 'Active payment gateway', 'Live keys sirf server .env me', ['fake' => 'Test (no real money)', 'upigateway' => 'UPI Gateway (apna)', 'razorpay' => 'Razorpay', 'cashfree' => 'Cashfree']],
            ['payments.upi_gateway_url', '', 'string', 'UPI Gateway address', 'Jahan gateway install hai, jaise https://pay.aapkadomain.com — keys sirf server .env me'],
            ['payments.upi_max_amount', 10000000, 'money', 'UPI: sabse bada ek payment', 'Gateway ek order me ₹1,00,000 tak leta hai'],
            ['payments.upi_send_redirect', true, 'bool', 'UPI: payment ke baad Kuyoto par wapas bhejo', 'Gateway me Settings → allowed redirect domains me apna domain jodna zaroori hai'],
            ['payments.upi_refund_mode', 'wallet', 'select', 'UPI: refund kaise ho', 'UPI se paisa software wapas nahi bhej sakta', ['wallet' => 'Brand ke Kuyoto wallet me turant', 'manual' => 'Main khud UPI se bhejunga (refund Pending rahega)']],
            ['payments.upi_help', 'Pay with any UPI app. After paying, stay on the page until it says Paid.', 'string', 'UPI: pay button ke neeche note'],
            ['payments.min_payout', 50000, 'money', 'Minimum payout (₹)'],
            ['payments.payout_cycle', 'on_request', 'select', 'Payout cycle', null, ['on_request' => 'On request', 'weekly' => 'Weekly', 'monthly' => 'Monthly']],
            ['payments.payout_hold_days', 0, 'int', 'Hold earnings for (days) after approval'],
            ['payments.topup_min', 50000, 'money', 'Minimum wallet top-up (₹)'],
            ['payments.topup_presets', [100000, 250000, 500000], 'json', 'Top-up presets (paise)'],

            // ---------- Invoice ----------
            ['invoice.prefix', 'KY', 'string', 'Invoice number prefix'],
            ['invoice.seller_name', 'Kuyoto', 'string', 'Seller name on invoice'],
            ['invoice.seller_address', '', 'textarea', 'Seller address'],
            ['invoice.seller_gstin', '', 'string', 'Seller GSTIN'],
            ['invoice.footer_note', 'This is a computer generated invoice.', 'textarea', 'Invoice footer note'],

            // ---------- Trust ----------
            ['trust.chat_mode', 'mask', 'select', 'Contact details in chat', null, ['mask' => 'Mask automatically', 'block' => 'Block message', 'off' => 'Allow']],
            ['trust.chat_attempts_before_strike', 3, 'int', 'Contact-sharing attempts before a strike'],
            ['trust.strike_warn_at', 1, 'int', 'Warn at strikes'],
            ['trust.strike_hide_at', 2, 'int', 'Hide from search at strikes'],
            ['trust.strike_suspend_at', 3, 'int', 'Suspend at strikes'],
            ['trust.strike_expiry_days', 90, 'int', 'Strikes expire after (days)'],
            ['trust.hide_days', 7, 'int', 'Hide duration (days)'],
            ['trust.block_disposable_email', true, 'bool', 'Block disposable emails at signup'],
            ['trust.blocked_phrases', ['paytm me bhejo', 'gpay karo', 'direct payment', 'whatsapp pe aao'], 'list', 'Blocked phrases in chat'],
            ['trust.verified_badge_requires', ['social', 'kyc'], 'list', 'Verified badge needs'],
            ['trust.badge_rules', ['top_rated_min_rating' => 4.7, 'top_rated_min_reviews' => 5, 'fast_responder_minutes' => 60, 'new_rising_days' => 45], 'json', 'Badge rules'],
            ['trust.score_weights', ['completion' => 40, 'rating' => 30, 'response' => 15, 'repeat' => 15], 'json', 'Trust score weights', 'Total 100 rakho'],
            ['trust.appeal_email', 'trust@kuyoto.in', 'email', 'Appeals email'],
            ['trust.chat_notice_en', 'For your safety, keep chats and payments on Kuyoto. Phone numbers, emails and handles are hidden automatically.', 'textarea', 'Chat safety notice (English)'],
            ['trust.chat_notice_hi', 'आपकी सुरक्षा के लिए बातचीत और पेमेंट Kuyoto पर ही रखें।', 'textarea', 'Chat safety notice (Hindi)'],
            ['trust.policy_en', '<p>Be real, be on time, keep payments on Kuyoto. Fake followers, abuse or off-platform deals lead to strikes.</p>', 'html', 'Community rules (English)'],
            ['trust.policy_hi', '', 'html', 'Community rules (Hindi)'],
            ['trust.face_photo_rules_en', 'Clear face, good light. No phone numbers, usernames, links or poster text on the photo (text on clothes is fine).', 'textarea', 'Face photo rules (English)'],
            ['trust.photo_ocr_check', true, 'bool', 'Check photos for numbers / usernames before upload', 'Browser me hi photo padhi jaati hai (OCR). Number, @username, link, insta/whatsapp likha ho to photo reject.'],
            ['trust.photo_max_words', 12, 'int', 'Face photo: max words of written text', 'Isse zyada text (poster/banner jaisa) = reject. Kapdon par chhota text chalega. 0 = sirf contact check'],
            ['trust.photo_reject_message', 'Photo not approved: it shows :what. Please upload a clean photo without phone numbers, usernames or links.', 'textarea', 'Message when a photo has contact details', ':what = kya mila (phone number, social handle…)'],
            ['trust.face_photo_rules_hi', 'साफ़ चेहरा, अच्छी रोशनी, कोई टेक्स्ट या नंबर नहीं।', 'textarea', 'Face photo rules (Hindi)'],

            // ---------- Discovery ----------
            ['discovery.per_page', 24, 'int', 'Creators per page'],
            ['discovery.max_categories', 3, 'int', 'Max categories per creator'],
            ['discovery.languages', ['Hindi', 'English', 'Bhojpuri', 'Marathi', 'Bengali', 'Tamil', 'Telugu', 'Kannada', 'Malayalam', 'Gujarati', 'Punjabi', 'Odia', 'Assamese', 'Urdu', 'Haryanvi', 'Rajasthani', 'Awadhi', 'Maithili'], 'list', 'Languages'],
            ['discovery.follower_ranges', [[1000, 10000, 'Nano (1K–10K)'], [10000, 50000, 'Micro (10K–50K)'], [50000, 200000, 'Mid (50K–2L)'], [200000, 0, 'Macro (2L+)']], 'json', 'Follower ranges', '[min, max, label] — max 0 = no limit'],

            // ---------- Calculator ----------
            ['calculator.rate_per_1k_followers', 15000, 'money', 'Estimated ₹ per 1K followers per collab'],
            ['calculator.min_rate', 50000, 'money', 'Calculator minimum per collab'],

            // ---------- Growth ----------
            ['growth.referral_reward', 10000, 'money', 'Referral reward (legacy)'],
            ['growth.referral_reward_referrer', 10000, 'money', 'Referrer gets (₹ wallet credit)'],
            ['growth.referral_reward_friend', 10000, 'money', 'Friend gets (₹ wallet credit)'],
            ['growth.attribution_days', 30, 'int', 'Referral/affiliate cookie (days)'],
            ['growth.affiliate_default_percent', 10, 'percent', 'Affiliate default commission %'],
            ['growth.affiliate_signup_bounty', 0, 'money', 'Affiliate bounty per signup (₹)'],
            ['growth.referral_rules_en', 'Reward is credited after your friend completes their first paid booking.', 'textarea', 'Referral rules (English)'],
            ['growth.referral_rules_hi', 'दोस्त की पहली पेड बुकिंग पूरी होने पर इनाम मिलता है।', 'textarea', 'Referral rules (Hindi)'],
            ['creator.tips_en', ['Add a clear face photo — profiles with faces get 3× more requests.', 'Reply within an hour to earn the Fast responder badge.', 'Add at least 3 portfolio pieces from local brands.'], 'list', 'Creator dashboard tips (English)'],
            ['creator.tips_hi', [], 'list', 'Creator dashboard tips (Hindi)'],

            // ---------- Waitlist ----------
            ['waitlist.page_slug', 'waitlist', 'string', 'Waitlist page slug', 'waitlist_mode ON ho to homepage ye page dikhata hai'],
            ['waitlist.places_per_referral', 5, 'int', 'Places jumped per referral'],
            ['waitlist.share_text', 'Main Kuyoto ki waitlist me hoon — local creators book karne ka naya tareeka. Tum bhi judo:', 'textarea', 'Share text'],

            // ---------- Ads ----------
            ['ads.require_approval', true, 'bool', 'Ads need admin approval'],
            ['ads.who_can_buy', ['brand', 'creator'], 'list', 'Who can buy ads'],
            ['ads.guidelines_en', 'No misleading claims, no adult content, no contact numbers in creatives. Ads go live after review.', 'textarea', 'Ad guidelines (English)'],
            ['ads.guidelines_hi', '', 'textarea', 'Ad guidelines (Hindi)'],

            // ---------- Media ----------
            ['media.max_upload_kb', 8192, 'int', 'Max image upload (KB)'],
            ['media.chat_max_kb', 10240, 'int', 'Max chat attachment (KB)'],
            ['media.max_side_px', 2000, 'int', 'Resize images to max side (px)'],
            ['media.webp_quality', 82, 'int', 'WebP quality (1–100)'],

            // ---------- SEO ----------
            ['seo.title_template', '{title} | {site}', 'string', 'Title template'],
            ['seo.default_description', 'Find and book verified local influencers in your city. Safe payments, GST invoices, Hindi & English.', 'textarea', 'Default meta description'],
            ['seo.default_og_image', 'brand/android-chrome-512.png', 'image', 'Default share image'],
            // ---------- Blog (v1.7) ----------
            ['blog.enabled', true, 'bool', 'Blog is on', 'Off = /blog pages give 404 and leave the sitemap'],
            ['blog.show_in_menus', true, 'bool', 'Show “Blog” in website menus & footer', 'Off = blog stays live and indexed for Google, but visitors don’t see a menu link'],
            ['blog.indexable', true, 'bool', 'Let Google index the blog', 'Off = noindex on every blog page'],
            ['blog.in_sitemap', true, 'bool', 'Put blog posts in sitemap.xml'],
            ['blog.in_llms', true, 'bool', 'Mention the blog in llms.txt (AI search)'],
            ['seo.blog_title', 'Kuyoto Blog — creator marketing for Bharat', 'string', 'Blog title'],
            ['seo.blog_description', '', 'textarea', 'Blog description'],
            ['seo.robots_txt', $robots, 'code', 'robots.txt'],
            ['seo.llms_txt', '', 'code', 'llms.txt', 'Khali = auto-generate'],
            ['seo.ga4_id', '', 'string', 'Google Analytics 4 ID'],
            ['seo.google_site_verification', '', 'string', 'Google site verification'],
            ['seo.head_scripts', '', 'code', 'Extra <head> scripts'],
            ['seo.body_scripts', '', 'code', 'Extra <body> scripts'],
            ['seo.thin_page_min_results', 3, 'int', 'Noindex city/category pages with fewer creators than'],
            ['seo.index_non_production', false, 'bool', 'Allow indexing on non-production'],

            // ---------- AI ----------
            ['ai.best_times', ['12:30', '19:30', '21:00'], 'list', 'Suggested posting times'],

            // ---------- Analytics ----------
            ['analytics.retention_days', 400, 'int', 'Keep raw analytics events (days)'],

            // ---------- Security ----------
            ['security.login_per_minute', 5, 'int', 'Login attempts / minute'],
            ['security.register_per_hour', 10, 'int', 'Signups / hour / IP'],
            ['security.chat_per_minute', 30, 'int', 'Chat messages / minute'],
            ['security.otp_login', true, 'bool', 'Allow OTP login'],
            ['security.otp_minutes', 10, 'int', 'OTP valid for (minutes)'],
            ['security.otp_per_hour', 5, 'int', 'OTPs / hour'],
            ['security.csp_extra', '', 'string', 'Extra CSP sources'],

            // ---------- Admin ----------
            ['admin.ip_allowlist', [], 'list', 'Admin IP allow-list', 'Khali = koi bhi IP. Galat IP daala to lock ho jaoge!'],
            ['admin.login_per_minute', 5, 'int', 'Admin login attempts / minute'],
            ['admin.session_idle_minutes', 60, 'int', 'Admin idle logout (minutes)'],

            // ---------- CMS ----------
            ['cms.revisions_keep', 50, 'int', 'Page revisions to keep'],
            ['cms.comments_auto_approve', false, 'bool', 'Auto-approve blog comments'],

            // ---------- Support ----------
            ['support.macros', ['Payment pending' => 'Payments can take up to 30 minutes to update. If money was deducted and the booking still shows unpaid after that, share the UPI reference and we will fix it.', 'Payout timeline' => 'Payouts reach your bank/UPI within 1–3 working days after approval.'], 'json', 'Reply macros', '{"Title": "Reply text"}'],

            // ---------- Creator tool ----------
            ['tool.trial_plan', 'creator-pro', 'string', 'Plan used for the free trial'],
            ['tool.ledger_categories', ['Brand deal', 'Kuyoto payout', 'Affiliate', 'Equipment', 'Travel', 'Software', 'Other'], 'list', 'Ledger categories'],

            // ---------- Auth ----------
            ['auth.brand_types', ['local_business' => 'Local business / shop', 'restaurant' => 'Restaurant / café', 'd2c' => 'D2C brand', 'agency' => 'Agency', 'event' => 'Event / college', 'other' => 'Other'], 'json', 'Brand types'],

            ['auth.google_enabled', false, 'bool', 'Show “Continue with Google” on login & sign-up', 'Google Cloud Console → Credentials → OAuth client (Web). Redirect URL: https://YOUR-DOMAIN/auth/google/callback'],
            ['auth.google_client_id', '', 'string', 'Google OAuth client ID', 'Khali = .env ka GOOGLE_CLIENT_ID use hoga'],
            ['auth.google_client_secret', '', 'secret', 'Google OAuth client secret', 'Encrypted save hota hai. Khali chhodne par purana secret rehta hai'],
            ['auth.otp_login', true, 'bool', 'Allow login with a one-time code (phone/email)'],
            ['auth.sms_driver', 'log', 'select', 'SMS for OTP', 'log = sirf log file (testing). msg91 = asli SMS', ['log' => 'Test mode (log file)', 'msg91' => 'MSG91 (real SMS)']],
            ['auth.msg91_key', '', 'secret', 'MSG91 auth key', 'msg91.com → API → Auth key'],
            ['auth.msg91_template', '', 'string', 'MSG91 OTP template ID', 'DLT approved OTP template'],
            ['auth.brand_signup_open', true, 'bool', 'Brands can sign up', 'Off = sirf login, naya brand account nahi banega'],
            ['auth.creator_signup_open', true, 'bool', 'Creators can sign up', 'Off = sirf login, naya creator account nahi banega'],

            // ---------- Pricing algorithm ----------
            ['pricing.first_booking_percent', 10, 'percent', 'First booking offer for new brands (% off)', 'Bina code apne aap. Kuyoto ki fee se kat-ta hai — creator ki kamai poori. 0 = band'],
            ['pricing.first_booking_cap', 50000, 'money', 'First booking offer — max discount (₹)'],
            ['pricing.value_badges', true, 'bool', 'Show “Great value” badges', 'Jo creator fair price se kam rate rakhte hain unke card par badge — zyada clicks'],
            ['pricing.fair_k', 220, 'int', 'Fair price base (K, ₹)', 'Formula: ₹K × (followers/1000)^0.62 × engagement × city tier × category × deliverable. Badha do = sab suggested price upar'],
            ['pricing.baseline_engagement', 3, 'int', 'Normal engagement rate (%)'],
            ['pricing.tier1_x', 1.3, 'string', 'Tier-1 city multiplier', 'Metro cities ka rate x'],
            ['pricing.tier3_x', 0.8, 'string', 'Tier-3 town multiplier'],
            ['pricing.category_x', ['fashion' => 1.15, 'tech' => 1.2, 'finance' => 1.3, 'beauty' => 1.1], 'json', 'Category multipliers', 'category slug => multiplier'],
            ['pricing.deliverable_x', ['reel' => 1, 'story' => 0.4, 'post' => 0.7, 'carousel' => 0.8, 'youtube_video' => 2.5, 'youtube_short' => 0.8, 'visit' => 1.3, 'event' => 2, 'ugc' => 0.9], 'json', 'Deliverable multipliers'],

            // ---------- Cities & location ----------
            ['geo.only_live_cities', true, 'bool', 'Only LIVE cities are bookable', 'Superadmin → Locations me jo city LIVE hai sirf wahi creators search/booking me. Baaki cities me “Vote for your city”'],
            ['geo.nearby_km', 150, 'int', '“Live cities near you” suggestion radius (km)', 'Sirf suggestion ke liye (jab user ki city live nahi hai)'],
            ['geo.area_km', 40, 'int', 'Feed area (km)', 'Home, feed aur search me sirf user ki city + itne km ke andar wale creators. Doosri city dekhni ho to user filter lagata hai'],
            ['geo.ask_location', true, 'bool', 'Offer “Use my location” on the website', 'Browser permission sirf button tap karne par maangi jaati hai'],
            ['geo.capture_venue', true, 'bool', 'Ask brands for the shoot location when booking', 'Brand apni live location (GPS) ya address de sakta hai; creator ko payment ke baad dikhti hai'],
            ['geo.venue_required', false, 'bool', 'Shoot location is required for on-site bookings'],

            // ---------- Browser notifications & personalisation ----------
            ['push.enabled', true, 'bool', 'Browser push notifications', 'Booking, message, payment alerts browser me — site band ho tab bhi. Keys apne aap banti hain'],
            ['push.ttl_seconds', 86400, 'int', 'Keep undelivered push for (seconds)', 'Phone offline ho to itni der tak try hota hai'],
            ['push.muted_events', [], 'list', 'Events that never send a push', 'Ek line me ek event key, jaise chat.message'],
            ['growth.interest_tracking', true, 'bool', 'Learn each person\'s interests', 'Kaunsi category/city dekhte hain, shortlist, book karte hain — usse "Picked for you" aur suggestions'],
            ['growth.interest_alerts', true, 'bool', 'Interest-based notifications', 'Naya creator (brand ki pasand ki category + city) / naya campaign (creator ki niche) par alert'],
            ['growth.interest_alert_hours', 20, 'int', 'Max one suggestion alert per person every (hours)'],
            ['growth.interest_alert_batch', 300, 'int', 'Max people alerted per event'],

            ['performance.buffer_analytics', true, 'bool', 'Batch page-view analytics (less database load)', 'Profile views / searches cache me jama hokar har minute ek saath save hote hain. Cron (schedule:run) chalna chahiye'],

            ['system.update_manifest_url', '', 'string', 'Update server (latest.json URL)', 'https link to a small JSON: {"version":"1.8.0","url":"https://…zip","notes":"…"}. Site Doctor checks it and can install with one click'],
            ['maintenance.auto_fix', true, 'bool', 'Nightly auto-fix', 'Every night Site Doctor runs the safe fixes (clear cache, sitemap, clean-up, log archive) for anything that is red/yellow'],
            ['maintenance.auto_update', false, 'bool', 'Auto-install new versions', 'When the update server has a newer version, install it at night (a backup is made first; rollback from System). Off = you click Install yourself'],
            ['maintenance.email_alerts', true, 'bool', 'Email me when something breaks', 'Daily health check emails the owner if anything is red'],
            ['maintenance.alert_email', '', 'string', 'Alert email (optional)', 'Empty = every superadmin email'],
            ['system.update_url', '', 'string', 'Update download URL (optional)', 'Jahan aap naye Kuyoto ZIP rakhte ho (https). System page par “Download latest” button aayega'],

            // ---------- Security shield & fake bookings ----------
            ['performance.buffer_counters', true, 'bool', 'Batch view counters (faster under heavy traffic)', 'Profile views / search appearances DB me har minute ek saath likhe jaate hain'],
            ['performance.search_cache_seconds', 60, 'int', 'Cache public search results (seconds)', 'Logged-out visitors ke liye same search dobara DB nahi chalayega. 0 = off'],
            ['trust.face_detect', true, 'bool', 'Face photo must show a real face', 'Runs on the phone (self-hosted, free). Stops logos, menus, posters and food photos as the face photo.'],
            ['trust.no_face_message', '', 'text', 'Message when no face is found', 'Blank = default message'],
            ['security.shield', true, 'bool', 'Firewall (block hacking attempts)', 'SQL injection, XSS, .env/.git/wp-admin probes, hacking tools — 403 + IP ban'],
            ['security.ban_after_hits', 5, 'int', 'Ban an IP after this many attacks (10 min)'],
            ['security.ban_minutes', 60, 'int', 'IP ban length (minutes)'],
            ['security.max_requests_per_minute', 240, 'int', 'Max page requests per IP per minute', 'Flood/DDoS guard. 0 = off'],
            ['security.ip_blocklist', [], 'list', 'Blocked IPs / ranges', 'Ek line me ek: 1.2.3.4 ya 1.2.3.0/24'],
            ['security.ip_allowlist', [], 'list', 'Never-ban IPs (your office)', 'Ek line me ek IP'],
            ['security.captcha', false, 'bool', 'Bot check (Cloudflare Turnstile) on sign-up / login / booking', 'Keys: Superadmin → Integrations'],
            ['security.block_disposable_email', true, 'bool', 'Block temporary email addresses at sign-up'],
            ['security.blocked_email_domains', \App\Domain\Security\BookingRisk::DISPOSABLE, 'list', 'Blocked email domains'],
            ['security.max_signups_per_device', 3, 'int', 'Max new accounts per device per day', '0 = off'],
            ['security.booking_risk', true, 'bool', 'Fake-booking risk check', 'Har booking request ka risk score: naya account, unverified phone, temp email, burst, same device as creator…'],
            ['security.risk_hold', 55, 'int', 'Risk score to hold a request for review', 'Held request creator ko tab tak nahi dikhti jab tak aap Security page se approve na karo'],
            ['security.risk_block', 85, 'int', 'Risk score to refuse a request'],
            ['security.max_open_requests', 6, 'int', 'Max unpaid open requests per brand'],
            ['security.max_requests_per_hour', 8, 'int', 'Max booking requests per brand per hour'],

            // ---------- Copy & inspect protection ----------
            ['protect.disable_right_click', false, 'bool', 'Block right-click menu', 'Visitors ko right-click menu nahi milega (input boxes me chalega)'],
            ['protect.disable_devtools_keys', false, 'bool', 'Block inspect shortcuts', 'F12, Ctrl+Shift+I / J / C, Ctrl+U, Cmd+Option+I band. Note: ye sirf aam logon ko rokta hai — asli security server par hai'],
            ['protect.disable_copy', false, 'bool', 'Block copy / cut of page text', 'Input boxes (forms) me copy chalega'],
            ['protect.disable_paste', false, 'bool', 'Block paste in forms', 'Password aur OTP boxes me paste hamesha chalega'],
            ['protect.disable_select', false, 'bool', 'Block text selection'],
            ['protect.disable_image_drag', true, 'bool', 'Block dragging / saving images by drag'],
            ['protect.scope', 'public', 'select', 'Where protection applies', 'Admin panel par kabhi nahi lagta', ['public' => 'Public website only', 'all' => 'Website + brand & creator dashboards']],
            ['protect.message', 'This action is disabled on Kuyoto.', 'string', 'Message shown when something is blocked', 'Khali = koi message nahi'],

            // ---------- Feature flags ----------
            ['features.wallet', true, 'json', 'Wallet & top-ups'],
            ['features.open_campaigns', true, 'json', 'Open campaigns'],
            ['features.ads_enabled', true, 'json', 'Self-serve ads (D3)'],
            ['features.management_tool', true, 'json', 'Creator management tool (Pro)'],
            ['features.google_login', false, 'json', 'Google login', '.env me GOOGLE_CLIENT_ID chahiye'],
            ['features.turnstile', false, 'json', 'Cloudflare Turnstile captcha', '.env me TURNSTILE keys chahiye'],
            ['features.video_upload', false, 'json', 'Video uploads (D8)'],
            ['features.waitlist_mode', false, 'json', 'Waitlist mode (homepage = waitlist)'],
            ['features.auto_contact_detection', true, 'json', 'Auto-detect contact details'],
            ['features.brand_advanced_tools', false, 'json', 'Brand panel: agency tools', 'Budget planner, sales links, clients, team, ads, gift cards, events — sirf agency/badi brands ke liye. Band = brand panel simple rehta hai'],
            ['features.chat', false, 'json', 'Brand–creator messages', 'Band (default): brand aur creator aapas me message nahi kar sakte — sab kuch booking page par (brief, delivery, revision note). On karoge to Messages wapas aa jayega'],
            ['features.chat_allow_contact_after_paid', false, 'json', 'Allow contact sharing after booking is paid'],
            ['features.unpaid_dues_lock', false, 'json', 'Lock creators with unpaid commission'],
            ['features.ai_match', false, 'json', 'AI creator match (brands)', 'AI key .env me chahiye'],
            ['features.ai_captions', false, 'json', 'AI captions & ideas (creators)'],
            ['features.api_access', false, 'json', 'Public API (v1)'],

            // ---------- v1.2 add-on feature switches ----------
            ['features.link_in_bio', true, 'json', 'Link-in-bio page (kuyoto.in/l/username)'],
            ['features.calendar', true, 'json', 'Creator booking calendar + Google Calendar feed'],
            ['features.auto_reply', true, 'json', 'Creator auto-reply & saved replies'],
            ['features.creator_levels', true, 'json', 'Creator levels (lower commission at higher levels)'],
            ['features.squads', true, 'json', 'Collab squads (creators sell together)'],
            ['features.income_certificate', true, 'json', 'Income certificate PDF for creators'],
            ['features.learning', true, 'json', 'Learning lessons'],
            ['features.leaderboard', true, 'json', 'Public creator leaderboard'],
            ['features.reports', true, 'json', 'Campaign results report (views, likes, reach)'],
            ['features.repeat_booking', true, 'json', 'One-tap repeat booking'],
            ['features.team_members', true, 'json', 'Brand team members'],
            ['features.bulk_booking', true, 'json', 'Bulk booking (one brief, many creators)'],
            ['features.budget_planner', true, 'json', 'Budget planner'],
            ['features.barter', true, 'json', 'Barter / product-only collabs'],
            ['features.visit_checkin', true, 'json', 'Store-visit location check-in'],
            ['features.retainers', true, 'json', 'Monthly packages (retainers)'],
            ['features.agency_mode', true, 'json', 'Agency clients'],
            ['features.draft_approval', true, 'json', 'Draft approval before posting'],
            ['features.agreements', true, 'json', 'Booking agreement PDF'],
            ['features.milestone_release', false, 'json', 'Advance release to creator when work starts', 'Kitna % — Add-on features settings me'],
            ['features.instant_payout', false, 'json', 'Instant payout (with fee)', 'Payout gateway chalu hone ke baad ON karein'],
            ['features.gift_cards', true, 'json', 'Gift cards'],
            ['features.cashback', false, 'json', 'Wallet cashback for brands'],
            ['features.referral_contest', true, 'json', 'Referral contests'],
            ['features.ambassadors', true, 'json', 'City ambassadors'],
            ['features.events', true, 'json', 'Events & meetups'],
            ['features.tracked_links', true, 'json', 'Tracked links & per-sale commission'],
            ['features.brief_helper', true, 'json', 'Brief writing helper'],
            ['features.voice_brief', true, 'json', 'Speak-to-type brief (Hindi/English)'],
            ['features.support_bot', true, 'json', 'Help answers before opening a ticket'],
            ['features.pwa', true, 'json', 'Install as app (PWA)'],
            ['features.whatsapp_bot', false, 'json', 'WhatsApp replies (ACCEPT / REJECT)', 'WHATSAPP_* keys .env me chahiye'],
            ['features.social_stats', false, 'json', 'Auto-fetch follower counts', 'YOUTUBE_API_KEY .env me chahiye'],
            ['features.personal_home', true, 'json', 'Personal home after login', 'Login ke baad brand/creator ko marketing page ki jagah apna home dikhta hai'],
            ['features.mobile_push', true, 'json', 'Phone notifications for the mobile app', 'FCM keys ke bina sirf log me likhta hai'],
            ['features.kyc_auto', false, 'json', 'Instant PAN check (KYC provider)', 'Provider Add-on features settings me chunein'],
            ['features.authenticity_score', true, 'json', 'Audience quality score on creator profiles (admin + brands)'],

            // ---------- Add-on settings ----------
            ['addons.level_tiers', [['key' => 'rising', 'name' => 'Rising', 'min_bookings' => 0, 'min_rating' => 0, 'commission_discount' => 0], ['key' => 'pro', 'name' => 'Pro', 'min_bookings' => 5, 'min_rating' => 4.2, 'commission_discount' => 1],
                ['key' => 'star', 'name' => 'Star', 'min_bookings' => 20, 'min_rating' => 4.5, 'commission_discount' => 2], ['key' => 'legend', 'name' => 'Legend', 'min_bookings' => 50, 'min_rating' => 4.7, 'commission_discount' => 3]], 'json', 'Creator levels', 'commission_discount = commission me kitne % point kam'],
            ['addons.bio_max_links', 12, 'int', 'Max links on a link-in-bio page'],
            ['addons.squad_max_members', 5, 'int', 'Max creators in a squad'],
            ['addons.leaderboard_size', 20, 'int', 'Creators shown on the leaderboard'],
            ['addons.barter_fee', 0, 'money', 'Platform fee for a barter collab (₹, paid by brand from wallet)', '0 = free'],
            ['addons.checkin_max_distance_m', 300, 'int', 'Store check-in counts within (metres)'],
            ['addons.advance_release_percent', 30, 'percent', 'Advance released to creator when work starts (%)'],
            ['addons.advance_min_amount', 500000, 'money', 'Advance only for bookings above (₹)'],
            ['addons.instant_fee_percent', 2, 'percent', 'Instant payout fee %'],
            ['addons.instant_min_fee', 1000, 'money', 'Instant payout minimum fee (₹)'],
            ['addons.cashback_percent', 2, 'percent', 'Brand cashback % of booking total'],
            ['addons.cashback_max', 50000, 'money', 'Max cashback per booking (₹)'],
            ['addons.ambassador_bounty', 10000, 'money', 'Ambassador reward per recruited creator\'s first completed booking (₹)'],
            ['addons.tracked_commission_percent', 5, 'percent', 'Default per-sale commission for tracked links'],
            ['addons.bulk_max', 20, 'int', 'Max creators in one bulk booking'],
            ['addons.report_reminder_days', 3, 'int', 'Ask creators for results after (days)'],
            ['home.brand_rails', ['for_you', 'categories', 'nearby', 'trending', 'top_rated', 'budget', 'new', 'events', 'learn'], 'json', 'Brand home: rows and their order', 'Row hatane ke liye naam hata do. Options: for_you (interest se), categories, nearby, trending, top_rated, budget, new, events, learn'],
            ['home.creator_rails', ['standing', 'campaigns', 'category_top', 'trending', 'city_rising', 'events', 'learn'], 'json', 'Creator home: rows and their order', 'Options: standing, campaigns, category_top, trending, city_rising, events, learn'],
            ['home.rail_size', 10, 'int', 'Creators per row (4–16)'],
            ['home.hide_other_audience', true, 'bool', 'Hide the other side\'s pages and "join" buttons after login', 'Brand ko creator-join wali cheezein nahi dikhengi, aur creator ko brand wali'],
            ['addons.kyc_provider', 'manual', 'string', 'KYC provider', 'manual = team checks · api = KYC_API_URL/KEY in .env · fake = testing only'],
            ['addons.social_sync_days', 7, 'int', 'Refresh follower counts every (days)'],
            ['addons.pwa_prompt_after', 2, 'int', 'Show “Install app” after this many visits'],

            // ---------- Mobile app & API ----------
            ['api.token_days', 90, 'int', 'App login stays valid for (days)', '0 = hamesha'],
            ['api.min_app_version', '1.0.0', 'string', 'Minimum app version (older apps are asked to update)'],
            ['api.app_per_minute', 300, 'int', 'API calls per minute per logged-in app'],
            ['api.guest_per_minute', 120, 'int', 'API calls per minute per guest IP'],

            // ---------- Languages ----------
            ['i18n.enabled_locales', ['en', 'hing', 'hi'], 'list', 'Languages shown on the site', 'en (English), hing (Hinglish), hi, bho, mr, bn, ta, te, gu — ek line me ek. Naye bhasha ke shabd Translations page par bharein.'],
            ['i18n.default_locale', 'en', 'string', 'Default language'],

            // ---------- Verification matrix (D2) ----------
            ['verification.matrix', [
                'creator' => ['directory.listed' => [], 'booking.receive' => [], 'payout.request' => ['phone', 'kyc', 'bank'], 'badge.verified' => ['social', 'kyc'], 'ads.create' => ['phone'], 'campaign.apply' => [], 'media.video_upload' => []],
                'brand' => ['booking.create' => ['phone'], 'campaign.publish' => ['phone'], 'ads.create' => ['phone'], 'chat.start' => []],
            ], 'matrix', 'Verification rules'],
        ];
    }
}
