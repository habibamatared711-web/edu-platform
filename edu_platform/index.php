<?php
session_start();
require_once __DIR__ . '/includes/db.php';

$isLoggedIn = isset($_SESSION['user_id']);

// نجيب أسماء المواد + اسم المدرس (من جدول users) إن وجد
$stmt = $conn->query("
    SELECT subjects.id, subjects.subject_name, users.full_name AS teacher_full_name
    FROM subjects
    LEFT JOIN users ON subjects.teacher_id = users.id
    ORDER BY subjects.id DESC
");
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ✅ WhatsApp number (بدون +) */
$whatsappNumber = "201017778540"; // <-- غير الرقم هنا
/* ✅ رسالة اختيارية */
$whatsappMsg = "مرحبًا، عندي استفسار بخصوص الكورسات.";
$waLink = "https://wa.me/{$whatsappNumber}?text=" . urlencode($whatsappMsg);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edu Platform</title>

    <!-- ✅ cache bust -->
    <link rel="stylesheet" href="assets/css/edu-theme.css?v=7">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>


<!-- ✅ خليه دارك افتراضي، واللايت بيتفعل من الزر -->
<body id="appBody">

<div class="app">
    <?php include 'sidebar.php'; ?>
    <div class="sidebar-overlay"></div>
    <main class="content">

        <!-- Topbar -->
        <header class="topbar">
            <button class="icon-btn" id="sidebarToggle" aria-label="Toggle sidebar" type="button">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="topbar-title">
                <div class="t1">منصتك التعليمية</div>
                <div class="t2">ركز… وابدأ مذاكرتك</div>
            </div>

            <div class="topbar-actions">
                <!-- Search icon (زي الصورة) -->
                <button class="icon-btn" type="button" aria-label="Search" title="بحث (قريبًا)">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>

                <!-- Theme toggle -->
                <button class="icon-btn" id="themeToggle" type="button" aria-label="Toggle theme" title="تغيير الوضع">
                    <i class="fa-solid fa-sun"></i>
                </button>

                <?php if(!$isLoggedIn): ?>
                    <a class="btn outline" href="login.php">تسجيل دخول</a>
                    <a class="btn primary" href="register.php">إنشاء حساب</a>
                <?php else: ?>
                    <a class="btn outline" href="logout.php">خروج</a>
                <?php endif; ?>
            </div>
        </header>

        <!-- Page -->
        <section class="page">

            <section class="hero hero-compact">
    <div class="welcome-card">
        <h1 class="welcome-title">ابدأ رحلة تعلمك</h1>

        <p class="welcome-msg">
            يا بطل 👋<br>
            كل اللي عليك تختار المادة اللي هتذاكرها النهارده…<br>
            ولو مش مسجّل، اعمل حساب أو سجّل دخول علشان تفتح المحتوى بالكامل وتتابع تقدمك.
        </p>

        <?php if(!$isLoggedIn): ?>
            <div class="hero-cta">
                <a href="login.php" class="btn primary big">
                    تسجيل دخول
                </a>
                <a href="register.php" class="btn outline big">
                    إنشاء حساب
                </a>
            </div>
        
        <?php endif; ?>
    </div>
</section>


            <section class="subjects">
                <div class="section-title">
                    <h2>المواد <span class="accent">المتاحة</span></h2>
                </div>

                <div class="grid">
                    <?php if(count($subjects) > 0): ?>
                        <?php foreach($subjects as $sub): ?>
                            <div class="card subject-card">
                                <div class="subject-head">
                                    <h3><?= htmlspecialchars($sub['subject_name']) ?></h3>
                                    <span class="subject-chip">
                                        <i class="fa-solid fa-book"></i>
                                    </span>
                                </div>

                                <p class="muted">
                                    المدرس:
                                    <strong><?= htmlspecialchars($sub['teacher_full_name'] ?? 'غير محدد') ?></strong>
                                </p>

                                <div class="subject-actions">
                                    <?php if($isLoggedIn): ?>
                                        <a class="btn small primary" href="subject_details.php?id=<?= (int)$sub['id'] ?>">
                                            فتح المادة <i class="fa-solid fa-arrow-left"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="locked">
                                            <i class="fa-solid fa-lock"></i>
                                            سجّل دخول لفتح المحتوى
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">لا توجد مواد مضافة حاليًا.</div>
                    <?php endif; ?>
                </div>
            </section>

            <footer class="footer">
                © <?= date('Y') ?> Edu Platform
            </footer>

        </section>
    </main>
</div>

<!-- ✅ WhatsApp Floating Button -->
<a href="<?= htmlspecialchars($waLink) ?>"
   class="whatsapp-float"
   target="_blank"
   aria-label="WhatsApp">
  <i class="fa-brands fa-whatsapp"></i>
</a>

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
