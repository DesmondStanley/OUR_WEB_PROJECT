<?php
require 'config.php';
$me = require_login();
$id = (int) $me['id'];

if (is_post()) {
    verify_csrf_or_redirect('mentorship.php');
    $action = input('action');

    if ($action === 'request') {
        $mentor = one("SELECT * FROM users WHERE id = ? AND is_mentor = 1 AND status = 'active'", [(int) input('mentor')]);
        $goal = input('goal');
        if (!$mentor || (int) $mentor['id'] === $id) {
            flash('error', 'That mentor is not available.');
        } elseif (mb_strlen($goal) < 10 || mb_strlen($goal) > 500) {
            flash('error', 'Describe your goal in 10 to 500 characters.');
        } elseif (val("SELECT COUNT(*) FROM mentorships WHERE mentor_id = ? AND mentee_id = ? AND status IN ('pending', 'accepted')", [$mentor['id'], $id])) {
            flash('info', 'You already have a request or connection with this mentor.');
        } else {
            run('INSERT INTO mentorships (mentor_id, mentee_id, goal, created_at) VALUES (?, ?, ?, ?)', [$mentor['id'], $id, $goal, now()]);
            log_activity($id, 'Requested mentorship from ' . $mentor['full_name']);
            flash('success', 'Request sent to ' . $mentor['full_name'] . '.');
        }
    } else {
        // Every other action must belong to a connection that involves this member
        $m = one('SELECT * FROM mentorships WHERE id = ? AND ? IN (mentor_id, mentee_id)', [(int) input('connection'), $id]);
        $isMentor = $m && (int) $m['mentor_id'] === $id;
        $transitions = [
            'accept'  => ['pending', 'accepted', $isMentor],
            'decline' => ['pending', 'declined', $isMentor],
            'withdraw'=> ['pending', 'ended', !$isMentor],
            'end'     => ['accepted', 'ended', true],
        ];
        if ($m && isset($transitions[$action]) && $m['status'] === $transitions[$action][0] && $transitions[$action][2]) {
            run('UPDATE mentorships SET status = ? WHERE id = ?', [$transitions[$action][1], $m['id']]);
            log_activity($id, ucfirst($transitions[$action][1]) . ' a mentorship');
            flash('success', 'Mentorship updated.');
        } elseif ($m && $action === 'message' && $m['status'] === 'accepted' && ($body = input('body')) !== '' && mb_strlen($body) <= 2000) {
            run('INSERT INTO messages (mentorship_id, user_id, body, created_at) VALUES (?, ?, ?, ?)', [$m['id'], $id, $body, now()]);
            flash('success', 'Message sent.');
            redirect('mentorship.php#connection-' . $m['id']);
        } else {
            flash('error', 'That action is not available.');
        }
    }
    redirect('mentorship.php');
}

$connections = all("SELECT m.*, u.id AS other_id, u.full_name, u.avatar, u.headline FROM mentorships m
    JOIN users u ON u.id = CASE WHEN m.mentor_id = ? THEN m.mentee_id ELSE m.mentor_id END
    WHERE ? IN (m.mentor_id, m.mentee_id) AND m.status IN ('pending', 'accepted')
    ORDER BY m.status, m.created_at DESC", [$id, $id]);
$mentors = all("SELECT * FROM users u WHERE is_mentor = 1 AND status = 'active' AND id <> ?
    AND id NOT IN (SELECT mentor_id FROM mentorships WHERE mentee_id = ? AND status IN ('pending', 'accepted'))", [$id, $id]);
// Suggest mentors who share the most interests
$mine = csv_list($me['interests']);
foreach ($mentors as &$m) $m['shared'] = count(array_intersect($mine, csv_list($m['interests'])));
unset($m);
usort($mentors, fn($a, $b) => $b['shared'] <=> $a['shared']);

$pageTitle = 'Mentorship';
require 'header.php';
page_head('Mentorship', 'Connect experienced developers with new members.',
    $me['is_mentor'] ? badge('You are listed as a mentor', 'green') : '<a class="btn btn-secondary" href="settings.php">Become a mentor</a>');
?>
<?php if ($connections): ?>
<section class="section">
    <h2>Your connections</h2>
    <div class="stack">
    <?php foreach ($connections as $c): $iMentor = (int) $c['mentor_id'] === $id; ?>
        <article class="card" id="connection-<?= (int) $c['id'] ?>">
            <div class="byline">
                <?= avatar($c) ?>
                <div class="grow"><a href="profile.php?id=<?= (int) $c['other_id'] ?>"><?= e($c['full_name']) ?></a><small><?= $iMentor ? 'Your mentee' : 'Your mentor' ?> · <?= e($c['headline']) ?></small></div>
                <?= $c['status'] === 'accepted' ? badge('Active', 'green') : badge('Pending', 'amber') ?>
            </div>
            <p><strong>Goal:</strong> <?= e($c['goal']) ?></p>
            <?php if ($c['status'] === 'accepted'): ?>
                <div class="messages">
                    <?php foreach (all('SELECT * FROM messages WHERE mentorship_id = ? ORDER BY id', [$c['id']]) as $msg): ?>
                        <div class="bubble <?= (int) $msg['user_id'] === $id ? 'mine' : '' ?>"><?= nl2br(e($msg['body'])) ?><small><?= e(time_ago($msg['created_at'])) ?></small></div>
                    <?php endforeach; ?>
                </div>
                <form method="post" class="send" data-soft>
                    <?= csrf_field() ?><input type="hidden" name="action" value="message"><input type="hidden" name="connection" value="<?= (int) $c['id'] ?>">
                    <input type="text" name="body" maxlength="2000" placeholder="Write a message" aria-label="Message" autocomplete="off" required>
                    <button type="submit" class="btn">Send</button>
                </form>
                <?= action_button('end', ['connection' => $c['id']], 'End mentorship', 'btn btn-ghost btn-sm', 'End this mentorship?') ?>
            <?php elseif ($iMentor): ?>
                <div class="actions"><?= action_button('accept', ['connection' => $c['id']], 'Accept') ?><?= action_button('decline', ['connection' => $c['id']], 'Decline', 'btn btn-secondary', 'Decline this request?') ?></div>
            <?php else: ?>
                <?= action_button('withdraw', ['connection' => $c['id']], 'Withdraw request', 'btn btn-ghost btn-sm', 'Withdraw your request?') ?>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <h2>Find a mentor</h2>
    <?php if ($mentors): ?>
    <div class="grid two">
        <?php foreach ($mentors as $m): ?>
            <article class="card" id="mentor-<?= (int) $m['id'] ?>">
                <div class="byline"><?= avatar($m, 'lg') ?><div><a href="profile.php?id=<?= (int) $m['id'] ?>"><?= e($m['full_name']) ?></a><small><?= e($m['headline']) ?></small></div></div>
                <div class="chips"><?= $m['shared'] ? badge($m['shared'] . ' shared interest' . ($m['shared'] > 1 ? 's' : ''), 'green') : '' ?><?php foreach (csv_list($m['interests']) as $t) echo badge($t); ?></div>
                <form method="post">
                    <?= csrf_field() ?><input type="hidden" name="action" value="request"><input type="hidden" name="mentor" value="<?= (int) $m['id'] ?>">
                    <label for="goal-<?= (int) $m['id'] ?>">What would you like help with?</label>
                    <textarea id="goal-<?= (int) $m['id'] ?>" name="goal" rows="2" minlength="10" maxlength="500" required></textarea>
                    <button type="submit" class="btn">Send request</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
    <?php else: echo empty_state('No other mentors are available right now'); endif; ?>
</section>
<?php require 'footer.php'; ?>
