<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/db.php';

$userId = (int)($_SESSION['user_id'] ?? 0);
$id     = (int)($_POST['id'] ?? 0);

if ($userId <= 0 || $id <= 0) {
  http_response_code(400);
  exit;
}

$stmt = $conn->prepare("UPDATE user_notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $userId]);

echo "ok";
