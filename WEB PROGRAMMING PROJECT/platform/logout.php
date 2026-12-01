<?php
require 'config.php';

// Logging out must be a POST with a valid token, so other sites cannot force it
if (!is_post() || !csrf_valid()) {
    redirect(is_logged_in() ? 'dashboard.php' : 'login.php');
}

if ($me = current_user()) {
    log_activity((int) $me['id'], 'Logged out');
}
end_session();

session_start();
session_regenerate_id(true);
flash('success', 'You have been logged out securely.');
redirect('login.php');
