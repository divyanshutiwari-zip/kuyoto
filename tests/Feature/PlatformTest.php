<?php

namespace Tests\Feature;

use App\Domain\Growth\Perks;
use App\Domain\Growth\SocialStats;
use App\Domain\Notify\Push;
use App\Models\Admin;
use App\Models\ApiToken;
use App\Models\Booking;
use App\Models\DeviceToken;
use App\Models\Influencer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** v1.2 platform add-ons: help bot, WhatsApp replies, follower sync, instant KYC, app push, languages, PWA. */
class PlatformTest extends TestCase
{
    use RefreshDatabase;

    protected User $brand;

    protected Influencer $creator;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->brand = User::where('email', 'chai@demo.kuyoto.test')->firstOrFail();
        $this->brand->forceFill(['phone' => '9876543210', 'phone_verified_at' => now()])->save();
        $this->creator = Influencer::where('username', 'aarav.eats')->firstOrFail();
        $this->creator->forceFill(['phone' => '9812345678', 'phone_verified_at' => now()])->save();
    }

    private function as(object $who): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($who, $who instanceof User ? 'web' : 'influencer');
    }

    private function flag(string $key, bool $on): void
    {
        app(\App\Domain\Settings\Settings::class)->set('features.'.$key, $on);
    }

    private function request(): Booking
    {
        $card = $this->creator->rateCards()->where('deliverable', 'reel')->firstOrFail();
        $this->as($this->brand)->post('/app/bookings', ['creator' => $this->creator->username, 'rate_card_id' => $card->id, 'brief' => 'Please make a fun reel about our kulhad chai.'])->assertSessionHasNoErrors();

        return Booking::latest('id')->firstOrFail();
    }

    private function wa(string $text, string $id, string $from = '919812345678')
    {
        $this->app['auth']->forgetGuards();

        return $this->postJson('/webhooks/whatsapp', ['entry' => [['changes' => [['value' => ['messages' => [['id' => $id, 'from' => $from, 'type' => 'text', 'text' => ['body' => $text]]]]]]]]]);
    }

    public function test_help_bot_answers_before_a_ticket(): void
    {
        $r = $this->as($this->creator)->postJson('/creator/support/ask', ['q' => 'paisa kab milega payout'])->assertOk()->json();
        $this->assertNotEmpty($r['answers'], 'A payout question should find a help article.');
        $this->assertArrayHasKey('excerpt', $r['answers'][0]);
        $this->as($this->brand)->postJson('/app/support/ask', ['q' => 'zzqx blorp'])->assertOk()->assertJson(['answers' => []]);
        $this->as($this->creator)->get('/creator/support')->assertOk()->assertInertia(fn ($p) => $p->where('bot', true));

        $this->flag('support_bot', false);
        $this->as($this->creator)->postJson('/creator/support/ask', ['q' => 'payout'])->assertNotFound();
        $this->as($this->creator)->get('/creator/support')->assertOk()->assertInertia(fn ($p) => $p->where('bot', false));
    }

    public function test_whatsapp_accept_and_reject(): void
    {
        $b = $this->request();
        $this->wa('ACCEPT', 'm0')->assertNotFound(); // switched off by default

        $this->flag('whatsapp_bot', true);
        config(['services.whatsapp.verify_token' => 'vt-test']);
        $this->get('/webhooks/whatsapp?hub_verify_token=vt-test&hub_challenge=4242')->assertOk()->assertSee('4242');
        $this->get('/webhooks/whatsapp?hub_verify_token=wrong&hub_challenge=1')->assertForbidden();

        $this->wa('accept', 'm1', '910000000000')->assertOk(); // unknown number: nothing happens
        $this->assertSame('requested', $b->fresh()->state);
        $this->wa('haan', 'm2')->assertOk();
        $this->assertSame('accepted', $b->fresh()->state);
        $this->wa('REJECT', 'm2')->assertOk(); // same message id re-delivered → ignored
        $this->assertSame('accepted', $b->fresh()->state);

        $b2 = $this->request();
        $b3 = $this->request();
        $this->wa('REJECT', 'm3')->assertOk(); // two waiting → must say which one
        $this->assertSame('requested', $b2->fresh()->state);
        $this->wa('REJECT '.$b3->public_id, 'm4')->assertOk();
        $this->assertSame('rejected', $b3->fresh()->state);
        $this->assertSame('requested', $b2->fresh()->state);

        // With an app secret, an unsigned call is refused and a signed one works.
        config(['services.whatsapp.app_secret' => 's3cret']);
        $this->wa('ACCEPT', 'm5')->assertForbidden();
        $body = json_encode(['entry' => [['changes' => [['value' => ['messages' => [['id' => 'm6', 'from' => '919812345678', 'type' => 'text', 'text' => ['body' => 'ACCEPT']]]]]]]]]);
        $this->call('POST', '/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 's3cret')], $body)->assertOk();
        $this->assertSame('accepted', $b2->fresh()->state);
    }

    public function test_follower_counts_sync_from_youtube(): void
    {
        $acc = $this->creator->socialAccounts()->updateOrCreate(['platform' => 'youtube'], ['handle' => 'aaraveats', 'url' => 'https://youtube.com/@aaraveats', 'followers_count' => 100]);
        $this->assertNull(app(SocialStats::class)->sync($acc), 'Without a key nothing changes.');
        $this->assertSame(100, (int) $acc->fresh()->followers_count);

        config(['services.youtube.key' => 'test-key']);
        Http::fake(['www.googleapis.com/*' => Http::response(['items' => [['statistics' => ['subscriberCount' => '54321']]]])]);
        $this->flag('social_stats', true);
        $this->artisan('kuyoto:social-sync')->assertSuccessful();
        $this->assertSame(54321, (int) $acc->fresh()->followers_count);
        $this->assertNotNull($acc->fresh()->last_synced_at);
        $this->assertSame((int) $this->creator->socialAccounts()->sum('followers_count'), (int) $this->creator->fresh()->followers_count);
        Http::assertSent(fn ($req) => str_contains($req->url(), 'forHandle=%40aaraveats') && str_contains($req->url(), 'key=test-key'));

        Http::fake(['www.googleapis.com/*' => Http::response(['error' => 'quota'], 403)]);
        $acc->forceFill(['last_synced_at' => null])->save();
        app(SocialStats::class)->syncAll();
        $this->assertSame(54321, (int) $acc->fresh()->followers_count, 'A failed call must not wipe the number.');
    }

    public function test_instant_kyc_provider_and_manual_fallback(): void
    {
        $send = fn (string $pan) => $this->as($this->creator)->post('/creator/verification', ['type' => 'kyc', 'pan' => $pan, 'name_on_pan' => 'Aarav Sharma', 'document' => UploadedFile::fake()->image('pan.jpg')]);
        $this->creator->verificationsList()->where('type', 'kyc')->delete();

        $send('ABCPS1234K')->assertSessionHasNoErrors(); // feature off → a person reviews
        $this->assertSame('pending', $this->creator->verificationsList()->where('type', 'kyc')->latest('id')->first()->status);

        $this->creator->verificationsList()->where('type', 'kyc')->delete();
        $this->flag('kyc_auto', true);
        app(\App\Domain\Settings\Settings::class)->set('addons.kyc_provider', 'fake');
        $send('ABCPS1234K')->assertSessionHasNoErrors();
        $v = $this->creator->verificationsList()->where('type', 'kyc')->latest('id')->first();
        $this->assertSame('approved', $v->status);
        $this->assertNull($v->reviewed_by);

        $this->creator->verificationsList()->where('type', 'kyc')->delete();
        $send('ABCCS1234K')->assertSessionHasNoErrors(); // provider cannot confirm → stays for manual review, never auto-rejected
        $this->assertSame('pending', $this->creator->verificationsList()->where('type', 'kyc')->latest('id')->first()->status);

        $this->creator->verificationsList()->where('type', 'kyc')->delete();
        app(\App\Domain\Settings\Settings::class)->set('addons.kyc_provider', 'api');
        config(['services.kyc.url' => 'https://kyc.example.test/pan', 'services.kyc.key' => 'k']);
        Http::fake(['kyc.example.test/*' => Http::response(['valid' => true, 'name_match' => true])]);
        $send('ABCPS1234K')->assertSessionHasNoErrors();
        $this->assertSame('approved', $this->creator->verificationsList()->where('type', 'kyc')->latest('id')->first()->status);
    }

    public function test_app_push_devices_and_results_reminder(): void
    {
        [, $plain] = ApiToken::issue($this->creator, 'pixel');
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$plain)->postJson('/api/v1/devices', ['token' => 'fcm-token-1', 'platform' => 'android'])->assertOk();
        $this->assertSame(1, DeviceToken::count());
        $this->assertSame(1, app(Push::class)->send($this->creator, 'Hello', 'Test'), 'Without Firebase keys the push is logged and counted.');
        $this->assertSame(0, app(Push::class)->send($this->brand, 'Hello', 'Test'));
        $this->assertFalse(app(Push::class)->configured());

        $b = $this->request();
        $b->forceFill(['state' => 'completed', 'completed_at' => now()->subDays(3)->subHours(2)])->save();
        $before = $this->creator->notifications()->count();
        $this->assertSame(1, app(Perks::class)->remindResults());
        $this->assertSame($before + 1, $this->creator->notifications()->count());
        $this->assertSame(0, app(Perks::class)->remindResults(), 'Only one reminder per booking.');
    }

    public function test_extra_languages_pwa_files_and_quality_score(): void
    {
        $this->get('/?lang=mr')->assertOk()->assertInertia(fn ($p) => $p->where('app.locale', 'en')); // not enabled yet
        app(\App\Domain\Settings\Settings::class)->set('i18n.enabled_locales', ['en', 'hi', 'mr', 'ta']);
        $this->get('/?lang=mr')->assertOk()->assertInertia(fn ($p) => $p->where('app.locale', 'mr')->where('t', fn ($t) => $t['nav.search'] === 'शोधा' && $t['common.save'] !== 'Save'));
        $this->assertSame('शोधा', app(\App\Support\Translations::class)->for('mr')['nav.search']);
        $this->assertSame('Save', app(\App\Support\Translations::class)->for('en')['common.save']);
        $this->assertNotEmpty(app(\App\Support\Translations::class)->for('mr')['nav.rates'], 'Untranslated words fall back to English.');

        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->get('/manifest.webmanifest')->assertOk()->assertJsonPath('display', 'standalone');

        $admin = Admin::forceCreate(['name' => 'A', 'email' => 'a@test.local', 'password' => 'Smoke-Test-123!', 'is_super' => true, 'status' => 'active', 'two_factor_confirmed_at' => now()]);
        $this->app['auth']->forgetGuards();
        $adm = fn () => $this->actingAs($admin, 'admin')->withSession(['admin_2fa' => true, 'admin_seen' => now()->timestamp]);
        $adm()->get('/control-room/creators/'.$this->creator->public_id)->assertOk()->assertInertia(fn ($p) => $p->has('quality.note'));
        $adm()->post('/control-room/creators/'.$this->creator->public_id.'/act/sync')->assertSessionHasNoErrors();
        $this->flag('authenticity_score', false);
        $adm()->get('/control-room/creators/'.$this->creator->public_id)->assertOk()->assertInertia(fn ($p) => $p->where('quality', null));
    }

    public function test_home_changes_with_who_is_logged_in(): void
    {
        $this->app['auth']->forgetGuards();
        $this->get('/')->assertOk()->assertInertia(fn ($p) => $p->component('Public/Page')->where('sections', fn ($s) => collect($s)->pluck('type')->contains('audience_split')
            && collect($s)->firstWhere('type', 'hero_facewall')['data']['counters'][0]['value'] !== '{creators}'));

        // Brand: discovery rows, prices, nothing that asks them to join as a creator.
        $this->as($this->brand)->get('/')->assertOk()->assertInertia(fn ($p) => $p->component('Public/Feed')->where('feed.role', 'brand')->where('feed.search', true)
            ->where('feed.rails', fn ($r) => collect($r)->pluck('key')->contains('categories') && collect($r)->pluck('key')->intersect(['nearby', 'trending', 'for_you', 'top_rated'])->isNotEmpty() && ! collect($r)->pluck('key')->contains('standing')));
        $this->as($this->brand)->get('/for-creators')->assertOk()->assertInertia(fn ($p) => $p->where('sections', fn ($s) => ! collect($s)->pluck('type')->intersect(['cta_banner', 'audience_split', 'earning_calculator'])->count()));

        // Creator: own numbers, standing among peers, never themselves in the "others" rows.
        $me = $this->creator->public_id;
        $this->as($this->creator)->get('/')->assertOk()->assertInertia(fn ($p) => $p->component('Public/Feed')->where('feed.role', 'creator')->where('feed.search', false)->has('feed.stats', 3)
            ->where('feed.rails', fn ($r) => collect($r)->pluck('key')->contains('trending') && ! collect($r)->pluck('key')->contains('categories')
                && collect($r)->where('kind', 'creators')->every(fn ($x) => ! collect($x['items'])->pluck('id')->contains($me))));

        // A booking request shows up as an alert on the creator's home.
        $this->request();
        $this->as($this->creator)->get('/')->assertInertia(fn ($p) => $p->has('feed.alerts', 1));

        // Superadmin controls: order/remove rows, or switch the personal home off entirely.
        app(\App\Domain\Settings\Settings::class)->set('home.brand_rails', ['top_rated', 'categories']);
        $this->as($this->brand)->get('/')->assertInertia(fn ($p) => $p->where('feed.rails', fn ($r) => collect($r)->pluck('key')->all() === ['top_rated', 'categories']));
        $this->as($this->brand)->get('/?site=1')->assertInertia(fn ($p) => $p->component('Public/Page'));
        $this->flag('personal_home', false);
        $this->as($this->brand)->get('/')->assertInertia(fn ($p) => $p->component('Public/Page')->where('sections', fn ($s) => ! collect($s)->pluck('type')->contains('audience_split')));
        app(\App\Domain\Settings\Settings::class)->set('home.hide_other_audience', false);
        $this->as($this->brand)->get('/')->assertInertia(fn ($p) => $p->where('sections', fn ($s) => collect($s)->pluck('type')->contains('audience_split')));
    }
}
