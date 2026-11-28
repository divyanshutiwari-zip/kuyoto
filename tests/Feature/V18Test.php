<?php

namespace Tests\Feature;

use App\Domain\Settings\Settings;
use App\Models\User;
use App\Support\Emoji;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** v1.8: look & feel switches, owner announcement bar, new login/register data, no emojis. */
class V18Test extends TestCase
{
    use RefreshDatabase;

    public function test_look_and_feel_switches_reach_html_and_props(): void
    {
        $s = app(Settings::class);
        $html = $this->get('/login')->assertOk()->getContent();
        $this->assertStringContainsString('data-cards="ticket"', $html);
        $s->set('ui.card_style', 'soft');
        $s->set('ui.motion', 'off');
        $s->set('ui.logo_motion', false);
        $r = $this->get('/login');
        $this->assertStringContainsString('data-cards="soft"', $r->getContent());
        $this->assertStringContainsString('data-motion="off"', $r->getContent());
        $this->assertStringContainsString('data-logo-motion="off"', $r->getContent());
        $r->assertInertia(fn ($p) => $p->where('app.ui.cards', 'soft')->where('app.ui.logo_motion', false));
    }

    public function test_auth_side_uses_owner_copy_and_hides_small_numbers(): void
    {
        $s = app(Settings::class);
        $s->set('ui.auth_brand_title', 'Sheher ke creators');
        $s->set('ui.auth_stats_min', 100000);
        $this->get('/login')->assertInertia(fn ($p) => $p->where('side.brand_title', 'Sheher ke creators')->where('side.layout', 'connect')->missing('side.stats.creators'));
        \Illuminate\Support\Facades\Cache::forget('auth.stats');
        $s->set('ui.auth_stats_min', 1);
        $this->get('/creator/register')->assertInertia(fn ($p) => $p->has('side.stats.creators'));
        $s->set('ui.auth_layout', 'classic');
        $this->get('/login')->assertInertia(fn ($p) => $p->where('side.layout', 'classic'));
    }

    public function test_announcement_shows_only_to_its_audience_and_window(): void
    {
        $s = app(Settings::class);
        $brand = User::where('email', 'chai@demo.kuyoto.test')->firstOrFail();
        $s->set('announce.enabled', true);
        $s->set('announce.text_en', 'Diwali offer live');
        $s->set('announce.audience', 'brand');
        $this->actingAs($brand, 'web')->get('/app')->assertInertia(fn ($p) => $p->where('app.announce.text', 'Diwali offer live'));
        $s->set('announce.audience', 'creator');
        $this->get('/app')->assertInertia(fn ($p) => $p->where('app.announce', null));
        $s->set('announce.audience', 'all');
        $s->set('announce.ends_at', now()->subDay()->format('Y-m-d H:i'));
        $this->get('/app')->assertInertia(fn ($p) => $p->where('app.announce', null));
    }

    public function test_emoji_helper_keeps_rupee_and_hindi(): void
    {
        $this->assertSame('Kuyoto is live in Varanasi!', Emoji::strip('Kuyoto is live in Varanasi! 🎉'));
        $this->assertSame('₹500 ka offer — नमस्ते', Emoji::strip('₹500 ka offer — नमस्ते 👌'));
        $this->assertSame(['a' => ['b' => 'Hi']], Emoji::deep(['a' => ['b' => 'Hi ✨']]));
    }
}
