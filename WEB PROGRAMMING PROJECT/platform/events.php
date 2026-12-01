<?php
require 'config.php';
$me = require_login();
$views = ['upcoming' => 'Upcoming', 'mine' => 'My events', 'past' => 'Past'];
$view = isset($views[input('view')]) ? input('view') : 'upcoming';
$type = in_array(input('type'), EVENT_TYPES, true) ? input('type') : '';

$where = ['upcoming' => 'e.starts_at >= ?', 'past' => 'e.starts_at < ?', 'mine' => 'm.user_id IS NOT NULL AND ? IS NOT NULL'][$view];
$params = [$me['id'], now()];
if ($type) { $where .= ' AND e.type = ?'; $params[] = $type; }
$events = all(events_sql() . " WHERE $where ORDER BY e.starts_at " . ($view === 'upcoming' ? 'ASC' : 'DESC'), $params);

$pageTitle = 'Events';
require 'header.php';
page_head('Events and workshops', 'Reserve your place and track your participation.',
    is_admin() ? '<a class="btn" href="admin_events.php">Add event</a>' : '');
?>
<div class="toolbar">
    <nav class="tabs" aria-label="Event views">
        <?php foreach ($views as $key => $label): ?><a href="?view=<?= $key ?>" class="<?= $view === $key ? 'active' : '' ?>"><?= $label ?></a><?php endforeach; ?>
    </nav>
    <form method="get">
        <input type="hidden" name="view" value="<?= e($view) ?>">
        <select name="type" data-live="#event-list" data-attr="type" aria-label="Event type"><option value="">All types</option><?= options(EVENT_TYPES, $type) ?></select>
    </form>
    <div class="search"><?= icon('search') ?><input type="search" placeholder="Search events" data-filter="#event-list" aria-label="Search events"></div>
</div>
<?php if ($events): ?>
    <div class="grid two" id="event-list"><?php foreach ($events as $ev) echo event_card($ev); ?></div>
    <div class="empty" data-no-results hidden><strong>No events match your search</strong></div>
<?php else: echo empty_state($view === 'mine' ? 'You have not registered for any events yet' : 'No events here yet', '', $view === 'mine' ? 'events.php' : '', 'Browse upcoming events'); endif; ?>
<?php require 'footer.php'; ?>
