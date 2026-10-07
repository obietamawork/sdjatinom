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
