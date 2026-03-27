<?php
// ============================================================
// pages/prompts/view.php — Single Prompt View
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

startSecureSession();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect('/index.php');

$pdo  = getPDO();
$stmt = $pdo->prepare(
    'SELECT p.*, 
            c.name AS category_name, c.slug AS category_slug,
            c.icon AS category_icon, c.color AS category_color,
            u.username AS author, u.avatar_color AS author_color
     FROM prompts p
     INNER JOIN categories c ON p.category_id = c.id
     INNER JOIN users u ON p.user_id = u.id
     WHERE p.id = :id LIMIT 1'
);
$stmt->execute([':id' => $id]);
$prompt = $stmt->fetch();

if (!$prompt) {
    setFlash('error', 'Prompt not found.');
    redirect('/index.php');
}

$user = currentUser();
$canEdit = isLoggedIn() && ($user['id'] == $prompt['user_id'] || isAdmin());

$pageTitle = $prompt['title'];

function hexToRgb(string $hex): string
{
    $hex = ltrim($hex, '#');
    [$r, $g, $b] = sscanf($hex, "%02x%02x%02x");
    return "$r,$g,$b";
}
?>
<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main>
    <div class="prompt-detail">

        <!-- Breadcrumb -->
        <div class="flex gap-1 mb-4" style="font-size:0.85rem;color:var(--text-muted);">
            <a href="/index.php" style="color:var(--text-muted)">Library</a>
            <span>›</span>
            <a href="/index.php?category=<?= e($prompt['category_slug']) ?>"
               style="color:var(--cat-color,var(--accent))">
                <?= e($prompt['category_icon']) ?> <?= e($prompt['category_name']) ?>
            </a>
        </div>

        <!-- Header -->
        <div class="detail-header fade-up"
             style="--cat-color:<?= e($prompt['category_color']) ?>;--cat-rgb:<?= hexToRgb($prompt['category_color']) ?>">
            <div class="detail-meta">
                <span class="category-badge">
                    <?= e($prompt['category_icon']) ?> <?= e($prompt['category_name']) ?>
                </span>

                <?php if ($canEdit): ?>
                <a href="/pages/prompts/edit.php?id=<?= $prompt['id'] ?>" class="btn btn-ghost btn-sm">✏️ Edit</a>
                <a href="/pages/prompts/delete.php?id=<?= $prompt['id'] ?>"
                   class="btn btn-danger btn-sm"
                   data-confirm="Delete this prompt? This action cannot be undone.">🗑 Delete</a>
                <?php endif; ?>
            </div>

            <h1 class="detail-title hero-title"><?= e($prompt['title']) ?></h1>

            <?php if ($prompt['description']): ?>
            <p class="detail-description"><?= e($prompt['description']) ?></p>
            <?php endif; ?>
        </div>

        <!-- Stats -->
        <div class="detail-stats fade-up stagger-1">
            <div class="stat-card">
                <div class="stat-value"><?= $prompt['copy_count'] ?></div>
                <div class="stat-label">Times Copied</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="font-size:1.1rem;color:var(--text-primary)">
                    <?= e($prompt['author']) ?>
                </div>
                <div class="stat-label">Author</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="font-size:1rem;color:var(--text-secondary)">
                    <?= date('M j, Y', strtotime($prompt['created_at'])) ?>
                </div>
                <div class="stat-label">Published</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="font-size:0.9rem;color:var(--accent)">
                    <?= e($prompt['model_target']) ?>
                </div>
                <div class="stat-label">Target Model</div>
            </div>
        </div>

        <!-- Prompt Content -->
        <div class="prompt-content-block fade-up stagger-2">
            <div class="content-toolbar">
                <span class="content-toolbar-label">PROMPT CONTENT</span>
                <button class="copy-btn"
                        data-copy="<?= e($prompt['content']) ?>"
                        data-prompt-id="<?= $prompt['id'] ?>">
                    ⎘ Copy to clipboard
                </button>
            </div>
            <div class="content-body"><?= e($prompt['content']) ?></div>
        </div>

        <!-- Author card -->
        <div class="flex gap-2 fade-up stagger-3" style="align-items:center;margin-bottom:2rem">
            <div class="avatar" style="width:44px;height:44px;font-size:0.9rem;background:<?= e($prompt['author_color']) ?>">
                <?= e(getInitials($prompt['author'])) ?>
            </div>
            <div>
                <div style="font-weight:600;font-size:0.95rem">@<?= e($prompt['author']) ?></div>
                <div style="font-size:0.8rem;color:var(--text-muted)">
                    Added <?= timeAgo($prompt['created_at']) ?>
                    <?php if ($prompt['updated_at'] !== $prompt['created_at']): ?>
                    · Updated <?= timeAgo($prompt['updated_at']) ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Back link -->
        <a href="/index.php?category=<?= e($prompt['category_slug']) ?>" class="btn btn-ghost">
            ← Back to <?= e($prompt['category_name']) ?> prompts
        </a>

    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
