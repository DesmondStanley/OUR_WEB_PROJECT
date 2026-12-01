<?php
require 'config.php';
redirect_if_logged_in();

const MAX_ATTEMPTS = 5;
const LOCK_SECONDS = 600;

$error = '';
$email = $_SESSION['prefill_email'] ?? '';
unset($_SESSION['prefill_email']);

if (is_post()) {
    if (!csrf_valid()) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $email    = strtolower(input('email'));
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $ip       = $_SERVER['REMOTE_ADDR'] ?? '';

        // Slow down password guessing
        run('DELETE FROM login_attempts WHERE created_at < ?', [time() - LOCK_SECONDS]);
        if (val('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip = ?', [$email, $ip]) >= MAX_ATTEMPTS) {
            $error = 'Too many failed attempts. Please wait 10 minutes and try again.';
        } else {
            $user = one('SELECT * FROM users WHERE email = ?', [$email]);

            // password_verify compares the typed password against the stored hash
            if ($user && password_verify($password, $user['password_hash'])) {
                if ($user['status'] !== 'active') {
                    $error = 'This account has been suspended. Please contact an administrator.';
                } else {
                    session_regenerate_id(true);          // prevents session fixation
                    $_SESSION['user_id'] = (int) $user['id'];
                    unset($_SESSION['csrf']);             // fresh token for the new session
                    run('DELETE FROM login_attempts WHERE email = ? AND ip = ?', [$email, $ip]);
                    run('UPDATE users SET last_login = ? WHERE id = ?', [now(), $user['id']]);
                    log_activity((int) $user['id'], 'Logged in');
                    flash('success', 'Welcome back, ' . explode(' ', $user['full_name'])[0] . '!');
                    redirect('dashboard.php');
                }
            } else {
                run('INSERT INTO login_attempts (email, ip, created_at) VALUES (?, ?, ?)', [$email, $ip, time()]);
                // Same message for wrong email or wrong password
                $error = 'Incorrect email or password.';
            }
        }
    }
}

$pageTitle = 'Log in';
require 'header.php';
?>
<section class="auth">
    <div class="card auth-card narrow">
        <h1>Welcome back</h1>
        <p class="muted">Log in to continue learning.</p>
        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required <?= $email ? '' : 'autofocus' ?>>

            <label for="password">Password</label>
            <div class="password"><input type="password" id="password" name="password" autocomplete="current-password" required <?= $email ? 'autofocus' : '' ?>><button type="button" data-reveal>Show</button></div>

            <button type="submit" class="btn btn-block">Log in</button>
        </form>
        <p class="muted center">New here? <a href="signup.php">Create an account</a></p>
    </div>
</section>
<?php require 'footer.php'; ?>
