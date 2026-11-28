<?php

namespace Tests\Feature;

use App\Domain\Geo\Geo;
use App\Domain\Settings\Settings;
use App\Models\Influencer;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** v1.6.1: location-first feed, no brand↔creator chat by default, theme kept after reload, deliverable files. */
class V161Test extends TestCase
{
    use RefreshDatabase;

    private User $brand;

    private Influencer $creator;

    protected function setUp(): void
    {
        parent::setUp();
        app(Settings::class)->set('features.chat', false);
        $this->brand = User::where('email', 'chai@demo.kuyoto.test')->firstOrFail();
        $this->creator = Influencer::where('username', 'aarav.eats')->firstOrFail();
    }

    private function kanpurBrand(): User
    {
        $kanpur = Location::where('slug', 'kanpur')->firstOrFail();
        $kanpur->forceFill(['is_live' => true])->save();
        app(Geo::class)->flush();
        $this->brand->forceFill(['city_id' => $kanpur->id])->save();

        return $this->brand->fresh();
    }

    public function test_kanpur_brand_does_not_see_varanasi_creators_unless_asked(): void
    {
        $b = $this->kanpurBrand();
        $this->actingAs($b, 'web');
        $items = $this->get('/creators')->assertOk()->viewData('page')['props']['items'];
        $this->assertSame([], array_filter($items, fn ($c) => str_contains(json_encode($c), 'Varanasi')));
        $all = $this->get('/creators?city=all')->viewData('page')['props']['items'];
        $this->assertNotEmpty(array_filter($all, fn ($c) => str_contains(json_encode($c), 'Varanasi')));
        $feed = $this->get('/')->viewData('page')['props']['feed'];
        $this->assertStringNotContainsString('Varanasi', json_encode(collect($feed['rails'])->where('kind', 'creators')->values()));
        $home = $this->get('/app')->viewData('page')['props']['recommended'];
        $this->assertStringNotContainsString('aarav.eats', json_encode($home));
    }

    public function test_varanasi_brand_sees_local_creators(): void
    {
        $this->actingAs($this->brand, 'web');
        $items = $this->get('/creators')->viewData('page')['props']['items'];
        $this->assertNotEmpty($items);
        $this->assertSame('Varanasi', $this->get('/creators')->viewData('page')['props']['nearArea']['name']);
    }

    public function test_pick_city_without_gps(): void
    {
        $id = Location::where('slug', 'varanasi')->value('id');
        $res = $this->postJson('/geo/locate', ['city_id' => $id])->assertOk()->json();
        $this->assertSame('varanasi', $res['city']['slug']);
        $this->assertNotEmpty($res['creators']);
    }

    public function test_chat_is_off_by_default(): void
    {
        $this->actingAs($this->brand, 'web')->get('/app/chat')->assertNotFound();
        $this->post('/app/chat/start/aarav.eats')->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->creator, 'influencer')->get('/creator/chat')->assertNotFound();
        $this->assertFalse((bool) $this->get('/creator')->viewData('page')['props']['app']['features']['chat']);
    }

    public function test_saved_accent_is_applied_on_every_page_load(): void
    {
        $this->brand->forceFill(['accent' => '#7C5CFF', 'theme' => 'light'])->save();
        $html = $this->actingAs($this->brand->fresh(), 'web')->get('/')->getContent();
        $this->assertStringContainsString('--brand: 124 92 255', $html);
        $this->assertStringContainsString('data-theme="light"', $html);
    }
}
