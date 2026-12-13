<?php
declare(strict_types=1);
http_response_code(404);
require_once __DIR__ . '/includes/functions.php';
$meta = page_meta([
    'title' => 'Page not found | ' . SITE_NAME,
    'description' => 'That page is missing. Browse free image, PDF, SEO, text, and calculator tools on ToolMint.',
    'robots' => 'noindex,follow',
    'canonical' => url(),
]);
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero wrap">
    <h1>Page not found</h1>
    <p class="lead">That URL is not a ToolMint tool or page. Open the <a href="<?= e(url()) ?>">full tools list</a> and search by name.</p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
