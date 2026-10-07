<?php

namespace Tests\Feature;

use App\Models\HeroSlide;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\ImageFixture;
use Tests\TestCase;

class HeroSlideTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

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
    }

    public function test_admin_can_create_hero_slide_with_processed_image(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.hero-slides.store'), [
                'title' => 'Sorotan Beranda',
                'subtitle' => 'Kegiatan unggulan sekolah.',
                'image' => ImageFixture::jpeg(1280, 720),
                'image_alt_text' => 'Siswa mengikuti kegiatan sekolah di halaman',
                'is_active' => true,
                'sort_order' => 0,
            ])
            ->assertSessionHas('success')
            ->assertRedirect(route('admin.hero-slides.index'));

        $slide = HeroSlide::first();

        $this->assertNotNull($slide);
        $this->assertStringContainsString('media/hero-slides/', $slide->image_path);
        Storage::disk('public')->assertExists($slide->image_path);
        Storage::disk('public')->assertExists($slide->thumbnail_path);
    }

    public function test_oversized_hero_slide_image_returns_validation_error(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.hero-slides.store'), [
                'title' => 'Sorotan Beranda',
                'image' => UploadedFile::fake()->image('hero.jpg', 1280, 720)->size(10241),
                'image_alt_text' => 'Siswa mengikuti kegiatan sekolah di halaman',
                'is_active' => true,
                'sort_order' => 0,
            ])
            ->assertSessionHasErrors('image');

        $this->assertDatabaseCount('hero_slides', 0);
    }

    public function test_hero_slide_image_with_excessive_dimensions_redirects_with_error(): void
    {
        config([
            'media.max_input_width' => 700,
            'media.max_input_height' => 700,
            'media.max_input_pixels' => 490000,
        ]);

        $this->actingAs($this->admin)
            ->from(route('admin.hero-slides.create'))
            ->post(route('admin.hero-slides.store'), [
                'title' => 'Sorotan Beranda',
                'subtitle' => 'Kegiatan unggulan sekolah.',
                'image' => ImageFixture::jpeg(1280, 720),
                'image_alt_text' => 'Siswa mengikuti kegiatan sekolah di halaman',
                'is_active' => true,
                'sort_order' => 0,
            ])
            ->assertRedirect(route('admin.hero-slides.create'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('hero_slides', 0);
    }
}
