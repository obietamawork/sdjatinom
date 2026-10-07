<?php

namespace Tests\Feature\PublicWebsite;

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::forget('site_settings_main');
    }

    // ================================================================
    // Route & Access
    // ================================================================

    public function test_contact_route_is_available(): void
    {
        $response = $this->get('/kontak');

        $response->assertStatus(200);
    }

    public function test_contact_page_can_be_opened(): void
    {
        $response = $this->get(route('contact.index'));

        $response->assertStatus(200);
    }

    // ================================================================
    // Content Display
    // ================================================================

    public function test_site_settings_display(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
            'address' => 'Jl. Contoh No. 1',
            'phone' => '0272-123456',
            'email' => 'info@sdtesting.sch.id',
            'office_hours' => 'Senin-Jumat 07.00-14.00',
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get(route('contact.index'));

        $response->assertSee('SD Testing');
        $response->assertSee('Jl. Contoh No. 1');
        $response->assertSee('0272-123456');
        $response->assertSee('info@sdtesting.sch.id');
        $response->assertSee('Senin-Jumat 07.00-14.00');
    }

    public function test_missing_phone_does_not_show_placeholder(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get(route('contact.index'));

        $response->assertDontSee('Telepon');
    }

    public function test_missing_email_does_not_show_placeholder(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get(route('contact.index'));

        $response->assertDontSee('Email');
    }

    public function test_address_displayed_when_available(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
            'address' => 'Jl. Pendidikan No. 1',
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get(route('contact.index'));

        $response->assertSee('Jl. Pendidikan No. 1');
    }

    public function test_office_hours_displayed_when_available(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
            'office_hours' => 'Senin-Jumat 07.00-14.00',
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get(route('contact.index'));

        $response->assertSee('Senin-Jumat 07.00-14.00');
    }

    // ================================================================
    // Maps
    // ================================================================

    public function test_maps_link_displayed_when_available(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
            'address' => 'Jl. Contoh',
            'maps_url' => 'https://maps.google.com/?q=test',
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get(route('contact.index'));

        $response->assertSee('Buka di Google Maps');
        $response->assertSee('maps.google.com');
    }

    public function test_maps_embed_is_present_and_safe_when_configured(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
            'maps_url' => 'https://maps.google.com/?q=test',
            'maps_embed_url' => 'https://www.google.com/maps/embed?pb=test123',
            'address' => 'Jl. Contoh',
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get(route('contact.index'));

        $response->assertSee('<iframe', false);
        $response->assertSee('https://www.google.com/maps/embed?pb=test123', false);
        $response->assertSee('loading="lazy"', false);
        $response->assertSee('referrerpolicy="strict-origin-when-cross-origin"', false);
    }

    public function test_maps_embed_not_rendered_when_not_configured(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
            'maps_url' => 'https://maps.google.com/?q=test',
            'address' => 'Jl. Contoh',
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get(route('contact.index'));

        $response->assertDontSee('<iframe', false);
    }

    // ================================================================
    // Social Media
    // ================================================================

    public function test_social_links_displayed_when_available(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
            'facebook_url' => 'https://facebook.com/sdtesting',
            'instagram_url' => 'https://instagram.com/sdtesting',
            'youtube_url' => 'https://youtube.com/@sdtesting',
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get(route('contact.index'));

        $response->assertSee('Facebook');
        $response->assertSee('Instagram');
        $response->assertSee('YouTube');
    }

    public function test_social_links_have_secure_rel(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
            'facebook_url' => 'https://facebook.com/sdtesting',
            'instagram_url' => 'https://instagram.com/sdtesting',
            'youtube_url' => 'https://youtube.com/@sdtesting',
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get(route('contact.index'));

        $response->assertSee('noopener noreferrer', false);
    }

    public function test_empty_contact_group_not_rendered(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get(route('contact.index'));

        // Kontak Resmi section should not be rendered when no phone/email/hours
        $response->assertDontSee('Kontak Resmi');
    }

    public function test_secret_field_not_displayed(): void
    {
        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
        ]);

        Cache::forget('site_settings_main');

        $response = $this->get(route('contact.index'));

        $response->assertDontSee('APP_KEY');
        $response->assertDontSee('DB_PASSWORD');
    }

    // ================================================================
    // Navigation Integration
    // ================================================================

    public function test_navbar_has_contact(): void
    {
        $response = $this->get(route('home'));

        $response->assertSee(route('contact.index'));
    }

    public function test_footer_has_contact(): void
    {
        $response = $this->get(route('home'));

        $response->assertSee(route('contact.index'));
    }

    // ================================================================
    // SEO
    // ================================================================

    public function test_page_title_and_canonical_available(): void
    {
        $response = $this->get(route('contact.index'));

        $response->assertSee('Kontak');
        $response->assertSee('rel="canonical"', false);
    }
}
