<?php

namespace Tests\Feature;

use App\Enums\GalleryAlbumStatus;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\ImageFixture;
use Tests\TestCase;

class GalleryPhotoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private GalleryAlbum $album;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            PreventRequestForgery::class,
        ]);

        Storage::fake('public');

        $this->admin = User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'is_active' => true,
        ]);

        $this->album = GalleryAlbum::create([
            'title' => 'Test Album',
            'slug' => 'test-album',
            'status' => GalleryAlbumStatus::Published,
            'published_at' => now()->subDay(),
        ]);
    }

    public function test_admin_can_create_photo(): void
    {
        $file = ImageFixture::jpeg();

        $this->actingAs($this->admin)
            ->post(route('admin.gallery-albums.photos.store', $this->album), [
                'image' => $file,
                'alt_text' => 'Seorang siswa sedang membaca di perpustakaan',
                'title' => 'Membaca di Perpustakaan',
                'caption' => 'Kegiatan membaca rutin',
                'is_public' => true,
                'is_cover' => false,
                'sort_order' => 0,
            ])
            ->assertSessionHas('success')
            ->assertRedirect(route('admin.gallery-albums.photos.index', $this->album));

        $this->assertDatabaseHas('gallery_photos', [
            'gallery_album_id' => $this->album->id,
            'title' => 'Membaca di Perpustakaan',
            'alt_text' => 'Seorang siswa sedang membaca di perpustakaan',
            'is_public' => true,
        ]);
    }

    public function test_alt_text_is_required(): void
    {
        $file = ImageFixture::jpeg();

        $this->actingAs($this->admin)
            ->post(route('admin.gallery-albums.photos.store', $this->album), [
                'image' => $file,
                'alt_text' => '',
            ])
            ->assertSessionHasErrors('alt_text');
    }

    public function test_invalid_alt_text_is_rejected(): void
    {
        $file = ImageFixture::jpeg();

        // Generic word
        $this->actingAs($this->admin)
            ->post(route('admin.gallery-albums.photos.store', $this->album), [
                'image' => $file,
                'alt_text' => 'gambar',
            ])
            ->assertSessionHasErrors('alt_text');

        // Filename
        $this->actingAs($this->admin)
            ->post(route('admin.gallery-albums.photos.store', $this->album), [
                'image' => ImageFixture::jpeg(),
                'alt_text' => 'IMG_1024.jpg',
            ])
            ->assertSessionHasErrors('alt_text');
    }

    public function test_main_image_is_stored_as_webp(): void
    {
        $file = ImageFixture::jpeg();

        $this->actingAs($this->admin)
            ->post(route('admin.gallery-albums.photos.store', $this->album), [
                'image' => $file,
                'alt_text' => 'Siswa berbaris di lapangan',
                'sort_order' => 0,
            ])
            ->assertSessionHas('success');

        $photo = GalleryPhoto::first();
        $this->assertNotNull($photo);

        // Main image should be WebP in media/gallery/photos/
        $this->assertStringContainsString('media/gallery/photos/', $photo->image_path);
        $this->assertStringEndsWith('.webp', $photo->image_path);
        $this->assertTrue(Storage::disk('public')->exists($photo->image_path));
    }

    public function test_thumbnail_is_stored(): void
    {
        $file = ImageFixture::jpeg();

        $this->actingAs($this->admin)
            ->post(route('admin.gallery-albums.photos.store', $this->album), [
                'image' => $file,
                'alt_text' => 'Siswa berbaris di lapangan',
                'sort_order' => 0,
            ])
            ->assertSessionHas('success');

        $photo = GalleryPhoto::first();
        $this->assertNotNull($photo->thumbnail_path);
        $this->assertStringContainsString('thumbnails/', $photo->thumbnail_path);
        $this->assertTrue(Storage::disk('public')->exists($photo->thumbnail_path));
    }

    public function test_image_metadata_is_stored(): void
    {
        $file = ImageFixture::jpeg(800, 600);

        $this->actingAs($this->admin)
            ->post(route('admin.gallery-albums.photos.store', $this->album), [
                'image' => $file,
                'alt_text' => 'Siswa berbaris di lapangan',
                'sort_order' => 0,
            ])
            ->assertSessionHas('success');

        $photo = GalleryPhoto::first();
        $this->assertIsInt($photo->width);
        $this->assertIsInt($photo->height);
        $this->assertIsInt($photo->file_size);
        $this->assertGreaterThan(0, $photo->width);
        $this->assertGreaterThan(0, $photo->height);
        $this->assertGreaterThan(0, $photo->file_size);
        $this->assertEquals('public', $photo->image_disk);
    }

    public function test_raw_original_is_not_stored(): void
    {
        $file = ImageFixture::jpeg();

        $this->actingAs($this->admin)
            ->post(route('admin.gallery-albums.photos.store', $this->album), [
                'image' => $file,
                'alt_text' => 'Kegiatan olahraga',
                'sort_order' => 0,
            ])
            ->assertSessionHas('success');

        $photo = GalleryPhoto::first();

        // The original jpeg should not exist in storage
        $files = Storage::disk('public')->allFiles('media/gallery/photos');
        foreach ($files as $f) {
            $this->assertStringEndsWith('.webp', $f, 'Raw original file should not remain');
        }
    }

    public function test_update_without_file_preserves_image(): void
    {
        $file = ImageFixture::jpeg();
        $this->actingAs($this->admin)
            ->post(route('admin.gallery-albums.photos.store', $this->album), [
                'image' => $file,
                'alt_text' => 'Original alt text',
                'sort_order' => 0,
            ]);

        $photo = GalleryPhoto::first();
        $originalPath = $photo->image_path;

        $this->actingAs($this->admin)
            ->put(route('admin.gallery-albums.photos.update', [$this->album, $photo]), [
                'alt_text' => 'Updated alt text',
                'sort_order' => 0,
                'is_public' => true,
            ])
            ->assertRedirect(route('admin.gallery-albums.photos.index', $this->album));

        $photo->refresh();
        $this->assertEquals($originalPath, $photo->image_path);
        $this->assertEquals('Updated alt text', $photo->alt_text);
    }

    public function test_replace_image_deletes_old_files(): void
    {
        $file = ImageFixture::jpeg();
        $this->actingAs($this->admin)
            ->post(route('admin.gallery-albums.photos.store', $this->album), [
                'image' => $file,
                'alt_text' => 'Original',
                'sort_order' => 0,
            ]);

        $photo = GalleryPhoto::first();
        $oldPath = $photo->image_path;
        $oldThumb = $photo->thumbnail_path;

        // Replace with new image
        $newFile = ImageFixture::png();
        $this->actingAs($this->admin)
            ->put(route('admin.gallery-albums.photos.update', [$this->album, $photo]), [
                'image' => $newFile,
                'alt_text' => 'Replaced alt text',
                'sort_order' => 0,
                'is_public' => true,
            ])
            ->assertRedirect(route('admin.gallery-albums.photos.index', $this->album));

        $photo->refresh();
        $this->assertNotEquals($oldPath, $photo->image_path);
        $this->assertFalse(Storage::disk('public')->exists($oldPath));
        $this->assertFalse(Storage::disk('public')->exists($oldThumb));
        $this->assertTrue(Storage::disk('public')->exists($photo->image_path));
    }

    public function test_delete_removes_all_files(): void
    {
        $file = ImageFixture::jpeg();
        $this->actingAs($this->admin)
            ->post(route('admin.gallery-albums.photos.store', $this->album), [
                'image' => $file,
                'alt_text' => 'To be deleted',
                'sort_order' => 0,
            ]);

        $photo = GalleryPhoto::first();
        $imagePath = $photo->image_path;
        $thumbPath = $photo->thumbnail_path;

        $this->assertTrue(Storage::disk('public')->exists($imagePath));
        $this->assertTrue(Storage::disk('public')->exists($thumbPath));

        $this->actingAs($this->admin)
            ->delete(route('admin.gallery-albums.photos.destroy', [$this->album, $photo]))
            ->assertRedirect(route('admin.gallery-albums.photos.index', $this->album));

        $this->assertDatabaseMissing('gallery_photos', ['id' => $photo->id]);
        $this->assertFalse(Storage::disk('public')->exists($imagePath));
        $this->assertFalse(Storage::disk('public')->exists($thumbPath));
    }

    public function test_only_one_cover_per_album(): void
    {
        $file1 = ImageFixture::jpeg();
        $this->actingAs($this->admin)
            ->post(route('admin.gallery-albums.photos.store', $this->album), [
                'image' => $file1,
                'alt_text' => 'Cover photo 1',
                'is_cover' => true,
                'sort_order' => 0,
            ]);

        $file2 = ImageFixture::jpeg();
        $this->actingAs($this->admin)
            ->post(route('admin.gallery-albums.photos.store', $this->album), [
                'image' => $file2,
                'alt_text' => 'Cover photo 2',
                'is_cover' => true,
                'sort_order' => 1,
            ]);

        $covers = GalleryPhoto::where('gallery_album_id', $this->album->id)
            ->where('is_cover', true)
            ->count();
        $this->assertEquals(1, $covers);
    }

    public function test_cross_album_photo_access_returns_404(): void
    {
        $otherAlbum = GalleryAlbum::create([
            'title' => 'Other Album',
            'slug' => 'other-album',
            'status' => GalleryAlbumStatus::Draft,
        ]);

        $photo = GalleryPhoto::create([
            'gallery_album_id' => $this->album->id,
            'alt_text' => 'Test',
            'image_disk' => 'public',
            'image_path' => 'media/gallery/photos/test.webp',
            'thumbnail_path' => 'media/gallery/photos/thumbnails/test.webp',
            'width' => 800,
            'height' => 600,
            'file_size' => 50000,
            'sort_order' => 0,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.gallery-albums.photos.edit', [$otherAlbum, $photo]))
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->put(route('admin.gallery-albums.photos.update', [$otherAlbum, $photo]), [
                'alt_text' => 'Hacked',
                'sort_order' => 0,
                'is_public' => true,
            ])
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->delete(route('admin.gallery-albums.photos.destroy', [$otherAlbum, $photo]))
            ->assertNotFound();
    }

    public function test_private_photo_not_shown_in_public_gallery(): void
    {
        $publicPhoto = GalleryPhoto::create([
            'gallery_album_id' => $this->album->id,
            'alt_text' => 'Public photo',
            'image_disk' => 'public',
            'image_path' => 'media/gallery/photos/public.webp',
            'thumbnail_path' => 'media/gallery/photos/thumbnails/public.webp',
            'width' => 800,
            'height' => 600,
            'file_size' => 50000,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        GalleryPhoto::create([
            'gallery_album_id' => $this->album->id,
            'alt_text' => 'Private photo',
            'image_disk' => 'public',
            'image_path' => 'media/gallery/photos/private.webp',
            'thumbnail_path' => 'media/gallery/photos/thumbnails/private.webp',
            'width' => 800,
            'height' => 600,
            'file_size' => 50000,
            'is_public' => false,
            'sort_order' => 1,
        ]);

        $response = $this->get(route('photo-gallery.show', $this->album));
        $response->assertOk();
        $response->assertSee('Public photo');
        $response->assertDontSee('Private photo');
    }

    public function test_public_gallery_uses_alt_text(): void
    {
        $photo = GalleryPhoto::create([
            'gallery_album_id' => $this->album->id,
            'alt_text' => 'Siswa sedang praktik komputer',
            'image_disk' => 'public',
            'image_path' => 'media/gallery/photos/alt.webp',
            'thumbnail_path' => 'media/gallery/photos/thumbnails/alt.webp',
            'width' => 800,
            'height' => 600,
            'file_size' => 50000,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $response = $this->get(route('photo-gallery.show', $this->album));
        $response->assertOk();
        $response->assertSee($photo->alt_text, false);
    }

    public function test_xss_caption_is_escaped(): void
    {
        $photo = GalleryPhoto::create([
            'gallery_album_id' => $this->album->id,
            'alt_text' => 'Safe alt text',
            'caption' => '<script>alert("xss")</script>',
            'image_disk' => 'public',
            'image_path' => 'media/gallery/photos/xss.webp',
            'thumbnail_path' => 'media/gallery/photos/thumbnails/xss.webp',
            'width' => 800,
            'height' => 600,
            'file_size' => 50000,
            'is_public' => true,
            'sort_order' => 0,
        ]);

        $response = $this->get(route('photo-gallery.show', $this->album));
        $response->assertOk();
        // The caption HTML should be escaped — raw tags should not appear verbatim
        // We check the escaped form is present and the unescaped form is absent
        $this->assertStringContainsString('&lt;script&gt;', $response->content());
        $this->assertStringNotContainsString('<script>alert("xss")</script>', $response->content());
    }

    public function test_public_photo_gallery_pagination_works(): void
    {
        // Create 25 photos
        for ($i = 0; $i < 25; $i++) {
            GalleryPhoto::create([
                'gallery_album_id' => $this->album->id,
                'alt_text' => "Photo {$i}",
                'image_disk' => 'public',
                'image_path' => "media/gallery/photos/{$i}.webp",
                'thumbnail_path' => "media/gallery/photos/thumbnails/{$i}.webp",
                'width' => 800,
                'height' => 600,
                'file_size' => 50000,
                'is_public' => true,
                'sort_order' => $i,
            ]);
        }

        $response = $this->get(route('photo-gallery.show', $this->album));
        $response->assertOk();
        // Default pagination is 20 per page
        $response->assertSee('Photo 0');
        $response->assertDontSee('Photo 22');
    }

    public function test_draft_album_returns_404_for_public_show(): void
    {
        $draftAlbum = GalleryAlbum::create([
            'title' => 'Draft',
            'slug' => 'draft-album',
            'status' => GalleryAlbumStatus::Draft,
        ]);

        $this->get(route('photo-gallery.show', $draftAlbum))
            ->assertNotFound();
    }

    public function test_internal_image_path_is_not_leaked(): void
    {
        $photo = GalleryPhoto::create([
            'gallery_album_id' => $this->album->id,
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

        $response = $this->get(route('photo-gallery.show', $this->album));
        $response->assertOk();
        // The storage URL will contain the path as part of the public URL (expected)
        // But we verify the internal filesystem path is not exposed
        $this->assertStringNotContainsString('/var/www/html/storage', $response->content());
        $this->assertStringNotContainsString('storage/app/public', $response->content());
    }

    public function test_no_admin_show_route_for_photos(): void
    {
        $photo = GalleryPhoto::create([
            'gallery_album_id' => $this->album->id,
            'alt_text' => 'Test',
            'image_disk' => 'public',
            'image_path' => 'media/gallery/photos/test.webp',
            'thumbnail_path' => 'media/gallery/photos/thumbnails/test.webp',
            'width' => 800,
            'height' => 600,
            'file_size' => 50000,
            'sort_order' => 0,
        ]);

        $this->actingAs($this->admin)
            ->get("/admin/gallery-albums/{$this->album->id}/photos/{$photo->id}")
            ->assertStatus(405);
    }
}
