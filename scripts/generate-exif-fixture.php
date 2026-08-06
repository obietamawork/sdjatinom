<?php

/**
 * Generate a JPEG test fixture with EXIF orientation tag 6 (rotate 90° CW).
 *
 * The output image has a distinctive directional pattern:
 * - Left half: red
 * - Right half: green
 * - Top center: blue triangle pointing up with "TOP" text
 *
 * After proper auto-orientation (rotation 90° CW to correct orientation 6),
 * the blue triangle should be on the RIGHT side of the image,
 * and the image should be 640px wide × 800px tall.
 */
$width = 800;
$height = 640;

$im = imagecreatetruecolor($width, $height);

$red = imagecolorallocate($im, 255, 0, 0);
$green = imagecolorallocate($im, 0, 200, 0);
$blue = imagecolorallocate($im, 0, 0, 255);
$white = imagecolorallocate($im, 255, 255, 255);

// Left half red, right half green
imagefilledrectangle($im, 0, 0, 399, 639, $red);
imagefilledrectangle($im, 400, 0, 799, 639, $green);

// Blue triangle pointing UP (at the top edge)
$points = [380, 20, 400, 80, 420, 20];
imagefilledpolygon($im, $points, $blue);

// White text "TOP"
imagestring($im, 5, 385, 25, 'TOP', $white);

$tmpFile = tempnam(sys_get_temp_dir(), 'exif_').'.jpg';
imagejpeg($im, $tmpFile, 90);
imagedestroy($im);

// Read the original JPEG binary data
$data = file_get_contents($tmpFile);

// Build EXIF APP1 segment with orientation = 6
// TIFF header (little-endian)
$tiff = '';
$tiff .= 'II';                          // Little-endian byte order
$tiff .= pack('v', 0x002A);            // TIFF magic number
$tiff .= pack('V', 8);                 // Offset to IFD0 = 8 bytes

// IFD0: 1 entry — Orientation tag
$ifd = '';
$ifd .= pack('v', 1);                  // Number of directory entries
$ifd .= pack('v', 0x0112);             // Tag: Orientation
$ifd .= pack('v', 3);                  // Type: SHORT
$ifd .= pack('V', 1);                  // Count: 1
$ifd .= pack('v', 6);                  // Value: 6 (rotate 90 CW)
$ifd .= pack('v', 0);                  // Padding
$ifd .= pack('V', 0);                  // Next IFD offset: none

// APP1 marker + length
$exifHeader = "Exif\0\0";
$app1Data = $exifHeader.$tiff.$ifd;
$app1Len = strlen($app1Data) + 2;      // +2 for the length field itself
$app1 = "\xFF\xE1".pack('n', $app1Len).$app1Data;

// Find SOI marker (FF D8) and insert APP1 right after it
$pos = strpos($data, "\xFF\xD8");
if ($pos !== false) {
    $newData = substr($data, 0, 2).$app1.substr($data, 2);
} else {
    $newData = "\xFF\xD8".$app1.$data;
}

file_put_contents($tmpFile, $newData);

// Verify EXIF was written by checking binary content
// Look for the orientation tag (0x0112) followed by value 6
$content = file_get_contents($tmpFile);
$orientationTag = pack('v', 0x0112);
$orientValue = pack('v', 6);
$pos = strpos($content, $orientationTag);
if ($pos !== false) {
    echo "Orientation tag found at position: $pos\n";
    // Check if value 6 appears after the tag
    $valuePos = strpos($content, $orientValue, $pos);
    if ($valuePos !== false && $valuePos < $pos + 20) {
        echo "Orientation value: 6 (rotate 90 CW) — VERIFIED\n";
    } else {
        echo "WARNING: Could not verify orientation value 6\n";
    }
} else {
    echo "WARNING: Orientation tag not found\n";
}
echo 'File size: '.strlen($content)." bytes\n";

$dest = __DIR__.'/../tests/Fixtures/exif-oriented-6.jpg';
copy($tmpFile, $dest);
echo 'Copied to: '.realpath($dest)."\n";
echo 'Dest size: '.filesize($dest)." bytes\n";
