<?php
// ============================================================
// admin/dashboard.php — Admin Overview (fixed)
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

startSecureSession();
requireAdmin();

$pdo = getPDO();

$totalPrompts    = (int)$pdo->query('SELECT COUNT(*) FROM prompts')->fetchColumn();
$totalUsers      = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalCategories = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$totalCopies     = (int)$pdo->query('SELECT COALESCE(SUM(copy_count),0) FROM prompts')->fetchColumn();

$topContributors = $pdo->query(
    'SELECT u.id, u.username, u.role, u.avatar_color,
            COUNT(p.id) AS prompt_count,
            COALESCE(SUM(p.copy_count),0) AS total_copies
     FROM users u
     LEFT JOIN prompts p ON u.id = p.user_id
     GROUP BY u.id
     ORDER BY prompt_count DESC, total_copies DESC
     LIMIT 10'
)->fetchAll();

$latestPrompts = $pdo->query(
    'SELECT p.id, p.title, p.copy_count, p.created_at,
            c.name AS category_name, c.icon AS category_icon, c.color AS category_color,
            u.username AS author
     FROM prompts p
     INNER JOIN categories c ON p.category_id = c.id
     INNER JOIN users u ON p.user_id = u.id
     ORDER BY p.created_at DESC
     LIMIT 8'
)->fetchAll();

$catStats = $pdo->query(
    'SELECT c.name, c.icon, c.color, COUNT(p.id) AS count
     FROM categories c
     LEFT JOIN prompts p ON c.id = p.category_id
     GROUP BY c.id
     ORDER BY count DESC'
)->fetchAll();

$pageTitle = 'Admin Dashboard';

