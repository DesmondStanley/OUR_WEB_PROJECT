<?php
/** database.php - PDO connection, table creation, upgrade from Assignment 1 and demo data. */

/** Returns one shared PDO connection and prepares the database on first run. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DB_FILE);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 2) {
            migrate($pdo);
        }
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 3) {
            upgrade_to_v3($pdo);
        }
    }
    return $pdo;
}

function run(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    foreach (array_values($params) as $i => $value) {
        // Bind numbers as numbers; SQLite treats the text '5' and the number 5 differently
        $type = is_int($value) ? PDO::PARAM_INT : ($value === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue($i + 1, $value, $type);
    }
    $stmt->execute();
    return $stmt;
}

function one(string $sql, array $params = []): ?array
{
    return run($sql, $params)->fetch() ?: null;
}

function all(string $sql, array $params = []): array
{
    return run($sql, $params)->fetchAll();
}

function val(string $sql, array $params = []): mixed
{
    return run($sql, $params)->fetchColumn();
}

function migrate(PDO $pdo): void
{
    $pdo->exec('BEGIN IMMEDIATE');
    // Another request may have finished the setup while we waited
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() >= 2) {
        $pdo->exec('COMMIT');
        return;
    }

    // The users table from Assignment 1
    $pdo->exec('CREATE TABLE IF NOT EXISTS users (
        id            INTEGER PRIMARY KEY AUTOINCREMENT,
        full_name     TEXT NOT NULL,
        email         TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        last_login    TEXT
    )');

    // New columns for the Final Project (existing accounts are kept)
    $existing = array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(), 'name');
    $columns = [
        'role'      => "TEXT NOT NULL DEFAULT 'member'",
        'status'    => "TEXT NOT NULL DEFAULT 'active'",
        'headline'  => "TEXT NOT NULL DEFAULT ''",
        'bio'       => "TEXT NOT NULL DEFAULT ''",
        'location'  => "TEXT NOT NULL DEFAULT ''",
        'github'    => "TEXT NOT NULL DEFAULT ''",
        'interests' => "TEXT NOT NULL DEFAULT ''",
        'avatar'    => 'TEXT',
        'is_mentor' => 'INTEGER NOT NULL DEFAULT 0',
    ];
    foreach ($columns as $name => $definition) {
        if (!in_array($name, $existing, true)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN $name $definition");
        }
    }

    $tables = [
        'CREATE TABLE IF NOT EXISTS events (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            title       TEXT NOT NULL,
            type        TEXT NOT NULL,
            topic       TEXT NOT NULL,
            description TEXT NOT NULL,
            location    TEXT NOT NULL,
            starts_at   TEXT NOT NULL,
            capacity    INTEGER NOT NULL DEFAULT 30,
            created_at  TEXT NOT NULL
        )',
        'CREATE TABLE IF NOT EXISTS registrations (
            event_id      INTEGER NOT NULL REFERENCES events(id) ON DELETE CASCADE,
            user_id       INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            attended      INTEGER NOT NULL DEFAULT 0,
            registered_at TEXT NOT NULL,
            PRIMARY KEY (event_id, user_id)
        )',
        'CREATE TABLE IF NOT EXISTS resources (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            title      TEXT NOT NULL,
            type       TEXT NOT NULL,
            topic      TEXT NOT NULL,
            level      TEXT NOT NULL,
            minutes    INTEGER NOT NULL DEFAULT 10,
            summary    TEXT NOT NULL,
            body       TEXT NOT NULL,
            url        TEXT NOT NULL DEFAULT \'\',
            created_at TEXT NOT NULL
        )',
        'CREATE TABLE IF NOT EXISTS progress (
            user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            resource_id INTEGER NOT NULL REFERENCES resources(id) ON DELETE CASCADE,
            completed   INTEGER NOT NULL DEFAULT 0,
            updated_at  TEXT NOT NULL,
            PRIMARY KEY (user_id, resource_id)
        )',
        'CREATE TABLE IF NOT EXISTS posts (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            title      TEXT NOT NULL,
            category   TEXT NOT NULL,
            body       TEXT NOT NULL,
            pinned     INTEGER NOT NULL DEFAULT 0,
            locked     INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL
        )',
        'CREATE TABLE IF NOT EXISTS replies (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            post_id    INTEGER NOT NULL REFERENCES posts(id) ON DELETE CASCADE,
            user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            body       TEXT NOT NULL,
            created_at TEXT NOT NULL
        )',
        'CREATE TABLE IF NOT EXISTS mentorships (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            mentor_id  INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            mentee_id  INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            goal       TEXT NOT NULL,
            status     TEXT NOT NULL DEFAULT \'pending\',
            created_at TEXT NOT NULL
        )',
        'CREATE TABLE IF NOT EXISTS messages (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            mentorship_id INTEGER NOT NULL REFERENCES mentorships(id) ON DELETE CASCADE,
            user_id       INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            body          TEXT NOT NULL,
            created_at    TEXT NOT NULL
        )',
        'CREATE TABLE IF NOT EXISTS activity (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            action     TEXT NOT NULL,
            created_at TEXT NOT NULL
        )',
        'CREATE TABLE IF NOT EXISTS login_attempts (
            email      TEXT NOT NULL,
            ip         TEXT NOT NULL,
            created_at INTEGER NOT NULL
        )',
    ];
    foreach ($tables as $sql) {
        $pdo->exec($sql);
    }

    require __DIR__ . '/seed.php';
    seed($pdo);

    $pdo->exec('PRAGMA user_version = 2');
    $pdo->exec('COMMIT');
}


/**
 * Version 3: resources can be a link to another website.
 * Adds the "external" column to databases created by version 2 and adds sample website links.
 */
