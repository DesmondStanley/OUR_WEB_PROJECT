<?php
require 'config.php';
$me = require_login();
$id = (int) input('id');
$resource = one('SELECT * FROM resources WHERE id = ?', [$id]);
if (!$resource) {
    flash('error', 'That resource could not be found.');
    redirect('resources.php');
}
$progress = one('SELECT * FROM progress WHERE user_id = ? AND resource_id = ?', [$me['id'], $id]);

if (is_post()) {
    verify_csrf_or_redirect("resource.php?id=$id");
    $action = input('action');
    if (input('quiet') === '1' && $progress && $action === 'start') exit;   // background "opened the link" call
    if ($action === 'reset') {
        run('DELETE FROM progress WHERE user_id = ? AND resource_id = ?', [$me['id'], $id]);
        flash('info', 'Progress cleared.');
    } elseif ($action === 'start' || $action === 'complete') {
        run('INSERT INTO progress (user_id, resource_id, completed, updated_at) VALUES (?, ?, ?, ?)
             ON CONFLICT(user_id, resource_id) DO UPDATE SET completed = excluded.completed, updated_at = excluded.updated_at',
            [$me['id'], $id, $action === 'complete' ? 1 : 0, now()]);
        log_activity((int) $me['id'], ($action === 'complete' ? 'Completed "' : 'Started "') . $resource['title'] . '"');
        if (input('quiet') !== '1') {
            flash('success', $action === 'complete' ? 'Lesson completed. Great work!' : 'Added to "Continue learning".');
        }
    }
    redirect("resource.php?id=$id");
}

$related = all('SELECT * FROM resources WHERE topic = ? AND id <> ? LIMIT 3', [$resource['topic'], $id]);
$external = !empty($resource['external']) && $resource['url'] !== '';
$pageTitle = $resource['title'];
require 'header.php';
?>
<a class="back" href="resources.php">&larr; Library</a>
<div class="columns">
    <article class="card prose">
        <div class="chips"><?= badge($resource['topic'], 'blue') ?><?= badge($resource['level']) ?><?= badge($resource['type']) ?></div>
        <h1><?= e($resource['title']) ?></h1>
        <p class="lead"><?= e($resource['summary']) ?></p>
        <?php if ($external): ?>
            <div class="external-box">
                <span class="external-icon"><?= icon('external') ?></span>
                <div class="grow">
                    <strong>This resource is on <?= e(host_of($resource['url'])) ?></strong>
                    <small>It opens in a new tab. When you are done, come back here and mark it as completed.</small>
                </div>
                <a class="btn btn-lg" href="<?= e($resource['url']) ?>" target="_blank" rel="noopener noreferrer" data-opened="<?= $id ?>">Open website <?= icon('external') ?></a>
            </div>
            <form method="post" id="opened-form" hidden><?= csrf_field() ?><input type="hidden" name="action" value="start"><input type="hidden" name="quiet" value="1"></form>
        <?php endif; ?>
        <?= render_content($resource['body']) ?>
        <?php if (!$external && $resource['url']): ?><p><a class="btn btn-secondary" href="<?= e($resource['url']) ?>" target="_blank" rel="noopener noreferrer">Further reading <?= icon('external') ?></a></p><?php endif; ?>
    </article>
    <aside>
        <section class="card sticky">
            <h2>Your progress</h2>
            <p class="meta"><?= icon('clock') ?>About <?= (int) $resource['minutes'] ?> minutes</p>
            <?php if ($progress && $progress['completed']): ?>
                <?= badge('Completed', 'green') ?>
                <?= action_button('reset', ['id' => $id], 'Reset progress', 'btn btn-secondary btn-block') ?>
            <?php else: ?>
                <?= action_button('complete', ['id' => $id], 'Mark as completed', 'btn btn-block') ?>
                <?= $progress ? badge('In progress', 'amber') : action_button('start', ['id' => $id], 'Save for later', 'btn btn-secondary btn-block') ?>
            <?php endif; ?>
        </section>
    </aside>
</div>
<?php if ($related): ?><section class="section"><h2>Related</h2><div class="grid"><?php foreach ($related as $r) echo resource_card($r); ?></div></section><?php endif; ?>
<?php require 'footer.php'; ?>
