<?php
// ============================================================
// pages/auth/register.php — User Registration
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

startSecureSession();

if (isLoggedIn()) redirect('/index.php');

$errors   = [];
$username = '';
$email    = '';

// Palette for random avatar colors
$avatarColors = ['#6c63ff','#00d4aa','#ff6b6b','#f7dc6f','#4ecdc4','#45b7d1','#82e0aa','#e59866'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors['global'] = 'Invalid form submission.';
    } else {
        $username  = trim($_POST['username']  ?? '');
        $email     = trim($_POST['email']     ?? '');
        $password  = trim($_POST['password']  ?? '');
        $password2 = trim($_POST['password2'] ?? '');

        // Validation
        if (empty($username)) {
            $errors['username'] = 'Username is required.';
        } elseif (!preg_match('/^[a-z0-9_]{3,50}$/i', $username)) {
            $errors['username'] = 'Username must be 3–50 chars (letters, numbers, underscores).';
        }

        if (empty($email)) {
            $errors['email'] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        if (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        }

        if ($password !== $password2) {
            $errors['password2'] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            $pdo = getPDO();

            // Check uniqueness
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
            $stmt->execute([':u' => $username, ':e' => $email]);
            if ($stmt->fetch()) {
                $errors['global'] = 'Username or email is already taken.';
            } else {
                $hash  = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $color = $avatarColors[array_rand($avatarColors)];

                $insert = $pdo->prepare(
                    'INSERT INTO users (username, email, password, avatar_color) VALUES (:u, :e, :p, :c)'
                );
                $insert->execute([':u' => $username, ':e' => $email, ':p' => $hash, ':c' => $color]);

                // Auto-login after registration
                $newId = (int)$pdo->lastInsertId();
                loginUser([
                    'id'           => $newId,
                    'username'     => $username,
                    'role'         => 'developer',
                    'avatar_color' => $color,
                ]);

                setFlash('success', 'Account created! Welcome to PromptRepo, ' . $username . '!');
                redirect('/index.php');
            }
        }
    }
}

$pageTitle = 'Create Account';
?>
<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<div class="auth-page">
    <div class="auth-card fade-up">
        <div class="auth-logo">
            <div class="logo-icon">🚀</div>
            <h1 class="auth-title">Join the team</h1>
            <p class="auth-subtitle">Create your DevGenius account</p>
        </div>

        <?php if (!empty($errors['global'])): ?>
        <div class="flash flash-error" style="position:static;margin-bottom:1.25rem;animation:none;">
            <?= e($errors['global']) ?>
        </div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <?= csrfField() ?>

            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <div class="input-with-icon">
                    <span class="input-icon">👤</span>
                    <input type="text" name="username" id="username" class="form-control"
                           value="<?= e($username) ?>"
                           placeholder="your_handle"
                           autocomplete="username" autofocus>
                </div>
                <span class="form-hint">3–50 chars, letters, numbers and underscores only</span>
                <?php if (!empty($errors['username'])): ?>
                <span class="form-error"><?= e($errors['username']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Work email</label>
                <div class="input-with-icon">
                    <span class="input-icon">✉</span>
                    <input type="email" name="email" id="email" class="form-control"
                           value="<?= e($email) ?>"
                           placeholder="you@devgenius.io"
                           autocomplete="email">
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
                           placeholder="Min. 8 characters"
                           autocomplete="new-password">
                </div>
                <?php if (!empty($errors['password'])): ?>
                <span class="form-error"><?= e($errors['password']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="password2">Confirm password</label>
                <div class="input-with-icon">
                    <span class="input-icon">🔒</span>
                    <input type="password" name="password2" id="password2" class="form-control"
                           placeholder="Repeat password"
                           autocomplete="new-password">
                </div>
                <?php if (!empty($errors['password2'])): ?>
                <span class="form-error"><?= e($errors['password2']) ?></span>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:0.5rem;">
                Create Account →
            </button>
        </form>

        <p class="auth-link">
            Already have an account? <a href="/pages/auth/login.php">Sign in</a>
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
