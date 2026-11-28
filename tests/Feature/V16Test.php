<?php

namespace Tests\Feature;

use App\Domain\Geo\Geo;
use App\Domain\Pricing\FairPrice;
use App\Domain\Security\BookingRisk;
use App\Domain\Security\Shield;
use App\Domain\Settings\Integrations;
use App\Domain\Settings\Settings;
use App\Domain\Settings\SystemUpdater;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\Influencer;
use App\Models\Location;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** v1.6: cities & location, venue capture, fair price, fake-booking protection, firewall, CMS integrations, languages, updater, testers. */
class V16Test extends TestCase
{
    use RefreshDatabase;

    private User $brand;

    private Influencer $creator;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->brand = User::where('email', 'chai@demo.kuyoto.test')->firstOrFail();
        $this->brand->forceFill(['created_at' => now()->subMonths(2), 'phone' => '9811111111', 'phone_verified_at' => now()])->save();
        $this->creator = Influencer::where('username', 'aarav.eats')->firstOrFail();
        $this->admin = Admin::forceCreate(['name' => 'A', 'email' => 'a16@test.local', 'password' => 'Smoke-Test-123!', 'is_super' => true, 'status' => 'active', 'two_factor_confirmed_at' => now()]);
    }

    private function as(object $who): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($who, $who instanceof Influencer ? 'influencer' : 'web');
    }

    private function asAdmin(): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($this->admin, 'admin')->withSession(['admin_2fa' => true, 'admin_seen' => now()->timestamp]);
    }

    private function set(string $key, mixed $v): void
    {
        app(Settings::class)->set($key, $v);
    }

    private function bookPayload(array $extra = []): array
    {
        $base = ['creator' => $this->creator->public_id, 'rate_card_id' => $this->creator->rateCards()->value('id'), 'brief' => 'One reel for our cafe opening this weekend, show the new menu.'];

        return array_merge($base, $extra);
    }

    // ---------- Cities & location ----------

    public function test_locate_returns_nearby_creators_with_distance(): void
    {
        $res = $this->postJson('/geo/locate', ['lat' => 25.3176, 'lng' => 82.9739])->assertOk()->json();
        $this->assertSame('varanasi', $res['city']['slug']);
        $this->assertTrue($res['city']['live']);
        $this->assertNotEmpty($res['creators']);
        $this->assertArrayHasKey('km', $res['creators'][0]);
    }

    public function test_cities_that_are_not_live_show_voting_and_block_bookings(): void
    {
        $city = Location::findOrFail($this->creator->city_id);
        $city->forceFill(['is_live' => false])->save();
        app(Geo::class)->flush();
        $this->set('geo.only_live_cities', true);

        $this->as($this->brand)->post('/app/bookings', $this->bookPayload())->assertSessionHasErrors();
        $this->assertSame(0, Booking::where('influencer_id', $this->creator->id)->count());

        $this->postJson('/cities/vote', ['location_id' => $city->id])->assertOk();
        $this->postJson('/cities/vote', ['location_id' => $city->id])->assertOk(); // same voter → counted once
        $this->assertSame(1, (int) $city->fresh()->votes_count);
    }

    public function test_venue_address_is_hidden_from_creator_until_paid(): void
    {
        $this->as($this->brand)->post('/app/bookings', $this->bookPayload(['venue_type' => 'onsite', 'venue_address' => 'Shop 4, Lanka, Varanasi', 'venue_lat' => 25.28, 'venue_lng' => 82.99, 'venue_accuracy_m' => 20]))->assertSessionHasNoErrors();
        $b = Booking::latest('id')->firstOrFail();
        $this->assertSame('onsite', $b->venue_type);
        $this->assertEquals(25.28, (float) $b->venue_lat);
        $venue = $this->venue($b);
        $this->assertStringNotContainsString('Shop 4', json_encode($venue));
        $b->forceFill(['paid_at' => now(), 'state' => 'in_progress'])->save();
        $venue = $this->venue($b->fresh());
        $this->assertStringContainsString('Shop 4', json_encode($venue));
    }

    private function venue(Booking $b): mixed
    {
        $m = new \ReflectionMethod(\App\Domain\Booking\BookingPresenter::class, 'venue');
        $m->setAccessible(true);

        return $m->invoke(app(\App\Domain\Booking\BookingPresenter::class), $b, 'creator');
    }

    // ---------- Fair price ----------

    public function test_fair_price_scales_with_followers_and_first_booking_offer(): void
    {
        $this->set('pricing.first_booking_percent', 10);
        $fp = app(FairPrice::class);
        $small = (clone $this->creator)->forceFill(['followers_count' => 5000]);
        $big = (clone $this->creator)->forceFill(['followers_count' => 200000]);
        $a = $fp->range($small, 'reel');
        $b = $fp->range($big, 'reel');
        $this->assertGreaterThan($a['mid'], $b['mid']);
        $this->assertLessThan($a['mid'], $a['low']);
        $this->assertSame(10, $fp->firstBookingOffer($this->brand)['percent']);
        $this->assertSame(10000, $fp->firstBookingDiscount($this->brand, 100000));
        $this->as($this->creator)->getJson('/creator/rates/suggest/reel')->assertOk()->assertJsonStructure(['low', 'mid', 'high', 'note']);
    }

    // ---------- Fake bookings ----------

    public function test_risky_brand_request_is_held_and_hidden_from_creator_until_admin_releases(): void
    {
        $fresh = User::forceCreate(['name' => 'X', 'business_name' => 'X', 'email' => 'x@mailinator.com', 'password' => 'secret123', 'status' => 'active', 'referral_code' => 'XRISK001',
            'phone' => '9822222222', 'phone_verified_at' => now(), 'email_verified_at' => now()]);
        $res = $this->as($fresh)->post('/app/bookings', $this->bookPayload(['brief' => 'call me on whatsapp 9876543210 for the shoot details please']));
        $b = Booking::where('user_id', $fresh->id)->first();
        if ($b) {
            $this->assertNotNull($b->held_for_review_at);
            $this->assertGreaterThanOrEqual(55, $b->risk_score);
            $page = $this->as($this->creator)->get('/creator/bookings')->assertOk()->viewData('page');
            $this->assertStringNotContainsString($b->public_id, json_encode($page['props']));
            $this->asAdmin()->post(route('admin.security.review', $b->public_id), ['approve' => true])->assertSessionHasNoErrors();
            $this->assertNull($b->fresh()->held_for_review_at);
        } else {
            $this->assertTrue(true); // blocked outright (score ≥ block) is also acceptable
        }
        $this->assertDatabaseHas('security_events', ['type' => $b ? 'booking_held' : 'booking_blocked']);
    }

    public function test_open_request_limit_and_trusted_testers(): void
    {
        $this->set('security.max_open_requests', 2);
        $rates = $this->creator->rateCards()->pluck('id');
        $this->as($this->brand)->post('/app/bookings', $this->bookPayload(['rate_card_id' => $rates[0]]))->assertSessionHasNoErrors();
        $this->as($this->brand)->post('/app/bookings', $this->bookPayload(['rate_card_id' => $rates[1]]))->assertSessionHasNoErrors();
        $this->as($this->brand)->post('/app/bookings', $this->bookPayload(['rate_card_id' => $rates[2]]))->assertSessionHasErrors('risk');

        $this->brand->forceFill(['is_trusted' => true])->save();
        $this->as($this->brand->fresh())->post('/app/bookings', $this->bookPayload(['rate_card_id' => $rates[2]]))->assertSessionHasNoErrors();
    }

    public function test_disposable_email_cannot_sign_up(): void
    {
        $this->post('/register', ['name' => 'Fake', 'business_name' => 'Fake Biz', 'email' => 'fake@mailinator.com', 'password' => 'secret123', 'terms' => true, 'brand_type' => 'restaurant', 'city_id' => Location::where('slug', 'varanasi')->value('id')])
            ->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'fake@mailinator.com']);
    }

    public function test_duplicate_email_or_phone_gives_a_message_not_a_crash(): void
    {
        $city = Location::where('slug', 'varanasi')->value('id');
        $this->creator->forceFill(['phone' => '9876500099'])->save();
        $base = ['name' => 'Dup', 'password' => 'secret123', 'terms' => true, 'city_id' => $city, 'category_id' => \App\Models\Category::value('id'), 'username' => 'dup.user'];
        $this->post('/creator/register', $base + ['email' => $this->creator->email])->assertSessionHasErrors('email');
        $this->post('/creator/register', $base + ['email' => 'new.dup@example.com', 'phone' => '9876500099'])->assertSessionHasErrors('phone');
        $this->post('/register', ['name' => 'B', 'business_name' => 'B', 'brand_type' => 'restaurant', 'password' => 'secret123', 'terms' => true, 'city_id' => $city, 'email' => $this->brand->email])->assertSessionHasErrors('email');
    }

    public function test_risk_engine_scores_signals(): void
    {
        $fresh = User::forceCreate(['name' => 'Y', 'email' => 'y@yopmail.com', 'password' => 'secret123', 'status' => 'active', 'referral_code' => 'YRISK001']);
        $r = app(BookingRisk::class)->assess($fresh, $this->creator, 'ok');
        $this->assertContains('new_account_1h', $r['reasons']);
        $this->assertContains('phone_unverified', $r['reasons']);
        $this->assertNotSame('allow', $r['action']);
    }

    // ---------- Firewall ----------

    public function test_firewall_blocks_attacks_and_bans_repeat_offenders(): void
    {
        config(['kuyoto.shield_in_tests' => true]);
        Cache::flush();
        $this->get('/?q='.urlencode("1' UNION SELECT password FROM admins--"))->assertStatus(403);
        $this->get('/.env')->assertStatus(403);
        $this->get('/', ['User-Agent' => 'sqlmap/1.7'])->assertStatus(403);
        for ($i = 0; $i < 5; $i++) {
            $this->get('/wp-admin/install.php');
        }
        $this->get('/')->assertStatus(403); // now banned
        $this->assertArrayHasKey('127.0.0.1', app(Shield::class)->bannedList());
        app(Shield::class)->unban('127.0.0.1');
        $this->get('/')->assertOk();
        $this->assertTrue(DB::table('security_events')->where('type', 'sqli')->exists());
    }

    public function test_admin_security_page_and_manual_ban(): void
    {
        $this->asAdmin()->get(route('admin.security'))->assertOk();
        $this->asAdmin()->post(route('admin.security.ban'), ['ip' => '203.0.113.9', 'minutes' => 60])->assertSessionHasNoErrors();
        $this->assertArrayHasKey('203.0.113.9', app(Shield::class)->bannedList());
        $this->asAdmin()->post(route('admin.security.ban'), ['ip' => '203.0.113.9', 'unban' => true]);
        $this->assertArrayNotHasKey('203.0.113.9', app(Shield::class)->bannedList());
    }

    // ---------- CMS: integrations, languages, updates ----------

    public function test_integration_keys_are_saved_encrypted_and_applied_to_config(): void
    {
        Integrations::save('smtp', ['int.smtp_host' => 'smtp.zoho.in', 'int.smtp_port' => '587', 'int.smtp_pass' => 'super-secret']);
        $row = Setting::where('group', 'int')->where('key', 'smtp_pass')->firstOrFail();
        $this->assertStringNotContainsString('super-secret', (string) $row->value);
        $this->assertSame('super-secret', Crypt::decryptString((string) $row->value));
        Integrations::save('smtp', ['int.smtp_pass' => '']); // blank keeps the old secret
        Integrations::apply();
        $this->assertSame('smtp.zoho.in', config('mail.mailers.smtp.host'));
        $this->assertSame('super-secret', config('mail.mailers.smtp.password'));
        $this->asAdmin()->get(route('admin.integrations'))->assertOk()->assertDontSee('super-secret');
    }

    public function test_owner_can_add_a_language_from_cms(): void
    {
        $this->asAdmin()->post(route('admin.translations.languages.add'), ['code' => 'mr', 'name' => 'Marathi', 'native' => 'मराठी'])->assertSessionHasNoErrors();
        $this->refreshApplication();
        $this->assertArrayHasKey('mr', config('kuyoto.locales'));
    }

    public function test_updater_refuses_zip_without_manifest(): void
    {
        $zip = tempnam(sys_get_temp_dir(), 'u').'.zip';
        $z = new \ZipArchive;
        $z->open($zip, \ZipArchive::CREATE);
        $z->addFromString('app/Evil.php', '<?php');
        $z->close();
        $this->expectException(\RuntimeException::class);
        app(SystemUpdater::class)->inspect($zip);
    }

    // ---------- Testers & scale ----------

    public function test_test_accounts_command_creates_unrestricted_accounts(): void
    {
        $this->artisan('kuyoto:test-accounts')->assertSuccessful();
        $b = User::where('email', 'brand@test.kuyoto.in')->firstOrFail();
        $c = Influencer::where('email', 'creator@test.kuyoto.in')->firstOrFail();
        $this->assertTrue($b->is_trusted);
        $this->assertNotNull($b->phone_verified_at);
        $this->assertTrue($c->is_verified);
        $this->assertSame('brand-agency', app(\App\Domain\Settings\Entitlements::class)->planSlug($b));
        $this->assertTrue(app(Geo::class)->isLive($c->city_id));
        $this->post('/login', ['email' => 'brand@test.kuyoto.in', 'password' => 'Test@12345'])->assertRedirect();
    }

    public function test_view_counters_are_batched(): void
    {
        $before = (int) $this->creator->fresh()->profile_views;
        \App\Support\Counters::add('influencers', 'profile_views', [$this->creator->id]);
        \App\Support\Counters::add('influencers', 'profile_views', [$this->creator->id]);
        $this->assertSame($before, (int) $this->creator->fresh()->profile_views);
        \App\Support\Counters::flush();
        $this->assertSame($before + 2, (int) $this->creator->fresh()->profile_views);
    }
}
