<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageTest extends TestCase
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

    public function test_guest_cannot_access_pages_index(): void
    {
        $this->get(route('admin.pages.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_guest_is_redirected_to_login_when_accessing_pages(): void
    {
        $this->get(route('admin.pages.index'))
            ->assertRedirect();
        $this->assertGuest();
    }

    public function test_admin_can_access_pages_index(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.pages.index'));

        $response->assertStatus(200);
        $response->assertSee('Halaman');
    }

    public function test_admin_can_access_create_form(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.pages.create'));

        $response->assertStatus(200);
        $response->assertSee('Tambah Halaman');
    }

    public function test_admin_can_access_edit_form(): void
    {
        $page = Page::factory()->create();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.pages.edit', $page));

        $response->assertStatus(200);
        $response->assertSee('Edit Halaman');
    }

    // ================================================================
    // Create
    // ================================================================

    public function test_admin_can_create_draft_page(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.pages.store'), [
            'title' => 'Profil Sekolah',
            'content' => 'Isi halaman profil sekolah.',
            'status' => 'draft',
            'show_in_navigation' => false,
            'sort_order' => 0,
        ]);

        $response->assertRedirect(route('admin.pages.index'));
        $response->assertSessionHas('success');

        $page = Page::where('slug', 'profil-sekolah')->first();
        $this->assertNotNull($page);
        $this->assertEquals(PageStatus::Draft, $page->status);
        $this->assertNull($page->published_at);
    }

    public function test_admin_can_create_published_page(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.pages.store'), [
            'title' => 'Visi dan Misi',
            'content' => 'Visi dan misi sekolah.',
            'status' => 'published',
            'show_in_navigation' => true,
            'sort_order' => 1,
        ]);

        $response->assertRedirect(route('admin.pages.index'));

        $page = Page::where('slug', 'visi-dan-misi')->first();
        $this->assertNotNull($page);
        $this->assertEquals(PageStatus::Published, $page->status);
        $this->assertNotNull($page->published_at);
    }

    public function test_slug_is_auto_generated_when_empty(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.pages.store'), [
            'title' => 'Sejarah Sekolah',
            'slug' => '',
            'content' => 'Sejarah panjang sekolah.',
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('pages', [
            'title' => 'Sejarah Sekolah',
            'slug' => 'sejarah-sekolah',
        ]);
    }

    public function test_slug_must_be_unique(): void
    {
        $this->actingAs($this->admin());

        Page::factory()->create(['slug' => 'profil']);

        $response = $this->post(route('admin.pages.store'), [
            'title' => 'Profil',
            'slug' => 'profil',
            'content' => 'Konten profil.',
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.pages.store'), [
            'title' => '',
            'content' => '',
            'status' => 'invalid-status',
        ]);

        $response->assertSessionHasErrors(['title', 'content', 'status']);
    }

    // ================================================================
    // Update
    // ================================================================

    public function test_admin_can_update_page(): void
    {
        $this->actingAs($this->admin());

        $page = Page::factory()->create(['title' => 'Lama']);

        $this->put(route('admin.pages.update', $page), [
            'title' => 'Baru',
            'slug' => $page->slug,
            'content' => 'Konten baru.',
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('pages', [
            'id' => $page->id,
            'title' => 'Baru',
        ]);
    }

    public function test_slug_remains_same_when_not_changed(): void
    {
        $this->actingAs($this->admin());

        $page = Page::factory()->create(['slug' => 'profil-sekolah']);

        $this->put(route('admin.pages.update', $page), [
            'title' => 'Profil Sekolah',
            'slug' => 'profil-sekolah',
            'content' => 'Konten.',
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('pages', [
            'id' => $page->id,
            'slug' => 'profil-sekolah',
        ]);
    }

    public function test_slug_can_be_changed_validly(): void
    {
        $this->actingAs($this->admin());

        $page = Page::factory()->create(['slug' => 'lama']);

        $this->put(route('admin.pages.update', $page), [
            'title' => 'Baru',
            'slug' => 'baru',
            'content' => 'Konten.',
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('pages', [
            'id' => $page->id,
            'slug' => 'baru',
        ]);
    }

    public function test_changing_draft_to_published_sets_published_at(): void
    {
        $this->actingAs($this->admin());

        $page = Page::factory()->create([
            'status' => PageStatus::Draft,
            'published_at' => null,
        ]);

        $this->put(route('admin.pages.update', $page), [
            'title' => $page->title,
            'slug' => $page->slug,
            'content' => $page->content,
            'status' => 'published',
        ]);

        $page->refresh();
        $this->assertEquals(PageStatus::Published, $page->status);
        $this->assertNotNull($page->published_at);
    }

    public function test_changing_published_to_draft_clears_published_at(): void
    {
        $this->actingAs($this->admin());

        $page = Page::factory()->published()->create();

        $this->put(route('admin.pages.update', $page), [
            'title' => $page->title,
            'slug' => $page->slug,
            'content' => $page->content,
            'status' => 'draft',
        ]);

        $page->refresh();
        $this->assertEquals(PageStatus::Draft, $page->status);
        $this->assertNull($page->published_at);
    }

    // ================================================================
    // Delete
    // ================================================================

    public function test_admin_can_delete_page(): void
    {
        $this->actingAs($this->admin());

        $page = Page::factory()->create();

        $this->delete(route('admin.pages.destroy', $page))
            ->assertRedirect(route('admin.pages.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($page);
    }

    public function test_delete_uses_delete_method(): void
    {
        $routes = app()->make('router')->getRoutes();
        $route = $routes->getByName('admin.pages.destroy');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertNotContains('GET', $route->methods());
    }

    public function test_guest_cannot_delete_page(): void
    {
        $page = Page::factory()->create();

        $this->delete(route('admin.pages.destroy', $page))
            ->assertRedirect(route('admin.login'));
    }

    // ================================================================
    // Public Access
    // ================================================================

    public function test_published_page_can_be_accessed(): void
    {
        $page = Page::factory()->published()->create();

        $response = $this->get(route('pages.show', $page));

        $response->assertStatus(200);
        $response->assertSee($page->title);
        $response->assertSee(e(explode("\n", $page->content)[0]));
    }

    public function test_draft_page_returns_404(): void
    {
        $page = Page::factory()->create(['status' => PageStatus::Draft]);

        $this->get(route('pages.show', $page))->assertNotFound();
    }

    public function test_future_published_page_returns_404(): void
    {
        $page = Page::factory()->create([
            'status' => PageStatus::Published,
            'published_at' => now()->addDay(),
        ]);

        $this->get(route('pages.show', $page))->assertNotFound();
    }

    public function test_unknown_slug_returns_404(): void
    {
        $this->get('/halaman/tidak-ada')->assertNotFound();
    }

    public function test_content_is_not_rendered_as_raw_html(): void
    {
        $page = Page::factory()->published()->create([
            'content' => '<script>alert("xss")</script>',
        ]);

        $response = $this->get(route('pages.show', $page));

        $response->assertStatus(200);
        $response->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', escape: false);
        $response->assertDontSee('<script>alert("xss")</script>', escape: false);
    }

    public function test_navigation_only_includes_published_pages(): void
    {
        Page::factory()->publishedInNavigation()->create(['title' => 'Tampil']);
        Page::factory()->create([
            'title' => 'Draft',
            'show_in_navigation' => true,
        ]);
        Page::factory()->published()->create([
            'title' => 'Published Tidak Di Navigasi',
            'show_in_navigation' => false,
        ]);

        $navPages = Page::navigation()->get();

        $this->assertCount(1, $navPages);
        $this->assertEquals('Tampil', $navPages->first()->title);
    }

    public function test_navigation_ordering_is_correct(): void
    {
        Page::factory()->publishedInNavigation()->create([
            'title' => 'Z',
            'sort_order' => 1,
        ]);
        Page::factory()->publishedInNavigation()->create([
            'title' => 'A',
            'sort_order' => 0,
        ]);
        Page::factory()->publishedInNavigation()->create([
            'title' => 'B',
            'sort_order' => 0,
        ]);

        $navPages = Page::navigation()->get();

        $this->assertEquals('A', $navPages[0]->title);
        $this->assertEquals('B', $navPages[1]->title);
        $this->assertEquals('Z', $navPages[2]->title);
    }

    // ================================================================
    // Index Search & Filter
    // ================================================================

    public function test_index_search_by_title_works(): void
    {
        $this->actingAs($this->admin());

        Page::factory()->create(['title' => 'Profil Sekolah']);
        Page::factory()->create(['title' => 'Visi Misi']);

        $response = $this->get(route('admin.pages.index', ['search' => 'Profil']));

        $response->assertStatus(200);
        $response->assertSee('Profil Sekolah');
        $response->assertDontSee('Visi Misi');
    }

    public function test_index_search_by_slug_works(): void
    {
        $this->actingAs($this->admin());

        Page::factory()->create(['title' => 'Satu', 'slug' => 'halaman-satu']);
        Page::factory()->create(['title' => 'Dua', 'slug' => 'halaman-dua']);

        $response = $this->get(route('admin.pages.index', ['search' => 'satu']));

        $response->assertStatus(200);
        $response->assertSee('Satu');
        $response->assertDontSee('Dua');
    }

    public function test_index_filter_draft_works(): void
    {
        $this->actingAs($this->admin());

        Page::factory()->create(['title' => 'Draft Page']);
        Page::factory()->published()->create(['title' => 'Published Page']);

        $response = $this->get(route('admin.pages.index', ['status' => 'draft']));

        $response->assertStatus(200);
        $response->assertSee('Draft Page');
        $response->assertDontSee('Published Page');
    }

    public function test_index_filter_published_works(): void
    {
        $this->actingAs($this->admin());

        Page::factory()->create(['title' => 'Draft Page']);
        Page::factory()->published()->create(['title' => 'Published Page']);

        $response = $this->get(route('admin.pages.index', ['status' => 'published']));

        $response->assertStatus(200);
        $response->assertSee('Published Page');
        $response->assertDontSee('Draft Page');
    }

    public function test_pagination_works_without_breaking_filters(): void
    {
        $this->actingAs($this->admin());

        Page::factory()->count(20)->create();
        Page::factory()->published()->create(['title' => 'Published Page']);

        $response = $this->get(route('admin.pages.index', [
            'status' => 'published',
            'page' => 1,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Published Page');
    }

    public function test_protected_slug_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $protectedSlugs = ['admin', 'login', 'logout', 'up', 'storage'];

        foreach ($protectedSlugs as $slug) {
            $response = $this->post(route('admin.pages.store'), [
                'title' => 'Test '.$slug,
                'slug' => $slug,
                'content' => 'Content.',
                'status' => 'draft',
            ]);

            $response->assertSessionHasErrors('slug');
        }
    }

    public function test_protected_slug_is_rejected_on_update(): void
    {
        $this->actingAs($this->admin());

        $page = Page::factory()->create(['slug' => 'halaman-aman']);

        $response = $this->put(route('admin.pages.update', $page), [
            'title' => 'Ubah ke Admin',
            'slug' => 'admin',
            'content' => 'Content.',
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors('slug');
    }
}
