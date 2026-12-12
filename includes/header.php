<?php
$pageTitle   = $pageTitle ?? 'STAT';
$user        = currentUser();
$role        = $user['role'] ?? '';
$fullName    = $user['full_name'] ?? 'User';
$base        = defined('BASE_URL') ? BASE_URL : '';
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');

$brandHref = $base . '/index.php';
if ($user) {
    $brandHref = $base . (($role === 'admin') ? '/pages/admin/index.php' : '/pages/dashboard.php');
}
$isAdmin = $role === 'admin';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | STAT</title>
    <link rel="stylesheet" href="<?= e($base) ?>/assets/css/style.css?v=4">
    <script src="<?= e($base) ?>/assets/js/app.js" defer></script>
</head>
<body class="<?= $user ? 'has-sidebar' : 'guest-layout' ?>">
<?php if ($user): ?>
    <aside class="app-sidebar" id="appSidebar">
        <div class="sidebar-brand-row">
            <button class="sidebar-toggle" type="button" aria-label="Collapse navigation" aria-expanded="true" data-sidebar-toggle>‹</button>
            <a class="brand" href="<?= e($brandHref) ?>">
                <span class="brand-icon"><img src="<?= e($base) ?>/assets/images/graduation-cap.png" alt="Graduation Cap" class="brand-icon-img"></span>
                <span class="brand-copy"><strong>STAT</strong>
                <small>Student Task Tracker</small></span>
            </a>
        </div>

        <div class="sidebar-section-label">MENU</div>
        <nav class="sidebar-nav" aria-label="Main navigation">
            <?php if ($isAdmin): ?>
                <a href="<?= e($base) ?>/pages/admin/index.php" class="<?= in_array($currentPage, ['index.php', 'student_tasks.php'], true) && str_contains($_SERVER['PHP_SELF'] ?? '', '/admin/') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= e($base) ?>/assets/images/management.png" alt="Management" class="nav-icon-img"></span><span class="nav-label">Manage Students</span>
                </a>
                <a href="<?= e($base) ?>/pages/admin/users.php" class="<?= in_array($currentPage, ['users.php', 'edit_user.php', 'user_form.php'], true) ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= e($base) ?>/assets/images/users.png" alt="Users" class="nav-icon-img"></span><span class="nav-label">Users</span>
                </a>
            <?php else: ?>
                <a href="<?= e($base) ?>/pages/dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= e($base) ?>/assets/images/dashboard.png" alt="Dashboard" class="nav-icon-img"></span><span class="nav-label">Dashboard</span>
                </a>
                <a href="<?= e($base) ?>/pages/tasks/index.php" class="<?= in_array($currentPage, ['index.php', 'form.php', 'view.php'], true) && str_contains($_SERVER['PHP_SELF'] ?? '', '/tasks/') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= e($base) ?>/assets/images/tasks.png" alt="Tasks" class="nav-icon-img"></span><span class="nav-label">My Tasks</span>
                </a>
                <a href="<?= e($base) ?>/pages/subjects/index.php" class="<?= $currentPage === 'index.php' && str_contains($_SERVER['PHP_SELF'] ?? '', '/subjects/') ? 'active' : '' ?>">
                    <span class="nav-icon"><img src="<?= e($base) ?>/assets/images/subjects.png" alt="Subjects" class="nav-icon-img"></span><span class="nav-label">Subjects</span>
                </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-bottom">
            <div class="sidebar-account">
                <img src="<?= e($base) ?>/assets/images/user.png" alt="" class="profile-picture" width="40" height="40">
                <div class="profile-details">
                    <span class="profile-name"><?= e($fullName) ?></span>
                    <span class="profile-role"><?= e(ucfirst($role)) ?></span>
                </div>
            </div>
            <a class="sidebar-logout" href="<?= e($base) ?>/pages/logout.php">
                <span class="nav-icon">⇥</span><span class="nav-label">Log out</span>
            </a>
        </div>
    </aside>
    <main class="container app-content">
        <button class="mobile-menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false" data-mobile-menu-toggle>☰ <span>Menu</span></button>
        <button class="sidebar-backdrop" type="button" aria-label="Close navigation" data-sidebar-backdrop></button>
<?php else: ?>
    <header class="topbar">
        <a class="brand" href="<?= e($brandHref) ?>"><span class="brand-icon"><img src="<?= e($base) ?>/assets/images/graduation-cap1.png" alt="Graduation Cap" class="brand-icon-img"></span> STAT</a>
        <nav class="main-nav">
            <a href="<?= e($base) ?>/pages/login.php" class="<?= $currentPage === 'login.php' ? 'active' : '' ?>">Log in</a>
            <a class="nav-button" href="<?= e($base) ?>/pages/register.php">Get started</a>
        </nav>
    </header>
    <main class="container">
<?php endif; ?>
    <?php if ($flash = getFlash()): ?>
        <div class="alert <?= e($flash['type'] ?? 'info') ?>">
            <?= e($flash['message'] ?? '') ?>
        </div>
    <?php endif; ?>
