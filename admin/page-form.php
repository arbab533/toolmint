<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_admin();

$pdo = db();
if (!$pdo) {
    flash_set('err', 'MySQL is not running.');
    header('Location: ' . admin_url('pages.php'));
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
$row = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM pages WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch() ?: null;
    if (!$row) {
        flash_set('err', 'Page not found.');
        header('Location: ' . admin_url('pages.php'));
        exit;
    }
}

$errors = [];
$values = [
    'nav_title' => $row['nav_title'] ?? '',
    'slug' => $row['slug'] ?? '',
    'h1' => $row['h1'] ?? '',
    'content' => $row['content'] ?? '',
    'template' => $row['template'] ?? 'default',
    'status' => $row['status'] ?? 'published',
    'show_in_header' => (int) ($row['show_in_header'] ?? 0),
    'show_in_footer' => (int) ($row['show_in_footer'] ?? 1),
    'sort_order' => (int) ($row['sort_order'] ?? 50),
    'meta_title' => $row['meta_title'] ?? '',
    'meta_description' => $row['meta_description'] ?? '',
    'meta_keywords' => $row['meta_keywords'] ?? '',
    'focus_keyword' => $row['focus_keyword'] ?? '',
    'robots' => $row['robots'] ?? 'index,follow',
    'canonical_url' => $row['canonical_url'] ?? '',
    'author_name' => $row['author_name'] ?? '',
    'og_title' => $row['og_title'] ?? '',
    'og_description' => $row['og_description'] ?? '',
    'og_image' => $row['og_image'] ?? '',
    'og_image_alt' => $row['og_image_alt'] ?? '',
    'og_type' => $row['og_type'] ?? 'article',
    'twitter_card' => $row['twitter_card'] ?? 'summary_large_image',
    'twitter_title' => $row['twitter_title'] ?? '',
    'twitter_description' => $row['twitter_description'] ?? '',
    'twitter_image' => $row['twitter_image'] ?? '',
    'schema_type' => $row['schema_type'] ?? 'WebPage',
    'schema_json' => $row['schema_json'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok((string) ($_POST['csrf'] ?? ''))) {
        $errors[] = 'Please refresh the page and try again.';
    }
    foreach ([
        'nav_title', 'h1', 'meta_title', 'meta_description', 'meta_keywords', 'focus_keyword',
        'canonical_url', 'author_name', 'og_title', 'og_description', 'og_image', 'og_image_alt',
        'twitter_title', 'twitter_description', 'twitter_image', 'schema_json',
    ] as $key) {
        $values[$key] = trim((string) ($_POST[$key] ?? ''));
    }
    $values['slug'] = cms_normalize_slug((string) ($_POST['slug'] ?? ''));
    $values['content'] = cms_sanitize_html((string) ($_POST['content'] ?? ''));
    $values['template'] = ($_POST['template'] ?? '') === 'contact' ? 'contact' : 'default';
    $values['status'] = ($_POST['status'] ?? '') === 'draft' ? 'draft' : 'published';
    $values['show_in_header'] = empty($_POST['show_in_header']) ? 0 : 1;
    $values['show_in_footer'] = empty($_POST['show_in_footer']) ? 0 : 1;
    $values['sort_order'] = (int) ($_POST['sort_order'] ?? 50);

    $robotsOk = ['index,follow', 'index,nofollow', 'noindex,follow', 'noindex,nofollow'];
    $values['robots'] = in_array($_POST['robots'] ?? '', $robotsOk, true) ? (string) $_POST['robots'] : 'index,follow';
    $values['og_type'] = in_array($_POST['og_type'] ?? '', ['article', 'website'], true) ? (string) $_POST['og_type'] : 'article';
    $values['twitter_card'] = in_array($_POST['twitter_card'] ?? '', ['summary', 'summary_large_image'], true)
        ? (string) $_POST['twitter_card'] : 'summary_large_image';
    $schemaOk = ['WebPage', 'AboutPage', 'ContactPage', 'Article'];
    $values['schema_type'] = in_array($_POST['schema_type'] ?? '', $schemaOk, true) ? (string) $_POST['schema_type'] : 'WebPage';

    if ($values['nav_title'] === '' || mb_strlen($values['nav_title']) > 120) {
        $errors[] = 'Enter a nav title (max 120 characters).';
    }
    if ($values['slug'] === '' || strlen($values['slug']) > 80) {
        $errors[] = 'Enter a URL slug using lowercase letters, numbers, and hyphens.';
    }
    if (in_array($values['slug'], cms_reserved_slugs(), true)) {
        $errors[] = 'That slug is reserved for a tool or system URL. Choose another.';
    }
    if ($values['h1'] === '' || mb_strlen($values['h1']) > 180) {
        $errors[] = 'Enter an H1 heading.';
    }
    if ($values['meta_title'] === '' || mb_strlen($values['meta_title']) > 180) {
        $errors[] = 'Enter an SEO title.';
    }
    if (mb_strlen($values['meta_description']) > 320) {
        $errors[] = 'Meta description must be 320 characters or less.';
    }
    if (mb_strlen($values['meta_keywords']) > 500) {
        $errors[] = 'Keywords must be 500 characters or less.';
    }
    if ($values['canonical_url'] !== '' && !preg_match('#^(https?://|/)?[a-zA-Z0-9._~:/?#\[\]@!$&\'()*+,;=%-]+$#', $values['canonical_url'])) {
        $errors[] = 'Canonical URL looks invalid.';
    }
    if ($values['schema_json'] !== '') {
        json_decode($values['schema_json']);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $errors[] = 'Custom schema JSON is not valid JSON.';
        }
    }

    if ($values['slug'] !== '') {
        $dup = $pdo->prepare('SELECT id FROM pages WHERE slug = ? AND id != ?');
        $dup->execute([$values['slug'], $id]);
        if ($dup->fetch()) {
            $errors[] = 'Another page already uses that slug.';
        }
    }

    $fields = [
        'slug', 'nav_title', 'h1', 'meta_title', 'meta_description', 'content', 'template', 'status',
        'show_in_header', 'show_in_footer', 'sort_order', 'meta_keywords', 'robots', 'canonical_url',
        'focus_keyword', 'og_title', 'og_description', 'og_image', 'og_image_alt', 'og_type',
        'twitter_card', 'twitter_title', 'twitter_description', 'twitter_image', 'schema_type',
        'schema_json', 'author_name',
    ];

    if (!$errors) {
        if ($row) {
            $set = implode('=?, ', $fields) . '=?';
            $stmt = $pdo->prepare("UPDATE pages SET $set WHERE id=?");
            $params = [];
            foreach ($fields as $field) {
                $params[] = $values[$field];
            }
            $params[] = $id;
            $stmt->execute($params);
            flash_set('ok', 'Page updated.');
        } else {
            $cols = implode(', ', $fields);
            $marks = implode(', ', array_fill(0, count($fields), '?'));
            $stmt = $pdo->prepare("INSERT INTO pages ($cols) VALUES ($marks)");
            $params = [];
            foreach ($fields as $field) {
                $params[] = $values[$field];
            }
            $stmt->execute($params);
            flash_set('ok', 'Page added.');
        }
        header('Location: ' . admin_url('pages.php'));
        exit;
    }
}

