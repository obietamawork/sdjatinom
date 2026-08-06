<?php

namespace Tests\Feature\Media;

use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class ImageUploadFieldComponentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('media.allowed_extensions', ['jpeg', 'jpg', 'png', 'webp']);
        Config::set('media.max_upload_kb', 2048);
        Config::set('media.max_width', 2000);
        Config::set('media.max_height', 2000);
        Config::set('media.max_input_width', 5000);
        Config::set('media.max_input_height', 5000);
        Config::set('media.minimum_width', 640);
        Config::set('media.minimum_height', 360);
        Config::set('media.thumbnail_width', 480);
        Config::set('media.thumbnail_height', 320);
        Config::set('media.thumbnail_ratio', '3:2');
    }

    public function test_component_renders_label(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" />'
        );

        $view->assertSee('Foto');
    }

    public function test_component_renders_accepted_formats(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" />'
        );

        $view->assertSee('Format');
        $view->assertSee('JPG');
        $view->assertSee('PNG');
        $view->assertSee('WebP');
    }

    public function test_component_renders_ideal_dimensions(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" />'
        );

        $view->assertSee('Dimensi ideal');
        $view->assertSee('2000×2000');
    }

    public function test_component_renders_ideal_ratio(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" idealRatio="16:9" />'
        );

        $view->assertSee('rasio');
        $view->assertSee('16:9');
    }

    public function test_component_renders_minimum_dimensions(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" />'
        );

        $view->assertSee('Dimensi minimum');
        $view->assertSee('640×360');
    }

    public function test_component_renders_maximum_size(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" />'
        );

        $view->assertSee('Ukuran maksimum');
        $view->assertSee('2 MB');
    }

    public function test_component_renders_maximum_input_dimensions(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" />'
        );

        $view->assertSee('Dimensi input maksimum');
        $view->assertSee('5000x5000');
    }

    public function test_component_renders_webp_conversion_notice(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" />'
        );

        $view->assertSee('WebP');
        $view->assertSee('dikonversi');
    }

    public function test_component_renders_thumbnail_notice(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" />'
        );

        $view->assertSee('thumbnail');
        $view->assertSee('terpotong');
    }

    public function test_component_renders_error_state(): void
    {
        $view = $this->withViewErrors(['photo' => 'Gambar tidak valid.'])
            ->blade('<x-admin.image-upload-field name="photo" label="Foto" />');

        $view->assertSee('Gambar tidak valid.');
    }

    public function test_component_has_correct_accept_attribute(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" />'
        );

        $view->assertSee('.jpg', false);
        $view->assertSee('.jpeg', false);
        $view->assertSee('.png', false);
        $view->assertSee('.webp', false);
        $view->assertSee('image/jpeg', false);
        $view->assertSee('image/png', false);
        $view->assertSee('image/webp', false);
    }

    public function test_component_renders_existing_image_preview(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" existingImageUrl="/storage/media/test.jpg" />'
        );

        $view->assertSee('Pratinjau gambar saat ini');
        $view->assertSee('/storage/media/test.jpg');
    }

    public function test_component_does_not_contain_raw_html_from_help_text(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" helpText="<script>alert(1)</script>" />'
        );

        $view->assertSee('&lt;script&gt;', false);
    }

    public function test_component_required_state_is_accessible(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" required />'
        );

        $view->assertSee('wajib');
        $view->assertSee('*');
    }

    public function test_component_required_attribute_on_input(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" required />'
        );

        $view->assertSee('required', false);
    }

    public function test_component_displays_convertion_notice_when_enabled(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" conversionNotice />'
        );

        $view->assertSee('dioptimalkan');
    }

    public function test_component_hides_thumbnail_notice_when_disabled(): void
    {
        $view = $this->blade(
            '<x-admin.image-upload-field name="photo" label="Foto" :thumbnailNotice="false" />'
        );

        $view->assertDontSee('terpotong');
    }
}
