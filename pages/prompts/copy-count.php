<?php
// ============================================================
// pages/prompts/copy-count.php — Increment Copy Counter (AJAX)
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid ID']);
    exit;
}

$pdo  = getPDO();
$stmt = $pdo->prepare('UPDATE prompts SET copy_count = copy_count + 1 WHERE id = :id');
$stmt->execute([':id' => $id]);

echo json_encode(['success' => true]);
