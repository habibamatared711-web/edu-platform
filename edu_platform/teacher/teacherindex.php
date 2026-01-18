<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';

if (($_SESSION['role'] ?? '') !== 'teacher') {
    die("عفواً، هذه المنطقة للمدرسين فقط.");
}

$teacherId = (int)($_SESSION['user_id'] ?? 0);

/* مواد المدرس + عدد الطلاب المشتركين Active لكل مادة */
$stmt = $conn->prepare("
    SELECT
        s.id,
        s.subject_name,
        COALESCE(COUNT(sub.id), 0) AS active_students
    FROM subjects s
    LEFT JOIN subscriptions sub
        ON sub.subject_id = s.id
        AND sub.status = 'active'
    WHERE s.teacher_id = ?
    GROUP BY s.id, s.subject_name
    ORDER BY s.id DESC
");
$stmt->execute([$teacherId]);
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalSubjects = count($subjects);
$totalStudents = 0;
foreach ($subjects as $x) { $totalStudents += (int)$x['active_students']; }
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة المدرس | Edu Platform</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="../assets/css/edu-theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="light-surface" id="appBody">

<div class="app">
    <?php include '../sidebar.php'; ?>
    <div class="sidebar-overlay"></div>

    <main class="content">

        <header class="topbar">
            <button class="icon-btn" id="sidebarToggle" aria-label="Toggle sidebar">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="topbar-title">
                <div class="t1">لوحة تحكم المدرس</div>
                <div class="t2">أهلاً يا مستر: <?= htmlspecialchars($_SESSION['name'] ?? 'Teacher') ?></div>
            </div>

            <div class="topbar-actions">
                <button class="icon-btn" id="themeToggle" title="تغيير الوضع">
                    <i class="fa-solid fa-moon"></i>
                </button>
                <a class="btn outline" href="../logout.php">خروج</a>
            </div>
        </header>

        <section class="page">

            <section class="hero hero-compact">
                <h1>موادك الدراسية</h1>
                <p>ادخل على إدارة المحتوى أو شوف طلابك</p>

                <div class="subject-actions">
                    <span class="badge ok"><i class="fa-solid fa-book"></i> المواد: <?= (int)$totalSubjects ?></span>
                    <span class="badge pro"><i class="fa-solid fa-users"></i> إجمالي الطلاب: <?= (int)$totalStudents ?></span>
                </div>
            </section>

            <section class="subjects">
                <h2>قائمة المواد</h2>

                <div class="grid">
                    <?php if($totalSubjects > 0): ?>
                        <?php foreach($subjects as $sub): ?>
                            <div class="card">
                                <h3><?= htmlspecialchars($sub['subject_name']) ?></h3>

                                <p class="muted">
                                    إجمالي الطلاب المشتركين:
                                    <b><?= (int)$sub['active_students'] ?></b>
                                </p>

                                <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:12px;">

                                    <!-- ✅ إدارة المحتوى داخل نفس فولدر teacher -->
                                    <a class="btn primary small" href="manage_content.php?id=<?= (int)$sub['id'] ?>">
                                        إدارة المحتوى <i class="fa-solid fa-pen-to-square"></i>
                                    </a>

                                    <!-- ✅ قائمة الطلاب (لو الملف داخل teacher) -->
                                   <a class="btn outline small" href="view_students.php?id=<?= (int)$sub['id'] ?>">الطلاب</a>


                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">لا توجد مواد مضافة لك حاليًا.</div>
                    <?php endif; ?>
                </div>
            </section>

            <footer class="footer">© <?= date('Y') ?> Edu Platform</footer>
        </section>

    </main>
</div>

<script>
document.getElementById('sidebarToggle')
?.addEventListener('click', () => document.body.classList.toggle('sidebar-collapsed'));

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
