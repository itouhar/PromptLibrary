<?php
// ============================================================
// admin/prompts.php — Admin: All Prompts
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

startSecureSession();
requireAdmin();

$pdo     = getPDO();
$search  = trim($_GET['q']        ?? '');
$catSlug = trim($_GET['category'] ?? '');
$sortBy  = in_array($_GET['sort'] ?? '', ['newest','oldest','popular']) ? $_GET['sort'] : 'newest';
$pageNum = max(1, (int)($_GET['page'] ?? 1));

$conditions = [];
$params     = [];

if ($search !== '') {
    $conditions[] = '(p.title LIKE :search OR p.description LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}
if ($catSlug !== '') {
    $conditions[] = 'c.slug = :slug';
    $params[':slug'] = $catSlug;
}

$where   = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$orderBy = ['newest' => 'p.created_at DESC', 'oldest' => 'p.created_at ASC', 'popular' => 'p.copy_count DESC'][$sortBy];

$total    = (int)$pdo->prepare("SELECT COUNT(*) FROM prompts p INNER JOIN categories c ON p.category_id=c.id $where")->execute($params) ? $pdo->prepare("SELECT COUNT(*) FROM prompts p INNER JOIN categories c ON p.category_id=c.id $where")->execute($params) : 0;
$cntStmt  = $pdo->prepare("SELECT COUNT(*) FROM prompts p INNER JOIN categories c ON p.category_id=c.id $where");
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();

$pagData  = paginate($total, 15, $pageNum);
$params[':limit']  = 15;
$params[':offset'] = $pagData['offset'];

$stmt = $pdo->prepare(
    "SELECT p.id, p.title, p.copy_count, p.is_public, p.created_at,
            c.name AS cat_name, c.icon AS cat_icon, c.color AS cat_color,
            u.username AS author
     FROM prompts p
     INNER JOIN categories c ON p.category_id = c.id
     INNER JOIN users u ON p.user_id = u.id
     $where ORDER BY $orderBy LIMIT :limit OFFSET :offset"
);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, ($k===':limit'||$k===':offset') ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$prompts = $stmt->fetchAll();

$categories = $pdo->query('SELECT name, slug FROM categories ORDER BY name ASC')->fetchAll();

function hexToRgb(string $hex): string { $hex=ltrim($hex,'#'); [$r,$g,$b]=sscanf($hex,"%02x%02x%02x"); return "$r,$g,$b"; }
function pageUrl(int $p): string { $q=$_GET; $q['page']=$p; return '?'.http_build_query($q); }

$pageTitle = 'All Prompts';
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div style="font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.12em;color:var(--text-muted);padding:0 0.85rem;margin-bottom:0.75rem">Admin Panel</div>
        <a href="/admin/dashboard.php"  class="admin-nav-item"><span class="icon">📊</span> Dashboard</a>
        <a href="/admin/categories.php" class="admin-nav-item"><span class="icon">🏷️</span> Categories</a>
        <a href="/admin/users.php"      class="admin-nav-item"><span class="icon">👥</span> Users</a>
        <a href="/admin/prompts.php"    class="admin-nav-item active"><span class="icon">⚡</span> All Prompts</a>
        <div style="margin-top:2rem;padding-top:1rem;border-top:1px solid var(--border)">
            <a href="/index.php" class="admin-nav-item"><span class="icon">←</span> Back to Library</a>
        </div>
    </aside>

    <main class="admin-content">
        <div class="admin-header fade-up">
            <h1 style="font-size:1.75rem">All Prompts <span style="font-size:1rem;color:var(--text-muted);font-weight:400">(<?= $total ?>)</span></h1>
            <a href="/pages/prompts/create.php" class="btn btn-primary btn-sm">+ Add Prompt</a>
        </div>

        <!-- Advanced search bar -->
        <form method="GET" class="filter-bar fade-up stagger-1">
            <div class="filter-group" style="flex:2">
                <label>Search</label>
                <div class="input-with-icon">
                    <span class="input-icon">🔍</span>
                    <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Search title or description…">
                </div>
            </div>
            <div class="filter-group">
                <label>Category</label>
                <select name="category" class="form-control">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat['slug']) ?>" <?= $catSlug===$cat['slug']?'selected':'' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Sort</label>
                <select name="sort" class="form-control">
                    <option value="newest"  <?= $sortBy==='newest'?'selected':'' ?>>Newest</option>
                    <option value="oldest"  <?= $sortBy==='oldest'?'selected':'' ?>>Oldest</option>
                    <option value="popular" <?= $sortBy==='popular'?'selected':'' ?>>Most Copied</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
        </form>

        <div class="table-container fade-up stagger-2">
            <table class="data-table">
                <thead>
                    <tr><th>Title</th><th>Category</th><th>Author</th><th>Copies</th><th>Visibility</th><th>Date</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($prompts as $p): ?>
                    <tr>
                        <td>
                            <a href="/pages/prompts/view.php?id=<?= $p['id'] ?>"
                               style="font-weight:600;color:var(--text-primary)"
                               onmouseover="this.style.color='var(--accent)'" onmouseout="this.style.color='var(--text-primary)'">
                                <?= e(truncate($p['title'], 55)) ?>
                            </a>
                        </td>
                        <td>
                            <span class="category-badge" style="--cat-color:<?= e($p['cat_color']) ?>;--cat-rgb:<?= hexToRgb($p['cat_color']) ?>">
                                <?= e($p['cat_icon']) ?> <?= e($p['cat_name']) ?>
                            </span>
                        </td>
                        <td style="font-family:var(--font-mono);font-size:0.82rem">@<?= e($p['author']) ?></td>
                        <td style="font-family:var(--font-mono);color:var(--accent)"><?= $p['copy_count'] ?></td>
                        <td>
                            <span class="role-badge <?= $p['is_public'] ? 'role-developer' : 'role-admin' ?>">
                                <?= $p['is_public'] ? 'Public' : 'Private' ?>
                            </span>
                        </td>
                        <td style="color:var(--text-muted);font-size:0.82rem"><?= timeAgo($p['created_at']) ?></td>
                        <td>
                            <div class="flex gap-1">
                                <a href="/pages/prompts/edit.php?id=<?= $p['id'] ?>" class="icon-btn" title="Edit">✏️</a>
                                <a href="/pages/prompts/delete.php?id=<?= $p['id'] ?>"
                                   class="icon-btn" style="color:var(--accent-3)"
                                   data-confirm="Delete this prompt?" title="Delete">🗑</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($pagData['totalPages'] > 1): ?>
        <div class="pagination">
            <?php if ($pagData['page'] > 1): ?><a href="<?= pageUrl($pagData['page']-1) ?>" class="page-btn">‹</a><?php endif; ?>
            <?php for ($p=1;$p<=$pagData['totalPages'];$p++): ?>
            <a href="<?= pageUrl($p) ?>" class="page-btn <?= $p===$pagData['page']?'active':'' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <?php if ($pagData['page'] < $pagData['totalPages']): ?><a href="<?= pageUrl($pagData['page']+1) ?>" class="page-btn">›</a><?php endif; ?>
        </div>
        <?php endif; ?>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
