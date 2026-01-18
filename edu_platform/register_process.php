<?php
// register_process.php

include 'includes/db.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name         = trim($_POST['full_name'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $parent_phone = trim($_POST['parent_phone'] ?? '');
    $pass         = (string)($_POST['password'] ?? '');

    // تنظيف الأرقام (يسمح + و أرقام فقط)
    $phoneClean  = preg_replace('/[^0-9+]/', '', $phone);
    $parentClean = preg_replace('/[^0-9+]/', '', $parent_phone);

    // Validations بسيطة
    if ($name === '' || $email === '' || $pass === '') {
        echo "<script>alert('من فضلك املأ كل البيانات المطلوبة'); window.history.back();</script>";
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('البريد الإلكتروني غير صحيح'); window.history.back();</script>";
        exit;
    }

    // رقم الهاتف و ولي الأمر "إجباري" زي ما انت كاتب في الفورم
    if ($phoneClean === '' || strlen($phoneClean) < 8) {
        echo "<script>alert('رقم الهاتف إجباري وغير صحيح'); window.history.back();</script>";
        exit;
    }

    if ($parentClean === '' || strlen($parentClean) < 8) {
        echo "<script>alert('رقم ولي الأمر إجباري وغير صحيح'); window.history.back();</script>";
        exit;
    }

    if (strlen($pass) < 6) {
        echo "<script>alert('كلمة المرور لازم تكون 6 أحرف على الأقل'); window.history.back();</script>";
        exit;
    }

    // تشفير كلمة المرور
    $hashed_password = password_hash($pass, PASSWORD_DEFAULT);

    try {
        // التحقق من أن الإيميل غير مسجل
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $check->execute([$email]);

        if ($check->fetch()) {
            echo "<script>alert('هذا الإيميل مسجل بالفعل!'); window.history.back();</script>";
            exit;
        }

        // ✅ إدخال البيانات في الجدول (مع parent_phone)
        $sql = "INSERT INTO users (full_name, email, phone, parent_phone, password)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$name, $email, $phoneClean, $parentClean, $hashed_password]);

        echo "<script>alert('تم التسجيل بنجاح! يمكنك الآن تسجيل الدخول'); window.location.href='login.php';</script>";
        exit;

    } catch (PDOException $e) {
        echo "خطأ في التسجيل: " . $e->getMessage();
        exit;
    }
}
?>
