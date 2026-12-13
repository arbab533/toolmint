<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/schema.php';

$slug = strtolower(trim((string) ($_GET['slug'] ?? '')));
$cat = get_category_page($slug);
if (!$cat) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$key = $cat['key'];
$grouped = tools_by_category();
$tools = $grouped[$key] ?? [];

$meta = page_meta([
    'title' => seo_title($cat['meta_title']),
    'description' => $cat['meta_description'],
    'keywords' => $cat['keywords'],
    'canonical' => url($slug),
    'type' => 'website',
    'og_title' => $cat['meta_title'],
    'og_description' => $cat['meta_description'],
]);

$extraHead = '';
ob_start();
print_jsonld(schema_website());
print_jsonld(schema_organization());
print_jsonld(schema_breadcrumb(['Home' => url(), $cat['h1'] => url($slug)]));
print_jsonld(schema_webpage($cat['h1'], url($slug), $cat['meta_description'], [
    '@type' => 'CollectionPage',
    'about' => $cat['label'],
]));
print_jsonld(schema_itemlist($tools, $cat['h1']));
if (!empty($cat['faqs'])) {
    print_jsonld(schema_faq($cat['faqs']));
}
$extraHead = ob_get_clean();

require __DIR__ . '/includes/header.php';
?>
<nav class="crumbs wrap" aria-label="Breadcrumb">
    <a href="<?= e(url()) ?>">Home</a>
    <span aria-hidden="true">/</span>
    <span><?= e($cat['label']) ?></span>
</nav>
<header class="page-hero wrap">
    <h1><?= e($cat['h1']) ?></h1>
    <p class="answer"><?= e($cat['answer']) ?></p>
    <p class="lead"><?= e($cat['intro']) ?></p>
</header>
<section class="wrap cat-block" id="<?= e($key) ?>">
    <h2 class="section-title"><?= count($tools) ?> tools in this category</h2>
    <div class="tool-grid">
        <?php foreach ($tools as $toolSlug => $tool): ?>
            <a class="tool-card" href="<?= e(url($toolSlug)) ?>">
                <span class="icon-wrap"><?= icon_svg($tool['icon']) ?></span>
                <h3><?= e($tool['name']) ?></h3>
                <p><?= e($tool['short']) ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php if (!empty($cat['faqs'])): ?>
<section class="wrap">
    <article class="seo-content">
        <h2>Frequently asked questions</h2>
        <div class="faq">
            <?php foreach ($cat['faqs'] as $i => $faq): ?>
                <details <?= $i === 0 ? 'open' : '' ?>>
                    <summary><?= e($faq['q']) ?></summary>
                    <p><?= e($faq['a']) ?></p>
                </details>
            <?php endforeach; ?>
        </div>
        <p class="muted">Looking for something else? Browse <a href="<?= e(url()) ?>">all free online tools</a> or search by name.</p>
    </article>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
