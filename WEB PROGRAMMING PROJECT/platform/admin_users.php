<?php
require 'config.php';
$me = require_admin();

if (is_post()) {
    verify_csrf_or_redirect('admin_users.php');
    $user = one('SELECT * FROM users WHERE id = ?', [(int) input('user')]);
    $action = input('action');
    if (!$user) {
        flash('error', 'User not found.');
    } elseif ((int) $user['id'] === (int) $me['id']) {
        flash('error', 'You cannot change your own administrator account here.');
    } else {
        $changes = [
            'make_admin'  => "role = 'admin'",
            'make_member' => "role = 'member'",
            'suspend'     => "status = 'suspended'",
            'activate'    => "status = 'active'",
            'mentor_on'   => 'is_mentor = 1',
            'mentor_off'  => 'is_mentor = 0',
        ];
        if (isset($changes[$action])) {
            run('UPDATE users SET ' . $changes[$action] . ' WHERE id = ?', [$user['id']]);
            flash('success', $user['full_name'] . ' was updated.');
        } elseif ($action === 'delete') {
            delete_avatar($user['avatar']);
            run('DELETE FROM users WHERE id = ?', [$user['id']]);
            flash('success', 'Account deleted.');
        }
    }
    redirect('admin_users.php');
}

$users = all('SELECT * FROM users ORDER BY created_at DESC, id DESC');
$pageTitle = 'Manage users';
require 'header.php';
page_head('Manage users', count($users) . ' accounts');
?>
<div class="toolbar"><div class="search"><?= icon('search') ?><input type="search" placeholder="Search name, email, role or status" data-filter="#user-table" aria-label="Search users"></div></div>
<div class="card table-wrap">
    <table id="user-table">
        <thead><tr><th>Member</th><th>Role</th><th>Status</th><th>Joined</th><th>Last login</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): $self = (int) $u['id'] === (int) $me['id']; $f = ['user' => $u['id']]; ?>
            <tr data-search="<?= e($u['full_name'] . ' ' . $u['email'] . ' ' . $u['role'] . ' ' . $u['status']) ?>">
                <td><div class="byline"><?= avatar($u, 'sm') ?><div><a href="profile.php?id=<?= (int) $u['id'] ?>"><?= e($u['full_name']) ?></a><small><?= e($u['email']) ?></small></div></div></td>
                <td><?= badge(ucfirst($u['role']), $u['role'] === 'admin' ? 'blue' : '') ?> <?= $u['is_mentor'] ? badge('Mentor', 'amber') : '' ?></td>
                <td><?= badge(ucfirst($u['status']), $u['status'] === 'active' ? 'green' : 'red') ?></td>
                <td><?= e(format_date($u['created_at'])) ?></td>
                <td><?= e(time_ago($u['last_login'])) ?></td>
                <td class="row-actions">
                    <?php if ($self): ?><span class="muted">This is you</span><?php else:
                        echo $u['role'] === 'admin'
                            ? action_button('make_member', $f, 'Remove admin', 'btn btn-secondary btn-sm', 'Remove administrator rights?')
                            : action_button('make_admin', $f, 'Make admin', 'btn btn-secondary btn-sm', 'Give full administrator rights to this person?');
                        echo action_button($u['is_mentor'] ? 'mentor_off' : 'mentor_on', $f, $u['is_mentor'] ? 'Remove mentor' : 'Make mentor', 'btn btn-secondary btn-sm');
                        echo $u['status'] === 'active'
                            ? action_button('suspend', $f, 'Suspend', 'btn btn-secondary btn-sm', 'Suspend this account?')
                            : action_button('activate', $f, 'Reactivate', 'btn btn-sm');
                        echo action_button('delete', $f, 'Delete', 'btn btn-danger btn-sm', 'Permanently delete this account and everything it posted?');
                    endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require 'footer.php'; ?>
