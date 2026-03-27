<?php
// ============================================================
// admin/users.php — Manage Users
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

startSecureSession();
requireAdmin();

$pdo = getPDO();

// ── Handle role toggle ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_role') {
        $uid     = (int)($_POST['user_id'] ?? 0);
        $newRole = $_POST['new_role'] ?? 'developer';

        // Prevent self-demotion
        if ($uid !== (int)currentUser()['id'] && in_array($newRole, ['admin','developer'])) {
            $pdo->prepare('UPDATE users SET role = :r WHERE id = :id')
                ->execute([':r' => $newRole, ':id' => $uid]);
            setFlash('success', 'Role updated.');
        } else {
            setFlash('error', 'You cannot change your own role.');
        }
        redirect('/admin/users.php');
    }

    if ($action === 'delete') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid !== (int)currentUser()['id']) {
            $pdo->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $uid]);
            setFlash('success', 'User deleted.');
        } else {
            setFlash('error', 'You cannot delete your own account.');
        }
        redirect('/admin/users.php');
    }
}

// ── Fetch users with stats ────────────────────────────────────
$users = $pdo->query(
    'SELECT u.id, u.username, u.email, u.role, u.avatar_color, u.created_at,
            COUNT(p.id) AS prompt_count,
            COALESCE(SUM(p.copy_count), 0) AS total_copies
     FROM users u
     LEFT JOIN prompts p ON u.id = p.user_id
     GROUP BY u.id
     ORDER BY u.created_at DESC'
)->fetchAll();

$pageTitle = 'Manage Users';
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div style="font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.12em;color:var(--text-muted);padding:0 0.85rem;margin-bottom:0.75rem">Admin Panel</div>
        <a href="/admin/dashboard.php"  class="admin-nav-item"><span class="icon">📊</span> Dashboard</a>
        <a href="/admin/categories.php" class="admin-nav-item"><span class="icon">🏷️</span> Categories</a>
        <a href="/admin/users.php"      class="admin-nav-item active"><span class="icon">👥</span> Users</a>
        <a href="/admin/prompts.php"    class="admin-nav-item"><span class="icon">⚡</span> All Prompts</a>
        <div style="margin-top:2rem;padding-top:1rem;border-top:1px solid var(--border)">
            <a href="/index.php" class="admin-nav-item"><span class="icon">←</span> Back to Library</a>
        </div>
    </aside>

    <main class="admin-content">
        <div class="admin-header fade-up">
            <h1 style="font-size:1.75rem">Users <span style="font-size:1rem;color:var(--text-muted);font-weight:400">(<?= count($users) ?>)</span></h1>
        </div>

        <div class="table-container fade-up stagger-1">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Prompts</th>
                        <th>Copies</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <?php $isSelf = $u['id'] == currentUser()['id']; ?>
                    <tr>
                        <td>
                            <div class="flex gap-1" style="align-items:center">
                                <div class="avatar" style="width:32px;height:32px;font-size:0.7rem;background:<?= e($u['avatar_color']) ?>;flex-shrink:0">
                                    <?= e(getInitials($u['username'])) ?>
                                </div>
                                <div>
                                    <div style="font-weight:600">@<?= e($u['username']) ?></div>
                                    <?php if ($isSelf): ?>
                                    <div style="font-size:0.72rem;color:var(--accent)">You</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td style="font-size:0.85rem;color:var(--text-secondary)"><?= e($u['email']) ?></td>
                        <td>
                            <span class="role-badge role-<?= e($u['role']) ?>"><?= e($u['role']) ?></span>
                        </td>
                        <td style="font-family:var(--font-mono);color:var(--accent)"><?= $u['prompt_count'] ?></td>
                        <td style="font-family:var(--font-mono);color:var(--text-muted)"><?= $u['total_copies'] ?></td>
                        <td style="font-size:0.82rem;color:var(--text-muted)"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                        <td>
                            <?php if (!$isSelf): ?>
                            <div class="flex gap-1">
                                <!-- Toggle role -->
                                <form method="POST" style="display:inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action"   value="toggle_role">
                                    <input type="hidden" name="user_id"  value="<?= $u['id'] ?>">
                                    <input type="hidden" name="new_role" value="<?= $u['role'] === 'admin' ? 'developer' : 'admin' ?>">
                                    <button type="submit" class="icon-btn"
                                            title="Toggle role"
                                            data-confirm="Change role of @<?= e(addslashes($u['username'])) ?> to <?= $u['role'] === 'admin' ? 'developer' : 'admin' ?>?">
                                        <?= $u['role'] === 'admin' ? '⬇' : '⬆' ?>
                                    </button>
                                </form>
                                <!-- Delete user -->
                                <form method="POST" style="display:inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action"  value="delete">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="icon-btn" style="color:var(--accent-3)"
                                            data-confirm="Delete user @<?= e(addslashes($u['username'])) ?>? All their prompts will also be deleted."
                                            title="Delete user">🗑</button>
                                </form>
                            </div>
                            <?php else: ?>
                            <span style="font-size:0.78rem;color:var(--text-muted)">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
