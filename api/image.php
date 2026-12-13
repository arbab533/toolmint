<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

clean_tmp();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'POST required'], 405);
}

if (!extension_loaded('gd')) {
    json_response(['error' => 'PHP GD is not enabled. Uncomment extension=gd in php.ini and restart Apache.'], 500);
}

$action = (string) ($_POST['action'] ?? '');
if (empty($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
    json_response(['error' => 'Please choose an image file.'], 400);
}

$file = $_FILES['file'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    json_response(['error' => 'Upload failed. Try a smaller image.'], 400);
}
if ($file['size'] > MAX_UPLOAD_BYTES) {
    json_response(['error' => 'File is larger than 20 MB.'], 400);
}

$tmp = $file['tmp_name'];
$mime = detect_image_mime($tmp);
if (!$mime) {
    json_response(['error' => 'Use a JPG, PNG, WebP, or GIF image.'], 400);
}

$im = load_image($tmp, $mime);
if (!$im) {
    json_response(['error' => 'Could not read that image.'], 400);
}

$origW = imagesx($im);
$origH = imagesy($im);
$quality = (int) ($_POST['quality'] ?? 80);
$quality = max(10, min(95, $quality));

$outMime = $mime;
$ext = match ($mime) {
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'image/gif' => 'gif',
    default => 'jpg',
};

if ($action === 'compress') {
    if ($mime === 'image/png') {
        imagealphablending($im, false);
        imagesavealpha($im, true);
    }
} elseif ($action === 'resize') {
    $lock = !empty($_POST['lock']);
    $w = (int) ($_POST['width'] ?? 0);
    $h = (int) ($_POST['height'] ?? 0);
    if ($w < 1 && $h < 1) {
        imagedestroy($im);
        json_response(['error' => 'Enter a width, a height, or both.'], 400);
    }
    if ($lock || $w < 1 || $h < 1) {
        $ratio = $origW / max(1, $origH);
        if ($w < 1) {
            $w = (int) round($h * $ratio);
        } elseif ($h < 1) {
            $h = (int) round($w / $ratio);
        }
    }
    $w = max(1, min(8000, $w));
    $h = max(1, min(8000, $h));
    $out = imagecreatetruecolor($w, $h);
    if ($mime === 'image/png' || $mime === 'image/webp' || $mime === 'image/gif') {
        imagealphablending($out, false);
        imagesavealpha($out, true);
        $transparent = imagecolorallocatealpha($out, 0, 0, 0, 127);
        imagefilledrectangle($out, 0, 0, $w, $h, $transparent);
        imagealphablending($out, true);
    }
    imagecopyresampled($out, $im, 0, 0, 0, 0, $w, $h, $origW, $origH);
    imagedestroy($im);
    $im = $out;
} elseif ($action === 'jpg-to-png') {
    if ($mime !== 'image/jpeg') {
        imagedestroy($im);
        json_response(['error' => 'Upload a JPG / JPEG file.'], 400);
    }
    $outMime = 'image/png';
    $ext = 'png';
} elseif ($action === 'png-to-jpg') {
    if ($mime !== 'image/png' && $mime !== 'image/webp' && $mime !== 'image/gif') {
        imagedestroy($im);
        json_response(['error' => 'Upload a PNG image (WebP/GIF also work).'], 400);
    }
    $flat = flatten_background($im);
    imagedestroy($im);
    $im = $flat;
    $outMime = 'image/jpeg';
    $ext = 'jpg';
} else {
    imagedestroy($im);
    json_response(['error' => 'Unknown image action.'], 400);
}

$dest = unique_tmp($ext);
$outW = imagesx($im);
$outH = imagesy($im);
if ($outMime === 'image/png') {
    imagealphablending($im, false);
    imagesavealpha($im, true);
}
if (!save_image($im, $dest, $outMime, $quality)) {
    imagedestroy($im);
    json_response(['error' => 'Could not save the converted image. Enable GD WebP if you used WebP.'], 500);
}
imagedestroy($im);

$slug = match ($action) {
    'compress' => 'image-compressor',
    'resize' => 'image-resizer',
    'jpg-to-png' => 'jpg-to-png',
    'png-to-jpg' => 'png-to-jpg',
    default => 'image-compressor',
};
bump_stat($slug, 'uses');

$download = preg_replace('/\.[a-z0-9]+$/i', '', (string) $file['name']);
$download = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $download) ?: 'image';
$filename = $download . '-' . $action . '.' . $ext;

header('Content-Type: ' . $outMime);
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($dest));
header('X-Original-Size: ' . (int) $file['size']);
header('X-New-Size: ' . filesize($dest));
header('X-Width: ' . $outW);
header('X-Height: ' . $outH);
header('Access-Control-Expose-Headers: Content-Disposition, X-Original-Size, X-New-Size, X-Width, X-Height');
readfile($dest);
@unlink($dest);
exit;
