<?php

namespace Tests\Feature;

use App\Domain\Payments\FakeGateway;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Location;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The mobile app (Flutter) talks to /api/v1 with a Bearer token and gets the same features as the website. */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function api(string $method, string $url, array $data = [], ?string $token = null)
    {
        $this->app['auth']->forgetGuards();
        $this->app['session']->driver('array')->flush(); // a phone has no cookie session: only the token may log it in
        $this->app['session']->driver()->flush();

        return $this->json($method, '/api/v1'.$url, $data, $token ? ['Authorization' => 'Bearer '.$token] : []);
    }

    public function test_bootstrap_and_public_content(): void
    {
        $b = $this->api('GET', '/bootstrap?lang=hi')->assertOk()->json('data');
        $this->assertSame('hi', $b['locale']);
        $this->assertArrayHasKey('brand', $b['theme']['dark']);
        $this->assertNotEmpty($b['categories']);
        $this->assertArrayHasKey('wallet', $b['features']);
        $this->api('GET', '/site/home')->assertOk()->assertJsonPath('screen', 'Public/Page');
        $list = $this->api('GET', '/site/creators?category=food')->assertOk()->json();
        $this->assertSame('Public/Directory', $list['screen']);
        $p = $this->api('GET', '/site/creators/aarav.eats')->assertOk()->json('data');
        $this->assertStringNotContainsString('@demo.kuyoto.test', json_encode($p), 'public profile must never leak email');
        $this->api('GET', '/site/help')->assertOk();
        $this->api('GET', '/site/pages/about')->assertOk();
    }

    public function test_register_login_and_token_rules(): void
    {
        $r = $this->api('POST', '/auth/creator/register', ['name' => 'App Creator', 'email' => 'appc@example.com', 'password' => 'secret123', 'username' => 'app.creator',
            'city_id' => Location::where('type', 'city')->value('id'), 'category_id' => Category::value('id'), 'terms' => true, 'device_name' => 'Pixel 8'])->assertCreated()->json();
        $this->assertSame('creator', $r['role']);
        $token = $r['token'];
        $this->api('GET', '/me', [], $token)->assertOk()->assertJsonPath('user.username', 'app.creator');
        $this->api('GET', '/creator', [], $token)->assertOk()->assertJsonPath('screen', 'App/Creator/Home');
        // A creator token cannot open brand screens, and no token opens nothing.
        $this->api('GET', '/app', [], $token)->assertUnauthorized();
        $this->api('GET', '/creator')->assertUnauthorized();
        $this->api('GET', '/creator', [], '999|nonsense')->assertUnauthorized();

        $this->api('POST', '/auth/creator/login', ['login' => 'app.creator', 'password' => 'wrong'])->assertStatus(422)->assertJsonValidationErrors('email');
        $t2 = $this->api('POST', '/auth/creator/login', ['login' => 'app.creator', 'password' => 'secret123'])->assertOk()->json('token');
        $this->api('POST', '/devices', ['token' => 'fcm-abc', 'platform' => 'android'], $t2)->assertOk();
        $this->assertDatabaseHas('device_tokens', ['token' => 'fcm-abc']);
        $this->api('POST', '/auth/logout', [], $t2)->assertOk();
        $this->api('GET', '/me', [], $t2)->assertUnauthorized();
        $this->api('GET', '/me', [], $token)->assertOk();
    }

    public function test_full_booking_through_the_api(): void
    {
        User::where('email', 'chai@demo.kuyoto.test')->update(['phone' => '9876543210', 'phone_verified_at' => now()]);
        $brand = $this->api('POST', '/auth/brand/login', ['login' => 'chai@demo.kuyoto.test', 'password' => 'password'])->assertOk()->json('token');
        $creator = $this->api('POST', '/auth/creator/login', ['login' => 'aarav.eats', 'password' => 'password'])->assertOk()->json('token');

        $profile = $this->api('GET', '/site/creators/aarav.eats')->json('data');
        $rate = collect($profile['rates'])->firstWhere('deliverable', 'reel') ?? $profile['rates'][0];
        $res = $this->api('POST', '/app/bookings', ['creator' => 'aarav.eats', 'rate_card_id' => $rate['id'], 'brief' => 'Reel for our new kulhad chai please.'], $brand)->assertOk()->json();
        $this->assertTrue($res['ok']);
        $id = Booking::latest('id')->value('public_id');
        $this->assertStringContainsString($id, $res['redirect']);

        // validation errors come back as JSON 422
        $this->api('POST', '/app/bookings', ['creator' => 'aarav.eats'], $brand)->assertStatus(422)->assertJsonValidationErrors('brief');

        $this->api('GET', '/creator/bookings', [], $creator)->assertOk()->assertJsonPath('screen', 'App/Creator/Bookings');
        $this->api('POST', "/creator/bookings/$id/accept", [], $creator)->assertOk()->assertJsonPath('ok', true);
        $pay = $this->api('POST', "/app/bookings/$id/checkout", ['agree' => true], $brand)->assertOk()->json();
        $p = Payment::latest('id')->firstOrFail();
        $this->api('POST', "/payments/{$p->public_id}/confirm", ['order_id' => $p->gateway_order_id, 'signature' => app(FakeGateway::class)->sign((string) $p->gateway_order_id)], $brand)->assertOk()->assertJsonPath('ok', true);
        $this->api('POST', "/creator/bookings/$id/start", [], $creator)->assertOk();
        $this->api('POST', "/creator/bookings/$id/deliver", ['url' => 'https://www.instagram.com/reel/x1/'], $creator)->assertOk()->assertJsonPath('ok', true);
        $detail = $this->api('GET', "/app/bookings/$id", [], $brand)->assertOk()->json();
        $this->assertSame('App/Brand/BookingShow', $detail['screen']);
        $this->api('POST', "/app/bookings/$id/approve", [], $brand)->assertOk()->assertJsonPath('ok', true);
        $this->assertSame('completed', Booking::where('public_id', $id)->value('state'));
        $earn = $this->api('GET', '/creator/earnings', [], $creator)->assertOk()->json('data');
        $this->assertContains(108000, array_map('intval', array_filter($earn['wallet'], 'is_numeric')), 'creator wallet in API: '.json_encode($earn['wallet']));
        // a blocked action explains itself
        $this->api('POST', '/creator/earnings/payout', ['amount' => 1000, 'account_id' => 1], $creator)->assertStatus(404);
        // someone else's booking is invisible
        $other = $this->api('POST', '/auth/creator/login', ['login' => 'sana.bakes', 'password' => 'password'])->json('token');
        $this->api('GET', "/creator/bookings/$id", [], $other)->assertNotFound();
    }

    public function test_home_is_personal_with_a_token_and_public_without(): void
    {
        $this->api('GET', '/site/home')->assertOk()->assertJsonPath('screen', 'Public/Page');
        [, $c] = \App\Models\ApiToken::issue(\App\Models\Influencer::where('username', 'aarav.eats')->firstOrFail(), 't');
        $this->api('GET', '/site/home', [], $c)->assertOk()->assertJsonPath('screen', 'Public/Feed')->assertJsonPath('data.feed.role', 'creator');
        [, $b] = \App\Models\ApiToken::issue(\App\Models\User::where('email', 'chai@demo.kuyoto.test')->firstOrFail(), 't');
        $this->api('GET', '/site/home', [], $b)->assertOk()->assertJsonPath('data.feed.role', 'brand');
        $this->api('GET', '/site/home', [], 'bad|token')->assertOk()->assertJsonPath('screen', 'Public/Page');
        $this->api('GET', '/site/creators', [], $b)->assertOk();
    }
}
