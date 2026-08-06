<?php

$f = '/var/www/html/tests/Fixtures/exif-oriented-6.jpg';
$d = file_get_contents($f);
echo 'Size: '.strlen($d).PHP_EOL;
echo 'SOI: '.bin2hex($d[0]).bin2hex($d[1]).PHP_EOL;
echo 'Byte 2-3: '.bin2hex($d[2]).bin2hex($d[3]).PHP_EOL;
if ($d[2] === "\xFF" && $d[3] === "\xE1") {
    $len = unpack('v', $d[4].$d[5])[1];
    echo 'APP1 length: '.$len.PHP_EOL;
    echo 'Exif header: '.bin2hex($d[6]).bin2hex($d[7]).bin2hex($d[8]).bin2hex($d[9]).bin2hex($d[10]).bin2hex($d[11]).PHP_EOL;
}
// Try to read with GD
$im = @imagecreatefromjpeg($f);
if ($im) {
    echo 'GD can read: YES, '.imagesx($im).'x'.imagesy($im).PHP_EOL;
    imagedestroy($im);
} else {
    echo 'GD can read: NO'.PHP_EOL;
}
