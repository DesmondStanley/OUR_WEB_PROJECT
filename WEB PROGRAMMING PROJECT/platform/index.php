<?php
require 'config.php';
$pageTitle = 'Home';
$upcoming = all(events_sql() . ' WHERE e.starts_at >= ? ORDER BY e.starts_at LIMIT 3', [current_user()['id'] ?? 0, now()]);
$stats = [
    'Members'            => val("SELECT COUNT(*) FROM users WHERE status = 'active'"),
    'Upcoming events'    => val('SELECT COUNT(*) FROM events WHERE starts_at >= ?', [now()]),
    'Learning resources' => val('SELECT COUNT(*) FROM resources'),
    'Mentors'            => val("SELECT COUNT(*) FROM users WHERE is_mentor = 1 AND status = 'active'"),
];
require 'header.php';
?>
<section class="hero">
    <div>
        <p class="eyebrow">Learn · Build · Belong</p>
        <h1>Welcome to <?= e(ORG_NAME) ?></h1>
        <p class="lead">A community platform where members learn to code, join workshops, ask questions and find a mentor.</p>
        <div class="actions">
            <?php if (is_logged_in()): ?>
                <a class="btn btn-lg" href="dashboard.php">Go to your dashboard <?= icon('arrow') ?></a>
            <?php else: ?>
                <a class="btn btn-lg" href="signup.php">Create a free account <?= icon('arrow') ?></a>
                <a class="btn btn-lg btn-secondary" href="login.php">Log in</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="code-window" aria-hidden="true">
        <div class="dots"><i></i><i></i><i></i></div>
<pre><code><span class="k">class</span> Member:
    <span class="k">def</span> grow(self):
        self.<span class="f">learn</span>(<span class="s">"Python"</span>)
        self.<span class="f">build</span>(<span class="s">"a web app"</span>)
        self.<span class="f">help</span>(<span class="s">"the next one"</span>)</code></pre>
    </div>
</section>

<section class="stats reveal">
    <?php foreach ($stats as $label => $number): ?>
        <div class="card stat"><strong data-count="<?= (int) $number ?>"><?= (int) $number ?></strong><span><?= e($label) ?></span></div>
    <?php endforeach; ?>
</section>

<section class="section reveal">
    <h2>Everything a member needs</h2>
    <div class="grid">
        <?php foreach ([
            ['grid', 'Personal dashboard', 'Track your training progress and see events and lessons picked for your interests.'],
            ['calendar', 'Events and workshops', 'Reserve a place in one click and keep a record of what you attended.'],
            ['book', 'Learning library', 'Short tutorials, guides and projects, from beginner to advanced.'],
            ['chat', 'Discussion board', 'Ask for help, share your work and answer other members.'],
            ['link', 'Mentorship', 'Request guidance from an experienced developer and message them privately.'],
            ['shield', 'Safe accounts', 'Passwords are hashed, forms are protected and you can log out at any time.'],
        ] as [$ic, $title, $text]): ?>
            <div class="card feature"><span class="feature-icon"><?= icon($ic) ?></span><h3><?= e($title) ?></h3><p><?= e($text) ?></p></div>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($upcoming): ?>
<section class="section reveal">
    <h2>Coming up</h2>
    <div class="grid"><?php foreach ($upcoming as $ev) echo event_card($ev); ?></div>
</section>
<?php endif; ?>
<?php require 'footer.php'; ?>
