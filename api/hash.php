<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'POST required'], 405);
}

$text = (string) ($_POST['text'] ?? '');
$algo = strtolower((string) ($_POST['algo'] ?? 'md5'));
$allowed = ['md5' => 'md5', 'sha1' => 'sha1'];
if (!isset($allowed[$algo])) {
    json_response(['error' => 'Unsupported algorithm'], 400);
}
if (strlen($text) > 200000) {
    json_response(['error' => 'Text is too long.'], 400);
}

json_response(['hash' => hash($allowed[$algo], $text)]);
