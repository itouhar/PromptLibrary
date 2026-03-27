<?php
// ============================================================
// pages/prompts/my-prompts.php — User's Own Prompts
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

startSecureSession();
requireLogin();

$user = currentUser();
$pdo  = getPDO();

$stmt = $pdo->prepare(
    'SELECT p.id, p.title, p.description, p.copy_count, p.is_public, p.created_at,
            c.name AS category_name, c.icon AS category_icon, c.color AS category_color, c.slug AS category_slug
     FROM prompts p
     INNER JOIN categories c ON p.category_id = c.id
     WHERE p.user_id = :uid
     ORDER BY p.created_at DESC'
);
$stmt->execute([':uid' => $user['id']]);
$prompts = $stmt->fetchAll();

// Total copies made from user's prompts
$copyStmt = $pdo->prepare('SELECT SUM(copy_count) FROM prompts WHERE user_id = :uid');
$copyStmt->execute([':uid' => $user['id']]);
$totalCopies = (int)$copyStmt->fetchColumn();

function hexToRgb(string $hex): string
{
    $hex = ltrim($hex, '#');
    [$r, $g, $b] = sscanf($hex, "%02x%02x%02x");
    return "$r,$g,$b";
}

$pageTitle = 'My Prompts';
?>
<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main>
    <section class="page-hero container">
        <div class="hero-eyebrow">My Workspace</div>
        <h1 class="hero-title">My <span class="highlight">Prompts</span></h1>
        <p class="hero-description">All the prompts you've contributed to the library.</p>
    </section>

    <div class="container">
        <!-- Quick Stats -->
        <div class="detail-stats fade-up" style="margin-bottom:2.5rem">
            <div class="stat-card">
                <div class="stat-value"><?= count($prompts) ?></div>
                <div class="stat-label">Prompts Created</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $totalCopies ?></div>
                <div class="stat-label">Total Copies</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="font-size:1rem;color:var(--text-primary)">@<?= e($user['username']) ?></div>
                <div class="stat-label">Your Handle</div>
            </div>
        </div>

        <div class="flex-between mb-4 fade-up stagger-1">
            <h2 style="font-size:1.25rem">All your prompts</h2>
            <a href="/pages/prompts/create.php" class="btn btn-primary btn-sm">+ New Prompt</a>
        </div>

        <?php if (empty($prompts)): ?>
        <div class="empty-state">
            <div class="empty-icon">📭</div>
            <h3>No prompts yet</h3>
            <p>Start contributing to the knowledge base!</p>
            <a href="/pages/prompts/create.php" class="btn btn-primary">Create your first prompt</a>
        </div>
        <?php else: ?>
        <div class="table-container fade-up stagger-2">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Copies</th>
                        <th>Visibility</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($prompts as $p): ?>
                    <tr>
                        <td>
                            <a href="/pages/prompts/view.php?id=<?= $p['id'] ?>"
                               style="font-weight:600;color:var(--text-primary);transition:color 200ms"
                               onmouseover="this.style.color='var(--accent)'"
                               onmouseout="this.style.color='var(--text-primary)'">
                                <?= e($p['title']) ?>
                            </a>
                            <?php if ($p['description']): ?>
                            <div style="font-size:0.78rem;color:var(--text-muted);margin-top:0.2rem">
                                <?= e(truncate($p['description'], 80)) ?>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="category-badge"
                                  style="--cat-color:<?= e($p['category_color']) ?>;--cat-rgb:<?= hexToRgb($p['category_color']) ?>">
                                <?= e($p['category_icon']) ?> <?= e($p['category_name']) ?>
                            </span>
                        </td>
                        <td>
                            <span style="font-family:var(--font-mono);font-size:0.9rem;color:var(--accent)">
                                <?= $p['copy_count'] ?>
                            </span>
                        </td>
                        <td>
                            <span class="role-badge <?= $p['is_public'] ? 'role-developer' : 'role-admin' ?>">
                                <?= $p['is_public'] ? 'Public' : 'Private' ?>
                            </span>
                        </td>
                        <td style="color:var(--text-muted);font-size:0.82rem">
                            <?= timeAgo($p['created_at']) ?>
                        </td>
                        <td>
                            <div class="flex gap-1">
                                <a href="/pages/prompts/view.php?id=<?= $p['id'] ?>" class="icon-btn" title="View">👁</a>
                                <a href="/pages/prompts/edit.php?id=<?= $p['id'] ?>" class="icon-btn" title="Edit">✏️</a>
                                <a href="/pages/prompts/delete.php?id=<?= $p['id'] ?>"
                                   class="icon-btn" title="Delete"
                                   style="color:var(--accent-3)"
                                   data-confirm="Delete '<?= e(addslashes($p['title'])) ?>'? This cannot be undone.">🗑</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
