-- Community Management Platform: database structure (SQLite)
-- The live database is the file  platform/database.sqlite  and is created automatically on the first visit.
-- This file is documentation: open it, or import it into DB Browser for SQLite, to see or recreate the structure.

PRAGMA foreign_keys = ON;

CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name     TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login    TEXT
    , role TEXT NOT NULL DEFAULT 'member', status TEXT NOT NULL DEFAULT 'active', headline TEXT NOT NULL DEFAULT '', bio TEXT NOT NULL DEFAULT '', location TEXT NOT NULL DEFAULT '', github TEXT NOT NULL DEFAULT '', interests TEXT NOT NULL DEFAULT '', avatar TEXT, is_mentor INTEGER NOT NULL DEFAULT 0);

CREATE TABLE events (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    title       TEXT NOT NULL,
    type        TEXT NOT NULL,
    topic       TEXT NOT NULL,
    description TEXT NOT NULL,
    location    TEXT NOT NULL,
    starts_at   TEXT NOT NULL,
    capacity    INTEGER NOT NULL DEFAULT 30,
    created_at  TEXT NOT NULL
    );

CREATE TABLE registrations (
    event_id      INTEGER NOT NULL REFERENCES events(id) ON DELETE CASCADE,
    user_id       INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    attended      INTEGER NOT NULL DEFAULT 0,
    registered_at TEXT NOT NULL,
    PRIMARY KEY (event_id, user_id)
    );

CREATE TABLE resources (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    title      TEXT NOT NULL,
    type       TEXT NOT NULL,
    topic      TEXT NOT NULL,
    level      TEXT NOT NULL,
    minutes    INTEGER NOT NULL DEFAULT 10,
    summary    TEXT NOT NULL,
    body       TEXT NOT NULL,
    url        TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL
    , external INTEGER NOT NULL DEFAULT 0);

CREATE TABLE progress (
    user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    resource_id INTEGER NOT NULL REFERENCES resources(id) ON DELETE CASCADE,
    completed   INTEGER NOT NULL DEFAULT 0,
    updated_at  TEXT NOT NULL,
    PRIMARY KEY (user_id, resource_id)
    );

CREATE TABLE posts (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title      TEXT NOT NULL,
    category   TEXT NOT NULL,
    body       TEXT NOT NULL,
    pinned     INTEGER NOT NULL DEFAULT 0,
    locked     INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL
    );

CREATE TABLE replies (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    post_id    INTEGER NOT NULL REFERENCES posts(id) ON DELETE CASCADE,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    body       TEXT NOT NULL,
    created_at TEXT NOT NULL
    );

CREATE TABLE mentorships (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    mentor_id  INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    mentee_id  INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    goal       TEXT NOT NULL,
    status     TEXT NOT NULL DEFAULT 'pending',
    created_at TEXT NOT NULL
    );

CREATE TABLE messages (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    mentorship_id INTEGER NOT NULL REFERENCES mentorships(id) ON DELETE CASCADE,
    user_id       INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    body          TEXT NOT NULL,
    created_at    TEXT NOT NULL
    );

CREATE TABLE activity (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    action     TEXT NOT NULL,
    created_at TEXT NOT NULL
    );

CREATE TABLE login_attempts (
    email      TEXT NOT NULL,
    ip         TEXT NOT NULL,
    created_at INTEGER NOT NULL
    );

