<?php
// ============================================================
// pages/prompts/edit.php — Edit Existing Prompt
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

startSecureSession();
requireLogin();

$id  = (int)($_GET['id'] ?? 0);
$pdo = getPDO();

$stmt = $pdo->prepare('SELECT * FROM prompts WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$prompt = $stmt->fetch();

if (!$prompt) {
    setFlash('error', 'Prompt not found.');
    redirect('/index.php');
}

$user = currentUser();
if ($user['id'] != $prompt['user_id'] && !isAdmin()) {
    setFlash('error', 'You do not have permission to edit this prompt.');
    redirect('/index.php');
}

$categories = $pdo->query('SELECT id, name, icon FROM categories ORDER BY name ASC')->fetchAll();
$errors     = [];
$form       = $prompt; // Pre-populate with existing data

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors['global'] = 'Invalid form submission.';
    } else {
        $form = [
            'title'        => trim($_POST['title']        ?? ''),
            'description'  => trim($_POST['description']  ?? ''),
            'content'      => trim($_POST['content']      ?? ''),
            'category_id'  => (int)($_POST['category_id'] ?? 0),
            'model_target' => trim($_POST['model_target'] ?? 'All Models'),
            'is_public'    => isset($_POST['is_public']) ? 1 : 0,
        ];

        if (empty($form['title']))        $errors['title']       = 'Title is required.';
        if (strlen($form['title']) > 200) $errors['title']       = 'Title must be under 200 characters.';
        if (empty($form['content']))      $errors['content']     = 'Prompt content is required.';
        if (!$form['category_id'])        $errors['category_id'] = 'Please select a category.';

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'UPDATE prompts
                 SET title = :title, description = :desc, content = :content,
                     model_target = :model, is_public = :public, category_id = :cat
                 WHERE id = :id'
            );
            $stmt->execute([
                ':title'   => $form['title'],
                ':desc'    => $form['description'],
                ':content' => $form['content'],
                ':model'   => $form['model_target'],
                ':public'  => $form['is_public'],
                ':cat'     => $form['category_id'],
                ':id'      => $id,
            ]);

            setFlash('success', 'Prompt updated successfully!');
            redirect('/pages/prompts/view.php?id=' . $id);
        }
    }
}

$pageTitle = 'Edit: ' . $form['title'];
?>
<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="form-page">
    <div class="detail-header fade-up" style="padding-bottom:1.5rem;margin-bottom:2rem;border-bottom:1px solid var(--border)">
        <h1 class="hero-title">Edit <span style="color:var(--accent)">Prompt</span></h1>
        <p class="hero-description">Update your prompt to reflect improvements and new learnings.</p>
    </div>

    <?php if (!empty($errors['global'])): ?>
    <div class="flash flash-error" style="position:static;margin-bottom:1.5rem;animation:none">
        <?= e($errors['global']) ?>
    </div>
    <?php endif; ?>

    <div class="form-card fade-up stagger-1">
        <form method="POST" novalidate>
            <?= csrfField() ?>

            <div class="form-section">
                <div class="form-section-title">Basic Information</div>

                <div class="form-group">
                    <label class="form-label" for="title">Title <span style="color:var(--accent-3)">*</span></label>
                    <input type="text" name="title" id="title" class="form-control"
                           value="<?= e($form['title']) ?>" maxlength="200">
                    <span class="form-hint"><span id="title-count">0</span>/200 characters</span>
                    <?php if (!empty($errors['title'])): ?><span class="form-error"><?= e($errors['title']) ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="description">Short Description</label>
                    <input type="text" name="description" id="description" class="form-control"
                           value="<?= e($form['description']) ?>" maxlength="500">
                </div>
            </div>

            <div class="form-section">
                <div class="form-section-title">Prompt Content</div>

                <div class="form-group">
                    <label class="form-label" for="content">Prompt <span style="color:var(--accent-3)">*</span></label>
                    <textarea name="content" id="content" class="form-control" rows="10"><?= e($form['content']) ?></textarea>
                    <?php if (!empty($errors['content'])): ?><span class="form-error"><?= e($errors['content']) ?></span><?php endif; ?>
                </div>
            </div>

            <div class="form-section">
                <div class="form-section-title">Metadata</div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                    <div class="form-group">
                        <label class="form-label" for="category_id">Category <span style="color:var(--accent-3)">*</span></label>
                        <select name="category_id" id="category_id" class="form-control">
                            <option value="">— Select category —</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $form['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['icon']) ?> <?= e($cat['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($errors['category_id'])): ?><span class="form-error"><?= e($errors['category_id']) ?></span><?php endif; ?>
                    </div>

                   

                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:0.75rem;cursor:pointer">
                        <input type="checkbox" name="is_public" value="1"
                               <?= $form['is_public'] ? 'checked' : '' ?>
                               style="width:18px;height:18px;accent-color:var(--accent)">
                        <span class="form-label" style="margin-bottom:0">Make this prompt public</span>
                    </label>
                </div>
            </div>

            <div class="flex gap-2" style="justify-content:flex-end">
                <a href="/pages/prompts/view.php?id=<?= $id ?>" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary btn-lg">💾 Save Changes</button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
