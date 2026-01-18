<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'], $_SESSION['device_token'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/db.php';

/* نجيب التوكن من الداتا */
$stmt = $conn->prepare("SELECT device_token FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$dbToken = $stmt->fetchColumn();

/* لو الحساب اتفتح من جهاز تاني */
if (!$dbToken || $dbToken !== $_SESSION['device_token']) {
    session_unset();
    session_destroy();
    header("Location: login.php?error=" . urlencode("تم تسجيل الدخول من جهاز آخر"));
    exit;
}
