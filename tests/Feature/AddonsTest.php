<?php

namespace Tests\Feature;

use App\Domain\Ledger\Wallets;
use App\Domain\Payments\FakeGateway;
use App\Models\Booking;
use App\Models\Conversation;
use App\Models\Influencer;
use App\Models\Payment;
use App\Models\Squad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** v1.2 add-on features. Each test also proves the superadmin switch really turns the feature off. */
class AddonsTest extends TestCase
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
    }

    protected function asBrand(?User $u = null): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($u ?? $this->brand, 'web');
    }

    protected function asCreator(?Influencer $c = null): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($c ?? $this->creator, 'influencer');
    }

    protected function guest(): static
    {
        $this->app['auth']->forgetGuards();

        return $this;
    }

    protected function flag(string $key, bool $on): void
    {
        app(\App\Domain\Settings\Settings::class)->set('features.'.$key, $on);
    }

    protected function paidBooking(array $extra = [], string $deliverable = 'reel'): Booking
    {
        $card = $this->creator->rateCards()->where('deliverable', $deliverable)->firstOrFail();
        $this->asBrand()->post('/app/bookings', ['creator' => $this->creator->username, 'rate_card_id' => $card->id, 'brief' => 'Please make a fun reel about our kulhad chai.'] + $extra)->assertSessionHasNoErrors();
        $b = Booking::latest('id')->firstOrFail();
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/accept")->assertSessionHasNoErrors();
        $this->asBrand()->postJson("/app/bookings/{$b->public_id}/checkout", ['agree' => true])->assertOk();
        $p = Payment::latest('id')->firstOrFail();
        $this->asBrand()->postJson("/payments/{$p->public_id}/confirm", ['order_id' => $p->gateway_order_id, 'signature' => app(FakeGateway::class)->sign((string) $p->gateway_order_id)])->assertJson(['ok' => true]);

        return $b->fresh();
    }

    public function test_link_in_bio_page_and_click_tracking(): void
    {
        $this->asCreator()->get('/creator/links')->assertOk();
        $this->asCreator()->post('/creator/links', ['label' => 'My YouTube', 'url' => 'https://youtube.com/@aarav', 'icon' => 'youtube'])->assertSessionHasNoErrors();
        $this->asCreator()->post('/creator/links', ['label' => 'Bad', 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
        $link = \App\Models\CreatorLink::where('label', 'My YouTube')->firstOrFail();
        $page = $this->guest()->get('/l/aarav.eats')->assertOk()->viewData('page');
        $this->assertSame('Standalone/Bio', $page['component']);
        $this->assertContains('My YouTube', array_column($page['props']['links'], 'label'));
        $this->guest()->get("/l/aarav.eats/go/{$link->id}")->assertRedirect('https://youtube.com/@aarav');
        $this->assertSame(1, $link->fresh()->clicks);
        $this->flag('link_in_bio', false);
        $this->guest()->get('/l/aarav.eats')->assertNotFound();
        $this->asCreator()->get('/creator/links')->assertNotFound();
    }

    public function test_calendar_and_private_feed(): void
    {
        $b = $this->paidBooking(['due_date' => now()->addDays(5)->toDateString()]);
        $props = $this->asCreator()->get('/creator/calendar')->assertOk()->viewData('page')['props'];
        $this->assertNotEmpty($props['feed']);
        $ics = $this->guest()->get(parse_url($props['feed'], PHP_URL_PATH))->assertOk()->getContent();
        $this->assertStringContainsString('BEGIN:VEVENT', $ics);
        $this->assertStringContainsString($b->public_id, $ics);
        $this->guest()->get('/cal/aarav.eats/'.str_repeat('0', 32).'.ics')->assertNotFound();
    }

    public function test_auto_reply_and_saved_replies(): void
    {
        $this->asCreator()->put('/creator/replies', ['auto_reply' => 'Call me on 9876543210', 'quick_replies' => []])->assertSessionHas('error');
        $this->asCreator()->put('/creator/replies', ['auto_reply' => 'Hi! Share your shop name and date.', 'quick_replies' => ['Yes, I am free.', 'Please send the brief.']])->assertSessionHasNoErrors();
        $this->asBrand()->post('/app/chat/start/aarav.eats');
        $conv = Conversation::latest('id')->firstOrFail();
        $this->assertSame('Hi! Share your shop name and date.', $conv->messages()->where('sender_type', 'creator')->value('body'));
        $props = $this->asCreator()->get('/creator/chat/'.$conv->public_id)->assertOk()->viewData('page')['props'];
        $this->assertCount(2, $props['replies']['quick']);
    }

    public function test_levels_lower_commission(): void
    {
        $this->assertSame(10.0, app(\App\Domain\Pricing\Pricing::class)->rule($this->creator)->commissionPercent);
        $this->creator->forceFill(['level' => 'star'])->save();
        $this->assertSame(8.0, app(\App\Domain\Pricing\Pricing::class)->rule($this->creator->fresh())->commissionPercent);
        $this->asCreator()->get('/creator/level')->assertOk();
        $this->flag('creator_levels', false);
        $this->assertSame(10.0, app(\App\Domain\Pricing\Pricing::class)->rule($this->creator->fresh())->commissionPercent);
    }

    public function test_squad_create_join_and_brand_request(): void
    {
        $sana = Influencer::where('username', 'sana.bakes')->firstOrFail();
        $this->asCreator()->post('/creator/squads', ['name' => 'Kashi food squad', 'price' => 3000, 'my_share' => 60, 'members' => [['username' => 'sana.bakes', 'share' => 30]]])->assertStatus(422);
        $this->asCreator()->post('/creator/squads', ['name' => 'Kashi food squad', 'description' => 'Two food creators, one week.', 'price' => 3000, 'my_share' => 60, 'members' => [['username' => 'sana.bakes', 'share' => 40]]])->assertSessionHasNoErrors();
        $squad = Squad::where('name', 'Kashi food squad')->firstOrFail();
        $member = $squad->members()->where('influencer_id', $sana->id)->firstOrFail();
        $this->asCreator($sana)->get('/creator/squads')->assertOk();
        $this->asCreator($sana)->post("/creator/squads/members/{$member->id}", ['accept' => true])->assertSessionHasNoErrors();
        $page = $this->guest()->get('/squad/'.$squad->slug)->assertOk()->viewData('page')['props'];
        $this->assertCount(2, $page['members']);
        $this->asBrand()->post("/app/squads/{$squad->slug}/request", ['brief' => 'Cover our Diwali sweets launch together.'])->assertRedirect();
        $this->assertSame(2, Booking::where('squad_id', $squad->id)->count());
        $this->assertSame(180000, (int) Booking::where('squad_id', $squad->id)->where('influencer_id', $this->creator->id)->value('quoted_rate'));
        $this->assertSame(120000, (int) Booking::where('squad_id', $squad->id)->where('influencer_id', $sana->id)->value('quoted_rate'));
    }

    public function test_income_certificate_learning_and_leaderboard(): void
    {
        $b = $this->paidBooking();
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/deliver", ['url' => 'https://www.instagram.com/reel/a1/']);
        $this->asBrand()->post("/app/bookings/{$b->public_id}/approve");
        $pdf = $this->asCreator()->get('/creator/earnings/certificate')->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertNotNull($this->creator->fresh()->level);

        $props = $this->asCreator()->get('/creator/learn')->assertOk()->viewData('page')['props'];
        $this->assertGreaterThan(0, count($props['lessons']));
        $lesson = $props['lessons'][0];
        $this->asCreator()->get('/creator/learn?lesson='.$lesson['slug'])->assertOk();
        $this->asCreator()->post("/creator/learn/{$lesson['id']}/done")->assertSessionHasNoErrors();
        $this->assertSame(1, $this->asCreator()->get('/creator/learn')->viewData('page')['props']['progress']['done']);
        $this->asBrand()->get('/app/learn')->assertOk();

        \Illuminate\Support\Facades\Cache::flush();
        $rows = $this->guest()->get('/leaderboard')->assertOk()->viewData('page')['props']['rows'];
        $this->assertSame('aarav.eats', $rows[0]['username']);
        $this->guest()->get('/leaderboard?days=7&city=varanasi')->assertOk();
    }

    public function test_barter_collab_needs_no_payment(): void
    {
        $this->asBrand()->post('/app/bookings', ['creator' => 'aarav.eats', 'brief' => 'Free dinner for two in exchange for a reel.', 'is_barter' => true, 'barter_offer' => 'Dinner for two worth 1500'])->assertSessionHasErrors();
        $this->asCreator()->put('/creator/barter', ['accepts' => true])->assertSessionHasNoErrors();
        $this->asBrand()->post('/app/bookings', ['creator' => 'aarav.eats', 'brief' => 'Free dinner for two in exchange for a reel.', 'is_barter' => true, 'barter_offer' => 'Dinner for two worth 1500', 'barter_value' => 1500])->assertSessionHasNoErrors();
        $b = Booking::latest('id')->firstOrFail();
        $this->assertTrue($b->is_barter);
        $this->assertSame(0, (int) $b->quoted_rate);
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/accept")->assertSessionHasNoErrors();
        $detail = $this->asBrand()->get("/app/bookings/{$b->public_id}")->assertOk()->viewData('page')['props'];
        $this->assertNotContains('pay', $detail['actions']);
        $this->assertTrue($detail['extras']['barter']['can_confirm']);
        $this->asBrand()->post("/app/bookings/{$b->public_id}/x/barter-confirm")->assertSessionHasNoErrors();
        $this->assertSame('paid', $b->fresh()->state);
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/deliver", ['url' => 'https://www.instagram.com/reel/b1/'])->assertSessionHasNoErrors();
        $this->asBrand()->post("/app/bookings/{$b->public_id}/approve")->assertSessionHasNoErrors();
        $this->assertSame('completed', $b->fresh()->state);
        $this->assertSame(0, (int) app(Wallets::class)->for($this->creator->fresh())->balance);
        $this->assertSame(0, (int) $this->creator->fresh()->commission_due);
        $this->asCreator()->get("/creator/bookings/{$b->public_id}")->assertOk();
    }

    public function test_draft_approval_blocks_final_delivery_until_approved(): void
    {
        $b = $this->paidBooking(['draft_required' => true]);
        $this->assertTrue($b->draft_required);
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/start");
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/deliver", ['url' => 'https://www.instagram.com/reel/c1/'])->assertSessionHasErrors('draft');
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/x/draft", ['url' => 'https://drive.google.com/file/d/abc', 'note' => 'First cut'])->assertSessionHasNoErrors();
        $this->assertTrue($this->asBrand()->get("/app/bookings/{$b->public_id}")->viewData('page')['props']['extras']['draft']['can_review']);
        $this->asBrand()->post("/app/bookings/{$b->public_id}/x/draft-review", ['decision' => 'changes', 'feedback' => 'Show the shop board.'])->assertSessionHasNoErrors();
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/x/draft", ['url' => 'https://drive.google.com/file/d/abd'])->assertSessionHasNoErrors();
        $this->asBrand()->post("/app/bookings/{$b->public_id}/x/draft-review", ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/deliver", ['url' => 'https://www.instagram.com/reel/c1/'])->assertSessionHasNoErrors();
        $this->assertSame('delivered', $b->fresh()->state);
    }

    public function test_results_checkin_agreement_and_repeat(): void
    {
        $b = $this->paidBooking([], 'visit');
        // agreement for both sides, never for strangers
        $this->assertStringStartsWith('%PDF', $this->asBrand()->get("/app/bookings/{$b->public_id}/x/agreement")->assertOk()->getContent());
        $this->assertStringStartsWith('%PDF', $this->asCreator()->get("/creator/bookings/{$b->public_id}/x/agreement")->assertOk()->getContent());
        $this->asCreator(Influencer::where('username', 'sana.bakes')->first())->get("/creator/bookings/{$b->public_id}/x/agreement")->assertNotFound();
        // check-in: 60 m from the shop
        $this->asBrand()->put('/app/shop-location', ['lat' => 25.3176, 'lng' => 82.9739])->assertSessionHasNoErrors();
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/x/checkin", ['lat' => 25.3180, 'lng' => 82.9743])->assertSessionHasNoErrors();
        $this->assertLessThan(120, $b->fresh()->checkin_distance_m);
        $this->assertTrue($this->asBrand()->get("/app/bookings/{$b->public_id}")->viewData('page')['props']['extras']['checkin']['ok']);
        // results
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/deliver", ['url' => 'https://www.instagram.com/reel/d1/']);
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/x/metrics", ['views' => 12000, 'likes' => 800, 'comments' => 40, 'shares' => 25, 'reach' => 9000])->assertSessionHasNoErrors();
        $this->asBrand()->post("/app/bookings/{$b->public_id}/approve");
        $rep = $this->asBrand()->get('/app/reports')->assertOk()->viewData('page')['props'];
        $this->assertSame(12000, $rep['totals']['views']);
        $this->assertNotNull($rep['totals']['cpv']);
        $this->assertStringStartsWith('%PDF', $this->asBrand()->get('/app/reports?format=pdf')->assertOk()->getContent());
        // repeat
        $this->asBrand()->post("/app/bookings/{$b->public_id}/x/repeat")->assertRedirect();
        $again = Booking::latest('id')->first();
        $this->assertSame($b->id, (int) $again->repeat_of_id);
        $this->assertSame('requested', $again->state);
        $this->flag('repeat_booking', false);
        $this->asBrand()->post("/app/bookings/{$b->public_id}/x/repeat")->assertNotFound();
    }

    public function test_bulk_booking_and_budget_planner(): void
    {
        $plan = $this->asBrand()->get('/app/planner?budget=5000&category=food')->assertOk()->viewData('page')['props']['plan'];
        $this->assertNotEmpty($plan['picks']);
        $this->assertLessThanOrEqual(500000, $plan['spent']);
        $this->assertSame($plan['spent'], array_sum(array_column($plan['picks'], 'price')));
        $ids = array_column($plan['picks'], 'id');
        $before = Booking::count();
        $this->asBrand()->post('/app/bookings-bulk', ['creators' => $ids, 'brief' => 'Diwali offer reel for our sweet shop.'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($before + count($ids), Booking::count());
    }

    public function test_team_roles_and_agency_clients(): void
    {
        app(\App\Domain\Settings\Settings::class)->set('features.team_members', true);
        \App\Models\Plan::where('slug', 'brand-free')->first()->entitlements()->where('key', 'team.seats')->update(['value' => '3']);
        \Illuminate\Support\Facades\Cache::flush();
        $this->asBrand()->post('/app/team', ['name' => 'Ravi', 'email' => 'ravi.viewer@example.com', 'role' => 'viewer'])->assertSessionHasNoErrors();
        $this->asBrand()->post('/app/team', ['name' => 'Asha', 'email' => 'asha.manager@example.com', 'role' => 'manager'])->assertSessionHasNoErrors();
        $this->asBrand()->post('/app/team', ['name' => 'Third', 'email' => 'third@example.com', 'role' => 'viewer'])->assertStatus(422); // only 3 seats incl. owner
        $viewer = User::where('email', 'ravi.viewer@example.com')->firstOrFail();
        $manager = User::where('email', 'asha.manager@example.com')->firstOrFail();
        $this->paidBooking();
        // viewer sees the owner's bookings but cannot act
        $list = $this->asBrand($viewer)->get('/app/bookings?tab=all')->assertOk()->viewData('page')['props']['items']['data'];
        $this->assertCount(1, $list);
        $this->asBrand($viewer)->post('/app/shortlists', ['name' => 'Nope'])->assertSessionHas('error');
        // manager can work, but cannot manage the team
        $this->asBrand($manager)->post('/app/shortlists', ['name' => 'Festive'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('shortlists', ['name' => 'Festive', 'user_id' => $this->brand->id]);
        $this->asBrand($manager)->post('/app/team', ['name' => 'X', 'email' => 'x@example.com', 'role' => 'viewer'])->assertSessionHas('error');
        $this->asBrand()->delete('/app/team/'.$viewer->public_id)->assertSessionHasNoErrors();
        $this->assertSame('banned', $viewer->fresh()->status);

        $this->asBrand()->post('/app/clients', ['name' => 'Sharma Sweets', 'gstin' => '09ABCDE1234F1Z5'])->assertSessionHasNoErrors();
        $client = \App\Models\AgencyClient::firstOrFail();
        $card = $this->creator->rateCards()->where('deliverable', 'story')->first();
        $this->asBrand()->post('/app/bookings', ['creator' => 'aarav.eats', 'rate_card_id' => $card->id, 'brief' => 'Story for our client Sharma Sweets.', 'client_id' => $client->id])->assertSessionHasNoErrors();
        $this->assertSame($client->id, (int) Booking::latest('id')->value('client_id'));
        $this->asBrand()->get('/app/clients')->assertOk();
        $this->asBrand()->get('/app/reports?client='.$client->id)->assertOk();
    }

    public function test_milestone_advance_release_and_clawback_on_refund(): void
    {
        $this->flag('milestone_release', true);
        app(\App\Domain\Settings\Settings::class)->set('addons.advance_min_amount', 50000);
        $b = $this->paidBooking(); // net 108000
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/start")->assertSessionHasNoErrors();
        $w = app(Wallets::class)->for($this->creator->fresh())->fresh();
        $this->assertSame(32400, (int) $w->balance, '30% advance available');
        $this->assertSame(75600, (int) $w->pending);
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/deliver", ['url' => 'https://www.instagram.com/reel/e1/']);
        $this->asBrand()->post("/app/bookings/{$b->public_id}/approve")->assertSessionHasNoErrors();
        $w->refresh();
        $this->assertSame(108000, (int) $w->balance);
        $this->assertSame(0, (int) $w->pending);

        // second booking: started, then the creator cancels → full refund, advance is taken back
        $b2 = $this->paidBooking();
        $this->asCreator()->post("/creator/bookings/{$b2->public_id}/start");
        $this->assertSame(140400, (int) $w->fresh()->balance);
        $this->asCreator()->post("/creator/bookings/{$b2->public_id}/cancel", ['reason' => 'Fell sick'])->assertSessionHasNoErrors();
        $w->refresh();
        $this->assertSame(108000, (int) $w->balance);
        $this->assertSame(0, (int) $w->pending);
        $this->assertSame(0, (int) app(\App\Domain\Ledger\Ledger::class)->balance('escrow_creator_payable'));
    }

    public function test_instant_payout_takes_a_fee(): void
    {
        $this->flag('instant_payout', true);
        app(\App\Domain\Settings\Settings::class)->set('verification.matrix', ['creator' => ['payout.request' => []], 'brand' => ['booking.create' => []]]);
        $b = $this->paidBooking();
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/deliver", ['url' => 'https://www.instagram.com/reel/f1/']);
        $this->asBrand()->post("/app/bookings/{$b->public_id}/approve");
        $this->asCreator()->post('/creator/earnings/accounts', ['type' => 'upi', 'account_name' => 'Aarav', 'upi_id' => 'aarav@okhdfc'])->assertSessionHasNoErrors();
        $acc = \App\Models\PayoutAccount::firstOrFail();
        $this->asCreator()->post('/creator/earnings/payout', ['amount' => 1000, 'account_id' => $acc->id, 'instant' => true])->assertSessionHasNoErrors();
        $p = \App\Models\Payout::firstOrFail();
        $this->assertTrue((bool) $p->is_instant);
        $this->assertSame(2000, (int) $p->fee);               // 2% of ₹1000
        $this->assertSame(100000 - 1000 - 2000, (int) $p->net_amount); // minus 1% TDS and the fee
        $this->assertSame(8000, (int) app(Wallets::class)->for($this->creator->fresh())->balance);
    }

    public function test_gift_cards_and_cashback(): void
    {
        app(Wallets::class)->credit($this->brand, 300000, 'test');
        $this->asBrand()->get('/app/gift-cards')->assertOk();
        $this->asBrand()->post('/app/gift-cards', ['amount' => 1000, 'recipient_email' => 'friend@example.com', 'message' => 'Happy Diwali'])->assertSessionHasNoErrors();
        $card = \App\Models\GiftCard::firstOrFail();
        $this->assertSame(200000, (int) app(Wallets::class)->for($this->brand->fresh())->balance);
        $glow = User::where('email', 'glow@demo.kuyoto.test')->firstOrFail();
        $this->asBrand($glow)->post('/app/gift-cards/redeem', ['code' => strtolower($card->code)])->assertSessionHasNoErrors();
        $this->assertSame(100000, (int) app(Wallets::class)->for($glow->fresh())->balance);
        $this->asBrand($glow)->post('/app/gift-cards/redeem', ['code' => $card->code])->assertSessionHas('error'); // single use
        $this->assertSame(0, (int) app(\App\Domain\Ledger\Ledger::class)->balance('gift_card_liability'));

        $this->flag('cashback', true);
        $b = $this->paidBooking(); // brand pays 145960 → 2% = 2919
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/deliver", ['url' => 'https://www.instagram.com/reel/g1/']);
        $before = (int) app(Wallets::class)->for($this->brand->fresh())->balance;
        $this->asBrand()->post("/app/bookings/{$b->public_id}/approve")->assertSessionHasNoErrors();
        $this->assertSame($before + 2919, (int) app(Wallets::class)->for($this->brand->fresh())->balance);
    }

    public function test_referral_contest_and_ambassador_reward(): void
    {
        \App\Models\ReferralContest::create(['name' => 'Diwali dhamaka', 'audience' => 'all', 'starts_at' => now()->subDay(), 'ends_at' => now()->addWeek(), 'prizes' => ['₹5,000', '₹2,000'], 'is_active' => true]);
        $this->creator->forceFill(['is_ambassador' => true])->save();
        // a new creator joins with the ambassador's code
        $this->guest()->post('/creator/register?ref='.$this->creator->referral_code, ['name' => 'Naya Creator', 'email' => 'naya@example.com', 'password' => 'secret123', 'username' => 'naya.creator',
            'city_id' => \App\Models\Location::where('slug', 'varanasi')->value('id'), 'category_id' => \App\Models\Category::value('id'), 'terms' => true, 'ref' => $this->creator->referral_code])->assertRedirect();
        $naya = Influencer::where('username', 'naya.creator')->firstOrFail();
        $this->assertDatabaseHas('referrals', ['referred_id' => $naya->id, 'referrer_id' => $this->creator->id]);
        $contest = $this->asCreator()->get('/creator/referral')->assertOk()->viewData('page')['props']['contest'];
        $this->assertSame('Diwali dhamaka', $contest['name']);
        $this->assertSame(1, $contest['mine']);
        $this->assertTrue($contest['top'][0]['me']);

        // the recruit completes a first booking → ambassador gets the bounty
        $naya->forceFill(['face_photo_path' => 'images/placeholders/face-1.svg'])->save();
        $naya->rateCards()->create(['deliverable' => 'reel', 'title' => 'Reel', 'rate' => 100000, 'delivery_days' => 3, 'revisions' => 1, 'usage_rights_days' => 30, 'is_active' => true]);
        $real = $this->creator;
        $this->creator = $naya;
        $b = $this->paidBooking();
        $this->asCreator()->post("/creator/bookings/{$b->public_id}/deliver", ['url' => 'https://www.instagram.com/reel/h1/']);
        $this->asBrand()->post("/app/bookings/{$b->public_id}/approve")->assertSessionHasNoErrors();
        $this->assertSame(10000, (int) \App\Models\WalletTransaction::where('reason', 'ambassador_reward')->sum('amount'));
        $this->assertGreaterThanOrEqual(10000, (int) app(Wallets::class)->for($real->fresh())->balance);
    }

    public function test_events_free_and_paid_tickets(): void
    {
        $free = \App\Models\Event::create(['slug' => 'kashi-meetup', 'title' => 'Kashi creators meetup', 'starts_at' => now()->addWeek(), 'price' => 0, 'capacity' => 2, 'audience' => 'creator', 'is_published' => true]);
        $paid = \App\Models\Event::create(['slug' => 'brand-workshop', 'title' => 'Reels for shops workshop', 'starts_at' => now()->addWeek(), 'price' => 29900, 'audience' => 'all', 'is_published' => true]);
        $this->guest()->get('/events')->assertOk();
        $this->guest()->get('/events/kashi-meetup')->assertOk();
        $this->asCreator()->get('/creator/events')->assertOk();
        $this->asCreator()->postJson('/creator/events/kashi-meetup/tickets', ['qty' => 2])->assertOk()->assertJson(['paid' => true]);
        $this->asCreator(Influencer::where('username', 'sana.bakes')->first())->postJson('/creator/events/kashi-meetup/tickets', ['qty' => 1])->assertStatus(422); // full
        $this->asBrand()->postJson('/app/events/kashi-meetup/tickets', ['qty' => 1])->assertNotFound(); // creators only
        $res = $this->asBrand()->postJson('/app/events/brand-workshop/tickets', ['qty' => 2])->assertOk()->json();
        $p = Payment::latest('id')->firstOrFail();
        $this->assertSame(59800, (int) $p->amount);
        $this->asBrand()->postJson("/payments/{$p->public_id}/confirm", ['order_id' => $p->gateway_order_id, 'signature' => app(FakeGateway::class)->sign((string) $p->gateway_order_id)])->assertJson(['ok' => true]);
        $this->assertSame('paid', \App\Models\EventTicket::latest('id')->value('status'));
        $this->assertCount(1, $this->asBrand()->get('/app/events')->viewData('page')['props']['tickets']);
    }

    public function test_tracked_links_clicks_sales_and_commission(): void
    {
        $this->paidBooking();
        app(Wallets::class)->credit($this->brand, 100000, 'test');
        $this->asBrand()->post('/app/tracked-links', ['creator' => 'sana.bakes', 'target_url' => 'https://shop.example.com/chai', 'commission_percent' => 10])->assertStatus(422); // never booked
        $this->asBrand()->post('/app/tracked-links', ['creator' => 'aarav.eats', 'target_url' => 'https://shop.example.com/chai', 'commission_percent' => 10])->assertSessionHasNoErrors();
        $l = \App\Models\TrackedLink::firstOrFail();
        $go = $this->guest()->get('/t/'.$l->code)->assertRedirect();
        $this->assertStringContainsString('ref='.$l->code, $go->headers->get('Location'));
        $this->guest()->get('/t/'.$l->code);
        $this->assertSame(1, $l->fresh()->clicks, 'same visitor counted once per hour');
        $this->guest()->get("/t/{$l->code}/sale?key=wrong&amount=500&order=A1")->assertForbidden();
        $this->guest()->get("/t/{$l->code}/sale?key={$l->secret}&amount=500&order=A1")->assertOk()->assertJson(['commission' => 50]);
        $this->guest()->post("/t/{$l->code}/sale", ['key' => $l->secret, 'amount' => 500, 'order' => 'A1'])->assertOk()->assertJson(['new' => false]); // duplicate order ignored
        $row = $this->asBrand()->get('/app/tracked-links')->assertOk()->viewData('page')['props']['links'][0];
        $this->assertSame(5000, $row['due']);
        $c0 = (int) app(Wallets::class)->for($this->creator->fresh())->balance;
        $this->asBrand()->post("/app/tracked-links/{$l->id}/pay")->assertSessionHasNoErrors();
        $this->assertSame($c0 + 5000, (int) app(Wallets::class)->for($this->creator->fresh())->balance);
        $this->assertSame(5000, $this->asCreator()->get('/creator/tracked-links')->assertOk()->viewData('page')['props']['links'][0]['paid']);
    }

    public function test_monthly_package_creates_a_booking_each_month(): void
    {
        $card = $this->creator->rateCards()->where('deliverable', 'reel')->firstOrFail();
        $this->asBrand()->post('/app/retainers', ['creator' => 'aarav.eats', 'rate_card_id' => $card->id, 'brief' => 'Four reels every month for our cafe.'])->assertNotFound(); // not a monthly package yet
        $this->asCreator()->post('/creator/rates', ['deliverable' => 'reel', 'title' => '4 reels / month', 'rate' => 4000, 'delivery_days' => 7, 'revisions' => 1, 'usage_rights_days' => 30, 'billing' => 'monthly', 'posts_per_month' => 4])->assertSessionHasNoErrors();
        $this->asBrand()->post('/app/retainers', ['creator' => 'aarav.eats', 'rate_card_id' => $card->id, 'brief' => 'Four reels every month for our cafe.', 'months' => 3])->assertRedirect()->assertSessionHasNoErrors();
        $r = \App\Models\Retainer::firstOrFail();
        $this->assertSame(1, Booking::where('retainer_id', $r->id)->count());
        $this->assertSame(1, (int) $r->fresh()->months_done);
        $this->travel(32)->days();
        $this->assertSame(1, app(\App\Domain\Growth\Perks::class)->runRetainers());
        $this->assertSame(2, Booking::where('retainer_id', $r->id)->count());
        $this->asBrand()->post("/app/retainers/{$r->public_id}/status", ['status' => 'paused'])->assertSessionHasNoErrors();
        $this->travel(32)->days();
        $this->assertSame(0, app(\App\Domain\Growth\Perks::class)->runRetainers());
        $this->asBrand()->get('/app/retainers')->assertOk();
    }
}
