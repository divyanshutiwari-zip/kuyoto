<?php

namespace Database\Seeders;

use App\Models\AdSlot;
use App\Models\Category;
use App\Models\Location;
use App\Models\Plan;
use App\Models\SponsoredPostPackage;
use App\Models\Theme;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Roles, themes, plans, locations, categories, ad slots, sponsored packages. Idempotent. */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->roles();
        $this->themes();
        $this->plans();
        $this->locations();
        $this->categories();
        $this->ads();
    }

    private function roles(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $all = [];
        foreach (config('permissions') as $perms) {
            foreach (array_keys($perms) as $p) {
                Permission::findOrCreate($p, 'admin');
                $all[] = $p;
            }
        }
        $roles = [
            'Admin' => $all,
            'Content editor' => ['analytics.view', 'cms.view', 'cms.edit', 'blog.view', 'blog.edit', 'seo.view', 'seo.edit', 'translations.edit', 'help.edit'],
            'Moderator' => ['analytics.view', 'creators.view', 'creators.edit', 'brands.view', 'verification.view', 'verification.decide', 'trust.view', 'trust.act', 'reviews.edit', 'ads.view', 'ads.approve', 'bookings.view'],
            'Finance' => ['analytics.view', 'finance.view', 'finance.act', 'bookings.view', 'bookings.edit', 'disputes.view', 'plans.view'],
            'Support' => ['support.view', 'support.reply', 'bookings.view', 'disputes.view', 'creators.view', 'brands.view', 'forms.view', 'help.edit'],
        ];
        foreach (config('role_presets') as $preset) {
            $roles[$preset['name']] = $preset['permissions'];
        }
        foreach ($roles as $name => $perms) {
            Role::findOrCreate($name, 'admin')->syncPermissions(array_values(array_intersect($perms, $all)));
        }
    }

    private function themes(): void
    {
        $dark = ['bg' => '#0C110E', 'bg-elevated' => '#111814', 'surface' => '#151D18', 'surface-2' => '#1C2620', 'border' => '#253129', 'border-strong' => '#34443A',
            'text' => '#EEF4EE', 'text-muted' => '#93A398', 'text-inverse' => '#0C110E', 'brand' => '#5BE584', 'brand-hover' => '#7BF09D', 'brand-text' => '#5BE584', 'on-brand' => '#06200F',
            'accent' => '#FFC233', 'pop' => '#FF6B57', 'success' => '#3DDC84', 'warning' => '#FFB020', 'danger' => '#FF5A5F', 'info' => '#4CC9F0'];
        $light = ['bg' => '#F5F7F1', 'bg-elevated' => '#FFFFFF', 'surface' => '#FFFFFF', 'surface-2' => '#EEF2EA', 'border' => '#DCE3D7', 'border-strong' => '#C3CDBD',
            'text' => '#0E1510', 'text-muted' => '#5B6B60', 'text-inverse' => '#F5F7F1', 'brand' => '#1FA35A', 'brand-hover' => '#188A4B', 'brand-text' => '#14803F', 'on-brand' => '#FFFFFF',
            'accent' => '#E8A200', 'pop' => '#F0533E', 'success' => '#16A34A', 'warning' => '#D97706', 'danger' => '#DC2626', 'info' => '#0284C7'];

        $themes = [
            ['Raat Bazaar', 'raat-bazaar', 'website', true, 'dark', [], []],
            ['Din', 'din', 'website', false, 'light', [], []],
            ['Mehendi', 'mehendi', 'website', false, 'dark', ['brand' => '#9BE15D', 'brand-hover' => '#B5EC83', 'brand-text' => '#9BE15D', 'accent' => '#E8B04A', 'bg' => '#0F120B', 'surface' => '#181D12', 'surface-2' => '#20271A'], ['brand' => '#4E8A1E', 'brand-hover' => '#3F7217', 'brand-text' => '#3F7217']],
            ['Neon Chai', 'neon-chai', 'website', false, 'dark', ['brand' => '#FF8A3D', 'brand-hover' => '#FFA466', 'brand-text' => '#FF8A3D', 'on-brand' => '#2A1000', 'accent' => '#7C5CFF', 'pop' => '#22C3EE', 'bg' => '#120E0B', 'surface' => '#1C1612', 'surface-2' => '#261E18'], ['brand' => '#E0661A', 'brand-hover' => '#C2560F', 'brand-text' => '#B4500E']],
            ['Monsoon', 'monsoon', 'website', false, 'dark', ['brand' => '#4CC9F0', 'brand-hover' => '#7DD9F5', 'brand-text' => '#4CC9F0', 'on-brand' => '#002230', 'accent' => '#5BE584', 'bg' => '#0A1015', 'surface' => '#111A22', 'surface-2' => '#18232D'], ['brand' => '#0284C7', 'brand-hover' => '#0369A1', 'brand-text' => '#0369A1']],
            ['Diwali', 'diwali', 'website', false, 'dark', ['brand' => '#FFC233', 'brand-hover' => '#FFD166', 'brand-text' => '#FFC233', 'on-brand' => '#2A1C00', 'accent' => '#FF6B57', 'pop' => '#FF5FA2', 'bg' => '#140D08', 'surface' => '#1E150E', 'surface-2' => '#291C12'], ['brand' => '#D48A00', 'brand-hover' => '#B37400', 'brand-text' => '#A66B00']],
            ['Holi', 'holi', 'website', false, 'light', ['brand' => '#FF5FA2', 'brand-hover' => '#FF85BA', 'brand-text' => '#FF5FA2', 'accent' => '#22C3EE', 'pop' => '#FFC233'], ['brand' => '#E0337E', 'brand-hover' => '#C2256A', 'brand-text' => '#B81F60', 'accent' => '#0EA5C6', 'pop' => '#E8A200']],
            ['Cricket Night', 'cricket-night', 'website', false, 'dark', ['brand' => '#3B82F6', 'brand-hover' => '#60A5FA', 'brand-text' => '#60A5FA', 'on-brand' => '#FFFFFF', 'accent' => '#FFC233', 'bg' => '#0A0E17', 'surface' => '#111827', 'surface-2' => '#1A2233'], ['brand' => '#2563EB', 'brand-hover' => '#1D4ED8', 'brand-text' => '#1D4ED8']],
            ['Panel — Raat', 'panel-raat', 'panel', true, 'dark', [], []],
            ['Panel — Din', 'panel-din', 'panel', false, 'light', [], []],
        ];
        foreach ($themes as [$name, $slug, $scope, $active, $mode, $d, $l]) {
            $t = Theme::firstOrNew(['slug' => $slug]);
            if (! $t->exists) {
                $t->fill(['name' => $name, 'scope' => $scope, 'is_active' => $active, 'default_mode' => $mode, 'tokens_dark' => $d + $dark, 'tokens_light' => $l + $light,
                    'tokens_shared' => ['radius-md' => '14px', 'radius-lg' => '22px']])->save();
            }
        }
    }

    private function plans(): void
    {
        $plans = [
            ['brand-free', 'brand', ['en' => 'Starter', 'hi' => 'स्टार्टर'], ['en' => 'Book creators, pay per booking.'], 0, 0, null, true, [
                'brand.bookings_per_month' => '-1', 'shortlists' => '3', 'saved_searches' => '1', 'campaigns.active' => '1', 'compare.max' => '2', 'ai.requests_per_month' => '0',
                'ads.monthly_credits' => '0', 'markup_discount' => '0', 'chat.before_booking' => '1', 'team.seats' => '1', 'priority_support' => '0']],
            ['brand-growth', 'brand', ['en' => 'Growth', 'hi' => 'ग्रोथ'], ['en' => 'For businesses running collabs every month.'], 99900, 0, 'popular', false, [
                'brand.bookings_per_month' => '-1', 'shortlists' => '-1', 'saved_searches' => '10', 'campaigns.active' => '5', 'compare.max' => '4', 'ai.requests_per_month' => '50',
                'ads.monthly_credits' => '50000', 'markup_discount' => '2', 'chat.before_booking' => '1', 'team.seats' => '3', 'priority_support' => '1']],
            ['brand-agency', 'brand', ['en' => 'Agency', 'hi' => 'एजेंसी'], ['en' => 'Multiple clients, bigger teams.'], 299900, 0, null, false, [
                'brand.bookings_per_month' => '-1', 'shortlists' => '-1', 'saved_searches' => '-1', 'campaigns.active' => '-1', 'compare.max' => '6', 'ai.requests_per_month' => '300',
                'ads.monthly_credits' => '200000', 'markup_discount' => '4', 'chat.before_booking' => '1', 'team.seats' => '10', 'priority_support' => '1']],
            ['creator-free', 'creator', ['en' => 'Free', 'hi' => 'फ्री'], ['en' => 'Get listed and get booked. Free forever.'], 0, 0, null, true, [
                'tool.access' => '0', 'tool.modules' => '', 'portfolio.items' => '12', 'rate_cards' => '5', 'campaign.apply_per_month' => '10', 'ai.requests_per_month' => '0',
                'ads.monthly_credits' => '0', 'commission_discount' => '0', 'badge.pro' => '0', 'mediakit.custom' => '0', 'analytics.advanced' => '0', 'priority_support' => '0']],
            ['creator-pro', 'creator', ['en' => 'Pro', 'hi' => 'प्रो'], ['en' => 'Run your creator business: deals, invoices, content calendar, media kit.'], 19900, 14, 'popular', false, [
                'tool.access' => '1', 'tool.modules' => '*', 'portfolio.items' => '-1', 'rate_cards' => '-1', 'campaign.apply_per_month' => '-1', 'ai.requests_per_month' => '100',
                'ads.monthly_credits' => '20000', 'commission_discount' => '3', 'badge.pro' => '1', 'mediakit.custom' => '1', 'analytics.advanced' => '1', 'priority_support' => '1']],
        ];
        foreach ($plans as $i => [$slug, $aud, $name, $desc, $price, $trial, $badge, $default, $ents]) {
            $p = Plan::firstOrNew(['slug' => $slug]);
            if ($p->exists) {
                continue;
            }
            $p->fill(['name' => $name, 'description' => $desc, 'audience' => $aud, 'price' => $price, 'interval' => 'month', 'trial_days' => $trial, 'badge' => $badge,
                'is_active' => true, 'is_default' => $default, 'sort' => $i])->save();
            foreach ($ents as $k => $v) {
                $p->entitlements()->create(['key' => $k, 'value' => $v]);
            }
        }
    }

    private function locations(): void
    {
        $data = [
            'Uttar Pradesh' => ['Lucknow' => 2, 'Varanasi' => 2, 'Prayagraj' => 2, 'Kanpur' => 2, 'Agra' => 2, 'Noida' => 2, 'Ghaziabad' => 2, 'Gorakhpur' => 3, 'Meerut' => 2, 'Bareilly' => 3, 'Ayodhya' => 3, 'Aligarh' => 3, 'Jhansi' => 3, 'Mathura' => 3, 'Mirzapur' => 4, 'Azamgarh' => 4, 'Ballia' => 4, 'Jaunpur' => 4],
            'Bihar' => ['Patna' => 2, 'Gaya' => 3, 'Muzaffarpur' => 3, 'Bhagalpur' => 3, 'Darbhanga' => 4, 'Purnia' => 4],
            'Madhya Pradesh' => ['Indore' => 2, 'Bhopal' => 2, 'Jabalpur' => 2, 'Gwalior' => 2, 'Ujjain' => 3, 'Rewa' => 4],
            'Rajasthan' => ['Jaipur' => 2, 'Jodhpur' => 2, 'Udaipur' => 3, 'Kota' => 2, 'Ajmer' => 3, 'Bikaner' => 3],
            'Maharashtra' => ['Mumbai' => 1, 'Pune' => 1, 'Nagpur' => 2, 'Nashik' => 2, 'Aurangabad' => 2, 'Kolhapur' => 3],
            'Delhi' => ['New Delhi' => 1],
            'Haryana' => ['Gurugram' => 1, 'Faridabad' => 2, 'Panipat' => 3, 'Rohtak' => 3],
            'Karnataka' => ['Bengaluru' => 1, 'Mysuru' => 2, 'Mangaluru' => 2, 'Hubballi' => 3],
            'Tamil Nadu' => ['Chennai' => 1, 'Coimbatore' => 2, 'Madurai' => 2, 'Tiruchirappalli' => 3],
            'Telangana' => ['Hyderabad' => 1, 'Warangal' => 3],
            'Andhra Pradesh' => ['Visakhapatnam' => 2, 'Vijayawada' => 2, 'Tirupati' => 3],
            'West Bengal' => ['Kolkata' => 1, 'Siliguri' => 3, 'Durgapur' => 3],
            'Gujarat' => ['Ahmedabad' => 1, 'Surat' => 2, 'Vadodara' => 2, 'Rajkot' => 2],
            'Punjab' => ['Ludhiana' => 2, 'Amritsar' => 2, 'Jalandhar' => 3],
            'Chandigarh' => ['Chandigarh' => 2],
            'Uttarakhand' => ['Dehradun' => 2, 'Haridwar' => 3, 'Rishikesh' => 3, 'Haldwani' => 3],
            'Jharkhand' => ['Ranchi' => 2, 'Jamshedpur' => 2, 'Dhanbad' => 3],
            'Chhattisgarh' => ['Raipur' => 2, 'Bilaspur' => 3],
            'Odisha' => ['Bhubaneswar' => 2, 'Cuttack' => 3],
            'Kerala' => ['Kochi' => 2, 'Thiruvananthapuram' => 2, 'Kozhikode' => 3],
            'Assam' => ['Guwahati' => 2],
            'Himachal Pradesh' => ['Shimla' => 3, 'Manali' => 4],
            'Jammu & Kashmir' => ['Srinagar' => 3, 'Jammu' => 3],
            'Goa' => ['Panaji' => 3],
        ];
        $hi = ['Lucknow' => 'लखनऊ', 'Varanasi' => 'वाराणसी', 'Prayagraj' => 'प्रयागराज', 'Kanpur' => 'कानपुर', 'Agra' => 'आगरा', 'Patna' => 'पटना', 'Gorakhpur' => 'गोरखपुर', 'Ayodhya' => 'अयोध्या',
            'Indore' => 'इंदौर', 'Bhopal' => 'भोपाल', 'Jaipur' => 'जयपुर', 'Mumbai' => 'मुंबई', 'New Delhi' => 'नई दिल्ली', 'Kolkata' => 'कोलकाता', 'Uttar Pradesh' => 'उत्तर प्रदेश', 'Bihar' => 'बिहार'];
        $featured = ['Lucknow', 'Varanasi', 'Prayagraj', 'Patna', 'Indore', 'Jaipur', 'Mumbai', 'New Delhi', 'Bengaluru', 'Kanpur'];
        foreach ($data as $state => $cities) {
            $s = Location::firstOrCreate(['parent_id' => null, 'slug' => Str::slug($state)], ['type' => 'state', 'name' => $state, 'name_hi' => $hi[$state] ?? null, 'is_approved' => true]);
            foreach ($cities as $city => $tier) {
                Location::firstOrCreate(['parent_id' => $s->id, 'slug' => Str::slug($city)], ['type' => 'city', 'name' => $city, 'name_hi' => $hi[$city] ?? null, 'tier' => $tier,
                    'is_approved' => true, 'is_featured' => in_array($city, $featured, true)]);
            }
        }
    }

    private function categories(): void
    {
        $cats = [
            ['Food', 'खाना', 'fa-utensils', 'pop'], ['Fashion', 'फैशन', 'fa-shirt', 'accent'], ['Beauty', 'ब्यूटी', 'fa-wand-magic-sparkles', 'pop'], ['Fitness', 'फिटनेस', 'fa-dumbbell', 'brand'],
            ['Tech', 'टेक', 'fa-mobile-screen', 'info'], ['Travel', 'ट्रैवल', 'fa-plane', 'info'], ['Comedy', 'कॉमेडी', 'fa-face-laugh-squint', 'accent'], ['Education', 'शिक्षा', 'fa-graduation-cap', 'brand'],
            ['Lifestyle', 'लाइफस्टाइल', 'fa-mug-hot', 'accent'], ['Parenting', 'पेरेंटिंग', 'fa-baby', 'pop'], ['Finance', 'फाइनेंस', 'fa-indian-rupee-sign', 'brand'], ['Gaming', 'गेमिंग', 'fa-gamepad', 'info'],
            ['Music', 'संगीत', 'fa-music', 'accent'], ['Dance', 'डांस', 'fa-person-running', 'pop'], ['Automobile', 'ऑटो', 'fa-motorcycle', 'info'], ['Health', 'हेल्थ', 'fa-heart-pulse', 'brand'],
            ['Home & Decor', 'घर सजावट', 'fa-couch', 'accent'], ['Photography', 'फोटोग्राफी', 'fa-camera', 'info'], ['Devotional', 'भक्ति', 'fa-om', 'accent'], ['Agriculture', 'खेती', 'fa-seedling', 'brand'],
        ];
        foreach ($cats as $i => [$name, $hi, $icon, $accent]) {
            Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'name_hi' => $hi, 'icon' => $icon, 'accent' => $accent, 'sort' => $i, 'is_active' => true, 'is_featured' => $i < 8]);
        }
    }

    private function ads(): void
    {
        $slots = [
            ['home_banner', 'Homepage banner', 'home_banner', '1200×300', 'fixed_day', 49900, 3],
            ['directory_top', 'Directory top', 'directory_top', '1200×200', 'fixed_day', 29900, 2],
            ['directory_inline', 'Directory (between cards)', 'directory_inline', 'Card size', 'fixed_day', 19900, 4],
            ['profile_sidebar', 'Creator profile', 'profile_sidebar', '600×500', 'fixed_day', 9900, 3],
            ['blog_inline', 'Blog article', 'blog_inline', '1200×300', 'fixed_day', 9900, 3],
            ['dashboard_card', 'Dashboard card', 'dashboard_card', '600×300', 'fixed_day', 14900, 2],
            ['featured_creator', 'Featured creator boost', 'featured_creator', 'Creator card', 'fixed_day', 9900, 6],
        ];
        foreach ($slots as $i => [$key, $name, $placement, $size, $model, $price, $max]) {
            AdSlot::firstOrCreate(['key' => $key], ['name' => $name, 'placement' => $placement, 'size_hint' => $size, 'pricing_model' => $model, 'price' => $price, 'max_active' => $max, 'is_active' => true, 'sort' => $i]);
        }
        $pk = [
            ['blog-basic', ['en' => 'Sponsored article'], ['en' => 'One article on the Kuyoto blog with 1 do-follow-free sponsored link.'], 299900, 1, 800, 7],
            ['blog-plus', ['en' => 'Sponsored article + social'], ['en' => 'Article with 2 links, shared on Kuyoto social.'], 599900, 2, 1200, 7],
        ];
        foreach ($pk as [$slug, $name, $desc, $price, $links, $words, $days]) {
            SponsoredPostPackage::firstOrCreate(['slug' => $slug], ['name' => $name, 'description' => $desc, 'price' => $price, 'links' => $links, 'word_limit' => $words,
                'turnaround_days' => $days, 'link_rel' => 'sponsored', 'requires_approval' => true, 'audience' => 'all', 'is_active' => true]);
        }
        \App\Support\IndiaCities::backfill();
    }
}
