<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Influencer;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Menu;
use App\Models\SettingHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Superadmin controls must actually change the live site (D4). */
class AdminActionsTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private string $a = '/control-room';

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Admin::forceCreate(['name' => 'A', 'email' => 'a@test.local', 'password' => 'Smoke-Test-123!', 'is_super' => true, 'status' => 'active', 'two_factor_confirmed_at' => now()]);
    }

    private function adm(): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($this->admin, 'admin')->withSession(['admin_2fa' => true, 'admin_seen' => now()->timestamp]);
    }

    private function ok($res)
    {
        $res->assertSessionHasNoErrors();
        $this->assertLessThan(400, $res->getStatusCode(), (string) ($res->exception?->getMessage()));
        $this->assertNull(session('error'));

        return $res;
    }

    public function test_commission_setting_changes_public_price_and_can_be_rolled_back(): void
    {
        $this->assertStringContainsString('₹636', $this->priceOf('aarav.eats')); // ₹500 story at 15% markup
        $this->ok($this->adm()->put($this->a.'/settings/commerce', ['values' => ['brand_markup_percent' => 20]]));
        $this->assertSame(20.0, (float) setting('commerce.brand_markup_percent'));
        // 500 + 100 + 40 + 18% of 140 (25.20) = 665.20
        $this->assertStringContainsString('₹665', $this->priceOf('aarav.eats'));
        $this->adm()->get($this->a.'/settings-history')->assertOk();
        $h = SettingHistory::latest('id')->firstOrFail();
        $this->ok($this->adm()->post(route('admin.settings.rollback', $h)));
        $this->assertSame(15.0, (float) setting('commerce.brand_markup_percent'));
    }

    private function priceOf(string $username): string
    {
        $this->app['auth']->forgetGuards();
        $rates = $this->get('/@'.$username)->assertOk()->viewData('page')['props']['rates'] ?? [];

        return collect($rates)->map(fn ($r) => '₹'.intdiv((int) round(($r['price'] ?? 0) / 100) , 1))->implode(' ');
    }

    public function test_flags_matrix_translations_seo(): void
    {
        $this->ok($this->adm()->put($this->a.'/flags', ['flags' => ['waitlist_mode' => ['enabled' => true]]]));
        $this->assertTrue(feature('waitlist_mode'));
        $this->app['auth']->forgetGuards();
        $this->assertStringContainsString('waitlist_form', $this->get('/')->assertOk()->getContent(), 'waitlist mode shows the waitlist page on /');
        $this->ok($this->adm()->put($this->a.'/flags', ['flags' => ['waitlist_mode' => ['enabled' => false]]]));

        $this->ok($this->adm()->put($this->a.'/verification-rules', ['matrix' => ['creator' => ['payout.request' => ['phone']], 'brand' => ['booking.create' => []]]]));
        $this->assertSame(['phone'], app(\App\Domain\Verification\VerificationRules::class)->requiredFor('payout.request', 'creator'));

        $this->ok($this->adm()->put($this->a.'/translations', ['locale' => 'en', 'values' => ['nav.login' => 'Sign in now']]));
        $this->app['auth']->forgetGuards();
        $this->assertStringContainsString('Sign in now', $this->get('/')->getContent());

        $this->ok($this->adm()->put($this->a.'/seo/files', ['robots' => "User-agent: *\nDisallow: /secret", 'llms' => '', 'title_template' => '{title} · {site}', 'default_description' => 'Test']));
        $this->assertStringContainsString('Disallow: /secret', (string) setting('seo.robots_txt'));
        // Non-production sites always tell search engines to stay out.
        $this->assertStringContainsString('Disallow: /', $this->get('/robots.txt')->getContent());
        $this->ok($this->adm()->post($this->a.'/system/cache'));
    }

    public function test_cms_builder_and_menus(): void
    {
        $this->ok($this->adm()->post($this->a.'/cms/pages', ['title' => 'Diwali offer', 'slug' => 'diwali-offer', 'template' => 'default']));
        $page = Page::where('slug', 'diwali-offer')->firstOrFail();
        $this->adm()->get(route('admin.cms.builder', $page))->assertOk();
        $this->ok($this->adm()->post(route('admin.cms.sections.store', $page), ['type' => 'cta_banner']));
        $this->ok($this->adm()->post(route('admin.cms.sections.store', $page), ['type' => 'faq']));
        $s = PageSection::where('page_id', $page->id)->where('type', 'cta_banner')->firstOrFail();
        $this->ok($this->adm()->put(route('admin.cms.sections.update', $s), ['content' => ['en' => ['title' => 'Diwali dhamaka', 'highlight' => '20% off'], 'hi' => ['title' => 'दिवाली धमाका']], 'settings' => ['background' => 'soft'], 'is_visible' => true]));
        $this->ok($this->adm()->post(route('admin.cms.sections.duplicate', $s)));
        $this->ok($this->adm()->post(route('admin.cms.sections.reorder', $page), ['ids' => PageSection::where('page_id', $page->id)->orderByDesc('id')->pluck('id')->all()]));
        $this->ok($this->adm()->put(route('admin.cms.seo', $page), ['seo' => ['en' => ['title' => 'Diwali offer on Kuyoto', 'description' => 'Festive creator deals.']]]));
        $this->ok($this->adm()->post(route('admin.cms.publish', $page)));
        $this->adm()->get(route('admin.cms.preview', $page))->assertOk();
        $this->app['auth']->forgetGuards();
        $html = $this->get('/diwali-offer')->assertOk()->getContent();
        $this->assertStringContainsString('Diwali dhamaka', $html);
        $this->assertStringContainsString(trim(json_encode('दिवाली धमाका'), '"'), $this->get('/diwali-offer?lang=hi')->getContent()); // page JSON escapes Hindi as \\uXXXX
        $this->ok($this->adm()->post(route('admin.cms.sections.toggle', $s)));
        $this->ok($this->adm()->delete(route('admin.cms.sections.destroy', $s)));

        $menu = Menu::where('location', 'header')->firstOrFail();
        $this->ok($this->adm()->put(route('admin.menus.update', $menu), ['items' => [['label' => ['en' => 'Diwali', 'hi' => 'दिवाली'], 'url' => '/diwali-offer', 'icon' => null, 'parent_index' => null, 'is_visible' => true, 'new_tab' => false]]]));
        $this->app['auth']->forgetGuards();
        \Illuminate\Support\Facades\Cache::flush();
        $this->assertStringContainsString('/diwali-offer', $this->get('/about')->getContent());
    }

    public function test_people_staff_and_money_controls(): void
    {
        $c = Influencer::where('username', 'sana.bakes')->firstOrFail();
        foreach (['verify', 'feature', 'hide', 'unhide', 'strike', 'trust', 'suspend', 'activate'] as $act) {
            $this->ok($this->adm()->post(route('admin.creators.act', [$c, $act]), ['reason' => 'Test reason']));
        }
        $this->assertSame('active', $c->fresh()->status);
        $this->ok($this->adm()->post($this->a.'/finance/wallet-adjust', ['owner_type' => 'influencer', 'owner_id' => $c->id, 'direction' => 'credit', 'amount' => 250, 'reason' => 'Goodwill']));
        $this->assertSame(25000, (int) app(\App\Domain\Ledger\Wallets::class)->for($c->fresh())->balance);
        $this->adm()->get($this->a.'/trust')->assertOk();

        $role = \Spatie\Permission\Models\Role::where('name', 'Support')->where('guard_name', 'admin')->firstOrFail();
        $this->ok($this->adm()->post($this->a.'/staff', ['name' => 'Helper', 'email' => 'helper@test.local', 'password' => 'Helper-Pass-123!', 'role' => $role->name, 'roles' => [$role->name]]));
        $staff = Admin::where('email', 'helper@test.local')->firstOrFail();
        $staff->forceFill(['two_factor_confirmed_at' => now()])->save();
        // Staff sees only permitted modules.
        $this->app['auth']->forgetGuards();
        $as = $this->actingAs($staff, 'admin')->withSession(['admin_2fa' => true, 'admin_seen' => now()->timestamp]);
        $as->get($this->a.'/support')->assertOk();
        $as->get($this->a.'/finance')->assertForbidden();
        $as->get($this->a.'/settings')->assertForbidden();

        $this->ok($this->adm()->post($this->a.'/waitlist/invite', ['count' => 5]));
        $this->ok($this->adm()->post($this->a.'/roles', ['name' => 'Interns', 'permissions' => ['analytics.view']]));
    }

    public function test_blog_post_publish_and_comment(): void
    {
        $this->ok($this->adm()->post($this->a.'/r/blog-category', ['name' => ['en' => 'Guides'], 'slug' => 'guides']));
        $this->ok($this->adm()->post($this->a.'/blog', ['slug' => 'local-creator-guide', 'title' => ['en' => 'How to book a local creator', 'hi' => 'लोकल क्रिएटर कैसे बुक करें'],
            'excerpt' => ['en' => 'A 5 minute guide.'], 'body' => ['en' => '<h2>Start</h2><p>Search by city.</p><script>alert(1)</script>'], 'status' => 'published',
            'blog_category_id' => \App\Models\BlogCategory::value('id'), 'tags' => ['guide', 'local'], 'allow_comments' => true]));
        $post = \App\Models\BlogPost::where('slug', 'local-creator-guide')->firstOrFail();
        $this->adm()->get(route('admin.blog.edit', $post))->assertOk();
        $this->app['auth']->forgetGuards();
        $html = $this->get('/blog/local-creator-guide')->assertOk()->getContent();
        $this->assertStringNotContainsString('alert(1)', $html, 'scripts must be stripped from blog HTML');
        $this->get('/blog')->assertOk();
        $this->get('/blog/category/guides')->assertOk();
        $this->get('/blog/tag/guide')->assertOk();
        $this->get('/sitemap.xml')->assertOk();
        $this->ok($this->postJson('/blog/local-creator-guide/comments', ['name' => 'Ravi', 'email' => 'ravi@example.com', 'body' => 'Very helpful, thanks!']));
        $this->adm()->get($this->a.'/r/comment')->assertOk();
    }
}
