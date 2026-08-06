<?php

namespace Tests\Feature\Media;

use App\Rules\ValidImageAltText;
use Tests\TestCase;

class ValidImageAltTextTest extends TestCase
{
    private ValidImageAltText $rule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rule = new ValidImageAltText;
    }

    /**
     * Assert that the rule passes for the given value.
     */
    private function assertPasses($value): void
    {
        $failed = false;
        $message = '';

        $this->rule->validate('alt_text', $value, function (string $msg) use (&$failed, &$message) {
            $failed = true;
            $message = $msg;
        });

        $this->assertFalse($failed, 'Rule should pass for value: '.var_export($value, true)." (message: {$message})");
    }

    /**
     * Assert that the rule fails for the given value.
     */
    private function assertFails($value): void
    {
        $failed = false;

        $this->rule->validate('alt_text', $value, function (string $msg) use (&$failed) {
            $failed = true;
        });

        $this->assertTrue($failed, 'Rule should fail for value: '.var_export($value, true));
    }

    // ================================================================
    // Valid Input
    // ================================================================

    public function test_descriptive_alt_text_is_accepted(): void
    {
        $this->assertPasses('Siswa kelas enam mengikuti upacara di halaman sekolah');
    }

    public function test_simple_descriptive_text_is_accepted(): void
    {
        $this->assertPasses('Gedung sekolah dari depan');
    }

    public function test_unicode_indonesian_text_is_accepted(): void
    {
        $this->assertPasses('Siswi kelas 1 sedang belajar membaca di perpustakaan');
    }

    public function test_text_with_numbers_is_accepted(): void
    {
        $this->assertPasses('Lomba 17 Agustus 2024 di halaman sekolah');
    }

    // ================================================================
    // Invalid: Blank
    // ================================================================

    public function test_blank_string_is_rejected(): void
    {
        $this->assertFails('');
    }

    public function test_whitespace_only_is_rejected(): void
    {
        $this->assertFails('   ');
    }

    // ================================================================
    // Invalid: Too Long
    // ================================================================

    public function test_alt_text_longer_than_160_characters_is_rejected(): void
    {
        $text = str_repeat('a', 161);
        $this->assertFails($text);
    }

    // ================================================================
    // Invalid: Filename
    // ================================================================

    public function test_filename_with_jpg_extension_is_rejected(): void
    {
        $this->assertFails('IMG_1024.jpg');
    }

    public function test_filename_with_png_extension_is_rejected(): void
    {
        $this->assertFails('photo.png');
    }

    public function test_filename_with_webp_extension_is_rejected(): void
    {
        $this->assertFails('image.webp');
    }

    public function test_filename_with_jpeg_extension_is_rejected(): void
    {
        $this->assertFails('photo_2024.jpeg');
    }

    // ================================================================
    // Invalid: URL
    // ================================================================

    public function test_http_url_is_rejected(): void
    {
        $this->assertFails('https://example.com/image.jpg');
    }

    public function test_https_url_is_rejected(): void
    {
        $this->assertFails('https://example.com/image.jpg');
    }

    // ================================================================
    // Invalid: HTML
    // ================================================================

    public function test_html_tags_are_rejected(): void
    {
        $this->assertFails('<script>alert(1)</script>');
    }

    public function test_basic_html_is_rejected(): void
    {
        $this->assertFails('Gambar <b>keren</b>');
    }

    // ================================================================
    // Invalid: Generic Words
    // ================================================================

    public function test_generic_word_gambar_is_rejected(): void
    {
        $this->assertFails('gambar');
    }

    public function test_generic_word_foto_is_rejected(): void
    {
        $this->assertFails('foto');
    }

    public function test_generic_word_image_is_rejected(): void
    {
        $this->assertFails('image');
    }

    public function test_generic_word_photo_is_rejected(): void
    {
        $this->assertFails('photo');
    }

    // ================================================================
    // Normalize
    // ================================================================

    public function test_normalize_trims_whitespace(): void
    {
        $this->assertEquals('Gedung sekolah', ValidImageAltText::normalize('  Gedung sekolah  '));
    }

    public function test_normalize_collapses_whitespace(): void
    {
        $this->assertEquals('Gedung sekolah', ValidImageAltText::normalize('Gedung   sekolah'));
    }

    public function test_normalize_returns_null_for_empty_input(): void
    {
        $this->assertNull(ValidImageAltText::normalize(''));
        $this->assertNull(ValidImageAltText::normalize('  '));
    }

    public function test_normalize_returns_null_for_null_input(): void
    {
        $this->assertNull(ValidImageAltText::normalize(null));
    }

    // ================================================================
    // Invalid: Non-string
    // ================================================================

    public function test_non_string_value_is_rejected(): void
    {
        $this->assertFails(123);
    }

    public function test_null_value_is_rejected(): void
    {
        $this->assertFails(null);
    }
}
