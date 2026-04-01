<?php
// ============================================================
// includes/auth.php — Authentication Helpers
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => false, // set true on HTTPS
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function isLoggedIn(): bool
{
    startSecureSession();
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool
{
    return isLoggedIn() && ($_SESSION['user_role'] ?? '') === 'admin';
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: /pages/auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function requireAdmin(): void
{
    if (!isAdmin()) {
        header('Location: /index.php?error=access_denied');
        exit;
    }
}

function currentUser(): array
{
    return [
        'id'       => $_SESSION['user_id']       ?? null,
        'username' => $_SESSION['username']       ?? '',
        'role'     => $_SESSION['user_role']      ?? 'developer',
        'color'    => $_SESSION['avatar_color']   ?? '#6c63ff',
    ];
}

function loginUser(array $user): void
{
    startSecureSession();
    session_regenerate_id(true);
    $_SESSION['user_id']      = $user['id'];
    $_SESSION['username']     = $user['username'];
    $_SESSION['user_role']    = $user['role'];
    $_SESSION['avatar_color'] = $user['avatar_color'];
}

function logoutUser(): void
{
    startSecureSession();
    $_SESSION = [];
    session_destroy();
}

// ── CSRF ─────────────────────────────────────────────────────
function csrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool
{
    startSecureSession();
    return isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}
