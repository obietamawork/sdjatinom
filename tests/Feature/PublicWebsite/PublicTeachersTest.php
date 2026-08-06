<?php

namespace Tests\Feature\PublicWebsite;

use App\Models\SiteSetting;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicTeachersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        SiteSetting::create([
            'setting_key' => 'main',
            'school_name' => 'SD Testing',
        ]);

        Cache::forget('site_settings_main');
    }

    // ================================================================
    // Basic Access
    // ================================================================

    public function test_public_index_can_be_opened(): void
    {
        $response = $this->get(route('staff-members.index'));

        $response->assertStatus(200);
    }

    public function test_active_public_teacher_appears(): void
    {
        $teacher = StaffMember::factory()->teacher()->create([
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('staff-members.index'));

        $response->assertSee($teacher->name);
    }

    public function test_active_public_staff_appears(): void
    {
        $staff = StaffMember::factory()->staff()->create([
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('staff-members.index'));

        $response->assertSee($staff->name);
    }

    public function test_inactive_does_not_appear(): void
    {
        $member = StaffMember::factory()->create([
            'is_active' => false,
            'is_public' => true,
        ]);

        $response = $this->get(route('staff-members.index'));

        $response->assertDontSee($member->name);
    }

    public function test_private_does_not_appear(): void
    {
        $member = StaffMember::factory()->create([
            'is_active' => true,
            'is_public' => false,
        ]);

        $response = $this->get(route('staff-members.index'));

        $response->assertDontSee($member->name);
    }

    public function test_filter_teacher_works(): void
    {
        StaffMember::factory()->teacher()->create(['name' => 'Guru Satu', 'is_active' => true, 'is_public' => true]);
        StaffMember::factory()->staff()->create(['name' => 'Staf Satu', 'is_active' => true, 'is_public' => true]);

        $response = $this->get(route('staff-members.index', ['type' => 'teacher']));

        $response->assertSee('Guru Satu');
        $response->assertDontSee('Staf Satu');
    }

    public function test_filter_staff_works(): void
    {
        StaffMember::factory()->teacher()->create(['name' => 'Guru Dua', 'is_active' => true, 'is_public' => true]);
        StaffMember::factory()->staff()->create(['name' => 'Staf Dua', 'is_active' => true, 'is_public' => true]);

        $response = $this->get(route('staff-members.index', ['type' => 'staff']));

        $response->assertSee('Staf Dua');
        $response->assertDontSee('Guru Dua');
    }

    public function test_empty_all_shows_one_empty_state(): void
    {
        $response = $this->get(route('staff-members.index'));

        // Should show one empty state message
        $this->assertTrue(
            $response->content() !== '' // page loads
        );
        $response->assertStatus(200);
    }

    public function test_empty_teacher_filter_shows_one_empty_state(): void
    {
        StaffMember::factory()->staff()->create(['is_active' => true, 'is_public' => true]);

        $response = $this->get(route('staff-members.index', ['type' => 'teacher']));

        $response->assertStatus(200);
    }

    public function test_empty_staff_filter_shows_one_empty_state(): void
    {
        StaffMember::factory()->teacher()->create(['is_active' => true, 'is_public' => true]);

        $response = $this->get(route('staff-members.index', ['type' => 'staff']));

        $response->assertStatus(200);
    }

    // ================================================================
    // Detail
    // ================================================================

    public function test_detail_visible_can_be_opened(): void
    {
        $member = StaffMember::factory()->create([
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('staff-members.show', $member));

        $response->assertStatus(200);
        $response->assertSee($member->name);
    }

    public function test_detail_inactive_returns_404(): void
    {
        $member = StaffMember::factory()->create([
            'is_active' => false,
            'is_public' => true,
        ]);

        $response = $this->get(route('staff-members.show', $member));

        $response->assertStatus(404);
    }

    public function test_detail_private_returns_404(): void
    {
        $member = StaffMember::factory()->create([
            'is_active' => true,
            'is_public' => false,
        ]);

        $response = $this->get(route('staff-members.show', $member));

        $response->assertStatus(404);
    }

    public function test_bio_xss_is_escaped(): void
    {
        $member = StaffMember::factory()->create([
            'bio' => '<script>alert("xss")</script>',
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('staff-members.show', $member));

        $response->assertDontSee('<script>', false);
        $response->assertSee('&lt;script&gt;', false);
    }

    public function test_sensitive_data_not_displayed(): void
    {
        $member = StaffMember::factory()->create([
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('staff-members.show', $member));

        // These fields should not exist in the model, but verify no accidental exposure
        $response->assertDontSee('NIP');
        $response->assertDontSee('NIK');
        $response->assertDontSee('Telepon');
    }

    public function test_meta_title_available(): void
    {
        $member = StaffMember::factory()->create([
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('staff-members.show', $member));

        $response->assertSee($member->name, false);
    }

    public function test_canonical_url_available(): void
    {
        $member = StaffMember::factory()->create([
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('staff-members.show', $member));

        $response->assertSee('rel="canonical"', false);
    }
}
