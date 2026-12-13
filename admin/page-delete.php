<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_admin();

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
$row = null;
if ($pdo && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM pages WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch() ?: null;
}
if (!$row) {
    flash_set('err', 'Page not found.');
    header('Location: ' . admin_url('pages.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok((string) ($_POST['csrf'] ?? ''))) {
        flash_set('err', 'Please refresh and try again.');
        header('Location: ' . admin_url('page-delete.php?id=' . $id));
        exit;
    }
    $del = $pdo->prepare('DELETE FROM pages WHERE id = ?');
    $del->execute([$id]);
    flash_set('ok', 'Page deleted.');
    header('Location: ' . admin_url('pages.php'));
    exit;
}

admin_header('Delete page', 'pages');
?>
<p>Delete <strong><?= e($row['nav_title']) ?></strong> at /<?= e($row['slug']) ?>? This cannot be undone. The live URL will show a 404 page unless you add it again.</p>
<form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="btn-row">
        <button class="btn btn-danger" type="submit">Delete page</button>
        <a class="btn" href="<?= e(admin_url('pages.php')) ?>">Cancel</a>
    </div>
</form>
<?php admin_footer(); ?>
