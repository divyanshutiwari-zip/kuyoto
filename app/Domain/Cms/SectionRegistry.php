<?php

namespace App\Domain\Cms;

/**
 * Library of every CMS block. Field schemas drive the auto-generated admin editor and
 * the React section renderer, so every heading, text, image, button, list row, count,
 * layout option and data source is editable from Superadmin without code.
 *
 * Field types: text, textarea, richtext, image, url, button, toggle, number, select, color, lines, repeater, date.
 * Text-like types are translatable per language; images/toggles/numbers/selects are shared.
 */
final class SectionRegistry
{
    public const TRANSLATABLE = ['text', 'textarea', 'richtext', 'lines', 'button', 'repeater'];

    private static ?array $cache = null;

    public static function all(): array
    {
        return self::$cache ??= self::build();
    }

    private static function b(string $label, string $url, string $style = 'primary'): array
    {
        return ['label' => $label, 'url' => $url, 'style' => $style];
    }

    private static function head(): array
    {
        return [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow (chhota text heading ke upar)'],
            'title' => ['type' => 'text', 'label' => 'Heading'],
            'highlight' => ['type' => 'text', 'label' => 'Highlight words (brand colour me)'],
            'subtitle' => ['type' => 'textarea', 'label' => 'Sub-heading'],
        ];
    }

    private static function icons(): array
    {
        $i = ['magnifying-glass', 'calendar-check', 'shield-halved', 'arrow-trend-up', 'user', 'certificate', 'inbox', 'wallet', 'wand-magic-sparkles', 'location-dot', 'star', 'bolt', 'heart', 'comments', 'camera', 'gift', 'chart-line', 'file-invoice', 'bullhorn', 'handshake', 'rocket', 'store', 'graduation-cap', 'utensils'];

        return array_combine($i, $i);
    }

