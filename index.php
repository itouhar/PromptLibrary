<?php
// ============================================================
// index.php — Public Prompt Library
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

startSecureSession();

$pdo = getPDO();

// ── Input ────────────────────────────────────────────────────
$search     = trim($_GET['q']          ?? '');
$catSlug    = trim($_GET['category']   ?? '');
$sortBy     = in_array($_GET['sort'] ?? '', ['newest','oldest','popular']) ? $_GET['sort'] : 'newest';
$pageNum    = max(1, (int)($_GET['page'] ?? 1));

// ── Fetch categories for filter bar ──────────────────────────
$categories = $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();

// ── Build query with prepared statements ──────────────────────
$conditions = ['p.is_public = 1'];
$params     = [];

if ($search !== '') {
    $conditions[] = '(p.title LIKE :search OR p.description LIKE :search OR p.content LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

if ($catSlug !== '') {
    $conditions[] = 'c.slug = :cat_slug';
    $params[':cat_slug'] = $catSlug;
}

$where = 'WHERE ' . implode(' AND ', $conditions);

$orderMap = [
    'newest'  => 'p.created_at DESC',
    'oldest'  => 'p.created_at ASC',
    'popular' => 'p.copy_count DESC',
];
$orderBy = $orderMap[$sortBy];

// Count total for pagination
$countSql  = "SELECT COUNT(*) FROM prompts p 
              INNER JOIN categories c ON p.category_id = c.id 
              INNER JOIN users u ON p.user_id = u.id 
              $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$pagData = paginate($total, PROMPTS_PER_PAGE, $pageNum);
$params[':limit']  = PROMPTS_PER_PAGE;
$params[':offset'] = $pagData['offset'];

$sql = "SELECT p.id, p.title, p.content, p.description, p.model_target,
               p.copy_count, p.created_at,
               c.name  AS category_name,
               c.slug  AS category_slug,
               c.icon  AS category_icon,
               c.color AS category_color,
               u.username AS author
        FROM prompts p
        INNER JOIN categories c ON p.category_id = c.id
        INNER JOIN users u ON p.user_id = u.id
        $where
        ORDER BY $orderBy
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
// Bind with explicit types for LIMIT/OFFSET
foreach ($params as $key => $val) {
    $type = ($key === ':limit' || $key === ':offset') ? PDO::PARAM_INT : PDO::PARAM_STR;
    $stmt->bindValue($key, $val, $type);
}
$stmt->execute();
$prompts = $stmt->fetchAll();

// Build current category for display
$currentCat = null;
if ($catSlug) {
    foreach ($categories as $cat) {
        if ($cat['slug'] === $catSlug) { $currentCat = $cat; break; }
    }
}

$pageTitle = $currentCat ? $currentCat['name'] . ' Prompts' : 'Prompt Library';

// Helper: build page URL preserving current filters
function pageUrl(int $p): string
{
    $params = $_GET;
    $params['page'] = $p;
    return '?' . http_build_query($params);
}

// Helper: hex to RGB
function hexToRgb(string $hex): string
{
    $hex = ltrim($hex, '#');
    [$r, $g, $b] = sscanf($hex, "%02x%02x%02x");
    return "$r,$g,$b";
}
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main>
    <!-- Hero -->
    <section class="page-hero container">
        <h1 class="hero-title">
            <?php if ($currentCat): ?>
                <?= e($currentCat['icon']) ?> <?= e($currentCat['name']) ?> <span class="highlight">Prompts</span>
            <?php elseif ($search): ?>
                Results for <span class="highlight">"<?= e($search) ?>"</span>
            <?php else: ?>
                The <span class="highlight">Prompt</span> Library
            <?php endif; ?>
        </h1>

    </section>

    <div class="container">

        <!-- Category chips -->
        <div class="category-filters fade-up">
            <a class="cat-chip <?= $catSlug === '' ? 'active' : '' ?>"
               href="?<?= http_build_query(array_merge($_GET, ['category' => '', 'page' => 1])) ?>"
               style="--cat-color: var(--accent); --cat-rgb: 0,212,170">
                🌐 All
            </a>
            <?php foreach ($categories as $cat): ?>
            <a class="cat-chip <?= $catSlug === $cat['slug'] ? 'active' : '' ?>"
               href="?<?= http_build_query(array_merge($_GET, ['category' => $cat['slug'], 'page' => 1])) ?>"
               style="--cat-color: <?= e($cat['color']) ?>; --cat-rgb: <?= hexToRgb($cat['color']) ?>">
                <?= e($cat['icon']) ?> <?= e($cat['name']) ?>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Filter bar -->
        <form method="GET" class="filter-bar fade-up stagger-1">
            <?php if ($catSlug): ?>
                <input type="hidden" name="category" value="<?= e($catSlug) ?>">
            <?php endif; ?>

            <div class="filter-group" style="flex:2">
                <label for="q">Search prompts</label>
                <div class="input-with-icon">
                    <span class="input-icon">🔍</span>
                    <input type="text" name="q" id="q" class="form-control"
                           placeholder="Search by title, description, content…"
                           value="<?= e($search) ?>" autocomplete="off">
                </div>
            </div>

            <div class="filter-group">
                <label for="sort">Sort by</label>
                <select name="sort" id="sort" class="form-control">
                    <option value="newest"  <?= $sortBy === 'newest'  ? 'selected' : '' ?>>Newest first</option>
                    <option value="oldest"  <?= $sortBy === 'oldest'  ? 'selected' : '' ?>>Oldest first</option>
                    <option value="popular" <?= $sortBy === 'popular' ? 'selected' : '' ?>>Most copied</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Search</button>
        </form>

        <!-- Results bar -->
        <div class="results-bar fade-up stagger-2">
            <span class="results-count">
                <strong><?= $total ?></strong> prompt<?= $total !== 1 ? 's' : '' ?> found
                <?php if ($search): ?> for <em>"<?= e($search) ?>"</em><?php endif; ?>
            </span>
            <?php if (isLoggedIn()): ?>
            <a href="/pages/prompts/create.php" class="btn btn-primary btn-sm">+ Add Prompt</a>
            <?php endif; ?>
        </div>

        <!-- Prompts Grid -->
        <?php if (empty($prompts)): ?>
        <div class="empty-state">
            <div class="empty-icon">🔭</div>
            <h3>No prompts found</h3>
            <p>Try different keywords or browse another category.</p>
            <?php if (isLoggedIn()): ?>
            <a href="/pages/prompts/create.php" class="btn btn-primary">Be the first to add one</a>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="prompts-grid">
            <?php foreach ($prompts as $prompt): ?>
            <div class="prompt-card"
                 style="--cat-color: <?= e($prompt['category_color']) ?>; --cat-rgb: <?= hexToRgb($prompt['category_color']) ?>"
                 data-prompt="<?= e($prompt['content']) ?>">

                <div class="card-header">
                    <span class="category-badge"
                          style="--cat-color: <?= e($prompt['category_color']) ?>; --cat-rgb: <?= hexToRgb($prompt['category_color']) ?>">
                        <?= e($prompt['category_icon']) ?> <?= e($prompt['category_name']) ?>
                    </span>

                    <div class="card-actions">
                        <a href="/pages/prompts/view.php?id=<?= $prompt['id'] ?>" class="icon-btn" title="View">👁</a>
                        <?php if (isLoggedIn() && (currentUser()['id'] == ($prompt['user_id'] ?? 0) || isAdmin())): ?>
                        <a href="/pages/prompts/edit.php?id=<?= $prompt['id'] ?>" class="icon-btn" title="Edit">✏️</a>
                        <?php endif; ?>
                    </div>
                </div>

                <a href="/pages/prompts/view.php?id=<?= $prompt['id'] ?>">
                    <h3 class="card-title"><?= e($prompt['title']) ?></h3>
                </a>

                <?php if ($prompt['description']): ?>
                <p class="card-description"><?= e(truncate($prompt['description'])) ?></p>
                <?php endif; ?>

                <div class="card-preview"><?= e(truncate($prompt['content'], 180)) ?></div>

                <div class="card-footer">
                    <div class="card-meta">
                        <span class="meta-item">👤 <?= e($prompt['author']) ?></span>
                        <span class="meta-item">🕒 <?= timeAgo($prompt['created_at']) ?></span>
                    </div>
                    <button class="copy-btn"
                            data-copy="<?= e($prompt['content']) ?>"
                            data-prompt-id="<?= $prompt['id'] ?>">
                        ⎘ Copy <?php if ($prompt['copy_count']): ?>(<?= $prompt['copy_count'] ?>)<?php endif; ?>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($pagData['totalPages'] > 1): ?>
        <div class="pagination">
            <?php if ($pagData['page'] > 1): ?>
                <a href="<?= pageUrl($pagData['page'] - 1) ?>" class="page-btn">‹</a>
            <?php endif; ?>

            <?php for ($p = 1; $p <= $pagData['totalPages']; $p++): ?>
                <a href="<?= pageUrl($p) ?>"
                   class="page-btn <?= $p === $pagData['page'] ? 'active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>

            <?php if ($pagData['page'] < $pagData['totalPages']): ?>
                <a href="<?= pageUrl($pagData['page'] + 1) ?>" class="page-btn">›</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>

    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
