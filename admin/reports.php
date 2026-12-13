<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/reports.php';
require_once __DIR__ . '/includes/layout.php';
require_admin();

$pdo = db();
$period = (string) ($_GET['period'] ?? 'daily');
if (!in_array($period, ['daily', 'monthly', 'yearly'], true)) {
    $period = 'daily';
}
$now = new DateTimeImmutable('now', report_timezone());
if ($period === 'monthly') {
    $value = (string) ($_GET['month'] ?? $now->format('Y-m'));
} elseif ($period === 'yearly') {
    $value = (string) ($_GET['year'] ?? $now->format('Y'));
} else {
    $value = (string) ($_GET['date'] ?? $now->format('Y-m-d'));
}

$bounds = report_period_bounds($period, $value);
$todayBounds = report_period_bounds('daily', $now->format('Y-m-d'));

$rows = [];
$todayRows = [];
$series = ['labels' => [], 'views' => [], 'uses' => []];
$allTime = [];
if ($pdo) {
    $rows = report_tool_counts($pdo, $bounds['start_utc'], $bounds['end_utc']);
    $todayRows = report_tool_counts($pdo, $todayBounds['start_utc'], $todayBounds['end_utc']);
    $series = report_series($pdo, $bounds);
    foreach ($pdo->query('SELECT slug, views, uses FROM tool_stats') as $stat) {
        $allTime[$stat['slug']] = $stat;
    }
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = 'tool-report-' . $bounds['period'] . '-' . $bounds['value'] . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Report', $bounds['label'], $bounds['period']]);
    fputcsv($out, ['Tool', 'Category', 'Views', 'Uses', 'Total']);
    foreach ($rows as $row) {
        fputcsv($out, [$row['name'], $row['category'], $row['views'], $row['uses'], $row['total']]);
    }
    fclose($out);
    exit;
}

$periodViews = report_sum($rows, 'views');
$periodUses = report_sum($rows, 'uses');
$todayViews = report_sum($todayRows, 'views');
$todayUses = report_sum($todayRows, 'uses');
$topPeriod = report_top($rows, 'uses') ?: report_top($rows, 'views');
$topToday = report_top($todayRows, 'uses') ?: report_top($todayRows, 'views');
$maxBar = 1;
foreach ($rows as $row) {
    $maxBar = max($maxBar, (int) $row['total']);
}

