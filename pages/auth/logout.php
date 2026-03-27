<?php
// ============================================================
// pages/auth/logout.php — Logout Handler
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

startSecureSession();
logoutUser();
setFlash('info', 'You have been signed out. See you soon!');
redirect('/index.php');
