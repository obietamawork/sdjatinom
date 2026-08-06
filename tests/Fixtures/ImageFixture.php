<?php

namespace Tests\Fixtures;

use Illuminate\Http\UploadedFile;

class ImageFixture
{
    /**
     * Create a valid JPEG test image as an UploadedFile.
     */
    public static function jpeg(int $width = 800, int $height = 600): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($image, 200, 100, 50);
        imagefill($image, 0, 0, $bg);
        $textColor = imagecolorallocate($image, 255, 255, 255);
        imagestring($image, 5, 10, $height / 2 - 5, 'Test JPEG', $textColor);

        $path = tempnam(sys_get_temp_dir(), 'test_jpeg_').'.jpg';
        imagejpeg($image, $path, 85);
        imagedestroy($image);

        return new UploadedFile($path, 'test.jpg', 'image/jpeg', null, true);
    }

    /**
     * Create a valid PNG test image as an UploadedFile.
     */
    public static function png(int $width = 800, int $height = 600): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($image, 50, 100, 200);
        imagefill($image, 0, 0, $bg);
        $textColor = imagecolorallocate($image, 255, 255, 255);
        imagestring($image, 5, 10, $height / 2 - 5, 'Test PNG', $textColor);

        $path = tempnam(sys_get_temp_dir(), 'test_png_').'.png';
        imagepng($image, $path, 6);
        imagedestroy($image);

        return new UploadedFile($path, 'test.png', 'image/png', null, true);
    }

    /**
     * Create a valid WebP test image as an UploadedFile.
     */
    public static function webp(int $width = 800, int $height = 600): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($image, 100, 200, 50);
        imagefill($image, 0, 0, $bg);
        $textColor = imagecolorallocate($image, 255, 255, 255);
        imagestring($image, 5, 10, $height / 2 - 5, 'Test WebP', $textColor);

        $path = tempnam(sys_get_temp_dir(), 'test_webp_').'.webp';
        imagewebp($image, $path, 85);
        imagedestroy($image);

        return new UploadedFile($path, 'test.webp', 'image/webp', null, true);
    }

    /**
     * Create a fake file that pretends to be a JPG but is not an image.
     */
    public static function fakeJpg(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'fake_jpg_').'.jpg';
        file_put_contents($path, 'this is not an image file');

        return new UploadedFile($path, 'fake.jpg', 'image/jpeg', null, true);
    }

    /**
     * Create a small SVG file.
     */
    public static function svg(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'test_svg_').'.svg';
        file_put_contents($path, '<svg xmlns="http://www.w3.org/2000/svg"><rect width="100" height="100"/></svg>');

        return new UploadedFile($path, 'test.svg', 'image/svg+xml', null, true);
    }

    /**
     * Create a small animated GIF.
     */
    public static function gif(): UploadedFile
    {
        $image = imagecreatetruecolor(100, 100);
        $bg = imagecolorallocate($image, 255, 0, 0);
        imagefill($image, 0, 0, $bg);

        $path = tempnam(sys_get_temp_dir(), 'test_gif_').'.gif';
        imagegif($image, $path);
        imagedestroy($image);

        return new UploadedFile($path, 'test.gif', 'image/gif', null, true);
    }

    /**
     * Create an UploadedFile from the EXIF-oriented fixture.
     *
     * The fixture file (exif-oriented-6.jpg) has EXIF orientation tag 6
     * (rotate 90° clockwise). The image is 800×640 px in its natural
     * orientation but should be 640×800 px after auto-orientation.
     */
    public static function exifOriented6(): UploadedFile
    {
        $fixturePath = __DIR__.'/exif-oriented-6.jpg';

        return new UploadedFile(
            $fixturePath,
            'exif-oriented-6.jpg',
            'image/jpeg',
            null,
            true
        );
    }
}
