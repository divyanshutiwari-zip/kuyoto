<?php

namespace Tests\Feature;

use App\Domain\Maintenance\SiteDoctor;
use App\Domain\Settings\Settings;
use App\Models\Admin;
use App\Models\AnalyticsEvent;
use App\Models\Booking;
use App\Models\EmailLog;
use App\Models\Influencer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** v1.7: app screens (Me, booking sheet deep link), staff role templates + custom access, blog visibility, Site Doctor, emails, attribution. */
class V17Test extends TestCase
{
    use RefreshDatabase;

    private string $a = '/control-room';

    private User $brand;

    private Influencer $creator;

    private Admin $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->brand = User::where('email', 'chai@demo.kuyoto.test')->firstOrFail();
        $this->creator = Influencer::where('username', 'aarav.eats')->firstOrFail();
        $this->super = Admin::forceCreate(['name' => 'O', 'email' => 'owner@test.local', 'password' => 'Smoke-Test-123!', 'is_super' => true, 'status' => 'active', 'two_factor_confirmed_at' => now()]);
    }

    private function as(Admin $a)
    {
        return $this->actingAs($a, 'admin')->withSession(['admin_2fa' => true, 'admin_seen' => now()->timestamp]);
    }

    private function staff(array $roles = [], array $extra = []): Admin
    {
        $s = Admin::forceCreate(['name' => 'S', 'email' => uniqid().'@staff.local', 'password' => 'Smoke-Test-123!', 'is_super' => false, 'status' => 'active', 'two_factor_confirmed_at' => now()]);
        $s->syncRoles($roles);
        $s->givePermissionTo($extra);

        return $s;
    }

    public function test_me_screen_for_brand_and_creator(): void
    {
        $this->actingAs($this->brand, 'web')->get('/app/me')->assertOk()->assertInertia(fn ($p) => $p->component('App/Me')->has('summary.active')->has('summary.verified'));
        $this->actingAs($this->creator, 'influencer')->get('/creator/me')->assertOk()->assertInertia(fn ($p) => $p->component('App/Me')->has('summary.rating'));
        auth('web')->logout();
    }

    public function test_booking_from_sheet_and_book_again_data(): void
    {
        $rate = $this->creator->rateCards()->first();
        $this->brand->forceFill(['phone' => '9811122233', 'phone_verified_at' => now(), 'email_verified_at' => now()])->save();
        $this->actingAs($this->brand, 'web')->post('/app/bookings', ['creator' => $this->creator->username, 'rate_card_id' => $rate->id, 'brief' => 'Please visit our shop and make a reel about the new menu.', 'venue_type' => 'remote'])->assertRedirect();
        $b = Booking::latest('id')->firstOrFail();
        $this->get('/app/bookings/'.$b->public_id)->assertOk()->assertInertia(fn ($p) => $p->where('booking.rate_card_id', $rate->id)->where('booking.state', 'requested'));
        $this->assertTrue(AnalyticsEvent::where('name', 'booking.request')->exists());
        $this->get('/app/bookings?tab=active')->assertOk();
        $this->post('/e', ['name' => 'wizard.step', 'step' => 2, 'creator' => 'aarav.eats'])->assertNoContent();
        $this->post('/e', ['name' => 'drop.tables'])->assertSessionHasErrors('name');
    }

    public function test_role_templates_and_custom_access(): void
    {
        $this->as($this->super)->post($this->a.'/roles/preset', ['key' => 'developer'])->assertRedirect();
        $this->assertTrue(Role::where('name', 'Developer')->exists());
        $dev = $this->staff(['Developer']);
        $this->as($dev)->get($this->a.'/doctor')->assertOk();
        $this->as($dev)->get($this->a.'/finance')->assertForbidden();

        // SEO person + one extra module given only to them
        $seo = $this->staff(['SEO']);
        $this->as($seo)->get($this->a.'/seo')->assertOk();
        $this->as($seo)->get($this->a.'/creators')->assertForbidden();
        $this->as($this->super)->put($this->a.'/staff/'.$seo->id, ['name' => 'S', 'email' => $seo->email, 'status' => 'active', 'roles' => ['SEO'], 'extra' => ['creators.view', 'not.a.permission']])->assertRedirect();
        $seo->refresh();
        $this->assertSame(['creators.view'], $seo->getDirectPermissions()->pluck('name')->all());
        $this->as($seo)->get($this->a.'/creators')->assertOk();
        $this->as($this->super)->get($this->a.'/staff')->assertOk()->assertInertia(fn ($p) => $p->has('presets', count(config('role_presets'))));
    }

    public function test_blog_visibility_switches(): void
    {
        $s = app(Settings::class);
        $this->get('/blog')->assertOk();
        $s->set('blog.show_in_menus', false);
        $site = $this->get('/')->viewData('page')['props']['site'];
        $this->assertFalse($site['blog_nav']);
        $this->assertStringNotContainsString('"/blog"', json_encode($site['menus']));
        $this->get('/blog')->assertOk();
        $s->set('blog.indexable', false);
        $this->get('/blog')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, follow');
        $s->set('blog.enabled', false);
        $this->get('/blog')->assertNotFound();
        $this->assertStringNotContainsString('/blog/', $this->get('/sitemap.xml')->getContent());
    }

    public function test_site_doctor_scan_fix_and_permissions(): void
    {
        $rep = app(SiteDoctor::class)->scan();
        $this->assertGreaterThan(10, count($rep['checks']));
        $this->assertIsInt($rep['score']);
        $this->as($this->super)->get($this->a.'/doctor')->assertOk()->assertInertia(fn ($p) => $p->component('Admin/Doctor')->has('report.checks')->has('versions.packages'));
        $this->as($this->super)->post($this->a.'/doctor/fix', ['action' => 'clear_cache'])->assertSessionHas('success');
        $this->as($this->super)->post($this->a.'/doctor/fix', ['action' => 'rm -rf /'])->assertSessionHasErrors('action');
        $this->as($this->super)->post($this->a.'/doctor/fix', ['action' => 'heartbeat']);
        $cron = collect(app(SiteDoctor::class)->scan()['checks'])->firstWhere('key', 'cron');
        $this->assertSame('ok', $cron['status']);
        $this->as($this->super)->post($this->a.'/doctor/advise')->assertSessionHas('doctor_advice');

        $support = $this->staff(['Support']);
        $this->as($support)->get($this->a.'/doctor')->assertForbidden();
        $viewer = $this->staff([], ['maintenance.view']);
        $this->as($viewer)->get($this->a.'/doctor')->assertOk();
        $this->as($viewer)->post($this->a.'/doctor/fix', ['action' => 'clear_cache'])->assertForbidden();
        $this->artisan('kuyoto:doctor', ['--quiet-mail' => true])->assertSuccessful();
    }

    public function test_update_install_needs_owner_password(): void
    {
        $this->as($this->super)->post($this->a.'/doctor/install', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->as($this->staff(['Developer']))->post($this->a.'/doctor/install', ['password' => 'Smoke-Test-123!'])->assertForbidden();
    }

    public function test_doctor_redacts_secrets(): void
    {
        $d = app(SiteDoctor::class);
        $out = $d->redact('Failed for rahul@gmail.com key rzp_live_ABCDEF123456 password=hunter22 call 9876543210');
        $this->assertStringNotContainsString('rahul@gmail.com', $out);
        $this->assertStringNotContainsString('ABCDEF123456', $out);
        $this->assertStringNotContainsString('hunter22', $out);
        $this->assertStringNotContainsString('9876543210', $out);
    }

    public function test_emails_are_logged_and_test_send_works(): void
    {
        Mail::raw('hi', fn ($m) => $m->to('x@example.com')->subject('Hello there'));
        $this->assertTrue(EmailLog::where('subject', 'Hello there')->exists());
        $this->as($this->super)->get($this->a.'/emails')->assertOk()->assertInertia(fn ($p) => $p->where('stats.total', 1));
        $this->as($this->super)->post($this->a.'/emails/test', ['to' => 'me@example.com'])->assertSessionHas('success');
        $this->assertSame(2, EmailLog::count());
        $this->as($this->staff(['SEO']))->get($this->a.'/emails')->assertForbidden();
    }

    public function test_signup_source_is_tracked(): void
    {
        $this->get('/?utm_source=instagram&utm_medium=social&utm_campaign=launch')->assertCookie('k_src');
        $this->withCookie('k_src', json_encode(['s' => 'instagram', 'm' => 'social', 'c' => 'launch']))
            ->post('/register', ['name' => 'Asha', 'email' => 'asha@example.com', 'password' => 'Secret1234', 'business_name' => 'Asha Bakery', 'brand_type' => 'restaurant',
                'city_id' => \App\Models\Location::where('type', 'city')->value('id'), 'terms' => true])->assertRedirect();
        $ev = AnalyticsEvent::where('name', 'auth.register')->latest('id')->first();
        $this->assertNotNull($ev, 'register event');
        $this->assertSame('instagram', $ev->props['src']['s'] ?? null);
        $this->as($this->super)->get($this->a.'/analytics')->assertOk()->assertInertia(fn ($p) => $p->has('sources')->has('wizard', 5));
    }
}
