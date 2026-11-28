<?php

namespace Database\Seeders;

use App\Models\Influencer;
use App\Models\ShowcaseItem;
use Illuminate\Database\Seeder;

/** Local demo only: sample "Our work" items so the homepage, /work and login show the new sections. Replace from Superadmin → Our work. */
class DemoShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! DemoSeeder::$force && ! app()->environment('local')) {
            return;
        }
        if (ShowcaseItem::exists()) {
            return;
        }
        $brands = [['sharma-sweets', 'Sharma Sweets'], ['chai-adda', 'Chai Adda'], ['glow-salon', 'GLOW salon'], ['fitzone', 'FITZONE'], ['kashi-kulfi', 'Kashi Kulfi'], ['urban-threads', 'urban threads'], ['bake-house', 'Bake House'], ['pathshala', 'Pathshala Classes']];
        foreach ($brands as $i => [$slug, $name]) {
            ShowcaseItem::create(['type' => 'brand', 'brand_name' => $name, 'brand_logo' => "images/demo/brands/$slug.svg", 'sort' => $i * 10, 'places' => array_keys(ShowcaseItem::PLACES)]);
        }
        $c = Influencer::where('status', 'active')->limit(6)->get();
        $reels = [['Sharma Sweets', 'Diwali mithai box reel', '48K', 'views', 'Food'], ['Chai Adda', 'Opening-day reel for a 6-table café', '3.1×', 'walk-ins', 'Food'], ['GLOW salon', 'Bridal makeover before / after', '22K', 'views', 'Beauty'],
            ['FITZONE', '30-day transformation story', '61', 'new members', 'Fitness'], ['Kashi Kulfi', 'Ghat-side kulfi taste test', '95K', 'views', 'Food']];
        foreach ($reels as $i => [$b, $title, $v, $l, $cat]) {
            ShowcaseItem::create(['type' => 'reel', 'title' => $title, 'brand_name' => $b, 'brand_logo' => 'images/demo/brands/'.\Illuminate\Support\Str::slug($b).'.svg', 'influencer_id' => $c[$i % max(1, $c->count())]->id ?? null,
                'city' => 'Varanasi', 'category' => $cat, 'cover' => 'images/placeholders/face-'.($i + 1).'.svg', 'metrics' => [['value' => $v, 'label' => $l]], 'is_featured' => $i < 2, 'sort' => $i * 10, 'places' => array_keys(ShowcaseItem::PLACES)]);
        }
        ShowcaseItem::create(['type' => 'case_study', 'title' => 'How a 6-table café filled up on opening week', 'brand_name' => 'Chai Adda', 'brand_logo' => 'images/demo/brands/chai-adda.svg', 'city' => 'Varanasi', 'category' => 'Food',
            'influencer_id' => $c[1]->id ?? null, 'cover' => 'images/placeholders/face-7.svg', 'metrics' => [['value' => '3.1×', 'label' => 'walk-ins'], ['value' => '₹1,224', 'label' => 'total spend'], ['value' => '41K', 'label' => 'reel views']],
            'body' => '<h2>The business</h2><p>A new 6-table café near the ghats with no Instagram following.</p><h2>What we planned</h2><p>One food creator from the same neighbourhood, one reel on opening day, an offer for the first 50 customers.</p><h2>What happened</h2><p>The reel crossed 41K views in three days and the café saw three times its expected walk-ins in the first week.</p>',
            'quote' => 'We booked one local creator and the whole lane knew about us by Sunday.', 'person_name' => 'Rohit Gupta', 'person_role' => 'Owner, Chai Adda', 'is_featured' => true, 'places' => array_keys(ShowcaseItem::PLACES), 'done_on' => now()->subMonth()]);
        ShowcaseItem::create(['type' => 'case_study', 'title' => 'Bridal season bookings from one before / after reel', 'brand_name' => 'GLOW salon', 'brand_logo' => 'images/demo/brands/glow-salon.svg', 'city' => 'Varanasi', 'category' => 'Beauty',
            'cover' => 'images/placeholders/face-8.svg', 'metrics' => [['value' => '27', 'label' => 'bridal enquiries'], ['value' => '22K', 'label' => 'views']], 'places' => array_keys(ShowcaseItem::PLACES), 'done_on' => now()->subMonths(2)]);
        $reviews = [['Booking took two minutes and I paid only after the reel was approved. Exactly what a small shop needs.', 'Neha Sharma', 'Owner, Sharma Sweets', 'Sharma Sweets', 5],
            ['The creator came to our gym, shot in one hour and the reel brought 61 new members in a month.', 'Arjun Singh', 'Founder, FITZONE', 'FITZONE', 5],
            ['I get bookings from shops in my own city now — and the payout reaches my UPI on time.', 'Priya Verma', 'Food creator', null, 5]];
        foreach ($reviews as $i => [$q, $n, $role, $b, $rt]) {
            ShowcaseItem::create(['type' => 'review', 'quote' => $q, 'person_name' => $n, 'person_role' => $role, 'brand_name' => $b, 'brand_logo' => $b ? 'images/demo/brands/'.\Illuminate\Support\Str::slug($b).'.svg' : null, 'rating' => $rt, 'city' => 'Varanasi',
                'is_featured' => $i === 0, 'sort' => $i * 10, 'places' => array_keys(ShowcaseItem::PLACES)]);
        }
    }
}
