<?php

namespace Tests\Feature;

use App\Enums\GalleryAlbumStatus;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryAlbumTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            PreventRequestForgery::class,
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'is_active' => true,
        ]);
    }

    private function adminUser(): User
    {
        return $this->admin;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.gallery-albums.index'))
            ->assertRedirect(route('admin.login'));
        $this->get(route('admin.gallery-albums.create'))
            ->assertRedirect(route('admin.login'));
        $this->post(route('admin.gallery-albums.store'), [])
            ->assertRedirect(route('admin.login'));
        $this->get(route('admin.gallery-albums.edit', 1))
            ->assertRedirect(route('admin.login'));
        $this->put(route('admin.gallery-albums.update', 1), [])
            ->assertRedirect(route('admin.login'));
        $this->delete(route('admin.gallery-albums.destroy', 1))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_index(): void
    {
        $this->actingAs($this->adminUser())
            ->get(route('admin.gallery-albums.index'))
            ->assertOk()
            ->assertSee('Album Galeri');
    }

    public function test_admin_can_create_album(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.gallery-albums.store'), [
                'title' => 'Album Test',
                'status' => GalleryAlbumStatus::Draft->value,
                'is_featured' => false,
                'sort_order' => 0,
            ])
            ->assertSessionHas('success')
            ->assertRedirect(route('admin.gallery-albums.index'));

        $this->assertDatabaseHas('gallery_albums', [
            'title' => 'Album Test',
            'slug' => 'album-test',
            'status' => GalleryAlbumStatus::Draft->value,
        ]);
    }

    public function test_slug_is_auto_generated_from_title(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.gallery-albums.store'), [
                'title' => 'Album Kegiatan Sekolah',
                'status' => GalleryAlbumStatus::Draft->value,
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('gallery_albums', [
            'slug' => 'album-kegiatan-sekolah',
        ]);
    }

    public function test_slug_must_be_unique(): void
    {
        GalleryAlbum::create([
            'title' => 'Existing',
            'slug' => 'album-test',
            'status' => GalleryAlbumStatus::Draft,
        ]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.gallery-albums.store'), [
                'title' => 'Album Test',
                'status' => GalleryAlbumStatus::Draft->value,
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('gallery_albums', [
            'slug' => 'album-test-1',
        ]);
    }

    public function test_forbidden_slugs_are_rejected(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.gallery-albums.store'), [
                'title' => 'Admin Pages',
                'slug' => 'admin',
                'status' => GalleryAlbumStatus::Draft->value,
            ])
            ->assertSessionHasErrors('slug');
    }

    public function test_admin_can_update_album(): void
    {
        $album = GalleryAlbum::create([
            'title' => 'Original Title',
            'slug' => 'original-title',
            'status' => GalleryAlbumStatus::Draft,
            'sort_order' => 0,
        ]);

        $this->actingAs($this->adminUser())
            ->put(route('admin.gallery-albums.update', $album), [
                'title' => 'Updated Title',
                'status' => GalleryAlbumStatus::Published->value,
                'is_featured' => true,
                'sort_order' => 5,
            ])
            ->assertSessionHas('success')
            ->assertRedirect(route('admin.gallery-albums.index'));

        $album->refresh();
        $this->assertEquals('Updated Title', $album->title);
        $this->assertEquals(GalleryAlbumStatus::Published, $album->status);
        $this->assertTrue($album->is_featured);
        $this->assertEquals(5, $album->sort_order);
        $this->assertNotNull($album->published_at);
    }

    public function test_draft_to_published_sets_published_at(): void
    {
        $album = GalleryAlbum::create([
            'title' => 'Test Album',
            'slug' => 'test-album',
            'status' => GalleryAlbumStatus::Draft,
        ]);
        $this->assertNull($album->published_at);

        $this->actingAs($this->adminUser())
            ->put(route('admin.gallery-albums.update', $album), [
                'title' => 'Test Album',
                'status' => GalleryAlbumStatus::Published->value,
                'sort_order' => 0,
            ])
            ->assertSessionHas('success');

        $album->refresh();
        $this->assertNotNull($album->published_at);
    }

    public function test_published_to_draft_clears_published_at(): void
    {
        $album = GalleryAlbum::create([
            'title' => 'Test Album',
            'slug' => 'test-album',
            'status' => GalleryAlbumStatus::Published,
            'published_at' => now(),
        ]);

        $this->actingAs($this->adminUser())
            ->put(route('admin.gallery-albums.update', $album), [
                'title' => 'Test Album',
                'status' => GalleryAlbumStatus::Draft->value,
                'sort_order' => 0,
            ])
            ->assertSessionHas('success');

        $album->refresh();
        $this->assertNull($album->published_at);
    }

    public function test_admin_can_delete_empty_album(): void
    {
        $album = GalleryAlbum::create([
            'title' => 'Delete Me',
            'slug' => 'delete-me',
            'status' => GalleryAlbumStatus::Draft,
        ]);

        $this->actingAs($this->adminUser())
            ->delete(route('admin.gallery-albums.destroy', $album))
            ->assertSessionHas('success')
            ->assertRedirect(route('admin.gallery-albums.index'));

        $this->assertDatabaseMissing('gallery_albums', ['id' => $album->id]);
    }

    public function test_album_with_photos_cannot_be_deleted(): void
    {
        Storage::fake('public');

        $album = GalleryAlbum::create([
            'title' => 'Has Photos',
            'slug' => 'has-photos',
            'status' => GalleryAlbumStatus::Draft,
        ]);

        GalleryPhoto::create([
            'gallery_album_id' => $album->id,
            'alt_text' => 'Test photo',
            'image_disk' => 'public',
            'image_path' => 'media/gallery/photos/test.webp',
            'thumbnail_path' => 'media/gallery/photos/thumbnails/test.webp',
            'width' => 800,
            'height' => 600,
            'file_size' => 50000,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $this->actingAs($this->adminUser())
            ->delete(route('admin.gallery-albums.destroy', $album))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('gallery_albums', ['id' => $album->id]);
    }

    public function test_photo_count_is_accurate(): void
    {
        $album = GalleryAlbum::create([
            'title' => 'Count Test',
            'slug' => 'count-test',
            'status' => GalleryAlbumStatus::Draft,
        ]);

        $this->assertEquals(0, $album->photosCount());

        GalleryPhoto::create([
            'gallery_album_id' => $album->id,
            'alt_text' => 'Photo 1',
            'image_disk' => 'public',
            'image_path' => 'media/gallery/photos/1.webp',
            'thumbnail_path' => 'media/gallery/photos/thumbnails/1.webp',
            'width' => 800,
            'height' => 600,
            'file_size' => 50000,
            'sort_order' => 0,
        ]);

        $this->assertEquals(1, $album->fresh()->photosCount());
    }

    public function test_cover_photo_returns_cover_image_or_fallback(): void
    {
        $album = GalleryAlbum::create([
            'title' => 'Cover Test',
            'slug' => 'cover-test',
            'status' => GalleryAlbumStatus::Draft,
        ]);

        $this->assertNull($album->coverPhoto());

        $photo1 = GalleryPhoto::create([
            'gallery_album_id' => $album->id,
            'alt_text' => 'Photo 1',
            'image_disk' => 'public',
            'image_path' => 'media/gallery/photos/1.webp',
            'thumbnail_path' => 'media/gallery/photos/thumbnails/1.webp',
            'width' => 800,
            'height' => 600,
            'file_size' => 50000,
            'is_public' => true,
            'sort_order' => 1,
        ]);

        $photo2 = GalleryPhoto::create([
            'gallery_album_id' => $album->id,
            'alt_text' => 'Photo 2',
            'image_disk' => 'public',
            'image_path' => 'media/gallery/photos/2.webp',
            'thumbnail_path' => 'media/gallery/photos/thumbnails/2.webp',
            'width' => 800,
            'height' => 600,
            'file_size' => 50000,
            'is_public' => true,
            'is_cover' => true,
            'sort_order' => 2,
        ]);

        $this->assertEquals($photo2->id, $album->coverPhoto()->id);

        $photo2->update(['is_cover' => false]);
        $this->assertEquals($photo1->id, $album->fresh()->coverPhoto()->id);
    }

    public function test_published_scope_only_returns_published_albums(): void
    {
        $draft = GalleryAlbum::create([
            'title' => 'Draft',
            'slug' => 'draft',
            'status' => GalleryAlbumStatus::Draft,
        ]);
        $published = GalleryAlbum::create([
            'title' => 'Published',
            'slug' => 'published',
            'status' => GalleryAlbumStatus::Published,
            'published_at' => now()->subDay(),
        ]);
        $future = GalleryAlbum::create([
            'title' => 'Future',
            'slug' => 'future',
            'status' => GalleryAlbumStatus::Published,
            'published_at' => now()->addDay(),
        ]);

        $publishedAlbums = GalleryAlbum::published()->get();
        $this->assertTrue($publishedAlbums->contains($published));
        $this->assertFalse($publishedAlbums->contains($draft));
        $this->assertFalse($publishedAlbums->contains($future));
    }

    public function test_public_index_shows_only_published_albums(): void
    {
        $published = GalleryAlbum::create([
            'title' => 'Published',
            'slug' => 'published',
            'status' => GalleryAlbumStatus::Published,
            'published_at' => now()->subDay(),
        ]);
        GalleryAlbum::create([
            'title' => 'Draft',
            'slug' => 'draft',
            'status' => GalleryAlbumStatus::Draft,
        ]);

        $response = $this->get(route('photo-gallery.index'));
        $response->assertOk();
        $response->assertSee('Published');
        $response->assertDontSee('Draft');
    }

    public function test_empty_album_is_handled_safely_in_public_index(): void
    {
        GalleryAlbum::create([
            'title' => 'Empty Album',
            'slug' => 'empty-album',
            'status' => GalleryAlbumStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get(route('photo-gallery.index'));
        $response->assertOk();
        $response->assertSee('Empty Album');
    }

    public function test_public_show_returns_404_for_draft_album(): void
    {
        $album = GalleryAlbum::create([
            'title' => 'Draft Album',
            'slug' => 'draft-album',
            'status' => GalleryAlbumStatus::Draft,
        ]);

        $this->get(route('photo-gallery.show', $album))
            ->assertNotFound();
    }

    public function test_admin_has_no_show_route(): void
    {
        $album = GalleryAlbum::create([
            'title' => 'Test',
            'slug' => 'test',
            'status' => GalleryAlbumStatus::Draft,
        ]);

        $this->actingAs($this->adminUser())
            ->get("/admin/gallery-albums/{$album->id}")
            ->assertStatus(405);
    }

    public function test_public_album_visibility_check(): void
    {
        $draft = GalleryAlbum::create([
            'title' => 'Draft',
            'slug' => 'draft-album',
            'status' => GalleryAlbumStatus::Draft,
        ]);
        $this->assertFalse($draft->isPubliclyVisible());

        $published = GalleryAlbum::create([
            'title' => 'Published',
            'slug' => 'published-album',
            'status' => GalleryAlbumStatus::Published,
            'published_at' => now()->subDay(),
        ]);
        $this->assertTrue($published->isPubliclyVisible());

        $future = GalleryAlbum::create([
            'title' => 'Future',
            'slug' => 'future-album',
            'status' => GalleryAlbumStatus::Published,
            'published_at' => now()->addDay(),
        ]);
        $this->assertFalse($future->isPubliclyVisible());

        $noDate = GalleryAlbum::create([
            'title' => 'No Date',
            'slug' => 'no-date',
            'status' => GalleryAlbumStatus::Published,
        ]);
        $this->assertFalse($noDate->isPubliclyVisible());
    }
}
