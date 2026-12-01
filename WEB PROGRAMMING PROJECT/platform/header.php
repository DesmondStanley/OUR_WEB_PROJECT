<?php
// header.php - logo, navigation and flash messages shown on every page.
// Set $pageTitle before including this file.
$pageTitle = $pageTitle ?? 'Home';
$flash = get_flash();
$me = current_user();
$here = basename($_SERVER['SCRIPT_NAME']);

$link = function (string $file, string $icon, string $label, array $also = []) use ($here): string {
    $active = $here === $file || in_array($here, $also, true);
    return '<a href="' . $file . '"' . ($active ? ' class="active" aria-current="page"' : '') . '>' . icon($icon) . '<span>' . e($label) . '</span></a>';
};
$brand = '<a href="index.php" class="brand"><img src="logo.svg" alt="" class="logo"><span>' . e(ORG_NAME) . '</span></a>';
$themeButton = '<button type="button" class="icon-button" data-theme-toggle aria-label="Switch light or dark theme">' . icon('moon') . '</button>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(ORG_NAME) ?></title>
    <link rel="icon" href="logo.svg">
    <script>try { const t = localStorage.getItem('theme'); if (t) document.documentElement.dataset.theme = t; } catch (e) {}</script>
    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/app.js" defer></script>
</head>
<body class="<?= $me ? 'app' : 'public' ?>">
<a class="skip" href="#content">Skip to content</a>

<?php if ($me): ?>
<aside class="sidebar" id="sidebar">
    <?= $brand ?>
    <nav aria-label="Main">
        <?= $link('dashboard.php', 'grid', 'Dashboard') ?>
        <?= $link('events.php', 'calendar', 'Events', ['event.php']) ?>
        <?= $link('resources.php', 'book', 'Resources', ['resource.php']) ?>
        <?= $link('forum.php', 'chat', 'Community', ['post.php']) ?>
        <?= $link('mentorship.php', 'link', 'Mentorship') ?>
        <?= $link('members.php', 'users', 'Members') ?>
        <?= $link('profile.php', 'user', 'My profile', ['settings.php']) ?>
        <?php if (is_admin()): ?>
            <p class="nav-label">Administration</p>
            <?= $link('admin.php', 'shield', 'Overview') ?>
            <?= $link('admin_users.php', 'users', 'Manage users') ?>
            <?= $link('admin_events.php', 'calendar', 'Manage events') ?>
            <?= $link('admin_content.php', 'book', 'Manage content') ?>
            <?= $link('admin_reports.php', 'chart', 'Reports') ?>
        <?php endif; ?>
    </nav>
    <form action="logout.php" method="post" class="logout">
        <?= csrf_field() ?>
        <button type="submit"><?= icon('logout') ?><span>Log out</span></button>
    </form>
</aside>
<div class="scrim" data-menu-close></div>
<div class="shell">
    <header class="topbar">
        <button type="button" class="icon-button menu-button" data-menu aria-controls="sidebar" aria-expanded="false" aria-label="Open menu"><?= icon('menu') ?></button>
        <strong class="topbar-title"><?= e($pageTitle) ?></strong>
        <?= $themeButton ?>
        <a href="profile.php" class="user-pill"><?= avatar($me, 'sm') ?><span><?= e(explode(' ', $me['full_name'])[0]) ?></span></a>
    </header>
<?php else: ?>
<header class="site-header">
    <?= $brand ?>
    <nav aria-label="Main">
        <?= $themeButton ?>
        <a href="login.php" class="btn btn-ghost">Log in</a>
        <a href="signup.php" class="btn">Join us</a>
    </nav>
</header>
<?php endif; ?>

<main class="container" id="content">
<?php if ($flash): ?>
    <div class="toast alert-<?= e($flash['type']) ?>" role="status">
        <span><?= e($flash['message']) ?></span>
        <button type="button" aria-label="Dismiss" data-dismiss>&times;</button>
    </div>
<?php endif; ?>
