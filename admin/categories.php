<?php
// ============================================================
// admin/categories.php — Manage Categories
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

startSecureSession();
requireAdmin();

$pdo    = getPDO();
$errors = [];
$editCat = null;

// ── Handle POST actions ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors['global'] = 'Invalid form submission.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create' || $action === 'update') {
            $name  = trim($_POST['name']        ?? '');
            $icon  = trim($_POST['icon']        ?? '📁');
            $color = trim($_POST['color']       ?? '#6c63ff');
            $desc  = trim($_POST['description'] ?? '');
            $slug  = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));

            if (empty($name)) {
                $errors['name'] = 'Category name is required.';
            } elseif (strlen($name) > 80) {
                $errors['name'] = 'Name must be under 80 characters.';
            }

            if (empty($errors)) {
                if ($action === 'create') {
                    // Check unique
                    $chk = $pdo->prepare('SELECT id FROM categories WHERE name = :n OR slug = :s');
                    $chk->execute([':n' => $name, ':s' => $slug]);
                    if ($chk->fetch()) {
                        $errors['name'] = 'A category with this name already exists.';
                    } else {
                        $stmt = $pdo->prepare(
                            'INSERT INTO categories (name, slug, icon, color, description) VALUES (:n,:s,:i,:c,:d)'
                        );
                        $stmt->execute([':n'=>$name,':s'=>$slug,':i'=>$icon,':c'=>$color,':d'=>$desc]);
                        setFlash('success', 'Category "' . $name . '" created!');
                        redirect('/admin/categories.php');
                    }
                } else {
                    $editId = (int)($_POST['edit_id'] ?? 0);
                    $stmt   = $pdo->prepare(
                        'UPDATE categories SET name=:n, slug=:s, icon=:i, color=:c, description=:d WHERE id=:id'
                    );
                    $stmt->execute([':n'=>$name,':s'=>$slug,':i'=>$icon,':c'=>$color,':d'=>$desc,':id'=>$editId]);
                    setFlash('success', 'Category updated!');
                    redirect('/admin/categories.php');
                }
            }
        }

        if ($action === 'delete') {
            $delId = (int)($_POST['delete_id'] ?? 0);
            // Check if prompts use this category
            $used = $pdo->prepare('SELECT COUNT(*) FROM prompts WHERE category_id = :id');
            $used->execute([':id' => $delId]);
            if ((int)$used->fetchColumn() > 0) {
                setFlash('error', 'Cannot delete: this category has prompts assigned to it.');
            } else {
                $pdo->prepare('DELETE FROM categories WHERE id = :id')->execute([':id' => $delId]);
                setFlash('success', 'Category deleted.');
            }
            redirect('/admin/categories.php');
        }
    }
}

// ── Handle edit load ──────────────────────────────────────────
if (isset($_GET['edit'])) {
    $stmt    = $pdo->prepare('SELECT * FROM categories WHERE id = :id');
    $stmt->execute([':id' => (int)$_GET['edit']]);
    $editCat = $stmt->fetch() ?: null;
}

// ── Fetch all categories with prompt count ────────────────────
$categories = $pdo->query(
    'SELECT c.*, COUNT(p.id) AS prompt_count
     FROM categories c
     LEFT JOIN prompts p ON c.id = p.category_id
     GROUP BY c.id
     ORDER BY c.name ASC'
)->fetchAll();

