<?php

namespace Tests\Feature;

use App\Domain\Ledger\Wallets;
use App\Domain\Payments\FakeGateway;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\Influencer;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\PayoutAccount;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The whole money journey, clicked through HTTP exactly like the apps do. */
class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $brand;

    private Influencer $creator;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->brand = User::where('email', 'chai@demo.kuyoto.test')->firstOrFail();
        $this->brand->forceFill(['phone' => '9876543210', 'phone_verified_at' => now()])->save();
        $this->creator = Influencer::where('username', 'aarav.eats')->firstOrFail();
        $this->admin = Admin::forceCreate(['name' => 'A', 'email' => 'a@test.local', 'password' => 'Smoke-Test-123!', 'is_super' => true, 'status' => 'active', 'two_factor_confirmed_at' => now()]);
    }

    private function asBrand(): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($this->brand, 'web');
    }

    private function asCreator(): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($this->creator, 'influencer');
    }

    private function asAdmin(): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($this->admin, 'admin')->withSession(['admin_2fa' => true, 'admin_seen' => now()->timestamp]);
    }

    private function book(): Booking
    {
        $card = $this->creator->rateCards()->where('deliverable', 'reel')->firstOrFail();
        $this->asBrand()->post('/app/bookings', ['creator' => $this->creator->username, 'rate_card_id' => $card->id, 'brief' => 'Please make a fun reel about our new kulhad chai.'])
            ->assertRedirect()->assertSessionHasNoErrors();

        return Booking::latest('id')->firstOrFail();
    }

    private function payFake(Booking $b): void
    {
        $res = $this->asBrand()->postJson(route('brand.bookings.checkout', $b), ['agree' => true])->assertOk()->json();
        $this->assertNotEmpty($res['fake_url'] ?? null, 'checkout should hand back the fake gateway url: '.json_encode($res));
        $p = Payment::latest('id')->firstOrFail();
        $this->asBrand()->get($res['fake_url'])->assertOk();
        $sig = app(FakeGateway::class)->sign((string) $p->gateway_order_id);
        $this->asBrand()->postJson(route('payments.confirm', $p), ['order_id' => $p->gateway_order_id, 'signature' => $sig])->assertOk()->assertJson(['ok' => true]);
    }

    public function test_full_booking_to_payout(): void
    {
        $b = $this->book();
        $this->assertSame('requested', $b->state);
        $this->asBrand()->get(route('brand.bookings.show', $b))->assertOk();
        $this->asCreator()->get(route('creator.bookings.show', $b))->assertOk();

        $this->asCreator()->post(route('creator.bookings.act', [$b, 'accept']))->assertSessionHasNoErrors();
        $this->assertContains($b->fresh()->state, ['accepted', 'payment_pending']);

        $this->payFake($b);
        $b->refresh();
        $this->assertSame('paid', $b->state);
        $fin = $b->financials;
        // ₹1,200 rate: 15% markup + ₹40 fee + 18% GST on fees; creator nets 90%.
        $this->assertSame(120000, (int) $fin->influencer_rate);
        $this->assertSame(120000 + 18000 + 4000 + 3960, (int) $fin->brand_pays_total);
        $this->assertSame(108000, (int) $fin->influencer_net_payout);

        $this->asCreator()->post(route('creator.bookings.act', [$b, 'start']))->assertSessionHasNoErrors();
        $this->assertSame('in_progress', $b->fresh()->state);
        $this->asCreator()->post(route('creator.bookings.act', [$b, 'deliver']), ['url' => 'https://www.instagram.com/reel/abc123/', 'note' => 'Done!'])->assertSessionHasNoErrors();
        $this->assertSame('delivered', $b->fresh()->state);
        $this->asBrand()->get(route('brand.bookings.show', $b))->assertOk();

        $this->asBrand()->post(route('brand.bookings.approve', $b))->assertSessionHasNoErrors();
        $this->assertContains($b->fresh()->state, ['completed', 'payout_released', 'approved']);

        $wallet = app(Wallets::class)->for($this->creator->fresh());
        $this->assertSame(108000, (int) $wallet->balance, 'creator wallet should hold the net payout');

        // Reviews both ways
        $this->asBrand()->post(route('brand.bookings.review', $b), ['rating' => 5, 'comment' => 'Great work'])->assertSessionHasNoErrors();
        $this->asCreator()->post(route('creator.bookings.act', [$b, 'review']), ['rating' => 5])->assertSessionHasNoErrors();

        // Payout
        $this->asCreator()->post('/creator/earnings/accounts', ['type' => 'upi', 'account_name' => 'Aarav Mishra', 'upi_id' => 'aarav@okhdfc'])->assertSessionHasNoErrors();
        $acc = PayoutAccount::where('influencer_id', $this->creator->id)->firstOrFail();
        // Verification matrix (D2): payout needs phone + kyc + bank. Not verified yet → blocked.
        $this->asCreator()->post('/creator/earnings/payout', ['amount' => 1000, 'account_id' => $acc->id]);
        $this->assertSame(0, Payout::count(), 'payout must be blocked until verifications are approved');

        $this->creator->forceFill(['phone' => '9876500000', 'phone_verified_at' => now()])->save();
        foreach (['kyc', 'bank'] as $type) {
            $v = $this->creator->verificationsList()->firstOrCreate(['type' => $type], ['status' => 'pending', 'data' => []]);
            $this->asAdmin()->post(route('admin.verifications.decide', $v), ['decision' => 'approved'])->assertSessionHasNoErrors();
            $this->assertSame('approved', $v->fresh()->status);
        }
        $this->asCreator()->post('/creator/earnings/payout', ['amount' => 1000, 'account_id' => $acc->id])->assertSessionHasNoErrors();
        $payout = Payout::firstOrFail();
        $this->asCreator()->get('/creator/earnings')->assertOk();
        $this->asAdmin()->get(route('admin.finance.payouts'))->assertOk();
        $this->asAdmin()->post(route('admin.finance.payout', [$payout, 'approve']))->assertSessionHasNoErrors();
        $this->asAdmin()->post(route('admin.finance.payout', [$payout, 'paid']), ['reference' => 'UTR123456'])->assertSessionHasNoErrors();
        $this->assertSame('paid', $payout->fresh()->status);
        $this->assertSame(8000, (int) app(Wallets::class)->for($this->creator->fresh())->fresh()->balance);

        // Everybody can still open their screens afterwards.
        $this->asBrand()->get('/app/invoices')->assertOk();
        $this->asBrand()->get('/app/bookings?tab=completed')->assertOk();
        $this->asCreator()->get('/creator/bookings')->assertOk();
        $this->asAdmin()->get(route('admin.bookings.show', $b))->assertOk();
        $this->asAdmin()->get(route('admin.finance'))->assertOk();
        $this->asAdmin()->get(route('admin.finance.ledger'))->assertOk();
        $this->get('/@aarav.eats')->assertOk();
    }

    public function test_counter_offer_reject_and_cancel(): void
    {
        $b = $this->book();
        $this->asCreator()->post(route('creator.bookings.act', [$b, 'counter']), ['rate' => 1500, 'note' => 'Includes travel'])->assertSessionHasNoErrors();
        $this->assertSame('countered', $b->fresh()->state);
        $this->asBrand()->post(route('brand.bookings.accept', $b))->assertSessionHasNoErrors();
        $this->assertSame(150000, (int) $b->fresh()->quoted_rate);

        $b2 = $this->book();
        $this->asCreator()->post(route('creator.bookings.act', [$b2, 'reject']), ['reason' => 'Busy'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $b2->fresh()->state);

        $b3 = $this->book();
        $this->asBrand()->post(route('brand.bookings.cancel', $b3), ['reason' => 'Changed plans'])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $b3->fresh()->state);
    }

    public function test_revision_then_dispute_and_admin_refund(): void
    {
        $b = $this->book();
        $this->asCreator()->post(route('creator.bookings.act', [$b, 'accept']));
        $this->payFake($b);
        $this->asCreator()->post(route('creator.bookings.act', [$b, 'start']));
        $this->asCreator()->post(route('creator.bookings.act', [$b, 'deliver']), ['url' => 'https://www.instagram.com/reel/abc123/']);
        $this->asBrand()->post(route('brand.bookings.revision', $b), ['feedback' => 'Please add our shop address.'])->assertSessionHasNoErrors();
        $this->assertSame('revision_requested', $b->fresh()->state);
        $this->asCreator()->post(route('creator.bookings.act', [$b, 'deliver']), ['url' => 'https://www.instagram.com/reel/abc124/'])->assertSessionHasNoErrors();
        $this->asBrand()->post(route('brand.bookings.dispute', $b), ['reason' => 'wrong_content', 'description' => 'The reel shows a different shop than ours.'])->assertSessionHasNoErrors();
        $this->assertSame('disputed', $b->fresh()->state);
        $this->asBrand()->get(route('brand.bookings.show', $b))->assertOk();
        $this->asCreator()->get(route('creator.bookings.show', $b))->assertOk();
        $this->asAdmin()->get(route('admin.disputes'))->assertOk();
        $this->asAdmin()->get(route('admin.bookings.show', $b))->assertOk();
        $this->asAdmin()->post(route('admin.disputes.resolve', $b->disputes()->firstOrFail()), ['outcome' => 'full_refund', 'note' => 'Wrong shop shown.'])->assertSessionHasNoErrors();
        $this->assertContains($b->fresh()->state, ['refunded', 'resolved']);
        $this->assertSame(0, (int) app(Wallets::class)->for($this->creator->fresh())->balance);
        // Paid by gateway → refunded back to the gateway (original method), recorded as a Refund.
        $this->assertSame('refunded', Payment::latest('id')->first()->status);
        $this->assertDatabaseHas('refunds', ['amount' => (int) $b->financials->brand_pays_total, 'status' => 'processed']);
    }

    public function test_brand_can_pay_from_wallet_after_topup(): void
    {
        $res = $this->asBrand()->postJson('/app/wallet/topup', ['amount' => 5000])->assertOk()->json();
        $p = Payment::latest('id')->firstOrFail();
        $sig = app(FakeGateway::class)->sign((string) $p->gateway_order_id);
        $this->asBrand()->postJson(route('payments.confirm', $p), ['order_id' => $p->gateway_order_id, 'signature' => $sig])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(500000, (int) app(Wallets::class)->for($this->brand->fresh())->balance);

        $b = $this->book();
        $this->asCreator()->post(route('creator.bookings.act', [$b, 'accept']));
        $this->asBrand()->postJson(route('brand.bookings.checkout', $b), ['agree' => true, 'wallet' => true])->assertOk()->assertJson(['paid' => true]);
        $this->assertSame('paid', $b->fresh()->state);
        $this->assertSame(500000 - 145960, (int) app(Wallets::class)->for($this->brand->fresh())->balance);
        $this->asBrand()->get('/app/wallet')->assertOk();
    }
}
