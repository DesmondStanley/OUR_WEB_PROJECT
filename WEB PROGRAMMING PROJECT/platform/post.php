<?php
require 'config.php';
$me = require_login();
$id = (int) input('id');
$post = one('SELECT p.*, u.full_name, u.avatar FROM posts p JOIN users u ON u.id = p.user_id WHERE p.id = ?', [$id]);
if (!$post) {
    flash('error', 'That discussion could not be found.');
    redirect('forum.php');
}

if (is_post()) {
    verify_csrf_or_redirect("post.php?id=$id");
    $action = input('action');
    if ($action === 'reply') {
        $body = input('body');
        if ($post['locked']) {
            flash('error', 'This discussion is locked.');
        } elseif (mb_strlen($body) < 2 || mb_strlen($body) > 3000) {
            flash('error', 'A reply must be 2 to 3000 characters.');
        } else {
            run('INSERT INTO replies (post_id, user_id, body, created_at) VALUES (?, ?, ?, ?)', [$id, $me['id'], $body, now()]);
            log_activity((int) $me['id'], 'Replied to "' . $post['title'] . '"');
            flash('success', 'Reply posted.');
        }
    } elseif ($action === 'delete_post' && (is_admin() || $post['user_id'] === $me['id'])) {
        run('DELETE FROM posts WHERE id = ?', [$id]);
        flash('success', 'Discussion deleted.');
        redirect('forum.php');
    } elseif ($action === 'delete_reply') {
        // Members may delete only their own replies; admins may delete any
        run('DELETE FROM replies WHERE id = ? AND post_id = ? AND (user_id = ? OR ?)', [(int) input('reply'), $id, $me['id'], (int) is_admin()]);
        flash('success', 'Reply deleted.');
    }
    redirect("post.php?id=$id");
}

$replies = all('SELECT r.*, u.full_name, u.avatar, u.is_mentor FROM replies r JOIN users u ON u.id = r.user_id WHERE r.post_id = ? ORDER BY r.created_at, r.id', [$id]);
$pageTitle = $post['title'];
require 'header.php';
?>
<div class="thread">
    <a class="back" href="forum.php">&larr; Community board</a>
    <article class="card">
        <div class="chips"><?= badge($post['category'], 'blue') ?><?= $post['pinned'] ? badge('Pinned', 'amber') : '' ?><?= $post['locked'] ? badge('Locked', 'red') : '' ?></div>
        <h1><?= e($post['title']) ?></h1>
        <div class="byline"><?= avatar($post, 'sm') ?><a href="profile.php?id=<?= (int) $post['user_id'] ?>"><?= e($post['full_name']) ?></a><small><?= e(time_ago($post['created_at'])) ?></small></div>
        <p><?= nl2br(e($post['body'])) ?></p>
        <?php if (is_admin() || $post['user_id'] === $me['id']) echo action_button('delete_post', ['id' => $id], 'Delete discussion', 'btn btn-ghost btn-sm', 'Delete this discussion and all its replies?'); ?>
    </article>

    <h2><?= count($replies) ?> <?= count($replies) === 1 ? 'reply' : 'replies' ?></h2>
    <?php foreach ($replies as $r): ?>
        <article class="card reply">
            <div class="byline"><?= avatar($r, 'sm') ?><a href="profile.php?id=<?= (int) $r['user_id'] ?>"><?= e($r['full_name']) ?></a><?= $r['is_mentor'] ? badge('Mentor', 'amber') : '' ?><small><?= e(time_ago($r['created_at'])) ?></small></div>
            <p><?= nl2br(e($r['body'])) ?></p>
            <?php if (is_admin() || $r['user_id'] === $me['id']) echo action_button('delete_reply', ['id' => $id, 'reply' => $r['id']], 'Delete', 'btn btn-ghost btn-sm', 'Delete this reply?'); ?>
        </article>
    <?php endforeach; ?>

    <?php if ($post['locked']): ?>
        <div class="alert alert-info">This discussion is locked. No new replies can be added.</div>
    <?php else: ?>
        <form method="post" class="card" data-soft>
            <?= csrf_field() ?><input type="hidden" name="action" value="reply"><input type="hidden" name="id" value="<?= $id ?>">
            <label for="body">Your reply</label>
            <textarea id="body" name="body" rows="3" minlength="2" maxlength="3000" data-counter required></textarea>
            <button type="submit" class="btn">Post reply</button>
        </form>
    <?php endif; ?>
</div>
<?php require 'footer.php'; ?>
