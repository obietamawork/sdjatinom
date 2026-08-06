<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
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

    public function test_guest_cannot_access_categories_index(): void
    {
        $this->get(route('admin.categories.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_access_categories_index(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.categories.index'));

        $response->assertStatus(200);
        $response->assertSee('Kategori Berita');
    }

    // ================================================================
    // Create
    // ================================================================

    public function test_admin_can_create_category(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.categories.store'), [
            'name' => 'Akademik',
            'description' => 'Kategori berita akademik',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $response->assertRedirect(route('admin.categories.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'name' => 'Akademik',
            'slug' => 'akademik',
        ]);
    }

    public function test_slug_is_auto_generated_when_empty(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.categories.store'), [
            'name' => 'Kegiatan Sekolah',
            'slug' => '',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->assertDatabaseHas('categories', [
            'name' => 'Kegiatan Sekolah',
            'slug' => 'kegiatan-sekolah',
        ]);
    }

    public function test_category_name_must_be_unique(): void
    {
        $this->actingAs($this->admin());

        Category::factory()->create(['name' => 'Akademik']);

        $response = $this->post(route('admin.categories.store'), [
            'name' => 'Akademik',
            'slug' => 'akademik',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_category_slug_must_be_unique(): void
    {
        $this->actingAs($this->admin());

        Category::factory()->create(['slug' => 'akademik']);

        $response = $this->post(route('admin.categories.store'), [
            'name' => 'Akademik Lain',
            'slug' => 'akademik',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_forbidden_category_slug_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.categories.store'), [
            'name' => 'Admin Page',
            'slug' => 'admin',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $response->assertSessionHasErrors('slug');
    }

    // ================================================================
    // Update
    // ================================================================

    public function test_admin_can_update_category(): void
    {
        $this->actingAs($this->admin());

        $category = Category::factory()->create(['name' => 'Lama']);

        $this->put(route('admin.categories.update', $category), [
            'name' => 'Baru',
            'slug' => $category->slug,
            'description' => 'Deskripsi baru',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Baru',
        ]);
    }

    public function test_slug_remains_same_when_not_edited(): void
    {
        $this->actingAs($this->admin());

        $category = Category::factory()->create(['slug' => 'akademik']);

        $this->put(route('admin.categories.update', $category), [
            'name' => 'Akademik',
            'slug' => 'akademik',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'slug' => 'akademik',
        ]);
    }

    // ================================================================
    // Delete
    // ================================================================

    public function test_empty_category_can_be_deleted(): void
    {
        $this->actingAs($this->admin());

        $category = Category::factory()->create();

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($category);
    }

    public function test_category_with_posts_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin());

        $category = Category::factory()->create();
        Post::factory()->create(['category_id' => $category->id]);

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_guest_cannot_delete_category(): void
    {
        $category = Category::factory()->create();

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.login'));
    }

    // ================================================================
    // Filter and Count
    // ================================================================

    public function test_active_filter_works(): void
    {
        $this->actingAs($this->admin());

        $aktif = Category::factory()->create(['name' => 'Kategori Aktif', 'is_active' => true]);
        $nonaktif = Category::factory()->create(['slug' => 'kategori-mati', 'name' => 'Kategori Mati', 'is_active' => false]);

        $response = $this->get(route('admin.categories.index', ['is_active' => '1']));

        $response->assertSee('Kategori Aktif');
        $response->assertDontSee('kategori-mati');
    }

    public function test_search_by_name_works(): void
    {
        $this->actingAs($this->admin());

        Category::factory()->create(['name' => 'Akademik']);
        Category::factory()->create(['name' => 'Olahraga']);

        $response = $this->get(route('admin.categories.index', ['search' => 'Akademik']));

        $response->assertSee('Akademik');
        $response->assertDontSee('Olahraga');
    }

    public function test_search_by_slug_works(): void
    {
        $this->actingAs($this->admin());

        Category::factory()->create(['slug' => 'akademik', 'name' => 'Akademik']);
        Category::factory()->create(['slug' => 'olahraga', 'name' => 'Olahraga']);

        $response = $this->get(route('admin.categories.index', ['search' => 'akademik']));

        $response->assertSee('Akademik');
        $response->assertDontSee('Olahraga');
    }

    public function test_category_count_is_correct(): void
    {
        $this->actingAs($this->admin());

        $category = Category::factory()->create();
        Post::factory()->count(3)->create(['category_id' => $category->id]);

        $response = $this->get(route('admin.categories.index'));

        $response->assertSee('3');
    }

    // ================================================================
    // Routes
    // ================================================================

    public function test_no_admin_categories_show_route(): void
    {
        $routes = app()->make('router')->getRoutes();

        $this->assertNull($routes->getByName('admin.categories.show'));
    }
}
