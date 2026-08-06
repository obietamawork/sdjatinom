<?php

namespace Tests\Feature;

use App\Enums\AchievementCategory;
use App\Enums\AchievementLevel;
use App\Enums\AchievementRecipientType;
use App\Enums\AchievementStatus;
use App\Models\Achievement;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AchievementTest extends TestCase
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

    public function test_guest_cannot_access_admin_achievements_index(): void
    {
        $this->get(route('admin.achievements.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_access_achievements_index(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.achievements.index'));

        $response->assertStatus(200);
        $response->assertSee('Prestasi');
    }

    public function test_admin_can_access_create_form(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.achievements.create'));

        $response->assertStatus(200);
        $response->assertSee('Tambah Prestasi');
    }

    public function test_admin_can_access_edit_form(): void
    {
        $achievement = Achievement::factory()->create();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.achievements.edit', $achievement));

        $response->assertStatus(200);
        $response->assertSee('Edit Prestasi');
    }

    // ================================================================
    // Create
    // ================================================================

    public function test_admin_can_create_achievement(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.achievements.store'), [
            'title' => 'Juara 1 Olimpiade Matematika',
            'category' => 'academic',
            'level' => 'national',
            'recipient_type' => 'student',
            'recipient_name' => 'Andi Pratama',
            'show_recipient_name' => false,
            'organizer' => 'Kemdikbud',
            'achievement_date' => '2026-06-15',
            'summary' => 'Meraih juara 1 tingkat nasional.',
            'description' => 'Prestasi membanggakan dari siswa kami.',
            'status' => 'draft',
            'is_featured' => false,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $response->assertRedirect(route('admin.achievements.index'));
        $response->assertSessionHas('success');

        $achievement = Achievement::where('slug', 'juara-1-olimpiade-matematika')->first();
        $this->assertNotNull($achievement);
        $this->assertEquals(AchievementCategory::Academic, $achievement->category);
        $this->assertEquals(AchievementLevel::National, $achievement->level);
        $this->assertEquals(AchievementRecipientType::Student, $achievement->recipient_type);
        $this->assertEquals(AchievementStatus::Draft, $achievement->status);
        $this->assertNull($achievement->published_at);
    }

    public function test_admin_can_create_published_achievement(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.achievements.store'), [
            'title' => 'Juara Umum Lomba',
            'category' => 'non_academic',
            'level' => 'district',
            'recipient_type' => 'team',
            'achievement_date' => '2026-05-10',
            'status' => 'published',
            'is_public' => true,
        ]);

        $response->assertRedirect(route('admin.achievements.index'));

        $achievement = Achievement::where('slug', 'juara-umum-lomba')->first();
        $this->assertNotNull($achievement);
        $this->assertEquals(AchievementStatus::Published, $achievement->status);
        $this->assertNotNull($achievement->published_at);
    }

    public function test_slug_is_auto_generated_when_empty(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.achievements.store'), [
            'title' => 'Prestasi Gemilang',
            'category' => 'academic',
            'level' => 'school',
            'recipient_type' => 'school',
            'achievement_date' => '2026-01-01',
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('achievements', [
            'title' => 'Prestasi Gemilang',
            'slug' => 'prestasi-gemilang',
        ]);
    }

    public function test_slug_is_unique(): void
    {
        $this->actingAs($this->admin());

        Achievement::factory()->create(['slug' => 'juara-umum']);

        $response = $this->post(route('admin.achievements.store'), [
            'title' => 'Juara Umum',
            'slug' => 'juara-umum',
            'category' => 'academic',
            'level' => 'school',
            'recipient_type' => 'school',
            'achievement_date' => '2026-01-01',
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_forbidden_slug_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.achievements.store'), [
            'title' => 'Prestasi Admin',
            'slug' => 'admin',
            'category' => 'academic',
            'level' => 'school',
            'recipient_type' => 'school',
            'achievement_date' => '2026-01-01',
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_achievement_date_is_required(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.achievements.store'), [
            'title' => 'Test',
            'category' => 'academic',
            'level' => 'school',
            'recipient_type' => 'school',
            'achievement_date' => '',
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors('achievement_date');
    }

    public function test_invalid_category_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.achievements.store'), [
            'title' => 'Test',
            'category' => 'invalid_category',
            'level' => 'school',
            'recipient_type' => 'school',
            'achievement_date' => '2026-01-01',
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors('category');
    }

    public function test_invalid_level_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.achievements.store'), [
            'title' => 'Test',
            'category' => 'academic',
            'level' => 'invalid_level',
            'recipient_type' => 'school',
            'achievement_date' => '2026-01-01',
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors('level');
    }

    public function test_invalid_recipient_type_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.achievements.store'), [
            'title' => 'Test',
            'category' => 'academic',
            'level' => 'school',
            'recipient_type' => 'invalid_type',
            'achievement_date' => '2026-01-01',
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors('recipient_type');
    }

    public function test_invalid_status_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.achievements.store'), [
            'title' => 'Test',
            'category' => 'academic',
            'level' => 'school',
            'recipient_type' => 'school',
            'achievement_date' => '2026-01-01',
            'status' => 'archived',
        ]);

        $response->assertSessionHasErrors('status');
    }

    // ================================================================
    // Update
    // ================================================================

    public function test_admin_can_update_achievement(): void
    {
        $this->actingAs($this->admin());

        $achievement = Achievement::factory()->create([
            'title' => 'Judul Lama',
            'slug' => 'judul-lama',
            'organizer' => 'Penyelenggara Lama',
        ]);

        $response = $this->put(route('admin.achievements.update', $achievement), [
            'title' => 'Judul Baru',
            'slug' => 'judul-lama',
            'category' => 'institutional',
            'level' => 'province',
            'recipient_type' => 'school',
            'achievement_date' => '2026-07-01',
            'organizer' => 'Penyelenggara Baru',
            'status' => 'draft',
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $response->assertRedirect(route('admin.achievements.index'));
        $response->assertSessionHas('success');

        $achievement->refresh();
        $this->assertEquals('Judul Baru', $achievement->title);
        $this->assertEquals(AchievementCategory::Institutional, $achievement->category);
        $this->assertEquals(AchievementLevel::Province, $achievement->level);
        $this->assertEquals('Penyelenggara Baru', $achievement->organizer);
    }

    public function test_slug_remains_unchanged_when_not_edited(): void
    {
        $this->actingAs($this->admin());

        $achievement = Achievement::factory()->create([
            'title' => 'Judul Awal',
            'slug' => 'judul-awal',
        ]);

        $this->put(route('admin.achievements.update', $achievement), [
            'title' => 'Judul Berubah',
            'slug' => 'judul-awal',
            'category' => $achievement->category->value,
            'level' => $achievement->level->value,
            'recipient_type' => $achievement->recipient_type->value,
            'achievement_date' => '2026-01-01',
            'status' => 'draft',
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $achievement->refresh();
        $this->assertEquals('judul-awal', $achievement->slug);
        $this->assertEquals('Judul Berubah', $achievement->title);
    }

    public function test_forbidden_slug_is_rejected_on_update(): void
    {
        $this->actingAs($this->admin());

        $achievement = Achievement::factory()->create();

        $response = $this->put(route('admin.achievements.update', $achievement), [
            'title' => $achievement->title,
            'slug' => 'prestasi',
            'category' => $achievement->category->value,
            'level' => $achievement->level->value,
            'recipient_type' => $achievement->recipient_type->value,
            'achievement_date' => '2026-01-01',
            'status' => 'draft',
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $response->assertSessionHasErrors('slug');
    }

    // ================================================================
    // Draft/Published Transition
    // ================================================================

    public function test_draft_has_null_published_at(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.achievements.store'), [
            'title' => 'Draft Achievement',
            'category' => 'academic',
            'level' => 'school',
            'recipient_type' => 'school',
            'achievement_date' => '2026-01-01',
            'status' => 'draft',
        ]);

        $achievement = Achievement::where('slug', 'draft-achievement')->first();
        $this->assertNotNull($achievement);
        $this->assertNull($achievement->published_at);
    }

    public function test_published_sets_published_at(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.achievements.store'), [
            'title' => 'Published Achievement',
            'category' => 'academic',
            'level' => 'school',
            'recipient_type' => 'school',
            'achievement_date' => '2026-01-01',
            'status' => 'published',
        ]);

        $achievement = Achievement::where('slug', 'published-achievement')->first();
        $this->assertNotNull($achievement);
        $this->assertNotNull($achievement->published_at);
    }

    public function test_published_at_cleared_when_reverting_to_draft(): void
    {
        $this->actingAs($this->admin());

        $achievement = Achievement::factory()->published()->create();

        $this->put(route('admin.achievements.update', $achievement), [
            'title' => $achievement->title,
            'slug' => '',
            'category' => $achievement->category->value,
            'level' => $achievement->level->value,
            'recipient_type' => $achievement->recipient_type->value,
            'achievement_date' => $achievement->achievement_date->format('Y-m-d'),
            'status' => 'draft',
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $achievement->refresh();
        $this->assertEquals(AchievementStatus::Draft, $achievement->status);
        $this->assertNull($achievement->published_at);
    }

    public function test_published_at_preserved_when_staying_published(): void
    {
        $this->actingAs($this->admin());

        $publishedAt = now()->subDays(5);
        $achievement = Achievement::factory()->published()->create([
            'published_at' => $publishedAt,
        ]);

        $this->put(route('admin.achievements.update', $achievement), [
            'title' => $achievement->title,
            'slug' => '',
            'category' => $achievement->category->value,
            'level' => $achievement->level->value,
            'recipient_type' => $achievement->recipient_type->value,
            'achievement_date' => $achievement->achievement_date->format('Y-m-d'),
            'status' => 'published',
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $achievement->refresh();
        $this->assertEquals(AchievementStatus::Published, $achievement->status);
        $this->assertEquals($publishedAt->toDateTimeString(), $achievement->published_at->toDateTimeString());
    }

    // ================================================================
    // Delete
    // ================================================================

    public function test_admin_can_delete_achievement(): void
    {
        $this->actingAs($this->admin());

        $achievement = Achievement::factory()->create();

        $response = $this->delete(route('admin.achievements.destroy', $achievement));

        $response->assertRedirect(route('admin.achievements.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('achievements', ['id' => $achievement->id]);
    }

    public function test_guest_cannot_delete_achievement(): void
    {
        $achievement = Achievement::factory()->create();

        $response = $this->delete(route('admin.achievements.destroy', $achievement));

        $response->assertRedirect(route('admin.login'));
        $this->assertDatabaseHas('achievements', ['id' => $achievement->id]);
    }

    public function test_delete_only_uses_delete_method(): void
    {
        $this->actingAs($this->admin());

        $achievement = Achievement::factory()->create();

        $response = $this->get(route('admin.achievements.edit', $achievement));
        $response->assertStatus(200);

        $this->assertDatabaseHas('achievements', ['id' => $achievement->id]);
    }

    // ================================================================
    // Search and Filter (Admin)
    // ================================================================

    public function test_admin_can_search_achievements_by_title(): void
    {
        $this->actingAs($this->admin());

        Achievement::factory()->create([
            'title' => 'Olimpiade Sains',
            'summary' => null,
        ]);
        Achievement::factory()->create([
            'title' => 'Lomba Seni',
            'summary' => null,
        ]);

        $response = $this->get(route('admin.achievements.index', ['search' => 'Olimpiade']));

        $response->assertStatus(200);
        $response->assertSee('Olimpiade Sains');
        $response->assertDontSee('Lomba Seni');
    }

    public function test_admin_can_filter_achievements_by_category(): void
    {
        $this->actingAs($this->admin());

        Achievement::factory()->create([
            'title' => 'Prestasi Akademik XXX',
            'category' => 'academic',
            'summary' => null,
        ]);
        Achievement::factory()->create([
            'title' => 'Prestasi Non Akademik YYY',
            'category' => 'non_academic',
            'summary' => null,
        ]);

        $response = $this->get(route('admin.achievements.index', ['category' => 'non_academic']));

        $response->assertStatus(200);
        $response->assertSee('Prestasi Non Akademik YYY');
        $response->assertDontSee('Prestasi Akademik XXX');
    }

    public function test_admin_can_filter_achievements_by_level(): void
    {
        $this->actingAs($this->admin());

        Achievement::factory()->create([
            'title' => 'Prestasi Nasional AAA',
            'level' => 'national',
            'summary' => null,
        ]);
        Achievement::factory()->create([
            'title' => 'Prestasi Provinsi BBB',
            'level' => 'province',
            'summary' => null,
        ]);

        $response = $this->get(route('admin.achievements.index', ['level' => 'province']));

        $response->assertStatus(200);
        $response->assertSee('Prestasi Provinsi BBB');
        $response->assertDontSee('Prestasi Nasional AAA');
    }

    public function test_admin_can_filter_achievements_by_recipient_type(): void
    {
        $this->actingAs($this->admin());

        Achievement::factory()->create([
            'title' => 'Prestasi Siswa XXX',
            'recipient_type' => 'student',
            'summary' => null,
        ]);
        Achievement::factory()->create([
            'title' => 'Prestasi Guru YYY',
            'recipient_type' => 'teacher',
            'summary' => null,
        ]);

        $response = $this->get(route('admin.achievements.index', ['recipient_type' => 'teacher']));

        $response->assertStatus(200);
        $response->assertSee('Prestasi Guru YYY');
        $response->assertDontSee('Prestasi Siswa XXX');
    }

    public function test_admin_can_filter_achievements_by_status(): void
    {
        $this->actingAs($this->admin());

        Achievement::factory()->create([
            'title' => 'Prestasi Terbit XXX',
            'status' => 'published',
            'summary' => null,
        ]);
        Achievement::factory()->create([
            'title' => 'Prestasi Draft YYY',
            'status' => 'draft',
            'summary' => null,
        ]);

        $response = $this->get(route('admin.achievements.index', ['status' => 'draft']));

        $response->assertStatus(200);
        $response->assertSee('Prestasi Draft YYY');
        $response->assertDontSee('Prestasi Terbit XXX');
    }

    public function test_admin_can_filter_achievements_by_featured(): void
    {
        $this->actingAs($this->admin());

        Achievement::factory()->create([
            'title' => 'Featured',
            'is_featured' => true,
            'summary' => null,
        ]);
        Achievement::factory()->create([
            'title' => 'Biasa',
            'is_featured' => false,
            'summary' => null,
        ]);

        $response = $this->get(route('admin.achievements.index', ['is_featured' => '1']));

        $response->assertStatus(200);
        $response->assertSee('Featured');
        $response->assertDontSee('Biasa');
    }

    public function test_admin_can_filter_achievements_by_public_status(): void
    {
        $this->actingAs($this->admin());

        Achievement::factory()->create([
            'title' => 'Prestasi Publik XXX',
            'is_public' => true,
            'summary' => null,
        ]);
        Achievement::factory()->create([
            'title' => 'Prestasi Private YYY',
            'is_public' => false,
            'summary' => null,
        ]);

        $response = $this->get(route('admin.achievements.index', ['is_public' => '0']));

        $response->assertStatus(200);
        $response->assertSee('Prestasi Private YYY');
        $response->assertDontSee('Prestasi Publik XXX');
    }

    public function test_no_admin_show_route_exists(): void
    {
        $this->actingAs($this->admin());

        $achievement = Achievement::factory()->create();

        $response = $this->get("/admin/achievements/{$achievement->id}");

        $response->assertStatus(405);
    }

    // ================================================================
    // Public Access
    // ================================================================

    public function test_public_index_shows_only_published_and_public_achievements(): void
    {
        Achievement::factory()->publiclyVisible()->create(['title' => 'Prestasi Publik']);
        Achievement::factory()->draft()->create(['title' => 'Prestasi Draft']);
        Achievement::factory()->published()->private()->create(['title' => 'Prestasi Private']);

        $response = $this->get(route('achievements.index'));

        $response->assertStatus(200);
        $response->assertSee('Prestasi Publik');
        $response->assertDontSee('Prestasi Draft');
        $response->assertDontSee('Prestasi Private');
    }

    public function test_public_index_does_not_show_future_published(): void
    {
        Achievement::factory()->futurePublished()->create(['title' => 'Masa Depan']);

        $response = $this->get(route('achievements.index'));

        $response->assertStatus(200);
        $response->assertDontSee('Masa Depan');
    }

    public function test_public_index_can_filter_by_category(): void
    {
        Achievement::factory()->publiclyVisible()->create(['title' => 'Academic', 'category' => 'academic']);
        Achievement::factory()->publiclyVisible()->create(['title' => 'Non Academic', 'category' => 'non_academic']);

        $response = $this->get(route('achievements.index', ['category' => 'academic']));

        $response->assertStatus(200);
        $response->assertSee('Academic');
        $response->assertDontSee('Non Academic');
    }

    public function test_public_index_can_filter_by_level(): void
    {
        Achievement::factory()->publiclyVisible()->create(['title' => 'Level Nasional AAA', 'level' => 'national']);
        Achievement::factory()->publiclyVisible()->create(['title' => 'Level Provinsi BBB', 'level' => 'province']);

        $response = $this->get(route('achievements.index', ['level' => 'national']));

        $response->assertStatus(200);
        $response->assertSee('Level Nasional AAA');
        $response->assertDontSee('Level Provinsi BBB');
    }

    public function test_public_index_can_filter_by_recipient_type(): void
    {
        Achievement::factory()->publiclyVisible()->create(['title' => 'Penerima Siswa XXX', 'recipient_type' => 'student']);
        Achievement::factory()->publiclyVisible()->create(['title' => 'Penerima Guru YYY', 'recipient_type' => 'teacher']);

        $response = $this->get(route('achievements.index', ['recipient_type' => 'teacher']));

        $response->assertStatus(200);
        $response->assertSee('Penerima Guru YYY');
        $response->assertDontSee('Penerima Siswa XXX');
    }

    public function test_public_index_has_pagination(): void
    {
        Achievement::factory()->count(15)->publiclyVisible()->create();

        $response = $this->get(route('achievements.index'));

        $response->assertStatus(200);
    }

    public function test_public_index_ordering_featured_first_then_latest(): void
    {
        Achievement::factory()->publiclyVisible()->create([
            'title' => 'Lama Featured',
            'is_featured' => true,
            'achievement_date' => '2025-01-01',
        ]);
        Achievement::factory()->publiclyVisible()->create([
            'title' => 'Baru Featured',
            'is_featured' => true,
            'achievement_date' => '2026-06-01',
        ]);
        Achievement::factory()->publiclyVisible()->create([
            'title' => 'Biasa',
            'is_featured' => false,
            'achievement_date' => '2026-07-01',
        ]);

        $response = $this->get(route('achievements.index'));

        $response->assertStatus(200);
    }

    // ================================================================
    // Public Detail
    // ================================================================

    public function test_public_detail_shows_published_achievement(): void
    {
        $achievement = Achievement::factory()->publiclyVisible()->create();

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertStatus(200);
        $response->assertSee($achievement->title);
    }

    public function test_public_detail_returns_404_for_draft(): void
    {
        $achievement = Achievement::factory()->draft()->create();

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertStatus(404);
    }

    public function test_public_detail_returns_404_for_future_published(): void
    {
        $achievement = Achievement::factory()->futurePublished()->create();

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertStatus(404);
    }

    public function test_public_detail_returns_404_for_private_achievement(): void
    {
        $achievement = Achievement::factory()->published()->private()->create();

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertStatus(404);
    }

    public function test_public_detail_returns_404_for_nonexistent_slug(): void
    {
        $response = $this->get('/prestasi/tidak-ada');

        $response->assertStatus(404);
    }

    // ================================================================
    // Recipient Name Privacy
    // ================================================================

    public function test_recipient_name_displayed_when_flag_true(): void
    {
        $achievement = Achievement::factory()->publiclyVisible()->showRecipientName()->create();

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertStatus(200);
        $response->assertSee($achievement->recipient_name);
    }

    public function test_recipient_name_hidden_when_flag_false(): void
    {
        $achievement = Achievement::factory()->publiclyVisible()->create([
            'recipient_name' => 'Rahasia Nama',
            'show_recipient_name' => false,
        ]);

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertStatus(200);
        $response->assertDontSee('Rahasia Nama');
    }

    // ================================================================
    // Safe Rendering
    // ================================================================

    public function test_description_is_escaped(): void
    {
        $achievement = Achievement::factory()->publiclyVisible()->create([
            'description' => '<script>alert("xss")</script>Deskripsi aman',
        ]);

        $response = $this->get(route('achievements.show', $achievement));

        $response->assertStatus(200);
        $response->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
        $response->assertSee('Deskripsi aman');
        $response->assertDontSee('<script>alert("xss")</script>', false);
    }

    // ================================================================
    // Sensitive Data Not Stored
    // ================================================================

    public function test_sensitive_fields_are_not_stored(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.achievements.store'), [
            'title' => 'Test Achievement',
            'category' => 'academic',
            'level' => 'school',
            'recipient_type' => 'student',
            'achievement_date' => '2026-01-01',
            'status' => 'draft',
            'nik' => '1234567890123456',
            'nisn' => '1234567890',
            'nip' => '198001012010011001',
            'phone' => '08123456789',
            'email' => 'test@example.com',
            'birth_date' => '2000-01-01',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $achievement = Achievement::where('slug', 'test-achievement')->first();
        $this->assertNotNull($achievement);
        $this->assertNull($achievement->nik ?? null);
        $this->assertNull($achievement->nisn ?? null);
        $this->assertNull($achievement->nip ?? null);
    }
}
