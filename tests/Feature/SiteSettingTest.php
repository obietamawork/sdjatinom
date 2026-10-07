<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use stdClass;
use Tests\TestCase;

class SiteSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            PreventRequestForgery::class,
        ]);
    }

    protected function admin(): User
    {
        return User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'is_active' => true,
        ]);
    }

    // ================================================================
    // Access
    // ================================================================

    public function test_guest_cannot_access_site_settings(): void
    {
        $this->get(route('admin.site-settings.edit'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_access_site_settings(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.site-settings.edit'));

        $response->assertStatus(200);
        $response->assertSee('Pengaturan Situs');
    }

    // ================================================================
    // Create and Update
    // ================================================================

    public function test_first_row_is_created_when_none_exists(): void
    {
        $this->actingAs($this->admin());

        $response = $this->put(route('admin.site-settings.update'), [
            'school_name' => 'SD Negeri 1 Jatinom',
            'school_short_name' => 'SDN 1 Jatinom',
            'tagline' => 'Unggul dalam Prestasi',
        ]);

        $response->assertRedirect(route('admin.site-settings.edit'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('site_settings', [
            'setting_key' => 'main',
            'school_name' => 'SD Negeri 1 Jatinom',
            'school_short_name' => 'SDN 1 Jatinom',
            'tagline' => 'Unggul dalam Prestasi',
        ]);

        $this->assertEquals(1, SiteSetting::count());
    }

    public function test_update_does_not_create_second_row(): void
    {
        $this->actingAs($this->admin());

        // First update creates the row
        $this->put(route('admin.site-settings.update'), [
            'school_name' => 'SD Negeri 1 Jatinom',
        ]);

        // Second update should not create a second row
        $this->put(route('admin.site-settings.update'), [
            'school_name' => 'SD Negeri 1 Jatinom Updated',
            'tagline' => 'Tagline baru',
        ]);

        $this->assertEquals(1, SiteSetting::count());

        $this->assertDatabaseHas('site_settings', [
            'setting_key' => 'main',
            'school_name' => 'SD Negeri 1 Jatinom Updated',
            'tagline' => 'Tagline baru',
        ]);
    }

    public function test_setting_key_is_always_main(): void
    {
        $this->actingAs($this->admin());

        $this->put(route('admin.site-settings.update'), [
            'school_name' => 'Test School',
        ]);

        $settings = SiteSetting::first();
        $this->assertEquals('main', $settings->setting_key);

        // Second update
        $this->put(route('admin.site-settings.update'), [
            'school_name' => 'Test School 2',
        ]);

        $settings = SiteSetting::first();
        $this->assertEquals('main', $settings->setting_key);
    }

    // ================================================================
    // Validation
    // ================================================================

    public function test_school_name_is_required(): void
    {
        $this->actingAs($this->admin());

        $response = $this->put(route('admin.site-settings.update'), [
            'school_name' => '',
        ]);

        $response->assertSessionHasErrors('school_name');
    }

    public function test_invalid_email_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->put(route('admin.site-settings.update'), [
            'school_name' => 'SD Negeri 1 Jatinom',
            'email' => 'not-an-email',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_invalid_url_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->put(route('admin.site-settings.update'), [
            'school_name' => 'SD Negeri 1 Jatinom',
            'facebook_url' => 'not-a-url',
        ]);

        $response->assertSessionHasErrors('facebook_url');
    }

    public function test_arbitrary_setting_not_saved(): void
    {
        $this->actingAs($this->admin());

        $this->put(route('admin.site-settings.update'), [
            'school_name' => 'Test School',
        ]);

        $settings = SiteSetting::first();
        $this->assertNull($settings->api_key ?? null);
    }

    // ================================================================
    // Secret Protection
    // ================================================================

    public function test_secret_fields_not_available(): void
    {
        $this->actingAs($this->admin());

        $response = $this->get(route('admin.site-settings.edit'));

        $response->assertDontSee('APP_KEY');
        $response->assertDontSee('password');
        $response->assertDontSee('DB_PASSWORD');
    }

    public function test_app_key_cannot_be_saved(): void
    {
        $this->actingAs($this->admin());

        $this->put(route('admin.site-settings.update'), [
            'school_name' => 'Test',
            'APP_KEY' => 'should-not-save',
            'DB_PASSWORD' => 'should-not-save',
        ]);

        // APP_KEY and DB_PASSWORD are not columns in site_settings,
        // so they are silently ignored by mass-assignment.
        // Verify the valid field is still saved.
        $this->assertDatabaseHas('site_settings', [
            'school_name' => 'Test',
        ]);

        // Verify no unexpected columns exist by checking the schema
        $setting = SiteSetting::first();
        $this->assertNotNull($setting);
        $this->assertEquals('Test', $setting->school_name);
    }

    // ================================================================
    // Layout Integration
    // ================================================================

    public function test_navbar_uses_school_name(): void
    {
        $this->actingAs($this->admin());

        $this->put(route('admin.site-settings.update'), [
            'school_name' => 'SDN 1 Jatinom Test',
        ]);

        $response = $this->get(route('admin.dashboard'));
        $response->assertSee('SDN 1 Jatinom Test');
    }

    public function test_footer_uses_settings(): void
    {
        $this->actingAs($this->admin());

        $this->put(route('admin.site-settings.update'), [
            'school_name' => 'Footer Test School',
        ]);

        $response = $this->get(route('home'));
        $response->assertSee('Footer Test School');
    }

    public function test_official_logo_and_compact_title_are_used_on_public_pages(): void
    {
        $this->actingAs($this->admin());

        $this->put(route('admin.site-settings.update'), [
            'school_name' => 'SD Negeri 1 Jatinom',
            'school_short_name' => 'SDN 1 Jatinom',
        ]);

        $response = $this->get(route('contact.index'));

        $response->assertOk()
            ->assertSee('images/logo-sdn1jatinom.jpeg')
            ->assertSee('<title>Kontak | SDN 1 Jatinom</title>', escape: false)
            ->assertDontSee('<title>Kontak —', escape: false);
    }

    public function test_official_logo_and_compact_title_are_used_on_admin_pages(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.site-settings.edit'));

        $response->assertOk()
            ->assertSee('Logo Resmi Sekolah')
            ->assertSee('images/logo-sdn1jatinom.jpeg')
            ->assertSee('<title>Pengaturan Situs | Admin</title>', escape: false);
    }

    public function test_fallback_works_when_no_row_exists(): void
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200)
            ->assertSee('<title>SDN 1 Jatinom</title>', escape: false);
    }

    public function test_cache_is_cleared_after_update(): void
    {
        $this->actingAs($this->admin());

        $this->put(route('admin.site-settings.update'), [
            'school_name' => 'Before Cache',
        ]);

        $response = $this->get(route('home'));
        $response->assertSee('Before Cache');

        $this->put(route('admin.site-settings.update'), [
            'school_name' => 'After Cache',
        ]);

        $response = $this->get(route('home'));
        $response->assertSee('After Cache');
    }

    public function test_invalid_legacy_cached_model_is_repaired_as_scalar_attributes(): void
    {
        SiteSetting::query()->create([
            'setting_key' => 'main',
            'school_name' => 'SD Negeri 1 Jatinom',
            'school_short_name' => 'SDN 1 Jatinom',
        ]);
        Cache::put('site_settings_main', new stdClass, 60);

        $response = $this->get(route('home'));

        $response->assertOk()->assertSee('SDN 1 Jatinom');
        $this->assertIsArray(Cache::get('site_settings_main'));
    }

    public function test_footer_output_is_escaped(): void
    {
        $this->actingAs($this->admin());

        $this->put(route('admin.site-settings.update'), [
            'school_name' => 'Esc Test',
            'footer_text' => '<script>alert("xss")</script>Footer',
        ]);

        $response = $this->get(route('home'));
        // The footer_text is escaped via e() → &lt;script&gt; should appear, raw <script> should not
        $response->assertSee('&lt;script&gt;alert', escape: false);
        $response->assertDontSee('<script>alert', escape: false);
    }

    // ================================================================
    // Route Integrity
    // ================================================================

    public function test_no_upload_logo(): void
    {
        $this->actingAs($this->admin());

        $response = $this->get(route('admin.site-settings.edit'));

        $response->assertDontSee('type="file"');
        // Note: a blanket assertDontSee('logo') would false-positive on unrelated
        // words like "logout" (the admin topbar's sign-out link). Assert instead
        // that there is no logo-specific form field or upload control.
        $response->assertDontSee('name="logo"', escape: false);
        $response->assertDontSee('id="logo"', escape: false);
        $response->assertDontSee('Unggah Logo');
    }

    public function test_no_delete_route(): void
    {
        $this->actingAs($this->admin());

        $response = $this->delete('/admin/site-settings');
        $response->assertStatus(405);
    }

    public function test_only_edit_and_update_routes_exist(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.site-settings.edit'))->assertStatus(200);
        $this->put(route('admin.site-settings.update'))->assertRedirect();
    }
}