    private static function build(): array
    {
        $b = fn ($l, $u, $s = 'primary') => self::b($l, $u, $s);
        $h = self::head();
        $steps = ['type' => 'repeater', 'label' => 'Steps', 'fields' => ['icon' => ['type' => 'select', 'label' => 'Icon', 'options' => self::icons()], 'title' => ['type' => 'text', 'label' => 'Title'], 'text' => ['type' => 'textarea', 'label' => 'Text']]];

        return [
            'hero_facewall' => ['label' => 'Hero — creator face wall', 'group' => 'Hero', 'icon' => 'wand-magic-sparkles',
                'description' => 'Full-screen hero: peeche creators ki photos ki moving wall, bada title, tagline, buttons, search, counters.',
                'fields' => [
                    'badge' => ['type' => 'text', 'label' => 'Badge text'], 'title' => ['type' => 'text', 'label' => 'Big title'], 'use_logo' => ['type' => 'toggle', 'label' => 'Title ki jagah logo'],
                    'tagline' => ['type' => 'text', 'label' => 'Tagline (letter-spaced)'], 'subtitle' => ['type' => 'textarea', 'label' => 'Description'],
                    'primary_button' => ['type' => 'button', 'label' => 'Primary button'], 'secondary_button' => ['type' => 'button', 'label' => 'Secondary button'],
                    'show_search' => ['type' => 'toggle', 'label' => 'City + category search'], 'search_city' => ['type' => 'text', 'label' => 'Search: city placeholder'],
                    'search_category' => ['type' => 'text', 'label' => 'Search: category placeholder'], 'search_button' => ['type' => 'text', 'label' => 'Search button'],
                    'wall_source' => ['type' => 'select', 'label' => 'Background photos', 'options' => ['creators' => 'Creators ki face photos (auto)', 'uploaded' => 'Upload ki hui', 'both' => 'Dono']],
                    'wall_images' => ['type' => 'repeater', 'label' => 'Uploaded photos', 'fields' => ['image' => ['type' => 'image', 'label' => 'Photo'], 'alt' => ['type' => 'text', 'label' => 'Alt']]],
                    'columns' => ['type' => 'number', 'label' => 'Columns (desktop)', 'min' => 4, 'max' => 12], 'motion' => ['type' => 'toggle', 'label' => 'Moving wall animation'],
                    'overlay' => ['type' => 'number', 'label' => 'Dark overlay % (0–95)', 'min' => 0, 'max' => 95], 'blur' => ['type' => 'number', 'label' => 'Blur px', 'min' => 0, 'max' => 12],
                    'grayscale' => ['type' => 'toggle', 'label' => 'Black & white photos'], 'show_counters' => ['type' => 'toggle', 'label' => 'Live counters'],
                    'counters' => ['type' => 'repeater', 'label' => 'Counters', 'fields' => ['value' => ['type' => 'text', 'label' => 'Value ({creators} {cities} {brands} {campaigns})'], 'label' => ['type' => 'text', 'label' => 'Label']]],
                ],
                'defaults' => ['badge' => 'India\'s local creator marketplace', 'title' => 'KUYOTO', 'use_logo' => false, 'tagline' => 'Find. Book. Go viral.',
                    'subtitle' => 'Book creators in your city in 2 minutes — safe payments, verified profiles, from ₹500.',
                    'primary_button' => $b('Join as creator', '/for-creators'), 'secondary_button' => $b('Join as brand', '/for-brands', 'outline'),
                    'show_search' => true, 'search_city' => 'Which city? (e.g. Varanasi)', 'search_category' => 'Category', 'search_button' => 'Find creators',
                    'wall_source' => 'both', 'wall_images' => [], 'columns' => 9, 'motion' => true, 'overlay' => 72, 'blur' => 1, 'grayscale' => true, 'show_counters' => true,
                    'counters' => [['value' => '{creators}', 'label' => 'Creators'], ['value' => '{cities}', 'label' => 'Cities & towns'], ['value' => '₹500', 'label' => 'Bookings from']]]],

            'hero_split' => ['label' => 'Hero — split (text + image)', 'group' => 'Hero', 'icon' => 'rocket', 'description' => 'Landing pages ke liye: left me text/buttons, right me image ya creator stack.',
                'fields' => $h + ['image' => ['type' => 'image', 'label' => 'Image'], 'image_alt' => ['type' => 'text', 'label' => 'Image alt'], 'points' => ['type' => 'lines', 'label' => 'Bullet points'],
                    'primary_button' => ['type' => 'button', 'label' => 'Primary button'], 'secondary_button' => ['type' => 'button', 'label' => 'Secondary button'], 'show_creator_stack' => ['type' => 'toggle', 'label' => 'Image ki jagah creator photos stack']],
                'defaults' => ['eyebrow' => 'For local business', 'title' => 'Get famous in', 'highlight' => 'your own city', 'subtitle' => 'Local creators whose followers live right around your shop.', 'image' => '', 'image_alt' => '',
                    'points' => ['Verified local creators', 'One all-inclusive price', 'Payment safe till you approve'], 'primary_button' => $b('Start free', '/register'), 'secondary_button' => $b('Browse creators', '/creators', 'outline'), 'show_creator_stack' => true]],

            'categories_grid' => ['label' => 'Explore categories', 'group' => 'Discovery', 'icon' => 'store', 'description' => 'Category photo cards with creators count.',
                'fields' => $h + ['source' => ['type' => 'select', 'label' => 'Kaunsi', 'options' => ['auto' => 'Top (auto)', 'featured' => 'Featured', 'manual' => 'Manual slugs']], 'slugs' => ['type' => 'lines', 'label' => 'Slugs (manual)'],
                    'limit' => ['type' => 'number', 'label' => 'Kitni', 'min' => 2, 'max' => 24], 'layout' => ['type' => 'select', 'label' => 'Layout', 'options' => ['cards' => 'Tall cards', 'bento' => 'Bento', 'pills' => 'Pills']],
                    'show_count' => ['type' => 'toggle', 'label' => 'Count dikhao'], 'button' => ['type' => 'button', 'label' => 'Button']],
                'defaults' => ['eyebrow' => 'Discovery hub', 'title' => 'Explore', 'highlight' => 'categories', 'subtitle' => '', 'source' => 'auto', 'slugs' => [], 'limit' => 8, 'layout' => 'cards', 'show_count' => true, 'button' => $b('All categories', '/creators', 'ghost')]],

            'creators_spotlight' => ['label' => 'Creators spotlight', 'group' => 'Discovery', 'icon' => 'star', 'description' => 'Creator cards (photo, naam, city, tags, verified, price). Handles kabhi nahi dikhte.',
                'fields' => $h + ['source' => ['type' => 'select', 'label' => 'Source', 'options' => ['trending' => 'Trending', 'top_rated' => 'Top rated', 'newest' => 'New & rising', 'featured' => 'Featured', 'nearby' => 'Visitor ke sheher ke']],
                    'city_slug' => ['type' => 'text', 'label' => 'Sirf city (slug)'], 'category_slug' => ['type' => 'text', 'label' => 'Sirf category (slug)'], 'limit' => ['type' => 'number', 'label' => 'Kitne', 'min' => 2, 'max' => 24],
                    'layout' => ['type' => 'select', 'label' => 'Layout', 'options' => ['grid' => 'Grid', 'carousel' => 'Carousel']], 'show_price' => ['type' => 'toggle', 'label' => 'Price'], 'view_all' => ['type' => 'button', 'label' => 'View all']],
                'defaults' => ['eyebrow' => '', 'title' => 'Trending', 'highlight' => 'creators', 'subtitle' => '', 'source' => 'trending', 'city_slug' => '', 'category_slug' => '', 'limit' => 8, 'layout' => 'grid', 'show_price' => true, 'view_all' => $b('View all', '/creators', 'link')]],

            'search_band' => ['label' => 'Search band', 'group' => 'Discovery', 'icon' => 'magnifying-glass', 'description' => 'Bada search box with popular searches.',
                'fields' => $h + ['popular' => ['type' => 'lines', 'label' => 'Popular searches']], 'defaults' => ['eyebrow' => '', 'title' => 'What are you looking for?', 'highlight' => '', 'subtitle' => '', 'popular' => ['Food Varanasi', 'Fashion Lucknow', 'Fitness Prayagraj']]],

            'stats_band' => ['label' => 'Stats band', 'group' => 'Trust', 'icon' => 'chart-line', 'description' => 'Animated numbers.',
                'fields' => ['items' => ['type' => 'repeater', 'label' => 'Stats', 'fields' => ['value' => ['type' => 'text', 'label' => 'Number'], 'suffix' => ['type' => 'text', 'label' => 'Suffix'], 'label' => ['type' => 'text', 'label' => 'Label']]]],
                'defaults' => ['items' => [['value' => '48', 'suffix' => 'h', 'label' => 'Avg delivery'], ['value' => '100', 'suffix' => '%', 'label' => 'Payment protected'], ['value' => '500', 'suffix' => '+', 'label' => 'Towns'], ['value' => '2', 'suffix' => ' min', 'label' => 'To book']]]],

            'bento_features' => ['label' => 'Bento features', 'group' => 'Explain', 'icon' => 'bolt', 'description' => 'Features ka bento grid (mixed sizes).',
                'fields' => $h + ['items' => ['type' => 'repeater', 'label' => 'Tiles', 'fields' => ['icon' => ['type' => 'select', 'label' => 'Icon', 'options' => self::icons()], 'title' => ['type' => 'text', 'label' => 'Title'], 'text' => ['type' => 'textarea', 'label' => 'Text'], 'image' => ['type' => 'image', 'label' => 'Image'], 'size' => ['type' => 'select', 'label' => 'Size', 'options' => ['s' => 'Small', 'w' => 'Wide', 't' => 'Tall', 'l' => 'Large']], 'tone' => ['type' => 'select', 'label' => 'Tone', 'options' => ['surface' => 'Neutral', 'brand' => 'Brand', 'accent' => 'Accent', 'pop' => 'Pop']]]]],
                'defaults' => ['eyebrow' => 'Why Kuyoto', 'title' => 'Everything', 'highlight' => 'in one place', 'subtitle' => '', 'items' => [
                    ['icon' => 'location-dot', 'title' => 'Hyper-local discovery', 'text' => 'City, neighbourhood, pincode — the right creator, instantly.', 'image' => '', 'size' => 'l', 'tone' => 'brand'],
                    ['icon' => 'shield-halved', 'title' => 'Payment protected', 'text' => 'Your money stays safe until you approve.', 'image' => '', 'size' => 's', 'tone' => 'surface'],
                    ['icon' => 'comments', 'title' => 'In-app chat', 'text' => 'Brief, revisions, files — all in one place.', 'image' => '', 'size' => 's', 'tone' => 'surface'],
                    ['icon' => 'file-invoice', 'title' => 'GST invoices', 'text' => 'An invoice for every booking.', 'image' => '', 'size' => 'w', 'tone' => 'accent'],
                    ['icon' => 'wand-magic-sparkles', 'title' => 'AI match', 'text' => 'Write a brief, get the best creators.', 'image' => '', 'size' => 's', 'tone' => 'pop']]]],

            'how_it_works' => ['label' => 'How it works (tabs)', 'group' => 'Explain', 'icon' => 'handshake', 'description' => 'Brands aur creators ke liye alag steps.',
                'fields' => $h + ['tab_brand' => ['type' => 'text', 'label' => 'Tab 1'], 'brand_steps' => $steps, 'tab_creator' => ['type' => 'text', 'label' => 'Tab 2'], 'creator_steps' => $steps],
                'defaults' => ['eyebrow' => 'It\'s simple', 'title' => 'How Kuyoto', 'highlight' => 'works', 'subtitle' => '', 'tab_brand' => 'For brands', 'tab_creator' => 'For creators',
                    'brand_steps' => [['icon' => 'magnifying-glass', 'title' => 'Search your city', 'text' => 'Pick your city, category and budget.'], ['icon' => 'calendar-check', 'title' => 'Book in 2 minutes', 'text' => 'Choose a package, write a brief, pay safely.'], ['icon' => 'shield-halved', 'title' => 'Money stays safe', 'text' => 'Payment is protected until you approve the content.'], ['icon' => 'arrow-trend-up', 'title' => 'Go viral locally', 'text' => 'Reports and invoices in your dashboard.']],
                    'creator_steps' => [['icon' => 'user', 'title' => 'Free profile', 'text' => 'Face photo, city, category, rate card.'], ['icon' => 'certificate', 'title' => 'Get verified', 'text' => 'A badge brings more bookings.'], ['icon' => 'inbox', 'title' => 'Get booked', 'text' => 'Local brands book you directly.'], ['icon' => 'wallet', 'title' => 'Get paid', 'text' => 'Payout to your bank/UPI as soon as it\'s approved.']]]],

            'audience_split' => ['label' => 'Brands vs creators', 'group' => 'Explain', 'icon' => 'handshake', 'description' => 'Do bade cards.',
                'fields' => $h + ['cards' => ['type' => 'repeater', 'label' => 'Cards', 'fields' => ['tag' => ['type' => 'text', 'label' => 'Tag'], 'title' => ['type' => 'text', 'label' => 'Title'], 'text' => ['type' => 'textarea', 'label' => 'Text'], 'points' => ['type' => 'lines', 'label' => 'Points'], 'image' => ['type' => 'image', 'label' => 'Image'], 'button' => ['type' => 'button', 'label' => 'Button'], 'tone' => ['type' => 'select', 'label' => 'Tone', 'options' => ['brand' => 'Brand', 'accent' => 'Accent', 'surface' => 'Neutral']]]]],
                'defaults' => ['eyebrow' => 'Two sides, one platform', 'title' => 'Built for', 'highlight' => 'Bharat', 'subtitle' => '', 'cards' => [
                    ['tag' => 'Brands & local business', 'title' => 'Get famous in your own city', 'text' => 'Salon, café, coaching, jeweller — creators with a local audience.', 'points' => ['Verified creators', 'All-inclusive price', 'Payment protected', 'GST invoice'], 'image' => '', 'button' => $b('Start booking', '/for-brands'), 'tone' => 'brand'],
                    ['tag' => 'Creators', 'title' => 'Turn your followers into income', 'text' => 'Small town, big work. Regular paid collabs.', 'points' => ['Free profile', 'On-time payouts', 'Management tool', 'No agency cut'], 'image' => '', 'button' => $b('Become a creator', '/for-creators'), 'tone' => 'accent']]]],

            'work_showcase' => ['label' => 'Work showcase (reels/posts)', 'group' => 'Trust', 'icon' => 'camera', 'description' => 'Instagram/YouTube links ka showcase — video upload nahi.',
                'fields' => $h + ['source' => ['type' => 'select', 'label' => 'Source', 'options' => ['auto' => 'Creators ke showcased items', 'manual' => 'Manual', 'both' => 'Dono']], 'limit' => ['type' => 'number', 'label' => 'Max', 'min' => 2, 'max' => 24],
                    'items' => ['type' => 'repeater', 'label' => 'Manual items', 'fields' => ['type' => ['type' => 'select', 'label' => 'Type', 'options' => ['reel' => 'Reel', 'post' => 'Post', 'video' => 'Video', 'story' => 'Story']], 'url' => ['type' => 'url', 'label' => 'Link'], 'thumbnail' => ['type' => 'image', 'label' => 'Thumbnail'], 'creator' => ['type' => 'text', 'label' => 'Creator'], 'caption' => ['type' => 'text', 'label' => 'Caption'], 'metric' => ['type' => 'text', 'label' => 'Result']]]],
                'defaults' => ['eyebrow' => 'Real collabs', 'title' => 'Work that', 'highlight' => 'went viral', 'subtitle' => 'Local brands × local creators.', 'source' => 'both', 'limit' => 10, 'items' => []]],

            // ---- v1.9 "Our work" library sections (content comes from Superadmin → Our work, not typed here) ----
            'showcase_reels' => ['label' => 'Our work — reel reviews', 'group' => 'Trust', 'icon' => 'circle-play', 'description' => 'Reels / video reviews from Superadmin → Our work (auto). Tap to play.',
                'fields' => $h + ['limit' => ['type' => 'number', 'label' => 'Max', 'min' => 2, 'max' => 24], 'featured_only' => ['type' => 'toggle', 'label' => 'Sirf featured'], 'button' => ['type' => 'button', 'label' => 'Button']],
                'defaults' => ['eyebrow' => 'Reel reviews', 'title' => 'Real collabs,', 'highlight' => 'real reels', 'subtitle' => 'Local businesses and creators we have worked with — tap to watch.', 'limit' => 10, 'featured_only' => false, 'button' => ['label' => 'See all our work', 'url' => '/work']]],
            'showcase_cases' => ['label' => 'Our work — case studies', 'group' => 'Trust', 'icon' => 'arrow-trend-up', 'description' => 'Case studies with results, from Superadmin → Our work (auto).',
                'fields' => $h + ['limit' => ['type' => 'number', 'label' => 'Max', 'min' => 1, 'max' => 12], 'featured_only' => ['type' => 'toggle', 'label' => 'Sirf featured'], 'button' => ['type' => 'button', 'label' => 'Button']],
                'defaults' => ['eyebrow' => 'Case studies', 'title' => 'What happened', 'highlight' => 'after the post', 'subtitle' => '', 'limit' => 3, 'featured_only' => false, 'button' => ['label' => 'All case studies', 'url' => '/work?type=case_study']]],
            'showcase_reviews' => ['label' => 'Our work — client reviews', 'group' => 'Trust', 'icon' => 'comments', 'description' => 'Client reviews (quote, photo, rating) from Superadmin → Our work (auto).',
                'fields' => $h + ['limit' => ['type' => 'number', 'label' => 'Max', 'min' => 1, 'max' => 18], 'featured_only' => ['type' => 'toggle', 'label' => 'Sirf featured']],
                'defaults' => ['eyebrow' => 'Reviews', 'title' => 'What our', 'highlight' => 'clients say', 'subtitle' => '', 'limit' => 6, 'featured_only' => false]],
            'showcase_brands' => ['label' => 'Our work — client brands', 'group' => 'Trust', 'icon' => 'certificate', 'description' => 'Logos of brands you have done collabs for, from Superadmin → Our work (auto). Moving strip.',
                'fields' => ['title' => ['type' => 'text', 'label' => 'Heading'], 'limit' => ['type' => 'number', 'label' => 'Max', 'min' => 3, 'max' => 40], 'motion' => ['type' => 'toggle', 'label' => 'Moving strip']],
                'defaults' => ['title' => 'Brands that booked through Kuyoto', 'limit' => 24, 'motion' => true]],

            'cities_marquee' => ['label' => 'Cities marquee', 'group' => 'Discovery', 'icon' => 'location-dot', 'description' => 'Sheheron ki moving strip, har city apne page par link.',
                'fields' => $h + ['limit' => ['type' => 'number', 'label' => 'Cities', 'min' => 4, 'max' => 80], 'extra' => ['type' => 'lines', 'label' => 'Extra naam']],
                'defaults' => ['eyebrow' => '', 'title' => 'From metros', 'highlight' => 'to mohallas', 'subtitle' => 'Tier 2, 3, 4 cities and small towns.', 'limit' => 30, 'extra' => []]],

            'testimonials' => ['label' => 'Testimonials', 'group' => 'Trust', 'icon' => 'comments', 'description' => 'Quotes with photo + city.',
                'fields' => $h + ['items' => ['type' => 'repeater', 'label' => 'Quotes', 'fields' => ['quote' => ['type' => 'textarea', 'label' => 'Quote'], 'name' => ['type' => 'text', 'label' => 'Name'], 'role' => ['type' => 'text', 'label' => 'Role'], 'city' => ['type' => 'text', 'label' => 'City'], 'avatar' => ['type' => 'image', 'label' => 'Photo'], 'rating' => ['type' => 'number', 'label' => 'Rating', 'min' => 1, 'max' => 5]]]],
                'defaults' => ['eyebrow' => 'What people say', 'title' => 'Loved by', 'highlight' => 'locals', 'subtitle' => '', 'items' => [
                    ['quote' => 'After two reels, our café was full all weekend.', 'name' => 'Sameer', 'role' => 'Cafe owner', 'city' => 'Varanasi', 'avatar' => '', 'rating' => 5],
                    ['quote' => 'For the first time, I got paid on time.', 'name' => 'Riya', 'role' => 'Food creator', 'city' => 'Prayagraj', 'avatar' => '', 'rating' => 5],
                    ['quote' => 'Our best leads ever during admission season.', 'name' => 'Ankit', 'role' => 'Coaching', 'city' => 'Mirzapur', 'avatar' => '', 'rating' => 5]]]],

            'earning_calculator' => ['label' => 'Creator earning calculator', 'group' => 'Conversion', 'icon' => 'wallet', 'description' => 'Followers + collabs slider → monthly kamai (rates settings se).',
                'fields' => $h + ['note' => ['type' => 'textarea', 'label' => 'Note'], 'button' => ['type' => 'button', 'label' => 'Button']],
                'defaults' => ['eyebrow' => 'Calculator', 'title' => 'How much', 'highlight' => 'can you earn?', 'subtitle' => 'Pick your followers and monthly collabs.', 'note' => 'Estimate only.', 'button' => $b('Start earning', '/creator/register')]],

            'management_tool' => ['label' => 'Management tool showcase', 'group' => 'Conversion', 'icon' => 'chart-line', 'description' => 'Creator management tool ke modules + free trial CTA.',
                'fields' => $h + ['modules' => ['type' => 'repeater', 'label' => 'Modules', 'fields' => ['icon' => ['type' => 'select', 'label' => 'Icon', 'options' => self::icons()], 'title' => ['type' => 'text', 'label' => 'Title'], 'text' => ['type' => 'text', 'label' => 'Text']]], 'button' => ['type' => 'button', 'label' => 'Button']],
                'defaults' => ['eyebrow' => 'Creator toolkit', 'title' => 'Run your creator business', 'highlight' => 'right here', 'subtitle' => '14 days free, then Pro.', 'button' => $b('Try free', '/creator/register'), 'modules' => [
                    ['icon' => 'calendar-check', 'title' => 'Content planner', 'text' => 'Idea → shoot → post'], ['icon' => 'handshake', 'title' => 'Brand deals CRM', 'text' => 'From lead to closed'], ['icon' => 'file-invoice', 'title' => 'Invoices', 'text' => 'GST-ready PDF'],
                    ['icon' => 'wallet', 'title' => 'Income & expenses', 'text' => 'Monthly P&L'], ['icon' => 'star', 'title' => 'Media kit', 'text' => 'Your profile in one link'], ['icon' => 'wand-magic-sparkles', 'title' => 'AI captions', 'text' => 'Hooks, hashtags, best time']]]],

            'pricing_plans' => ['label' => 'Pricing plans', 'group' => 'Conversion', 'icon' => 'gift', 'description' => 'Plans table se auto (ya manual).',
                'fields' => $h + ['audience' => ['type' => 'select', 'label' => 'Audience', 'options' => ['brand' => 'Brands', 'creator' => 'Creators', 'both' => 'Dono (tabs)']]],
                'defaults' => ['eyebrow' => 'Pricing', 'title' => 'Simple', 'highlight' => 'plans', 'subtitle' => 'Start free, upgrade when you need to.', 'audience' => 'both']],

            'faq' => ['label' => 'FAQ (FAQ schema)', 'group' => 'Explain', 'icon' => 'comments', 'description' => 'Accordion; Google ke liye FAQPage schema auto (AEO).',
                'fields' => $h + ['items' => ['type' => 'repeater', 'label' => 'Questions', 'fields' => ['q' => ['type' => 'text', 'label' => 'Question'], 'a' => ['type' => 'textarea', 'label' => 'Answer']]]],
                'defaults' => ['eyebrow' => 'FAQ', 'title' => 'Questions?', 'highlight' => 'Answers here', 'subtitle' => '', 'items' => [
                    ['q' => 'How much does it cost to book an influencer?', 'a' => 'Local creators start at ₹500. Every card shows the all-inclusive price.'],
                    ['q' => 'Is my money safe?', 'a' => 'Yes — it\'s held by a licensed payment partner and goes to the creator only after you approve the content.'],
                    ['q' => 'Can I be a creator from a small town?', 'a' => 'Absolutely. Kuyoto is built for tier 2, 3 and 4 towns.'],
                    ['q' => 'Why can\'t I see the creator\'s number?', 'a' => 'For everyone\'s safety. Socials unlock once the booking is paid; you talk in the in-app chat.']]]],

            'cta_banner' => ['label' => 'CTA banner', 'group' => 'Conversion', 'icon' => 'bullhorn', 'description' => 'Bada call-to-action.',
                'fields' => ['title' => ['type' => 'text', 'label' => 'Heading'], 'highlight' => ['type' => 'text', 'label' => 'Highlight'], 'text' => ['type' => 'textarea', 'label' => 'Text'], 'primary_button' => ['type' => 'button', 'label' => 'Primary'], 'secondary_button' => ['type' => 'button', 'label' => 'Secondary'], 'image' => ['type' => 'image', 'label' => 'Image'], 'style' => ['type' => 'select', 'label' => 'Style', 'options' => ['glow' => 'Glow', 'brand' => 'Solid brand', 'sticker' => 'Sticker pop']]],
                'defaults' => ['title' => 'Ready to', 'highlight' => 'go viral?', 'text' => 'Free for creators. Simple first booking for brands.', 'primary_button' => $b('Join as creator', '/creator/register'), 'secondary_button' => $b('Book a creator', '/creators', 'outline'), 'image' => '', 'style' => 'glow']],

            'image_text' => ['label' => 'Image + text', 'group' => 'Content', 'icon' => 'camera', 'description' => 'Image ek taraf, text doosri taraf.',
                'fields' => $h + ['text' => ['type' => 'richtext', 'label' => 'Text'], 'points' => ['type' => 'lines', 'label' => 'Points'], 'image' => ['type' => 'image', 'label' => 'Image'], 'image_alt' => ['type' => 'text', 'label' => 'Alt'], 'image_side' => ['type' => 'select', 'label' => 'Image side', 'options' => ['right' => 'Right', 'left' => 'Left']], 'button' => ['type' => 'button', 'label' => 'Button']],
                'defaults' => ['eyebrow' => '', 'title' => 'Our', 'highlight' => 'story', 'subtitle' => '', 'text' => '<p>Kuyoto is built for the creators and businesses of small-town India.</p>', 'points' => [], 'image' => '', 'image_alt' => '', 'image_side' => 'right', 'button' => $b('', '')]],

            'rich_text' => ['label' => 'Rich text', 'group' => 'Content', 'icon' => 'file-invoice', 'description' => 'Article / legal content.',
                'fields' => ['title' => ['type' => 'text', 'label' => 'Heading'], 'body' => ['type' => 'richtext', 'label' => 'Content'], 'width' => ['type' => 'select', 'label' => 'Width', 'options' => ['narrow' => 'Narrow', 'wide' => 'Wide']]],
                'defaults' => ['title' => '', 'body' => '<p>Start writing.</p>', 'width' => 'narrow']],

            'logo_cloud' => ['label' => 'Logo cloud', 'group' => 'Trust', 'icon' => 'certificate', 'description' => 'Partner logos.',
                'fields' => ['title' => ['type' => 'text', 'label' => 'Heading'], 'logos' => ['type' => 'repeater', 'label' => 'Logos', 'fields' => ['image' => ['type' => 'image', 'label' => 'Logo'], 'name' => ['type' => 'text', 'label' => 'Name'], 'url' => ['type' => 'url', 'label' => 'Link']]]],
                'defaults' => ['title' => 'Trusted by local businesses', 'logos' => []]],

            'case_studies' => ['label' => 'Case studies', 'group' => 'Trust', 'icon' => 'arrow-trend-up', 'description' => 'Result cards (brand, creator, numbers).',
                'fields' => $h + ['items' => ['type' => 'repeater', 'label' => 'Cases', 'fields' => ['brand' => ['type' => 'text', 'label' => 'Brand'], 'city' => ['type' => 'text', 'label' => 'City'], 'result' => ['type' => 'text', 'label' => 'Big result'], 'text' => ['type' => 'textarea', 'label' => 'Story'], 'image' => ['type' => 'image', 'label' => 'Image'], 'url' => ['type' => 'url', 'label' => 'Link']]]],
                'defaults' => ['eyebrow' => 'Results', 'title' => 'Real', 'highlight' => 'results', 'subtitle' => '', 'items' => []]],

            'waitlist_form' => ['label' => 'Waitlist (advanced)', 'group' => 'Conversion', 'icon' => 'rocket', 'description' => 'Signup + referral + live position + leaderboard + countdown + perks.',
                'fields' => $h + ['brand_label' => ['type' => 'text', 'label' => 'Option brand'], 'creator_label' => ['type' => 'text', 'label' => 'Option creator'], 'button' => ['type' => 'text', 'label' => 'Button'], 'consent' => ['type' => 'text', 'label' => 'Consent text'],
                    'launch_at' => ['type' => 'date', 'label' => 'Launch date (countdown)'], 'show_leaderboard' => ['type' => 'toggle', 'label' => 'Leaderboard'],
                    'perks' => ['type' => 'repeater', 'label' => 'Referral perks', 'fields' => ['referrals' => ['type' => 'number', 'label' => 'Referrals', 'min' => 1, 'max' => 1000], 'perk' => ['type' => 'text', 'label' => 'Perk']]]],
                'defaults' => ['eyebrow' => 'Early access', 'title' => 'Get in line,', 'highlight' => 'move up', 'subtitle' => 'Every friend who joins moves you up the list.', 'brand_label' => 'I am a brand', 'creator_label' => 'I am a creator', 'button' => 'Join the waitlist', 'consent' => 'I\'m happy to get updates from Kuyoto.', 'launch_at' => '', 'show_leaderboard' => true,
                    'perks' => [['referrals' => 3, 'perk' => 'Early access'], ['referrals' => 10, 'perk' => '3 months Pro free'], ['referrals' => 25, 'perk' => 'Featured on homepage']]]],

            'newsletter' => ['label' => 'Newsletter signup', 'group' => 'Conversion', 'icon' => 'inbox', 'description' => 'Email capture.',
                'fields' => $h + ['button' => ['type' => 'text', 'label' => 'Button']], 'defaults' => ['eyebrow' => '', 'title' => 'Creator economy', 'highlight' => 'news', 'subtitle' => 'Tips and offers every week.', 'button' => 'Subscribe']],

            'custom_form' => ['label' => 'Form (forms builder)', 'group' => 'Conversion', 'icon' => 'file-invoice', 'description' => 'Admin forms builder ka koi bhi form.',
                'fields' => $h + ['form_slug' => ['type' => 'text', 'label' => 'Form slug']], 'defaults' => ['eyebrow' => '', 'title' => 'Contact', 'highlight' => 'us', 'subtitle' => '', 'form_slug' => 'contact']],

            'blog_feed' => ['label' => 'Blog posts feed', 'group' => 'Content', 'icon' => 'file-invoice', 'description' => 'Latest/category blog posts.',
                'fields' => $h + ['category' => ['type' => 'text', 'label' => 'Category slug'], 'limit' => ['type' => 'number', 'label' => 'Posts', 'min' => 1, 'max' => 12]],
                'defaults' => ['eyebrow' => 'Blog', 'title' => 'Learn &', 'highlight' => 'grow', 'subtitle' => '', 'category' => '', 'limit' => 3]],

            'video_embed' => ['label' => 'Video (link embed)', 'group' => 'Content', 'icon' => 'camera', 'description' => 'YouTube/Instagram link embed (upload nahi).',
                'fields' => $h + ['url' => ['type' => 'url', 'label' => 'Video link'], 'poster' => ['type' => 'image', 'label' => 'Poster']], 'defaults' => ['eyebrow' => '', 'title' => '', 'highlight' => '', 'subtitle' => '', 'url' => '', 'poster' => '']],

            'countdown' => ['label' => 'Countdown', 'group' => 'Conversion', 'icon' => 'calendar-check', 'description' => 'Launch/offer countdown.',
                'fields' => $h + ['ends_at' => ['type' => 'date', 'label' => 'Ends at'], 'button' => ['type' => 'button', 'label' => 'Button']], 'defaults' => ['eyebrow' => 'Offer', 'title' => 'Festival offer', 'highlight' => 'ends soon', 'subtitle' => '', 'ends_at' => '', 'button' => $b('Grab it', '/pricing')]],

            'comparison_table' => ['label' => 'Comparison table', 'group' => 'Explain', 'icon' => 'chart-line', 'description' => 'Kuyoto vs others.',
                'fields' => $h + ['col_a' => ['type' => 'text', 'label' => 'Column A'], 'col_b' => ['type' => 'text', 'label' => 'Column B'], 'rows' => ['type' => 'repeater', 'label' => 'Rows', 'fields' => ['feature' => ['type' => 'text', 'label' => 'Feature'], 'a' => ['type' => 'text', 'label' => 'A'], 'b' => ['type' => 'text', 'label' => 'B']]]],
                'defaults' => ['eyebrow' => 'Compare', 'title' => 'Why', 'highlight' => 'Kuyoto', 'subtitle' => '', 'col_a' => 'Kuyoto', 'col_b' => 'Others', 'rows' => [['feature' => 'Small-town creators', 'a' => '✓', 'b' => '✕'], ['feature' => 'Bookings from ₹500', 'a' => '✓', 'b' => '✕'], ['feature' => 'Hindi UI', 'a' => '✓', 'b' => '✕'], ['feature' => 'Payment protection', 'a' => '✓', 'b' => '~']]]],

            'ad_slot' => ['label' => 'Ad slot (sponsored)', 'group' => 'Monetise', 'icon' => 'bullhorn', 'description' => 'Approved paid ads ki rotation. Hamesha "Sponsored" + rel=sponsored.',
                'fields' => ['slot_key' => ['type' => 'text', 'label' => 'Ad slot key']], 'defaults' => ['slot_key' => 'home_banner']],
        ];
    }

