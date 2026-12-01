<?php
require 'config.php';
require_admin();
$errors = [];
$blank = ['id' => 0, 'title' => '', 'type' => 'Tutorial', 'topic' => 'Python', 'level' => 'Beginner', 'minutes' => 15, 'summary' => '', 'body' => '', 'url' => '', 'external' => 0];
$form = $blank;
if ($edit = (int) input('edit')) $form = one('SELECT * FROM resources WHERE id = ?', [$edit]) ?? $blank;

if (is_post()) {
    verify_csrf_or_redirect('admin_content.php');
    $action = input('action');
    $id = (int) input('id');
    if ($action === 'save') {
        $keys = ['title', 'type', 'topic', 'level', 'minutes', 'summary', 'body', 'url', 'external'];
        $form = ['id' => $id] + array_combine($keys, array_map(fn($k) => input($k), $keys));
        $form['external'] = $form['external'] === '1' ? 1 : 0;
        $minutes = (int) $form['minutes'];
        if ($form['title'] === '' || mb_strlen($form['title']) > 120) $errors[] = 'Enter a title of up to 120 characters.';
        if ($form['summary'] === '' || mb_strlen($form['summary']) > 200) $errors[] = 'Enter a summary of up to 200 characters.';
        if (!$form['external'] && $form['body'] === '') $errors[] = 'The lesson content is required.';
        if ($form['external'] && $form['url'] === '') $errors[] = 'Enter the address of the website you are linking to.';
        if (!in_array($form['type'], RESOURCE_TYPES, true) || !in_array($form['topic'], TOPICS, true) || !in_array($form['level'], LEVELS, true)) $errors[] = 'Choose a valid type, topic and level.';
        if ($minutes < 1 || $minutes > 1000) $errors[] = 'Minutes must be between 1 and 1000.';
        if ($form['url'] !== '' && !safe_url($form['url'])) $errors[] = 'The link must start with http:// or https://';
        if (!$errors) {
            $values = [$form['title'], $form['type'], $form['topic'], $form['level'], $minutes, $form['summary'], $form['body'], $form['url'], $form['external']];
            if ($id) {
                run('UPDATE resources SET title = ?, type = ?, topic = ?, level = ?, minutes = ?, summary = ?, body = ?, url = ?, external = ? WHERE id = ?', [...$values, $id]);
            } else {
                run('INSERT INTO resources (title, type, topic, level, minutes, summary, body, url, external, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$values, now()]);
            }
            flash('success', 'Resource saved.');
            redirect('admin_content.php');
        }
    } else {
        $queries = [
            'delete'      => 'DELETE FROM resources WHERE id = ?',
            'delete_post' => 'DELETE FROM posts WHERE id = ?',
            'pin'         => 'UPDATE posts SET pinned = 1 - pinned WHERE id = ?',
            'lock'        => 'UPDATE posts SET locked = 1 - locked WHERE id = ?',
        ];
        if (isset($queries[$action])) {
            run($queries[$action], [$id]);
            flash('success', 'Content updated.');
        }
        redirect('admin_content.php');
    }
}
$resources = all('SELECT r.*, COALESCE(SUM(p.completed), 0) AS completions FROM resources r LEFT JOIN progress p ON p.resource_id = r.id GROUP BY r.id ORDER BY r.created_at DESC');
$posts = all('SELECT p.*, u.full_name FROM posts p JOIN users u ON u.id = p.user_id ORDER BY p.created_at DESC');
$pageTitle = 'Manage content';
require 'header.php';
page_head('Manage content', 'Learning resources and community discussions.');
foreach ($errors as $error) echo '<div class="alert alert-error">' . e($error) . '</div>';
?>
<details class="card composer" <?= $form['id'] || $errors ? 'open' : '' ?>>
    <summary class="btn"><?= $form['id'] ? 'Editing resource' : 'New resource' ?></summary>
    <form method="post" action="admin_content.php">
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
        <label for="external">What kind of resource is this?</label>
        <select id="external" name="external" data-kind-toggle>
            <option value="0"<?= empty($form['external']) ? ' selected' : '' ?>>Lesson written on this site</option>
            <option value="1"<?= !empty($form['external']) ? ' selected' : '' ?>>Link to another website</option>
        </select>
        <label for="title">Title</label><input type="text" id="title" name="title" maxlength="120" value="<?= e($form['title']) ?>" required>
        <div class="form-row">
            <div><label for="type">Type</label><select id="type" name="type"><?= options(RESOURCE_TYPES, $form['type']) ?></select></div>
            <div><label for="topic">Topic</label><select id="topic" name="topic"><?= options(TOPICS, $form['topic']) ?></select></div>
            <div><label for="level">Level</label><select id="level" name="level"><?= options(LEVELS, $form['level']) ?></select></div>
            <div><label for="minutes">Minutes</label><input type="number" id="minutes" name="minutes" min="1" max="1000" value="<?= e($form['minutes']) ?>" required></div>
        </div>
        <label for="summary">Summary</label><input type="text" id="summary" name="summary" maxlength="200" value="<?= e($form['summary']) ?>" required>
        <label for="body" data-kind-label="body" data-lesson="Lesson content" data-website="Short description (optional)">Lesson content</label>
        <textarea id="body" name="body" rows="8"><?= e($form['body']) ?></textarea>
        <small class="muted">Start a line with "## " for a heading or "- " for a list. Wrap code in ``` marks.</small>
        <label for="url" data-kind-label="url" data-lesson="Further reading link (optional)" data-website="Website address (required)">Further reading link (optional)</label>
        <input type="url" id="url" name="url" placeholder="https://example.com/page" value="<?= e($form['url']) ?>">
        <small class="muted" data-kind-help hidden>Members will see a card for this website and an “Open website” button that opens it in a new tab.</small>
        <button type="submit" class="btn">Save resource</button>
        <?php if ($form['id']): ?><a class="btn btn-ghost" href="admin_content.php">Cancel</a><?php endif; ?>
    </form>
</details>

<section class="card table-wrap">
    <h2>Resources</h2>
    <table><thead><tr><th>Title</th><th>Topic</th><th>Level</th><th>Completions</th><th>Actions</th></tr></thead>
    <tbody><?php foreach ($resources as $r): ?>
        <tr><td><a href="resource.php?id=<?= (int) $r['id'] ?>"><?= e($r['title']) ?></a><small><?= e($r['type']) ?><?= $r['external'] ? ' · Website: ' . e(host_of($r['url'])) : '' ?></small></td><td><?= e($r['topic']) ?></td><td><?= e($r['level']) ?></td><td><?= (int) $r['completions'] ?></td>
            <td class="row-actions"><a class="btn btn-secondary btn-sm" href="?edit=<?= (int) $r['id'] ?>">Edit</a><?= action_button('delete', ['id' => $r['id']], 'Delete', 'btn btn-danger btn-sm', 'Delete this resource?') ?></td></tr>
    <?php endforeach; ?></tbody></table>
</section>

<section class="card table-wrap">
    <h2>Discussions</h2>
    <table><thead><tr><th>Title</th><th>Author</th><th>Posted</th><th>Moderation</th></tr></thead>
    <tbody><?php foreach ($posts as $p): $f = ['id' => $p['id']]; ?>
        <tr><td><a href="post.php?id=<?= (int) $p['id'] ?>"><?= e($p['title']) ?></a><small><?= e($p['category']) ?></small></td><td><?= e($p['full_name']) ?></td><td><?= e(format_date($p['created_at'])) ?></td>
            <td class="row-actions">
                <?= action_button('pin', $f, $p['pinned'] ? 'Unpin' : 'Pin', 'btn btn-secondary btn-sm') ?>
                <?= action_button('lock', $f, $p['locked'] ? 'Unlock' : 'Lock', 'btn btn-secondary btn-sm') ?>
                <?= action_button('delete_post', $f, 'Delete', 'btn btn-danger btn-sm', 'Delete this discussion?') ?></td></tr>
    <?php endforeach; ?></tbody></table>
</section>
<?php require 'footer.php'; ?>
