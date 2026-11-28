<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Influencer;
use App\Models\Location;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Verification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * php artisan kuyoto:test-accounts
 * Creates (or resets) fully verified, unrestricted test accounts: 2 brands + 2 creators.
 * Pro plans, all verifications approved, "trusted" (no fake-booking limits), in a live city.
 */
class TestAccounts extends Command
{
    protected $signature = 'kuyoto:test-accounts {--password=Test@12345 : Password for all test accounts} {--city=varanasi : City slug}';

    protected $description = 'Create unrestricted brand + creator test accounts';

    public const BRANDS = [['Test Brand Cafe', 'brand@test.kuyoto.in', '9000000001', 'restaurant'], ['Test Brand Salon', 'brand2@test.kuyoto.in', '9000000002', 'local_business']];

    public const CREATORS = [['Test Creator Riya', 'creator@test.kuyoto.in', '9000000011', 'testriya', 'food', 25000], ['Test Creator Aman', 'creator2@test.kuyoto.in', '9000000012', 'testaman', 'lifestyle', 60000]];

    public function handle(): int
    {
        $pw = (string) $this->option('password');
        $city = Location::where('slug', $this->option('city'))->first() ?? Location::whereIn('type', ['city', 'town'])->first();
        if ($city && ! $city->is_live) {
            $city->forceFill(['is_live' => true])->save();
            app(\App\Domain\Geo\Geo::class)->flush();
        }
        $ll = $city?->lat ? [(float) $city->lat, (float) $city->lng] : (\App\Support\IndiaCities::COORDS[$city?->name] ?? [25.3176, 82.9739]);
        $rows = [];

        foreach (self::BRANDS as [$biz, $email, $phone, $type]) {
            $u = User::withTrashed()->firstOrNew(['email' => $email]);
            $u->forceFill(['name' => $biz.' Owner', 'business_name' => $biz, 'brand_type' => $type, 'password' => $pw, 'phone' => $phone,
                'email_verified_at' => now(), 'phone_verified_at' => now(), 'city_id' => $city?->id, 'status' => 'active', 'deleted_at' => null,
                'is_trusted' => true, 'referral_code' => $u->referral_code ?: strtoupper(Str::random(8)), 'created_at' => $u->created_at ?? now()->subMonths(3)])->save();
            $this->verify($u, ['email', 'phone', 'gst', 'kyc', 'bank']);
            $this->plan($u, 'brand-agency', 'brand');
            $rows[] = ['Brand', $email, $phone, $pw];
        }

        foreach (self::CREATORS as $i => [$name, $email, $phone, $username, $cat, $followers]) {
            $c = Influencer::withTrashed()->firstOrNew(['email' => $email]);
            $c->forceFill(['name' => $name, 'username' => $c->username ?: $username, 'password' => $pw, 'phone' => $phone,
                'email_verified_at' => now(), 'phone_verified_at' => now(), 'city_id' => $city?->id, 'status' => 'active', 'deleted_at' => null,
                'face_photo_path' => $c->face_photo_path ?: 'images/placeholders/face-'.($i + 1).'.svg',
                'bio' => 'Test creator account for checking Kuyoto end-to-end. Food, cafes and local brands.', 'languages' => 'Hindi, English',
                'followers_count' => $followers, 'avg_engagement' => 4.2, 'starting_rate' => 100000, 'is_verified' => true, 'verified_at' => now(),
                'profile_strength' => 100, 'trust_score' => 90, 'is_trusted' => true, 'geo_lat' => $ll[0], 'geo_lng' => $ll[1], 'vacation_mode' => false,
                'referral_code' => $c->referral_code ?: strtoupper(Str::random(8)), 'created_at' => $c->created_at ?? now()->subMonths(3)])->save();
            if ($catM = Category::where('slug', $cat)->first()) {
                $c->categories()->syncWithoutDetaching([$catM->id => ['is_primary' => true]]);
            }
            if (! $c->socialAccounts()->exists()) {
                $c->socialAccounts()->create(['platform' => 'instagram', 'handle' => $c->username, 'url' => 'https://instagram.com/'.$c->username, 'followers_count' => $followers, 'engagement_rate' => 4.2]);
            }
            if (! $c->rateCards()->exists()) {
                foreach ([['reel', 'Instagram Reel', 100000, 3], ['story', 'Story (3 frames)', 50000, 1], ['visit', 'Visit + reel', 180000, 5]] as [$d, $t, $rate, $days]) {
                    $c->rateCards()->create(['deliverable' => $d, 'title' => $t, 'rate' => $rate, 'delivery_days' => $days, 'revisions' => 1, 'usage_rights_days' => 30, 'is_active' => true]);
                }
            }
            $this->verify($c, ['email', 'phone', 'kyc', 'social', 'bank', 'face']);
            $this->plan($c, 'creator-pro', 'creator');
            $rows[] = ['Creator', $email, $phone, $pw];
        }
        Cache::flush();

        $this->table(['Type', 'Email', 'Phone', 'Password'], $rows);
        $this->info('City: '.($city?->name ?? '-').' (live). All accounts: verified, top plan, trusted (no booking limits).');

        return self::SUCCESS;
    }

    private function verify(object $who, array $types): void
    {
        foreach ($types as $type) {
            Verification::updateOrCreate(['verifiable_type' => $who->getMorphClass(), 'verifiable_id' => $who->getKey(), 'type' => $type],
                ['status' => 'approved', 'reviewed_at' => now(), 'note' => 'Test account', 'data' => $type === 'kyc' ? ['pan_last4' => '1234F'] : null]);
        }
    }

    private function plan(object $who, string $slug, string $audience): void
    {
        $plan = Plan::where('slug', $slug)->first() ?? Plan::where('audience', $audience)->orderByDesc('price')->first();
        if (! $plan) {
            return;
        }
        Subscription::updateOrCreate(['subscriber_type' => $who->getMorphClass(), 'subscriber_id' => $who->getKey()],
            ['plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now(), 'ends_at' => now()->addYears(5)]);
    }
}
