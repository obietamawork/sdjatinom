<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_returns_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_homepage_and_footer_link_to_ppdb_and_complaints(): void
    {
        $response = $this->get('/')->assertOk();

        preg_match('/<div class="quick-links">(.*?)<\/section>/s', $response->getContent(), $quickLinks);
        $this->assertNotEmpty($quickLinks);
        $this->assertStringContainsString(route('ppdb.index'), $quickLinks[1]);
        $this->assertStringContainsString(route('complaints.index'), $quickLinks[1]);

        preg_match('/<nav class="site-footer__nav"[^>]*>(.*?)<\/nav>/s', $response->getContent(), $footerLinks);
        $this->assertNotEmpty($footerLinks);
        $this->assertStringContainsString(route('ppdb.index'), $footerLinks[1]);
        $this->assertStringContainsString(route('complaints.index'), $footerLinks[1]);
    }

    public function test_homepage_carousel_offers_a_pause_control(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('hero-carousel__btn--toggle', false)
            ->assertSee('Jeda putar otomatis');
    }

    public function test_homepage_uses_indonesian_language(): void
    {
        $response = $this->get('/');

        $response->assertSee('lang="id"', escape: false);
    }

    public function test_homepage_contains_school_name(): void
    {
        $response = $this->get('/');

        $response->assertSee('SD Negeri 1 Jatinom');
    }

    public function test_homepage_has_public_layout(): void
    {
        $response = $this->get('/');

        $response->assertSee('id="main-content"', escape: false);
        $response->assertSee('Langsung ke konten utama');
    }

    public function test_homepage_has_skip_link(): void
    {
        $response = $this->get('/');

        $response->assertSee('class="skip-link"', escape: false);
    }
}
