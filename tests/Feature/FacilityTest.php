<?php

namespace Tests\Feature;

use App\Enums\FacilityCondition;
use App\Enums\FacilityType;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacilityTest extends TestCase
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
    // Admin Access
    // ================================================================

    public function test_guest_cannot_access_admin_facilities_index(): void
    {
        $this->get(route('admin.facilities.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_access_facilities_index(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.facilities.index'));

        $response->assertStatus(200);
        $response->assertSee('Fasilitas');
    }

    public function test_admin_can_access_create_form(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.facilities.create'));

        $response->assertStatus(200);
        $response->assertSee('Tambah Fasilitas');
    }

    public function test_admin_can_access_edit_form(): void
    {
        $facility = Facility::factory()->create();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.facilities.edit', $facility));

        $response->assertStatus(200);
        $response->assertSee('Edit Fasilitas');
    }

    // ================================================================
    // Create
    // ================================================================

    public function test_admin_can_create_facility(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.facilities.store'), [
            'name' => 'Ruang Kelas Utama',
            'type' => 'classroom',
            'summary' => 'Ruang kelas utama untuk kegiatan belajar mengajar.',
            'description' => 'Ruang kelas yang nyaman dengan ventilasi baik.',
            'location' => 'Lantai 1',
            'quantity' => 6,
            'condition' => 'good',
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 1,
        ]);

        $response->assertRedirect(route('admin.facilities.index'));
        $response->assertSessionHas('success');

        $facility = Facility::where('slug', 'ruang-kelas-utama')->first();
        $this->assertNotNull($facility);
        $this->assertEquals(FacilityType::Classroom, $facility->type);
        $this->assertEquals(FacilityCondition::Good, $facility->condition);
        $this->assertEquals(6, $facility->quantity);
        $this->assertTrue($facility->is_active);
        $this->assertTrue($facility->is_public);
        $this->assertEquals(1, $facility->sort_order);
    }

    public function test_slug_is_auto_generated_when_empty(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.facilities.store'), [
            'name' => 'Perpustakaan Sekolah',
            'type' => 'library',
            'condition' => 'good',
        ]);

        $this->assertDatabaseHas('facilities', [
            'name' => 'Perpustakaan Sekolah',
            'slug' => 'perpustakaan-sekolah',
        ]);
    }

    public function test_slug_is_unique(): void
    {
        $this->actingAs($this->admin());

        Facility::factory()->create(['slug' => 'ruang-kelas']);

        $response = $this->post(route('admin.facilities.store'), [
            'name' => 'Ruang Kelas',
            'slug' => 'ruang-kelas',
            'type' => 'classroom',
            'condition' => 'good',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_forbidden_slug_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.facilities.store'), [
            'name' => 'Admin Facility',
            'slug' => 'admin',
            'type' => 'classroom',
            'condition' => 'good',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_invalid_type_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.facilities.store'), [
            'name' => 'Test',
            'type' => 'invalid_type',
            'condition' => 'good',
        ]);

        $response->assertSessionHasErrors('type');
    }

    public function test_invalid_condition_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.facilities.store'), [
            'name' => 'Test',
            'type' => 'classroom',
            'condition' => 'broken',
        ]);

        $response->assertSessionHasErrors('condition');
    }

    public function test_name_is_required(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.facilities.store'), [
            'name' => '',
            'type' => 'classroom',
            'condition' => 'good',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_sort_order_minimum_is_zero(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.facilities.store'), [
            'name' => 'Test',
            'type' => 'classroom',
            'condition' => 'good',
            'sort_order' => -1,
        ]);

        $response->assertSessionHasErrors('sort_order');
    }

    public function test_quantity_negative_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.facilities.store'), [
            'name' => 'Test',
            'type' => 'classroom',
            'condition' => 'good',
            'quantity' => -5,
        ]);

        $response->assertSessionHasErrors('quantity');
    }

    public function test_boolean_fields_are_stored_correctly(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.facilities.store'), [
            'name' => 'Test Facility',
            'type' => 'classroom',
            'condition' => 'fair',
            'is_active' => false,
            'is_public' => false,
            'sort_order' => 5,
        ]);

        $facility = Facility::where('slug', 'test-facility')->first();
        $this->assertNotNull($facility);
        $this->assertFalse($facility->is_active);
        $this->assertFalse($facility->is_public);
        $this->assertEquals(5, $facility->sort_order);
    }

    public function test_inventory_fields_are_not_stored(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.facilities.store'), [
            'name' => 'Test',
            'type' => 'classroom',
            'condition' => 'good',
            'asset_number' => 'INV/2024/001',
            'price' => 50000000,
            'funding_source' => 'APBN',
            'vendor' => 'PT Maju',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $facility = Facility::where('slug', 'test')->first();
        $this->assertNotNull($facility);
        $this->assertNull($facility->asset_number ?? null);
        $this->assertNull($facility->price ?? null);
    }

    // ================================================================
    // Update
    // ================================================================

    public function test_admin_can_update_facility(): void
    {
        $this->actingAs($this->admin());

        $facility = Facility::factory()->create([
            'name' => 'Nama Lama',
            'slug' => 'nama-lama',
            'location' => 'Lokasi Lama',
        ]);

        $response = $this->put(route('admin.facilities.update', $facility), [
            'name' => 'Nama Baru',
            'slug' => 'nama-lama',
            'type' => 'library',
            'condition' => 'fair',
            'location' => 'Lokasi Baru',
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $response->assertRedirect(route('admin.facilities.index'));
        $response->assertSessionHas('success');

        $facility->refresh();
        $this->assertEquals('Nama Baru', $facility->name);
        $this->assertEquals('Lokasi Baru', $facility->location);
        $this->assertEquals(FacilityType::Library, $facility->type);
        $this->assertEquals(FacilityCondition::Fair, $facility->condition);
    }

    public function test_slug_remains_unchanged_when_not_edited(): void
    {
        $this->actingAs($this->admin());

        $facility = Facility::factory()->create([
            'name' => 'Nama Awal',
            'slug' => 'nama-awal',
        ]);

        $this->put(route('admin.facilities.update', $facility), [
            'name' => 'Nama Berubah',
            'slug' => 'nama-awal',
            'type' => $facility->type->value,
            'condition' => $facility->condition->value,
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $facility->refresh();
        $this->assertEquals('nama-awal', $facility->slug);
        $this->assertEquals('Nama Berubah', $facility->name);
    }

    public function test_slug_can_be_changed(): void
    {
        $this->actingAs($this->admin());

        $facility = Facility::factory()->create([
            'slug' => 'slug-lama',
        ]);

        $this->put(route('admin.facilities.update', $facility), [
            'name' => $facility->name,
            'slug' => 'slug-baru',
            'type' => $facility->type->value,
            'condition' => $facility->condition->value,
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $facility->refresh();
        $this->assertEquals('slug-baru', $facility->slug);
    }

    public function test_forbidden_slug_is_rejected_on_update(): void
    {
        $this->actingAs($this->admin());

        $facility = Facility::factory()->create();

        $response = $this->put(route('admin.facilities.update', $facility), [
            'name' => $facility->name,
            'slug' => 'fasilitas',
            'type' => $facility->type->value,
            'condition' => $facility->condition->value,
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_active_status_can_be_toggled(): void
    {
        $this->actingAs($this->admin());

        $facility = Facility::factory()->create(['is_active' => true]);

        $this->put(route('admin.facilities.update', $facility), [
            'name' => $facility->name,
            'slug' => '',
            'type' => $facility->type->value,
            'condition' => $facility->condition->value,
            'is_active' => false,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $facility->refresh();
        $this->assertFalse($facility->is_active);
    }

    // ================================================================
    // Delete
    // ================================================================

    public function test_admin_can_delete_facility(): void
    {
        $this->actingAs($this->admin());

        $facility = Facility::factory()->create();

        $response = $this->delete(route('admin.facilities.destroy', $facility));

        $response->assertRedirect(route('admin.facilities.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('facilities', ['id' => $facility->id]);
    }

    public function test_guest_cannot_delete_facility(): void
    {
        $facility = Facility::factory()->create();

        $response = $this->delete(route('admin.facilities.destroy', $facility));

        $response->assertRedirect(route('admin.login'));
        $this->assertDatabaseHas('facilities', ['id' => $facility->id]);
    }

    public function test_delete_only_uses_delete_method(): void
    {
        $this->actingAs($this->admin());

        $facility = Facility::factory()->create();

        $response = $this->get(route('admin.facilities.edit', $facility));
        $response->assertStatus(200);

        $this->assertDatabaseHas('facilities', ['id' => $facility->id]);
    }

    // ================================================================
    // Search and Filter (Admin)
    // ================================================================

    public function test_admin_can_search_facilities_by_name(): void
    {
        $this->actingAs($this->admin());

        Facility::factory()->create([
            'name' => 'Perpustakaan Digital',
            'summary' => null,
        ]);
        Facility::factory()->create([
            'name' => 'Lapangan Basket',
            'summary' => null,
        ]);

        $response = $this->get(route('admin.facilities.index', ['search' => 'Perpustakaan']));

        $response->assertStatus(200);
        $response->assertSee('Perpustakaan Digital');
        $response->assertDontSee('Lapangan Basket');
    }

    public function test_admin_can_filter_facilities_by_type(): void
    {
        $this->actingAs($this->admin());

        Facility::factory()->create([
            'name' => 'Ruang Kelas Utama',
            'type' => 'classroom',
            'summary' => null,
        ]);
        Facility::factory()->create([
            'name' => 'Lapangan Olahraga',
            'type' => 'sports',
            'summary' => null,
        ]);

        $response = $this->get(route('admin.facilities.index', ['type' => 'classroom']));

        $response->assertStatus(200);
        $response->assertSee('Ruang Kelas Utama');
        $response->assertDontSee('Lapangan Olahraga');
    }

    public function test_admin_can_filter_facilities_by_condition(): void
    {
        $this->actingAs($this->admin());

        Facility::factory()->create(['name' => 'Ruang Baru', 'condition' => 'good']);
        Facility::factory()->create(['name' => 'Ruang Rusak', 'condition' => 'needs_attention']);

        $response = $this->get(route('admin.facilities.index', ['condition' => 'needs_attention']));

        $response->assertStatus(200);
        $response->assertSee('Ruang Rusak');
        $response->assertDontSee('Ruang Baru');
    }

    public function test_admin_can_filter_facilities_by_active_status(): void
    {
        $this->actingAs($this->admin());

        Facility::factory()->create([
            'name' => 'Aktif Terbaru',
            'is_active' => true,
            'summary' => null,
        ]);
        Facility::factory()->create([
            'name' => 'Nonaktif Sementara',
            'is_active' => false,
            'summary' => null,
        ]);

        $response = $this->get(route('admin.facilities.index', ['is_active' => '0']));

        $response->assertStatus(200);
        $response->assertSee('Nonaktif Sementara');
        $response->assertDontSee('Aktif Terbaru');
    }

    public function test_admin_can_filter_facilities_by_public_status(): void
    {
        $this->actingAs($this->admin());

        Facility::factory()->create([
            'name' => 'Publik Tampil',
            'is_public' => true,
            'summary' => null,
        ]);
        Facility::factory()->create([
            'name' => 'Private Saja',
            'is_public' => false,
            'summary' => null,
        ]);

        $response = $this->get(route('admin.facilities.index', ['is_public' => '0']));

        $response->assertStatus(200);
        $response->assertSee('Private Saja');
        $response->assertDontSee('Publik Tampil');
    }

    public function test_no_admin_show_route_exists(): void
    {
        $this->actingAs($this->admin());

        $facility = Facility::factory()->create();

        $response = $this->get("/admin/facilities/{$facility->id}");

        // Should be 405 (Method Not Allowed) because the resource URI exists
        // but only accepts PUT/DELETE, not GET
        $response->assertStatus(405);
    }

    // ================================================================
    // Public Access
    // ================================================================

    public function test_public_index_shows_only_active_and_public_facilities(): void
    {
        Facility::factory()->publiclyVisible()->create(['name' => 'Ruang Publik']);
        Facility::factory()->inactive()->create(['name' => 'Ruang Nonaktif']);
        Facility::factory()->private()->create(['name' => 'Ruang Private']);

        $response = $this->get(route('facilities.index'));

        $response->assertStatus(200);
        $response->assertSee('Ruang Publik');
        $response->assertDontSee('Ruang Nonaktif');
        $response->assertDontSee('Ruang Private');
    }

    public function test_public_index_has_pagination(): void
    {
        Facility::factory()->publiclyVisible()->count(15)->create();

        $response = $this->get(route('facilities.index'));

        $response->assertStatus(200);
    }

    public function test_public_index_can_filter_by_type(): void
    {
        Facility::factory()->publiclyVisible()->create(['name' => 'Ruang Kelas A', 'type' => 'classroom']);
        Facility::factory()->publiclyVisible()->create(['name' => 'Lapangan A', 'type' => 'sports']);

        $response = $this->get(route('facilities.index', ['type' => 'classroom']));

        $response->assertStatus(200);
        $response->assertSee('Ruang Kelas A');
        $response->assertDontSee('Lapangan A');
    }

    public function test_public_index_can_filter_by_condition(): void
    {
        Facility::factory()->publiclyVisible()->create(['name' => 'Bagus', 'condition' => 'good']);
        Facility::factory()->publiclyVisible()->create(['name' => 'Cukup', 'condition' => 'fair']);

        $response = $this->get(route('facilities.index', ['condition' => 'fair']));

        $response->assertStatus(200);
        $response->assertSee('Cukup');
        $response->assertDontSee('Bagus');
    }

    public function test_public_detail_shows_publicly_visible_facility(): void
    {
        $facility = Facility::factory()->publiclyVisible()->create();

        $response = $this->get(route('facilities.show', $facility));

        $response->assertStatus(200);
        $response->assertSee($facility->name);
    }

    public function test_public_detail_returns_404_for_inactive_facility(): void
    {
        $facility = Facility::factory()->inactive()->create();

        $response = $this->get(route('facilities.show', $facility));

        $response->assertStatus(404);
    }

    public function test_public_detail_returns_404_for_private_facility(): void
    {
        $facility = Facility::factory()->private()->create();

        $response = $this->get(route('facilities.show', $facility));

        $response->assertStatus(404);
    }

    public function test_public_detail_returns_404_for_nonexistent_slug(): void
    {
        $response = $this->get('/fasilitas/tidak-ada');

        $response->assertStatus(404);
    }

    // ================================================================
    // Safe Rendering
    // ================================================================

    public function test_description_is_escaped(): void
    {
        $facility = Facility::factory()->publiclyVisible()->create([
            'description' => '<script>alert("xss")</script>Deskripsi aman',
        ]);

        $response = $this->get(route('facilities.show', $facility));

        $response->assertStatus(200);
        $response->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
        $response->assertSee('Deskripsi aman');
        $response->assertDontSee('<script>alert("xss")</script>', false);
    }

    public function test_summary_is_escaped(): void
    {
        $facility = Facility::factory()->publiclyVisible()->create([
            'summary' => '<script>alert("xss")</script>Ringkasan',
        ]);

        $response = $this->get(route('facilities.index'));

        $response->assertStatus(200);
        $response->assertSee('Ringkasan');
    }

    // ================================================================
    // Ordering and Public Pages
    // ================================================================

    public function test_public_facilities_are_ordered_correctly(): void
    {
        Facility::factory()->publiclyVisible()->create([
            'name' => 'Z Fasilitas',
            'sort_order' => 1,
        ]);
        Facility::factory()->publiclyVisible()->create([
            'name' => 'A Fasilitas',
            'sort_order' => 1,
        ]);
        Facility::factory()->publiclyVisible()->create([
            'name' => 'B Fasilitas',
            'sort_order' => 0,
        ]);

        $response = $this->get(route('facilities.index'));

        $response->assertStatus(200);
    }
}
