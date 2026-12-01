<?php
require 'config.php';
require_login();
$members = all("SELECT * FROM users WHERE status = 'active' ORDER BY is_mentor DESC, full_name");
$pageTitle = 'Members';
require 'header.php';
page_head('Members', count($members) . ' people in the community');
?>
<div class="toolbar"><div class="search"><?= icon('search') ?><input type="search" placeholder="Search by name, place or interest" data-filter="#member-list" aria-label="Search members"></div></div>
<div class="grid" id="member-list">
    <?php foreach ($members as $m): ?>
        <a class="card member-card" href="profile.php?id=<?= (int) $m['id'] ?>" data-search="<?= e($m['full_name'] . ' ' . $m['location'] . ' ' . $m['interests'] . ' ' . $m['headline'] . ($m['is_mentor'] ? ' mentor' : '')) ?>">
            <?= avatar($m, 'lg') ?>
            <h3><?= e($m['full_name']) ?></h3>
            <p><?= e($m['headline'] ?: 'Community member') ?></p>
            <div class="chips"><?= $m['is_mentor'] ? badge('Mentor', 'amber') : '' ?><?php foreach (array_slice(csv_list($m['interests']), 0, 3) as $t) echo badge($t); ?></div>
        </a>
    <?php endforeach; ?>
</div>
<div class="empty" data-no-results hidden><strong>No members match your search</strong></div>
<?php require 'footer.php'; ?>
