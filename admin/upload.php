<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'POST required'], 405);
}

$file = $_FILES['file'] ?? $_FILES['og_file'] ?? null;
if (!is_array($file)) {
    json_response(['error' => 'Choose an image.'], 400);
}

$result = cms_save_media_upload($file);
if (!empty($result['error'])) {
    json_response(['error' => $result['error']], 400);
}

json_response(['location' => $result['url'], 'url' => $result['url']]);
