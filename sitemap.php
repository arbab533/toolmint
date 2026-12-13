<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>';
$cmsPages = cms_pages('published');
$lastmod = date('Y-m-d');
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc><?= e(url()) ?></loc>
    <lastmod><?= e($lastmod) ?></lastmod>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
  </url>
<?php foreach ($CATEGORY_SEO as $row): ?>
  <url>
    <loc><?= e(url($row['slug'])) ?></loc>
    <lastmod><?= e($lastmod) ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.85</priority>
  </url>
<?php endforeach; ?>
<?php if ($cmsPages): ?>
<?php foreach ($cmsPages as $cmsPage): ?>
  <url>
    <loc><?= e(url($cmsPage['slug'])) ?></loc>
    <lastmod><?= e($lastmod) ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.5</priority>
  </url>
<?php endforeach; ?>
<?php else: ?>
<?php foreach (['about', 'contact', 'privacy', 'terms'] as $p): ?>
  <url>
    <loc><?= e(url($p)) ?></loc>
    <lastmod><?= e($lastmod) ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.5</priority>
  </url>
<?php endforeach; ?>
<?php endif; ?>
<?php foreach ($TOOLS as $slug => $tool): ?>
  <url>
    <loc><?= e(url($slug)) ?></loc>
    <lastmod><?= e($lastmod) ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.9</priority>
  </url>
<?php endforeach; ?>
</urlset>
