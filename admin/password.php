<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_admin();

$pdo = db();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok((string) ($_POST['csrf'] ?? ''))) {
        $errors[] = 'Please refresh the page and try again.';
    }
    $current = (string) ($_POST['current'] ?? '');
    $next = (string) ($_POST['next'] ?? '');
    $again = (string) ($_POST['again'] ?? '');
    if (strlen($next) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    }
    if ($next !== $again) {
        $errors[] = 'New password and confirmation do not match.';
    }
    if (!$pdo) {
        $errors[] = 'MySQL is not running.';
    }
    if (!$errors) {
        $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->execute([(int) $_SESSION['admin_id']]);
        $hash = (string) $stmt->fetchColumn();
        if (!$hash || !password_verify($current, $hash)) {
            $errors[] = 'Current password is wrong.';
        } else {
            $upd = $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
            $upd->execute([password_hash($next, PASSWORD_DEFAULT), (int) $_SESSION['admin_id']]);
            flash_set('ok', 'Password updated.');
            header('Location: ' . admin_url('password.php'));
            exit;
        }
    }
}

admin_header('Change password', 'password');
?>
<?php foreach ($errors as $err): ?>
    <div class="flash flash-err"><?= e($err) ?></div>
<?php endforeach; ?>
<form method="post" style="max-width:480px">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="field">
        <label for="current">Current password</label>
        <input id="current" name="current" type="password" required>
    </div>
    <div class="field">
        <label for="next">New password</label>
        <input id="next" name="next" type="password" required minlength="8">
    </div>
    <div class="field">
        <label for="again">Confirm new password</label>
        <input id="again" name="again" type="password" required minlength="8">
    </div>
    <button class="btn btn-primary" type="submit">Update password</button>
</form>
<?php admin_footer(); ?>
