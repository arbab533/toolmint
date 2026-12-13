<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$code = (string) ($_GET['code'] ?? '');
if (!preg_match('/^[A-Za-z0-9]{4,12}$/', $code)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$pdo = db();
$url = null;
if ($pdo) {
    $stmt = $pdo->prepare('SELECT url FROM short_links WHERE code = ?');
    $stmt->execute([$code]);
    $row = $stmt->fetch();
    $url = $row['url'] ?? null;
}

if (!$url || !preg_match('#^https?://#i', $url)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

header('Location: ' . $url, true, 302);
exit;
