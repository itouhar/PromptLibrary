<?php
// ============================================================
// pages/prompts/delete.php — Delete Prompt Handler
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

$stmt = $pdo->prepare('SELECT id, user_id, title FROM prompts WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$prompt = $stmt->fetch();

if (!$prompt) {
    setFlash('error', 'Prompt not found.');
    redirect('/index.php');
}

$user = currentUser();
if ($user['id'] != $prompt['user_id'] && !isAdmin()) {
    setFlash('error', 'You do not have permission to delete this prompt.');
    redirect('/index.php');
}

$del = $pdo->prepare('DELETE FROM prompts WHERE id = :id');
$del->execute([':id' => $id]);

setFlash('success', 'Prompt "' . $prompt['title'] . '" has been deleted.');
redirect('/index.php');
