<?php
/** helpers.php - sessions, authentication, security and small utilities. */

function start_secure_session(): void
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $https,
        'samesite' => 'Lax',
    ]);
    session_start();

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');

    // Idle timeout
    if (isset($_SESSION['user_id']) && time() - ($_SESSION['last_seen'] ?? time()) > SESSION_TIMEOUT) {
        end_session();
        session_start();
        flash('info', 'You were logged out after a period of inactivity.');
    }
    $_SESSION['last_seen'] = time();
}

/** Completely destroy the session and its cookie. */
function end_session(): void
{
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600, 'path' => $p['path'], 'httponly' => true,
        'secure' => $p['secure'], 'samesite' => 'Lax',
    ]);
    session_destroy();
}

/** Escape output to prevent XSS. */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Read a trimmed text value from POST (or GET). Arrays are ignored. */
function input(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** The logged-in user's database row, or null. Suspended or deleted accounts are signed out. */
function current_user(bool $refresh = false): ?array
{
    static $user = false;
    if ($user === false || $refresh) {
        $user = null;
        if (isset($_SESSION['user_id'])) {
            $row = one('SELECT * FROM users WHERE id = ?', [$_SESSION['user_id']]);
            if ($row && $row['status'] === 'active') {
                $user = $row;
            } else {
                unset($_SESSION['user_id']);
            }
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

/** Send guests to the login page. */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Please log in to view that page.');
        redirect('login.php');
    }
    header('Cache-Control: no-store'); // stops "Back" showing private pages after logout
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        flash('error', 'That area is for administrators only.');
        redirect('dashboard.php');
    }
    return $user;
}

/** Send logged-in users away from login/signup. */
function redirect_if_logged_in(): void
{
    if (is_logged_in()) {
        redirect('dashboard.php');
    }
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/** One-time messages shown after a redirect. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/** CSRF protection for forms. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && is_string($_POST['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

/** Call at the top of any page that handles POST actions. */
function verify_csrf_or_redirect(string $back): void
{
    if (!csrf_valid()) {
        flash('error', 'Your form expired. Please try again.');
        redirect($back);
    }
}

function log_activity(int $userId, string $action): void
{
    run('INSERT INTO activity (user_id, action, created_at) VALUES (?, ?, ?)', [$userId, $action, now()]);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function format_date(?string $value, string $format = 'j M Y'): string
{
    return $value ? date($format, strtotime($value)) : 'Never';
}

function time_ago(?string $value): string
{
    if (!$value) return 'never';
    $s = time() - strtotime($value);
    if ($s < 60) return 'just now';
    foreach ([['day', 86400], ['hour', 3600], ['minute', 60]] as [$unit, $size]) {
        if ($s >= $size) {
            if ($unit === 'day' && $s >= 30 * 86400) return format_date($value);
            $n = intdiv($s, $size);
            return "$n $unit" . ($n > 1 ? 's' : '') . ' ago';
        }
    }
    return 'just now';
}

/** Turns "Python,Django" into ['Python', 'Django']. */
function csv_list(?string $value): array
{
    return array_values(array_filter(array_map('trim', explode(',', $value ?? ''))));
}

/** Keep only the topics that exist in TOPICS (from a checkbox group). */
function clean_topics(mixed $values): string
{
    return implode(',', array_intersect(TOPICS, is_array($values) ? $values : []));
}

function password_problem(string $password): ?string
{
    if (strlen($password) < 8) return 'Password must be at least 8 characters long.';
    if (strlen($password) > 72) return 'Password must be 72 characters or fewer.';
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Password must contain at least one letter and one number.';
    }
    return null;
}

/** Only allow http(s) links. */
function safe_url(string $url): bool
{
    return (bool) preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL);
}

/**
 * Validates and stores an uploaded profile picture.
 * Returns the new file name, or throws RuntimeException with a friendly message.
 */
function save_avatar(array $file, ?string $oldName): string
{
    if (!is_int($file['error'] ?? null) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The upload failed. Choose an image smaller than 2 MB.');
    }
    if ($file['size'] > MAX_AVATAR_SIZE) {
        throw new RuntimeException('The picture must be smaller than 2 MB.');
    }
    // Check the real file contents, never the name or type sent by the browser
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) {
        throw new RuntimeException('Please upload a JPG, PNG or WebP image.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $types[$info[2]];
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('Could not save the picture. Check that the uploads folder is writable.');
    }
    delete_avatar($oldName);
    return $name;
}

function delete_avatar(?string $name): void
{
    if ($name && is_file(UPLOAD_DIR . '/' . basename($name))) {
        unlink(UPLOAD_DIR . '/' . basename($name));
    }
}

/** Formats plain text lesson content: "## " headings, "- " lists and ``` code blocks. */
function render_content(string $text): string
{
    $parts = explode('```', str_replace("\r\n", "\n", $text));
    $html = '';
    foreach ($parts as $i => $part) {
        if ($i % 2 === 1) {
            $html .= '<pre><code>' . e(trim($part, "\n")) . '</code></pre>';
            continue;
        }
        foreach (preg_split('/\n\s*\n/', trim($part)) as $block) {
            $block = trim($block);
            if ($block === '') continue;
            if (str_starts_with($block, '## ')) {
                [$head, $rest] = array_pad(explode("\n", $block, 2), 2, '');
                $html .= '<h2>' . e(substr($head, 3)) . '</h2>';
                $block = trim($rest);
                if ($block === '') continue;
            }
            if (str_starts_with($block, '- ')) {
                $items = array_map(fn($l) => '<li>' . e(ltrim($l, '- ')) . '</li>', explode("\n", $block));
                $html .= '<ul>' . implode('', $items) . '</ul>';
            } else {
                $html .= '<p>' . nl2br(e($block)) . '</p>';
            }
        }
    }
    return $html;
}
