<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'POST required'], 405);
}

$slug = strtolower((string) ($_POST['slug'] ?? ''));
if (!get_tool($slug)) {
    json_response(['error' => 'Unknown tool'], 400);
}
bump_stat($slug, 'uses');
json_response(['ok' => true]);
