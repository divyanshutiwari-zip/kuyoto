<?php

namespace Tests\Feature;

use App\Domain\Payments\PaymentService;
use App\Domain\Settings\Settings;
use App\Models\Booking;
use App\Models\Influencer;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The self-hosted UPI Gateway driver. The gateway itself is simulated here with the exact request/response
 * and webhook formats read from its source (OrderApiController, Order::toApiArray, WebhookSignature).
 */
class UpiGatewayTest extends TestCase
{
    use RefreshDatabase;

    private User $brand;

    private Influencer $creator;

    /** What the pretend gateway currently says about each order. */
    private array $orders = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->brand = User::where('email', 'chai@demo.kuyoto.test')->firstOrFail();
        $this->brand->forceFill(['phone' => '9876543210', 'phone_verified_at' => now()])->save();
        $this->creator = Influencer::where('username', 'aarav.eats')->firstOrFail();
        config(['services.upigateway.key' => 'test_key_abc', 'services.upigateway.secret' => 'test_sec_abc', 'services.upigateway.webhook_secret' => 'whsec_test']);
        app(Settings::class)->set('payments.gateway', 'upigateway');
        app(Settings::class)->set('payments.upi_gateway_url', 'https://pay.example.test/');
        Http::fake(function ($req) {
            if (! str_starts_with($req->url(), 'https://pay.example.test/api/v1/orders') || $req->header('X-Api-Key')[0] !== 'test_key_abc' || $req->header('X-Api-Secret')[0] !== 'test_sec_abc') {
                return Http::response(['message' => 'Unauthenticated.'], 401);
            }
            if ($req->method() === 'POST') {
                $d = $req->data();
                if (isset($d['redirect_url'])) {
                    return Http::response(['message' => 'The redirect URL domain is not in your allowed domains list.', 'errors' => ['redirect_url' => ['not allowed']]], 422);
                }
                $id = 'ORD'.strtoupper(substr(md5($d['client_order_id']), 0, 16));
                $this->orders[$id] = $this->order($id, $d['client_order_id'], $d['amount'], 'pending');

                return Http::response(['success' => true, 'data' => $this->orders[$id]], 201);
            }
            $id = basename(parse_url($req->url(), PHP_URL_PATH));

            return isset($this->orders[$id]) ? Http::response(['success' => true, 'data' => $this->orders[$id]]) : Http::response(['message' => 'Not found'], 404);
        });
    }

    private function order(string $id, string $client, string $amount, string $status, ?string $utr = null): array
    {
        return ['order_id' => $id, 'client_order_id' => $client, 'amount' => $amount, 'currency' => 'INR', 'status' => $status, 'verified_by' => $status === 'paid' ? 'paytm_business' : null,
            'environment' => 'sandbox', 'test' => true, 'utr' => $utr, 'submitted_utr' => null, 'payment_url' => 'https://pay.example.test/pay/'.$id, 'upi_intent' => 'upi://pay?pa=shop@upi&am='.$amount.'&tr='.$id,
            'customer' => ['name' => null, 'email' => null, 'mobile' => null], 'paid_at' => $status === 'paid' ? now()->toIso8601String() : null, 'expires_at' => now()->addMinutes(15)->toIso8601String(), 'created_at' => now()->toIso8601String()];
    }

    private function as(object $who): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($who, $who instanceof User ? 'web' : 'influencer');
    }

    /** Booking requested, accepted, and checkout started → [booking, payment, checkout json]. */
    private function toCheckout(): array
    {
        $card = $this->creator->rateCards()->where('deliverable', 'reel')->firstOrFail();
        $this->as($this->brand)->post('/app/bookings', ['creator' => $this->creator->username, 'rate_card_id' => $card->id, 'brief' => 'Reel for our kulhad chai, paid by UPI.'])->assertSessionHasNoErrors();
        $b = Booking::latest('id')->firstOrFail();
        $this->as($this->creator)->post("/creator/bookings/{$b->public_id}/accept")->assertSessionHasNoErrors();
        $res = $this->as($this->brand)->postJson("/app/bookings/{$b->public_id}/checkout", ['agree' => true])->assertOk()->json();

        return [$b, Payment::where('public_id', $res['payment'])->firstOrFail(), $res];
    }

    private function hook(string $event, array $order, ?string $secret = 'whsec_test', ?int $at = null, ?string $eventId = null)
    {
        $body = json_encode(['event_id' => $eventId ?? (string) \Illuminate\Support\Str::uuid(), 'event_sequence' => 1, 'occurred_at' => now()->toIso8601String(), 'event' => $event, 'data' => $order]);
        $t = $at ?? time();
        $this->app['auth']->forgetGuards();

        return $this->call('POST', '/webhooks/upigateway', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SIGNATURE' => "t={$t},v1=".hash_hmac('sha256', $t.'.'.$body, (string) $secret), 'HTTP_X_EVENT' => $event], $body);
    }

    public function test_checkout_sends_the_brand_to_the_upi_pay_page(): void
    {
        [$b, $p, $res] = $this->toCheckout();
        $this->assertSame('upigateway', $p->gateway);
        $this->assertSame('upigateway', $res['checkout']['driver']);
        $this->assertSame('https://pay.example.test/pay/'.$p->gateway_order_id, $res['checkout']['url']);
        $this->assertStringStartsWith('upi://pay', $res['checkout']['upi_intent']);
        $this->assertNull($res['fake_url']);
        // Rupees with two decimals, our payment code as the gateway's client_order_id; retried without redirect_url when the domain is not allow-listed.
        Http::assertSent(fn ($r) => $r->method() === 'POST' && $r['amount'] === '1459.60' && $r['client_order_id'] === $p->public_id && ! isset($r['redirect_url']));
        $this->assertSame('payment_pending', $b->fresh()->state);
    }

    public function test_signed_webhook_marks_the_booking_paid_exactly_once(): void
    {
        [$b, $p] = $this->toCheckout();
        $paid = $this->order($p->gateway_order_id, $p->public_id, '1459.60', 'paid', '412345678901');

        $this->hook('order.paid', $paid, 'wrong-secret')->assertStatus(400);
        $this->hook('order.paid', $paid, 'whsec_test', time() - 900)->assertStatus(400); // older than five minutes
        $this->assertSame('created', $p->fresh()->status);

        $this->hook('order.under_review', $this->order($p->gateway_order_id, $p->public_id, '1459.60', 'review'))->assertOk();
        $this->assertSame('created', $p->fresh()->status);

        $this->hook('order.paid', $paid, 'whsec_test', null, 'evt-1')->assertOk();
        $this->assertSame('paid', $p->fresh()->status);
        $this->assertSame('412345678901', $p->fresh()->gateway_payment_id);
        $this->assertSame('paid', $b->fresh()->state);
        $this->hook('order.paid', $paid, 'whsec_test', null, 'evt-1')->assertOk(); // replay
        $this->hook('order.paid', $paid)->assertOk();                              // second delivery, new id
        $this->assertSame(1, Payment::where('payable_id', $b->id)->where('payable_type', $b->getMorphClass())->where('status', 'paid')->count());
    }

    public function test_webhook_with_wrong_amount_or_foreign_order_settles_nothing(): void
    {
        [$b, $p] = $this->toCheckout();
        $this->hook('order.paid', $this->order($p->gateway_order_id, $p->public_id, '1.00', 'paid', '400000000001'))->assertOk();
        $this->hook('order.paid', $this->order($p->gateway_order_id, 'SOMEONE-ELSE', '1459.60', 'paid', '400000000002'))->assertOk();
        $this->hook('order.paid', $this->order('ORDUNKNOWN', $p->public_id, '1459.60', 'paid', '400000000003'))->assertOk();
        $this->assertSame('created', $p->fresh()->status);
        $this->assertSame('payment_pending', $b->fresh()->state);
    }

    public function test_return_page_and_status_check_pick_up_a_payment_without_any_webhook(): void
    {
        [$b, $p] = $this->toCheckout();
        // Brand comes back before the bank confirms: nothing breaks, payment stays open with a calm message.
        $this->as($this->brand)->get("/payments/{$p->public_id}/return")->assertRedirect()->assertSessionHas('info');
        $this->assertSame('created', $p->fresh()->status);
        $this->assertSame([0, 0], app(PaymentService::class)->pollUpi());

        // Customer typed a UTR (manual UPI account) → "review": still open.
        $this->orders[$p->gateway_order_id]['status'] = 'review';
        $this->assertSame([0, 0], app(PaymentService::class)->pollUpi());
        $this->assertSame('created', $p->fresh()->status);

        // Owner approved it in the gateway dashboard → the 2-minute check settles it.
        $this->orders[$p->gateway_order_id] = $this->order($p->gateway_order_id, $p->public_id, '1459.60', 'paid', '455500001111');
        $this->assertSame([1, 0], app(PaymentService::class)->pollUpi());
        $this->assertSame('paid', $b->fresh()->state);
        $this->as($this->brand)->get("/payments/{$p->public_id}/return")->assertRedirect()->assertSessionHas('success');

        // An expired order closes the payment; the brand can simply pay again (new order).
        [$b2, $p2] = $this->toCheckout();
        $this->orders[$p2->gateway_order_id]['status'] = 'expired';
        $this->assertSame([0, 1], app(PaymentService::class)->pollUpi());
        $this->assertSame('failed', $p2->fresh()->status);
        $this->assertSame('payment_pending', $b2->fresh()->state);
        $again = $this->as($this->brand)->postJson("/app/bookings/{$b2->public_id}/checkout", ['agree' => true])->assertOk()->json();
        $this->assertNotSame($p2->public_id, $again['payment']);
    }

    public function test_refund_goes_to_the_kuyoto_wallet_or_waits_for_a_manual_transfer(): void
    {
        [$b, $p] = $this->toCheckout();
        $this->hook('order.paid', $this->order($p->gateway_order_id, $p->public_id, '1459.60', 'paid', '477700002222'))->assertOk();
        $before = (int) app(\App\Domain\Ledger\Wallets::class)->for($this->brand)->balance;
        $this->as($this->brand)->post("/app/bookings/{$b->public_id}/cancel", ['reason' => 'Plans changed, sorry.'])->assertSessionHasNoErrors();
        $this->assertSame('refunded', $p->fresh()->status);
        $this->assertSame($before + 145960, (int) app(\App\Domain\Ledger\Wallets::class)->for($this->brand)->fresh()->balance);
        $this->assertSame('processed', Refund::latest('id')->first()->status);

        app(Settings::class)->set('payments.upi_refund_mode', 'manual');
        [$b2, $p2] = $this->toCheckout();
        $this->hook('order.paid', $this->order($p2->gateway_order_id, $p2->public_id, '1459.60', 'paid', '477700003333'))->assertOk();
        $mid = (int) app(\App\Domain\Ledger\Wallets::class)->for($this->brand)->fresh()->balance;
        $this->as($this->brand)->post("/app/bookings/{$b2->public_id}/cancel", ['reason' => 'Plans changed again.'])->assertSessionHasNoErrors();
        $this->assertSame($mid, (int) app(\App\Domain\Ledger\Wallets::class)->for($this->brand)->fresh()->balance);
        $rf = Refund::latest('id')->first();
        $this->assertSame('pending', $rf->status);
        $this->assertStringStartsWith('manual-upi-', $rf->gateway_refund_id);

        // Owner sends the money himself, then ticks it off in Superadmin → Refunds.
        $admin = \App\Models\Admin::forceCreate(['name' => 'A', 'email' => 'a@test.local', 'password' => 'Smoke-Test-123!', 'is_super' => true, 'status' => 'active', 'two_factor_confirmed_at' => now()]);
        $this->app['auth']->forgetGuards();
        $adm = fn () => $this->actingAs($admin, 'admin')->withSession(['admin_2fa' => true, 'admin_seen' => now()->timestamp]);
        $adm()->get('/control-room/r/refund')->assertOk();
        $adm()->get('/control-room/system')->assertOk()->assertInertia(fn ($p) => $p->where('upi.active', true)->where('upi.pending_refunds', 1)->has('health.UPI Gateway'));
        $adm()->post("/control-room/r/refund/{$rf->id}/action/sent")->assertSessionHasNoErrors();
        $this->assertSame('processed', $rf->fresh()->status);
    }

    public function test_limits_missing_setup_and_connection_check(): void
    {
        app(Settings::class)->set('payments.upi_max_amount', 100000); // ₹1,000
        $card = $this->creator->rateCards()->where('deliverable', 'reel')->firstOrFail();
        $this->as($this->brand)->post('/app/bookings', ['creator' => $this->creator->username, 'rate_card_id' => $card->id, 'brief' => 'Too big for the UPI limit set by admin.']);
        $b = Booking::latest('id')->firstOrFail();
        $this->as($this->creator)->post("/creator/bookings/{$b->public_id}/accept");
        $this->as($this->brand)->postJson("/app/bookings/{$b->public_id}/checkout", ['agree' => true])->assertStatus(422)->assertJsonValidationErrors('payment');
        $this->assertSame('accepted', $b->fresh()->state, 'A checkout that could not start must not move the booking.');

        // Wallet top-ups use the same gateway.
        app(Settings::class)->set('payments.upi_max_amount', 10000000);
        $top = $this->as($this->brand)->postJson('/app/wallet/topup', ['amount' => 500])->assertOk()->json();
        $this->assertSame('upigateway', $top['checkout']['driver']);

        // No keys on a non-production box → safe test gateway, never a crash.
        config(['services.upigateway.key' => null]);
        $this->assertSame('fake', app(\App\Domain\Payments\Gateways::class)->driver()->name());
        $this->artisan('kuyoto:upi-check')->assertExitCode(1);
    }
}
