<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    die("غير مسموح لك بالدخول");
}

$u_id = (int)($_POST['student_id'] ?? 0);
$s_id = (int)($_POST['subject_id'] ?? 0);

if ($u_id > 0 && $s_id > 0) {
    $stmt = $conn->prepare("
        INSERT INTO subscriptions (user_id, subject_id, status, created_at)
        VALUES (?, ?, 'pending', NOW())
    ");
    $stmt->execute([$u_id, $s_id]);
}

header("Location: manage_subscriptions.php");
exit;

