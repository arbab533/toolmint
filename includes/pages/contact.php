<p class="muted">Ask about a tool that failed, a feature request, or a partnership. We read every message that reaches the inbox table.</p>
<?php
$sent = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));
    $token = (string) ($_POST['csrf'] ?? '');
    if (!csrf_ok($token)) {
        $error = 'Please refresh the page and try again.';
    } elseif ($name === '' || mb_strlen($name) > 120) {
        $error = 'Enter your name (max 120 characters).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif ($message === '' || mb_strlen($message) > 4000) {
        $error = 'Enter a message (max 4000 characters).';
    } else {
        $pdo = db();
        if (!$pdo) {
            $error = 'The contact database is not available. Start MySQL in XAMPP and reload.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO contacts (name, email, message) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, $message]);
            $sent = true;
        }
    }
}
?>
<?php if ($sent): ?>
    <p class="ok-msg">Thanks. Your message was saved. We will reply to the email you entered if a response is needed.</p>
<?php else: ?>
    <?php if ($error): ?><p class="alert is-on"><?= e($error) ?></p><?php endif; ?>
    <form class="form-card page-grid" method="post" action="<?= e(url('contact')) ?>">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="field">
            <label for="name">Name</label>
            <input id="name" name="name" type="text" required maxlength="120" value="<?= e($_POST['name'] ?? '') ?>">
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" required maxlength="190" value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div class="field">
            <label for="message">Message</label>
            <textarea id="message" name="message" required maxlength="4000"><?= e($_POST['message'] ?? '') ?></textarea>
        </div>
        <div>
            <button class="btn btn-primary" type="submit">Send message</button>
        </div>
    </form>
<?php endif; ?>