$pageTitle = 'Manage Categories';
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div style="font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.12em;color:var(--text-muted);padding:0 0.85rem;margin-bottom:0.75rem">Admin Panel</div>
        <a href="/admin/dashboard.php"  class="admin-nav-item"><span class="icon">📊</span> Dashboard</a>
        <a href="/admin/categories.php" class="admin-nav-item active"><span class="icon">🏷️</span> Categories</a>
        <a href="/admin/users.php"      class="admin-nav-item"><span class="icon">👥</span> Users</a>
        <a href="/admin/prompts.php"    class="admin-nav-item"><span class="icon">⚡</span> All Prompts</a>
        <div style="margin-top:2rem;padding-top:1rem;border-top:1px solid var(--border)">
            <a href="/index.php" class="admin-nav-item"><span class="icon">←</span> Back to Library</a>
        </div>
    </aside>

    <main class="admin-content">
        <div class="admin-header fade-up">
            <h1 style="font-size:1.75rem">Categories</h1>
        </div>

        <?php if (!empty($errors['global'])): ?>
        <div class="flash flash-error" style="position:static;margin-bottom:1rem;animation:none"><?= e($errors['global']) ?></div>
        <?php endif; ?>

        <div style="display:grid;grid-template-columns:1fr 380px;gap:1.5rem;align-items:start">

            <!-- Category List -->
            <div class="fade-up stagger-1">
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr><th>Category</th><th>Slug</th><th>Prompts</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <span class="category-badge"
                                          style="--cat-color:<?= e($cat['color']) ?>;--cat-rgb:<?= ltrim($cat['color'],'#') ?>">
                                        <?= e($cat['icon']) ?> <?= e($cat['name']) ?>
                                    </span>
                                </td>
                                <td style="font-family:var(--font-mono);font-size:0.8rem;color:var(--text-muted)"><?= e($cat['slug']) ?></td>
                                <td style="font-family:var(--font-mono);color:var(--accent)"><?= $cat['prompt_count'] ?></td>
                                <td>
                                    <div class="flex gap-1">
                                        <a href="/admin/categories.php?edit=<?= $cat['id'] ?>" class="icon-btn" title="Edit">✏️</a>
                                        <form method="POST" style="display:inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action"    value="delete">
                                            <input type="hidden" name="delete_id" value="<?= $cat['id'] ?>">
                                            <button type="submit" class="icon-btn"
                                                    style="color:var(--accent-3)"
                                                    data-confirm="Delete category '<?= e(addslashes($cat['name'])) ?>'?"
                                                    title="Delete">🗑</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Create / Edit Form -->
            <div class="fade-up stagger-2">
                <div class="form-card" style="padding:1.75rem">
                    <h3 style="margin-bottom:1.5rem;font-size:1rem">
                        <?= $editCat ? '✏️ Edit Category' : '+ New Category' ?>
                    </h3>

                    <form method="POST" novalidate>
                        <?= csrfField() ?>
                        <input type="hidden" name="action"  value="<?= $editCat ? 'update' : 'create' ?>">
                        <?php if ($editCat): ?>
                        <input type="hidden" name="edit_id" value="<?= $editCat['id'] ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label class="form-label">Name *</label>
                            <input type="text" name="name" class="form-control"
                                   value="<?= e($editCat['name'] ?? '') ?>" placeholder="e.g. DevOps" required>
                            <?php if (!empty($errors['name'])): ?><span class="form-error"><?= e($errors['name']) ?></span><?php endif; ?>
                        </div>

                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                            <div class="form-group">
                                <label class="form-label">Icon (emoji)</label>
                                <input type="text" name="icon" class="form-control"
                                       value="<?= e($editCat['icon'] ?? '📁') ?>" placeholder="📁">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Color</label>
                                <input type="color" name="color" class="form-control"
                                       value="<?= e($editCat['color'] ?? '#6c63ff') ?>"
                                       style="height:42px;padding:4px 8px;cursor:pointer">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Description</label>
                            <input type="text" name="description" class="form-control"
                                   value="<?= e($editCat['description'] ?? '') ?>"
                                   placeholder="Short description of this category">
                        </div>

                        <div class="flex gap-2">
                            <?php if ($editCat): ?>
                            <a href="/admin/categories.php" class="btn btn-ghost btn-sm">Cancel</a>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-primary w-full">
                                <?= $editCat ? '💾 Update' : '+ Create' ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
