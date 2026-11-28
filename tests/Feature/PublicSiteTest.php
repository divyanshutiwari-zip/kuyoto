<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders_face_wall(): void
    {
        $this->get('/')->assertOk()->assertSee('hero_facewall', false);
    }

    public function test_core_pages_render(): void
    {
        foreach (['/creators', '/for-brands', '/for-creators', '/pricing', '/terms', '/help', '/blog', '/login', '/register', '/creator/register', '/robots.txt', '/sitemap.xml'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_public_html_has_no_admin_trace(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertStringNotContainsString('control-room', $html);
        $this->assertStringNotContainsString('admin.', $html);
    }

    public function test_guessing_admin_urls_gives_404(): void
    {
        foreach (['/admin', '/wp-admin', '/superadmin', '/dashboard/admin'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_admin_login_lives_only_at_secret_path(): void
    {
        $this->get('/control-room/login')->assertOk();
    }
}
