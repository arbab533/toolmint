<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/schema.php';

$q = trim((string) ($_GET['q'] ?? ''));
$meta = page_meta([
    'title' => seo_title('Free Online Tools — Image, PDF, SEO, Text & Calculators'),
    'description' => 'Free online tools to compress images, convert PDFs, format JSON, write meta tags, pick colors, and run calculators. ' . count($TOOLS) . ' tools, no signup, no watermark.',
    'keywords' => 'free online tools, image compressor, merge pdf, word counter, json formatter, meta tag generator, color picker, qr code generator, password generator, bmi calculator',
]);
if ($q !== '') {
    $meta['title'] = 'Search tools for “' . $q . '” | ' . SITE_NAME;
    $meta['robots'] = 'noindex,follow';
    $meta['canonical'] = url() . '?q=' . rawurlencode($q);
}

$homeFaqs = [
    ['q' => 'Are ToolMint online tools free?', 'a' => 'Yes. Every tool on ToolMint is free to use. There is no signup wall and no watermark on downloads.'],
    ['q' => 'Do I need to create an account?', 'a' => 'No account is required. Open a tool, upload a file or type text, and download or copy the result.'],
    ['q' => 'What kinds of tools are on ToolMint?', 'a' => 'Image, PDF, text, developer, calculator, SEO, color/design, social media, QR, and password tools. Browse categories from the header or homepage.'],
    ['q' => 'Is ToolMint safe for private files?', 'a' => 'Some image and PDF jobs use a short-lived server file that is deleted after processing. Many PDF and text tools run in your browser. Avoid uploading secrets if your policy requires fully offline software.'],
];

$extraHead = '';
ob_start();
print_jsonld(schema_website());
print_jsonld(schema_organization());
print_jsonld(schema_webpage('Free online tools for images, PDFs, text, SEO, and everyday tasks', url(), $meta['description'], [
    '@type' => 'CollectionPage',
]));
$catList = [];
foreach ($CATEGORY_SEO as $ckey => $crow) {
    $catList[$crow['slug']] = ['name' => $crow['h1']];
}
print_jsonld(schema_itemlist($catList, 'ToolMint tool categories'));
print_jsonld(schema_faq($homeFaqs));
$extraHead = ob_get_clean();

require __DIR__ . '/includes/header.php';
$grouped = tools_by_category();
?>
<section class="hero wrap">
    <p class="kicker"><?= icon_svg('spark') ?> <?= count($TOOLS) ?> free tools · no signup</p>
    <h1>Free online tools for images, PDFs, text, SEO, and everyday tasks</h1>
    <p class="lead">Compress photos, convert PDFs, format JSON, write meta tags, pick colors, and run calculators. Search below or open a category — every tool starts with a direct answer, then steps and FAQs.</p>
    <div class="search-wrap">
        <form class="search-box" role="search" method="get" action="<?= e(url()) ?>">
            <?= icon_svg('search') ?>
            <label class="visually-hidden hidden" for="toolSearch">Search tools</label>
            <input id="toolSearch" name="q" type="search" value="<?= e($q) ?>" placeholder="Search tools — e.g. compress PDF, word count, QR code" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="homeSuggest" aria-haspopup="listbox">
        </form>
        <ul id="homeSuggest" class="suggest-list" role="listbox" hidden></ul>
    </div>
    <div class="filters" role="tablist" aria-label="Tool categories">
        <button class="filter-btn is-active" type="button" data-filter="all">All tools</button>
        <?php foreach ($CATEGORIES as $key => $label): ?>
            <button class="filter-btn" type="button" data-filter="<?= e($key) ?>"><?= e($label) ?></button>
        <?php endforeach; ?>
    </div>
</section>

<?php foreach ($grouped as $key => $items): ?>
<section class="wrap cat-block" id="<?= e($key) ?>">
    <h2 class="section-title"><a href="<?= e(category_url($key)) ?>"><?= e($CATEGORIES[$key]) ?></a></h2>
    <p class="muted"><?= e($CATEGORY_SEO[$key]['answer'] ?? ('Jump to a ' . strtolower($CATEGORIES[$key]) . ' below. Each page includes step-by-step instructions and FAQs.')) ?></p>
    <div class="tool-grid">
        <?php foreach ($items as $slug => $tool): ?>
            <a class="tool-card" data-cat="<?= e($tool['category']) ?>" data-search="<?= e(strtolower($tool['name'] . ' ' . $tool['short'] . ' ' . $tool['keywords'])) ?>" href="<?= e(url($slug)) ?>">
                <span class="icon-wrap"><?= icon_svg($tool['icon']) ?></span>
                <h3><?= e($tool['name']) ?></h3>
                <p><?= e($tool['short']) ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endforeach; ?>

<section class="wrap">
    <div class="home-extra">
        <h2>How ToolMint works</h2>
        <p>Pick a tool, add a file or text, and get a result you can download or copy. Image conversion uses PHP on this server. Several PDF helpers run in your browser so large documents do not need a long upload.</p>
        <div class="steps">
            <div class="step"><b>1. Find the tool</b>Use search or the category chips. Names match what people type: image compressor, merge PDF, word counter.</div>
            <div class="step"><b>2. Run it once</b>No account. Most tools finish in seconds. Stay under the upload limit for server-side image and PDF jobs.</div>
            <div class="step"><b>3. Download or copy</b>Save the new image or PDF, or copy formatted JSON, a password, or a QR PNG.</div>
        </div>
        <h2>Popular questions about free online tools</h2>
        <div class="faq">
            <?php foreach ($homeFaqs as $i => $faq): ?>
            <details <?= $i === 0 ? 'open' : '' ?>>
                <summary><?= e($faq['q']) ?></summary>
                <p><?= e($faq['a']) ?></p>
            </details>
            <?php endforeach; ?>
            <details>
                <summary>What is the best free image compressor?</summary>
                <p>Use a compressor that keeps width and height the same and lets you pick quality. ToolMint’s <a href="<?= e(url('image-compressor')) ?>">image compressor</a> does that for JPG, PNG, and WebP. Resize first if a site asks for exact pixels.</p>
            </details>
            <details>
                <summary>How do I merge PDF files online for free?</summary>
                <p>Open the <a href="<?= e(url('merge-pdf')) ?>">Merge PDF</a> tool, upload two or more files in order, and download one PDF. Compress afterward if email rejects the size.</p>
            </details>
            <details>
                <summary>How can I count words in an essay?</summary>
                <p>Paste the essay into the <a href="<?= e(url('word-counter')) ?>">word counter</a>. You will see words, sentences, paragraphs, and a reading-time estimate as you type.</p>
            </details>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
