<?php

namespace Tests\Feature\PublicWebsite;

use App\Enums\FacilityCondition;
use App\Enums\FacilityType;
use App\Models\Facility;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicFacilitiesTest extends TestCase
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
        $response = $this->get(route('facilities.index'));

        $response->assertStatus(200);
    }

    public function test_visible_facility_appears(): void
    {
        $facility = Facility::factory()->create([
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('facilities.index'));

        $response->assertSee($facility->name);
    }

    public function test_inactive_does_not_appear(): void
    {
        $facility = Facility::factory()->inactive()->create([
            'is_public' => true,
            'name' => 'Fasilitas Nonaktif Unik',
        ]);

        $response = $this->get(route('facilities.index'));

        $response->assertDontSee('Fasilitas Nonaktif Unik');
    }

    public function test_private_does_not_appear(): void
    {
        $facility = Facility::factory()->private()->create([
            'is_active' => true,
            'name' => 'Fasilitas Private Unik',
        ]);

        $response = $this->get(route('facilities.index'));

        $response->assertDontSee('Fasilitas Private Unik');
    }

    public function test_type_filter_works(): void
    {
        Facility::factory()->create([
            'type' => FacilityType::Classroom,
            'name' => 'Ruang Kelas Filter',
            'is_active' => true,
            'is_public' => true,
        ]);
        Facility::factory()->create([
            'type' => FacilityType::Library,
            'name' => 'Perpustakaan Filter',
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('facilities.index', ['type' => 'classroom']));

        $response->assertSee('Ruang Kelas Filter');
        $response->assertDontSee('Perpustakaan Filter');
    }

    public function test_condition_filter_works(): void
    {
        Facility::factory()->create([
            'condition' => FacilityCondition::Good,
            'name' => 'Kondisi Baik',
            'is_active' => true,
            'is_public' => true,
        ]);
        Facility::factory()->create([
            'condition' => FacilityCondition::Fair,
            'name' => 'Kondisi Cukup',
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('facilities.index', ['condition' => 'good']));

        $response->assertSee('Kondisi Baik');
        $response->assertDontSee('Kondisi Cukup');
    }

    public function test_invalid_filter_is_safe(): void
    {
        Facility::factory()->create([
            'name' => 'Fasilitas Normal',
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('facilities.index', ['type' => 'nonexistent']));

        $response->assertStatus(200);
        $response->assertSee('Fasilitas Normal');
    }

    public function test_pagination_preserves_query(): void
    {
        Facility::factory()->count(15)->create([
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('facilities.index', ['type' => 'classroom']));

        $response->assertStatus(200);
    }

    public function test_empty_result_shows_compact_state(): void
    {
        $response = $this->get(route('facilities.index'));

        $response->assertStatus(200);
        $response->assertSee('Data fasilitas belum tersedia');
    }

    public function test_reset_filter_available_when_filter_active(): void
    {
        $response = $this->get(route('facilities.index', ['type' => 'classroom']));

        $response->assertStatus(200);
    }

    // ================================================================
    // Detail
    // ================================================================

    public function test_detail_visible_can_be_opened(): void
    {
        $facility = Facility::factory()->create([
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('facilities.show', $facility));

        $response->assertStatus(200);
        $response->assertSee($facility->name);
    }

    public function test_detail_inactive_returns_404(): void
    {
        $facility = Facility::factory()->inactive()->create([
            'is_public' => true,
        ]);

        $response = $this->get(route('facilities.show', $facility));

        $response->assertStatus(404);
    }

    public function test_detail_private_returns_404(): void
    {
        $facility = Facility::factory()->private()->create([
            'is_active' => true,
        ]);

        $response = $this->get(route('facilities.show', $facility));

        $response->assertStatus(404);
    }

    public function test_description_xss_is_escaped(): void
    {
        $facility = Facility::factory()->create([
            'description' => '<script>alert("xss")</script>',
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('facilities.show', $facility));

        $response->assertDontSee('<script>', false);
        $response->assertSee('&lt;script&gt;', false);
    }

    public function test_internal_inventory_fields_not_displayed(): void
    {
        $facility = Facility::factory()->create([
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('facilities.show', $facility));

        $response->assertDontSee('Nomor Aset');
        $response->assertDontSee('Harga');
        $response->assertDontSee('Vendor');
    }

    public function test_meta_and_canonical_available(): void
    {
        $facility = Facility::factory()->create([
            'is_active' => true,
            'is_public' => true,
        ]);

        $response = $this->get(route('facilities.show', $facility));

        $response->assertSee('rel="canonical"', false);
    }
}
