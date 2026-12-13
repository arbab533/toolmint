<?php
declare(strict_types=1);

function admin_header(string $title, string $active = 'pages'): void
{
    $flash = flash_get();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= e($title) ?> | Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(admin_url('assets/admin.css')) ?>?v=3">
    <?php if (!empty($GLOBALS['adminExtraHead'])) echo $GLOBALS['adminExtraHead']; ?>
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <p class="brand">ToolMint<span>Content admin</span></p>
        <nav>
            <a class="<?= $active === 'dashboard' ? 'is-on' : '' ?>" href="<?= e(admin_url()) ?>">Dashboard</a>
            <a class="<?= $active === 'pages' ? 'is-on' : '' ?>" href="<?= e(admin_url('pages.php')) ?>">Pages</a>
            <a class="<?= $active === 'reports' ? 'is-on' : '' ?>" href="<?= e(admin_url('reports.php')) ?>">Reports</a>
            <a class="<?= $active === 'messages' ? 'is-on' : '' ?>" href="<?= e(admin_url('messages.php')) ?>">Messages</a>
            <a class="<?= $active === 'password' ? 'is-on' : '' ?>" href="<?= e(admin_url('password.php')) ?>">Password</a>
            <a href="<?= e(url()) ?>" target="_blank" rel="noopener">View site</a>
            <a href="<?= e(admin_url('logout.php')) ?>">Log out</a>
        </nav>
    </aside>
    <div class="main">
        <div class="top">
            <div>
                <h1><?= e($title) ?></h1>
            </div>
            <div class="muted">Signed in as <?= e((string) ($_SESSION['admin_user'] ?? 'admin')) ?></div>
        </div>
        <?php if ($flash): ?>
            <div class="flash <?= $flash['type'] === 'ok' ? 'flash-ok' : 'flash-err' ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>
    <?php
}

function admin_footer(): void
{
    ?>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<?php if (!empty($GLOBALS['adminExtraScripts'])) echo $GLOBALS['adminExtraScripts']; ?>
</body>
</html>
    <?php
}