function hexToRgb(string $hex): string {
    $hex = ltrim($hex, '#');
    [$r,$g,$b] = sscanf($hex, "%02x%02x%02x");
    return "$r,$g,$b";
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div style="font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.12em;color:var(--text-muted);padding:0 0.85rem;margin-bottom:0.75rem">Admin Panel</div>
        <a href="/admin/dashboard.php"  class="admin-nav-item active"><span class="icon">📊</span> Dashboard</a>
        <a href="/admin/categories.php" class="admin-nav-item"><span class="icon">🏷️</span> Categories</a>
        <a href="/admin/users.php"      class="admin-nav-item"><span class="icon">👥</span> Users</a>
        <a href="/admin/prompts.php"    class="admin-nav-item"><span class="icon">⚡</span> All Prompts</a>
        <div style="margin-top:2rem;padding-top:1rem;border-top:1px solid var(--border)">
            <a href="/index.php" class="admin-nav-item"><span class="icon">←</span> Back to Library</a>
        </div>
    </aside>

    <main class="admin-content">
        <div class="admin-header fade-up">
            <div>
                <h1 style="font-size:1.75rem;margin-bottom:0.25rem">Dashboard</h1>
                <p style="color:var(--text-muted);font-size:0.875rem">Overview of your Prompt Repository</p>
            </div>
            <a href="/pages/prompts/create.php" class="btn btn-primary">+ Add Prompt</a>
        </div>

        <div class="stats-row fade-up stagger-1">
            <div class="stats-card">
                <div class="stats-card-value" style="color:var(--accent)"><?= $totalPrompts ?></div>
                <div class="stats-card-label">Total Prompts</div>
            </div>
            <div class="stats-card">
                <div class="stats-card-value" style="color:#a89cff"><?= $totalUsers ?></div>
                <div class="stats-card-label">Team Members</div>
            </div>
            <div class="stats-card">
                <div class="stats-card-value" style="color:var(--accent-4)"><?= $totalCategories ?></div>
                <div class="stats-card-label">Categories</div>
            </div>
            <div class="stats-card">
                <div class="stats-card-value" style="color:var(--accent-3)"><?= $totalCopies ?></div>
                <div class="stats-card-label">Total Copies</div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem">
            <div class="fade-up stagger-2">
                <div class="flex-between mb-4">
                    <h2 style="font-size:1.1rem">Top Contributors</h2>
                    <a href="/admin/users.php" style="font-size:0.8rem;color:var(--accent)">View all →</a>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead><tr><th>User</th><th>Role</th><th>Prompts</th><th>Copies</th></tr></thead>
                        <tbody>
                            <?php foreach ($topContributors as $c): ?>
                            <tr>
                                <td>
                                    <div class="flex gap-1" style="align-items:center">
                                        <div class="avatar" style="width:28px;height:28px;font-size:0.65rem;background:<?= e($c['avatar_color']) ?>"><?= e(getInitials($c['username'])) ?></div>
                                        <span style="font-weight:500">@<?= e($c['username']) ?></span>
                                    </div>
                                </td>
                                <td><span class="role-badge role-<?= e($c['role']) ?>"><?= e($c['role']) ?></span></td>
                                <td style="font-family:var(--font-mono);color:var(--accent)"><?= $c['prompt_count'] ?></td>
                                <td style="font-family:var(--font-mono);color:var(--text-muted)"><?= $c['total_copies'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="fade-up stagger-3">
                <div class="flex-between mb-4">
                    <h2 style="font-size:1.1rem">By Category</h2>
                    <a href="/admin/categories.php" style="font-size:0.8rem;color:var(--accent)">Manage →</a>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead><tr><th>Category</th><th>Prompts</th><th>Share</th></tr></thead>
                        <tbody>
                            <?php foreach ($catStats as $cat):
                                $pct = $totalPrompts > 0 ? round(($cat['count'] / $totalPrompts) * 100) : 0;
                            ?>
                            <tr>
                                <td>
                                    <span class="category-badge" style="--cat-color:<?= e($cat['color']) ?>;--cat-rgb:<?= hexToRgb($cat['color']) ?>">
                                        <?= e($cat['icon']) ?> <?= e($cat['name']) ?>
                                    </span>
                                </td>
                                <td style="font-family:var(--font-mono)"><?= $cat['count'] ?></td>
                                <td style="width:100px">
                                    <div style="background:var(--bg-elevated);border-radius:3px;height:6px;overflow:hidden">
                                        <div style="width:<?= $pct ?>%;height:100%;background:<?= e($cat['color']) ?>;border-radius:3px"></div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="fade-up stagger-4" style="margin-top:1.5rem">
            <div class="flex-between mb-4">
                <h2 style="font-size:1.1rem">Latest Additions</h2>
                <a href="/admin/prompts.php" style="font-size:0.8rem;color:var(--accent)">View all →</a>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead><tr><th>Title</th><th>Category</th><th>Author</th><th>Copies</th><th>Added</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($latestPrompts as $p): ?>
                        <tr>
                            <td>
                                <a href="/pages/prompts/view.php?id=<?= $p['id'] ?>"
                                   style="font-weight:600;color:var(--text-primary)"
                                   onmouseover="this.style.color='var(--accent)'" onmouseout="this.style.color='var(--text-primary)'">
                                    <?= e(truncate($p['title'], 60)) ?>
                                </a>
                            </td>
                            <td>
                                <span class="category-badge" style="--cat-color:<?= e($p['category_color']) ?>;--cat-rgb:<?= hexToRgb($p['category_color']) ?>">
                                    <?= e($p['category_icon']) ?> <?= e($p['category_name']) ?>
                                </span>
                            </td>
                            <td style="font-family:var(--font-mono);font-size:0.82rem">@<?= e($p['author']) ?></td>
                            <td style="font-family:var(--font-mono);color:var(--accent)"><?= $p['copy_count'] ?></td>
                            <td style="color:var(--text-muted);font-size:0.82rem"><?= timeAgo($p['created_at']) ?></td>
                            <td>
                                <div class="flex gap-1">
                                    <a href="/pages/prompts/edit.php?id=<?= $p['id'] ?>" class="icon-btn" title="Edit">✏️</a>
                                    <a href="/pages/prompts/delete.php?id=<?= $p['id'] ?>" class="icon-btn" style="color:var(--accent-3)" data-confirm="Delete this prompt?" title="Delete">🗑</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
