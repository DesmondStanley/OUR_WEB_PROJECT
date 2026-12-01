<?php
require 'config.php';
$me = require_login();
$id = (int) input('id');
$event = one(events_sql() . ' WHERE e.id = ?', [$me['id'], $id]);
if (!$event) {
    flash('error', 'That event could not be found.');
    redirect('events.php');
}
$past = strtotime($event['starts_at']) < time();

if (is_post()) {
    verify_csrf_or_redirect("event.php?id=$id");
    if ($past) {
        flash('error', 'This event has already started.');
    } elseif (input('action') === 'register' && !$event['mine']) {
        // A single statement checks capacity and books the seat, so it cannot be overbooked
        $done = run('INSERT OR IGNORE INTO registrations (event_id, user_id, registered_at)
                     SELECT ?, ?, ? WHERE (SELECT COUNT(*) FROM registrations WHERE event_id = ?) < ?',
                    [$id, $me['id'], now(), $id, $event['capacity']])->rowCount();
        if ($done) {
            log_activity((int) $me['id'], 'Registered for "' . $event['title'] . '"');
            flash('success', 'You are registered. See you there!');
        } else {
            flash('error', 'Sorry, this event is full.');
        }
    } elseif (input('action') === 'cancel' && $event['mine']) {
        run('DELETE FROM registrations WHERE event_id = ? AND user_id = ?', [$id, $me['id']]);
        log_activity((int) $me['id'], 'Cancelled registration for "' . $event['title'] . '"');
        flash('success', 'Your registration was cancelled.');
    }
    redirect("event.php?id=$id");
}

$going = all('SELECT u.id, u.full_name, u.avatar FROM registrations r JOIN users u ON u.id = r.user_id WHERE r.event_id = ? ORDER BY r.registered_at', [$id]);
$ts = strtotime($event['starts_at']);
$fill = min(100, (int) round($event['taken'] / max(1, $event['capacity']) * 100));
$pageTitle = $event['title'];
require 'header.php';
?>
<a class="back" href="events.php">&larr; All events</a>
<div class="columns">
    <article class="card prose">
        <div class="chips"><?= badge($event['type'], 'blue') ?><?= badge($event['topic']) ?></div>
        <h1><?= e($event['title']) ?></h1>
        <p><?= nl2br(e($event['description'])) ?></p>
    </article>
    <aside>
        <section class="card">
            <p class="meta"><?= icon('calendar') ?><?= date('l, j F Y', $ts) ?></p>
            <p class="meta"><?= icon('clock') ?><?= date('g:i A', $ts) ?></p>
            <p class="meta"><?= icon('pin') ?><?= e($event['location']) ?></p>
            <div class="bar-row"><span><?= (int) $event['taken'] ?> registered</span><span class="muted"><?= (int) $event['capacity'] ?> places</span></div>
            <div class="bar"><i style="width: <?= $fill ?>%"></i></div>
            <?php if ($past): ?>
                <?= $event['mine'] ? badge($event['attended'] ? 'You attended' : 'Attendance not marked', $event['attended'] ? 'green' : '') : badge('This event has ended') ?>
            <?php elseif ($event['mine']): ?>
                <?= badge("You're going", 'green') ?>
                <?= action_button('cancel', ['id' => $id], 'Cancel my registration', 'btn btn-secondary btn-block', 'Cancel your place at this event?') ?>
            <?php elseif ($event['taken'] >= $event['capacity']): ?>
                <button class="btn btn-block" disabled>Event is full</button>
            <?php else: ?>
                <?= action_button('register', ['id' => $id], 'Register for this event', 'btn btn-block') ?>
            <?php endif; ?>
        </section>
        <section class="card">
            <h2>Who's going</h2>
            <div class="avatar-stack"><?php foreach (array_slice($going, 0, 12) as $g) echo '<a href="profile.php?id=' . (int) $g['id'] . '" title="' . e($g['full_name']) . '">' . avatar($g) . '</a>'; ?></div>
            <?php if (!$going) echo '<p class="muted">Be the first to register.</p>'; ?>
        </section>
    </aside>
</div>
<?php require 'footer.php'; ?>
