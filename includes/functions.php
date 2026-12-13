<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/tools-data.php';
require_once __DIR__ . '/cms.php';

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return rtrim(SITE_URL, '/') . ($path !== '' ? '/' . $path : '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function get_tool(string $slug): ?array
{
    global $TOOLS;
    return $TOOLS[$slug] ?? null;
}

function tools_by_category(): array
{
    global $TOOLS, $CATEGORIES;
    $grouped = [];
    foreach ($CATEGORIES as $key => $label) {
        $grouped[$key] = [];
    }
    foreach ($TOOLS as $slug => $tool) {
        $grouped[$tool['category']][$slug] = $tool;
    }
    return $grouped;
}

function tools_search_index(): array
{
    global $TOOLS, $CATEGORIES;
    $out = [];
    foreach ($TOOLS as $slug => $tool) {
        $out[] = [
            'name' => $tool['name'],
            'short' => $tool['short'],
            'cat' => $CATEGORIES[$tool['category']] ?? '',
            'url' => url($slug),
            'hay' => strtolower($tool['name'] . ' ' . $tool['short'] . ' ' . ($tool['keywords'] ?? '') . ' ' . str_replace('-', ' ', $slug)),
        ];
    }
    return $out;
}

function related_tools(string $slug, int $limit = 4): array
{
    global $TOOLS;
    $tool = $TOOLS[$slug] ?? null;
    if (!$tool) {
        return [];
    }
    $related = [];
    foreach ($tool['related'] as $rel) {
        if (isset($TOOLS[$rel])) {
            $related[$rel] = $TOOLS[$rel];
        }
    }
    if (count($related) < $limit) {
        foreach ($TOOLS as $key => $item) {
            if ($key === $slug || isset($related[$key])) {
                continue;
            }
            if ($item['category'] === $tool['category']) {
                $related[$key] = $item;
            }
            if (count($related) >= $limit) {
                break;
            }
        }
    }
    return array_slice($related, 0, $limit, true);
}

function db(): ?PDO
{
    static $pdo = null;
    static $tried = false;
    if ($tried) {
        return $pdo;
    }
    $tried = true;
    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
        $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo->exec('USE `' . DB_NAME . '`');
        $pdo->exec("CREATE TABLE IF NOT EXISTS contacts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL,
            message TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS tool_stats (
            slug VARCHAR(80) PRIMARY KEY,
            views INT UNSIGNED NOT NULL DEFAULT 0,
            uses INT UNSIGNED NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS tool_events (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(80) NOT NULL,
            event VARCHAR(10) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_created (created_at),
            INDEX idx_slug_created (slug, created_at),
            INDEX idx_event_created (event, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS short_links (
            code VARCHAR(12) PRIMARY KEY,
            url TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        cms_install($pdo);
    } catch (Throwable $e) {
        $pdo = null;
    }
    return $pdo;
}

function bump_stat(string $slug, string $column): void
{
    $column = $column === 'uses' ? 'uses' : 'views';
    $pdo = db();
    if (!$pdo || !preg_match('/^[a-z0-9-]+$/', $slug)) {
        return;
    }
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO tool_stats (slug, views, uses) VALUES (:slug, :views, :uses)
             ON DUPLICATE KEY UPDATE `$column` = `$column` + 1"
        );
        $stmt->execute([
            ':slug' => $slug,
            ':views' => $column === 'views' ? 1 : 0,
            ':uses' => $column === 'uses' ? 1 : 0,
        ]);
        $ev = $pdo->prepare('INSERT INTO tool_events (slug, event) VALUES (?, ?)');
        $ev->execute([$slug, $column]);
    } catch (Throwable $e) {
        // Stats are optional.
    }
}

function popular_tools(int $limit = 6): array
{
    global $TOOLS;
    $pdo = db();
    if ($pdo) {
        try {
            $rows = $pdo->query('SELECT slug FROM tool_stats ORDER BY views DESC, uses DESC LIMIT ' . (int) $limit)->fetchAll();
            $out = [];
            foreach ($rows as $row) {
                if (isset($TOOLS[$row['slug']])) {
                    $out[$row['slug']] = $TOOLS[$row['slug']];
                }
            }
            if ($out) {
                return $out;
            }
        } catch (Throwable $e) {
        }
    }
    return array_slice($TOOLS, 0, $limit, true);
}

function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function clean_tmp(int $maxAge = 3600): void
{
    if (!is_dir(UPLOAD_DIR)) {
        return;
    }
    foreach (glob(UPLOAD_DIR . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        if (is_file($file) && (time() - filemtime($file)) > $maxAge) {
            @unlink($file);
        }
    }
}

function unique_tmp(string $ext): string
{
    $ext = ltrim(strtolower($ext), '.');
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    return UPLOAD_DIR . DIRECTORY_SEPARATOR . $name;
}

function detect_image_mime(string $path): ?string
{
    $info = @getimagesize($path);
    if (!$info || empty($info['mime'])) {
        return null;
    }
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    return in_array($info['mime'], $allowed, true) ? $info['mime'] : null;
}

function load_image(string $path, string $mime): GdImage|false
{
    return match ($mime) {
        'image/jpeg' => imagecreatefromjpeg($path),
        'image/png' => imagecreatefrompng($path),
        'image/webp' => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($path) : false,
        'image/gif' => imagecreatefromgif($path),
        default => false,
    };
}

function flatten_background(GdImage $im, int $r = 255, int $g = 255, int $b = 255): GdImage
{
    $w = imagesx($im);
    $h = imagesy($im);
    $out = imagecreatetruecolor($w, $h);
    $bg = imagecolorallocate($out, $r, $g, $b);
    imagefilledrectangle($out, 0, 0, $w, $h, $bg);
    imagealphablending($out, true);
    imagecopy($out, $im, 0, 0, 0, 0, $w, $h);
    return $out;
}

function save_image(GdImage $im, string $path, string $mime, int $quality = 80): bool
{
    return match ($mime) {
        'image/jpeg' => imagejpeg($im, $path, max(10, min(95, $quality))),
        'image/png' => imagepng($im, $path, (int) round((100 - max(10, min(95, $quality))) / 100 * 9)),
        'image/webp' => function_exists('imagewebp') ? imagewebp($im, $path, max(10, min(95, $quality))) : false,
        default => false,
    };
}

function ensure_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_cache_limiter('');
        session_start();
    }
}

function csrf_token(): string
{
    ensure_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_ok(?string $token): bool
{
    ensure_session();
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function page_meta(array $overrides = []): array
{
    $defaults = [
        'title' => 'Free Online Tools — Image, PDF, SEO, Text & Calculators | ' . SITE_NAME,
        'description' => 'Free online tools to compress images, convert and merge PDFs, count words, format JSON, generate meta tags, pick colors, and run calculators. No signup, no watermark.',
        'keywords' => 'free online tools, image compressor, merge pdf, word counter, json formatter, meta tag generator, color picker, qr code generator, password generator, pdf converter',
        'canonical' => url(),
        'robots' => 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1',
        'type' => 'website',
        'og_title' => '',
        'og_description' => '',
        'og_image' => seo_og_image(),
        'og_image_alt' => SITE_NAME . ' free online tools',
        'twitter_card' => 'summary_large_image',
        'twitter_title' => '',
        'twitter_description' => '',
        'twitter_image' => '',
        'author' => SITE_NAME,
        'locale' => 'en_US',
    ];
    return array_merge($defaults, $overrides);
}

function icon_svg(string $name): string
{
    $icons = [
        'compress' => '<path d="M8 3v4H4"/><path d="M16 21v-4h4"/><path d="M4 8l5-5"/><path d="M20 16l-5 5"/><rect x="9" y="9" width="6" height="6" rx="1"/>',
        'resize' => '<path d="M8 3H3v5"/><path d="M16 21h5v-5"/><path d="M21 3l-7 7"/><path d="M3 21l7-7"/>',
        'jpgpng' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10.5" r="1.5"/><path d="M21 16l-5-5-4 4-2-2-5 5"/>',
        'pngjpg' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 15V9h3a2 2 0 010 4H7"/>',
        'pdfjpg' => '<path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V9z"/><path d="M14 3v6h6"/>',
        'jpgpdf' => '<path d="M8 7h8M8 11h8M8 15h5"/><rect x="4" y="3" width="16" height="18" rx="2"/>',
        'merge' => '<path d="M8 6H5a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/><path d="M16 4h3a2 2 0 012 2v10a2 2 0 01-2 2h-8"/><path d="M9 12h10M15 8l4 4-4 4"/>',
        'compress-pdf' => '<path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V9z"/><path d="M14 3v6h6M9 13h6M9 17h4"/>',
        'word' => '<path d="M4 5h16M4 9h10M4 13h16M4 17h8"/>',
        'char' => '<path d="M7 20V4h5a5 5 0 010 10H7"/><path d="M17 20l3-8 3 8M18 16h4"/>',
        'json' => '<path d="M8 5c-2 0-3 1.5-3 4v6c0 2.5 1 4 3 4"/><path d="M16 5c2 0 3 1.5 3 4v6c0 2.5-1 4-3 4"/>',
        'qr' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM20 14v7M14 20h3"/>',
        'password' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/>',
        'percent' => '<path d="M19 5L5 19"/><circle cx="7.5" cy="7.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/>',
        'age' => '<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4M16 3v4M4 11h16"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3-3"/>',
        'check' => '<path d="M5 12l5 5L20 7"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 20h16"/>',
        'download' => '<path d="M12 4v12M7 11l5 5 5-5"/><path d="M4 20h16"/>',
        'spark' => '<path d="M12 3l1.6 5.2L19 10l-5.4 1.8L12 17l-1.6-5.2L5 10l5.4-1.8z"/>',
    ];
    $d = $icons[$name] ?? $icons['spark'];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}