    public static function commonSettings(): array
    {
        return [
            'anchor' => ['type' => 'text', 'label' => 'Anchor id (#link)'],
            'background' => ['type' => 'select', 'label' => 'Background', 'options' => ['none' => 'Page', 'surface' => 'Card surface', 'soft' => 'Soft brand tint', 'glow' => 'Glow gradient', 'inverse' => 'Inverse']],
            'spacing' => ['type' => 'select', 'label' => 'Spacing', 'options' => ['md' => 'Medium', 'sm' => 'Small', 'lg' => 'Large', 'none' => 'None']],
            'align' => ['type' => 'select', 'label' => 'Heading align', 'options' => ['center' => 'Center', 'left' => 'Left']],
            'device' => ['type' => 'select', 'label' => 'Show on', 'options' => ['all' => 'All', 'desktop' => 'Desktop only', 'mobile' => 'Mobile only']],
            'audience' => ['type' => 'select', 'label' => 'Show to', 'options' => ['all' => 'Everyone', 'guest' => 'Logged-out', 'brand' => 'Brands', 'creator' => 'Creators']],
            'animate' => ['type' => 'select', 'label' => 'Scroll animation (AOS)', 'options' => ['fade-up' => 'Fade up', 'fade' => 'Fade', 'zoom-in' => 'Zoom', 'none' => 'None']],
        ];
    }