$chartJson = json_encode($series, JSON_UNESCAPED_UNICODE);
$GLOBALS['adminExtraHead'] = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>';
$GLOBALS['adminExtraScripts'] = '<script>
(function () {
    var data = ' . $chartJson . ';
    var el = document.getElementById("reportChart");
    if (!el || !window.Chart) return;
    new Chart(el, {
        type: "bar",
        data: {
            labels: data.labels,
            datasets: [
                { label: "Uses", data: data.uses, backgroundColor: "#0b6e4f" },
                { label: "Views", data: data.views, backgroundColor: "#9ec9bb" }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: "top" } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
})();
</script>';

$qs = static function (array $extra = []) use ($period, $bounds): string {
    $base = [
        'period' => $period,
        'date' => $period === 'daily' ? $bounds['value'] : '',
        'month' => $period === 'monthly' ? $bounds['value'] : '',
        'year' => $period === 'yearly' ? $bounds['value'] : '',
    ];
    return http_build_query(array_filter(array_merge($base, $extra), static fn ($v) => $v !== '' && $v !== null));
};

admin_header('Tool reports', 'reports');
?>
<p class="muted">Usage is counted when someone opens a tool (view) or runs it (use). Times are Pakistan time (UTC+5).</p>

<div class="stats stats-4">
    <div class="stat"><b><?= (int) $todayUses ?></b><span>Uses today</span></div>
    <div class="stat"><b><?= (int) $todayViews ?></b><span>Views today</span></div>
    <div class="stat"><b><?= e($topToday['name'] ?? '—') ?></b><span>Most used today<?= !empty($topToday['uses']) ? ' (' . (int) $topToday['uses'] . ')' : '' ?></span></div>
    <div class="stat"><b><?= e($topPeriod['name'] ?? '—') ?></b><span>Top in this report<?= $topPeriod ? ' (' . (int) $topPeriod['uses'] . ' uses)' : '' ?></span></div>
</div>

<form class="panel report-filters" method="get" action="<?= e(admin_url('reports.php')) ?>">
    <h2>Generate report</h2>
    <p class="panel-help">Pick daily, monthly, or yearly, then generate. You can also download CSV.</p>
    <div class="period-tabs">
        <label><input type="radio" name="period" value="daily" <?= $period === 'daily' ? 'checked' : '' ?>> Daily</label>
        <label><input type="radio" name="period" value="monthly" <?= $period === 'monthly' ? 'checked' : '' ?>> Monthly</label>
        <label><input type="radio" name="period" value="yearly" <?= $period === 'yearly' ? 'checked' : '' ?>> Yearly</label>
    </div>
    <div class="grid-3">
        <div class="field period-field" data-period="daily">
            <label for="date">Day</label>
            <input id="date" name="date" type="date" value="<?= e($period === 'daily' ? $bounds['value'] : $now->format('Y-m-d')) ?>">
        </div>
        <div class="field period-field" data-period="monthly">
            <label for="month">Month</label>
            <input id="month" name="month" type="month" value="<?= e($period === 'monthly' ? $bounds['value'] : $now->format('Y-m')) ?>">
        </div>
        <div class="field period-field" data-period="yearly">
            <label for="year">Year</label>
            <input id="year" name="year" type="number" min="2024" max="<?= (int) $now->format('Y') + 1 ?>" value="<?= e($period === 'yearly' ? $bounds['value'] : $now->format('Y')) ?>">
        </div>
    </div>
    <div class="btn-row">
        <button class="btn btn-primary" type="submit">Generate report</button>
        <a class="btn" href="<?= e(admin_url('reports.php?' . $qs(['export' => 'csv']))) ?>">Download CSV</a>
    </div>
</form>

<section class="panel">
    <h2><?= e($bounds['label']) ?></h2>
    <p class="panel-help"><?= (int) $periodUses ?> uses and <?= (int) $periodViews ?> views in this period.</p>
    <div class="chart-wrap"><canvas id="reportChart"></canvas></div>
</section>

<section class="panel">
    <h2>Tools in this period</h2>
    <table>
        <thead>
            <tr>
                <th>Tool</th>
                <th>Category</th>
                <th>Views</th>
                <th>Uses</th>
                <th>Share of uses</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <?php $pct = $periodUses > 0 ? round($row['uses'] / $periodUses * 100) : 0; ?>
            <tr>
                <td>
                    <strong><?= e($row['name']) ?></strong>
                    <div class="bar"><span style="width: <?= $maxBar ? round($row['total'] / $maxBar * 100) : 0 ?>%"></span></div>
                </td>
                <td><?= e($row['category']) ?></td>
                <td><?= (int) $row['views'] ?></td>
                <td><?= (int) $row['uses'] ?></td>
                <td><?= $pct ?>%</td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section class="panel">
    <h2>All-time totals</h2>
    <p class="panel-help">Lifetime counts stored since tracking started. Daily history needs events logged from this update onward.</p>
    <table>
        <thead>
            <tr>
                <th>Tool</th>
                <th>Views</th>
                <th>Uses</th>
            </tr>
        </thead>
        <tbody>
        <?php
        global $TOOLS;
        $lifetime = report_empty_tools();
        foreach ($allTime as $slug => $stat) {
            if (isset($lifetime[$slug])) {
                $lifetime[$slug]['views'] = (int) $stat['views'];
                $lifetime[$slug]['uses'] = (int) $stat['uses'];
            }
        }
        uasort($lifetime, static fn ($a, $b) => $b['uses'] <=> $a['uses'] ?: $b['views'] <=> $a['views']);
        foreach ($lifetime as $row):
        ?>
            <tr>
                <td><?= e($row['name']) ?></td>
                <td><?= (int) $row['views'] ?></td>
                <td><?= (int) $row['uses'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<script>
(function () {
    function syncPeriod() {
        var p = document.querySelector('input[name="period"]:checked');
        if (!p) return;
        document.querySelectorAll(".period-field").forEach(function (el) {
            el.style.display = el.getAttribute("data-period") === p.value ? "" : "none";
        });
    }
    document.querySelectorAll('input[name="period"]').forEach(function (el) {
        el.addEventListener("change", syncPeriod);
    });
    syncPeriod();
})();
</script>
<?php admin_footer(); ?>
