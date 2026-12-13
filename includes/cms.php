<?php
declare(strict_types=1);

function cms_install(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(80) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS pages (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(80) NOT NULL UNIQUE,
        nav_title VARCHAR(120) NOT NULL,
        h1 VARCHAR(180) NOT NULL,
        meta_title VARCHAR(180) NOT NULL,
        meta_description VARCHAR(320) NOT NULL DEFAULT '',
        content MEDIUMTEXT NOT NULL,
        template VARCHAR(20) NOT NULL DEFAULT 'default',
        status VARCHAR(20) NOT NULL DEFAULT 'published',
        show_in_header TINYINT(1) NOT NULL DEFAULT 0,
        show_in_footer TINYINT(1) NOT NULL DEFAULT 1,
        sort_order INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $count = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    if ($count === 0) {
        $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
        $stmt->execute([ADMIN_DEFAULT_USER, password_hash(ADMIN_DEFAULT_PASS, PASSWORD_DEFAULT)]);
    }

    $pageCount = (int) $pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn();
    if ($pageCount === 0) {
        cms_seed_pages($pdo);
    }
    cms_ensure_seo_columns($pdo);
}

function cms_column_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute([DB_NAME, $table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

function cms_ensure_seo_columns(PDO $pdo): void
{
    $columns = [
        'meta_keywords' => "VARCHAR(500) NOT NULL DEFAULT ''",
        'robots' => "VARCHAR(80) NOT NULL DEFAULT 'index,follow'",
        'canonical_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'focus_keyword' => "VARCHAR(180) NOT NULL DEFAULT ''",
        'og_title' => "VARCHAR(180) NOT NULL DEFAULT ''",
        'og_description' => "VARCHAR(320) NOT NULL DEFAULT ''",
        'og_image' => "VARCHAR(500) NOT NULL DEFAULT ''",
        'og_image_alt' => "VARCHAR(180) NOT NULL DEFAULT ''",
        'og_type' => "VARCHAR(40) NOT NULL DEFAULT 'article'",
        'twitter_card' => "VARCHAR(40) NOT NULL DEFAULT 'summary_large_image'",
        'twitter_title' => "VARCHAR(180) NOT NULL DEFAULT ''",
        'twitter_description' => "VARCHAR(320) NOT NULL DEFAULT ''",
        'twitter_image' => "VARCHAR(500) NOT NULL DEFAULT ''",
        'schema_type' => "VARCHAR(40) NOT NULL DEFAULT 'WebPage'",
        'schema_json' => "TEXT NULL",
        'author_name' => "VARCHAR(120) NOT NULL DEFAULT ''",
    ];
    foreach ($columns as $name => $definition) {
        if (!cms_column_exists($pdo, 'pages', $name)) {
            $pdo->exec("ALTER TABLE pages ADD COLUMN `$name` $definition");
        }
    }
}

function cms_seed_pages(PDO $pdo): void
{
    $contact = url('contact');
    $rows = [
        [
            'slug' => 'about',
            'nav_title' => 'About',
            'h1' => 'About ToolMint',
            'meta_title' => 'About ToolMint — Free Online Tools Built for Speed',
            'meta_description' => 'ToolMint is a free collection of online tools for compressing images, converting PDFs, counting words, generating QR codes, and running everyday calculators.',
            'template' => 'default',
            'show_in_header' => 1,
            'show_in_footer' => 1,
            'sort_order' => 10,
            'content' => '<p>ToolMint is a small collection of <strong>free online tools</strong> for people who need to compress an image, convert JPG and PNG, merge a PDF, count words, or generate a QR code without installing desktop software.</p>
<p>The homepage is a simple directory: search, filter by category, then open one tool. Every tool page starts with a direct answer, then the workspace, then how-to steps and FAQs. That structure is intentional for both humans and search engines (SEO) and for answer engines that quote a first-paragraph definition (AEO).</p>
<h2>What you can do here</h2>
<p>Image tools cover compress, resize, JPG to PNG, and PNG to JPG. PDF tools cover PDF to JPG, JPG to PDF, merge PDF, and compress PDF. Text tools cover word count, character count, and JSON formatting. Generators cover QR codes and passwords. Calculators cover percentage and age.</p>
<h2>How files are handled</h2>
<p>Image conversions run in PHP on this server, then temporary files are removed. PDF to JPG and PDF compression run in the browser. We do not require accounts. Contact messages are stored in MySQL when the database is available so we can reply.</p>
<h2>Contact</h2>
<p>Product questions and bug reports: <a href="' . e($contact) . '">contact form</a>.</p>',
        ],
        [
            'slug' => 'privacy',
            'nav_title' => 'Privacy Policy',
            'h1' => 'Privacy Policy',
            'meta_title' => 'Privacy Policy | ToolMint Free Online Tools',
            'meta_description' => 'Read how ToolMint handles uploads, cookies, and contact form data. Image and PDF files are processed temporarily and are not stored as user accounts.',
            'template' => 'default',
            'show_in_header' => 0,
            'show_in_footer' => 1,
            'sort_order' => 30,
            'content' => '<p>This privacy policy explains how ToolMint treats information when you use the free online tools.</p>
<h2>Files you upload</h2>
<p>Images sent to compress, resize, or convert are written to a temporary folder so PHP can process them. Temporary files are deleted after the download response and by a cleanup job on later requests. PDF to JPG and compress PDF run in your browser and are not uploaded for rendering. Merge PDF and JPG to PDF do upload files for PHP processing, then delete them.</p>
<p>Do not upload medical records, passwords, or other sensitive documents unless you accept that a temporary copy exists for the duration of the conversion.</p>
<h2>Contact form</h2>
<p>If you submit the contact form, we store your name, email, message, and the time of submission in a MySQL database so we can answer you. We do not sell that data.</p>
<h2>Cookies</h2>
<p>A session cookie may be used for CSRF protection on the contact form. Search filters on the homepage can use localStorage in your browser; that data never leaves your device.</p>
<h2>Analytics</h2>
<p>Optional tool view counts may be stored as anonymous totals (tool slug plus a number). They are not tied to your name.</p>
<h2>Contact</h2>
<p>Privacy questions: use the <a href="' . e($contact) . '">contact page</a>.</p>',
        ],
        [
            'slug' => 'terms',
            'nav_title' => 'Terms of Use',
            'h1' => 'Terms of Use',
            'meta_title' => 'Terms of Use | ToolMint Online Tools',
            'meta_description' => 'Terms for using ToolMint free online tools, including acceptable use, file limits, and disclaimer of warranties for image, PDF, and calculator utilities.',
            'template' => 'default',
            'show_in_header' => 0,
            'show_in_footer' => 1,
            'sort_order' => 40,
            'content' => '<p>By using ToolMint you agree to these terms.</p>
<h2>Free tools, as-is</h2>
<p>Tools are provided free of charge, without warranty. Output quality depends on the source file. Always keep originals. We are not liable for lost files, failed conversions, or decisions you make using calculator results.</p>
<h2>Acceptable use</h2>
<p>Do not use the site to process illegal content, to overload the server with automated bulk uploads, or to attempt to break security. File size and rate limits may apply.</p>
<h2>Intellectual property</h2>
<p>You must have the right to convert the files you upload. ToolMint does not claim ownership of your images, PDFs, or text.</p>
<h2>Changes</h2>
<p>These terms may be updated as tools are added. The date in the site footer reflects the current year of publication.</p>',
        ],
        [
            'slug' => 'contact',
            'nav_title' => 'Contact',
            'h1' => 'Contact Us',
            'meta_title' => 'Contact ToolMint — Support for Free Online Tools',
            'meta_description' => 'Questions about the image compressor, PDF tools, or calculators? Send a message to the ToolMint team.',
            'template' => 'contact',
            'show_in_header' => 1,
            'show_in_footer' => 1,
            'sort_order' => 20,
            'content' => '<p class="muted">Ask about a tool that failed, a feature request, or a partnership. We read every message that reaches the inbox.</p>',
        ],
    ];

    $sql = 'INSERT INTO pages (slug, nav_title, h1, meta_title, meta_description, content, template, status, show_in_header, show_in_footer, sort_order)
            VALUES (:slug, :nav_title, :h1, :meta_title, :meta_description, :content, :template, \'published\', :show_in_header, :show_in_footer, :sort_order)';
    $stmt = $pdo->prepare($sql);
    foreach ($rows as $row) {
        $stmt->execute([
            ':slug' => $row['slug'],
            ':nav_title' => $row['nav_title'],
            ':h1' => $row['h1'],
            ':meta_title' => $row['meta_title'],
            ':meta_description' => $row['meta_description'],
            ':content' => $row['content'],
            ':template' => $row['template'],
            ':show_in_header' => $row['show_in_header'],
            ':show_in_footer' => $row['show_in_footer'],
            ':sort_order' => $row['sort_order'],
        ]);
    }
}

function cms_reserved_slugs(): array
{
    global $TOOLS;
    $reserved = ['admin', 'api', 'assets', 'includes', 'uploads', 'vendor', 'install', 'sitemap', 'robots', 'llms', 'index', 'tool', 'page', 'router', 's', 'redirect', 'category', 'og', 'text-tools', 'image-tools', 'pdf-tools', 'developer-tools', 'calculator-tools', 'seo-tools', 'design-tools', 'social-media-tools', 'generator-tools'];
    return array_merge($reserved, array_keys($TOOLS));
}

function cms_normalize_slug(string $slug): string
{
    $slug = strtolower(trim($slug));
    $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return $slug;
}

function cms_page(string $slug, bool $publishedOnly = true): ?array
{
    $pdo = db();
    if (!$pdo || !preg_match('/^[a-z0-9-]+$/', $slug)) {
        return null;
    }
    $sql = 'SELECT * FROM pages WHERE slug = ?';
    $params = [$slug];
    if ($publishedOnly) {
        $sql .= ' AND status = ?';
        $params[] = 'published';
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ?: null;
}

function cms_pages(?string $status = null): array
{
    $pdo = db();
    if (!$pdo) {
        return [];
    }
    if ($status) {
        $stmt = $pdo->prepare('SELECT * FROM pages WHERE status = ? ORDER BY sort_order ASC, nav_title ASC');
        $stmt->execute([$status]);
        return $stmt->fetchAll();
    }
    return $pdo->query('SELECT * FROM pages ORDER BY sort_order ASC, nav_title ASC')->fetchAll();
}

function cms_nav_pages(string $where): array
{
    $pdo = db();
    if (!$pdo) {
        return [];
    }
    $col = $where === 'header' ? 'show_in_header' : 'show_in_footer';
    $stmt = $pdo->query("SELECT slug, nav_title FROM pages WHERE status = 'published' AND `$col` = 1 ORDER BY sort_order ASC, nav_title ASC");
    return $stmt ? $stmt->fetchAll() : [];
}

function cms_sanitize_html(string $html): string
{
    $html = preg_replace('#<(script|iframe|object|embed|form)(\s[^>]*)?>.*?</\1>#is', '', $html) ?? $html;
    $html = preg_replace('#<(script|iframe|object|embed|form)(\s[^>]*)?/?>#is', '', $html) ?? $html;
    $html = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
    $html = preg_replace('/javascript\s*:/i', '', $html) ?? $html;
    return $html;
}

function cms_public_page(string $slug): ?array
{
    ensure_session();
    $allowDraft = !empty($_SESSION['admin_id']) && isset($_GET['preview']);
    $row = cms_page($slug, !$allowDraft);
    if ($row) {
        return $row;
    }
    global $PAGES;
    if (!isset($PAGES[$slug])) {
        return null;
    }
    $file = ROOT_PATH . '/includes/pages/' . $slug . '.php';
    $content = '';
    if (is_file($file) && $slug !== 'contact') {
        ob_start();
        include $file;
        $content = (string) ob_get_clean();
    }
    return [
        'slug' => $slug,
        'nav_title' => $PAGES[$slug]['h1'],
        'h1' => $PAGES[$slug]['h1'],
        'meta_title' => $PAGES[$slug]['title'],
        'meta_description' => $PAGES[$slug]['description'],
        'meta_keywords' => $PAGES[$slug]['keywords'] ?? '',
        'schema_type' => $PAGES[$slug]['schema_type'] ?? 'WebPage',
        'faqs' => $PAGES[$slug]['faqs'] ?? [],
        'content' => $content,
        'template' => $slug === 'contact' ? 'contact' : 'default',
        'status' => 'published',
    ];
}

function cms_seo_fallback(string $primary, string $fallback): string
{
    $primary = trim($primary);
    return $primary !== '' ? $primary : trim($fallback);
}

function cms_media_dir(): string
{
    $dir = ROOT_PATH . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'media';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir;
}

function cms_save_media_upload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
        return ['error' => 'Upload failed.'];
    }
    if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES) {
        return ['error' => 'File is larger than 20 MB.'];
    }
    $mime = (string) (detect_image_mime($file['tmp_name']) ?? '');
    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        default => '',
    };
    if ($ext === '') {
        return ['error' => 'Use a JPG, PNG, WebP, or GIF image.'];
    }
    $name = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = cms_media_dir() . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['error' => 'Could not save the image.'];
    }
    return ['url' => url('assets/media/' . $name)];
}

function cms_absolute_url(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $value)) {
        return $value;
    }
    return url(ltrim($value, '/'));
}

function require_admin(): void
{
    ensure_session();
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . url('admin/login.php'));
        exit;
    }
}

function admin_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return url('admin/' . $path);
}

function flash_set(string $type, string $message): void
{
    ensure_session();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    ensure_session();
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}
