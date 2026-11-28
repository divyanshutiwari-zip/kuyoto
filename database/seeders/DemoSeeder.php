<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Influencer;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * LOCAL DEMO DATA ONLY — fake creators and brands so the site isn't empty while testing.
 * DatabaseSeeder runs this only when APP_ENV=local. Password for every demo account: "password".
 */
class DemoSeeder extends Seeder
{
    /** Tests flip this on to get demo creators/brands in the test DB. */
    public static bool $force = false;

    public function run(): void
    {
        if (! self::$force && ! app()->environment('local')) {
            $this->command?->warn('DemoSeeder skipped (not local).');

            return;
        }
        $creators = [
            ['Aarav Mishra', 'aarav.eats', 'varanasi', 'food', 48000, 120000],
            ['Ananya Singh', 'ananya.styles', 'lucknow', 'fashion', 92000, 250000],
            ['Kabir Yadav', 'kabir.fit', 'prayagraj', 'fitness', 31000, 90000],
            ['Ishita Verma', 'ishita.glow', 'kanpur', 'beauty', 67000, 180000],
            ['Rohan Gupta', 'rohan.techbhai', 'patna', 'tech', 154000, 400000],
            ['Meera Joshi', 'meera.travels', 'jaipur', 'travel', 76000, 220000],
            ['Arjun Patel', 'arjun.lolz', 'indore', 'comedy', 210000, 500000],
            ['Sana Khan', 'sana.bakes', 'bhopal', 'food', 22000, 60000],
            ['Vivek Tiwari', 'vivek.padhai', 'gorakhpur', 'education', 58000, 150000],
            ['Priya Nair', 'priya.home', 'kochi', 'home-decor', 39000, 110000],
            ['Dev Chauhan', 'dev.rides', 'dehradun', 'automobile', 45000, 130000],
            ['Neha Pandey', 'neha.mom', 'ayodhya', 'parenting', 18000, 50000],
        ];
        foreach ($creators as $i => [$name, $user, $city, $cat, $followers, $rate]) {
            if (Influencer::where('username', $user)->exists()) {
                continue;
            }
            $loc = Location::where('slug', $city)->whereIn('type', ['city', 'town'])->first();
            $c = Influencer::create(['name' => $name, 'username' => $user, 'email' => $user.'@demo.kuyoto.test', 'password' => 'password',
                'email_verified_at' => now(), 'face_photo_path' => 'images/placeholders/face-'.($i + 1).'.svg', 'city_id' => $loc?->id,
                'bio' => 'Demo creator from '.($loc?->name ?? 'India').'. Local collabs, honest reviews.', 'languages' => 'Hindi, English',
                'followers_count' => $followers, 'avg_engagement' => round(2 + ($i % 5) * 0.8, 2), 'starting_rate' => $rate, 'rating' => round(4.2 + ($i % 8) / 10, 2),
                'reviews_count' => 3 + $i, 'response_minutes' => 30 + $i * 10, 'completion_rate' => 92 + ($i % 8), 'profile_strength' => 80, 'trust_score' => 70 + $i,
                'is_verified' => $i % 3 === 0, 'verified_at' => $i % 3 === 0 ? now() : null, 'is_featured' => $i < 4, 'status' => 'active',
                'referral_code' => strtoupper(Str::random(8))]);
            if ($catM = Category::where('slug', $cat)->first()) {
                $c->categories()->attach($catM->id, ['is_primary' => true]);
            }
            $c->socialAccounts()->create(['platform' => 'instagram', 'handle' => $user, 'url' => 'https://instagram.com/'.$user, 'followers_count' => $followers, 'engagement_rate' => $c->avg_engagement]);
            foreach ([['reel', 'Instagram Reel', $rate, 3], ['story', 'Story (3 frames)', (int) round($rate * 0.4 / 100) * 100, 1], ['visit', 'Store visit + reel', (int) round($rate * 1.8 / 100) * 100, 5]] as [$d, $t, $r, $days]) {
                $c->rateCards()->create(['deliverable' => $d, 'title' => $t, 'rate' => max(50000, $r), 'delivery_days' => $days, 'revisions' => 1, 'usage_rights_days' => 30, 'is_active' => true]);
            }
        }
        foreach ([['Chai Adda', 'chai@demo.kuyoto.test', 'restaurant', 'varanasi'], ['Glow Salon', 'glow@demo.kuyoto.test', 'local_business', 'lucknow']] as [$biz, $email, $type, $city]) {
            User::firstOrCreate(['email' => $email], ['name' => $biz.' Owner', 'business_name' => $biz, 'brand_type' => $type, 'password' => 'password', 'email_verified_at' => now(),
                'city_id' => Location::where('slug', $city)->value('id'), 'status' => 'active', 'referral_code' => strtoupper(Str::random(8))]);
        }
        $this->addons();
        Location::query()->update(['creators_count' => 0]);
        foreach (Influencer::whereNotNull('city_id')->selectRaw('city_id, count(*) as n')->groupBy('city_id')->get() as $row) {
            Location::whereKey($row->city_id)->update(['creators_count' => $row->n]);
        }
        foreach (Category::all() as $cat) {
            $cat->update(['creators_count' => \DB::table('category_influencer')->where('category_id', $cat->id)->count()]);
        }
    }

