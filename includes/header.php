<?php
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? 'Serene Shores | Mirissa';
$pageSlug = preg_replace(
    '/[^a-z0-9-]/',
    '-',
    strtolower(pathinfo($_SERVER['SCRIPT_NAME'] ?? 'page', PATHINFO_FILENAME))
);
$isAdminPage = str_contains(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/admin/');
$bodyClasses = trim(
    ($isHome ?? false ? 'coast ' : '') .
        'page-' .
        $pageSlug .
        (str_contains(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/admin/')
            ? ' admin-page'
            : '')
);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="A relaxed coastal villa stay in Mirissa, Sri Lanka.">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(($assetPrefix ?? '') . 'css/style.css?v=' . filemtime(__DIR__ . '/../css/style.css')) ?>">
    <?php if ($isAdminPage): ?><link rel="stylesheet" href="<?= e(($assetPrefix ?? '') . 'css/admin.css?v=' . filemtime(__DIR__ . '/../css/admin.css')) ?>"><?php endif; ?>
</head>
<body class="<?= e($bodyClasses) ?>"<?= !empty($isHome) ? ' id="home"' : '' ?>>
<header class="site-header">
    <a class="brand" href="<?= e($assetPrefix ?? '') ?>index.php"><span class="brand-mark">S</span><span>Serene Shores<small>Mirissa · Sri Lanka</small></span></a>
    <button type="button" class="nav-toggle" aria-controls="site-navigation" aria-label="Toggle navigation" aria-expanded="false">&#9776;</button>
    <nav class="main-nav" id="site-navigation" aria-label="Main navigation">
    <?php if ($isAdminPage): ?>
        <a href="dashboard.php"<?= $pageSlug === 'dashboard' ? ' aria-current="page"' : '' ?>>Dashboard</a>
        <a href="manage_rooms.php"<?= in_array($pageSlug, ['manage-rooms', 'add-room', 'edit-room'], true) ? ' aria-current="page"' : '' ?>>Manage Rooms</a>
        <a href="manage_bookings.php"<?= $pageSlug === 'manage-bookings' ? ' aria-current="page"' : '' ?>>Manage Bookings</a>
        <form method="post" action="../logout.php" class="logout-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="nav-cta" type="submit">Logout</button></form>
    <?php else: ?>
        <?php if (!empty($isHome)): ?>
        <a href="#home">Home</a><a href="#about">About</a>
        <?php else: ?>
        <a href="<?= e($assetPrefix ?? '') ?>index.php">Home</a>
        <?php endif; ?>
        <a href="<?= e($assetPrefix ?? '') ?>rooms.php">Rooms</a>
        <a href="<?= e($assetPrefix ?? '') ?>availability.php">Availability</a>
        <?php if (!empty($isHome)): ?><a href="#gallery">Gallery</a><?php endif; ?>
        <?php if (current_user()): ?>
        <?php if (current_user()['role'] === 'guest'): ?><a href="<?= e($assetPrefix ?? '') ?>profile.php">My Profile</a><?php endif; ?>
        <a href="<?= e($assetPrefix ?? '') ?>my_bookings.php">My bookings</a>
        <?php if (current_user()['role'] === 'admin'): ?><a href="<?= e($assetPrefix ?? '') ?>admin/dashboard.php">Admin</a><?php endif; ?>
        <form method="post" action="<?= e($assetPrefix ?? '') ?>logout.php" class="logout-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="nav-cta" type="submit"><?= !empty($isHome) ? 'Logout' : 'Sign out' ?></button></form>
        <?php else: ?>
        <a href="<?= e($assetPrefix ?? '') ?>login.php"><?= !empty($isHome) ? 'Login' : 'Sign in' ?></a>
        <a class="nav-cta" href="<?= e($assetPrefix ?? '') ?>register.php"><?= !empty($isHome) ? 'Register' : 'Create account' ?></a>
        <?php endif; ?>
    <?php endif; ?>
    </nav>
</header>
<main class="container">
<?php foreach (['success' => 'success', 'error' => 'error'] as $key => $class): ?>
    <?php if ($msg = flash($key)): ?>
        <?php $welcome = $key === 'success' && str_starts_with($msg, 'Welcome back, '); ?>
        <div class="notice <?= $class ?><?= $welcome ? ' welcome-toast' : '' ?>" role="status">
            <?= $welcome ? '<span>' : '' ?><?= e($msg) ?><?php if ($welcome): ?>
                </span><button type="button" class="toast-close" aria-label="Dismiss welcome message">&times;</button>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endforeach; ?>
