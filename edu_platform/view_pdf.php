<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/db.php';

$userId   = (int)($_SESSION['user_id'] ?? 0);
$lessonId = (int)($_GET['lesson_id'] ?? 0);

if ($userId <= 0 || $lessonId <= 0) {
    http_response_code(403);
    exit('غير مسموح');
}

/* نجيب الدرس والمادة */
$stmt = $conn->prepare("
    SELECT l.pdf_url, l.subject_id
    FROM lessons l
    WHERE l.id = ?
    LIMIT 1
");
$stmt->execute([$lessonId]);
$lesson = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lesson || empty($lesson['pdf_url'])) {
    http_response_code(404);
    exit('الملف غير موجود');
}

/* نتحقق إن الطالب مشترك Active */
$sub = $conn->prepare("
    SELECT id
    FROM subscriptions
    WHERE user_id = ?
      AND subject_id = ?
      AND status = 'active'
      AND (expire_at IS NULL OR expire_at > NOW())
    LIMIT 1
");
$sub->execute([$userId, $lesson['subject_id']]);

if (!$sub->fetch()) {
    http_response_code(403);
    exit('لا تملك صلاحية فتح هذا الملف');
}

/* فتح الملف */
$filePath = __DIR__ . '/uploads/' . $lesson['pdf_url'];

if (!file_exists($filePath)) {
    http_response_code(404);
    exit('الملف غير موجود');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="'.basename($filePath).'"');
header('Content-Length: ' . filesize($filePath));
readfile($filePath);
exit;