    /** Sample data so the add-on screens are not empty on a fresh local install. */
    private function addons(): void
    {
        $aarav = Influencer::where('username', 'aarav.eats')->first();
        $sana = Influencer::where('username', 'sana.bakes')->first();
        if (! $aarav || \App\Models\Event::exists()) {
            return;
        }
        foreach ([['Creator meetup — Varanasi', 'varanasi', 'Assi Ghat Café', 12, 0, 60, 'all', 'Meet local creators and café owners over chai. Bring your phone, we shoot a reel together.'],
            ['Reels workshop for shop owners', 'lucknow', 'Hazratganj Co-work', 25, 29900, 40, 'brand', 'Two hours, hands-on: plan, shoot and post a reel that brings walk-ins.']] as [$title, $city, $venue, $days, $price, $cap, $aud, $desc]) {
            \App\Models\Event::create(['slug' => Str::slug($title), 'title' => $title, 'city_id' => Location::where('slug', $city)->value('id'), 'venue' => $venue, 'starts_at' => now()->addDays($days)->setTime(17, 0),
                'ends_at' => now()->addDays($days)->setTime(19, 0), 'price' => $price, 'capacity' => $cap, 'description' => $desc, 'audience' => $aud, 'is_published' => true]);
        }
        foreach ([['Book me on Kuyoto', url('/@aarav.eats'), 'bolt'], ['My food vlogs', 'https://youtube.com/@aarav.eats', 'youtube'], ['Best chai spots (blog)', 'https://example.com/chai', 'mug-hot']] as $i => [$label, $url, $icon]) {
            \App\Models\CreatorLink::create(['influencer_id' => $aarav->id, 'label' => $label, 'url' => $url, 'icon' => $icon, 'sort' => $i, 'is_active' => true]);
        }
        if ($sana) {
            $squad = \App\Models\Squad::create(['slug' => 'foodie-duo', 'influencer_id' => $aarav->id, 'name' => 'Foodie Duo', 'description' => 'Two food creators, one launch. A reel from each plus a joint story.', 'price' => 250000, 'is_active' => true]);
            $squad->members()->create(['influencer_id' => $aarav->id, 'share_percent' => 60, 'status' => 'accepted']);
            $squad->members()->create(['influencer_id' => $sana->id, 'share_percent' => 40, 'status' => 'accepted']);
        }
        \App\Models\ReferralContest::create(['name' => 'Launch month challenge', 'audience' => 'creator', 'starts_at' => now()->subDays(2), 'ends_at' => now()->addDays(28), 'prizes' => ['₹5,000', '₹2,000', '₹1,000'], 'is_active' => true]);
    }
}
