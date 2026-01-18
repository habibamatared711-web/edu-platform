<?php
/* =========================================
   1) Session + Auth + DB (Admin Only)
========================================= */
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
  die("غير مسموح لك بالدخول");
}


/* =========================================
   3) Handle POST (Add Teacher)
========================================= */
$success = null;
$error   = null;

if (isset($_POST['add_teacher'])) {

  $full_name = trim($_POST['full_name'] ?? '');
  $email     = trim($_POST['email'] ?? '');
  $password  = (string)($_POST['password'] ?? '');

  if ($full_name === '' || $email === '' || $password === '') {
    $error = "من فضلك املأ كل البيانات بشكل صحيح.";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "البريد الإلكتروني غير صحيح.";
  } else {
    try {
      // Check: email unique
      $chkEmail = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
      $chkEmail->execute([$email]);
      if ($chkEmail->fetch()) {
        throw new Exception("هذا البريد مستخدم بالفعل. اختر بريدًا آخر.");
      }

      $password_hashed = password_hash($password, PASSWORD_DEFAULT);

      $ins = $conn->prepare("
        INSERT INTO users (full_name, email, password, role)
        VALUES (?, ?, ?, 'teacher')
      ");
      $ins->execute([$full_name, $email, $password_hashed]);

      $success = "تم إضافة المدرس بنجاح ✅ يمكنك الآن ربطه بمادة من صفحة إضافة مادة.";
    } catch (Exception $e) {
      $error = "حدث خطأ: " . $e->getMessage();
    }
  }
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>إضافة مدرس | Edu Platform</title>

  <!-- =========================================
       4) Styles
  ========================================= -->
  <link rel="stylesheet" href="../assets/css/edu-theme.css?v=20">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<!-- =========================================
     5) Body (Theme + Layout)
========================================= -->
<body id="appBody" class="core-center sidebar-collapsed">

<div class="app">
  <?php include '../sidebar.php'; ?>

  <main class="content">

    <!-- =========================================
         6) Topbar
    ========================================= -->
    <header class="topbar">
      <button class="icon-btn" id="sidebarToggle" type="button" aria-label="Toggle sidebar">
        <i class="fa-solid fa-bars"></i>
      </button>

      <div class="topbar-title">
        <div class="t1">إضافة مدرس</div>
        <div class="t2">إنشاء حساب مدرس وربطه بمادة</div>
      </div>
    <div id="teacherFormCard">
  <!-- عنوان بيانات المدرس + الفورم -->
</div>

      <div class="topbar-actions">
        <button class="icon-btn" id="themeToggle" type="button" aria-label="Toggle theme" title="تغيير الوضع">
          <i class="fa-solid fa-sun"></i>
        </button>
        <a class="btn outline" href="admin_dashboard.php">لوحة الأدمن</a>
      </div>
    </header>

    <!-- =========================================
         7) Page Content
    ========================================= -->
    <section class="page">

      <!-- Welcome Card -->
      <section class="hero hero-compact">
        <div class="welcome-card">
          <h1 class="welcome-title">تسجيل مدرس جديد</h1>
          <p class="welcome-msg">املأ البيانات ثم اختر المادة — سيتم الربط تلقائيًا.</p>

          <?php if ($success): ?>
            <div class="alert ok" style="margin-top:12px;">
              <i class="fa-solid fa-circle-check"></i>
              <?= htmlspecialchars($success) ?>
            </div>
          <?php endif; ?>

          <?php if ($error): ?>
            <div class="alert danger" style="margin-top:12px;">
              <i class="fa-solid fa-triangle-exclamation"></i>
              <?= htmlspecialchars($error) ?>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <!-- Form Card -->
      <section class="subjects" style="padding-top: 14px;">
        <div class="card">

          <h2 style="margin-bottom: 12px;">بيانات المدرس</h2>

          <form method="POST" class="edu-form">
            <!-- ===== Row 1 ===== -->
            <div class="form-grid">
              <div>
                <label>اسم المدرس</label>
                <input
                  type="text"
                  name="full_name"
                  required
                  value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
                  placeholder="مثال: أحمد محمد"
                />
              </div>

              <div>
                <label>البريد الإلكتروني</label>
                <input
                  type="email"
                  name="email"
                  required
                  value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                  placeholder="example@email.com"
                />
              </div>
            </div>

            <!-- ===== Row 2 ===== -->
            <div class="form-grid" style="margin-top: 10px;">
              <div>
                <label>كلمة المرور</label>
                <input
                  type="password"
                  name="password"
                  required
                  placeholder="••••••••"
                />
              </div>

            </div>

            <!-- ===== Actions ===== -->
            <div class="form-actions" style="margin-top: 14px;">
              <button type="submit" name="add_teacher" class="btn primary big">
                حفظ المدرس وربطه بالمادة
                <i class="fa-solid fa-floppy-disk"></i>
              </button>

              <a class="btn outline big" href="manage_subscriptions.php">
                إدارة الاشتراكات
              </a>
            </div>
          </form>

        </div>
      </section>

      <footer class="footer">© <?= date('Y') ?> Edu Platform</footer>

    </section>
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

</body>
</html>
