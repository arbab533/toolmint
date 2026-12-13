<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$cache = ROOT_PATH . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'og.png';
if (is_file($cache) && filesize($cache) > 1000) {
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=86400');
    readfile($cache);
    exit;
}

if (!extension_loaded('gd')) {
    header('HTTP/1.1 404 Not Found');
    exit;
}

$w = 1200;
$h = 630;
$im = imagecreatetruecolor($w, $h);
$bg = imagecolorallocate($im, 243, 239, 230);
$accent = imagecolorallocate($im, 11, 110, 79);
$ink = imagecolorallocate($im, 28, 25, 21);
$muted = imagecolorallocate($im, 95, 87, 76);
imagefilledrectangle($im, 0, 0, $w, $h, $bg);
imagefilledrectangle($im, 0, 0, 18, $h, $accent);
imagefilledrectangle($im, 72, 210, 168, 306, $accent);

$font = 'C:\\Windows\\Fonts\\arialbd.ttf';
$fontReg = 'C:\\Windows\\Fonts\\arial.ttf';
if (!is_file($font)) {
    $font = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
    $fontReg = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
}

if (is_file($font) && function_exists('imagettftext')) {
    imagettftext($im, 28, 0, 88, 268, imagecolorallocate($im, 255, 255, 255), $font, 'tm');
    imagettftext($im, 64, 0, 200, 280, $ink, $font, SITE_NAME);
    imagettftext($im, 28, 0, 200, 350, $muted, $fontReg, 'Free online tools · no signup');
} else {
    imagestring($im, 5, 200, 250, SITE_NAME, $ink);
    imagestring($im, 3, 200, 290, 'Free online tools', $muted);
}

if (!is_dir(dirname($cache))) {
    mkdir(dirname($cache), 0755, true);
}
@imagepng($im, $cache, 7);
header('Content-Type: image/png');
header('Cache-Control: public, max-age=86400');
imagepng($im, null, 7);
imagedestroy($im);
