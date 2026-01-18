<?php
/* =========================================
   1) Session + DB
========================================= */
session_start();
require_once __DIR__ . '/includes/db.php';

/* =========================================
   2) Redirect if already logged in
========================================= */
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

/* =========================================
   3) Error message (GET)
========================================= */
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>إنشاء حساب | Edu Platform</title>

  <!-- =========================================
       4) Styles
  ========================================= -->
  <link rel="stylesheet" href="assets/css/edu-theme.css?v=10">
  <link rel="stylesheet" href="assets/css/pages/auth.css?v=1">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<!-- =========================================
     5) Body (core-center + theme)
========================================= -->
<body id="appBody" class="core-center">

<div class="app">
  <?php include 'sidebar.php'; ?>
  <div class="sidebar-overlay"></div>

  <main class="content">

    <!-- =========================================
         6) Topbar
    ========================================= -->
    <header class="topbar">
      <button class="icon-btn" id="sidebarToggle" aria-label="Toggle sidebar" type="button">
        <i class="fa-solid fa-bars"></i>
      </button>

      <div class="topbar-title">
        <div class="t1">إنشاء حساب</div>
        <div class="t2">خطوة واحدة وتبدأ</div>
      </div>

      <div class="topbar-actions">
        <button class="icon-btn" id="themeToggle" type="button" aria-label="Toggle theme" title="تغيير الوضع">
          <i class="fa-solid fa-sun"></i>
        </button>
        <a class="btn outline" href="index.php">الرئيسية</a>
      </div>
    </header>

    <!-- =========================================
         7) Auth Page
    ========================================= -->
    <section class="page auth-page">
      <div class="auth-card">

        <!-- Header -->
        <div class="auth-head">
          <h1>حساب جديد</h1>
          <p class="muted">املأ البيانات بشكل صحيح</p>
        </div>

        <!-- Error -->
        <?php if ($error): ?>
          <div class="alert danger">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?= htmlspecialchars($error) ?>
          </div>
        <?php endif; ?>

        <!-- Form -->
        <form class="auth-form" method="POST" action="register_process.php">
          <label>الاسم الكامل</label>
          <div class="input">
            <i class="fa-solid fa-user"></i>
            <input type="text" name="full_name" required placeholder="اسمك">
          </div>

          <label>البريد الإلكتروني</label>
          <div class="input">
            <i class="fa-solid fa-envelope"></i>
            <input type="email" name="email" required placeholder="example@email.com">
          </div>

          <label>رقم الهاتف (إجباري)</label>
          <div class="input">
            <i class="fa-solid fa-phone"></i>
            <input type="text" name="phone" required placeholder="مثال: 01xxxxxxxxx">
          </div>

          <label>رقم ولي الأمر (إجباري)</label>
          <div class="input">
            <i class="fa-solid fa-user-shield"></i>
            <input type="text" name="parent_phone" required placeholder="مثال: 01xxxxxxxxx">
          </div>

          <label>كلمة المرور</label>
          <div class="input">
            <i class="fa-solid fa-lock"></i>
            <input type="password" name="password" required placeholder="••••••••">
          </div>

          <button class="btn primary big w-100" type="submit">
            إنشاء الحساب
            <i class="fa-solid fa-arrow-left"></i>
          </button>

          <p class="muted center mt-12">
            عندك حساب؟
            <a class="link" href="login.php">تسجيل الدخول</a>
          </p>
        </form>

      </div>
    </section>

    <!-- Footer -->
    <footer class="footer">© <?= date('Y') ?> Edu Platform</footer>
  </main>
</div>

<!-- =========================================
     8) Scripts (Sidebar + Theme)
========================================= -->
<script>
  // Sidebar toggle
  document.getElementById('sidebarToggle')?.addEventListener('click', () => {
    document.body.classList.toggle('sidebar-collapsed');
  });

  // Theme toggle (Dark default)
  const body = document.getElementById('appBody');
  const toggleBtn = document.getElementById('themeToggle');
  const icon = toggleBtn?.querySelector('i');

  const savedTheme = localStorage.getItem('theme') || 'dark';

  if (savedTheme === 'light') {
    body.classList.add('light-surface');
    icon?.classList.remove('fa-sun');
    icon?.classList.add('fa-moon');
  } else {
    body.classList.remove('light-surface');
    icon?.classList.remove('fa-moon');
    icon?.classList.add('fa-sun');
  }

  toggleBtn?.addEventListener('click', () => {
    body.classList.toggle('light-surface');
    const isLight = body.classList.contains('light-surface');
    localStorage.setItem('theme', isLight ? 'light' : 'dark');
    icon?.classList.toggle('fa-moon', isLight);
    icon?.classList.toggle('fa-sun', !isLight);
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
