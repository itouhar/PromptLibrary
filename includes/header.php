<?php
// ============================================================
// includes/header.php — Shared Page Header
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

startSecureSession();
$user  = currentUser();
$flash = getFlash();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? APP_NAME) ?> — <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=JetBrains+Mono:wght@300;400;500&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>

<nav class="navbar">
    <a href="/index.php" class="navbar-brand">
        <span class="brand-icon">⚡</span>
        <span class="brand-text">Prompt<span class="brand-accent">Repo</span></span>
    </a>

    <div class="navbar-center">
        <a href="/index.php" class="nav-link <?= $currentPage === 'index' ? 'active' : '' ?>">Library</a>
        <?php if (isLoggedIn()): ?>
        <a href="/pages/prompts/create.php" class="nav-link <?= $currentPage === 'create' ? 'active' : '' ?>">+ New Prompt</a>
        <?php if (isAdmin()): ?>
        <a href="/admin/dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">Admin</a>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="navbar-actions">
        <?php if (isLoggedIn()): ?>
            <a href="/pages/prompts/my-prompts.php" class="nav-link">My Prompts</a>
            <div class="user-menu">
                <div class="avatar" style="background: <?= e($user['color']) ?>" title="<?= e($user['username']) ?>">
                    <?= e(getInitials($user['username'])) ?>
                </div>
                <div class="dropdown">
                    <span class="dropdown-name">@<?= e($user['username']) ?></span>
                    <a href="/pages/auth/logout.php" class="dropdown-item logout">Sign out</a>
                </div>
            </div>
        <?php else: ?>
            <a href="/pages/auth/login.php" class="btn btn-ghost">Sign in</a>
            <a href="/pages/auth/register.php" class="btn btn-primary">Get started</a>
        <?php endif; ?>
    </div>
</nav>

<?php if ($flash): ?>
<div class="flash flash-<?= e($flash['type']) ?>" id="flash-msg">
    <span><?= e($flash['message']) ?></span>
    <button onclick="this.parentElement.remove()" class="flash-close">×</button>
</div>
<?php endif; ?>
