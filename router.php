<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$slug = strtolower(trim((string) ($_GET['slug'] ?? '')));
if ($slug === '' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

if (get_tool($slug)) {
    $_GET['slug'] = $slug;
    require __DIR__ . '/tool.php';
    exit;
}

if (get_category_page($slug)) {
    $_GET['slug'] = $slug;
    require __DIR__ . '/category.php';
    exit;
}

if (cms_public_page($slug)) {
    $_GET['p'] = $slug;
    require __DIR__ . '/page.php';
    exit;
}

http_response_code(404);
require __DIR__ . '/404.php';
