<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

$pdo = db();
if (!$pdo) {
    $error = 'MySQL is not running. Start MySQL in XAMPP, then reload.';
}

ensure_session();
if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . admin_url());
    exit;
}

$error = $error ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim((string) ($_POST['username'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');
    $token = (string) ($_POST['csrf'] ?? '');
    $_SESSION['login_tries'] = (int) ($_SESSION['login_tries'] ?? 0);
    if (!csrf_ok($token)) {
        $error = 'Please refresh the page and try again.';
    } elseif ($_SESSION['login_tries'] >= 8) {
        $error = 'Too many attempts. Close the browser and try later.';
    } elseif ($user === '' || $pass === '') {
        $error = 'Enter username and password.';
    } elseif (!$pdo) {
        $error = 'MySQL is not running. Start MySQL in XAMPP.';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([$user]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($pass, $row['password_hash'])) {
            $_SESSION['login_tries']++;
            $error = 'Wrong username or password.';
        } else {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $row['id'];
            $_SESSION['admin_user'] = $row['username'];
            unset($_SESSION['login_tries']);
            header('Location: ' . admin_url());
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Admin login | ToolMint</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(admin_url('assets/admin.css')) ?>?v=1">
</head>
<body>
<div class="login-wrap">
    <form class="login-card" method="post" action="<?= e(admin_url('login.php')) ?>">
        <h1>ToolMint admin</h1>
        <p class="muted">Sign in to add, edit, or delete page content.</p>
        <?php if ($error): ?><div class="flash flash-err"><?= e($error) ?></div><?php endif; ?>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="field">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" required autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-primary" type="submit">Sign in</button>
        <p class="muted">Default login: <strong>admin</strong> / <strong>Admin@123</strong> — change it after the first sign-in.</p>
    </form>
</div>
</body>
</html>
