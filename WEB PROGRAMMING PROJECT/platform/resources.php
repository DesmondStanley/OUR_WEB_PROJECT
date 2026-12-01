<?php
require 'config.php';
$me = require_login();
$topic = in_array(input('topic'), TOPICS, true) ? input('topic') : '';
$level = in_array(input('level'), LEVELS, true) ? input('level') : '';
$kinds = ['site' => 'Lessons on this site', 'external' => 'Links to other websites'];
$kind = isset($kinds[input('kind')]) ? input('kind') : '';

$sql = 'SELECT r.*, p.completed FROM resources r LEFT JOIN progress p ON p.resource_id = r.id AND p.user_id = ? WHERE 1 = 1';
$params = [$me['id']];
if ($topic) { $sql .= ' AND r.topic = ?'; $params[] = $topic; }
if ($level) { $sql .= ' AND r.level = ?'; $params[] = $level; }
if ($kind) { $sql .= ' AND r.external = ' . ($kind === 'external' ? 1 : 0); }
$resources = all($sql . ' ORDER BY r.created_at DESC', $params);

$pageTitle = 'Resources';
require 'header.php';
page_head('Learning library', 'Tutorials, guides and projects, including trusted links to other websites.',
    is_admin() ? '<a class="btn" href="admin_content.php">Add resource</a>' : '');
?>
<form method="get" class="toolbar">
    <div class="search"><?= icon('search') ?><input type="search" placeholder="Search the library  (press / to jump here)" data-filter="#resource-list" aria-label="Search resources"></div>
    <select name="topic" data-live="#resource-list" data-attr="topic" aria-label="Topic"><option value="">All topics</option><?= options(TOPICS, $topic) ?></select>
    <select name="level" data-live="#resource-list" data-attr="level" aria-label="Level"><option value="">All levels</option><?= options(LEVELS, $level) ?></select>
    <select name="kind" data-live="#resource-list" data-attr="kind" aria-label="Format">
        <option value="">All formats</option>
        <?php foreach ($kinds as $key => $label): ?><option value="<?= $key ?>"<?= $kind === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
    <noscript><button class="btn btn-secondary" type="submit">Filter</button></noscript>
</form>
<?php if ($resources): ?>
    <div class="grid" id="resource-list"><?php foreach ($resources as $r) echo resource_card($r); ?></div>
    <div class="empty" data-no-results hidden><strong>No resources match your search</strong><p class="muted">Try a different word or clear a filter.</p></div>
<?php else: echo empty_state('No resources match those filters', '', 'resources.php', 'Clear filters'); endif; ?>
<?php require 'footer.php'; ?>