    public static function settingDefaults(): array
    {
        return ['anchor' => '', 'background' => 'none', 'spacing' => 'md', 'align' => 'center', 'device' => 'all', 'audience' => 'all', 'animate' => 'fade-up'];
    }

    public static function get(string $type): ?array
    {
        return self::all()[$type] ?? null;
    }

    public static function defaults(string $type): array
    {
        return self::all()[$type]['defaults'] ?? [];
    }

    public static function isTranslatable(array $f): bool
    {
        return in_array($f['type'], self::TRANSLATABLE, true);
    }

    public static function sanitize(string $type, array $input, bool $textOnly = false): array
    {
        return self::fields(self::all()[$type]['fields'] ?? [], $input, $textOnly);
    }

    public static function fields(array $schema, array $input, bool $textOnly = false): array
    {
        $out = [];
        foreach ($schema as $k => $f) {
            if ($textOnly && ! self::isTranslatable($f)) {
                continue;
            }
            $v = $input[$k] ?? null;
            if ($textOnly && $f['type'] === 'button') {
                $out[$k] = ['label' => trim(strip_tags((string) ($v['label'] ?? '')))];

                continue;
            }
            if ($f['type'] === 'repeater') {
                $rows = array_filter(is_array($v) ? $v : [], fn ($r) => is_array($r) && empty($r['_delete']));
                $out[$k] = array_values(array_map(fn ($r) => self::fields($f['fields'], $r, $textOnly), $rows));

                continue;
            }
            $out[$k] = match ($f['type']) {
                'toggle' => filter_var($v, FILTER_VALIDATE_BOOL),
                'number' => $v === null || $v === '' ? null : max($f['min'] ?? PHP_INT_MIN, min($f['max'] ?? PHP_INT_MAX, (int) $v)),
                'lines' => array_values(array_filter(array_map(fn ($x) => trim(strip_tags((string) $x)), is_array($v) ? $v : preg_split('/\r?\n/', (string) $v)))),
                'button' => ['label' => trim(strip_tags((string) ($v['label'] ?? ''))), 'url' => self::url($v['url'] ?? ''), 'style' => in_array($v['style'] ?? '', ['primary', 'outline', 'ghost', 'link'], true) ? $v['style'] : 'primary'],
                'url', 'image' => self::url($v, $f['type'] === 'image'),
                'select' => array_key_exists((string) $v, $f['options']) ? (string) $v : (string) array_key_first($f['options']),
                'richtext' => HtmlSanitizer::clean((string) $v),
                'color' => preg_match('/^#[0-9a-f]{6}$/i', (string) $v) ? (string) $v : '',
                'date' => $v && strtotime((string) $v) ? date('c', strtotime((string) $v)) : '',
                default => trim(strip_tags((string) $v)),
            };
        }

        return $out;
    }

