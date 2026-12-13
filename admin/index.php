<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/reports.php';
require_once __DIR__ . '/includes/layout.php';
require_admin();

$pdo = db();
$pageCount = 0;
$msgCount = 0;
$draftCount = 0;
$todayUses = 0;
$todayViews = 0;
$topToday = null;
if ($pdo) {
    $pageCount = (int) $pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn();
    $draftCount = (int) $pdo->query("SELECT COUNT(*) FROM pages WHERE status = 'draft'")->fetchColumn();
    $msgCount = (int) $pdo->query('SELECT COUNT(*) FROM contacts')->fetchColumn();
    $now = new DateTimeImmutable('now', report_timezone());
    $today = report_period_bounds('daily', $now->format('Y-m-d'));
    $todayRows = report_tool_counts($pdo, $today['start_utc'], $today['end_utc']);
    $todayUses = report_sum($todayRows, 'uses');
    $todayViews = report_sum($todayRows, 'views');
    $topToday = report_top($todayRows, 'uses') ?: report_top($todayRows, 'views');
}

admin_header('Dashboard', 'dashboard');
?>
<p class="muted">Manage pages, read messages, and check which tools people used today.</p>
<div class="stats stats-4">
    <div class="stat"><b><?= (int) $todayUses ?></b><span>Tool uses today</span></div>
    <div class="stat"><b><?= (int) $todayViews ?></b><span>Tool views today</span></div>
    <div class="stat"><b><?= e($topToday['name'] ?? '—') ?></b><span>Most used today</span></div>
    <div class="stat"><b><?= $pageCount ?></b><span>Pages</span></div>
</div>
<div class="btn-row">
    <a class="btn btn-primary" href="<?= e(admin_url('reports.php')) ?>">Open reports</a>
    <a class="btn" href="<?= e(admin_url('page-form.php')) ?>">Add page</a>
    <a class="btn" href="<?= e(admin_url('pages.php')) ?>">All pages</a>
    <a class="btn" href="<?= e(admin_url('messages.php')) ?>">Inbox (<?= $msgCount ?>)</a>
</div>
<?php admin_footer(); ?>
