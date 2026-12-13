<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_admin();

$pdo = db();
$messages = [];
if ($pdo) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok((string) ($_POST['csrf'] ?? ''))) {
        $mid = (int) ($_POST['id'] ?? 0);
        if ($mid > 0) {
            $pdo->prepare('DELETE FROM contacts WHERE id = ?')->execute([$mid]);
            flash_set('ok', 'Message deleted.');
            header('Location: ' . admin_url('messages.php'));
            exit;
        }
    }
    $messages = $pdo->query('SELECT * FROM contacts ORDER BY created_at DESC LIMIT 100')->fetchAll();
}

admin_header('Messages', 'messages');
?>
<p class="muted">Contact form submissions. Newest first.</p>
<table>
    <thead>
        <tr>
            <th>When</th>
            <th>From</th>
            <th>Message</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$messages): ?>
        <tr><td colspan="4">No messages yet.</td></tr>
    <?php endif; ?>
    <?php foreach ($messages as $msg): ?>
        <tr>
            <td><?= e((string) $msg['created_at']) ?></td>
            <td><?= e($msg['name']) ?><br><span class="muted"><?= e($msg['email']) ?></span></td>
            <td><?= nl2br(e($msg['message'])) ?></td>
            <td>
                <form method="post" onsubmit="return confirm('Delete this message?');">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
                    <button class="btn btn-danger" type="submit">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php admin_footer(); ?>
