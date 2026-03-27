<?php
// ============================================================
// pages/prompts/create.php — Create New Prompt
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

startSecureSession();
requireLogin();

$pdo        = getPDO();
$categories = $pdo->query('SELECT id, name, icon FROM categories ORDER BY name ASC')->fetchAll();
$errors     = [];

$form = [
    'title'       => '',
    'description' => '',
    'content'     => '',
    'category_id' => '',
    'model_target'=> '',
    'is_public'   => '1',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors['global'] = 'Invalid form submission.';
    } else {
        // Collect & sanitize inputs
        $form = [
            'title'        => trim($_POST['title']        ?? ''),
            'description'  => trim($_POST['description']  ?? ''),
            'content'      => trim($_POST['content']      ?? ''),
            'category_id'  => (int)($_POST['category_id'] ?? 0),
            'model_target' => trim($_POST['model_target'] ?? 'All Models'),
            'is_public'    => isset($_POST['is_public']) ? '1' : '0',
        ];

        // Validation
        if (empty($form['title']))       $errors['title']       = 'Title is required.';
        if (strlen($form['title']) > 200) $errors['title']      = 'Title must be under 200 characters.';
        if (empty($form['content']))     $errors['content']     = 'Prompt content is required.';
        if (!$form['category_id'])       $errors['category_id'] = 'Please select a category.';
        if (strlen($form['description']) > 500) $errors['description'] = 'Description must be under 500 characters.';

        // Verify category exists
        if ($form['category_id']) {
            $catCheck = $pdo->prepare('SELECT id FROM categories WHERE id = :id');
            $catCheck->execute([':id' => $form['category_id']]);
            if (!$catCheck->fetch()) $errors['category_id'] = 'Invalid category selected.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'INSERT INTO prompts (title, description, content, model_target, is_public, user_id, category_id)
                 VALUES (:title, :desc, :content, :model, :public, :uid, :cat)'
            );
            $stmt->execute([
                ':title'   => $form['title'],
                ':desc'    => $form['description'],
                ':content' => $form['content'],
                ':model'   => $form['model_target'] ?: 'All Models',
                ':public'  => (int)$form['is_public'],
                ':uid'     => currentUser()['id'],
                ':cat'     => $form['category_id'],
            ]);

            $newId = (int)$pdo->lastInsertId();
            setFlash('success', 'Prompt created successfully! 🎉');
            redirect('/pages/prompts/view.php?id=' . $newId);
        }
    }
}

$pageTitle = 'New Prompt';
?>
<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="form-page">
    <div class="detail-header fade-up" style="padding-bottom:1.5rem;margin-bottom:2rem;border-bottom:1px solid var(--border)">
        <h1 class="hero-title">Add a <span class="hero-title" style="color:var(--accent)">New Prompt</span></h1>
        <p class="hero-description">Share a prompt that works. Help the team stop losing great instructions.</p>
    </div>

    <?php if (!empty($errors['global'])): ?>
    <div class="flash flash-error" style="position:static;margin-bottom:1.5rem;animation:none">
        <?= e($errors['global']) ?>
    </div>
    <?php endif; ?>

    <div class="form-card fade-up stagger-1">
        <form method="POST" novalidate>
            <?= csrfField() ?>

            <!-- Basic Info -->
            <div class="form-section">
                <div class="form-section-title">Basic Information</div>

                <div class="form-group">
                    <label class="form-label" for="title">
                        Prompt Title <span style="color:var(--accent-3)">*</span>
                    </label>
                    <input type="text" name="title" id="title" class="form-control"
                           value="<?= e($form['title']) ?>"
                           placeholder="e.g. REST API CRUD Generator"
                           maxlength="200">
                    <span class="form-hint">
                        <span id="title-count">0</span>/200 characters
                    </span>
                    <?php if (!empty($errors['title'])): ?>
                    <span class="form-error"><?= e($errors['title']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="description">Short Description</label>
                    <input type="text" name="description" id="description" class="form-control"
                           value="<?= e($form['description']) ?>"
                           placeholder="One line explaining what this prompt does"
                           maxlength="500">
                    <span class="form-hint">Optional but recommended. Max 500 chars.</span>
                    <?php if (!empty($errors['description'])): ?>
                    <span class="form-error"><?= e($errors['description']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Prompt Content -->
            <div class="form-section">
                <div class="form-section-title">Prompt Content</div>

                <div class="form-group">
                    <label class="form-label" for="content">
                        The Prompt <span style="color:var(--accent-3)">*</span>
                    </label>
                    <textarea name="content" id="content" class="form-control"
                              placeholder="Paste your tested & approved prompt here. Use [PLACEHOLDERS] for variable parts."
                              rows="10"><?= e($form['content']) ?></textarea>
                    <span class="form-hint">Use [PLACEHOLDER] syntax for dynamic parts. E.g. [ENTITY_NAME], [LANGUAGE]</span>
                    <?php if (!empty($errors['content'])): ?>
                    <span class="form-error"><?= e($errors['content']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Metadata -->
            <div class="form-section">
                <div class="form-section-title">Metadata</div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                    <div class="form-group">
                        <label class="form-label" for="category_id">
                            Category <span style="color:var(--accent-3)">*</span>
                        </label>
                        <select name="category_id" id="category_id" class="form-control">
                            <option value="">— Select category —</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"
                                <?= $form['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['icon']) ?> <?= e($cat['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($errors['category_id'])): ?>
                        <span class="form-error"><?= e($errors['category_id']) ?></span>
                        <?php endif; ?>
                    </div>

 

                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:0.75rem;cursor:pointer">
                        <input type="checkbox" name="is_public" value="1"
                               <?= $form['is_public'] ? 'checked' : '' ?>
                               style="width:18px;height:18px;accent-color:var(--accent)">
                        <span>
                            <span class="form-label" style="margin-bottom:0">Make this prompt public</span>
                            <span class="form-hint" style="display:block">Public prompts are visible to all team members</span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="flex gap-2" style="justify-content:flex-end">
                <a href="/index.php" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary btn-lg">
                    ⚡ Save Prompt
                </button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
