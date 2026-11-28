<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AdSlot;
use App\Models\Campaign;
use App\Models\Conversation;
use App\Models\Influencer;
use App\Models\Location;
use App\Models\Plan;
use App\Models\SupportTicket;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Every day-to-day button in the three apps: submit it, expect no crash and no validation error. */
class ActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $brand;

    private Influencer $creator;

    private Admin $admin;

    private array $problems = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->brand = User::where('email', 'chai@demo.kuyoto.test')->firstOrFail();
        $this->brand->forceFill(['phone' => '9876543210', 'phone_verified_at' => now()])->save();
        $this->creator = Influencer::where('username', 'aarav.eats')->firstOrFail();
        $this->creator->forceFill(['phone' => '9876500000', 'phone_verified_at' => now()])->save();
        $this->admin = Admin::forceCreate(['name' => 'A', 'email' => 'a@test.local', 'password' => 'Smoke-Test-123!', 'is_super' => true, 'status' => 'active', 'two_factor_confirmed_at' => now()]);
    }

    private function as(string $who): static
    {
        $this->app['auth']->forgetGuards();

        return match ($who) {
            'brand' => $this->actingAs($this->brand, 'web'),
            'creator' => $this->actingAs($this->creator, 'influencer'),
            'admin' => $this->actingAs($this->admin, 'admin')->withSession(['admin_2fa' => true, 'admin_seen' => now()->timestamp]),
            default => $this,
        };
    }

    private function hit(string $who, string $method, string $url, array $data = [], bool $json = false): \Illuminate\Testing\TestResponse
    {
        $res = $json ? $this->as($who)->json($method, $url, $data) : $this->as($who)->call($method, $url, $data, [], array_filter($data, fn ($v) => $v instanceof UploadedFile));
        $status = $res->getStatusCode();
        $errs = session('errors')?->getBag('default')->all() ?? [];
        if ($json && $status === 422) {
            $errs = collect($res->json('errors') ?? [])->flatten()->all() ?: [(string) $res->json('message')];
        }
        $flashErr = session('error');
        if ($status >= 400 && ! ($json && $status === 422) || $errs || $flashErr) {
            $e = $res->exception;
            $this->problems[] = sprintf("%-7s %-6s %-48s %s %s", $who, $method, $url, $status, $e && $status >= 500 ? get_class($e).': '.mb_substr($e->getMessage(), 0, 200).' @'.basename($e->getFile()).':'.$e->getLine() : json_encode($errs ?: $flashErr, JSON_UNESCAPED_UNICODE));
        }
        session()->forget(['errors', 'error']);

        return $res;
    }

    public function test_all_everyday_actions(): void
    {
        $city = Location::where('slug', 'varanasi')->value('id');
        $img = fn (string $n = 'p.jpg') => UploadedFile::fake()->image($n, 800, 800);

        // ---------- Creator ----------
        $this->hit('creator', 'PUT', '/creator/profile', ['name' => 'Aarav Mishra', 'bio' => str_repeat('Food creator from Varanasi. ', 4), 'city_id' => $city, 'gender' => 'male', 'languages' => ['Hindi', 'English'], 'categories' => [\App\Models\Category::value('id')], 'primary' => \App\Models\Category::value('id')]);
        $this->hit('creator', 'POST', '/creator/profile/photo', ['photo' => $img()]);
        $this->hit('creator', 'POST', '/creator/profile/socials', ['platform' => 'youtube', 'handle' => 'aaraveats', 'followers' => 12000]);
        $this->hit('creator', 'POST', '/creator/profile/availability', ['from' => now()->addDays(3)->toDateString(), 'to' => now()->addDays(5)->toDateString(), 'reason' => 'Wedding']);
        $this->hit('creator', 'PUT', '/creator/profile/audience', ['cities' => [['city' => 'Varanasi', 'pct' => 60]]]);
        $this->hit('creator', 'POST', '/creator/rates', ['deliverable' => 'post', 'title' => 'Static post', 'rate' => 800, 'delivery_days' => 2, 'revisions' => 1, 'usage_rights_days' => 30]);
        $this->hit('creator', 'POST', '/creator/rates/extras', ['kind' => 'rush', 'label' => '24h delivery', 'amount' => 300]);
        $this->hit('creator', 'POST', '/creator/portfolio', ['url' => 'https://www.instagram.com/reel/Cabc123/', 'type' => 'reel', 'caption' => 'Chai review']);
        $this->hit('creator', 'PUT', '/creator/dashboard-prefs', ['widgets' => ['earnings', 'requests'], 'hidden' => ['tips']]);
        $this->hit('creator', 'POST', '/creator/verification', ['type' => 'kyc', 'pan' => 'ABCDE1234F', 'name_on_pan' => 'Aarav Mishra', 'document' => $img('pan.jpg')]);
        $this->hit('creator', 'POST', '/creator/support', ['subject' => 'Payout question', 'category' => 'payout', 'body' => 'When will my payout arrive?']);
        $t = SupportTicket::latest('id')->first();
        if ($t) {
            $this->hit('creator', 'GET', route('creator.support.show', $t));
            $this->hit('creator', 'POST', route('creator.support.reply', $t), ['body' => 'Any update?']);
            $this->hit('admin', 'GET', route('admin.support.show', $t));
        }
        $this->hit('creator', 'PUT', '/creator/settings/preferences', ['theme' => 'dark', 'accent' => '#FF6B6B', 'locale' => 'hi']);
        $this->hit('creator', 'PUT', '/creator/settings/preferences', ['locale' => 'en']);
        $this->hit('creator', 'POST', '/creator/notifications/read');
        $this->hit('creator', 'POST', '/creator/tool/trial');
        foreach (['/creator/tool', '/creator/tool/content', '/creator/tool/deals', '/creator/tool/invoices', '/creator/tool/ledger', '/creator/tool/tasks', '/creator/tool-media-kit', '/creator/tool-analytics'] as $u) {
            $this->hit('creator', 'GET', $u)->assertOk();
        }
        $this->hit('creator', 'POST', '/creator/tool/tasks', ['title' => 'Shoot chai reel', 'due_at' => now()->addDay()->format('Y-m-d H:i')]);
        $this->hit('creator', 'POST', '/creator/tool/content', ['title' => 'Kulhad chai reel', 'platform' => 'instagram', 'status' => 'idea']);
        $this->hit('creator', 'POST', '/creator/tool/deals', ['brand_name' => 'Chai Adda', 'title' => 'Opening reel', 'value' => 1500, 'stage' => 'lead']);
        $this->hit('creator', 'POST', '/creator/tool/ledger', ['kind' => 'income', 'category' => 'Brand deal', 'amount' => 1500, 'occurred_on' => now()->toDateString(), 'note' => 'Advance']);
        $this->hit('creator', 'POST', '/creator/tool/invoices', ['client_name' => 'Chai Adda', 'status' => 'draft', 'issued_on' => now()->toDateString(), 'items' => [['label' => 'Reel', 'qty' => 1, 'rate' => 1500]]]);
        $this->hit('creator', 'PUT', '/creator/tool-media-kit', ['headline' => 'Varanasi food creator', 'sections' => ['stats', 'work', 'rates'], 'is_public' => true]);
        $this->hit('creator', 'GET', '/creator/tool-analytics')->assertOk();
        if ($kit = \App\Models\MediaKit::value('slug')) {
            $this->hit('guest', 'GET', '/kit/'.$kit)->assertOk();
        }
        if ($plan = Plan::where('slug', 'creator-pro')->first()) {
            $this->hit('creator', 'POST', route('creator.plan.subscribe', $plan), [], true);
        }

        // ---------- Brand ----------
        $this->hit('brand', 'PUT', '/app/settings/profile', ['name' => 'Chai Owner', 'phone' => '9876543210', 'business_name' => 'Chai Adda', 'brand_type' => 'restaurant', 'city_id' => $city]);
        $this->hit('brand', 'POST', '/app/shortlists', ['name' => 'Diwali picks']);
        $this->hit('brand', 'POST', '/app/shortlists/toggle', ['creator' => $this->creator->public_id], true);
        $this->hit('brand', 'GET', '/app/shortlists')->assertOk();
        $this->hit('brand', 'GET', '/app/compare?ids='.$this->creator->public_id.','.Influencer::where('username', 'sana.bakes')->value('public_id'))->assertOk();
        $this->hit('brand', 'GET', '/app/discover?q=food&city=varanasi&sort=price_low')->assertOk();
        $this->hit('brand', 'POST', '/app/saved-searches', ['name' => 'Food in Varanasi', 'query' => ['category' => 'food', 'city' => 'varanasi']]);
        $this->hit('brand', 'POST', '/app/chat/start/'.$this->creator->username);
        $conv = Conversation::latest('id')->first();
        if ($conv) {
            $this->hit('brand', 'POST', route('brand.chat.send', $conv), ['body' => 'Hi! Call me on 9876543210 or mail a@b.com'], true);
            $this->assertStringNotContainsString('9876543210', (string) $conv->messages()->latest('id')->value('body'), 'phone numbers must be masked in chat');
            $this->hit('brand', 'GET', route('brand.chat.show', $conv))->assertOk();
            $this->hit('brand', 'GET', route('brand.chat.poll', $conv), [], true)->assertOk();
            $this->hit('creator', 'GET', route('creator.chat.show', $conv))->assertOk();
            $this->hit('creator', 'POST', route('creator.chat.send', $conv), ['body' => 'Sure, let us talk here.'], true);
        } else {
            $this->problems[] = 'chat/start did not create a conversation';
        }
        $this->hit('brand', 'POST', '/app/campaigns', ['title' => 'Diwali chai launch', 'type' => 'open', 'description' => 'Looking for 3 food creators in Varanasi for a Diwali special.', 'budget_min' => 500, 'budget_max' => 3000, 'city_id' => $city, 'deliverables' => [['type' => 'reel', 'qty' => 1]], 'apply_by' => now()->addDays(10)->toDateString()]);
        $camp = Campaign::latest('id')->first();
        if ($camp) {
            $this->hit('brand', 'GET', route('brand.campaigns.show', $camp))->assertOk();
            $this->hit('brand', 'GET', route('brand.campaigns.edit', $camp))->assertOk();
            $this->hit('brand', 'POST', route('brand.campaigns.status', $camp), ['status' => 'live']);
            $this->hit('brand', 'POST', route('brand.campaigns.invite', $camp), ['creators' => [$this->creator->public_id]]);
            $this->hit('creator', 'GET', '/creator/campaigns')->assertOk();
            $this->hit('creator', 'GET', route('creator.campaigns.show', $camp))->assertOk();
            $this->hit('creator', 'POST', route('creator.campaigns.apply', $camp), ['pitch' => 'I cover every chai spot in Varanasi, would love this.', 'quote' => 1200]);
            if ($app = $camp->applications()->first()) {
                $this->hit('brand', 'POST', route('brand.campaigns.application', [$camp, $app]), ['action' => 'shortlist']);
                $this->hit('brand', 'POST', route('brand.campaigns.application', [$camp, $app]), ['action' => 'hire']);
            } else {
                $this->problems[] = 'campaign apply created no application';
            }
        } else {
            $this->problems[] = 'campaign was not created';
        }
        $this->hit('brand', 'POST', '/app/ads', ['ad_slot_id' => AdSlot::where('key', 'directory_top')->value('id'), 'title' => 'Chai Adda — Diwali offer', 'target_url' => 'https://example.com/chai', 'image' => UploadedFile::fake()->image('ad.jpg', 1200, 300), 'starts_on' => now()->addDay()->toDateString(), 'ends_on' => now()->addDays(4)->toDateString()]);
        $this->hit('brand', 'GET', '/app/ads')->assertOk();
        $this->hit('brand', 'POST', '/app/support', ['subject' => 'Invoice', 'category' => 'payment', 'body' => 'Need GST invoice.']);
        $this->hit('brand', 'POST', '/app/verification', ['type' => 'gst', 'gstin' => '09ABCDE1234F1Z5', 'document' => $img('gst.jpg')]);
        $this->hit('brand', 'POST', '/app/report', ['type' => 'creator', 'id' => $this->creator->public_id, 'reason' => 'fake', 'details' => 'Follower count looks inflated to me.']);
        $this->hit('brand', 'PUT', '/app/settings/security', ['current_password' => 'password', 'password' => 'newpass123', 'password_confirmation' => 'newpass123']);
        if ($plan = Plan::where('slug', 'brand-growth')->first()) {
            $this->hit('brand', 'POST', route('brand.plan.subscribe', $plan), [], true);
        }

        // ---------- Public ----------
        $this->hit('guest', 'POST', '/waitlist', ['name' => 'Ravi', 'email' => 'ravi@example.com', 'role' => 'creator', 'city' => 'Ballia', 'consent' => true]);
        $this->hit('guest', 'POST', '/forms/contact', ['data' => ['name' => 'Ravi', 'email' => 'ravi@example.com', 'topic' => 'Brand', 'message' => 'Hello there']], true);
        $this->hit('guest', 'POST', '/newsletter', ['email' => 'news@example.com'], true);
        $this->hit('guest', 'POST', '/forgot-password/creator', ['email' => $this->creator->email]);
        $this->hit('guest', 'POST', '/locations/suggest', ['name' => 'Rasra', 'state' => 'Uttar Pradesh'], true);
        $this->hit('guest', 'GET', '/creators?category=food&sort=rating')->assertOk();
        $this->hit('guest', 'GET', '/varanasi/food-influencers')->assertOk();
        $this->hit('guest', 'GET', '/lang/hi');
        $this->hit('guest', 'GET', '/')->assertOk();

        // ---------- Admin ----------
        $a = '/control-room';
        $this->hit('admin', 'POST', route('admin.themes.activate', Theme::where('slug', 'diwali')->firstOrFail()));
        $this->assertTrue((bool) Theme::where('slug', 'diwali')->value('is_active'));
        $this->assertStringContainsString('255 194 51', $this->get('/')->getContent(), 'Diwali brand colour must be in the page CSS after activation');
        $this->hit('admin', 'POST', $a.'/r/coupon', ['code' => 'DIWALI10', 'type' => 'percent', 'value' => 10, 'applies_to' => 'booking', 'audience' => 'all', 'per_user_limit' => 1, 'is_active' => true]);
        $this->hit('admin', 'POST', $a.'/r/location', ['name' => 'Ballia Town', 'slug' => 'ballia-town', 'type' => 'town', 'is_approved' => true]);
        $this->hit('admin', 'POST', $a.'/r/redirect', ['from_path' => '/old', 'to_url' => '/creators', 'status_code' => 301, 'is_active' => true]);
        $this->hit('admin', 'GET', $a.'/search?q=aarav', [], true)->assertOk();
        $this->hit('admin', 'GET', $a.'/lookup/creators?q=aar', [], true)->assertOk();
        $this->hit('admin', 'GET', $a.'/creators/'.$this->creator->public_id)->assertOk();
        $this->hit('admin', 'GET', $a.'/brands/'.$this->brand->public_id)->assertOk();
        $this->hit('admin', 'GET', $a.'/finance/calculator?rate=500', [], true)->assertOk();
        $this->hit('admin', 'GET', $a.'/waitlist/export')->assertOk();
        $this->hit('admin', 'GET', $a.'/finance/tds.csv')->assertOk();
        $this->hit('admin', 'GET', $a.'/cms/pages/1/preview')->assertOk();

        @file_put_contents(storage_path('logs/actions-report.txt'), implode("\n", $this->problems));
        fwrite(STDERR, "\n---- ACTIONS WITH PROBLEMS (".count($this->problems).") ----\n".implode("\n", $this->problems)."\n");
        $this->assertSame([], $this->problems);
    }
}