function upgrade_to_v3(PDO $pdo): void
{
    $pdo->exec('BEGIN IMMEDIATE');
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() >= 3) {
        $pdo->exec('COMMIT');
        return;
    }
    $existing = array_column($pdo->query('PRAGMA table_info(resources)')->fetchAll(), 'name');
    if (!in_array('external', $existing, true)) {
        $pdo->exec('ALTER TABLE resources ADD COLUMN external INTEGER NOT NULL DEFAULT 0');
    }
    if (DEMO_DATA && !(int) $pdo->query('SELECT COUNT(*) FROM resources WHERE external = 1')->fetchColumn()) {
        $links = [
            ['Learn Web Development (MDN)', 'Guide', 'HTML & CSS', 'Beginner', 120, 'Mozilla\'s free step-by-step course covering HTML, CSS and JavaScript.',
             "A well-known, free course from the people behind Firefox.\n\n- Work through it in order, one module at a time\n- Build the small exercises yourself", 'https://developer.mozilla.org/en-US/docs/Learn_web_development'],
            ['The Django Girls Tutorial', 'Tutorial', 'Django', 'Beginner', 240, 'Build your first blog with Python and Django, one small step at a time.',
             "The official tutorial used at Django Girls workshops around the world.\n\n- Written for complete beginners\n- Ask for help in the community board if you get stuck", 'https://tutorial.djangogirls.org/'],
            ['The Python Tutorial (python.org)', 'Tutorial', 'Python', 'Beginner', 180, 'The official introduction to the Python language.',
             "Read this after Python in 20 Minutes to go deeper.", 'https://docs.python.org/3/tutorial/'],
            ['Pro Git (free online book)', 'Reference', 'Git & GitHub', 'Intermediate', 90, 'Understand branches, merging and collaboration on GitHub.',
             "Use it as a reference: you do not need to read it all at once.", 'https://git-scm.com/book/en/v2'],
        ];
        $insert = $pdo->prepare('INSERT INTO resources (title, type, topic, level, minutes, summary, body, url, external, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)');
        foreach ($links as $i => $row) {
            $insert->execute([...$row, date('Y-m-d H:i:s', strtotime('-' . (4 - $i) . ' days'))]);
        }
    }
    $pdo->exec('PRAGMA user_version = 3');
    $pdo->exec('COMMIT');
}