$uploadUrl = admin_url('upload.php');
$siteUrl = rtrim(SITE_URL, '/');
$GLOBALS['adminExtraHead'] = '<script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.3/tinymce.min.js" referrerpolicy="origin"></script>';
$GLOBALS['adminExtraScripts'] = '<script>
(function ($) {
    var uploadUrl = ' . json_encode($uploadUrl) . ';
    tinymce.init({
        selector: "#content",
        height: 440,
        menubar: false,
        branding: false,
        plugins: "lists link image table code autoresize wordcount",
        toolbar: "undo redo | blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image table | removeformat code",
        block_formats: "Paragraph=p; Heading 2=h2; Heading 3=h3; Heading 4=h4",
        convert_urls: false,
        automatic_uploads: true,
        images_upload_url: uploadUrl,
        images_upload_credentials: true,
        content_style: "body{font-family:Outfit,Segoe UI,sans-serif;font-size:16px;line-height:1.6;}"
    });
    $("form").on("submit", function () { if (window.tinymce) tinymce.triggerSave(); });
    $("#nav_title").on("input", function () {
        if (!$("#slug").data("locked")) {
            var s = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
            $("#slug").val(s);
            updateSerp();
        }
    });
    $("#slug").on("input", function () { $(this).data("locked", true); updateSerp(); });
    function countField(id, rec, hard) {
        var n = ($("#" + id).val() || "").length;
        var $c = $("#" + id + "Count");
        $c.text(n + " / " + rec + " recommended (max " + hard + ")");
        $c.toggleClass("is-over", n > rec);
    }
    function updateSerp() {
        var title = $("#meta_title").val() || "Page title";
        var desc = $("#meta_description").val() || "Meta description will show here.";
        var slug = $("#slug").val() || "page-url";
        $("#serpTitle").text(title);
        $("#serpDesc").text(desc);
        $("#serpUrl").text(' . json_encode($siteUrl . '/') . ' + slug);
        countField("meta_title", 60, 180);
        countField("meta_description", 160, 320);
        countField("og_title", 60, 180);
        countField("og_description", 160, 320);
    }
    $("#meta_title, #meta_description, #og_title, #og_description").on("input", updateSerp);
    function previewOg() {
        var src = $("#og_image").val();
        $("#ogPreview").attr("src", src).toggleClass("is-on", !!src);
    }
    $("#og_image").on("input", previewOg);
    $("#ogFile").on("change", function () {
        var file = this.files && this.files[0];
        if (!file) return;
        var data = new FormData();
        data.append("file", file);
        fetch(uploadUrl, { method: "POST", body: data, credentials: "same-origin" })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                if (j.location || j.url) {
                    $("#og_image").val(j.location || j.url);
                    if (!$("#twitter_image").val()) $("#twitter_image").val(j.location || j.url);
                    previewOg();
                } else {
                    alert(j.error || "Upload failed");
                }
            });
    });
    updateSerp();
    previewOg();
})(jQuery);
</script>';

