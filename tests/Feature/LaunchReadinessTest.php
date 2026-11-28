<?php

namespace Tests\Feature;

use App\Domain\Growth\InterestAlerts;
use App\Domain\Growth\Interests;
use App\Domain\Notify\Notifier;
use App\Domain\Notify\Pulse;
use App\Domain\Notify\WebPush;
use App\Domain\Settings\Settings;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Influencer;
use App\Models\OtpCode;
use App\Models\PushSubscription;
use App\Models\RateCard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** v1.5 launch fixes: uploads, photo checks, Google/OTP switches, Hinglish, live notifications, push, interests, ownership. */
class LaunchReadinessTest extends TestCase
{
    use RefreshDatabase;

    private User $brand;

    private Influencer $creator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->brand = User::where('email', 'chai@demo.kuyoto.test')->firstOrFail();
        $this->creator = Influencer::where('username', 'aarav.eats')->firstOrFail();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function as(object $who): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($who, $who instanceof Influencer ? 'influencer' : 'web');
    }

    private function set(string $key, mixed $v): void
    {
        app(Settings::class)->set($key, $v);
    }

    private function face(int $w = 600, int $h = 800): UploadedFile
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 210, 170, 140));
        $tmp = tempnam(sys_get_temp_dir(), 'f').'.jpg';
        imagejpeg($im, $tmp, 90);

        return new UploadedFile($tmp, 'me.jpg', 'image/jpeg', null, true);
    }

    public function test_face_photo_upload_saves_shows_and_replaces_old_file(): void
    {
        $this->as($this->creator)->post('/creator/profile/photo', ['photo' => $this->face()])->assertSessionHasNoErrors()->assertRedirect();
        $first = $this->creator->fresh()->face_photo_path;
        Storage::disk('public')->assertExists($first);
        $this->assertStringContainsString('/storage/faces/', media_url($first));

        $this->as($this->creator)->post('/creator/profile/photo', ['photo' => $this->face()])->assertSessionHasNoErrors();
        $second = $this->creator->fresh()->face_photo_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first); // old photo cleaned up
        // The new photo shows on the editor and in the top bar right away.
        $this->as($this->creator)->get('/creator/profile')->assertInertia(fn ($p) => $p->where('me.photo', media_url($second))->where('auth.creator.avatar', media_url($second)));
    }

    public function test_bad_or_tiny_images_get_a_clear_error_not_a_crash(): void
    {
        $this->as($this->creator)->from('/creator/profile')->post('/creator/profile/photo', ['photo' => UploadedFile::fake()->create('doc.pdf', 20, 'application/pdf')])
            ->assertRedirect('/creator/profile')->assertSessionHasErrors('photo');
        $this->as($this->creator)->from('/creator/profile')->post('/creator/profile/photo', ['photo' => $this->face(120, 120)])
            ->assertSessionHasErrors(['photo' => __('ui.media.too_small')]);
    }

    public function test_brand_logo_upload_and_website_without_https(): void
    {
        $this->as($this->brand)->post('/app/settings/profile', ['_method' => 'put', 'name' => 'Chai', 'business_name' => 'Chai Adda', 'brand_type' => 'restaurant', 'city_id' => $this->brand->city_id,
            'website' => 'instagram.com/chaiadda', 'logo' => $this->face(500, 500)])->assertSessionHasNoErrors();
        $u = $this->brand->fresh();
        Storage::disk('public')->assertExists($u->logo_path);
        $this->assertSame('https://instagram.com/chaiadda', $u->website);
    }

    public function test_storage_fallback_serves_uploads_and_blocks_tricks(): void
    {
        Storage::disk('public')->put('faces/x/test.webp', 'RIFF....WEBP');
        $this->get('/storage/faces/x/test.webp')->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get('/storage/../.env')->assertNotFound();
        $this->get('/storage/faces/x/evil.php')->assertNotFound();
    }

    public function test_photo_text_check_rules_are_shared_with_the_app(): void
    {
        $this->as($this->creator)->get('/creator/profile')->assertInertia(fn ($p) => $p->where('app.photo_rules.enabled', true)->where('app.photo_rules.max_words', 12));
        $this->set('trust.photo_ocr_check', false);
        $this->as($this->creator)->get('/creator/profile')->assertInertia(fn ($p) => $p->where('app.photo_rules.enabled', false));
    }

    public function test_hero_wall_uses_real_photos_and_placeholders_only_when_needed(): void
    {
        $cms = app(\App\Domain\Cms\CmsData::class);
        $cms->flush();
        $wall = $cms->wall(['wall_source' => 'creators'], 40);
        $this->assertNotEmpty($wall);
        $this->assertTrue(collect($wall)->every(fn ($w) => str_contains($w['src'], 'placeholders')), 'seed creators have no real photo → placeholders');

        $this->creator->forceFill(['face_photo_path' => 'faces/2026/11/real.webp'])->save();
        $cms->flush();
        $wall = $cms->wall(['wall_source' => 'creators'], 40);
        $this->assertSame(media_url('faces/2026/11/real.webp'), $wall[0]['src']);
    }

    public function test_google_login_is_switched_from_the_cms(): void
    {
        $this->get('/login')->assertInertia(fn ($p) => $p->where('google', false));
        $this->get('/auth/google/brand')->assertNotFound();
        $this->set('auth.google_enabled', true);
        $this->set('auth.google_client_id', 'abc.apps.googleusercontent.com');
        $this->set('auth.google_client_secret', 'shh-secret');
        $this->assertNotSame('shh-secret', \App\Models\Setting::where('group', 'auth')->where('key', 'google_client_secret')->value('value'), 'secret is stored encrypted');
        $this->get('/login')->assertInertia(fn ($p) => $p->where('google', true));
        $this->get('/auth/google/creator')->assertRedirect();
        $this->assertStringStartsWith('https://accounts.google.com/', $this->get('/auth/google/brand')->headers->get('Location'));
    }

    public function test_signup_and_otp_switches(): void
    {
        $this->set('auth.creator_signup_open', false);
        $this->get('/creator/register')->assertRedirect('/creator/login');
        $this->set('auth.otp_login', false);
        $this->post('/otp/send', ['identifier' => 'chai@demo.kuyoto.test', 'purpose' => 'login', 'role' => 'brand'])->assertNotFound();
    }

    public function test_copy_and_inspect_protection_reaches_the_site_but_never_the_admin(): void
    {
        $this->get('/')->assertInertia(fn ($p) => $p->where('app.protect.drag', true)->where('app.protect.right_click', false));
        $this->set('protect.disable_right_click', true);
        $this->set('protect.disable_devtools_keys', true);
        $this->get('/')->assertInertia(fn ($p) => $p->where('app.protect.right_click', true)->where('app.protect.devtools', true));
        $this->as($this->brand)->get('/app')->assertInertia(fn ($p) => $p->where('app.protect', null)); // scope = public by default
        $this->set('protect.scope', 'all');
        $this->as($this->brand)->get('/app')->assertInertia(fn ($p) => $p->where('app.protect.right_click', true));
    }

    public function test_hinglish_is_a_third_language_and_english_is_real_english(): void
    {
        $this->get('/')->assertInertia(fn ($p) => $p->where('sections', fn ($s) => str_contains(collect($s)->firstWhere('type', 'hero_facewall')['data']['subtitle'], 'Book creators in your city')));
        $this->get('/lang/hing')->assertRedirect();
        $this->withSession(['locale' => 'hing'])->get('/')->assertInertia(fn ($p) => $p->where('app.locale', 'hing')->has('app.locales.hing')
            ->where('sections', fn ($s) => str_contains(collect($s)->firstWhere('type', 'hero_facewall')['data']['subtitle'], 'Apne sheher'))
            ->where('t', fn ($t) => $t['auth.login'] === 'Log in karo'));
    }

    public function test_notifications_are_live_and_cheap(): void
    {
        $pulse = app(Pulse::class);
        $v = $pulse->version($this->creator);
        $this->as($this->creator)->getJson('/creator/pulse?v='.$v)->assertOk()->assertJson(['same' => true]);
        app(Notifier::class)->send($this->creator, 'booking.requested', ['brand' => 'Chai Adda', 'package' => 'Reel', 'url' => '/creator/bookings']);
        $this->assertSame($v + 1, $pulse->version($this->creator));
        $res = $this->as($this->creator)->getJson('/creator/pulse?v='.$v)->assertOk()->json();
        $this->assertSame(1, $res['unread']);
        $this->assertSame('New booking request', $res['items'][0]['title']);
        $this->assertStringNotContainsString('{', $res['items'][0]['body'], 'no raw template placeholders');
        // Bell count in shared props follows the pulse version.
        $this->as($this->creator)->get('/creator')->assertInertia(fn ($p) => $p->where('auth.creator.unread', 1));
        $this->as($this->creator)->post('/creator/notifications/read')->assertRedirect();
        $this->as($this->creator)->get('/creator')->assertInertia(fn ($p) => $p->where('auth.creator.unread', 0));
    }

    public function test_browser_push_subscription_and_message_encryption(): void
    {
        $ua = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $keys = ['p256dh' => WebPush::b64e(WebPush::rawPublic($ua)), 'auth' => WebPush::b64e(random_bytes(16))];
        $this->as($this->brand)->postJson('/app/push/subscribe', ['endpoint' => 'http://evil.example/x', 'keys' => $keys])->assertStatus(422);
        $this->as($this->brand)->postJson('/app/push/subscribe', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => $keys])->assertOk();
        $this->assertSame(1, PushSubscription::where('subscriber_type', 'user')->where('subscriber_id', $this->brand->id)->count());
        // Someone else cannot remove it.
        $other = User::where('email', 'glow@demo.kuyoto.test')->firstOrFail();
        $this->as($other)->postJson('/app/push/unsubscribe', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc'])->assertOk();
        $this->assertSame(1, PushSubscription::where('subscriber_id', $this->brand->id)->count());

        $wp = app(WebPush::class);
        $body = $wp->encrypt('{"title":"Hi"}', WebPush::rawPublic($ua), random_bytes(16));
        $this->assertSame(16 + 4 + 1 + 65 + strlen('{"title":"Hi"}') + 1 + 16, strlen($body)); // header + payload + padding delimiter + GCM tag
        [$h, $c, $sig] = explode('.', $wp->vapidJwt('https://fcm.googleapis.com'));
        $this->assertSame('https://fcm.googleapis.com', json_decode(base64_decode(strtr($c, '-_', '+/')), true)['aud']);
        $this->assertSame(64, strlen(WebPush::b64d($sig)));
        $this->assertSame(65, strlen(WebPush::b64d((string) setting('push.vapid_public'))));
    }

    public function test_interests_learn_from_browsing_and_power_for_you(): void
    {
        $food = Category::where('slug', 'food')->firstOrFail();
        $int = app(Interests::class);
        $this->as($this->brand)->get('/@'.$this->creator->username)->assertOk();
        $int->flush($this->brand->fresh());
        $this->assertContains($food->id, $int->top($this->brand->fresh(), 'cat'));
        $this->as($this->brand)->get('/')->assertInertia(fn ($p) => $p->where('feed.rails.0.key', 'for_you'));
        $this->as($this->brand)->get('/app/settings/notifications')->assertInertia(fn ($p) => $p->where('interests.categories.0.slug', 'food'));
        $this->as($this->brand)->delete('/app/interests')->assertRedirect();
        $this->assertSame([], $int->top($this->brand->fresh(), 'cat'));
    }

    public function test_new_creator_alerts_matching_brands_once(): void
    {
        $food = Category::where('slug', 'food')->firstOrFail();
        $this->brand->forceFill(['category_id' => $food->id, 'last_active_at' => now(), 'interest_alert_at' => null])->save();
        $c = Influencer::where('username', '!=', $this->creator->username)->whereHas('categories', fn ($q) => $q->where('categories.id', $food->id))->first() ?? $this->creator;
        $c->forceFill(['city_id' => $this->brand->city_id, 'face_photo_path' => 'faces/a.webp', 'interest_alert_at' => null, 'status' => 'active'])->save();
        $sent = app(InterestAlerts::class)->creatorLive($c->fresh());
        $this->assertGreaterThanOrEqual(1, $sent);
        $this->assertTrue($this->brand->fresh()->notifications()->where('data->event', 'interest.new_creator')->exists());
        $this->assertSame(0, app(InterestAlerts::class)->creatorLive($c->fresh()), 'only once per creator');
    }

    public function test_phone_can_be_verified_in_place_before_booking(): void
    {
        $this->brand->forceFill(['phone' => null, 'phone_verified_at' => null])->save();
        $this->as($this->brand)->postJson('/app/verification/phone/send', ['phone' => '12345'])->assertStatus(422);
        $this->as($this->brand)->postJson('/app/verification/phone/send', ['phone' => '+91 98111 22334'])->assertOk()->assertJson(['sent' => true]);
        $this->assertSame('9811122334', $this->brand->fresh()->phone);
        $this->as($this->brand)->postJson('/app/verification/phone/verify', ['code' => '000000'])->assertStatus(422);
        OtpCode::where('identifier', '9811122334')->latest('id')->first()->update(['code_hash' => Hash::make('123456'), 'attempts' => 0]);
        $this->as($this->brand)->postJson('/app/verification/phone/verify', ['code' => '123456'])->assertOk();
        $this->assertNotNull($this->brand->fresh()->phone_verified_at);
        // A number already used by another brand is refused.
        $other = User::where('email', 'glow@demo.kuyoto.test')->firstOrFail();
        $this->as($other)->postJson('/app/verification/phone/send', ['phone' => '9811122334'])->assertStatus(422);
    }

    public function test_people_cannot_open_each_others_bookings_or_chats(): void
    {
        $this->brand->forceFill(['phone' => '9876543210', 'phone_verified_at' => now()])->save();
        $rate = RateCard::where('influencer_id', $this->creator->id)->first();
        $this->as($this->brand)->post('/app/bookings', ['creator' => $this->creator->public_id, 'rate_card_id' => $rate->id, 'brief' => 'One reel for our cafe opening this weekend please.'])->assertSessionHasNoErrors();
        $b = Booking::where('user_id', $this->brand->id)->latest('id')->firstOrFail();
        $otherBrand = User::where('email', 'glow@demo.kuyoto.test')->firstOrFail();
        $otherCreator = Influencer::where('id', '!=', $this->creator->id)->firstOrFail();
        $this->as($otherBrand)->get('/app/bookings/'.$b->public_id)->assertStatus(404);
        $this->as($otherBrand)->post('/app/bookings/'.$b->public_id.'/cancel', ['reason' => 'x'])->assertStatus(404);
        $this->as($otherCreator)->get('/creator/bookings/'.$b->public_id)->assertStatus(404);
        $this->as($otherCreator)->post('/creator/bookings/'.$b->public_id.'/accept')->assertStatus(404);
        $conv = $b->conversation ?? \App\Models\Conversation::where('booking_id', $b->id)->first();
        if ($conv) {
            $this->as($otherBrand)->get('/app/chat/'.$conv->public_id)->assertStatus(404);
            $this->as($otherCreator)->getJson('/creator/chat/'.$conv->public_id.'/poll')->assertStatus(404);
        }
        // Guests and the wrong role are sent to login, never shown data.
        $this->app['auth']->forgetGuards();
        $this->get('/app/bookings/'.$b->public_id)->assertRedirect('/login');
        $this->as($this->creator)->get('/app/bookings/'.$b->public_id)->assertRedirect('/login');
        $this->assertSame('requested', $b->fresh()->state);
    }
}
