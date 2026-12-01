<?php
require 'config.php';
require_admin();

$engagement = all("SELECT u.id, u.full_name, u.email, u.last_login, u.avatar,
    (SELECT COUNT(*) FROM registrations WHERE user_id = u.id) AS registrations,
    (SELECT COUNT(*) FROM registrations WHERE user_id = u.id AND attended = 1) AS attended,
    (SELECT COUNT(*) FROM progress WHERE user_id = u.id AND completed = 1) AS lessons,
    (SELECT COUNT(*) FROM posts WHERE user_id = u.id) AS posts,
    (SELECT COUNT(*) FROM replies WHERE user_id = u.id) AS replies
    FROM users u WHERE u.role = 'member'");
// Engagement score: attending counts most, then lessons and discussions
foreach ($engagement as &$row) {
    $row['score'] = $row['attended'] * 5 + $row['lessons'] * 3 + $row['posts'] * 3 + $row['replies'] * 2 + $row['registrations'];
}
unset($row);
usort($engagement, fn($a, $b) => $b['score'] <=> $a['score']);

$events = all('SELECT e.title, e.type, e.starts_at, e.capacity, COUNT(r.user_id) AS registered, COALESCE(SUM(r.attended), 0) AS attended
    FROM events e LEFT JOIN registrations r ON r.event_id = e.id GROUP BY e.id ORDER BY e.starts_at');

// CSV downloads
if ($export = input('export')) {
    $reports = [
        'engagement' => [['Name', 'Email', 'Last login', 'Registrations', 'Attended', 'Lessons', 'Posts', 'Replies', 'Score'],
            array_map(fn($r) => [$r['full_name'], $r['email'], $r['last_login'], $r['registrations'], $r['attended'], $r['lessons'], $r['posts'], $r['replies'], $r['score']], $engagement)],
        'events' => [['Event', 'Type', 'Date', 'Capacity', 'Registered', 'Attended'], array_map('array_values', $events)],
    ];
    if (isset($reports[$export])) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $export . '-report-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        foreach ([$reports[$export][0], ...$reports[$export][1]] as $line) {
            // Stop spreadsheet programs treating member-supplied text as a formula
            $line = array_map(fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v, $line);
            fputcsv($out, $line, ',', '"', '');
        }
        exit;
    }
}

// New members in each of the last six months
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $start = strtotime("first day of -$i months");
    $months[date('M', $start)] = (int) val('SELECT COUNT(*) FROM users WHERE substr(created_at, 1, 7) = ?', [date('Y-m', $start)]);
}
$maxMonth = max(1, ...array_values($months));

$members = (int) val("SELECT COUNT(*) FROM users WHERE role = 'member'");
$engaged = count(array_filter($engagement, fn($r) => $r['score'] > 0));
$past = array_filter($events, fn($e) => strtotime($e['starts_at']) <= time());
$pastReg = array_sum(array_column($past, 'registered'));
$summary = [
    'Members engaged'     => ($members ? round($engaged / $members * 100) : 0) . '%',
    'Attendance rate'     => ($pastReg ? round(array_sum(array_column($past, 'attended')) / $pastReg * 100) : 0) . '%',
    'Posts and replies'   => (int) val('SELECT (SELECT COUNT(*) FROM posts) + (SELECT COUNT(*) FROM replies)'),
    'Active mentorships'  => (int) val("SELECT COUNT(*) FROM mentorships WHERE status = 'accepted'"),
];
$topics = all('SELECT r.topic AS label, COALESCE(SUM(p.completed), 0) AS n FROM resources r LEFT JOIN progress p ON p.resource_id = r.id GROUP BY r.topic ORDER BY n DESC');
$maxTopic = max(1, ...array_column($topics, 'n') ?: [1]);

$pageTitle = 'Reports';
require 'header.php';
page_head('Reports and analytics', 'Member engagement and participation, as of ' . date('j M Y'),
    '<a class="btn" href="?export=engagement">Export members CSV</a><a class="btn btn-secondary" href="?export=events">Export events CSV</a><button type="button" class="btn btn-secondary" data-print>Print</button>');
?>
<section class="stats"><?php foreach ($summary as $label => $v): ?><div class="card stat"><strong><?= e($v) ?></strong><span><?= e($label) ?></span></div><?php endforeach; ?></section>

<div class="grid report">
    <section class="card">
        <h2>New accounts, last 6 months</h2>
        <div class="chart" role="img" aria-label="<?= e(implode(', ', array_map(fn($m, $n) => "$m: $n", array_keys($months), $months))) ?>">
            <?php foreach ($months as $m => $n): ?><div><span><?= $n ?></span><i style="height: <?= round($n / $maxMonth * 75) ?>%"></i><small><?= $m ?></small></div><?php endforeach; ?>
        </div>
    </section>
    <section class="card">
        <h2>Lesson completions by topic</h2>
        <?php foreach ($topics as $t): ?><div class="bar-row"><span><?= e($t['label']) ?></span><span class="muted"><?= (int) $t['n'] ?></span></div><div class="bar"><i style="width: <?= round($t['n'] / $maxTopic * 100) ?>%"></i></div><?php endforeach; ?>
    </section>
</div>

<section class="card table-wrap">
    <h2>Event participation</h2>
    <table><thead><tr><th>Event</th><th>Date</th><th>Registered</th><th>Attended</th><th>Fill rate</th></tr></thead>
    <tbody><?php foreach ($events as $ev): ?><tr><td><?= e($ev['title']) ?></td><td><?= e(format_date($ev['starts_at'])) ?></td><td><?= (int) $ev['registered'] ?></td>
        <td><?= strtotime($ev['starts_at']) <= time() ? (int) $ev['attended'] : '—' ?></td><td><?= round($ev['registered'] / max(1, $ev['capacity']) * 100) ?>%</td></tr><?php endforeach; ?></tbody></table>
</section>

<section class="card table-wrap">
    <h2>Member engagement</h2>
    <p class="muted">Score = attended × 5 + lessons × 3 + posts × 3 + replies × 2 + registrations</p>
    <table><thead><tr><th>Member</th><th>Registrations</th><th>Attended</th><th>Lessons</th><th>Posts</th><th>Replies</th><th>Last login</th><th>Score</th></tr></thead>
    <tbody><?php foreach ($engagement as $r): ?><tr><td><a href="profile.php?id=<?= (int) $r['id'] ?>"><?= e($r['full_name']) ?></a></td><td><?= (int) $r['registrations'] ?></td><td><?= (int) $r['attended'] ?></td><td><?= (int) $r['lessons'] ?></td><td><?= (int) $r['posts'] ?></td><td><?= (int) $r['replies'] ?></td><td><?= e(time_ago($r['last_login'])) ?></td><td><strong><?= (int) $r['score'] ?></strong></td></tr><?php endforeach; ?></tbody></table>
</section>
<?php require 'footer.php'; ?>
