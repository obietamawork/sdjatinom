<?php

namespace Tests\Feature;

use App\Enums\AnnouncementStatus;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementTest extends TestCase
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

    public function test_guest_cannot_access_admin_announcements_index(): void
    {
        $this->get(route('admin.announcements.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_guest_is_redirected_to_login_when_accessing_announcements(): void
    {
        $this->get(route('admin.announcements.index'))
            ->assertRedirect();
        $this->assertGuest();
    }

    public function test_admin_can_access_announcements_index(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.announcements.index'));

        $response->assertStatus(200);
        $response->assertSee('Pengumuman');
    }

    public function test_admin_can_access_create_form(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.announcements.create'));

        $response->assertStatus(200);
        $response->assertSee('Tambah Pengumuman');
    }

    public function test_admin_can_access_edit_form(): void
    {
        $announcement = Announcement::factory()->create();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.announcements.edit', $announcement));

        $response->assertStatus(200);
        $response->assertSee('Edit Pengumuman');
    }

    // ================================================================
    // Create
    // ================================================================

    public function test_admin_can_create_draft_announcement(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin);

        $response = $this->post(route('admin.announcements.store'), [
            'title' => 'Pengumuman Baru',
            'content' => 'Konten pengumuman baru.',
            'status' => 'draft',
            'is_pinned' => false,
        ]);

        $response->assertRedirect(route('admin.announcements.index'));
        $response->assertSessionHas('success');

        $announcement = Announcement::where('slug', 'pengumuman-baru')->first();
        $this->assertNotNull($announcement);
        $this->assertEquals(AnnouncementStatus::Draft, $announcement->status);
        $this->assertNull($announcement->published_at);
        $this->assertEquals($admin->id, $announcement->author_id);
    }

    public function test_admin_can_create_published_announcement(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin);

        $response = $this->post(route('admin.announcements.store'), [
            'title' => 'Pengumuman Terbit',
            'content' => 'Konten pengumuman terbit.',
            'status' => 'published',
            'is_pinned' => false,
        ]);

        $response->assertRedirect(route('admin.announcements.index'));

        $announcement = Announcement::where('slug', 'pengumuman-terbit')->first();
        $this->assertNotNull($announcement);
        $this->assertEquals(AnnouncementStatus::Published, $announcement->status);
        $this->assertNotNull($announcement->published_at);
    }

    public function test_author_is_automatically_set_to_authenticated_admin(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin);

        $this->post(route('admin.announcements.store'), [
            'title' => 'Author Test',
            'content' => 'Konten.',
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('announcements', [
            'title' => 'Author Test',
            'author_id' => $admin->id,
        ]);
    }

    public function test_slug_is_auto_generated_when_empty(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.announcements.store'), [
            'title' => 'Pengumuman Unik',
            'slug' => '',
            'content' => 'Konten.',
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('announcements', [
            'title' => 'Pengumuman Unik',
            'slug' => 'pengumuman-unik',
        ]);
    }

    public function test_slug_must_be_unique(): void
    {
        $this->actingAs($this->admin());

        Announcement::factory()->create(['slug' => 'pengumuman-sama']);

        $response = $this->post(route('admin.announcements.store'), [
            'title' => 'Pengumuman Lain',
            'slug' => 'pengumuman-sama',
            'content' => 'Konten.',
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_forbidden_slug_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.announcements.store'), [
            'title' => 'Admin Page',
            'slug' => 'admin',
            'content' => 'Konten.',
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.announcements.store'), [
            'title' => '',
            'content' => '',
            'status' => 'invalid',
        ]);

        $response->assertSessionHasErrors(['title', 'content', 'status']);
    }

    public function test_published_announcement_has_published_at_filled(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.announcements.store'), [
            'title' => 'Terbit Sekarang',
            'content' => 'Konten.',
            'status' => 'published',
        ]);

        $announcement = Announcement::where('slug', 'terbit-sekarang')->first();
        $this->assertNotNull($announcement->published_at);
    }

    public function test_draft_announcement_has_null_published_at(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.announcements.store'), [
            'title' => 'Draft Saja',
            'content' => 'Konten.',
            'status' => 'draft',
        ]);

        $announcement = Announcement::where('slug', 'draft-saja')->first();
        $this->assertNull($announcement->published_at);
    }

    public function test_ends_at_before_starts_at_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.announcements.store'), [
            'title' => 'Periode Salah',
            'content' => 'Konten.',
            'status' => 'draft',
            'starts_at' => '2026-07-25 10:00',
            'ends_at' => '2026-07-24 10:00',
        ]);

        $response->assertSessionHasErrors('ends_at');
    }

    // ================================================================
    // Update
    // ================================================================

    public function test_admin_can_update_announcement(): void
    {
        $this->actingAs($this->admin());

        $announcement = Announcement::factory()->create(['title' => 'Lama']);

        $this->put(route('admin.announcements.update', $announcement), [
            'title' => 'Baru',
            'slug' => $announcement->slug,
            'content' => 'Konten baru.',
            'status' => 'draft',
            'is_pinned' => false,
        ]);

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'title' => 'Baru',
        ]);
    }

    public function test_author_does_not_change_on_update(): void
    {
        $this->actingAs($this->admin());

        $originalAuthor = User::factory()->create();
        $announcement = Announcement::factory()->create(['author_id' => $originalAuthor->id]);

        $this->put(route('admin.announcements.update', $announcement), [
            'title' => $announcement->title,
            'slug' => $announcement->slug,
            'content' => $announcement->content,
            'status' => 'draft',
            'is_pinned' => false,
        ]);

        $announcement->refresh();
        $this->assertEquals($originalAuthor->id, $announcement->author_id);
    }

    public function test_slug_remains_same_when_not_edited(): void
    {
        $this->actingAs($this->admin());

        $announcement = Announcement::factory()->create(['slug' => 'pengumuman-lama']);

        $this->put(route('admin.announcements.update', $announcement), [
            'title' => 'Pengumuman Lama',
            'slug' => 'pengumuman-lama',
            'content' => 'Konten.',
            'status' => 'draft',
            'is_pinned' => false,
        ]);

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'slug' => 'pengumuman-lama',
        ]);
    }

    public function test_slug_can_be_changed_validly(): void
    {
        $this->actingAs($this->admin());

        $announcement = Announcement::factory()->create(['slug' => 'lama']);

        $this->put(route('admin.announcements.update', $announcement), [
            'title' => 'Baru',
            'slug' => 'baru',
            'content' => 'Konten.',
            'status' => 'draft',
            'is_pinned' => false,
        ]);

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'slug' => 'baru',
        ]);
    }

    public function test_forbidden_slug_is_rejected_on_update(): void
    {
        $this->actingAs($this->admin());

        $announcement = Announcement::factory()->create(['slug' => 'pengumuman-aman']);

        $response = $this->put(route('admin.announcements.update', $announcement), [
            'title' => 'Ubah ke Admin',
            'slug' => 'admin',
            'content' => 'Konten.',
            'status' => 'draft',
            'is_pinned' => false,
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_draft_to_published_sets_published_at(): void
    {
        $this->actingAs($this->admin());

        $announcement = Announcement::factory()->create([
            'status' => AnnouncementStatus::Draft,
            'published_at' => null,
        ]);

        $this->put(route('admin.announcements.update', $announcement), [
            'title' => $announcement->title,
            'slug' => $announcement->slug,
            'content' => $announcement->content,
            'status' => 'published',
            'is_pinned' => false,
        ]);

        $announcement->refresh();
        $this->assertEquals(AnnouncementStatus::Published, $announcement->status);
        $this->assertNotNull($announcement->published_at);
    }

    public function test_published_to_draft_clears_published_at(): void
    {
        $this->actingAs($this->admin());

        $announcement = Announcement::factory()->published()->create();

        $this->put(route('admin.announcements.update', $announcement), [
            'title' => $announcement->title,
            'slug' => $announcement->slug,
            'content' => $announcement->content,
            'status' => 'draft',
            'is_pinned' => false,
        ]);

        $announcement->refresh();
        $this->assertEquals(AnnouncementStatus::Draft, $announcement->status);
        $this->assertNull($announcement->published_at);
    }

    public function test_published_remains_published_preserves_published_at(): void
    {
        $this->actingAs($this->admin());

        $originalPublishedAt = now()->subDay();
        $announcement = Announcement::factory()->create([
            'status' => AnnouncementStatus::Published,
            'published_at' => $originalPublishedAt,
        ]);

        $this->put(route('admin.announcements.update', $announcement), [
            'title' => $announcement->title,
            'slug' => $announcement->slug,
            'content' => $announcement->content,
            'status' => 'published',
            'is_pinned' => false,
        ]);

        $announcement->refresh();
        $this->assertEquals(
            $originalPublishedAt->timestamp,
            $announcement->published_at->timestamp
        );
    }

    public function test_period_can_be_updated(): void
    {
        $this->actingAs($this->admin());

        $announcement = Announcement::factory()->create();

        $this->put(route('admin.announcements.update', $announcement), [
            'title' => $announcement->title,
            'slug' => $announcement->slug,
            'content' => $announcement->content,
            'status' => 'published',
            'is_pinned' => false,
            'starts_at' => '2026-07-25 08:00',
            'ends_at' => '2026-07-30 17:00',
        ]);

        $announcement->refresh();
        $this->assertNotNull($announcement->starts_at);
        $this->assertNotNull($announcement->ends_at);
    }

    // ================================================================
    // Delete
    // ================================================================

    public function test_admin_can_delete_announcement(): void
    {
        $this->actingAs($this->admin());

        $announcement = Announcement::factory()->create();

        $this->delete(route('admin.announcements.destroy', $announcement))
            ->assertRedirect(route('admin.announcements.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($announcement);
    }

    public function test_guest_cannot_delete_announcement(): void
    {
        $announcement = Announcement::factory()->create();

        $this->delete(route('admin.announcements.destroy', $announcement))
            ->assertRedirect(route('admin.login'));
    }

    public function test_delete_uses_delete_method(): void
    {
        $routes = app()->make('router')->getRoutes();
        $route = $routes->getByName('admin.announcements.destroy');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertNotContains('GET', $route->methods());
    }

    public function test_no_admin_announcements_show_route(): void
    {
        $routes = app()->make('router')->getRoutes();

        $this->assertNull($routes->getByName('admin.announcements.show'));
    }

    // ================================================================
    // Public Access
    // ================================================================

    public function test_public_index_only_shows_visible_announcements(): void
    {
        $visible = Announcement::factory()->published()->create(['title' => 'Visible']);
        $draft = Announcement::factory()->draft()->create(['title' => 'Draft']);

        $response = $this->get(route('announcements.index'));

        $response->assertSee('Visible');
        $response->assertDontSee('Draft');
    }

    public function test_draft_does_not_appear_in_public_index(): void
    {
        Announcement::factory()->draft()->create(['title' => 'Draft Post']);

        $response = $this->get(route('announcements.index'));

        $response->assertDontSee('Draft Post');
    }

    public function test_future_published_does_not_appear_in_public_index(): void
    {
        $future = Announcement::factory()->create([
            'status' => AnnouncementStatus::Published,
            'published_at' => now()->addDay(),
            'title' => 'Future',
        ]);

        $response = $this->get(route('announcements.index'));

        $response->assertDontSee('Future');
    }

    public function test_scheduled_not_started_does_not_appear(): void
    {
        $scheduled = Announcement::factory()->scheduled()->create(['title' => 'Scheduled']);

        $response = $this->get(route('announcements.index'));

        $response->assertDontSee('Scheduled');
    }

    public function test_expired_does_not_appear(): void
    {
        $expired = Announcement::factory()->expired()->create(['title' => 'Expired']);

        $response = $this->get(route('announcements.index'));

        $response->assertDontSee('Expired');
    }

    public function test_pinned_appears_before_non_pinned(): void
    {
        Announcement::factory()->publishedPinned()->create([
            'title' => 'Pinned First',
            'published_at' => now()->subHour(),
        ]);
        Announcement::factory()->published()->create([
            'title' => 'Non Pinned Second',
            'published_at' => now(),
        ]);

        $response = $this->get(route('announcements.index'));

        $response->assertSeeInOrder(['Pinned First', 'Non Pinned Second']);
    }

    public function test_published_and_active_can_be_accessed(): void
    {
        $announcement = Announcement::factory()->published()->create();

        $response = $this->get(route('announcements.show', $announcement));

        $response->assertStatus(200);
        $response->assertSee($announcement->title);
    }

    public function test_draft_returns_404(): void
    {
        $announcement = Announcement::factory()->draft()->create();

        $this->get(route('announcements.show', $announcement))->assertNotFound();
    }

    public function test_scheduled_returns_404(): void
    {
        $announcement = Announcement::factory()->scheduled()->create();

        $this->get(route('announcements.show', $announcement))->assertNotFound();
    }

    public function test_expired_returns_404(): void
    {
        $announcement = Announcement::factory()->expired()->create();

        $this->get(route('announcements.show', $announcement))->assertNotFound();
    }

    public function test_future_publication_returns_404(): void
    {
        $announcement = Announcement::factory()->create([
            'status' => AnnouncementStatus::Published,
            'published_at' => now()->addDay(),
        ]);

        $this->get(route('announcements.show', $announcement))->assertNotFound();
    }

    public function test_unknown_slug_returns_404(): void
    {
        $this->get('/pengumuman/tidak-ada')->assertNotFound();
    }

    public function test_content_is_not_rendered_as_raw_html(): void
    {
        $announcement = Announcement::factory()->published()->create([
            'content' => '<script>alert("xss")</script>',
        ]);

        $response = $this->get(route('announcements.show', $announcement));

        $response->assertSee('&lt;script&gt;', escape: false);
        $response->assertDontSee('<script>', escape: false);
    }

    public function test_author_is_displayed_when_available(): void
    {
        $author = User::factory()->create(['name' => 'Penulis Test']);
        $announcement = Announcement::factory()->published()->create([
            'author_id' => $author->id,
        ]);

        $response = $this->get(route('announcements.show', $announcement));

        $response->assertSee('Penulis Test');
    }

    public function test_announcement_appears_with_null_author(): void
    {
        $announcement = Announcement::factory()->published()->create([
            'author_id' => null,
        ]);

        $response = $this->get(route('announcements.show', $announcement));

        $response->assertStatus(200);
    }

    // ================================================================
    // Admin Search and Filter
    // ================================================================

    public function test_search_title_works(): void
    {
        $this->actingAs($this->admin());

        Announcement::factory()->create(['title' => 'Libur Sekolah']);
        Announcement::factory()->create(['title' => 'Ujian Akhir']);

        $response = $this->get(route('admin.announcements.index', ['search' => 'Libur']));

        $response->assertStatus(200);
        $response->assertSee('Libur Sekolah');
        $response->assertDontSee('Ujian Akhir');
    }

    public function test_search_slug_works(): void
    {
        $this->actingAs($this->admin());

        Announcement::factory()->create(['title' => 'Satu', 'slug' => 'pengumuman-satu']);
        Announcement::factory()->create(['title' => 'Dua', 'slug' => 'pengumuman-dua']);

        $response = $this->get(route('admin.announcements.index', ['search' => 'satu']));

        $response->assertStatus(200);
        $response->assertSee('Satu');
        $response->assertDontSee('Dua');
    }

    public function test_filter_draft_works(): void
    {
        $this->actingAs($this->admin());

        Announcement::factory()->create(['title' => 'Draft Saja']);
        Announcement::factory()->published()->create(['title' => 'Terbit Saja']);

        $response = $this->get(route('admin.announcements.index', ['status' => 'draft']));

        $response->assertStatus(200);
        $response->assertSee('Draft Saja');
        $response->assertDontSee('Terbit Saja');
    }

    public function test_filter_published_works(): void
    {
        $this->actingAs($this->admin());

        Announcement::factory()->create(['title' => 'Draft Saja']);
        Announcement::factory()->published()->create(['title' => 'Terbit Saja']);

        $response = $this->get(route('admin.announcements.index', ['status' => 'published']));

        $response->assertStatus(200);
        $response->assertSee('Terbit Saja');
        $response->assertDontSee('Draft Saja');
    }

    public function test_filter_scheduled_works(): void
    {
        $this->actingAs($this->admin());

        Announcement::factory()->scheduled()->create(['title' => 'Pengumuman A Terjadwal']);
        Announcement::factory()->published()->create(['title' => 'Pengumuman B Aktif']);

        $response = $this->get(route('admin.announcements.index', ['period' => 'scheduled']));

        $response->assertStatus(200);
        $response->assertSee('Pengumuman A Terjadwal');
        $response->assertDontSee('Pengumuman B Aktif');
    }

    public function test_filter_active_works(): void
    {
        $this->actingAs($this->admin());

        Announcement::factory()->published()->create(['title' => 'Pengumuman A Aktif']);
        Announcement::factory()->expired()->create(['title' => 'Pengumuman B Berakhir']);

        $response = $this->get(route('admin.announcements.index', ['period' => 'active']));

        $response->assertStatus(200);
        $response->assertSee('Pengumuman A Aktif');
        $response->assertDontSee('Pengumuman B Berakhir');
    }

    public function test_filter_expired_works(): void
    {
        $this->actingAs($this->admin());

        Announcement::factory()->expired()->create(['title' => 'Pengumuman B Berakhir']);
        Announcement::factory()->published()->create(['title' => 'Pengumuman A Aktif']);

        $response = $this->get(route('admin.announcements.index', ['period' => 'expired']));

        $response->assertStatus(200);
        $response->assertSee('Pengumuman B Berakhir');
        $response->assertDontSee('Pengumuman A Aktif');
    }

    public function test_filter_pinned_works(): void
    {
        $this->actingAs($this->admin());

        Announcement::factory()->publishedPinned()->create(['title' => 'Pengumuman Pinned']);
        Announcement::factory()->published()->create(['title' => 'Pengumuman Biasa']);

        $response = $this->get(route('admin.announcements.index', ['is_pinned' => '1']));

        $response->assertStatus(200);
        $response->assertSee('Pengumuman Pinned');
        $response->assertDontSee('Pengumuman Biasa');
    }
}