admin_header($row ? 'Edit page' : 'Add page', 'pages');
?>
<?php foreach ($errors as $err): ?>
    <div class="flash flash-err"><?= e($err) ?></div>
<?php endforeach; ?>
<form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <section class="panel">
        <h2>Page content</h2>
        <p class="panel-help">This is what visitors read. Use the editor for headings, links, lists, and images.</p>
        <div class="grid-2">
            <div class="field">
                <label for="nav_title">Nav title</label>
                <input id="nav_title" name="nav_title" required maxlength="120" value="<?= e($values['nav_title']) ?>">
            </div>
            <div class="field">
                <label for="slug">URL slug</label>
                <input id="slug" name="slug" required maxlength="80" value="<?= e($values['slug']) ?>" <?= $row ? 'data-locked="1"' : '' ?>>
            </div>
        </div>
        <div class="field">
            <label for="h1">Page heading (H1)</label>
            <input id="h1" name="h1" required maxlength="180" value="<?= e($values['h1']) ?>">
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="template">Template</label>
                <select id="template" name="template">
                    <option value="default" <?= $values['template'] === 'default' ? 'selected' : '' ?>>Normal page</option>
                    <option value="contact" <?= $values['template'] === 'contact' ? 'selected' : '' ?>>Contact (shows message form)</option>
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="published" <?= $values['status'] === 'published' ? 'selected' : '' ?>>Published</option>
                    <option value="draft" <?= $values['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                </select>
            </div>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="sort_order">Sort order</label>
                <input id="sort_order" name="sort_order" type="number" value="<?= (int) $values['sort_order'] ?>">
            </div>
            <div class="check-row">
                <label><input type="checkbox" name="show_in_header" value="1" <?= $values['show_in_header'] ? 'checked' : '' ?>> Show in header</label>
                <label><input type="checkbox" name="show_in_footer" value="1" <?= $values['show_in_footer'] ? 'checked' : '' ?>> Show in footer</label>
            </div>
        </div>
        <div class="field">
            <label for="content">Body</label>
            <textarea id="content" name="content"><?= e($values['content']) ?></textarea>
        </div>
    </section>

    <section class="panel">
        <h2>SEO</h2>
        <p class="panel-help">Search engines use these tags. Empty social fields fall back to the SEO title and description.</p>
        <div class="serp" aria-label="Search preview">
            <div class="serp-url" id="serpUrl"><?= e($siteUrl) ?>/<?= e($values['slug'] ?: 'page-url') ?></div>
            <div class="serp-title" id="serpTitle"><?= e($values['meta_title'] ?: 'Page title') ?></div>
            <div class="serp-desc" id="serpDesc"><?= e($values['meta_description'] ?: 'Meta description will show here.') ?></div>
        </div>
        <div class="field">
            <label for="focus_keyword">Focus keyword</label>
            <input id="focus_keyword" name="focus_keyword" maxlength="180" value="<?= e($values['focus_keyword']) ?>" placeholder="e.g. free online tools">
        </div>
        <div class="field">
            <label for="meta_title">SEO title</label>
            <input id="meta_title" name="meta_title" required maxlength="180" value="<?= e($values['meta_title']) ?>">
            <span class="char-count" id="meta_titleCount"></span>
        </div>
        <div class="field">
            <label for="meta_description">Meta description</label>
            <textarea id="meta_description" name="meta_description" maxlength="320" style="min-height:90px"><?= e($values['meta_description']) ?></textarea>
            <span class="char-count" id="meta_descriptionCount"></span>
        </div>
        <div class="field">
            <label for="meta_keywords">Keywords</label>
            <input id="meta_keywords" name="meta_keywords" maxlength="500" value="<?= e($values['meta_keywords']) ?>" placeholder="Comma-separated keywords">
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="robots">Robots</label>
                <select id="robots" name="robots">
                    <?php foreach (['index,follow' => 'Index, follow', 'index,nofollow' => 'Index, nofollow', 'noindex,follow' => 'Noindex, follow', 'noindex,nofollow' => 'Noindex, nofollow'] as $val => $label): ?>
                        <option value="<?= e($val) ?>" <?= $values['robots'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="canonical_url">Canonical URL</label>
                <input id="canonical_url" name="canonical_url" maxlength="255" value="<?= e($values['canonical_url']) ?>" placeholder="Leave blank to use this page URL">
            </div>
        </div>
        <div class="field">
            <label for="author_name">Author name</label>
            <input id="author_name" name="author_name" maxlength="120" value="<?= e($values['author_name']) ?>" placeholder="Used in schema and the author meta tag">
        </div>
    </section>

    <section class="panel">
        <h2>Social sharing</h2>
        <p class="panel-help">Open Graph (Facebook, LinkedIn, WhatsApp) and Twitter/X cards. Upload a 1200×630 image for best results.</p>
        <div class="grid-2">
            <div class="field">
                <label for="og_type">Open Graph type</label>
                <select id="og_type" name="og_type">
                    <option value="article" <?= $values['og_type'] === 'article' ? 'selected' : '' ?>>Article</option>
                    <option value="website" <?= $values['og_type'] === 'website' ? 'selected' : '' ?>>Website</option>
                </select>
            </div>
            <div class="field">
                <label for="twitter_card">Twitter card</label>
                <select id="twitter_card" name="twitter_card">
                    <option value="summary_large_image" <?= $values['twitter_card'] === 'summary_large_image' ? 'selected' : '' ?>>Summary with large image</option>
                    <option value="summary" <?= $values['twitter_card'] === 'summary' ? 'selected' : '' ?>>Summary</option>
                </select>
            </div>
        </div>
        <div class="field">
            <label for="og_title">Social title</label>
            <input id="og_title" name="og_title" maxlength="180" value="<?= e($values['og_title']) ?>" placeholder="Defaults to SEO title">
            <span class="char-count" id="og_titleCount"></span>
        </div>
        <div class="field">
            <label for="og_description">Social description</label>
            <textarea id="og_description" name="og_description" maxlength="320" style="min-height:80px" placeholder="Defaults to meta description"><?= e($values['og_description']) ?></textarea>
            <span class="char-count" id="og_descriptionCount"></span>
        </div>
        <div class="field">
            <label for="og_image">Social image URL</label>
            <div class="media-row">
                <input id="og_image" name="og_image" type="text" maxlength="500" value="<?= e($values['og_image']) ?>" placeholder="https://...">
                <input id="ogFile" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
            </div>
            <img class="og-preview<?= $values['og_image'] ? ' is-on' : '' ?>" id="ogPreview" src="<?= e($values['og_image']) ?>" alt="">
        </div>
        <div class="field">
            <label for="og_image_alt">Social image alt text</label>
            <input id="og_image_alt" name="og_image_alt" maxlength="180" value="<?= e($values['og_image_alt']) ?>">
        </div>
        <div class="field">
            <label for="twitter_title">Twitter title</label>
            <input id="twitter_title" name="twitter_title" maxlength="180" value="<?= e($values['twitter_title']) ?>" placeholder="Defaults to social or SEO title">
        </div>
        <div class="field">
            <label for="twitter_description">Twitter description</label>
            <textarea id="twitter_description" name="twitter_description" maxlength="320" style="min-height:80px" placeholder="Defaults to social or meta description"><?= e($values['twitter_description']) ?></textarea>
        </div>
        <div class="field">
            <label for="twitter_image">Twitter image URL</label>
            <input id="twitter_image" name="twitter_image" maxlength="500" value="<?= e($values['twitter_image']) ?>" placeholder="Defaults to social image">
        </div>
    </section>

    <section class="panel">
        <h2>Schema markup</h2>
        <p class="panel-help">JSON-LD for Google and answer engines. A WebPage (or About / Contact / Article) graph is generated automatically. Paste extra JSON only if you need a custom graph.</p>
        <div class="field">
            <label for="schema_type">Schema type</label>
            <select id="schema_type" name="schema_type">
                <option value="WebPage" <?= $values['schema_type'] === 'WebPage' ? 'selected' : '' ?>>WebPage</option>
                <option value="AboutPage" <?= $values['schema_type'] === 'AboutPage' ? 'selected' : '' ?>>AboutPage</option>
                <option value="ContactPage" <?= $values['schema_type'] === 'ContactPage' ? 'selected' : '' ?>>ContactPage</option>
                <option value="Article" <?= $values['schema_type'] === 'Article' ? 'selected' : '' ?>>Article</option>
            </select>
        </div>
        <div class="field">
            <label for="schema_json">Extra JSON-LD (optional)</label>
            <textarea id="schema_json" name="schema_json" style="min-height:140px;font-family:ui-monospace,Consolas,monospace" placeholder='{"@context":"https://schema.org","@type":"FAQPage"}'><?= e($values['schema_json']) ?></textarea>
        </div>
    </section>

    <div class="btn-row">
        <button class="btn btn-primary" type="submit"><?= $row ? 'Save changes' : 'Create page' ?></button>
        <a class="btn" href="<?= e(admin_url('pages.php')) ?>">Cancel</a>
    </div>
</form>
<?php admin_footer(); ?>
