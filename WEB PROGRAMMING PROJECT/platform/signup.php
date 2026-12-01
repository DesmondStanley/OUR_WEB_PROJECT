<?php
require 'config.php';
redirect_if_logged_in();

$errors = [];
$fullName = $email = '';
$interests = [];

if (is_post()) {
    if (!csrf_valid()) {
        $errors['form'] = 'Invalid form submission. Please try again.';
    } else {
        $fullName  = input('full_name');
        $email     = strtolower(input('email'));
        $password  = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirm   = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
        $interests = csv_list(clean_topics($_POST['interests'] ?? []));

        if ($fullName === '' || mb_strlen($fullName) > 100) {
            $errors['full_name'] = 'Please enter your full name (up to 100 characters).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif (val('SELECT id FROM users WHERE email = ?', [$email])) {
            $errors['email'] = 'An account with that email already exists.';
        }
        if ($problem = password_problem($password)) {
            $errors['password'] = $problem;
        }
        if ($password !== $confirm) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }
        if (!isset($_POST['agree'])) {
            $errors['agree'] = 'Please accept the community guidelines.';
        }

        if (!$errors) {
            // Hash the password before storing it
            run('INSERT INTO users (full_name, email, password_hash, interests, created_at) VALUES (?, ?, ?, ?, ?)',
                [$fullName, $email, password_hash($password, PASSWORD_DEFAULT), implode(',', $interests), now()]);
            log_activity((int) db()->lastInsertId(), 'Joined the community');

            $_SESSION['prefill_email'] = $email;
            flash('success', 'Account created! You can now log in.');
            redirect('login.php');
        }
    }
}

$err = fn(string $k) => isset($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : '';
$pageTitle = 'Sign up';
require 'header.php';
?>
<section class="auth">
    <div class="card auth-card">
        <h1>Create your account</h1>
        <p class="muted">Join the community. It takes about a minute.</p>
        <?php if ($errors): ?><div class="alert alert-error" role="alert"><?= isset($errors['form']) ? e($errors['form']) : 'Please fix the highlighted fields.' ?></div><?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name" value="<?= e($fullName) ?>" maxlength="100" autocomplete="name" required>
            <?= $err('full_name') ?>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
            <?= $err('email') ?>

            <label for="password">Password</label>
            <div class="password"><input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" data-strength required><button type="button" data-reveal>Show</button></div>
            <div class="meter"><i></i></div>
            <small class="muted" data-strength-text>At least 8 characters, with a letter and a number.</small>
            <?= $err('password') ?>

            <label for="confirm_password">Confirm password</label>
            <div class="password"><input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" data-match="password" required><button type="button" data-reveal>Show</button></div>
            <?= $err('confirm_password') ?>

            <fieldset>
                <legend>What are you interested in? <span class="muted">(optional)</span></legend>
                <?= topic_checkboxes($interests) ?>
            </fieldset>

            <label class="check"><input type="checkbox" name="agree" required <?= isset($_POST['agree']) ? 'checked' : '' ?>> I agree to be respectful and follow the community guidelines.</label>
            <?= $err('agree') ?>

            <button type="submit" class="btn btn-block">Create account</button>
        </form>
        <p class="muted center">Already have an account? <a href="login.php">Log in</a></p>
    </div>
</section>
<?php require 'footer.php'; ?>
