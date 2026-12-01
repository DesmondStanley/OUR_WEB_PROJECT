<?php
require 'config.php';
require_admin();
$month = date('Y-m-d H:i:s', strtotime('-30 days'));
$stats = [
    ['users', 'Members', val('SELECT COUNT(*) FROM users'), 'admin_users.php'],
    ['check', 'Active in 30 days', val('SELECT COUNT(*) FROM users WHERE last_login >= ?', [$month]), 'admin_reports.php'],
    ['calendar', 'Event registrations', val('SELECT COUNT(*) FROM registrations'), 'admin_events.php'],
    ['book', 'Lessons completed', val('SELECT COUNT(*) FROM progress WHERE completed = 1'), 'admin_reports.php'],
];
$newest = all('SELECT * FROM users ORDER BY created_at DESC, id DESC LIMIT 5');
$activity = all('SELECT a.*, u.full_name, u.avatar FROM activity a JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC, a.id DESC LIMIT 10');
$pageTitle = 'Admin overview';
require 'header.php';
page_head('Admin overview', 'Manage people, content and events.', '<a class="btn" href="admin_reports.php">View reports</a>');
if (password_verify(ADMIN_PASSWORD, (string) val('SELECT password_hash FROM users WHERE email = ?', [ADMIN_EMAIL]))) {
    echo '<div class="alert alert-error">The default administrator password is still in use. <a href="settings.php">Change it now</a>.</div>';
}
?>
<section class="stats">
    <?php foreach ($stats as [$ic, $label, $n, $href]): ?>
        <a class="card stat" href="<?= $href ?>"><span class="feature-icon"><?= icon($ic) ?></span><strong data-count="<?= (int) $n ?>"><?= (int) $n ?></strong><span><?= e($label) ?></span></a>
    <?php endforeach; ?>
</section>
<div class="columns">
    <section class="card">
        <h2>Latest activity</h2>
        <ul class="list"><?php foreach ($activity as $a): ?><li><?= avatar($a, 'sm') ?><div><span><strong><?= e($a['full_name']) ?></strong> · <?= e($a['action']) ?></span><small><?= e(time_ago($a['created_at'])) ?></small></div></li><?php endforeach; ?></ul>
    </section>
    <aside>
        <section class="card">
            <div class="section-head"><h2>Newest members</h2><a href="admin_users.php">Manage</a></div>
            <ul class="list"><?php foreach ($newest as $u): ?><li><?= avatar($u, 'sm') ?><div><a href="profile.php?id=<?= (int) $u['id'] ?>"><?= e($u['full_name']) ?></a><small>Joined <?= e(format_date($u['created_at'])) ?></small></div></li><?php endforeach; ?></ul>
        </section>
    </aside>
</div>
<?php require 'footer.php'; ?>
