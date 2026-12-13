<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'POST required'], 405);
}

$pdo = db();
if (!$pdo) {
    json_response(['error' => 'MySQL is not running. Start MySQL in XAMPP to save short links.'], 503);
}

$url = trim((string) ($_POST['url'] ?? ''));
if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) {
    json_response(['error' => 'Enter a valid http or https URL.'], 400);
}
if (strlen($url) > 2000) {
    json_response(['error' => 'URL is too long.'], 400);
}

$chars = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$code = '';
for ($attempt = 0; $attempt < 8; $attempt++) {
    $code = '';
    $bytes = random_bytes(7);
    for ($i = 0; $i < 7; $i++) {
        $code .= $chars[ord($bytes[$i]) % strlen($chars)];
    }
    $exists = $pdo->prepare('SELECT 1 FROM short_links WHERE code = ?');
    $exists->execute([$code]);
    if (!$exists->fetch()) {
        break;
    }
}

$pdo->prepare('INSERT INTO short_links (code, url) VALUES (?, ?)')->execute([$code, $url]);
json_response(['short' => url('s/' . $code), 'code' => $code]);
