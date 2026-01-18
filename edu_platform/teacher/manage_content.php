<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';

/* حماية: مدرس فقط */
if (($_SESSION['role'] ?? '') !== 'teacher') {
    die("دخول غير مصرح");
}

$teacherId = (int)($_SESSION['user_id'] ?? 0);
$subjectId = (int)($_GET['id'] ?? 0);

if ($subjectId <= 0) {
    header("Location: teacherindex.php");
    exit;
}

/* تأكد إن المادة تخص المدرس */
$check = $conn->prepare("SELECT id, subject_name FROM subjects WHERE id = ? AND teacher_id = ? LIMIT 1");
$check->execute([$subjectId, $teacherId]);
$subject = $check->fetch(PDO::FETCH_ASSOC);

if (!$subject) {
    die("خطأ: لا تملك صلاحية الوصول لهذه المادة.");
}

/* إعدادات رفع PDF */
$uploadDirAbs = realpath(__DIR__ . '/../uploads'); // C:\xampp\htdocs\edu_platform\uploads
if (!$uploadDirAbs) {
    // لو فولدر uploads مش موجود
    @mkdir(__DIR__ . '/../uploads', 0777, true);
    $uploadDirAbs = realpath(__DIR__ . '/../uploads');
}

$error = '';

/* إضافة حصة */
if (isset($_POST['add_lesson'])) {
    $lessonTitle = trim($_POST['title'] ?? '');
    $videoUrl = trim($_POST['video_url'] ?? '');
    $pdfName = '';

    if ($lessonTitle === '' || $videoUrl === '') {
        $error = "من فضلك اكتب عنوان الحصة ورابط الفيديو.";
    } else {
        // رفع PDF (اختياري)
        if (!empty($_FILES['pdf_file']['name'])) {
            $ext = strtolower(pathinfo($_FILES['pdf_file']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'pdf') {
                $error = "الملف لازم يكون PDF فقط.";
            } else {
                $safeBase = preg_replace('/[^a-zA-Z0-9_\-\.]+/', '_', basename($_FILES['pdf_file']['name']));
                $pdfName = time() . "_" . $safeBase;

                $target = $uploadDirAbs . DIRECTORY_SEPARATOR . $pdfName;
                if (!move_uploaded_file($_FILES['pdf_file']['tmp_name'], $target)) {
                    $error = "فشل رفع ملف الـ PDF. جرّب تاني.";
                }
            }
        }

        if ($error === '') {
            $stmt = $conn->prepare("
                INSERT INTO lessons (subject_id, lesson_title, video_url, pdf_url, is_free)
                VALUES (?, ?, ?, ?, 0)
            ");
            $stmt->execute([$subjectId, $lessonTitle, $videoUrl, $pdfName]);

            header("Location: manage_content.php?id={$subjectId}&status=success");
            exit;
        }
    }
}

/* (اختياري) حذف درس */
if (isset($_POST['delete_lesson'])) {
    $lessonId = (int)($_POST['lesson_id'] ?? 0);

    // تأكد الدرس تابع لنفس المادة
    $ls = $conn->prepare("SELECT pdf_url FROM lessons WHERE id = ? AND subject_id = ? LIMIT 1");
    $ls->execute([$lessonId, $subjectId]);
    $row = $ls->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        // احذف الملف لو موجود
        if (!empty($row['pdf_url'])) {
            $filePath = $uploadDirAbs . DIRECTORY_SEPARATOR . $row['pdf_url'];
            if (is_file($filePath)) @unlink($filePath);
        }

        $del = $conn->prepare("DELETE FROM lessons WHERE id = ? AND subject_id = ?");
        $del->execute([$lessonId, $subjectId]);

        header("Location: manage_content.php?id={$subjectId}&deleted=1");
        exit;
    }
}

/* جلب الدروس */
$lessons = $conn->prepare("SELECT id, lesson_title, video_url, pdf_url, created_at FROM lessons WHERE subject_id = ? ORDER BY id DESC");
$lessons->execute([$subjectId]);
$lessonsList = $lessons->fetchAll(PDO::FETCH_ASSOC);

$ok = isset($_GET['status']) && $_GET['status'] === 'success';
$deleted = isset($_GET['deleted']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إدارة محتوى: <?= htmlspecialchars($subject['subject_name']) ?> | Edu Platform</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="../assets/css/edu-theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="light-surface" id="appBody">

<div class="app">
    <?php include '../sidebar.php'; ?>
    <div class="sidebar-overlay"></div>

    <main class="content">
        <!-- Topbar -->
        <header class="topbar">
            <button class="icon-btn" id="sidebarToggle" aria-label="Toggle sidebar">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="topbar-title">
                <div class="t1">إدارة محتوى المادة</div>
                <div class="t2"><?= htmlspecialchars($subject['subject_name']) ?></div>
            </div>

            <div class="topbar-actions">
                <button class="icon-btn" id="themeToggle" title="تغيير الوضع">
                    <i class="fa-solid fa-moon"></i>
                </button>
                <a class="btn outline" href="teacherindex.php">رجوع</a>
            </div>
        </header>

        <section class="page">

            <section class="hero hero-compact">
                <h1>إضافة وإدارة الحصص</h1>
                <p>ارفع فيديو + ملف PDF للمذكرة (اختياري)</p>
            </section>

            <?php if($ok): ?>
                <div class="alert" style="background: rgba(34,197,94,.12); border-color: rgba(34,197,94,.25); color:#14532d;">
                    <i class="fa-solid fa-circle-check"></i>
                    تم إضافة الحصة بنجاح ✅
                </div>
            <?php endif; ?>

            <?php if($deleted): ?>
                <div class="alert">
                    <i class="fa-solid fa-trash"></i>
                    تم حذف الحصة.
                </div>
            <?php endif; ?>

            <?php if($error): ?>
                <div class="alert">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Add Lesson -->
            <section class="subjects" style="padding-top: 10px;">
                <h2>إضافة حصة جديدة</h2>

                <div class="card">
                    <form method="POST" enctype="multipart/form-data" class="edu-form">
                        <div class="form-grid" style="grid-template-columns: 1fr 1fr 1fr auto;">
                            <div>
                                <label>عنوان الحصة</label>
                                <input class="edu-input" type="text" name="title" required placeholder="مثلاً: المحاضرة الأولى">
                            </div>

                            <div>
                                <label>رابط الفيديو (YouTube/Vimeo)</label>
                                <input class="edu-input" type="text" name="video_url" required placeholder="ضع الرابط هنا">
                            </div>

                            <div>
                                <label>ملف PDF (اختياري)</label>
                                <input class="edu-input" type="file" name="pdf_file" accept=".pdf">
                            </div>

                            <div class="form-actions">
                                <button type="submit" name="add_lesson" class="btn primary">
                                    إضافة <i class="fa-solid fa-plus"></i>
                                </button>
                            </div>
                        </div>

                        <div class="muted" style="margin-top:10px;">
                            * لو رفعت PDF هيتخزن في <b>/uploads</b>
                        </div>
                    </form>
                </div>
            </section>

            <!-- Lessons Table -->
            <section class="subjects" style="padding-top: 10px;">
                <h2>الحصص الحالية</h2>

                <?php if(empty($lessonsList)): ?>
                    <div class="empty-state">لا يوجد حصص مضافة بعد لهذه المادة.</div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="edu-table">
                            <thead>
                                <tr>
                                    <th>عنوان الحصة</th>
                                    <th style="width:170px;">الفيديو</th>
                                    <th style="width:190px;">المذكرة</th>
                                    <th style="width:170px;">تاريخ الرفع</th>
                                    <th style="width:140px;">إجراء</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach($lessonsList as $l): ?>
                                    <tr>
                                        <td><b><?= htmlspecialchars($l['lesson_title']) ?></b></td>

                                        <td>
                                            <a class="btn outline small" target="_blank" href="<?= htmlspecialchars($l['video_url']) ?>">
                                                فتح <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                            </a>
                                        </td>

                                        <td>
                                            <?php if(!empty($l['pdf_url'])): ?>
                                                <a class="btn small primary" target="_blank" href="../uploads/<?= rawurlencode($l['pdf_url']) ?>">
                                                    PDF <i class="fa-solid fa-file-pdf"></i>
                                                </a>
                                            <?php else: ?>
                                                <span class="muted">لا يوجد</span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="muted"><?= htmlspecialchars($l['created_at'] ?? '') ?></td>

                                        <td>
                                            <form method="POST" style="margin:0;" onsubmit="return confirm('متأكد إنك عايز تحذف الحصة؟');">
                                                <input type="hidden" name="lesson_id" value="<?= (int)$l['id'] ?>">
                                                <button type="submit" name="delete_lesson" class="btn outline small">
                                                    حذف <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>

                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <footer class="footer">© <?= date('Y') ?> Edu Platform</footer>
        </section>
    </main>
</div>

<script>
/* Sidebar */
document.getElementById('sidebarToggle')
?.addEventListener('click', () => document.body.classList.toggle('sidebar-collapsed'));

/* Theme toggle */
const body = document.getElementById('appBody');
const toggleBtn = document.getElementById('themeToggle');
const icon = toggleBtn.querySelector('i');

const savedTheme = localStorage.getItem('theme');
if (savedTheme === 'dark') {
  body.classList.remove('light-surface');
  icon.classList.replace('fa-moon', 'fa-sun');
}

toggleBtn.addEventListener('click', () => {
  body.classList.toggle('light-surface');
  const isDark = !body.classList.contains('light-surface');
  localStorage.setItem('theme', isDark ? 'dark' : 'light');
  icon.classList.toggle('fa-moon');
  icon.classList.toggle('fa-sun');
});
</script>
<script>
  if (window.matchMedia('(max-width: 900px)').matches) {
    document.body.classList.add('sidebar-collapsed');
  }
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const overlay = document.querySelector('.sidebar-overlay');

  function closeSidebar(){
    document.body.classList.add('sidebar-collapsed');
  }

  // اضغط على أي حتة في الشاشة
  overlay?.addEventListener('click', closeSidebar);
  overlay?.addEventListener('touchstart', (e) => {
    e.preventDefault();
    closeSidebar();
  }, { passive:false });
});
</script>

</body>
</html>
