<?php
require 'config.php';
require_admin();
$errors = [];
$blank = ['id' => 0, 'title' => '', 'type' => 'Workshop', 'topic' => 'Python', 'description' => '', 'location' => '', 'starts_at' => '', 'capacity' => 30];
$form = $blank;
if ($edit = (int) input('edit')) $form = one('SELECT * FROM events WHERE id = ?', [$edit]) ?? $blank;

if (is_post()) {
    verify_csrf_or_redirect('admin_events.php');
    $action = input('action');
    $id = (int) input('id');
    if ($action === 'save') {
        $form = ['id' => $id] + array_map(fn($k) => input($k), array_combine($k = ['title', 'type', 'topic', 'description', 'location', 'starts_at', 'capacity'], $k));
        $time = DateTime::createFromFormat('Y-m-d\TH:i', $form['starts_at']);
        $capacity = (int) $form['capacity'];
        if ($form['title'] === '' || mb_strlen($form['title']) > 120) $errors[] = 'Enter a title of up to 120 characters.';
        if (!in_array($form['type'], EVENT_TYPES, true) || !in_array($form['topic'], TOPICS, true)) $errors[] = 'Choose a valid type and topic.';
        if ($form['description'] === '' || $form['location'] === '') $errors[] = 'Description and location are required.';
        if (!$time) $errors[] = 'Choose a valid date and time.';
        if ($capacity < 1 || $capacity > 5000) $errors[] = 'Capacity must be between 1 and 5000.';
        if (!$errors) {
            $values = [$form['title'], $form['type'], $form['topic'], $form['description'], $form['location'], $time->format('Y-m-d H:i:00'), $capacity];
            if ($id) {
                run('UPDATE events SET title = ?, type = ?, topic = ?, description = ?, location = ?, starts_at = ?, capacity = ? WHERE id = ?', [...$values, $id]);
            } else {
                run('INSERT INTO events (title, type, topic, description, location, starts_at, capacity, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [...$values, now()]);
            }
            flash('success', 'Event saved.');
            redirect('admin_events.php');
        }
    } elseif ($action === 'delete') {
        run('DELETE FROM events WHERE id = ?', [$id]);
        flash('success', 'Event deleted.');
        redirect('admin_events.php');
    } elseif ($action === 'attendance') {
        // Attendance can only be recorded once an event has started
        run('UPDATE registrations SET attended = 1 - attended WHERE event_id = ? AND user_id = ?
             AND EXISTS (SELECT 1 FROM events WHERE id = ? AND starts_at <= ?)', [$id, (int) input('user'), $id, now()]);
        flash('success', 'Attendance updated.');
        redirect("admin_events.php?attendees=$id");
    }
}

$viewing = ($a = (int) input('attendees')) ? one('SELECT * FROM events WHERE id = ?', [$a]) : null;
$events = all('SELECT e.*, COUNT(r.user_id) AS taken, COALESCE(SUM(r.attended), 0) AS attended
               FROM events e LEFT JOIN registrations r ON r.event_id = e.id GROUP BY e.id ORDER BY e.starts_at DESC');
$dtValue = $form['starts_at'] ? str_replace(' ', 'T', substr($form['starts_at'], 0, 16)) : '';
$pageTitle = 'Manage events';
require 'header.php';
page_head('Manage events', 'Create events and record attendance.');
foreach ($errors as $error) echo '<div class="alert alert-error">' . e($error) . '</div>';
?>
<?php if ($viewing): $people = all('SELECT u.*, r.attended, r.registered_at FROM registrations r JOIN users u ON u.id = r.user_id WHERE r.event_id = ? ORDER BY u.full_name', [$viewing['id']]); $started = strtotime($viewing['starts_at']) <= time(); ?>
<section class="card table-wrap">
    <div class="section-head"><h2>Attendees: <?= e($viewing['title']) ?></h2><a href="admin_events.php">Close</a></div>
    <?php if (!$started) echo '<p class="muted">Attendance can be marked once the event starts.</p>'; ?>
    <table>
        <thead><tr><th>Name</th><th>Email</th><th>Registered</th><th>Attendance</th></tr></thead>
        <tbody><?php foreach ($people as $p): ?>
            <tr><td><?= e($p['full_name']) ?></td><td><?= e($p['email']) ?></td><td><?= e(format_date($p['registered_at'])) ?></td>
                <td><?= $p['attended'] ? badge('Attended', 'green') : badge('Not marked') ?>
                    <?php if ($started) echo action_button('attendance', ['id' => $viewing['id'], 'user' => $p['id']], $p['attended'] ? 'Undo' : 'Mark attended', 'btn btn-secondary btn-sm'); ?></td></tr>
        <?php endforeach; ?></tbody>
    </table>
    <?php if (!$people) echo '<p class="muted">No registrations yet.</p>'; ?>
</section>
<?php endif; ?>

<details class="card composer" <?= $form['id'] || $errors ? 'open' : '' ?>>
    <summary class="btn"><?= $form['id'] ? 'Editing event' : 'New event' ?></summary>
    <form method="post" action="admin_events.php">
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
        <label for="title">Title</label><input type="text" id="title" name="title" maxlength="120" value="<?= e($form['title']) ?>" required>
        <div class="form-row">
            <div><label for="type">Type</label><select id="type" name="type"><?= options(EVENT_TYPES, $form['type']) ?></select></div>
            <div><label for="topic">Topic</label><select id="topic" name="topic"><?= options(TOPICS, $form['topic']) ?></select></div>
        </div>
        <div class="form-row">
            <div><label for="starts_at">Date and time</label><input type="datetime-local" id="starts_at" name="starts_at" value="<?= e($dtValue) ?>" required></div>
            <div><label for="capacity">Capacity</label><input type="number" id="capacity" name="capacity" min="1" max="5000" value="<?= e($form['capacity']) ?>" required></div>
        </div>
        <label for="location">Location</label><input type="text" id="location" name="location" maxlength="150" value="<?= e($form['location']) ?>" required>
        <label for="description">Description</label><textarea id="description" name="description" rows="4" required><?= e($form['description']) ?></textarea>
        <button type="submit" class="btn">Save event</button>
        <?php if ($form['id']): ?><a class="btn btn-ghost" href="admin_events.php">Cancel</a><?php endif; ?>
    </form>
</details>

<div class="card table-wrap">
    <table>
        <thead><tr><th>Event</th><th>Date</th><th>Registered</th><th>Attended</th><th>Actions</th></tr></thead>
        <tbody><?php foreach ($events as $ev): ?>
            <tr><td><a href="event.php?id=<?= (int) $ev['id'] ?>"><?= e($ev['title']) ?></a><small><?= e($ev['type']) ?> · <?= e($ev['location']) ?></small></td>
                <td><?= e(format_date($ev['starts_at'], 'j M Y, g:i A')) ?></td>
                <td><?= (int) $ev['taken'] ?>/<?= (int) $ev['capacity'] ?></td>
                <td><?= (int) $ev['attended'] ?></td>
                <td class="row-actions">
                    <a class="btn btn-secondary btn-sm" href="?attendees=<?= (int) $ev['id'] ?>">Attendees</a>
                    <a class="btn btn-secondary btn-sm" href="?edit=<?= (int) $ev['id'] ?>">Edit</a>
                    <?= action_button('delete', ['id' => $ev['id']], 'Delete', 'btn btn-danger btn-sm', 'Delete this event and its registrations?') ?>
                </td></tr>
        <?php endforeach; ?></tbody>
    </table>
</div>
<?php require 'footer.php'; ?>
