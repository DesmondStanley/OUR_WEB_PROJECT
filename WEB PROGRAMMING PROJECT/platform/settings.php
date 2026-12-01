<?php
require 'config.php';
$me = require_login();
$id = (int) $me['id'];
$errors = [];

// An upload larger than PHP allows arrives with an empty POST
if (is_post() && !$_POST) {
    flash('error', 'That file is too large. Choose an image smaller than 2 MB.');
    redirect('settings.php');
}

if (is_post()) {
    verify_csrf_or_redirect('settings.php');
    $action = input('action');

    if ($action === 'profile') {
        $data = [
            'full_name' => input('full_name'),
            'headline'  => input('headline'),
            'location'  => input('location'),
            'github'    => ltrim(input('github'), '@'),
            'bio'       => input('bio'),
        ];
        if ($data['full_name'] === '' || mb_strlen($data['full_name']) > 100) $errors[] = 'Please enter your full name (up to 100 characters).';
        if (mb_strlen($data['headline']) > 100 || mb_strlen($data['location']) > 100) $errors[] = 'Headline and location must be 100 characters or fewer.';
        if (mb_strlen($data['bio']) > 600) $errors[] = 'Your bio must be 600 characters or fewer.';
        if ($data['github'] !== '' && !preg_match('/^[A-Za-z0-9-]{1,39}$/', $data['github'])) $errors[] = 'Enter only your GitHub username.';
        if (!$errors) {
            run('UPDATE users SET full_name = ?, headline = ?, location = ?, github = ?, bio = ?, interests = ?, is_mentor = ? WHERE id = ?',
                [...array_values($data), clean_topics($_POST['interests'] ?? []), isset($_POST['is_mentor']) ? 1 : 0, $id]);
            log_activity($id, 'Updated profile');
            flash('success', 'Profile saved.');
            redirect('profile.php');
        }
        $me = array_merge($me, $data, ['interests' => clean_topics($_POST['interests'] ?? []), 'is_mentor' => isset($_POST['is_mentor'])]);
    } elseif ($action === 'avatar') {
        try {
            $name = save_avatar($_FILES['avatar'] ?? [], $me['avatar']);
            run('UPDATE users SET avatar = ? WHERE id = ?', [$name, $id]);
            log_activity($id, 'Changed profile picture');
            flash('success', 'Profile picture updated.');
            redirect('settings.php');
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    } elseif ($action === 'remove_avatar') {
        delete_avatar($me['avatar']);
        run('UPDATE users SET avatar = NULL WHERE id = ?', [$id]);
        flash('success', 'Profile picture removed.');
        redirect('settings.php');
    } elseif ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['password'] ?? '');
        if (!password_verify($current, $me['password_hash'])) $errors[] = 'Your current password is incorrect.';
        if ($problem = password_problem($new)) $errors[] = $problem;
        if ($new !== (string) ($_POST['confirm_password'] ?? '')) $errors[] = 'New passwords do not match.';
        if (!$errors) {
            run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $id]);
            session_regenerate_id(true);
            flash('success', 'Password changed.');
            redirect('settings.php');
        }
    }
}

$pageTitle = 'Edit profile';
require 'header.php';
page_head('Edit profile', 'This information appears on your member profile.', '<a class="btn btn-secondary" href="profile.php">View profile</a>');
foreach ($errors as $error) echo '<div class="alert alert-error" role="alert">' . e($error) . '</div>';
?>
<div class="columns">
    <section class="card">
        <h2>Details</h2>
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="profile">
            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name" maxlength="100" value="<?= e($me['full_name']) ?>" required>
            <div class="form-row">
                <div><label for="headline">Headline</label><input type="text" id="headline" name="headline" maxlength="100" value="<?= e($me['headline']) ?>" placeholder="e.g. Learning Django"></div>
                <div><label for="location">Location</label><input type="text" id="location" name="location" maxlength="100" value="<?= e($me['location']) ?>" placeholder="e.g. Freetown"></div>
            </div>
            <label for="github">GitHub username</label>
            <input type="text" id="github" name="github" maxlength="40" value="<?= e($me['github']) ?>">
            <label for="bio">Bio</label>
            <textarea id="bio" name="bio" rows="4" maxlength="600" data-counter><?= e($me['bio']) ?></textarea>
            <fieldset><legend>Interests</legend><?= topic_checkboxes(csv_list($me['interests'])) ?></fieldset>
            <label class="check"><input type="checkbox" name="is_mentor" <?= $me['is_mentor'] ? 'checked' : '' ?>> I am experienced and happy to mentor new members.</label>
            <button type="submit" class="btn">Save changes</button>
        </form>
    </section>
    <aside>
        <section class="card center">
            <h2>Profile picture</h2>
            <div data-preview><?= avatar($me, 'xl') ?></div>
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?><input type="hidden" name="action" value="avatar">
                <label class="dropzone" for="avatar"><strong>Choose a picture</strong><small>JPG, PNG or WebP, up to 2 MB</small></label>
                <input type="file" id="avatar" name="avatar" class="visually-hidden" accept="image/jpeg,image/png,image/webp" required>
                <button type="submit" class="btn btn-block">Upload</button>
            </form>
            <?php if ($me['avatar']) echo action_button('remove_avatar', [], 'Remove picture', 'btn btn-ghost btn-sm', 'Remove your profile picture?'); ?>
        </section>
        <section class="card">
            <h2>Change password</h2>
            <form method="post">
                <?= csrf_field() ?><input type="hidden" name="action" value="password">
                <label for="current_password">Current password</label>
                <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                <label for="password">New password</label>
                <input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                <label for="confirm_password">Confirm new password</label>
                <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" data-match="password" required>
                <button type="submit" class="btn btn-secondary">Update password</button>
            </form>
        </section>
    </aside>
</div>
<?php require 'footer.php'; ?>
