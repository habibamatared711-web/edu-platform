<?php
session_start();
include '../includes/db.php';
if ($_SESSION['role'] !== 'admin') { die("غير مسموح"); }

$s_id = $_GET['subject_id']; // رقم المادة اللي هنضيف لها الحصة

if (isset($_POST['save_lesson'])) {
    $title = $_POST['title'];
    $video = $_POST['video_link'];
    $pdf_name = "";

    // كود رفع ملف الـ PDF (اختياري)
    if (!empty($_FILES['pdf_file']['name'])) {
        $pdf_name = time() . "_" . $_FILES['pdf_file']['name'];
        move_uploaded_file($_FILES['pdf_file']['tmp_name'], "../uploads/" . $pdf_name);
    }

    $sql = "INSERT INTO lessons (subject_id, lesson_title, video_url, pdf_url) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$s_id, $title, $video, $pdf_name]);
    
    echo "<script>alert('تم إضافة الحصة والمذكرة بنجاح'); window.location.href='admin_dashboard.php';</script>";
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إضافة حصة جديدة</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
</head>
<body class="bg-light p-5">
    <div class="container card shadow p-4" style="max-width: 600px;">
        <h3 class="mb-4 text-primary">إضافة حصة للمادة</h3>
        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label>عنوان الحصة:</label>
                <input type="text" name="title" class="form-control" placeholder="مثلاً: المحاضرة الأولى - الجزء 1" required>
            </div>
            <div class="mb-3">
                <label>رابط الفيديو (YouTube/Vimeo):</label>
                <input type="text" name="video_link" class="form-control" placeholder="حط لينك الفيديو هنا" required>
            </div>
            <div class="mb-3">
                <label>رفع المذكرة (PDF):</label>
                <input type="file" name="pdf_file" class="form-control" accept=".pdf">
            </div>
            <button type="submit" name="save_lesson" class="btn btn-success w-100">حفظ ونشر الحصة</button>
        </form>
    </div>
</body>
</html>