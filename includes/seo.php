<?php
declare(strict_types=1);

function seo_len(string $text): int
{
    return function_exists('mb_strlen') ? (int) mb_strlen($text) : strlen($text);
}

function seo_clip(string $text, int $max): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    if ($max < 8 || seo_len($text) <= $max) {
        return $text;
    }
    $cut = function_exists('mb_substr') ? mb_substr($text, 0, $max - 1) : substr($text, 0, $max - 1);
    $space = function_exists('mb_strrpos') ? mb_strrpos($cut, ' ') : strrpos($cut, ' ');
    if ($space !== false && $space > (int) ($max * 0.55)) {
        $cut = function_exists('mb_substr') ? mb_substr($cut, 0, $space) : substr($cut, 0, $space);
    }
    return rtrim($cut, " \t.,;:-") . '…';
}

function seo_og_image(): string
{
    return url('og.png');
}

function seo_title(string $title): string
{
    $title = trim($title);
    if ($title === '') {
        return SITE_NAME . ' — ' . SITE_TAGLINE;
    }
    if (stripos($title, SITE_NAME) === false) {
        $withBrand = $title . ' | ' . SITE_NAME;
        if (seo_len($withBrand) <= 70) {
            $title = $withBrand;
        }
    }
    return seo_clip($title, 70);
}

function category_path(string $key): string
{
    global $CATEGORY_SEO;
    return (string) ($CATEGORY_SEO[$key]['slug'] ?? $key);
}

function category_url(string $key): string
{
    return url(category_path($key));
}

function get_category_page(string $slug): ?array
{
    global $CATEGORY_SEO, $CATEGORIES;
    foreach ($CATEGORY_SEO as $key => $row) {
        if (($row['slug'] ?? '') === $slug) {
            $row['key'] = $key;
            $row['label'] = $CATEGORIES[$key] ?? $row['h1'];
            return $row;
        }
    }
    return null;
}
