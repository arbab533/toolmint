<?php
declare(strict_types=1);
if (!isset($meta)) {
    $meta = page_meta();
}
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($meta['title']) ?></title>
    <meta name="description" content="<?= e($meta['description']) ?>">
    <?php if (!empty($meta['keywords'])): ?>
    <meta name="keywords" content="<?= e($meta['keywords']) ?>">
    <?php endif; ?>
    <meta name="robots" content="<?= e($meta['robots'] ?? 'index,follow') ?>">
    <meta name="author" content="<?= e($meta['author'] ?? SITE_NAME) ?>">
    <meta name="theme-color" content="#0b6e4f">
    <link rel="canonical" href="<?= e($meta['canonical']) ?>">
    <link rel="alternate" type="text/plain" title="LLM content" href="<?= e(url('llms.txt')) ?>">
    <link rel="sitemap" type="application/xml" href="<?= e(url('sitemap.xml')) ?>">
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="apple-touch-icon" href="<?= e(asset('img/favicon.svg')) ?>">
    <link rel="alternate" hreflang="en" href="<?= e($meta['canonical']) ?>">
    <link rel="alternate" hreflang="x-default" href="<?= e($meta['canonical']) ?>">
    <meta property="og:locale" content="<?= e($meta['locale'] ?? 'en_US') ?>">
    <meta property="og:type" content="<?= e($meta['type'] ?? 'website') ?>">
    <meta property="og:site_name" content="<?= e(SITE_NAME) ?>">
    <meta property="og:title" content="<?= e($meta['og_title'] ?: $meta['title']) ?>">
    <meta property="og:description" content="<?= e($meta['og_description'] ?: $meta['description']) ?>">
    <meta property="og:url" content="<?= e($meta['canonical']) ?>">
    <?php
    $ogImage = $meta['og_image'] ?: seo_og_image();
    $twImage = $meta['twitter_image'] ?: $ogImage;
    ?>
    <?php if ($ogImage): ?>
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta property="og:image:alt" content="<?= e($meta['og_image_alt'] ?: SITE_NAME) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <?php endif; ?>
    <meta name="twitter:card" content="<?= e($meta['twitter_card'] ?? 'summary_large_image') ?>">
    <meta name="twitter:title" content="<?= e($meta['twitter_title'] ?: ($meta['og_title'] ?: $meta['title'])) ?>">
    <meta name="twitter:description" content="<?= e($meta['twitter_description'] ?: ($meta['og_description'] ?: $meta['description'])) ?>">
    <?php if ($twImage): ?>
    <meta name="twitter:image" content="<?= e($twImage) ?>">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,560;9..144,700&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>?v=8">
    <?php if (!empty($extraHead)) echo $extraHead; ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
    <div class="wrap header-inner">
        <a class="logo" href="<?= e(url()) ?>" aria-label="<?= e(SITE_NAME) ?> home">
            <span class="logo-mark" aria-hidden="true">tm</span>
            <span class="logo-text"><?= e(SITE_NAME) ?></span>
        </a>
        <div class="search-wrap header-search">
            <form class="search-box search-box-sm" role="search" method="get" action="<?= e(url()) ?>">
                <?= icon_svg('search') ?>
                <label class="visually-hidden hidden" for="headerSearch">Search tools</label>
                <input id="headerSearch" name="q" type="search" placeholder="Search tools…" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="headerSuggest" aria-haspopup="listbox">
            </form>
            <ul id="headerSuggest" class="suggest-list" role="listbox" hidden></ul>
        </div>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">Menu</button>
        <nav id="site-nav" class="site-nav" aria-label="Primary">
            <a href="<?= e(url()) ?>">All tools</a>
            <a href="<?= e(category_url('text')) ?>">Text</a>
            <a href="<?= e(category_url('image')) ?>">Image</a>
            <a href="<?= e(category_url('pdf')) ?>">PDF</a>
            <a href="<?= e(category_url('developer')) ?>">Developer</a>
            <a href="<?= e(category_url('calculators')) ?>">Calculators</a>
            <a href="<?= e(category_url('seo')) ?>">SEO</a>
            <a href="<?= e(category_url('design')) ?>">Design</a>
            <a href="<?= e(category_url('social')) ?>">Social</a>
            <a href="<?= e(category_url('generators')) ?>">Generators</a>
            <?php
            $headerPages = cms_nav_pages('header');
            if ($headerPages):
                foreach ($headerPages as $navPage): ?>
                    <a href="<?= e(url($navPage['slug'])) ?>"><?= e($navPage['nav_title']) ?></a>
                <?php endforeach;
            else: ?>
                <a href="<?= e(url('about')) ?>">About</a>
                <a href="<?= e(url('contact')) ?>">Contact</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main id="main">
