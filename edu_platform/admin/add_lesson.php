<?php
session_start();
include '../includes/db.php';
$subject_id = $_GET['id']; // رقم المادة من الرابط

if (isset($_POST['add_video'])) {
    $title = $_POST['title'];
    $url = $_POST['url'];
    
    $stmt = $conn->prepare("INSERT INTO lessons (subject_id, lesson_title, video_url) VALUES (?, ?, ?)");
    $stmt->execute([$subject_id, $title, $url]);
    echo "<script>alert('تمت إضافة الحصة بنجاح');</script>";
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إضافة حصة</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
</head>
<body class="bg-light p-5">
    <div class="container card p-4 shadow-sm">
        <h3>إضافة حصة فيديو جديدة</h3>
        <form method="POST">
            <div class="mb-3">
                <label>عنوان الحصة</label>
                <input type="text" name="title" class="form-control" placeholder="مثلاً: المحاضرة الأولى - أساسيات" required>
            </div>
            <div class="mb-3">
                <label>لينك الفيديو (YouTube أو Bunny.net)</label>
                <input type="text" name="url" class="form-control" placeholder="حط لينك الفيديو هنا" required>
            </div>
            <button type="submit" name="add_video" class="btn btn-success">حفظ الحصة</button>
            <a href="admin_dashboard.php" class="btn btn-secondary">رجوع</a>
        </form>
    </div>
</body>
</html>