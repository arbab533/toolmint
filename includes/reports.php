<?php
declare(strict_types=1);

function report_timezone(): DateTimeZone
{
    return new DateTimeZone('Asia/Karachi');
}

function report_period_bounds(string $period, string $value): array
{
    $tz = report_timezone();
    $utc = new DateTimeZone('UTC');
    if ($period === 'monthly') {
        $start = DateTimeImmutable::createFromFormat('!Y-m', $value, $tz);
        if (!$start) {
            $start = new DateTimeImmutable('first day of this month midnight', $tz);
        }
        $end = $start->modify('first day of next month');
        $label = $start->format('F Y');
    } elseif ($period === 'yearly') {
        $start = DateTimeImmutable::createFromFormat('!Y', $value, $tz);
        if (!$start) {
            $start = new DateTimeImmutable('first day of January this year midnight', $tz);
        }
        $end = $start->modify('+1 year');
        $label = $start->format('Y');
    } else {
        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $tz);
        if (!$start) {
            $start = new DateTimeImmutable('today midnight', $tz);
        }
        $end = $start->modify('+1 day');
        $label = $start->format('j F Y');
        $period = 'daily';
    }
    return [
        'period' => $period,
        'value' => $start->format($period === 'yearly' ? 'Y' : ($period === 'monthly' ? 'Y-m' : 'Y-m-d')),
        'label' => $label,
        'start' => $start,
        'end' => $end,
        'start_utc' => $start->setTimezone($utc)->format('Y-m-d H:i:s'),
        'end_utc' => $end->setTimezone($utc)->format('Y-m-d H:i:s'),
    ];
}

function report_empty_tools(): array
{
    global $TOOLS, $CATEGORIES;
    $out = [];
    foreach ($TOOLS as $slug => $tool) {
        $out[$slug] = [
            'slug' => $slug,
            'name' => $tool['name'],
            'category' => $CATEGORIES[$tool['category']] ?? $tool['category'],
            'views' => 0,
            'uses' => 0,
        ];
    }
    return $out;
}

function report_tool_counts(PDO $pdo, string $startUtc, string $endUtc): array
{
    $out = report_empty_tools();
    $stmt = $pdo->prepare(
        'SELECT slug, event, COUNT(*) AS c
         FROM tool_events
         WHERE created_at >= ? AND created_at < ?
         GROUP BY slug, event'
    );
    $stmt->execute([$startUtc, $endUtc]);
    foreach ($stmt as $row) {
        if (!isset($out[$row['slug']])) {
            continue;
        }
        if ($row['event'] === 'uses') {
            $out[$row['slug']]['uses'] = (int) $row['c'];
        } else {
            $out[$row['slug']]['views'] = (int) $row['c'];
        }
    }
    foreach ($out as &$row) {
        $row['total'] = $row['views'] + $row['uses'];
    }
    unset($row);
    uasort($out, static function ($a, $b) {
        if ($a['uses'] === $b['uses']) {
            return $b['views'] <=> $a['views'];
        }
        return $b['uses'] <=> $a['uses'];
    });
    return $out;
}

function report_series(PDO $pdo, array $bounds): array
{
    $period = $bounds['period'];
    $labels = [];
    $views = [];
    $uses = [];
    if ($period === 'daily') {
        for ($h = 0; $h < 24; $h++) {
            $key = sprintf('%02d', $h);
            $labels[] = $key . ':00';
            $views[$key] = 0;
            $uses[$key] = 0;
        }
        $sql = "SELECT DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '+05:00'), '%H') AS bucket, event, COUNT(*) AS c
                FROM tool_events WHERE created_at >= ? AND created_at < ? GROUP BY bucket, event";
    } elseif ($period === 'monthly') {
        $days = (int) $bounds['start']->format('t');
        for ($d = 1; $d <= $days; $d++) {
            $key = sprintf('%02d', $d);
            $labels[] = (string) $d;
            $views[$key] = 0;
            $uses[$key] = 0;
        }
        $sql = "SELECT DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '+05:00'), '%d') AS bucket, event, COUNT(*) AS c
                FROM tool_events WHERE created_at >= ? AND created_at < ? GROUP BY bucket, event";
    } else {
        for ($m = 1; $m <= 12; $m++) {
            $key = sprintf('%02d', $m);
            $labels[] = DateTimeImmutable::createFromFormat('!m', $key)->format('M');
            $views[$key] = 0;
            $uses[$key] = 0;
        }
        $sql = "SELECT DATE_FORMAT(CONVERT_TZ(created_at, '+00:00', '+05:00'), '%m') AS bucket, event, COUNT(*) AS c
                FROM tool_events WHERE created_at >= ? AND created_at < ? GROUP BY bucket, event";
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$bounds['start_utc'], $bounds['end_utc']]);
    foreach ($stmt as $row) {
        $key = (string) $row['bucket'];
        if ($row['event'] === 'uses' && isset($uses[$key])) {
            $uses[$key] = (int) $row['c'];
        } elseif (isset($views[$key])) {
            $views[$key] = (int) $row['c'];
        }
    }
    return [
        'labels' => $labels,
        'views' => array_values($views),
        'uses' => array_values($uses),
    ];
}

function report_sum(array $rows, string $field): int
{
    $n = 0;
    foreach ($rows as $row) {
        $n += (int) $row[$field];
    }
    return $n;
}

function report_top(array $rows, string $field): ?array
{
    $top = null;
    foreach ($rows as $row) {
        if ($top === null || $row[$field] > $top[$field]) {
            $top = $row;
        }
    }
    if ($top && $top[$field] < 1) {
        return null;
    }
    return $top;
}
