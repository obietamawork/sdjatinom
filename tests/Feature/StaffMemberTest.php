<?php

namespace Tests\Feature;

use App\Enums\StaffMemberType;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\ImageFixture;
use Tests\TestCase;

class StaffMemberTest extends TestCase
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

    public function test_guest_cannot_access_admin_staff_members_index(): void
    {
        $this->get(route('admin.staff-members.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_guest_is_redirected_to_login_when_accessing_staff_members(): void
    {
        $this->get(route('admin.staff-members.index'))
            ->assertRedirect();
        $this->assertGuest();
    }

    public function test_admin_can_access_staff_members_index(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.staff-members.index'));

        $response->assertStatus(200);
        $response->assertSee('Guru dan Staf');
    }

    public function test_admin_can_access_create_form(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.staff-members.create'));

        $response->assertStatus(200);
        $response->assertSee('Tambah Profil');
    }

    public function test_admin_can_access_edit_form(): void
    {
        $member = StaffMember::factory()->create();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.staff-members.edit', $member));

        $response->assertStatus(200);
        $response->assertSee('Edit Profil');
    }

    // ================================================================
    // Create
    // ================================================================

    public function test_admin_can_create_teacher_profile(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.staff-members.store'), [
            'name' => 'Siti Rahmawati',
            'type' => 'teacher',
            'position' => 'Guru Kelas',
            'subject_or_duty' => 'Matematika',
            'education' => 'S1 Pendidikan Guru Sekolah Dasar',
            'bio' => 'Guru berpengalaman sejak 2010.',
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 1,
        ]);

        $response->assertRedirect(route('admin.staff-members.index'));
        $response->assertSessionHas('success');

        $member = StaffMember::where('slug', 'siti-rahmawati')->first();
        $this->assertNotNull($member);
        $this->assertEquals(StaffMemberType::Teacher, $member->type);
        $this->assertEquals('Siti Rahmawati', $member->name);
        $this->assertEquals('Guru Kelas', $member->position);
        $this->assertEquals('Matematika', $member->subject_or_duty);
        $this->assertEquals('S1 Pendidikan Guru Sekolah Dasar', $member->education);
        $this->assertTrue($member->is_active);
        $this->assertTrue($member->is_public);
        $this->assertEquals(1, $member->sort_order);
    }

    public function test_admin_can_create_staff_profile(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.staff-members.store'), [
            'name' => 'Budi Santoso',
            'type' => 'staff',
            'position' => 'Tenaga Administrasi',
            'subject_or_duty' => 'Tata Usaha',
            'is_active' => true,
            'is_public' => true,
        ]);

        $response->assertRedirect(route('admin.staff-members.index'));

        $member = StaffMember::where('slug', 'budi-santoso')->first();
        $this->assertNotNull($member);
        $this->assertEquals(StaffMemberType::Staff, $member->type);
    }

    public function test_slug_is_auto_generated_when_empty(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.staff-members.store'), [
            'name' => 'Ahmad Fauzi',
            'type' => 'teacher',
            'position' => 'Guru Pendidikan Agama',
        ]);

        $this->assertDatabaseHas('staff_members', [
            'name' => 'Ahmad Fauzi',
            'slug' => 'ahmad-fauzi',
        ]);
    }

    public function test_slug_is_unique(): void
    {
        $this->actingAs($this->admin());

        StaffMember::factory()->create(['slug' => 'guru-berprestasi']);

        $response = $this->post(route('admin.staff-members.store'), [
            'name' => 'Guru Berprestasi',
            'slug' => 'guru-berprestasi',
            'type' => 'teacher',
            'position' => 'Guru',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_forbidden_slug_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.staff-members.store'), [
            'name' => 'Admin Profile',
            'slug' => 'admin',
            'type' => 'teacher',
            'position' => 'Guru',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_invalid_type_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.staff-members.store'), [
            'name' => 'Test',
            'type' => 'principal',
            'position' => 'Guru',
        ]);

        $response->assertSessionHasErrors('type');
    }

    public function test_name_is_required(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.staff-members.store'), [
            'name' => '',
            'type' => 'teacher',
            'position' => 'Guru',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_position_is_required(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.staff-members.store'), [
            'name' => 'Test',
            'type' => 'teacher',
            'position' => '',
        ]);

        $response->assertSessionHasErrors('position');
    }

    public function test_sort_order_minimum_is_zero(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.staff-members.store'), [
            'name' => 'Test',
            'type' => 'teacher',
            'position' => 'Guru',
            'sort_order' => -1,
        ]);

        $response->assertSessionHasErrors('sort_order');
    }

    public function test_boolean_fields_are_stored_correctly(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.staff-members.store'), [
            'name' => 'Test Profile',
            'type' => 'teacher',
            'position' => 'Guru',
            'is_active' => false,
            'is_public' => false,
            'sort_order' => 5,
        ]);

        $member = StaffMember::where('slug', 'test-profile')->first();
        $this->assertNotNull($member);
        $this->assertFalse($member->is_active);
        $this->assertFalse($member->is_public);
        $this->assertEquals(5, $member->sort_order);
    }

    public function test_sensitive_fields_are_not_stored(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.staff-members.store'), [
            'name' => 'Test',
            'type' => 'teacher',
            'position' => 'Guru',
            'nik' => '1234567890123456',
            'nip' => '198001012010011001',
            'phone' => '08123456789',
            'email' => 'test@example.com',
            'password' => 'secret',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $member = StaffMember::where('slug', 'test')->first();
        $this->assertNotNull($member);
        $this->assertNull($member->nik ?? null);
        $this->assertNull($member->nip ?? null);
        $this->assertNull($member->phone ?? null);
        $this->assertNull($member->email ?? null);
    }

    public function test_admin_can_create_staff_profile_with_processed_portrait_photo(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->post(route('admin.staff-members.store'), [
            'name' => 'Guru Bergambar',
            'type' => 'teacher',
            'position' => 'Guru Kelas',
            'image' => ImageFixture::jpeg(800, 1000),
            'image_alt_text' => 'Foto profil Guru Bergambar mengenakan seragam sekolah',
        ])->assertRedirect(route('admin.staff-members.index'));

        $member = StaffMember::where('slug', 'guru-bergambar')->firstOrFail();

        $this->assertSame('public', $member->image_disk);
        $this->assertSame('Foto profil Guru Bergambar mengenakan seragam sekolah', $member->image_alt_text);
        $this->assertStringEndsWith('.webp', $member->image_path);
        Storage::disk('public')->assertExists($member->image_path);
        Storage::disk('public')->assertExists($member->thumbnail_path);
    }

    // ================================================================
    // Update
    // ================================================================

    public function test_admin_can_update_profile(): void
    {
        $this->actingAs($this->admin());

        $member = StaffMember::factory()->create([
            'name' => 'Nama Lama',
            'slug' => 'nama-lama',
            'position' => 'Posisi Lama',
        ]);

        $response = $this->put(route('admin.staff-members.update', $member), [
            'name' => 'Nama Baru',
            'slug' => 'nama-lama',
            'type' => 'teacher',
            'position' => 'Posisi Baru',
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $response->assertRedirect(route('admin.staff-members.index'));
        $response->assertSessionHas('success');

        $member->refresh();
        $this->assertEquals('Nama Baru', $member->name);
        $this->assertEquals('Posisi Baru', $member->position);
    }

    public function test_slug_remains_unchanged_when_not_edited(): void
    {
        $this->actingAs($this->admin());

        $member = StaffMember::factory()->create([
            'name' => 'Nama Awal',
            'slug' => 'nama-awal',
        ]);

        $this->put(route('admin.staff-members.update', $member), [
            'name' => 'Nama Berubah',
            'slug' => 'nama-awal',
            'type' => $member->type->value,
            'position' => $member->position,
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $member->refresh();
        $this->assertEquals('nama-awal', $member->slug);
        $this->assertEquals('Nama Berubah', $member->name);
    }

    public function test_slug_can_be_changed(): void
    {
        $this->actingAs($this->admin());

        $member = StaffMember::factory()->create([
            'slug' => 'slug-lama',
        ]);

        $this->put(route('admin.staff-members.update', $member), [
            'name' => $member->name,
            'slug' => 'slug-baru',
            'type' => $member->type->value,
            'position' => $member->position,
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $member->refresh();
        $this->assertEquals('slug-baru', $member->slug);
    }

    public function test_forbidden_slug_is_rejected_on_update(): void
    {
        $this->actingAs($this->admin());

        $member = StaffMember::factory()->create();

        $response = $this->put(route('admin.staff-members.update', $member), [
            'name' => $member->name,
            'slug' => 'guru',
            'type' => $member->type->value,
            'position' => $member->position,
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_type_can_be_changed_validly(): void
    {
        $this->actingAs($this->admin());

        $member = StaffMember::factory()->teacher()->create();

        $this->put(route('admin.staff-members.update', $member), [
            'name' => $member->name,
            'slug' => '',
            'type' => 'staff',
            'position' => $member->position,
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $member->refresh();
        $this->assertEquals(StaffMemberType::Staff, $member->type);
    }

    public function test_active_status_can_be_toggled(): void
    {
        $this->actingAs($this->admin());

        $member = StaffMember::factory()->create(['is_active' => true]);

        $this->put(route('admin.staff-members.update', $member), [
            'name' => $member->name,
            'slug' => '',
            'type' => $member->type->value,
            'position' => $member->position,
            'is_active' => false,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $member->refresh();
        $this->assertFalse($member->is_active);
    }

    public function test_public_status_can_be_toggled(): void
    {
        $this->actingAs($this->admin());

        $member = StaffMember::factory()->create(['is_public' => true]);

        $this->put(route('admin.staff-members.update', $member), [
            'name' => $member->name,
            'slug' => '',
            'type' => $member->type->value,
            'position' => $member->position,
            'is_active' => true,
            'is_public' => false,
            'sort_order' => 0,
        ]);

        $member->refresh();
        $this->assertFalse($member->is_public);
    }

    public function test_professional_data_can_be_updated(): void
    {
        $this->actingAs($this->admin());

        $member = StaffMember::factory()->create([
            'subject_or_duty' => 'Matematika',
            'education' => 'S1 PGSD',
            'bio' => 'Bio lama.',
        ]);

        $this->put(route('admin.staff-members.update', $member), [
            'name' => $member->name,
            'slug' => '',
            'type' => $member->type->value,
            'position' => $member->position,
            'subject_or_duty' => 'IPA',
            'education' => 'S2 Manajemen Pendidikan',
            'bio' => 'Bio baru.',
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $member->refresh();
        $this->assertEquals('IPA', $member->subject_or_duty);
        $this->assertEquals('S2 Manajemen Pendidikan', $member->education);
        $this->assertEquals('Bio baru.', $member->bio);
    }

    // ================================================================
    // Delete
    // ================================================================

    public function test_admin_can_delete_profile(): void
    {
        $this->actingAs($this->admin());

        $member = StaffMember::factory()->create();

        $response = $this->delete(route('admin.staff-members.destroy', $member));

        $response->assertRedirect(route('admin.staff-members.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('staff_members', ['id' => $member->id]);
    }

    public function test_guest_cannot_delete_profile(): void
    {
        $member = StaffMember::factory()->create();

        $response = $this->delete(route('admin.staff-members.destroy', $member));

        $response->assertRedirect(route('admin.login'));
        $this->assertDatabaseHas('staff_members', ['id' => $member->id]);
    }

    public function test_delete_only_uses_delete_method(): void
    {
        $this->actingAs($this->admin());

        $member = StaffMember::factory()->create();

        $response = $this->get(route('admin.staff-members.index'));
        $response->assertStatus(200);

        $this->assertStringContainsString('method="POST"', $response->getContent());
        $this->assertStringContainsString('name="_method" value="DELETE"', $response->getContent());
    }

    public function test_no_admin_show_route(): void
    {
        $member = StaffMember::factory()->create();

        $this->actingAs($this->admin());

        $response = $this->get("/admin/staff-members/{$member->slug}");
        // Resource route without 'show' returns 405 Method Not Allowed
        $response->assertStatus(405);
    }

    // ================================================================
    // Public Index
    // ================================================================

    public function test_public_index_shows_active_and_public_teachers(): void
    {
        $visibleTeacher = StaffMember::factory()->teacher()->publiclyVisible()->create([
            'name' => 'Guru Tampil',
        ]);
        StaffMember::factory()->teacher()->inactive()->create(['name' => 'Guru Nonaktif']);
        StaffMember::factory()->teacher()->private()->create(['name' => 'Guru Private']);

        $response = $this->get(route('staff-members.index'));

        $response->assertStatus(200);
        $response->assertSee('Guru Tampil');
        $response->assertSee('Guru');
        $response->assertDontSee('Guru Nonaktif');
        $response->assertDontSee('Guru Private');
    }

    public function test_public_index_shows_active_and_public_staff(): void
    {
        $visibleStaff = StaffMember::factory()->staff()->publiclyVisible()->create([
            'name' => 'Staf Tampil',
        ]);
        StaffMember::factory()->staff()->inactive()->create(['name' => 'Staf Nonaktif']);

        $response = $this->get(route('staff-members.index'));

        $response->assertStatus(200);
        $response->assertSee('Staf Tampil');
        $response->assertSee('Tenaga Kependidikan');
        $response->assertDontSee('Staf Nonaktif');
    }

    public function test_inactive_profiles_are_not_shown_publicly(): void
    {
        StaffMember::factory()->teacher()->inactive()->create([
            'name' => 'Tidak Aktif',
            'is_public' => true,
        ]);

        $response = $this->get(route('staff-members.index'));

        $response->assertDontSee('Tidak Aktif');
    }

    public function test_private_profiles_are_not_shown_publicly(): void
    {
        StaffMember::factory()->teacher()->private()->create([
            'name' => 'Tidak Publik',
            'is_active' => true,
        ]);

        $response = $this->get(route('staff-members.index'));

        $response->assertDontSee('Tidak Publik');
    }

    public function test_public_filter_teacher_works(): void
    {
        StaffMember::factory()->teacher()->publiclyVisible()->create(['name' => 'Guru Satu']);
        StaffMember::factory()->staff()->publiclyVisible()->create(['name' => 'Staf Satu']);

        $response = $this->get(route('staff-members.index', ['type' => 'teacher']));

        $response->assertStatus(200);
        $response->assertSee('Guru Satu');
        $response->assertDontSee('Staf Satu');
    }

    public function test_public_filter_staff_works(): void
    {
        StaffMember::factory()->teacher()->publiclyVisible()->create(['name' => 'Guru Satu']);
        StaffMember::factory()->staff()->publiclyVisible()->create(['name' => 'Staf Satu']);

        $response = $this->get(route('staff-members.index', ['type' => 'staff']));

        $response->assertStatus(200);
        $response->assertSee('Staf Satu');
        $response->assertDontSee('Guru Satu');
    }

    public function test_public_ordering_is_correct(): void
    {
        StaffMember::factory()->teacher()->publiclyVisible()->create([
            'name' => 'A Teacher',
            'sort_order' => 2,
        ]);
        StaffMember::factory()->teacher()->publiclyVisible()->create([
            'name' => 'B Teacher',
            'sort_order' => 1,
        ]);
        StaffMember::factory()->teacher()->publiclyVisible()->create([
            'name' => 'C Teacher',
            'sort_order' => 1,
        ]);

        $response = $this->get(route('staff-members.index'));

        $response->assertStatus(200);
        // B Teacher (sort_order 1) should come before C Teacher (sort_order 1, name B < C)
        // A Teacher (sort_order 2) should come last
        $response->assertSeeInOrder(['B Teacher', 'C Teacher', 'A Teacher']);
    }

    // ================================================================
    // Public Detail
    // ================================================================

    public function test_active_and_public_profile_can_be_opened(): void
    {
        $member = StaffMember::factory()->teacher()->publiclyVisible()->create([
            'name' => 'Detail Guru',
            'bio' => 'Bio detail.',
        ]);

        $response = $this->get(route('staff-members.show', $member));

        $response->assertStatus(200);
        $response->assertSee('Detail Guru');
        $response->assertSee('Bio detail.');
    }

    public function test_inactive_profile_returns_404(): void
    {
        $member = StaffMember::factory()->teacher()->inactive()->create([
            'is_public' => true,
        ]);

        $response = $this->get(route('staff-members.show', $member));

        $response->assertStatus(404);
    }

    public function test_private_profile_returns_404(): void
    {
        $member = StaffMember::factory()->teacher()->private()->create([
            'is_active' => true,
        ]);

        $response = $this->get(route('staff-members.show', $member));

        $response->assertStatus(404);
    }

    public function test_nonexistent_slug_returns_404(): void
    {
        $response = $this->get('/guru-dan-staf/tidak-ada');

        $response->assertStatus(404);
    }

    public function test_bio_html_is_escaped(): void
    {
        $this->actingAs($this->admin());

        $member = StaffMember::factory()->publiclyVisible()->create([
            'bio' => '<script>alert("xss")</script>Bio aman',
        ]);

        $response = $this->get(route('staff-members.show', $member));

        $response->assertStatus(200);
        $response->assertDontSee('<script>', false);
        $response->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;Bio aman', false);
    }

    public function test_profile_without_bio_can_be_displayed(): void
    {
        $member = StaffMember::factory()->publiclyVisible()->create([
            'bio' => null,
        ]);

        $response = $this->get(route('staff-members.show', $member));

        $response->assertStatus(200);
        $response->assertSee($member->name);
    }

    public function test_profile_without_education_can_be_displayed(): void
    {
        $member = StaffMember::factory()->publiclyVisible()->create([
            'education' => null,
        ]);

        $response = $this->get(route('staff-members.show', $member));

        $response->assertStatus(200);
        $response->assertDontSee('Pendidikan Terakhir');
    }

    public function test_subject_shown_for_teacher_when_available(): void
    {
        $member = StaffMember::factory()->teacher()->publiclyVisible()->create([
            'subject_or_duty' => 'Matematika',
        ]);

        $response = $this->get(route('staff-members.show', $member));

        $response->assertStatus(200);
        $response->assertSee('Matematika');
    }

    public function test_duty_shown_for_staff_when_available(): void
    {
        $member = StaffMember::factory()->staff()->publiclyVisible()->create([
            'subject_or_duty' => 'Tata Usaha',
        ]);

        $response = $this->get(route('staff-members.show', $member));

        $response->assertStatus(200);
        $response->assertSee('Tata Usaha');
    }

    // ================================================================
    // Privacy
    // ================================================================

    public function test_public_response_does_not_contain_sensitive_fields(): void
    {
        $member = StaffMember::factory()->teacher()->publiclyVisible()->create();

        $response = $this->get(route('staff-members.show', $member));

        $response->assertStatus(200);
        $response->assertDontSee('NIK');
        $response->assertDontSee('NIP');
        $response->assertDontSee('nomor telepon');
        $response->assertDontSee('email');
    }

    public function test_admin_form_does_not_have_nik_input(): void
    {
        $this->actingAs($this->admin());

        $response = $this->get(route('admin.staff-members.create'));

        $response->assertStatus(200);
        $response->assertDontSee('name="nik"', false);
        $response->assertDontSee('name="nip"', false);
        $response->assertDontSee('name="niy"', false);
    }

    public function test_admin_form_does_not_have_phone_input(): void
    {
        $this->actingAs($this->admin());

        $response = $this->get(route('admin.staff-members.create'));

        $response->assertStatus(200);
        $response->assertDontSee('name="phone"', false);
        $response->assertDontSee('name="phone_number"', false);
        $response->assertDontSee('name="whatsapp"', false);
        $response->assertDontSee('name="personal_email"', false);
    }

    public function test_schema_has_no_sensitive_columns(): void
    {
        $columns = \Schema::getColumnListing('staff_members');

        $sensitiveColumns = ['nik', 'nip', 'niy', 'phone', 'phone_number',
            'personal_email', 'email', 'birth_date', 'birth_place',
            'address', 'marital_status', 'spouse_name', 'password',
            'bank_account', 'salary', 'health_info', 'identity_document',
        ];

        foreach ($sensitiveColumns as $col) {
            $this->assertNotContains($col, $columns, "Column '{$col}' should not exist in staff_members table.");
        }
    }

    // ================================================================
    // Admin Search and Filter
    // ================================================================

    public function test_admin_search_by_name_works(): void
    {
        $this->actingAs($this->admin());

        StaffMember::factory()->create(['name' => 'Target Nama']);
        StaffMember::factory()->create(['name' => 'Lainnya']);

        $response = $this->get(route('admin.staff-members.index', ['search' => 'Target']));

        $response->assertStatus(200);
        $response->assertSee('Target Nama');
        $response->assertDontSee('Lainnya');
    }

    public function test_admin_search_by_slug_works(): void
    {
        $this->actingAs($this->admin());

        StaffMember::factory()->create(['name' => 'Target Slug', 'slug' => 'target-slug']);
        StaffMember::factory()->create(['name' => 'Lainnya', 'slug' => 'lainnya']);

        $response = $this->get(route('admin.staff-members.index', ['search' => 'target-slug']));

        $response->assertStatus(200);
        $response->assertSee('Target Slug');
        $response->assertDontSee('Lainnya');
    }

    public function test_admin_search_by_position_works(): void
    {
        $this->actingAs($this->admin());

        StaffMember::factory()->create(['position' => 'Kepala Sekolah', 'name' => 'Kepsek']);
        StaffMember::factory()->create(['position' => 'Guru Kelas', 'name' => 'Guru Kelas']);

        $response = $this->get(route('admin.staff-members.index', ['search' => 'Kepala']));

        $response->assertStatus(200);
        $response->assertSee('Kepsek');
        $response->assertDontSee('Guru Kelas');
    }

    public function test_admin_search_by_subject_or_duty_works(): void
    {
        $this->actingAs($this->admin());

        StaffMember::factory()->create(['subject_or_duty' => 'Matematika', 'name' => 'Guru MTK']);
        StaffMember::factory()->create(['subject_or_duty' => 'IPA', 'name' => 'Guru IPA']);

        $response = $this->get(route('admin.staff-members.index', ['search' => 'Matematika']));

        $response->assertStatus(200);
        $response->assertSee('Guru MTK');
        $response->assertDontSee('Guru IPA');
    }

    public function test_admin_filter_teacher_works(): void
    {
        $this->actingAs($this->admin());

        StaffMember::factory()->teacher()->create(['name' => 'Guru Satu']);
        StaffMember::factory()->staff()->create(['name' => 'Staf Satu']);

        $response = $this->get(route('admin.staff-members.index', ['type' => 'teacher']));

        $response->assertStatus(200);
        $response->assertSee('Guru Satu');
        $response->assertDontSee('Staf Satu');
    }

    public function test_admin_filter_staff_works(): void
    {
        $this->actingAs($this->admin());

        StaffMember::factory()->teacher()->create(['name' => 'Guru Satu']);
        StaffMember::factory()->staff()->create(['name' => 'Staf Satu']);

        $response = $this->get(route('admin.staff-members.index', ['type' => 'staff']));

        $response->assertStatus(200);
        $response->assertSee('Staf Satu');
        $response->assertDontSee('Guru Satu');
    }

    public function test_admin_filter_active_works(): void
    {
        $this->actingAs($this->admin());

        StaffMember::factory()->create(['name' => 'Aktif B', 'is_active' => true]);
        StaffMember::factory()->create(['name' => 'Nonaktif B', 'is_active' => false]);

        $response = $this->get(route('admin.staff-members.index', ['is_active' => '1']));

        $response->assertStatus(200);
        $response->assertSee('Aktif B');
        $response->assertDontSee('Nonaktif B');
    }

    public function test_admin_filter_inactive_works(): void
    {
        $this->actingAs($this->admin());

        StaffMember::factory()->create(['name' => 'Aktif C', 'is_active' => true]);
        StaffMember::factory()->create(['name' => 'Nonaktif C', 'is_active' => false]);

        $response = $this->get(route('admin.staff-members.index', ['is_active' => '0']));

        $response->assertStatus(200);
        $response->assertSee('Nonaktif C');
        $response->assertDontSee('Aktif C');
    }

    public function test_admin_filter_public_works(): void
    {
        $this->actingAs($this->admin());

        StaffMember::factory()->create(['name' => 'Publik', 'is_public' => true]);
        StaffMember::factory()->create(['name' => 'Private', 'is_public' => false]);

        $response = $this->get(route('admin.staff-members.index', ['is_public' => '1']));

        $response->assertStatus(200);
        $response->assertSee('Publik');
        $response->assertDontSee('Private');
    }

    public function test_admin_filter_private_works(): void
    {
        $this->actingAs($this->admin());

        StaffMember::factory()->create(['name' => 'Publik D', 'is_public' => true]);
        StaffMember::factory()->create(['name' => 'Private D', 'is_public' => false]);

        $response = $this->get(route('admin.staff-members.index', ['is_public' => '0']));

        $response->assertStatus(200);
        $response->assertSee('Private D');
        $response->assertDontSee('Publik D');
    }

    // ================================================================
    // Model Scopes
    // ================================================================

    public function test_scope_active_returns_only_active(): void
    {
        StaffMember::factory()->create(['is_active' => true, 'name' => 'Aktif']);
        StaffMember::factory()->create(['is_active' => false, 'name' => 'Nonaktif']);

        $active = StaffMember::active()->get();

        $this->assertCount(1, $active);
        $this->assertEquals('Aktif', $active->first()->name);
    }

    public function test_scope_publicly_visible_returns_only_active_and_public(): void
    {
        StaffMember::factory()->create(['is_active' => true, 'is_public' => true, 'name' => 'Visible']);
        StaffMember::factory()->create(['is_active' => false, 'is_public' => true, 'name' => 'Inactive']);
        StaffMember::factory()->create(['is_active' => true, 'is_public' => false, 'name' => 'Private']);

        $visible = StaffMember::publiclyVisible()->get();

        $this->assertCount(1, $visible);
        $this->assertEquals('Visible', $visible->first()->name);
    }

    public function test_scope_teachers_returns_only_teachers(): void
    {
        StaffMember::factory()->teacher()->create(['name' => 'Guru']);
        StaffMember::factory()->staff()->create(['name' => 'Staf']);

        $teachers = StaffMember::teachers()->get();

        $this->assertCount(1, $teachers);
        $this->assertEquals('Guru', $teachers->first()->name);
    }

    public function test_scope_staff_returns_only_staff(): void
    {
        StaffMember::factory()->teacher()->create(['name' => 'Guru']);
        StaffMember::factory()->staff()->create(['name' => 'Staf']);

        $staff = StaffMember::staff()->get();

        $this->assertCount(1, $staff);
        $this->assertEquals('Staf', $staff->first()->name);
    }

    public function test_scope_ordered_returns_correct_order(): void
    {
        StaffMember::factory()->create(['sort_order' => 2, 'name' => 'B', 'is_active' => true, 'is_public' => true]);
        StaffMember::factory()->create(['sort_order' => 1, 'name' => 'C', 'is_active' => true, 'is_public' => true]);
        StaffMember::factory()->create(['sort_order' => 1, 'name' => 'A', 'is_active' => true, 'is_public' => true]);

        $ordered = StaffMember::ordered()->get();

        $this->assertEquals('A', $ordered[0]->name);
        $this->assertEquals('C', $ordered[1]->name);
        $this->assertEquals('B', $ordered[2]->name);
    }

    public function test_is_publicly_visible_method(): void
    {
        $visible = StaffMember::factory()->publiclyVisible()->create();
        $inactive = StaffMember::factory()->inactive()->create();
        $private = StaffMember::factory()->private()->create();

        $this->assertTrue($visible->isPubliclyVisible());
        $this->assertFalse($inactive->isPubliclyVisible());
        $this->assertFalse($private->isPubliclyVisible());
    }
}
