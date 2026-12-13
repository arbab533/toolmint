<?php
declare(strict_types=1);

define('ROOT_PATH', __DIR__);
define('SITE_NAME', 'ToolMint');
define('SITE_TAGLINE', 'Free Online Tools for Images, PDFs, SEO, Text & Calculators');
// Local secrets (gitignored). Copy config.local.example.php -> config.local.php
$localConfig = __DIR__ . DIRECTORY_SEPARATOR . 'config.local.php';
$local = is_file($localConfig) ? (array) require $localConfig : [];

function tm_env(string $key, array $local, ?string $default = null): ?string
{
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return $value;
    }
    if (array_key_exists($key, $local)) {
        return (string) $local[$key];
    }
    return $default;
}

define('SITE_EMAIL', tm_env('SITE_EMAIL', $local, 'hello@toolmint.local'));

define('DB_HOST', tm_env('DB_HOST', $local, 'localhost'));
define('DB_NAME', tm_env('DB_NAME', $local, 'toolmint'));
define('DB_USER', tm_env('DB_USER', $local, 'root'));
define('DB_PASS', tm_env('DB_PASS', $local, ''));

define('ADMIN_DEFAULT_USER', tm_env('ADMIN_USER', $local, 'admin'));
// No password in the repo: if none is configured, a random one is used.
define('ADMIN_DEFAULT_PASS', tm_env('ADMIN_PASS', $local, bin2hex(random_bytes(12))));

define('MAX_UPLOAD_BYTES', 20 * 1024 * 1024);
// Serverless hosts (Vercel) only allow writing to the system temp dir.
define('UPLOAD_DIR', getenv('VERCEL')
    ? sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'toolmint'
    : ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tmp');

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
