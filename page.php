<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/schema.php';

$p = strtolower(trim((string) ($_GET['p'] ?? '')));
$page = cms_public_page($p);
if (!$page) {
    http_response_code(404);
    $meta = page_meta([
        'title' => 'Page not found | ' . SITE_NAME,
        'robots' => 'noindex,follow',
        'canonical' => url(),
    ]);
    require __DIR__ . '/includes/header.php';
    echo '<section class="page-hero wrap"><h1>Page not found</h1><p class="lead"><a href="' . e(url()) . '">Return to ToolMint</a></p></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$isDraft = ($page['status'] ?? 'published') !== 'published';
$canonical = cms_absolute_url(cms_seo_fallback((string) ($page['canonical_url'] ?? ''), url($p)));
$ogImage = cms_absolute_url((string) ($page['og_image'] ?? ''));
$twImage = cms_absolute_url(cms_seo_fallback((string) ($page['twitter_image'] ?? ''), (string) ($page['og_image'] ?? '')));
$robots = $isDraft ? 'noindex,follow' : cms_seo_fallback((string) ($page['robots'] ?? ''), 'index,follow');

$meta = page_meta([
    'title' => seo_title((string) $page['meta_title']),
    'description' => (string) $page['meta_description'],
    'keywords' => (string) ($page['meta_keywords'] ?? $page['keywords'] ?? ''),
    'canonical' => $canonical,
    'type' => cms_seo_fallback((string) ($page['og_type'] ?? ''), 'article'),
    'robots' => $robots,
    'og_title' => (string) ($page['og_title'] ?? ''),
    'og_description' => (string) ($page['og_description'] ?? ''),
    'og_image' => $ogImage ?: seo_og_image(),
    'og_image_alt' => (string) ($page['og_image_alt'] ?? $page['h1']),
    'twitter_card' => cms_seo_fallback((string) ($page['twitter_card'] ?? ''), 'summary_large_image'),
    'twitter_title' => (string) ($page['twitter_title'] ?? ''),
    'twitter_description' => (string) ($page['twitter_description'] ?? ''),
    'twitter_image' => $twImage,
    'author' => cms_seo_fallback((string) ($page['author_name'] ?? ''), SITE_NAME),
]);

ob_start();
print_jsonld(schema_website());
print_jsonld(schema_organization());
print_jsonld(schema_breadcrumb(['Home' => url(), $page['h1'] => $canonical]));
print_jsonld(schema_cms_page($page, $p));
if (!empty($page['faqs']) && is_array($page['faqs'])) {
    print_jsonld(schema_faq($page['faqs']));
}
$extraJson = trim((string) ($page['schema_json'] ?? ''));
if ($extraJson !== '') {
    $decoded = json_decode($extraJson, true);
    if (is_array($decoded)) {
        print_jsonld($decoded);
    }
}
$extraHead = ob_get_clean();

require __DIR__ . '/includes/header.php';
?>
<nav class="crumbs wrap" aria-label="Breadcrumb">
    <a href="<?= e(url()) ?>">Home</a>
    <span>/</span>
    <span><?= e($page['h1']) ?></span>
</nav>
<section class="page-hero wrap">
    <h1><?= e($page['h1']) ?></h1>
    <?php if (!empty($page['meta_description'])): ?>
        <p class="answer"><?= e($page['meta_description']) ?></p>
    <?php endif; ?>
</section>
<section class="wrap">
    <div class="page-body cms-content">
        <?= cms_sanitize_html((string) $page['content']) ?>
        <?php if (($page['template'] ?? 'default') === 'contact') {
            require __DIR__ . '/includes/pages/contact-form.php';
        } ?>
        <?php if (!empty($page['faqs']) && is_array($page['faqs'])): ?>
            <h2>Frequently asked questions</h2>
            <div class="faq">
                <?php foreach ($page['faqs'] as $i => $faq): ?>
                    <details <?= $i === 0 ? 'open' : '' ?>>
                        <summary><?= e($faq['q']) ?></summary>
                        <p><?= e($faq['a']) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
