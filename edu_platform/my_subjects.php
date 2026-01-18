<?php
/* =========================================
   1) Auth + DB
   - حماية الصفحة + الاتصال بقاعدة البيانات
========================================= */
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/db.php';

$user_id = (int)($_SESSION['user_id'] ?? 0);

/* =========================================
   2) Authorization
   - حماية: للطلاب فقط
========================================= */
if (($_SESSION['role'] ?? '') !== 'student') {
    header("Location: index.php");
    exit;
}

/* =========================================
   3) Fetch My Subjects (Subscribed only)
   ✅ المواد اللي الطالب مشترك فيها فقط
   ✅ حل مشكلة التكرار: لو اشترك في نفس المادة أكتر من مرة
      بنجيب آخر اشتراك لكل مادة (حسب أعلى sub.id)
========================================= */
$stmt = $conn->prepare("
    SELECT 
        s.id,
        s.subject_name,
        s.price,
        COALESCE(NULLIF(u.full_name,''), NULLIF(s.teacher_name,''), 'غير محدد') AS teacher_name,
        sub.status,
        sub.created_at
    FROM subscriptions sub
    INNER JOIN (
        SELECT subject_id, MAX(id) AS last_sub_id
        FROM subscriptions
        WHERE user_id = ?
        GROUP BY subject_id
    ) x ON x.last_sub_id = sub.id
    INNER JOIN subjects s ON s.id = sub.subject_id
    LEFT JOIN users u ON u.id = s.teacher_id
    WHERE sub.user_id = ?
      AND sub.status IN ('active','pending')
    ORDER BY sub.created_at DESC
");
$stmt->execute([$user_id, $user_id]);
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>موادي | Edu Platform</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- =========================================
         4) Styles
         - cache bust عشان أي تعديل يظهر فورًا
    ========================================= -->
    <link rel="stylesheet" href="assets/css/edu-theme.css?v=7">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<!-- =========================================
     5) Body
     - core-center: يخلي العناوين/الرسائل/الكروت الأساسية في النص
     - theme بيتحدد من LocalStorage (دارك افتراضي)
========================================= -->
<body id="appBody" class="core-center">

<div class="app">

    <!-- =========================================
         6) Sidebar
    ========================================= -->
    <?php include 'sidebar.php'; ?>
    <div class="sidebar-overlay"></div>

    <main class="content">

        <!-- =========================================
             7) Topbar
             - زر فتح/قفل السايدبار
             - عنوان الصفحة
             - زر تغيير الثيم
             - زر يوديك لكل المواد
        ========================================= -->
        <header class="topbar">
            <button class="icon-btn" id="sidebarToggle" type="button" aria-label="Toggle sidebar">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="topbar-title">
                <div class="t1">موادي</div>
                <div class="t2">المواد اللي اشتركت فيها</div>
            </div>

            <div class="topbar-actions">
                <button class="icon-btn" id="themeToggle" type="button" aria-label="Toggle theme" title="تغيير الوضع">
                    <i class="fa-solid fa-sun"></i>
                </button>

                <!-- ✅ عندك subscriptions.php للمواد -->
                <a href="subscriptions.php" class="btn outline">كل المواد</a>
            </div>
        </header>

        <!-- =========================================
             8) Page Content
        ========================================= -->
        <section class="page">

            <!-- =========================================
                 9) Hero / Welcome (ترحيب في النص)
                 - نفس فكرة صفحة الترحيب اللي انت عايزها
            ========================================= -->
            <section class="hero hero-compact">
                <div class="welcome-card">
                    <h1 class="welcome-title">موادي</h1>
                    <p class="welcome-msg">
                        هنا هتلاقي كل المواد اللي اشتركت فيها.<br>
                        لو المادة "مشترك" تقدر تدخلها مباشرة، ولو "قيد المراجعة" يبقى الاشتراك لسه بيتراجع.
                    </p>
                    <div class="welcome-hint">✅ اختار مادة من المواد بالأسفل للبدء</div>
                </div>
            </section>

            <!-- =========================================
                 10) My Subjects List
                 - لو مفيش اشتراكات: Empty State
                 - لو فيه: Grid Cards
            ========================================= -->
            <section class="subjects">

                <?php if (count($subjects) === 0): ?>
                    <div class="empty-state">
                        لم تشترك في أي مادة حتى الآن
                    </div>

                <?php else: ?>
                    <div class="grid">
                        <?php foreach ($subjects as $row): ?>

                            <!-- Card -->
                            <div class="card subject-card">

                                <!-- Subject Name -->
                                <h3><?= htmlspecialchars($row['subject_name']) ?></h3>

                                <!-- Teacher -->
                                <p class="muted">
                                    المدرس: <strong><?= htmlspecialchars($row['teacher_name']) ?></strong>
                                </p>

                                <!-- Status + Action -->
                                <div class="subject-actions">
                                    <?php if ($row['status'] === 'active'): ?>

                                        <span class="badge ok">
                                            <i class="fa-solid fa-circle-check"></i>
                                            مشترك
                                        </span>

                                        <a class="btn small primary"
                                           href="subject_details.php?id=<?= (int)$row['id'] ?>">
                                            دخول المادة
                                            <i class="fa-solid fa-arrow-left"></i>
                                        </a>

                                    <?php else: ?>

                                        <!-- pending -->
                                        <span class="badge pro">
                                            <i class="fa-solid fa-hourglass-half"></i>
                                            قيد المراجعة
                                        </span>

                                    <?php endif; ?>
                                </div>

                            </div>

                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </section>

            <!-- =========================================
                 11) Footer
            ========================================= -->
            <footer class="footer">
                © <?= date('Y') ?> Edu Platform
            </footer>

        </section>
    </main>
</div>

<!-- =========================================
     12) Scripts
     - Sidebar toggle
     - Theme toggle (LocalStorage)
========================================= -->
<script>
  // Sidebar toggle
  document.getElementById('sidebarToggle')?.addEventListener('click', () => {
    document.body.classList.toggle('sidebar-collapsed');
  });

  // Theme toggle (Dark default, Light optional)
  const body = document.getElementById('appBody');
  const toggleBtn = document.getElementById('themeToggle');
  const icon = toggleBtn.querySelector('i');

  const savedTheme = localStorage.getItem('theme') || 'dark';

  if (savedTheme === 'light') {
    body.classList.add('light-surface');
    icon.classList.remove('fa-sun');
    icon.classList.add('fa-moon');
  } else {
    body.classList.remove('light-surface');
    icon.classList.remove('fa-moon');
    icon.classList.add('fa-sun');
  }

  toggleBtn.addEventListener('click', () => {
    body.classList.toggle('light-surface');
    const isLight = body.classList.contains('light-surface');
    localStorage.setItem('theme', isLight ? 'light' : 'dark');
    icon.classList.toggle('fa-moon', isLight);
    icon.classList.toggle('fa-sun', !isLight);
  });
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
<script>
  if (window.matchMedia('(max-width: 900px)').matches) {
    document.body.classList.add('sidebar-collapsed');
  }
</script>

</body>
</html>