    public static function url(mixed $u, bool $allowRelativePath = false): string
    {
        $u = trim((string) $u);
        if ($u === '') {
            return '';
        }
        if (preg_match('#^(/|\#|https?://|mailto:|tel:)#i', $u)) {
            return $u;
        }

        return $allowRelativePath && preg_match('#^[a-z0-9_\-/.]+$#i', $u) ? $u : '';
    }

    /** Deep merge a translation over English: empties fall back, repeaters merge row-wise. */
    public static function mergeLocale(array $base, array $local): array
    {
        foreach ($local as $k => $v) {
            if ($v === null || $v === '' || $v === []) {
                continue;
            }
            if (is_array($v) && isset($base[$k]) && is_array($base[$k])) {
                if (array_is_list($v) && array_is_list($base[$k]) && is_array($v[0] ?? null)) {
                    foreach ($v as $i => $row) {
                        $base[$k][$i] = is_array($row) ? self::mergeLocale($base[$k][$i] ?? [], $row) : $row;
                    }

                    continue;
                }
                if (! array_is_list($v)) {
                    $base[$k] = self::mergeLocale($base[$k], $v);

                    continue;
                }
            }
            $base[$k] = $v;
        }

        return $base;
    }

    /** Schema payload for the admin editor (React). */
    public static function library(): array
    {
        return collect(self::all())->map(fn ($d, $type) => ['type' => $type, 'label' => $d['label'], 'group' => $d['group'], 'icon' => $d['icon'], 'description' => $d['description']])->values()->all();
    }
}
