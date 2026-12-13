<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/schema.php';

$slug = strtolower(trim((string) ($_GET['slug'] ?? '')));
$tool = get_tool($slug);
if (!$tool) {
    http_response_code(404);
    $meta = page_meta([
        'title' => 'Tool not found | ' . SITE_NAME,
        'description' => 'That tool does not exist. Browse free image, PDF, text, and calculator tools on ToolMint.',
        'robots' => 'noindex,follow',
        'canonical' => url(),
    ]);
    require __DIR__ . '/includes/header.php';
    echo '<section class="page-hero wrap"><h1>Tool not found</h1><p class="lead">The page you opened is not in our tools list. Go back to <a href="' . e(url()) . '">all free online tools</a>.</p></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

bump_stat($slug, 'views');

$meta = page_meta([
    'title' => seo_title($tool['meta_title']),
    'description' => $tool['meta_description'],
    'keywords' => $tool['keywords'],
    'canonical' => url($slug),
    'type' => 'article',
    'og_title' => $tool['meta_title'],
    'og_description' => $tool['meta_description'],
    'og_image_alt' => $tool['name'] . ' on ' . SITE_NAME,
]);

$catLabel = $CATEGORIES[$tool['category']] ?? 'Tools';
$catUrl = category_url($tool['category']);

ob_start();
print_jsonld(schema_website());
print_jsonld(schema_organization());
print_jsonld(schema_breadcrumb(['Home' => url(), $catLabel => $catUrl, $tool['name'] => url($slug)]));
print_jsonld(schema_webpage($tool['h1'], url($slug), $tool['meta_description'], [
    'keywords' => $tool['keywords'],
    'about' => [
        '@type' => 'Thing',
        'name' => $tool['name'],
    ],
]));
print_jsonld(schema_software($tool, $slug));
print_jsonld(schema_howto($tool, $slug));
print_jsonld(schema_faq($tool['faqs']));
$extraHead = ob_get_clean();

$view = __DIR__ . '/includes/views/' . $slug . '.php';
$extraScripts = '';
require __DIR__ . '/includes/header.php';
$related = related_tools($slug);
$catLabel = $CATEGORIES[$tool['category']] ?? 'Tools';
?>
<nav class="crumbs wrap" aria-label="Breadcrumb">
    <a href="<?= e(url()) ?>">Home</a>
    <span aria-hidden="true">/</span>
    <a href="<?= e(category_url($tool['category'])) ?>"><?= e($catLabel) ?></a>
    <span aria-hidden="true">/</span>
    <span><?= e($tool['name']) ?></span>
</nav>

<header class="tool-hero wrap">
    <h1><?= e($tool['h1']) ?></h1>
    <p class="answer"><?= e($tool['answer']) ?></p>
</header>

<section class="wrap">
    <div class="workspace" data-tool="<?= e($slug) ?>">
        <?php
        if (is_file($view)) {
            include $view;
        } elseif (!empty($tool['ui'])) {
            include __DIR__ . '/includes/views/_generic.php';
        } else {
            echo '<p>This tool is temporarily unavailable.</p>';
        }
        $extraScripts = ($extraScripts ?? '') . '<script src="' . e(asset('js/extra-tools.js')) . '?v=3"></script>';
        ?>
        <p class="alert" id="toolAlert" role="alert"></p>
    </div>
</section>

<section class="wrap">
<article class="seo-content">
    <h2 id="how-to">How to use the <?= e($tool['name']) ?></h2>
    <ol>
        <?php foreach ($tool['how_to'] as $step): ?>
            <li><?= e($step) ?></li>
        <?php endforeach; ?>
    </ol>
    <?php foreach ($tool['sections'] as $section): ?>
        <h2><?= e($section['h2']) ?></h2>
        <p><?= e($section['p']) ?></p>
    <?php endforeach; ?>
    <h2>Frequently asked questions</h2>
    <div class="faq">
        <?php foreach ($tool['faqs'] as $i => $faq): ?>
            <details <?= $i === 0 ? 'open' : '' ?>>
                <summary><?= e($faq['q']) ?></summary>
                <p><?= e($faq['a']) ?></p>
            </details>
        <?php endforeach; ?>
    </div>
</article>
</section>

<?php if ($related): ?>
<section class="wrap">
    <h2 class="section-title">Related tools</h2>
    <div class="related">
        <?php foreach ($related as $rslug => $rtool): ?>
            <a class="tool-card" href="<?= e(url($rslug)) ?>">
                <span class="icon-wrap"><?= icon_svg($rtool['icon']) ?></span>
                <h3><?= e($rtool['name']) ?></h3>
                <p><?= e($rtool['short']) ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
