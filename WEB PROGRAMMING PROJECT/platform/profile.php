<?php
require 'config.php';
$me = require_login();
$id = (int) (input('id') ?: $me['id']);
$user = one('SELECT * FROM users WHERE id = ?', [$id]);
if (!$user || ($user['status'] !== 'active' && !is_admin())) {
    flash('error', 'That member could not be found.');
    redirect('members.php');
}
$own = $id === (int) $me['id'];
$events = all('SELECT e.id, e.title, e.starts_at, r.attended FROM registrations r JOIN events e ON e.id = r.event_id
               WHERE r.user_id = ? ORDER BY e.starts_at DESC LIMIT 6', [$id]);
$lessons = all('SELECT r.id, r.title, r.topic FROM progress p JOIN resources r ON r.id = p.resource_id
                WHERE p.user_id = ? AND p.completed = 1 ORDER BY p.updated_at DESC', [$id]);
$posts = all('SELECT id, title, created_at FROM posts WHERE user_id = ? ORDER BY created_at DESC LIMIT 5', [$id]);

$pageTitle = $own ? 'My profile' : $user['full_name'];
require 'header.php';
?>
<section class="card profile-hero">
    <div class="cover"></div>
    <div class="profile-body">
        <?= avatar($user, 'xl') ?>
        <div class="grow">
            <h1><?= e($user['full_name']) ?>
                <?= $user['is_mentor'] ? badge('Mentor', 'amber') : '' ?>
                <?= $user['role'] === 'admin' ? badge('Admin', 'blue') : '' ?></h1>
            <p><?= e($user['headline'] ?: 'Community member') ?></p>
            <p class="meta"><?php if ($user['location']): echo icon('pin') . e($user['location']); endif; ?> <?= icon('calendar') ?>Joined <?= e(format_date($user['created_at'], 'M Y')) ?></p>
        </div>
        <div class="actions">
            <?php if ($own): ?><a class="btn" href="settings.php">Edit profile</a>
            <?php elseif ($user['is_mentor']): ?><a class="btn" href="mentorship.php#mentor-<?= $id ?>">Request mentorship</a><?php endif; ?>
        </div>
    </div>
</section>

<div class="columns">
    <div>
        <section class="card">
            <h2>About</h2>
            <p><?= $user['bio'] ? nl2br(e($user['bio'])) : '<span class="muted">No bio yet.</span>' ?></p>
            <?php if ($user['github']): ?><p><a href="https://github.com/<?= e($user['github']) ?>" target="_blank" rel="noopener">GitHub: <?= e($user['github']) ?></a></p><?php endif; ?>
            <?php if ($own || is_admin()): ?><p class="muted">Email: <?= e($user['email']) ?> (visible only to you and admins)</p><?php endif; ?>
            <div class="chips"><?php foreach (csv_list($user['interests']) as $t) echo badge($t, 'blue'); ?></div>
        </section>
        <section class="card">
            <h2>Discussions</h2>
            <ul class="list"><?php foreach ($posts as $p): ?><li><div><a href="post.php?id=<?= (int) $p['id'] ?>"><?= e($p['title']) ?></a><small><?= e(time_ago($p['created_at'])) ?></small></div></li><?php endforeach; ?></ul>
            <?php if (!$posts) echo '<p class="muted">No discussions started yet.</p>'; ?>
        </section>
    </div>
    <aside>
        <section class="card">
            <h2>Event participation</h2>
            <ul class="list"><?php foreach ($events as $ev): ?><li><div><a href="event.php?id=<?= (int) $ev['id'] ?>"><?= e($ev['title']) ?></a><small><?= e(format_date($ev['starts_at'])) ?> · <?= $ev['attended'] ? 'Attended' : (strtotime($ev['starts_at']) > time() ? 'Registered' : 'Not marked as attended') ?></small></div></li><?php endforeach; ?></ul>
            <?php if (!$events) echo '<p class="muted">No events yet.</p>'; ?>
        </section>
        <section class="card">
            <h2>Completed lessons (<?= count($lessons) ?>)</h2>
            <ul class="list"><?php foreach ($lessons as $l): ?><li><div><a href="resource.php?id=<?= (int) $l['id'] ?>"><?= e($l['title']) ?></a><small><?= e($l['topic']) ?></small></div></li><?php endforeach; ?></ul>
            <?php if (!$lessons) echo '<p class="muted">Nothing completed yet.</p>'; ?>
        </section>
    </aside>
</div>
<?php require 'footer.php'; ?>
