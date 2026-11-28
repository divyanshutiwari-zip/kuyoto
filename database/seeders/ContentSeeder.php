<?php

namespace Database\Seeders;

use App\Models\Form;
use App\Models\HelpArticle;
use App\Models\Menu;
use App\Models\NotificationTemplate;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Starter CMS: pages + sections, menus, forms, help centre, notification templates.
 * Only creates what is missing — never overwrites the owner's edits. Section content only
 * stores overrides; everything else comes from SectionRegistry defaults.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->pages();
        $this->menus();
        $this->forms();
        $this->help();
        $this->templates();
        $this->lessons();
    }

    private static function btn(string $label, string $url, string $style = 'primary'): array
    {
        return ['label' => $label, 'url' => $url, 'style' => $style];
    }

    private function pages(): void
    {
        $b = fn ($l, $u, $s = 'primary') => self::btn($l, $u, $s);
        $soft = ['background' => 'soft'];
        $surface = ['background' => 'surface'];

        $pages = [
            ['home', ['en' => 'Kuyoto — Find. Book. Go viral.', 'hi' => 'Kuyoto — खोजो. बुक करो. वायरल हो जाओ.'], 'default', [
                ['hero_facewall', ['primary_button' => $b('Join as creator', '/creator/register'), 'secondary_button' => $b('Join as brand', '/register', 'outline')], ['spacing' => 'none', 'animate' => 'none'],
                    ['badge' => 'भारत का लोकल क्रिएटर मार्केटप्लेस', 'subtitle' => 'अपने शहर के क्रिएटर्स 2 मिनट में बुक करें — सुरक्षित पेमेंट, वेरिफाइड प्रोफाइल, ₹500 से शुरू।', 'primary_button' => ['label' => 'क्रिएटर बनें'], 'secondary_button' => ['label' => 'ब्रांड बनें'], 'search_button' => 'क्रिएटर खोजें']],
                ['stats_band', [], ['spacing' => 'sm']],
                ['categories_grid', [], []],
                ['creators_spotlight', [], $surface],
                ['ad_slot', ['slot_key' => 'home_banner'], ['spacing' => 'sm']],
                ['how_it_works', [], []],
                ['audience_split', [], []],
                ['bento_features', [], $soft],
                ['cities_marquee', [], ['spacing' => 'sm']],
                ['work_showcase', [], []],
                ['earning_calculator', [], $surface],
                ['management_tool', [], []],
                ['testimonials', [], $soft],
                ['faq', [], []],
                ['cta_banner', [], ['spacing' => 'lg']],
            ]],
            ['for-brands', ['en' => 'For brands — book local creators', 'hi' => 'ब्रांड्स के लिए'], 'landing', [
                ['hero_split', ['eyebrow' => 'For brands & local business', 'primary_button' => $b('Create free account', '/register'), 'secondary_button' => $b('Browse creators', '/creators', 'outline')], ['align' => 'left']],
                ['stats_band', [], ['spacing' => 'sm']],
                ['how_it_works', ['tab_creator' => ''], []],
                ['bento_features', [], $soft],
                ['comparison_table', [], []],
                ['pricing_plans', ['audience' => 'brand'], $surface],
                ['faq', [], []],
                ['cta_banner', ['title' => 'Your first booking', 'highlight' => 'today', 'primary_button' => $b('Find creators', '/creators'), 'secondary_button' => $b('Talk to us', '/contact', 'outline')], []],
            ]],
            ['for-creators', ['en' => 'For creators — get booked by local brands', 'hi' => 'क्रिएटर्स के लिए'], 'landing', [
                ['hero_split', ['eyebrow' => 'For creators', 'title' => 'Turn followers', 'highlight' => 'into income', 'subtitle' => 'Create a free profile, get direct bookings from local brands, and get paid on time.',
                    'points' => ['Free forever profile', 'No agency cut', 'Payout to bank/UPI'], 'primary_button' => $b('Join as creator', '/creator/register'), 'secondary_button' => $b('See how it works', '#how', 'outline')], ['align' => 'left']],
                ['earning_calculator', [], $surface],
                ['how_it_works', [], ['anchor' => 'how']],
                ['management_tool', [], $soft],
                ['testimonials', [], []],
                ['pricing_plans', ['audience' => 'creator'], $surface],
                ['faq', [], []],
                ['cta_banner', ['primary_button' => $b('Create my profile', '/creator/register'), 'secondary_button' => $b('Log in', '/creator/login', 'outline')], []],
            ]],
            ['pricing', ['en' => 'Pricing', 'hi' => 'कीमतें'], 'default', [
                ['pricing_plans', ['audience' => 'both'], []],
                ['comparison_table', [], $surface],
                ['faq', [], []],
            ]],
            ['about', ['en' => 'About Kuyoto', 'hi' => 'हमारे बारे में'], 'default', [
                ['image_text', ['text' => '<p>Kuyoto is built for the creators and businesses of small-town and big-city India alike. A salon in Varanasi should be able to book a creator whose followers actually live nearby — in two minutes, with a fair price and safe payment.</p><p>We keep chats and payments on-platform, release money only after the brand approves, and give every booking a GST invoice.</p>'], []],
                ['stats_band', [], ['spacing' => 'sm']],
                ['cities_marquee', [], []],
                ['cta_banner', [], []],
            ]],
            ['contact', ['en' => 'Contact us', 'hi' => 'संपर्क'], 'default', [
                ['custom_form', ['subtitle' => 'Brand, creator, press or partnership — write to us and we\'ll reply within 1 working day.'], []],
            ]],
            ['waitlist', ['en' => 'Join the waitlist', 'hi' => 'वेटलिस्ट'], 'waitlist', [
                ['waitlist_form', [], ['spacing' => 'lg']],
            ]],
            ['terms', ['en' => 'Terms of use'], 'legal', [['rich_text', ['title' => 'Terms of use', 'body' => $this->legal('terms')], []]]],
            ['privacy', ['en' => 'Privacy policy'], 'legal', [['rich_text', ['title' => 'Privacy policy', 'body' => $this->legal('privacy')], []]]],
            ['refund-policy', ['en' => 'Refund & cancellation policy'], 'legal', [['rich_text', ['title' => 'Refund & cancellation policy', 'body' => $this->legal('refund')], []]]],
        ];

        foreach ($pages as [$slug, $title, $template, $sections]) {
            if (Page::where('slug', $slug)->withTrashed()->exists()) {
                continue;
            }
            $page = Page::create(['slug' => $slug, 'title' => $title, 'template' => $template, 'status' => 'published', 'is_system' => in_array($slug, ['home', 'waitlist', 'terms', 'privacy', 'refund-policy'], true),
                'show_in_sitemap' => $slug !== 'waitlist', 'published_at' => now()]);
            foreach ($sections as $i => $s) {
                [$type, $en, $settings] = $s;
                $content = ['en' => $en];
                if (! empty($s[3])) {
                    $content['hi'] = $s[3];
                }
                $page->sections()->create(['type' => $type, 'content' => $content, 'settings' => $settings, 'sort' => $i, 'is_visible' => true]);
            }
        }
    }

    private function legal(string $which): string
    {
        $note = '<p><em>Draft template — get this reviewed by a lawyer before launch. Edit in Superadmin → Pages.</em></p>';

        return $note.match ($which) {
            'terms' => '<h2>1. Who we are</h2><p>Kuyoto is a marketplace that connects businesses ("Brands") with content creators ("Creators") in India. Kuyoto is not a party to the creative work itself.</p>'
                .'<h2>2. Accounts</h2><p>You must give true details and keep your login safe. One person or business per account.</p>'
                .'<h2>3. Bookings & payments</h2><p>Brands pay the all-inclusive price shown at checkout. Payment is held by our licensed payment partner and released to the Creator after the Brand approves the delivery, or automatically after the approval window.</p>'
                .'<h2>4. Off-platform dealing</h2><p>Sharing contact details to move a deal off Kuyoto is not allowed and may lead to strikes or suspension.</p>'
                .'<h2>5. Content & usage rights</h2><p>Usage rights are as stated on the package. Creators confirm they own or have rights to everything they deliver.</p>'
                .'<h2>6. Disputes</h2><p>Either side can open a dispute before approval. Kuyoto reviews evidence and may release, partially refund or fully refund.</p>'
                .'<h2>7. Liability</h2><p>To the extent allowed by law, Kuyoto\'s liability is limited to the platform fee paid for the booking in question.</p>'
                .'<h2>8. Governing law</h2><p>These terms are governed by the laws of India.</p>',
            'privacy' => '<h2>What we collect</h2><p>Account details (name, email, phone), profile information you choose to publish, booking and payment records, and basic usage analytics.</p>'
                .'<h2>Why</h2><p>To run the marketplace, prevent fraud, process payments and payouts, issue invoices and send you service messages.</p>'
                .'<h2>Who we share with</h2><p>Payment and payout partners, messaging providers (email/SMS/WhatsApp) and cloud hosting — only what they need. We never sell your data.</p>'
                .'<h2>Your choices</h2><p>You can edit or delete your account from Settings. Some records (invoices, tax) are kept as required by law.</p>'
                .'<h2>Contact</h2><p>Write to the support email listed on the Contact page.</p>',
            default => '<h2>Before the creator accepts</h2><p>Cancel any time — full refund.</p>'
                .'<h2>After payment, before work starts</h2><p>Full refund of the booking amount.</p>'
                .'<h2>After work has started</h2><p>A partial refund as set in the booking policy shown at checkout.</p>'
                .'<h2>Disputes</h2><p>If the delivery does not match the brief, open a dispute before approving. Our team decides within 5 working days.</p>'
                .'<h2>Refund timeline</h2><p>Refunds go back to the original payment method or your Kuyoto wallet within 5–7 working days.</p>',
        };
    }

    private function menus(): void
    {
        $menus = [
            'header' => ['Header', [['Find creators', 'हमारे क्रिएटर्स', '/creators'], ['For brands', 'ब्रांड्स के लिए', '/for-brands'], ['For creators', 'क्रिएटर्स के लिए', '/for-creators'], ['Pricing', 'कीमतें', '/pricing'], ['Blog', 'ब्लॉग', '/blog']]],
            'header_cta' => ['Header button', [['Join as creator', 'क्रिएटर बनें', '/creator/register']]],
            'mobile_tabs' => ['Mobile bottom tabs', [['Home', 'होम', '/', 'house'], ['Search', 'खोजें', '/creators', 'magnifying-glass'], ['Brands', 'ब्रांड्स', '/for-brands', 'store'], ['Join', 'जुड़ें', '/creator/register', 'user-plus']]],
            'footer_1' => ['Footer — Brands', [['Find creators', 'क्रिएटर खोजें', '/creators'], ['How it works', 'कैसे काम करता है', '/for-brands'], ['Pricing', 'कीमतें', '/pricing'], ['Brand login', 'ब्रांड लॉग इन', '/login']], ['en' => 'Brands', 'hi' => 'ब्रांड्स']],
            'footer_2' => ['Footer — Creators', [['Become a creator', 'क्रिएटर बनें', '/creator/register'], ['Earnings calculator', 'कमाई कैलकुलेटर', '/for-creators'], ['Creator login', 'क्रिएटर लॉग इन', '/creator/login']], ['en' => 'Creators', 'hi' => 'क्रिएटर्स']],
            'footer_3' => ['Footer — Company', [['About', 'हमारे बारे में', '/about'], ['Blog', 'ब्लॉग', '/blog'], ['Help centre', 'हेल्प सेंटर', '/help'], ['Contact', 'संपर्क', '/contact']], ['en' => 'Company', 'hi' => 'कंपनी']],
            'footer_legal' => ['Footer — Legal', [['Terms', 'नियम', '/terms'], ['Privacy', 'प्राइवेसी', '/privacy'], ['Refunds', 'रिफंड', '/refund-policy']]],
        ];
        foreach ($menus as $loc => $m) {
            if (Menu::where('location', $loc)->exists()) {
                continue;
            }
            $menu = Menu::create(['location' => $loc, 'name' => $m[0], 'title' => $m[2] ?? null]);
            foreach ($m[1] as $i => $it) {
                $menu->items()->create(['label' => ['en' => $it[0], 'hi' => $it[1]], 'url' => $it[2], 'icon' => $it[3] ?? null, 'sort' => $i, 'is_visible' => true]);
            }
        }
    }

    private function forms(): void
    {
        Form::firstOrCreate(['slug' => 'contact'], ['name' => 'Contact', 'notify_email' => null, 'is_active' => true,
            'success_message' => ['en' => 'Thanks! We’ll reply within one working day.', 'hi' => 'धन्यवाद! हम एक वर्किंग डे में जवाब देंगे।'],
            'fields' => [
                ['name' => 'name', 'label' => 'Your name', 'type' => 'text', 'required' => true, 'options' => []],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'options' => []],
                ['name' => 'phone', 'label' => 'Phone (optional)', 'type' => 'tel', 'required' => false, 'options' => []],
                ['name' => 'topic', 'label' => 'Topic', 'type' => 'select', 'required' => true, 'options' => ['Brand', 'Creator', 'Partnership', 'Press', 'Other']],
                ['name' => 'message', 'label' => 'Message', 'type' => 'textarea', 'required' => true, 'options' => []],
            ]]);
        Form::firstOrCreate(['slug' => 'newsletter'], ['name' => 'Newsletter', 'is_active' => true,
            'fields' => [['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'options' => []]]]);
    }

    private function help(): void
    {
        $a = [
            ['getting-started', 'what-is-kuyoto', 'What is Kuyoto?', '<p>Kuyoto is a marketplace where local businesses find and book creators in their own city. Creators list themselves for free, brands book packages and pay safely.</p>'],
            ['getting-started', 'create-account', 'How do I create an account?', '<p>Pick “Join as creator” or “Join as brand” on the homepage, fill the short form and you are in. Your account is active immediately.</p>'],
            ['brands', 'book-a-creator', 'How do I book a creator?', '<p>Search by city and category, open a profile, choose a package and send a request with your brief. Once the creator accepts, pay to confirm.</p>'],
            ['brands', 'why-no-phone-number', 'Why can’t I see the creator’s phone number?', '<p>For both sides’ safety, all communication stays in Kuyoto chat. This protects your payment and gives us evidence if something goes wrong.</p>'],
            ['creators', 'get-more-bookings', 'How do I get more bookings?', '<p>Add a clear face photo, at least 3 portfolio items, honest rates, and reply fast. Verified creators show up higher in search.</p>'],
            ['creators', 'get-verified', 'How does verification work?', '<p>Go to Verification in your dashboard. Each type (phone, KYC, social) is checked separately. Some features need certain verifications.</p>'],
            ['payments', 'when-do-creators-get-paid', 'When do creators get paid?', '<p>After the brand approves the content (or automatically after the approval window), the money moves to your Kuyoto balance. Request a payout to your bank/UPI anytime above the minimum.</p>'],
            ['payments', 'refunds', 'How do refunds work?', '<p>See our <a href="/refund-policy">refund policy</a>. Refunds go back to the original payment method or wallet.</p>'],
            ['payments', 'gst-invoice', 'Do I get a GST invoice?', '<p>Yes — every paid booking has an invoice in Billing → Invoices. Add your GSTIN in Settings to claim input credit.</p>'],
            ['safety', 'strikes', 'What are strikes?', '<p>Strikes are warnings for breaking community rules, like sharing contact details or not delivering. Strikes expire after some time. You can appeal from Account health.</p>'],
            ['account', 'delete-account', 'How do I delete my account?', '<p>Settings → Danger zone. Finish or cancel any paid bookings first.</p>'],
        ];
        foreach ($a as $i => [$cat, $slug, $title, $body]) {
            HelpArticle::firstOrCreate(['slug' => $slug], ['category' => $cat, 'title' => ['en' => $title], 'body' => ['en' => $body], 'sort' => $i, 'is_published' => true]);
        }
    }

    public function templates(): void
    {
        // key => [in-app subject, in-app body, email subject, email body]. Placeholders: {name} {brand} {creator} {amount} {code} {url} …
        $t = [
            'booking.requested' => ['New booking request', '{brand} wants to book you for {package}.', 'New booking request from {brand}', "Hi {name},\n\n{brand} sent you a booking request for {package}. Reply within 48 hours so it doesn't expire.\n\n{url}"],
            'booking.accepted' => ['Booking accepted', '{creator} accepted — pay to confirm.', '{creator} accepted your booking', "Hi {name},\n\n{creator} accepted your request. Pay now to lock the slot.\n\n{url}"],
            'booking.countered' => ['New price offered', '{creator} suggested a new price.', null, null],
            'booking.rejected' => ['Request declined', '{creator} couldn’t take this one. Try similar creators.', null, null],
            'booking.paid' => ['Booking paid — start work', '{brand} paid. You can start now.', 'Booking confirmed — start work', "Hi {name},\n\n{brand} has paid. The money is held safely until they approve your delivery.\n\n{url}"],
            'booking.payment_received' => ['Payment received', 'Your payment is held safely until you approve the content.', 'Payment received', "Hi {name},\n\nWe received your payment of {amount}. It is held safely until you approve the content.\n\n{url}"],
            'booking.delivered' => ['Content delivered', '{creator} delivered. Review and approve.', '{creator} delivered your content', "Hi {name},\n\nYour content is ready. Approve it or request changes.\n\n{url}"],
            'booking.revision' => ['Changes requested', '{brand} asked for changes.', null, null],
            'booking.completed' => ['Booking completed', 'Approved — payment released.', 'Payment released', "Hi {name},\n\nThe booking is complete and the payment has been released.\n\n{url}"],
            'booking.review_prompt' => ['How did it go?', 'Leave a quick review — it helps others.', null, null],
            'booking.cancelled' => ['Booking cancelled', 'A booking was cancelled.', null, null],
            'booking.disputed' => ['Dispute opened', 'A dispute was opened. Our team will review it.', 'A dispute was opened', "Hi {name},\n\nA dispute was opened on your booking. Add your evidence here:\n\n{url}"],
            'payout.requested' => ['Payout requested', 'We received your payout request for {amount}.', null, null],
            'payout.paid' => ['Payout sent', '{amount} is on its way to your account.', 'Payout sent: {amount}', "Hi {name},\n\n{amount} has been sent to your account."],
            'chat.message' => ['New message', '{from}: {preview}', null, null],
            'campaign.invited' => ['You’re invited to a campaign', '{brand} invited you to “{campaign}”.', null, null],
            'campaign.application' => ['New campaign application', '{creator} applied to “{campaign}”.', null, null],
            'verification.approved' => ['Verification approved', 'Your {type} verification is approved.', null, null],
            'verification.rejected' => ['Verification needs another try', 'Your {type} verification was not approved: {reason}', null, null],
            'strike.issued' => ['Account warning', 'You received a strike: {reason}', 'Account warning', "Hi {name},\n\nYou received a strike: {reason}\n\nYou can appeal from Account health."],
            'appeal.accepted' => ['Appeal accepted', 'Your appeal was accepted and the strike removed.', null, null],
            'appeal.rejected' => ['Appeal update', 'Your appeal was reviewed and not accepted.', null, null],
            'account.suspended' => ['Account suspended', 'Your account was suspended: {reason}', 'Your Kuyoto account was suspended', "Hi {name},\n\nYour account was suspended: {reason}\n\nReply to appeal."],
            'support.replied' => ['Support replied', 'We replied to your ticket.', null, null],
            'search.new_matches' => ['New creators match your search', '{count} new creators match “{search}”.', null, null],
            'sponsored.published' => ['Your sponsored post is live', '{url}', null, null],
            'sponsored.approve' => ['Sponsored post approved', 'Your sponsored article was approved.', null, null],
            'sponsored.reject' => ['Sponsored post update', 'Your sponsored article needs changes: {reason}', null, null],
            'ads.approved' => ['Your ad is live', '“{title}” is now running.', null, null],
            'ads.rejected' => ['Your ad was not approved', '“{title}”: {reason}', null, null],
            'plan.activated' => ['Plan activated', 'You are now on {plan}.', null, null],
            'booking.advance' => ['Advance released', '{amount} of “{title}” is now in your wallet.', null, null],
            'cashback.credited' => ['Cashback added', '{amount} cashback for “{title}” is in your wallet.', null, null],
            'tracked.paid' => ['Sales commission received', '{brand} paid you {amount} sales commission.', null, null],
            'squad.invited' => ['Squad invite', '{from} invited you to the squad “{squad}”.', null, null],
            'draft.submitted' => ['Draft ready to review', '{creator} shared a draft for “{title}”.', null, null],
            'draft.reviewed' => ['Draft reviewed', '{brand} reviewed your draft: {status}.', null, null],
            'report.request' => ['Share your results', 'Add views and likes for “{title}” so the brand sees the result.', null, null],
            'retainer.due' => ['Monthly package: new booking', 'This month\'s booking for “{title}” is ready.', null, null],
            'giftcard.received' => ['You got a gift card', '{amount} gift card code: {code}', 'A Kuyoto gift card for you', "Hi,\n\nYou received a {amount} Kuyoto gift card.\nCode: {code}\n{message}\n\nRedeem: {url}"],
            'ambassador.reward' => ['Ambassador reward', '{amount} added for recruiting {creator}.', null, null],
            'event.ticket' => ['Your ticket', 'Ticket for “{title}” is confirmed.', null, null],
            'team.invited' => ['Team access', 'You were added to {business} on Kuyoto.', 'You were added to {business} on Kuyoto', "Hi {name},\n\n{business} added you as {role}.\nLog in: {url}\nEmail: {email}\nTemporary password: {password}"],
            'city.live' => ['Kuyoto is live in {city}!', 'You voted for {city} — creators there are now bookable.', null, null],
            'booking.held' => ['Your request is being checked', 'We review some first requests to keep Kuyoto safe. This usually takes under an hour.', null, null],
            'interest.new_creator' => ['New {category} creator in {city}', '{name} just joined Kuyoto — matches what you look for.', null, null],
            'interest.new_campaign' => ['New campaign for you', '{brand} is looking for creators: “{title}”.', null, null],
            'booking.reminder_reply' => ['Reply to keep this booking', '{brand} is waiting for your answer on {package}.', null, null],
            'waitlist.invited' => ['You’re in!', 'Your Kuyoto invite is ready.', 'Your Kuyoto invite is here', "Hi {name},\n\nYour spot came up — create your account now:\n\n{url}"],
        ];
        foreach ($t as $key => [$s, $body, $es, $eb]) {
            NotificationTemplate::firstOrCreate(['key' => $key, 'channel' => 'push', 'locale' => 'en'], ['subject' => $s, 'body' => $body, 'is_active' => true]);
            if ($es) {
                NotificationTemplate::firstOrCreate(['key' => $key, 'channel' => 'email', 'locale' => 'en'], ['subject' => $es, 'body' => $eb, 'is_active' => true]);
            }
        }
    }
    private function lessons(): void
    {
        $l = [
            ['creator', 'first-booking', 'How to get your first booking', 'Five things that make brands pick you.', '<ol><li><strong>Clear face photo</strong> — good light, no text.</li><li><strong>3 work samples</strong> from local shops, even unpaid ones.</li><li><strong>Honest starting price</strong> — start low, raise after 5 reviews.</li><li><strong>Reply within an hour</strong> to earn the Fast responder badge.</li><li><strong>Share your Kuyoto link</strong> in your Instagram bio.</li></ol>'],
            ['creator', 'pricing-yourself', 'What should I charge?', 'A simple way to set your rate.', '<p>Look at the suggestion on the Rates page — it shows what creators with similar followers in your city charge. Price a reel at roughly 3× a story. Add a rush fee instead of saying no to urgent work.</p>'],
            ['creator', 'safe-payments', 'How payments stay safe', 'Why you should never take a deal off Kuyoto.', '<p>The brand pays before you start. The money is held and released to you when they approve — or automatically after the approval window. If a brand asks you to deal on WhatsApp, you lose this protection.</p>'],
            ['brand', 'write-a-brief', 'How to write a brief creators love', 'Three lines are enough.', '<ol><li>What you sell and what is special about it.</li><li>What the video must show (shop front, price, offer).</li><li>The date you need it by.</li></ol><p>Keep the script loose — creators know what their followers like.</p>'],
            ['brand', 'pick-a-creator', 'Choosing the right creator', 'Followers are not everything.', '<p>For a local shop, a creator with 8,000 followers in your own city beats one with 2 lakh spread across India. Check where their audience lives, their past work and their reply time.</p>'],
        ];
        foreach ($l as $i => [$aud, $slug, $title, $sum, $body]) {
            \App\Models\Lesson::firstOrCreate(['slug' => $slug], ['audience' => $aud, 'title' => ['en' => $title], 'summary' => ['en' => $sum], 'body' => ['en' => $body], 'minutes' => 2, 'sort' => $i, 'is_published' => true]);
        }
    }
}
