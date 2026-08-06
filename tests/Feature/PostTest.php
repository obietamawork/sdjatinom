<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\ImageFixture;
use Tests\TestCase;

class PostTest extends TestCase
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

    public function test_guest_cannot_access_admin_posts_index(): void
    {
        $this->get(route('admin.posts.index'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_access_posts_index(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.posts.index'));

        $response->assertStatus(200);
        $response->assertSee('Berita');
    }

    public function test_admin_can_access_create_form(): void
    {
        Category::factory()->create(['is_active' => true]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.posts.create'));

        $response->assertStatus(200);
        $response->assertSee('Tambah Berita');
    }

    public function test_admin_can_access_edit_form(): void
    {
        $post = Post::factory()->create();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.posts.edit', $post));

        $response->assertStatus(200);
        $response->assertSee('Edit Berita');
    }

    // ================================================================
    // Create
    // ================================================================

    public function test_admin_can_create_draft_post(): void
    {
        $admin = $this->admin();
        $category = Category::factory()->create(['is_active' => true]);

        $this->actingAs($admin);

        $response = $this->post(route('admin.posts.store'), [
            'category_id' => $category->id,
            'title' => 'Berita Baru',
            'content' => 'Konten berita baru.',
            'status' => 'draft',
            'is_featured' => false,
        ]);

        $response->assertRedirect(route('admin.posts.index'));
        $response->assertSessionHas('success');

        $post = Post::where('slug', 'berita-baru')->first();
        $this->assertNotNull($post);
        $this->assertEquals(PostStatus::Draft, $post->status);
        $this->assertNull($post->published_at);
        $this->assertEquals($admin->id, $post->author_id);
    }

    public function test_admin_can_create_published_post(): void
    {
        $admin = $this->admin();
        $category = Category::factory()->create(['is_active' => true]);

        $this->actingAs($admin);

        $response = $this->post(route('admin.posts.store'), [
            'category_id' => $category->id,
            'title' => 'Berita Terbit',
            'content' => 'Konten berita terbit.',
            'status' => 'published',
            'is_featured' => false,
        ]);

        $response->assertRedirect(route('admin.posts.index'));

        $post = Post::where('slug', 'berita-terbit')->first();
        $this->assertNotNull($post);
        $this->assertEquals(PostStatus::Published, $post->status);
        $this->assertNotNull($post->published_at);
    }

    public function test_category_is_required(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.posts.store'), [
            'title' => 'Judul',
            'content' => 'Konten.',
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors('category_id');
    }

    public function test_category_must_be_active(): void
    {
        $this->actingAs($this->admin());

        $category = Category::factory()->create(['is_active' => false]);

        $response = $this->post(route('admin.posts.store'), [
            'category_id' => $category->id,
            'title' => 'Judul',
            'content' => 'Konten.',
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors('category_id');
    }

    public function test_author_is_automatically_set_to_authenticated_admin(): void
    {
        $admin = $this->admin();
        $category = Category::factory()->create(['is_active' => true]);

        $this->actingAs($admin);

        $this->post(route('admin.posts.store'), [
            'category_id' => $category->id,
            'title' => 'Author Test',
            'content' => 'Konten.',
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('posts', [
            'title' => 'Author Test',
            'author_id' => $admin->id,
        ]);
    }

    public function test_slug_is_auto_generated(): void
    {
        $this->actingAs($this->admin());
        $category = Category::factory()->create(['is_active' => true]);

        $this->post(route('admin.posts.store'), [
            'category_id' => $category->id,
            'title' => 'Judul Berita Unik',
            'slug' => '',
            'content' => 'Konten.',
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('posts', [
            'title' => 'Judul Berita Unik',
            'slug' => 'judul-berita-unik',
        ]);
    }

    public function test_slug_must_be_unique(): void
    {
        $this->actingAs($this->admin());
        $category = Category::factory()->create(['is_active' => true]);

        Post::factory()->create(['slug' => 'berita-sama']);

        $response = $this->post(route('admin.posts.store'), [
            'category_id' => $category->id,
            'title' => 'Berita Lain',
            'slug' => 'berita-sama',
            'content' => 'Konten.',
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_forbidden_post_slug_is_rejected(): void
    {
        $this->actingAs($this->admin());
        $category = Category::factory()->create(['is_active' => true]);

        $response = $this->post(route('admin.posts.store'), [
            'category_id' => $category->id,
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

        $response = $this->post(route('admin.posts.store'), [
            'title' => '',
            'content' => '',
            'status' => 'invalid',
        ]);

        $response->assertSessionHasErrors(['title', 'content', 'status']);
    }

    public function test_published_post_has_published_at_filled(): void
    {
        $this->actingAs($this->admin());
        $category = Category::factory()->create(['is_active' => true]);

        $this->post(route('admin.posts.store'), [
            'category_id' => $category->id,
            'title' => 'Terbit Sekarang',
            'content' => 'Konten.',
            'status' => 'published',
        ]);

        $post = Post::where('slug', 'terbit-sekarang')->first();
        $this->assertNotNull($post->published_at);
    }

    public function test_draft_post_has_null_published_at(): void
    {
        $this->actingAs($this->admin());
        $category = Category::factory()->create(['is_active' => true]);

        $this->post(route('admin.posts.store'), [
            'category_id' => $category->id,
            'title' => 'Draft Saja',
            'content' => 'Konten.',
            'status' => 'draft',
        ]);

        $post = Post::where('slug', 'draft-saja')->first();
        $this->assertNull($post->published_at);
    }

    public function test_admin_can_create_post_with_processed_image(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $category = Category::factory()->create(['is_active' => true]);

        $this->post(route('admin.posts.store'), [
            'category_id' => $category->id,
            'title' => 'Berita Bergambar',
            'content' => 'Konten berita bergambar.',
            'status' => 'draft',
            'image' => ImageFixture::jpeg(1200, 675),
            'image_alt_text' => 'Siswa mengikuti kegiatan literasi di halaman sekolah',
        ])->assertRedirect(route('admin.posts.index'));

        $post = Post::where('slug', 'berita-bergambar')->firstOrFail();

        $this->assertSame('public', $post->image_disk);
        $this->assertSame('Siswa mengikuti kegiatan literasi di halaman sekolah', $post->image_alt_text);
        $this->assertStringEndsWith('.webp', $post->image_path);
        Storage::disk('public')->assertExists($post->image_path);
        Storage::disk('public')->assertExists($post->thumbnail_path);
    }

    public function test_post_image_requires_alt_text(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $category = Category::factory()->create(['is_active' => true]);

        $response = $this->post(route('admin.posts.store'), [
            'category_id' => $category->id,
            'title' => 'Tanpa Alt',
            'content' => 'Konten.',
            'status' => 'draft',
            'image' => ImageFixture::jpeg(1200, 675),
        ]);

        $response->assertSessionHasErrors('image_alt_text');
        $this->assertDatabaseMissing('posts', ['slug' => 'tanpa-alt']);
    }

    // ================================================================
    // Update
    // ================================================================

    public function test_admin_can_update_post(): void
    {
        $this->actingAs($this->admin());

        $post = Post::factory()->create(['title' => 'Lama']);

        $this->put(route('admin.posts.update', $post), [
            'category_id' => $post->category_id,
            'title' => 'Baru',
            'slug' => $post->slug,
            'content' => 'Konten baru.',
            'status' => 'draft',
            'is_featured' => false,
        ]);

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Baru',
        ]);
    }

    public function test_author_does_not_change_on_update(): void
    {
        $this->actingAs($this->admin());

        $originalAuthor = User::factory()->create();
        $post = Post::factory()->create(['author_id' => $originalAuthor->id]);

        $this->put(route('admin.posts.update', $post), [
            'category_id' => $post->category_id,
            'title' => $post->title,
            'slug' => $post->slug,
            'content' => $post->content,
            'status' => 'draft',
            'is_featured' => false,
        ]);

        $post->refresh();
        $this->assertEquals($originalAuthor->id, $post->author_id);
    }

    public function test_slug_remains_same_when_not_edited(): void
    {
        $this->actingAs($this->admin());

        $post = Post::factory()->create(['slug' => 'berita-lama']);

        $this->put(route('admin.posts.update', $post), [
            'category_id' => $post->category_id,
            'title' => 'Berita Lama',
            'slug' => 'berita-lama',
            'content' => 'Konten.',
            'status' => 'draft',
            'is_featured' => false,
        ]);

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'slug' => 'berita-lama',
        ]);
    }

    public function test_slug_can_be_changed_validly(): void
    {
        $this->actingAs($this->admin());

        $post = Post::factory()->create(['slug' => 'lama']);

        $this->put(route('admin.posts.update', $post), [
            'category_id' => $post->category_id,
            'title' => 'Baru',
            'slug' => 'baru',
            'content' => 'Konten.',
            'status' => 'draft',
            'is_featured' => false,
        ]);

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'slug' => 'baru',
        ]);
    }

    public function test_draft_to_published_sets_published_at(): void
    {
        $this->actingAs($this->admin());

        $post = Post::factory()->create([
            'status' => PostStatus::Draft,
            'published_at' => null,
        ]);

        $this->put(route('admin.posts.update', $post), [
            'category_id' => $post->category_id,
            'title' => $post->title,
            'slug' => $post->slug,
            'content' => $post->content,
            'status' => 'published',
            'is_featured' => false,
        ]);

        $post->refresh();
        $this->assertEquals(PostStatus::Published, $post->status);
        $this->assertNotNull($post->published_at);
    }

    public function test_published_to_draft_clears_published_at(): void
    {
        $this->actingAs($this->admin());

        $post = Post::factory()->published()->create();

        $this->put(route('admin.posts.update', $post), [
            'category_id' => $post->category_id,
            'title' => $post->title,
            'slug' => $post->slug,
            'content' => $post->content,
            'status' => 'draft',
            'is_featured' => false,
        ]);

        $post->refresh();
        $this->assertEquals(PostStatus::Draft, $post->status);
        $this->assertNull($post->published_at);
    }

    public function test_published_remains_published_preserves_published_at(): void
    {
        $this->actingAs($this->admin());

        $originalPublishedAt = now()->subDay();
        $post = Post::factory()->create([
            'status' => PostStatus::Published,
            'published_at' => $originalPublishedAt,
        ]);

        $this->put(route('admin.posts.update', $post), [
            'category_id' => $post->category_id,
            'title' => $post->title,
            'slug' => $post->slug,
            'content' => $post->content,
            'status' => 'published',
            'is_featured' => false,
        ]);

        $post->refresh();
        $this->assertEquals(
            $originalPublishedAt->timestamp,
            $post->published_at->timestamp
        );
    }

    public function test_cannot_change_to_inactive_category_on_update(): void
    {
        $this->actingAs($this->admin());

        $activeCategory = Category::factory()->create(['is_active' => true]);
        $inactiveCategory = Category::factory()->create(['is_active' => false]);
        $post = Post::factory()->create(['category_id' => $activeCategory->id]);

        $response = $this->put(route('admin.posts.update', $post), [
            'category_id' => $inactiveCategory->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'content' => $post->content,
            'status' => 'draft',
            'is_featured' => false,
        ]);

        $response->assertSessionHasErrors('category_id');
    }

    public function test_edit_form_shows_current_category_even_if_inactive(): void
    {
        $this->actingAs($this->admin());

        $category = Category::factory()->create(['is_active' => true]);
        $post = Post::factory()->create(['category_id' => $category->id]);

        // Deactivate the category
        $category->update(['is_active' => false]);

        $response = $this->get(route('admin.posts.edit', $post));

        $response->assertStatus(200);
        $response->assertSee($category->name);
    }

    public function test_can_save_post_with_current_inactive_category(): void
    {
        $this->actingAs($this->admin());

        $category = Category::factory()->create(['is_active' => true]);
        $post = Post::factory()->create(['category_id' => $category->id]);

        // Deactivate the category
        $category->update(['is_active' => false]);

        $response = $this->put(route('admin.posts.update', $post), [
            'category_id' => $category->id,
            'title' => 'Tetap Disimpan',
            'slug' => $post->slug,
            'content' => 'Konten baru.',
            'status' => 'draft',
            'is_featured' => false,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Tetap Disimpan',
            'category_id' => $category->id,
        ]);
    }

    public function test_updating_post_image_deletes_old_files_after_replacement(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $category = Category::factory()->create(['is_active' => true]);

        $this->post(route('admin.posts.store'), [
            'category_id' => $category->id,
            'title' => 'Gambar Lama',
            'content' => 'Konten.',
            'status' => 'draft',
            'image' => ImageFixture::jpeg(1200, 675),
            'image_alt_text' => 'Foto lama kegiatan sekolah',
        ]);

        $post = Post::where('slug', 'gambar-lama')->firstOrFail();
        $oldPath = $post->image_path;
        $oldThumbPath = $post->thumbnail_path;

        $this->put(route('admin.posts.update', $post), [
            'category_id' => $category->id,
            'title' => 'Gambar Baru',
            'slug' => $post->slug,
            'content' => 'Konten baru.',
            'status' => 'draft',
            'image' => ImageFixture::png(1200, 675),
            'image_alt_text' => 'Foto baru kegiatan sekolah',
        ])->assertRedirect(route('admin.posts.index'));

        $post->refresh();
        $this->assertNotSame($oldPath, $post->image_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertMissing($oldThumbPath);
        Storage::disk('public')->assertExists($post->image_path);
        Storage::disk('public')->assertExists($post->thumbnail_path);
    }

    // ================================================================
    // Delete
    // ================================================================

    public function test_admin_can_delete_post(): void
    {
        $this->actingAs($this->admin());

        $post = Post::factory()->create();

        $this->delete(route('admin.posts.destroy', $post))
            ->assertRedirect(route('admin.posts.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($post);
    }

    public function test_guest_cannot_delete_post(): void
    {
        $post = Post::factory()->create();

        $this->delete(route('admin.posts.destroy', $post))
            ->assertRedirect(route('admin.login'));
    }

    public function test_delete_uses_delete_method(): void
    {
        $routes = app()->make('router')->getRoutes();
        $route = $routes->getByName('admin.posts.destroy');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertNotContains('GET', $route->methods());
    }

    // ================================================================
    // Public Access
    // ================================================================

    public function test_public_index_only_shows_published_posts(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $published = Post::factory()->published()->create(['category_id' => $category->id]);
        $draft = Post::factory()->draft()->create(['category_id' => $category->id]);

        $response = $this->get(route('posts.index'));

        $response->assertSee($published->title);
        $response->assertDontSee($draft->title);
    }

    public function test_draft_post_does_not_appear_in_public_index(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        Post::factory()->draft()->create(['category_id' => $category->id, 'title' => 'Draft Post']);

        $response = $this->get(route('posts.index'));

        $response->assertDontSee('Draft Post');
    }

    public function test_future_post_does_not_appear_in_public_index(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $future = Post::factory()->create([
            'category_id' => $category->id,
            'status' => PostStatus::Published,
            'published_at' => now()->addDay(),
            'title' => 'Future Post',
        ]);

        $response = $this->get(route('posts.index'));

        $response->assertDontSee('Future Post');
    }

    public function test_post_in_inactive_category_does_not_appear(): void
    {
        $inactiveCategory = Category::factory()->inactive()->create();
        Post::factory()->published()->create([
            'category_id' => $inactiveCategory->id,
            'title' => 'Invisible Post',
        ]);

        $response = $this->get(route('posts.index'));

        $response->assertDontSee('Invisible Post');
    }

    public function test_public_index_is_ordered_by_latest(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $old = Post::factory()->published()->create([
            'category_id' => $category->id,
            'published_at' => now()->subDays(2),
            'title' => 'Old Post',
        ]);
        $new = Post::factory()->published()->create([
            'category_id' => $category->id,
            'published_at' => now()->subDay(),
            'title' => 'New Post',
        ]);

        $response = $this->get(route('posts.index'));

        $response->assertSeeInOrder(['New Post', 'Old Post']);
    }

    public function test_published_post_can_be_accessed(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $post = Post::factory()->published()->create(['category_id' => $category->id]);

        $response = $this->get(route('posts.show', $post));

        $response->assertStatus(200);
        $response->assertSee($post->title);
    }

    public function test_draft_post_returns_404(): void
    {
        $post = Post::factory()->draft()->create();

        $this->get(route('posts.show', $post))->assertNotFound();
    }

    public function test_future_post_returns_404(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $post = Post::factory()->create([
            'category_id' => $category->id,
            'status' => PostStatus::Published,
            'published_at' => now()->addDay(),
        ]);

        $this->get(route('posts.show', $post))->assertNotFound();
    }

    public function test_post_in_inactive_category_returns_404(): void
    {
        $category = Category::factory()->inactive()->create();
        $post = Post::factory()->published()->create(['category_id' => $category->id]);

        $this->get(route('posts.show', $post))->assertNotFound();
    }

    public function test_unknown_slug_returns_404(): void
    {
        $this->get('/berita/tidak-ada')->assertNotFound();
    }

    public function test_content_is_not_rendered_as_raw_html(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $post = Post::factory()->published()->create([
            'category_id' => $category->id,
            'content' => '<script>alert("xss")</script>',
        ]);

        $response = $this->get(route('posts.show', $post));

        $response->assertSee('&lt;script&gt;', escape: false);
        $response->assertDontSee('<script>', escape: false);
    }

    public function test_author_is_displayed_when_available(): void
    {
        $author = User::factory()->create(['name' => 'Penulis Test']);
        $category = Category::factory()->create(['is_active' => true]);
        $post = Post::factory()->published()->create([
            'category_id' => $category->id,
            'author_id' => $author->id,
        ]);

        $response = $this->get(route('posts.show', $post));

        $response->assertSee('Penulis Test');
    }

    public function test_post_appears_with_null_author(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $post = Post::factory()->published()->create([
            'category_id' => $category->id,
            'author_id' => null,
        ]);

        $response = $this->get(route('posts.show', $post));

        $response->assertStatus(200);
    }

    public function test_category_filter_only_shows_matching_posts(): void
    {
        $cat1 = Category::factory()->create(['is_active' => true, 'name' => 'Kategori A']);
        $cat2 = Category::factory()->create(['is_active' => true, 'name' => 'Kategori B']);

        Post::factory()->published()->create(['category_id' => $cat1->id, 'title' => 'Post A']);
        Post::factory()->published()->create(['category_id' => $cat2->id, 'title' => 'Post B']);

        $response = $this->get(route('posts.category', $cat1));

        $response->assertSee('Post A');
        $response->assertDontSee('Post B');
    }

    public function test_inactive_category_returns_404_on_public(): void
    {
        $category = Category::factory()->inactive()->create();

        $this->get(route('posts.category', $category))->assertNotFound();
    }

    public function test_pagination_preserves_filter(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        Post::factory()->count(15)->published()->create(['category_id' => $category->id]);

        $response = $this->get(route('posts.category', [$category, 'page' => 2]));

        $response->assertStatus(200);
    }

    // ================================================================
    // Routes
    // ================================================================

    public function test_no_admin_posts_show_route(): void
    {
        $routes = app()->make('router')->getRoutes();

        $this->assertNull($routes->getByName('admin.posts.show'));
    }
}
