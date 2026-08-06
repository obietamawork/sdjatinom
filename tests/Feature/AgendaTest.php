<?php

namespace Tests\Feature;

use App\Enums\AgendaStatus;
use App\Models\Agenda;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgendaTest extends TestCase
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

    public function test_guest_cannot_access_admin_agendas_index(): void
    {
        $this->get(route('admin.agendas.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_guest_is_redirected_to_login_when_accessing_agendas(): void
    {
        $this->get(route('admin.agendas.index'))
            ->assertRedirect();
        $this->assertGuest();
    }

    public function test_admin_can_access_agendas_index(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.agendas.index'));

        $response->assertStatus(200);
        $response->assertSee('Agenda');
    }

    public function test_admin_can_access_create_form(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.agendas.create'));

        $response->assertStatus(200);
        $response->assertSee('Tambah Agenda');
    }

    public function test_admin_can_access_edit_form(): void
    {
        $agenda = Agenda::factory()->create();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.agendas.edit', $agenda));

        $response->assertStatus(200);
        $response->assertSee('Edit Agenda');
    }

    // ================================================================
    // Create
    // ================================================================

    public function test_admin_can_create_draft_agenda(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin);

        $response = $this->post(route('admin.agendas.store'), [
            'title' => 'Agenda Baru',
            'description' => 'Deskripsi agenda baru.',
            'status' => 'draft',
            'starts_at' => '2026-08-01 09:00',
            'is_featured' => false,
        ]);

        $response->assertRedirect(route('admin.agendas.index'));
        $response->assertSessionHas('success');

        $agenda = Agenda::where('slug', 'agenda-baru')->first();
        $this->assertNotNull($agenda);
        $this->assertEquals(AgendaStatus::Draft, $agenda->status);
        $this->assertNull($agenda->published_at);
        $this->assertEquals($admin->id, $agenda->author_id);
    }

    public function test_admin_can_create_published_agenda(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin);

        $response = $this->post(route('admin.agendas.store'), [
            'title' => 'Agenda Terbit',
            'description' => 'Deskripsi agenda terbit.',
            'status' => 'published',
            'starts_at' => '2026-08-01 09:00',
            'is_featured' => false,
        ]);

        $response->assertRedirect(route('admin.agendas.index'));

        $agenda = Agenda::where('slug', 'agenda-terbit')->first();
        $this->assertNotNull($agenda);
        $this->assertEquals(AgendaStatus::Published, $agenda->status);
        $this->assertNotNull($agenda->published_at);
    }

    public function test_author_is_automatically_set_to_authenticated_admin(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin);

        $this->post(route('admin.agendas.store'), [
            'title' => 'Author Test',
            'description' => 'Deskripsi.',
            'status' => 'draft',
            'starts_at' => '2026-08-01 09:00',
        ]);

        $this->assertDatabaseHas('agendas', [
            'title' => 'Author Test',
            'author_id' => $admin->id,
        ]);
    }

    public function test_slug_is_auto_generated_when_empty(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.agendas.store'), [
            'title' => 'Agenda Unik',
            'slug' => '',
            'description' => 'Deskripsi.',
            'status' => 'draft',
            'starts_at' => '2026-08-01 09:00',
        ]);

        $this->assertDatabaseHas('agendas', [
            'title' => 'Agenda Unik',
            'slug' => 'agenda-unik',
        ]);
    }

    public function test_slug_must_be_unique(): void
    {
        $this->actingAs($this->admin());

        Agenda::factory()->create(['slug' => 'agenda-sama']);

        $response = $this->post(route('admin.agendas.store'), [
            'title' => 'Agenda Lain',
            'slug' => 'agenda-sama',
            'description' => 'Deskripsi.',
            'status' => 'draft',
            'starts_at' => '2026-08-01 09:00',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_forbidden_slug_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.agendas.store'), [
            'title' => 'Admin Page',
            'slug' => 'admin',
            'description' => 'Deskripsi.',
            'status' => 'draft',
            'starts_at' => '2026-08-01 09:00',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.agendas.store'), [
            'title' => '',
            'description' => '',
            'status' => 'invalid',
            'starts_at' => '',
        ]);

        $response->assertSessionHasErrors(['title', 'description', 'status', 'starts_at']);
    }

    public function test_starts_at_is_required(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.agendas.store'), [
            'title' => 'No Start',
            'description' => 'Deskripsi.',
            'status' => 'draft',
            'starts_at' => '',
        ]);

        $response->assertSessionHasErrors('starts_at');
    }

    public function test_ends_at_before_starts_at_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.agendas.store'), [
            'title' => 'Periode Salah',
            'description' => 'Deskripsi.',
            'status' => 'draft',
            'starts_at' => '2026-07-25 10:00',
            'ends_at' => '2026-07-24 10:00',
        ]);

        $response->assertSessionHasErrors('ends_at');
    }

    public function test_published_agenda_has_published_at_filled(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.agendas.store'), [
            'title' => 'Terbit Sekarang',
            'description' => 'Deskripsi.',
            'status' => 'published',
            'starts_at' => '2026-08-01 09:00',
        ]);

        $agenda = Agenda::where('slug', 'terbit-sekarang')->first();
        $this->assertNotNull($agenda->published_at);
    }

    public function test_draft_agenda_has_null_published_at(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.agendas.store'), [
            'title' => 'Draft Saja',
            'description' => 'Deskripsi.',
            'status' => 'draft',
            'starts_at' => '2026-08-01 09:00',
        ]);

        $agenda = Agenda::where('slug', 'draft-saja')->first();
        $this->assertNull($agenda->published_at);
    }

    // ================================================================
    // Update
    // ================================================================

    public function test_admin_can_update_agenda(): void
    {
        $this->actingAs($this->admin());

        $agenda = Agenda::factory()->create(['title' => 'Lama']);

        $this->put(route('admin.agendas.update', $agenda), [
            'title' => 'Baru',
            'slug' => $agenda->slug,
            'description' => 'Deskripsi baru.',
            'status' => 'draft',
            'starts_at' => '2026-08-01 09:00',
            'is_featured' => false,
        ]);

        $this->assertDatabaseHas('agendas', [
            'id' => $agenda->id,
            'title' => 'Baru',
        ]);
    }

    public function test_author_does_not_change_on_update(): void
    {
        $this->actingAs($this->admin());

        $originalAuthor = User::factory()->create();
        $agenda = Agenda::factory()->create(['author_id' => $originalAuthor->id]);

        $this->put(route('admin.agendas.update', $agenda), [
            'title' => $agenda->title,
            'slug' => $agenda->slug,
            'description' => $agenda->description,
            'status' => 'draft',
            'starts_at' => '2026-08-01 09:00',
            'is_featured' => false,
        ]);

        $agenda->refresh();
        $this->assertEquals($originalAuthor->id, $agenda->author_id);
    }

    public function test_slug_remains_same_when_not_edited(): void
    {
        $this->actingAs($this->admin());

        $agenda = Agenda::factory()->create(['slug' => 'agenda-lama']);

        $this->put(route('admin.agendas.update', $agenda), [
            'title' => 'Agenda Lama',
            'slug' => 'agenda-lama',
            'description' => 'Deskripsi.',
            'status' => 'draft',
            'starts_at' => '2026-08-01 09:00',
            'is_featured' => false,
        ]);

        $this->assertDatabaseHas('agendas', [
            'id' => $agenda->id,
            'slug' => 'agenda-lama',
        ]);
    }

    public function test_slug_can_be_changed_validly(): void
    {
        $this->actingAs($this->admin());

        $agenda = Agenda::factory()->create(['slug' => 'lama']);

        $this->put(route('admin.agendas.update', $agenda), [
            'title' => 'Baru',
            'slug' => 'baru',
            'description' => 'Deskripsi.',
            'status' => 'draft',
            'starts_at' => '2026-08-01 09:00',
            'is_featured' => false,
        ]);

        $this->assertDatabaseHas('agendas', [
            'id' => $agenda->id,
            'slug' => 'baru',
        ]);
    }

    public function test_forbidden_slug_is_rejected_on_update(): void
    {
        $this->actingAs($this->admin());

        $agenda = Agenda::factory()->create(['slug' => 'agenda-aman']);

        $response = $this->put(route('admin.agendas.update', $agenda), [
            'title' => 'Ubah ke Admin',
            'slug' => 'admin',
            'description' => 'Deskripsi.',
            'status' => 'draft',
            'starts_at' => '2026-08-01 09:00',
            'is_featured' => false,
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_draft_to_published_sets_published_at(): void
    {
        $this->actingAs($this->admin());

        $agenda = Agenda::factory()->create([
            'status' => AgendaStatus::Draft,
            'published_at' => null,
        ]);

        $this->put(route('admin.agendas.update', $agenda), [
            'title' => $agenda->title,
            'slug' => $agenda->slug,
            'description' => $agenda->description,
            'status' => 'published',
            'starts_at' => '2026-08-01 09:00',
            'is_featured' => false,
        ]);

        $agenda->refresh();
        $this->assertEquals(AgendaStatus::Published, $agenda->status);
        $this->assertNotNull($agenda->published_at);
    }

    public function test_published_to_draft_clears_published_at(): void
    {
        $this->actingAs($this->admin());

        $agenda = Agenda::factory()->published()->create();

        $this->put(route('admin.agendas.update', $agenda), [
            'title' => $agenda->title,
            'slug' => $agenda->slug,
            'description' => $agenda->description,
            'status' => 'draft',
            'starts_at' => '2026-08-01 09:00',
            'is_featured' => false,
        ]);

        $agenda->refresh();
        $this->assertEquals(AgendaStatus::Draft, $agenda->status);
        $this->assertNull($agenda->published_at);
    }

    public function test_published_remains_published_preserves_published_at(): void
    {
        $this->actingAs($this->admin());

        $originalPublishedAt = now()->subDay();
        $agenda = Agenda::factory()->create([
            'status' => AgendaStatus::Published,
            'published_at' => $originalPublishedAt,
        ]);

        $this->put(route('admin.agendas.update', $agenda), [
            'title' => $agenda->title,
            'slug' => $agenda->slug,
            'description' => $agenda->description,
            'status' => 'published',
            'starts_at' => '2026-08-01 09:00',
            'is_featured' => false,
        ]);

        $agenda->refresh();
        $this->assertEquals(
            $originalPublishedAt->timestamp,
            $agenda->published_at->timestamp
        );
    }

    public function test_start_and_end_time_can_be_updated(): void
    {
        $this->actingAs($this->admin());

        $agenda = Agenda::factory()->create();

        $this->put(route('admin.agendas.update', $agenda), [
            'title' => $agenda->title,
            'slug' => $agenda->slug,
            'description' => $agenda->description,
            'status' => 'published',
            'starts_at' => '2026-08-10 08:00',
            'ends_at' => '2026-08-10 17:00',
            'is_featured' => false,
        ]);

        $agenda->refresh();
        $this->assertNotNull($agenda->starts_at);
        $this->assertNotNull($agenda->ends_at);
    }

    // ================================================================
    // Delete
    // ================================================================

    public function test_admin_can_delete_agenda(): void
    {
        $this->actingAs($this->admin());

        $agenda = Agenda::factory()->create();

        $this->delete(route('admin.agendas.destroy', $agenda))
            ->assertRedirect(route('admin.agendas.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($agenda);
    }

    public function test_guest_cannot_delete_agenda(): void
    {
        $agenda = Agenda::factory()->create();

        $this->delete(route('admin.agendas.destroy', $agenda))
            ->assertRedirect(route('admin.login'));
    }

    public function test_delete_uses_delete_method(): void
    {
        $routes = app()->make('router')->getRoutes();
        $route = $routes->getByName('admin.agendas.destroy');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertNotContains('GET', $route->methods());
    }

    public function test_no_admin_agendas_show_route(): void
    {
        $routes = app()->make('router')->getRoutes();

        $this->assertNull($routes->getByName('admin.agendas.show'));
    }

    // ================================================================
    // Time Status
    // ================================================================

    public function test_future_agenda_status_is_akan_datang(): void
    {
        $agenda = Agenda::factory()->upcoming()->create();

        $this->assertEquals('Akan Datang', $agenda->timeStatus());
    }

    public function test_ongoing_agenda_status_is_sedang_berlangsung(): void
    {
        $agenda = Agenda::factory()->ongoing()->create();

        $this->assertEquals('Sedang Berlangsung', $agenda->timeStatus());
    }

    public function test_past_agenda_with_ends_at_status_is_selesai(): void
    {
        $agenda = Agenda::factory()->past()->create();

        $this->assertEquals('Selesai', $agenda->timeStatus());
    }

    public function test_agenda_without_ends_at_becomes_selesai_after_starts_at(): void
    {
        $agenda = Agenda::factory()->create([
            'status' => AgendaStatus::Published,
            'published_at' => now()->subDays(2),
            'starts_at' => now()->subDay(),
            'ends_at' => null,
        ]);

        $this->assertEquals('Selesai', $agenda->timeStatus());
    }

    // ================================================================
    // Public Index
    // ================================================================

    public function test_published_upcoming_appears_in_public_index(): void
    {
        $agenda = Agenda::factory()->upcoming()->create(['title' => 'Agenda Mendatang']);

        $response = $this->get(route('agendas.index'));

        $response->assertSee('Agenda Mendatang');
    }

    public function test_published_ongoing_appears_in_public_index(): void
    {
        $agenda = Agenda::factory()->ongoing()->create(['title' => 'Agenda Berlangsung']);

        $response = $this->get(route('agendas.index'));

        $response->assertSee('Agenda Berlangsung');
    }

    public function test_draft_does_not_appear_in_public_index(): void
    {
        Agenda::factory()->draft()->create(['title' => 'Draft Agenda']);

        $response = $this->get(route('agendas.index'));

        $response->assertDontSee('Draft Agenda');
    }

    public function test_future_published_at_does_not_appear(): void
    {
        $agenda = Agenda::factory()->create([
            'status' => AgendaStatus::Published,
            'published_at' => now()->addDay(),
            'title' => 'Future Published',
            'starts_at' => now()->addDays(7),
        ]);

        $response = $this->get(route('agendas.index'));

        $response->assertDontSee('Future Published');
    }

    public function test_past_agenda_appears_in_archive(): void
    {
        $agenda = Agenda::factory()->past()->create(['title' => 'Agenda Selesai']);

        $response = $this->get(route('agendas.index', ['status' => 'past']));

        $response->assertSee('Agenda Selesai');
    }

    public function test_upcoming_ordering_is_correct(): void
    {
        $later = Agenda::factory()->upcoming()->create([
            'title' => 'Later',
            'starts_at' => now()->addDays(10),
        ]);
        $earlier = Agenda::factory()->upcoming()->create([
            'title' => 'Earlier',
            'starts_at' => now()->addDays(3),
        ]);

        $response = $this->get(route('agendas.index'));

        $response->assertSeeInOrder(['Earlier', 'Later']);
    }

    public function test_past_ordering_is_correct(): void
    {
        $older = Agenda::factory()->past()->create([
            'title' => 'Older',
            'starts_at' => now()->subDays(20),
        ]);
        $newer = Agenda::factory()->past()->create([
            'title' => 'Newer',
            'starts_at' => now()->subDays(5),
        ]);

        $response = $this->get(route('agendas.index', ['status' => 'past']));

        $response->assertSeeInOrder(['Newer', 'Older']);
    }

    // ================================================================
    // Public Show
    // ================================================================

    public function test_published_agenda_can_be_accessed(): void
    {
        $agenda = Agenda::factory()->published()->create();

        $response = $this->get(route('agendas.show', $agenda));

        $response->assertStatus(200);
        $response->assertSee($agenda->title);
    }

    public function test_draft_returns_404(): void
    {
        $agenda = Agenda::factory()->draft()->create();

        $this->get(route('agendas.show', $agenda))->assertNotFound();
    }

    public function test_future_published_at_returns_404(): void
    {
        $agenda = Agenda::factory()->create([
            'status' => AgendaStatus::Published,
            'published_at' => now()->addDay(),
            'starts_at' => now()->addDays(7),
        ]);

        $this->get(route('agendas.show', $agenda))->assertNotFound();
    }

    public function test_past_agenda_can_still_be_accessed(): void
    {
        $agenda = Agenda::factory()->past()->create();

        $response = $this->get(route('agendas.show', $agenda));

        $response->assertStatus(200);
    }

    public function test_unknown_slug_returns_404(): void
    {
        $this->get('/agenda/tidak-ada')->assertNotFound();
    }

    public function test_description_is_not_rendered_as_raw_html(): void
    {
        $agenda = Agenda::factory()->published()->create([
            'description' => '<script>alert("xss")</script>',
        ]);

        $response = $this->get(route('agendas.show', $agenda));

        $response->assertSee('&lt;script&gt;', escape: false);
        $response->assertDontSee('<script>', escape: false);
    }

    public function test_author_is_displayed_when_available(): void
    {
        $author = User::factory()->create(['name' => 'Penulis Agenda']);
        $agenda = Agenda::factory()->published()->create([
            'author_id' => $author->id,
        ]);

        $response = $this->get(route('agendas.show', $agenda));

        $response->assertSee('Penulis Agenda');
    }

    public function test_agenda_appears_with_null_author(): void
    {
        $agenda = Agenda::factory()->published()->create([
            'author_id' => null,
        ]);

        $response = $this->get(route('agendas.show', $agenda));

        $response->assertStatus(200);
    }

    public function test_location_is_displayed_when_available(): void
    {
        $agenda = Agenda::factory()->published()->create([
            'location' => 'Ruang Aula',
        ]);

        $response = $this->get(route('agendas.show', $agenda));

        $response->assertSee('Ruang Aula');
    }

    public function test_agenda_without_location_can_be_displayed(): void
    {
        $agenda = Agenda::factory()->published()->create([
            'location' => null,
        ]);

        $response = $this->get(route('agendas.show', $agenda));

        $response->assertStatus(200);
    }

    // ================================================================
    // Admin Search and Filter
    // ================================================================

    public function test_admin_search_title_works(): void
    {
        $this->actingAs($this->admin());

        Agenda::factory()->create(['title' => 'Rapat Guru']);
        Agenda::factory()->create(['title' => 'Libur Semester']);

        $response = $this->get(route('admin.agendas.index', ['search' => 'Rapat']));

        $response->assertStatus(200);
        $response->assertSee('Rapat Guru');
        $response->assertDontSee('Libur Semester');
    }

    public function test_admin_search_slug_works(): void
    {
        $this->actingAs($this->admin());

        Agenda::factory()->create(['title' => 'Satu', 'slug' => 'agenda-satu']);
        Agenda::factory()->create(['title' => 'Dua', 'slug' => 'agenda-dua']);

        $response = $this->get(route('admin.agendas.index', ['search' => 'satu']));

        $response->assertStatus(200);
        $response->assertSee('Satu');
        $response->assertDontSee('Dua');
    }

    public function test_admin_search_location_works(): void
    {
        $this->actingAs($this->admin());

        Agenda::factory()->create(['title' => 'Aula Event', 'location' => 'Aula']);
        Agenda::factory()->create(['title' => 'Lapangan Event', 'location' => 'Lapangan']);

        $response = $this->get(route('admin.agendas.index', ['search' => 'Aula']));

        $response->assertStatus(200);
        $response->assertSee('Aula Event');
        $response->assertDontSee('Lapangan Event');
    }

    public function test_admin_filter_draft_works(): void
    {
        $this->actingAs($this->admin());

        Agenda::factory()->create(['title' => 'Draft Saja']);
        Agenda::factory()->published()->create(['title' => 'Terbit Saja']);

        $response = $this->get(route('admin.agendas.index', ['status' => 'draft']));

        $response->assertStatus(200);
        $response->assertSee('Draft Saja');
        $response->assertDontSee('Terbit Saja');
    }

    public function test_admin_filter_published_works(): void
    {
        $this->actingAs($this->admin());

        Agenda::factory()->create(['title' => 'Draft Saja']);
        Agenda::factory()->published()->create(['title' => 'Terbit Saja']);

        $response = $this->get(route('admin.agendas.index', ['status' => 'published']));

        $response->assertStatus(200);
        $response->assertSee('Terbit Saja');
        $response->assertDontSee('Draft Saja');
    }

    public function test_admin_filter_upcoming_works(): void
    {
        $this->actingAs($this->admin());

        Agenda::factory()->upcoming()->create(['title' => 'Mendatang']);
        Agenda::factory()->past()->create(['title' => 'Sudah Selesai']);

        $response = $this->get(route('admin.agendas.index', ['time_status' => 'upcoming']));

        $response->assertStatus(200);
        $response->assertSee('Mendatang');
        $response->assertDontSee('Sudah Selesai');
    }

    public function test_admin_filter_ongoing_works(): void
    {
        $this->actingAs($this->admin());

        Agenda::factory()->ongoing()->create(['title' => 'Berlangsung']);
        Agenda::factory()->upcoming()->create(['title' => 'Mendatang']);

        $response = $this->get(route('admin.agendas.index', ['time_status' => 'ongoing']));

        $response->assertStatus(200);
        $response->assertSee('Berlangsung');
    }

    public function test_admin_filter_past_works(): void
    {
        $this->actingAs($this->admin());

        Agenda::factory()->past()->create(['title' => 'Selesai']);
        Agenda::factory()->upcoming()->create(['title' => 'Mendatang']);

        $response = $this->get(route('admin.agendas.index', ['time_status' => 'past']));

        $response->assertStatus(200);
        $response->assertSee('Selesai');
        $response->assertDontSee('Mendatang');
    }

    public function test_admin_filter_featured_works(): void
    {
        $this->actingAs($this->admin());

        Agenda::factory()->publishedFeatured()->create(['title' => 'Unggulan']);
        Agenda::factory()->published()->create(['title' => 'Biasa']);

        $response = $this->get(route('admin.agendas.index', ['is_featured' => '1']));

        $response->assertStatus(200);
        $response->assertSee('Unggulan');
        $response->assertDontSee('Biasa');
    }

    // ================================================================
    // Regression — Navbar
    // ================================================================

    public function test_navbar_has_agenda_link(): void
    {
        $response = $this->get(route('home'));

        $response->assertSee(route('agendas.index'));
    }
}
