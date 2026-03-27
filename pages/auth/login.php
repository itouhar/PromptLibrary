<?php
// ============================================================
// pages/auth/login.php — User Login
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

startSecureSession();

if (isLoggedIn()) {
    redirect('/index.php');
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors['global'] = 'Invalid form submission. Please try again.';
    } else {
        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');

        // Server-side validation
        if (empty($email))    $errors['email']    = 'Email is required.';
        if (empty($password)) $errors['password'] = 'Password is required.';

        if (empty($errors)) {
            $pdo  = getPDO();
            $stmt = $pdo->prepare('SELECT id, username, email, password, role, avatar_color FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                loginUser($user);
                $redirect = $_GET['redirect'] ?? '/index.php';
                // Sanitize redirect to prevent open redirect
                if (!str_starts_with($redirect, '/')) $redirect = '/index.php';
                setFlash('success', 'Welcome back, ' . $user['username'] . '!');
                redirect($redirect);
            } else {
                $errors['global'] = 'Invalid email or password.';
            }
        }
    }
}

$pageTitle = 'Sign In';
?>
<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<div class="auth-page">
    <div class="auth-card fade-up">
        <div class="auth-logo">
            <div class="logo-icon">⚡</div>
            <h1 class="auth-title">Welcome back</h1>
            <p class="auth-subtitle">Sign in to access your prompt library</p>
        </div>

        <?php if (!empty($errors['global'])): ?>
        <div class="flash flash-error" style="position:static;margin-bottom:1.25rem;animation:none;">
            <?= e($errors['global']) ?>
        </div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <?= csrfField() ?>

            <div class="form-group">
                <label class="form-label" for="email">Email address</label>
                <div class="input-with-icon">
                    <span class="input-icon">✉</span>
                    <input type="email" name="email" id="email" class="form-control"
                           value="<?= e($email) ?>"
                           placeholder="you@devgenius.io"
                           autocomplete="email" autofocus>
                </div>
                <?php if (!empty($errors['email'])): ?>
                <span class="form-error"><?= e($errors['email']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <div class="input-with-icon">
                    <span class="input-icon">🔒</span>
                    <input type="password" name="password" id="password" class="form-control"
                           placeholder="••••••••"
                           autocomplete="current-password">
                </div>
                <?php if (!empty($errors['password'])): ?>
                <span class="form-error"><?= e($errors['password']) ?></span>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:0.5rem;">
                Sign In →
            </button>
        </form>

        <p class="auth-link">
            Don't have an account? <a href="/pages/auth/register.php">Create one</a>
        </p>

        <div class="auth-divider">demo credentials</div>
        <p style="text-align:center;font-size:0.8rem;color:var(--text-muted);font-family:var(--font-mono);">
            admin@devgenius.io / password<br>
            alice@devgenius.io / password
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
