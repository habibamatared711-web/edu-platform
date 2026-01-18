<?php
session_start();
require_once __DIR__ . '/includes/db.php';

/* ===== Helpers ===== */
function getDeviceHash(): string {
    $ua  = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ip  = $_SERVER['REMOTE_ADDR'] ?? '';
    $acc = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
    return hash('sha256', $ua . '|' . $ip . '|' . $acc);
}

/* ===== Input ===== */
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    header("Location: login.php?error=" . urlencode("اكتب البريد وكلمة المرور"));
    exit;
}

/* ===== Get User ===== */
$stmt = $conn->prepare("SELECT id, full_name, email, password, role FROM users WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: login.php?error=" . urlencode("البيانات غير صحيحة"));
    exit;
}

/* ===== Verify Password ===== */
$dbPass = $user['password'];
$ok = false;

if (str_starts_with($dbPass, '$2y$') || str_starts_with($dbPass, '$argon2')) {
    $ok = password_verify($password, $dbPass);
} else {
    $ok = ($password === $dbPass);
}

if (!$ok) {
    header("Location: login.php?error=" . urlencode("البيانات غير صحيحة"));
    exit;
}

/* ===== Device Limit Logic ===== */
$deviceHash = getDeviceHash();

/* هل الجهاز ده اتسجل قبل كده؟ */
$chk = $conn->prepare("
    SELECT COUNT(*) FROM user_devices
    WHERE user_id = ? AND device_hash = ?
");
$chk->execute([(int)$user['id'], $deviceHash]);
$knownDevice = ((int)$chk->fetchColumn() > 0);

/* لو جهاز جديد، نعدّ الأجهزة في آخر 7 أيام */
if (!$knownDevice) {
    $cnt = $conn->prepare("
        SELECT COUNT(DISTINCT device_hash)
        FROM user_devices
        WHERE user_id = ?
          AND created_at >= (NOW() - INTERVAL 7 DAY)
    ");
    $cnt->execute([(int)$user['id']]);
    $devicesLastWeek = (int)$cnt->fetchColumn();

    if ($devicesLastWeek >= 3) {
        header("Location: login.php?error=" . urlencode("تم تجاوز الحد المسموح للأجهزة هذا الأسبوع"));
        exit;
    }

    /* نسجل الجهاز الجديد */
    $ins = $conn->prepare("
        INSERT INTO user_devices (user_id, device_hash, created_at)
        VALUES (?, ?, NOW())
    ");
    $ins->execute([(int)$user['id'], $deviceHash]);
}

/* ===== Single Active Device ===== */
$deviceToken = bin2hex(random_bytes(32));
$upd = $conn->prepare("UPDATE users SET device_token = ? WHERE id = ?");
$upd->execute([$deviceToken, (int)$user['id']]);

/* ===== Sessions ===== */
$_SESSION['user_id']      = (int)$user['id'];
$_SESSION['name']         = $user['full_name'];
$_SESSION['email']        = $user['email'];
$_SESSION['role']         = $user['role'];
$_SESSION['device_token'] = $deviceToken;

/* ===== Redirect by Role ===== */
$role = $_SESSION['role'] ?? 'student';

if ($role === 'admin') {
    header("Location: admin/admin_dashboard.php");
    exit;
}

if ($role === 'teacher') {
    // لو عندك teacher داخل فولدر غيّرها لـ: teacher/teacherindex.php
    header("Location: teacher/teacherindex.php");
    exit;
}

// الافتراضي طالب
header("Location: dashboard.php");
exit;
