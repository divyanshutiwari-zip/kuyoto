<?php

namespace Tests\Feature;

use App\Domain\Settings\Settings;
use App\Models\Admin;
use App\Models\ShowcaseItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** v1.9: "Our work" library (reels, reviews, case studies, client brands) — admin, public pages, homepage sections, login proof. */
class V19Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        ShowcaseItem::query()->delete(); // start from an empty library (the demo seeder adds samples)
    }

    private function owner()
    {
        $a = Admin::forceCreate(['name' => 'O', 'email' => 'o@test.local', 'password' => 'Smoke-Test-123!', 'is_super' => true, 'status' => 'active', 'two_factor_confirmed_at' => now()]);

        return $this->actingAs($a, 'admin')->withSession(['admin_2fa' => true, 'admin_seen' => now()->timestamp]);
    }

    public function test_owner_adds_items_with_type_specific_checks(): void
    {
        $as = $this->owner();
        $as->get('/control-room/our-work')->assertOk();
        $as->get('/control-room/our-work/new?type=review')->assertOk()->assertInertia(fn ($p) => $p->component('Admin/Showcase/Edit')->where('item.type', 'review'));
        $as->post('/control-room/our-work', ['type' => 'review', 'status' => 'published', 'places' => ['home']])->assertSessionHasErrors(['quote', 'person_name']);
        $as->post('/control-room/our-work', ['type' => 'review', 'status' => 'published', 'quote' => 'Great service', 'person_name' => 'Neha', 'rating' => 5, 'places' => ['home', 'login']])->assertRedirect();
        $as->post('/control-room/our-work', ['type' => 'case_study', 'status' => 'published', 'title' => 'Café opening', 'brand_name' => 'Chai Adda', 'body' => '<p>Story</p><script>alert(1)</script>',
            'metrics' => [['value' => '3x', 'label' => 'walk-ins'], ['value' => '', 'label' => 'empty']], 'places' => ['work', 'home']])->assertRedirect();
        $case = ShowcaseItem::where('type', 'case_study')->firstOrFail();
        $this->assertSame('cafe-opening', $case->slug);
        $this->assertCount(1, $case->metrics);
        $this->assertStringNotContainsString('<script', (string) $case->body);
        $as->post('/control-room/our-work/'.$case->public_id.'/quick', ['is_featured' => true])->assertRedirect();
        $this->assertTrue($case->fresh()->is_featured);
    }

    public function test_public_work_pages_and_homepage_sections(): void
    {
        ShowcaseItem::create(['type' => 'brand', 'brand_name' => 'Sharma Sweets', 'places' => ['home', 'work', 'login']]);
        ShowcaseItem::create(['type' => 'reel', 'title' => 'Mithai reel', 'brand_name' => 'Sharma Sweets', 'reel_url' => 'https://www.instagram.com/reel/ABC123/', 'places' => ['home', 'work']]);
        $case = ShowcaseItem::create(['type' => 'case_study', 'title' => 'Big week', 'brand_name' => 'Chai Adda', 'places' => ['work']]);
        ShowcaseItem::create(['type' => 'review', 'quote' => 'Hidden one', 'person_name' => 'X', 'status' => 'draft', 'places' => ['work']]);
        $this->get('/work')->assertOk()->assertInertia(fn ($p) => $p->component('Public/Work/Index')->has('items.data', 2)->has('brands', 1));
        $this->get('/work?type=reel')->assertInertia(fn ($p) => $p->has('items.data', 1)->where('items.data.0.embed', fn ($e) => str_contains((string) $e, 'instagram.com')));
        $this->get('/work/'.$case->slug)->assertOk()->assertInertia(fn ($p) => $p->where('w.title', 'Big week'));
        $this->get('/work/nope')->assertNotFound();

        $this->artisan('kuyoto:showcase-sections')->assertSuccessful();
        $sections = collect($this->get('/')->viewData('page')['props']['sections'] ?? []);
        $reels = $sections->firstWhere('type', 'showcase_reels');
        $this->assertNotNull($reels, 'reels section on home');
        $this->assertSame('Mithai reel', $reels['data']['items'][0]['title']);
        $this->assertSame('Sharma Sweets', $sections->firstWhere('type', 'showcase_brands')['data']['items'][0]['brand']);
        $this->assertStringContainsString('/work/big-week', $this->get('/sitemap.xml')->getContent());

        app(Settings::class)->set('work.enabled', false);
        $this->get('/work')->assertNotFound();
    }

    public function test_login_shows_owner_selected_proof(): void
    {
        ShowcaseItem::create(['type' => 'brand', 'brand_name' => 'FITZONE', 'places' => ['login']]);
        ShowcaseItem::create(['type' => 'brand', 'brand_name' => 'Not on login', 'places' => ['home']]);
        ShowcaseItem::create(['type' => 'review', 'quote' => 'Paid only after approval', 'person_name' => 'Neha', 'places' => ['login']]);
        $this->get('/login')->assertInertia(fn ($p) => $p->has('side.proof.brands', 1)->where('side.proof.brands.0.brand', 'FITZONE')->where('side.proof.proof.0.quote', 'Paid only after approval'));
        app(Settings::class)->set('work.login_proof', false);
        $this->get('/login')->assertInertia(fn ($p) => $p->where('side.proof', null));
    }
}
