<?php
require 'config.php';
$me = require_login();
$errors = [];
$title = $body = '';
$category = in_array(input('category'), FORUM_CATEGORIES, true) ? input('category') : '';

if (is_post()) {
    verify_csrf_or_redirect('forum.php');
    $title = input('title');
    $body = input('body');
    if (mb_strlen($title) < 5 || mb_strlen($title) > 120) $errors[] = 'The title must be 5 to 120 characters.';
    if (mb_strlen($body) < 10 || mb_strlen($body) > 5000) $errors[] = 'The message must be 10 to 5000 characters.';
    if (!$category) $errors[] = 'Choose a category.';
    if (!$errors) {
        run('INSERT INTO posts (user_id, title, category, body, created_at) VALUES (?, ?, ?, ?, ?)', [$me['id'], $title, $category, $body, now()]);
        $new = (int) db()->lastInsertId();
        log_activity((int) $me['id'], 'Started a discussion');
        flash('success', 'Your discussion is live.');
        redirect("post.php?id=$new");
    }
}
$filter = is_post() ? '' : $category;
$posts = all('SELECT p.*, u.full_name, u.avatar, COUNT(r.id) AS replies, COALESCE(MAX(r.created_at), p.created_at) AS latest
              FROM posts p JOIN users u ON u.id = p.user_id LEFT JOIN replies r ON r.post_id = p.id'
              . ($filter ? ' WHERE p.category = ?' : '') . ' GROUP BY p.id ORDER BY p.pinned DESC, latest DESC', $filter ? [$filter] : []);

$pageTitle = 'Community';
require 'header.php';
page_head('Community board', 'Ask questions, share your work and help each other.');
?>
<details class="card composer" <?= $errors ? 'open' : '' ?>>
    <summary class="btn">Start a discussion</summary>
    <?php foreach ($errors as $error) echo '<div class="alert alert-error">' . e($error) . '</div>'; ?>
    <form method="post" action="forum.php">
        <?= csrf_field() ?>
        <div class="form-row">
            <div><label for="title">Title</label><input type="text" id="title" name="title" minlength="5" maxlength="120" value="<?= e($title) ?>" required></div>
            <div><label for="category">Category</label><select id="category" name="category" required><?= options(FORUM_CATEGORIES, $category) ?></select></div>
        </div>
        <label for="body">Message</label>
        <textarea id="body" name="body" rows="4" minlength="10" maxlength="5000" data-counter required><?= e($body) ?></textarea>
        <button type="submit" class="btn">Publish</button>
    </form>
</details>

<div class="toolbar">
    <nav class="tabs" aria-label="Categories">
        <a href="forum.php" class="<?= $filter ? '' : 'active' ?>">All</a>
        <?php foreach (FORUM_CATEGORIES as $c): ?><a href="?category=<?= urlencode($c) ?>" class="<?= $filter === $c ? 'active' : '' ?>"><?= e($c) ?></a><?php endforeach; ?>
    </nav>
    <div class="search"><?= icon('search') ?><input type="search" placeholder="Search discussions" data-filter="#post-list" aria-label="Search discussions"></div>
</div>
<div class="stack" id="post-list">
    <?php foreach ($posts as $p): ?>
        <a class="card post-row" href="post.php?id=<?= (int) $p['id'] ?>" data-search="<?= e($p['title'] . ' ' . $p['body'] . ' ' . $p['full_name'] . ' ' . $p['category']) ?>">
            <?= avatar($p) ?>
            <div class="grow">
                <h3><?= $p['pinned'] ? badge('Pinned', 'amber') : '' ?> <?= e($p['title']) ?></h3>
                <p><?= e(mb_strimwidth($p['body'], 0, 130, '…')) ?></p>
                <div class="meta"><?= e($p['full_name']) ?> · <?= e($p['category']) ?> · active <?= e(time_ago($p['latest'])) ?></div>
            </div>
            <div class="reply-count"><strong><?= (int) $p['replies'] ?></strong><small><?= (int) $p['replies'] === 1 ? 'reply' : 'replies' ?></small></div>
        </a>
    <?php endforeach; ?>
</div>
<div class="empty" data-no-results hidden><strong>No discussions match your search</strong></div>
<?php if (!$posts) echo empty_state('No discussions yet', 'Be the first to start one.'); ?>
<?php require 'footer.php'; ?>
