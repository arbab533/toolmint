<?php
declare(strict_types=1);

define('ROOT_PATH', __DIR__);
define('SITE_NAME', 'ToolMint');
define('SITE_TAGLINE', 'Free Online Tools for Images, PDFs, SEO, Text & Calculators');
define('SITE_EMAIL', 'hello@toolmint.local');

define('DB_HOST', 'localhost');
define('DB_NAME', 'toolmint');
define('DB_USER', 'root');
define('DB_PASS', '');

define('ADMIN_DEFAULT_USER', 'admin');
define('ADMIN_DEFAULT_PASS', 'Admin@123');

define('MAX_UPLOAD_BYTES', 20 * 1024 * 1024);
define('UPLOAD_DIR', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tmp');

if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

$docRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ROOT_PATH));
$rootPath = str_replace('\\', '/', ROOT_PATH);
$basePath = '';
if ($docRoot && str_starts_with($rootPath, $docRoot)) {
    $basePath = substr($rootPath, strlen($docRoot));
}
if ($basePath === false || $basePath === '') {
    $basePath = '/' . trim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if (str_ends_with($basePath, '/api')) {
        $basePath = substr($basePath, 0, -4);
    }
}
$basePath = '/' . trim($basePath, '/');
if ($basePath === '/') {
    $basePath = '';
}

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);
$protocol = $https ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

define('BASE_PATH', $basePath);
define('SITE_URL', $protocol . '://' . $host . $basePath);

date_default_timezone_set('UTC');
