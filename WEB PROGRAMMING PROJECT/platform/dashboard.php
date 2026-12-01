<?php
require 'config.php';
$me = require_login();
$id = (int) $me['id'];
$interests = csv_list($me['interests']);

// Training progress
$total     = (int) val('SELECT COUNT(*) FROM resources');
$completed = (int) val('SELECT COUNT(*) FROM progress WHERE user_id = ? AND completed = 1', [$id]);
$percent   = $total ? (int) round($completed / $total * 100) : 0;
$byTopic   = all('SELECT r.topic, COUNT(*) AS total, COALESCE(SUM(p.completed), 0) AS done
                  FROM resources r LEFT JOIN progress p ON p.resource_id = r.id AND p.user_id = ?
                  GROUP BY r.topic ORDER BY done DESC, r.topic', [$id]);
// Show the member's interests first
usort($byTopic, fn($a, $b) => in_array($b['topic'], $interests) <=> in_array($a['topic'], $interests));

$continue = all('SELECT r.*, p.completed FROM progress p JOIN resources r ON r.id = p.resource_id
                 WHERE p.user_id = ? AND p.completed = 0 ORDER BY p.updated_at DESC LIMIT 3', [$id]);

// Personalised picks: matching interests come first; started or finished items are skipped
$marks = $interests ? implode(',', array_fill(0, count($interests), '?')) : "''";
$recommended = all("SELECT * FROM resources WHERE id NOT IN (SELECT resource_id FROM progress WHERE user_id = ?)
                    ORDER BY topic IN ($marks) DESC, created_at DESC LIMIT 3", [$id, ...$interests]);
$events = all(events_sql() . " WHERE e.starts_at >= ? ORDER BY mine DESC, e.topic IN ($marks) DESC, e.starts_at LIMIT 4",
              [$id, now(), ...$interests]);
usort($events, fn($a, $b) => $a['starts_at'] <=> $b['starts_at']);

$discussions = all('SELECT p.id, p.title, p.category, u.full_name, u.avatar,
                    (SELECT COUNT(*) FROM replies WHERE post_id = p.id) AS replies
                    FROM posts p JOIN users u ON u.id = p.user_id ORDER BY p.created_at DESC LIMIT 4');
$activity = all('SELECT * FROM activity WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 5', [$id]);

$stats = [
    ['calendar', 'Events booked', val('SELECT COUNT(*) FROM registrations r JOIN events e ON e.id = r.event_id WHERE r.user_id = ? AND e.starts_at >= ?', [$id, now()]), 'events.php?view=mine'],
    ['check', 'Events attended', val('SELECT COUNT(*) FROM registrations WHERE user_id = ? AND attended = 1', [$id]), 'events.php?view=mine'],
    ['book', 'Lessons completed', $completed, 'resources.php'],
    ['link', 'Active mentorships', val("SELECT COUNT(*) FROM mentorships WHERE status = 'accepted' AND ? IN (mentor_id, mentee_id)", [$id]), 'mentorship.php'],
];
$requests = (int) val("SELECT COUNT(*) FROM mentorships WHERE mentor_id = ? AND status = 'pending'", [$id]);

$checklist = array_filter([
    'Add a profile picture'  => !$me['avatar'],
    'Write a short bio'      => $me['bio'] === '',
    'Choose your interests'  => !$interests,
]);

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$pageTitle = 'Dashboard';
require 'header.php';
?>
<section class="banner">
    <div>
        <p><?= date('l, j F') ?></p>
        <h1><?= $greeting ?>, <?= e(explode(' ', $me['full_name'])[0]) ?></h1>
        <p><?= $interests ? 'Picked for you: ' . e(implode(', ', $interests)) : 'Choose your interests to get personal recommendations.' ?></p>
        <a class="btn btn-light btn-sm" href="settings.php"><?= $interests ? 'Edit interests' : 'Choose interests' ?></a>
    </div>
    <div class="ring" style="--p: <?= $percent ?>" role="img" aria-label="<?= $percent ?>% of training completed">
        <div><strong><?= $percent ?>%</strong><span>training done</span></div>
    </div>
</section>

<?php if ($requests): ?>
    <div class="alert alert-info">You have <?= $requests ?> mentorship request<?= $requests > 1 ? 's' : '' ?> waiting. <a href="mentorship.php">Review now</a></div>
<?php endif; ?>
<?php if ($checklist): ?>
    <div class="alert alert-info"><strong>Finish your profile:</strong> <?= e(implode(' · ', array_keys($checklist))) ?>. <a href="settings.php">Complete it</a></div>
<?php endif; ?>

<section class="stats">
    <?php foreach ($stats as [$ic, $label, $n, $href]): ?>
        <a class="card stat" href="<?= $href ?>"><span class="feature-icon"><?= icon($ic) ?></span><strong data-count="<?= (int) $n ?>"><?= (int) $n ?></strong><span><?= e($label) ?></span></a>
    <?php endforeach; ?>
</section>

<div class="columns">
    <div>
        <?php if ($continue): ?>
        <section class="section">
            <div class="section-head"><h2>Continue learning</h2></div>
            <div class="grid"><?php foreach ($continue as $r) echo resource_card($r); ?></div>
        </section>
        <?php endif; ?>

        <section class="section">
            <div class="section-head"><h2>Recommended for you</h2><a href="resources.php">All resources</a></div>
            <?php if ($recommended): ?><div class="grid"><?php foreach ($recommended as $r) echo resource_card($r); ?></div>
            <?php else: echo empty_state('You are all caught up', 'New resources will appear here.'); endif; ?>
        </section>

        <section class="section">
            <div class="section-head"><h2>Upcoming events</h2><a href="events.php">All events</a></div>
            <?php if ($events): ?><div class="grid two"><?php foreach ($events as $ev) echo event_card($ev); ?></div>
            <?php else: echo empty_state('No upcoming events yet'); endif; ?>
        </section>
    </div>

    <aside>
        <section class="card">
            <h2>Training progress</h2>
            <p class="muted"><?= $completed ?> of <?= $total ?> lessons completed</p>
            <?php foreach ($byTopic as $t): $p = (int) round($t['done'] / $t['total'] * 100); ?>
                <div class="bar-row"><span><?= e($t['topic']) ?></span><span class="muted"><?= (int) $t['done'] ?>/<?= (int) $t['total'] ?></span></div>
                <div class="bar"><i style="width: <?= $p ?>%"></i></div>
            <?php endforeach; ?>
        </section>

        <section class="card">
            <div class="section-head"><h2>Community</h2><a href="forum.php">Open</a></div>
            <ul class="list">
                <?php foreach ($discussions as $d): ?>
                    <li><?= avatar($d, 'sm') ?><div><a href="post.php?id=<?= (int) $d['id'] ?>"><?= e($d['title']) ?></a><small><?= e($d['category']) ?> · <?= (int) $d['replies'] ?> <?= (int) $d['replies'] === 1 ? 'reply' : 'replies' ?></small></div></li>
                <?php endforeach; ?>
            </ul>
            <?php if (!$discussions) echo '<p class="muted">No discussions yet.</p>'; ?>
        </section>

        <section class="card">
            <h2>Your recent activity</h2>
            <ul class="timeline">
                <?php foreach ($activity as $a): ?><li><?= e($a['action']) ?><small><?= e(time_ago($a['created_at'])) ?></small></li><?php endforeach; ?>
            </ul>
            <?php if (!$activity) echo '<p class="muted">Nothing yet.</p>'; ?>
        </section>
    </aside>
</div>
<?php require 'footer.php'; ?>
