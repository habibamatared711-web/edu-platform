<?php
/* =========================================
   1) Auth + DB
   - حماية الصفحة + الاتصال بقاعدة البيانات
========================================= */
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/db.php';

$userId = (int)($_SESSION['user_id'] ?? 0);
$role   = $_SESSION['role'] ?? 'student';

if ($userId <= 0) {
  header("Location: login.php");
  exit;
}

$msg = null;
$err = null;

/* =========================================
   2) Fetch user data
   - جلب بيانات المستخدم
========================================= */
$stmt = $conn->prepare("
  SELECT id, full_name, email, phone, parent_phone, email_verified_at, profile_image
  FROM users
  WHERE id = ?
  LIMIT 1
");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
  header("Location: logout.php");
  exit;
}

/* =========================================
   3) Upload teacher photo (Teacher only)
   - رفع صورة المدرس فقط
========================================= */
if ($role === 'teacher' && isset($_POST['upload_image'])) {

  if (empty($_FILES['profile_image']['name'])) {
    $err = "اختار صورة الأول.";
  } else {

    if ($_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
      $err = "حصل خطأ أثناء رفع الصورة.";
    } else {

      $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
      $allowed = ['jpg','jpeg','png','webp'];

      if (!in_array($ext, $allowed, true)) {
        $err = "امتداد غير مدعوم. استخدم jpg/png/webp.";
      } else {

        $dir = __DIR__ . '/uploads/avatars/';
        if (!is_dir($dir)) {
          mkdir($dir, 0777, true);
        }

        $newName = 'teacher_' . $userId . '_' . time() . '.' . $ext;
        $dest    = $dir . $newName;

        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $dest)) {
          $up = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
          $up->execute([$newName, $userId]);

          $msg = "تم تحديث الصورة بنجاح ✅";

          // إعادة جلب بيانات المستخدم
          $stmt->execute([$userId]);
          $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
          $err = "فشل رفع الصورة.";
        }

      }
    }
  }
}

/* =========================================
   4) Change password
   - تغيير كلمة المرور
========================================= */
if (isset($_POST['change_password'])) {
  $current = (string)($_POST['current_password'] ?? '');
  $new     = (string)($_POST['new_password'] ?? '');
  $confirm = (string)($_POST['confirm_password'] ?? '');

  if (strlen($new) < 6) {
    $err = "كلمة المرور الجديدة لازم تكون 6 أحرف على الأقل.";
  } elseif ($new !== $confirm) {
    $err = "تأكيد كلمة المرور غير مطابق.";
  } else {
    $ps = $conn->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
    $ps->execute([$userId]);
    $row = $ps->fetch(PDO::FETCH_ASSOC);

    if (!$row || empty($row['password'])) {
      $err = "تعذر التحقق من كلمة المرور الحالية.";
    } elseif (!password_verify($current, $row['password'])) {
      $err = "كلمة المرور الحالية غير صحيحة.";
    } else {
      $hash = password_hash($new, PASSWORD_DEFAULT);
      $up = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
      $up->execute([$hash, $userId]);
      $msg = "تم تحديث كلمة المرور بنجاح ✅";
    }
  }
}

/* =========================================
   5) Save profile (Role aware)
   - تحديث البيانات (حسب Role)
========================================= */
if (isset($_POST['save_profile'])) {
  $full_name    = trim($_POST['full_name'] ?? '');
  $phone        = trim($_POST['phone'] ?? '');
  $parent_phone = trim($_POST['parent_phone'] ?? '');

  if ($full_name === '') {
    $err = "الاسم مطلوب.";
  } else {
    $phoneClean  = preg_replace('/[^0-9+]/', '', $phone);
    $parentClean = preg_replace('/[^0-9+]/', '', $parent_phone);

    if ($phoneClean !== '' && strlen($phoneClean) < 8) {
      $err = "رقم الهاتف غير صحيح.";
    } elseif ($role === 'student' && ($parentClean === '' || strlen($parentClean) < 8)) {
      // ولي الأمر مطلوب للطالب فقط
      $err = "رقم ولي الأمر مطلوب وصحيح.";
    } else {

      if ($role === 'teacher') {
        $up = $conn->prepare("UPDATE users SET full_name = ?, phone = ? WHERE id = ?");
        $up->execute([$full_name, ($phoneClean ?: null), $userId]);
      } else {
        $up = $conn->prepare("UPDATE users SET full_name = ?, phone = ?, parent_phone = ? WHERE id = ?");
        $up->execute([$full_name, ($phoneClean ?: null), ($parentClean ?: null), $userId]);
      }

      $_SESSION['name'] = $full_name;
      $msg = "تم حفظ البيانات بنجاح ✅";

      $stmt->execute([$userId]);
      $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
  }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>الملف الشخصي | Edu Platform</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- =========================================
       6) Styles
       - cache bust عشان أي تعديل يظهر فورًا
  ========================================= -->
<link rel="stylesheet" href="assets/css/edu-theme.css?v=7">
<link rel="stylesheet" href="assets/css/pages/profile.css?v=1">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>

<!-- =========================================
     8) Body
     - core-center: توسيط الأساسيات
     - sidebar-collapsed: السايدبار مقفول افتراضيًا (زي ما كان عندك)
========================================= -->
<body class="core-center sidebar-collapsed" id="appBody">

<div class="app">
  <?php include 'sidebar.php'; ?>

  <main class="content">

    <!-- =========================================
         9) Topbar
    ========================================= -->
    <header class="topbar">
      <button class="icon-btn" id="sidebarToggle" aria-label="Toggle sidebar" type="button">
        <i class="fa-solid fa-bars"></i>
      </button>

      <div class="topbar-title">
        <div class="t1">الملف الشخصي</div>
        <div class="t2">تعديل بيانات الحساب</div>
      </div>

      <div class="topbar-actions">
        <button class="icon-btn" id="themeToggle" title="تغيير الوضع" type="button" aria-label="Toggle theme">
          <i class="fa-solid fa-sun"></i>
        </button>
        <a href="dashboard.php" class="btn outline">لوحة التحكم</a>
      </div>
    </header>

    <section class="page">

      <!-- =========================================
           10) Hero Welcome (ترحيب في النص)
      ========================================= -->
      <section class="hero hero-compact">
        <div class="welcome-card">
          <h1 class="welcome-title">👤 الملف الشخصي</h1>
          <p class="welcome-msg">
            عدّل بياناتك بسهولة، وتأكد من تفعيل الإيميل علشان حسابك يبقى مكتمل.<br>
           
          </p>
        </div>
      </section>

      <!-- =========================================
           11) Alerts (نجاح/خطأ)
      ========================================= -->
      <div class="profile-wrap">
        <?php if($msg): ?>
          <div class="alert ok"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        <?php if($err): ?>
          <div class="alert danger"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($err) ?></div>
        <?php endif; ?>
      </div>

      <!-- =========================================
           12) Profile Card (الكارت الرئيسي)
      ========================================= -->
      <section class="subjects">
        <div class="profile-wrap">
          <div class="card">

            <!-- ===== بيانات الحساب + حالة التفعيل ===== -->
            <div class="profile-head">
              <h2 style="margin:0; font-weight:1000;">بيانات الحساب</h2>

              <?php if(!empty($user['email_verified_at'])): ?>
                <span class="verify-badge verify-ok">
                  <i class="fa-solid fa-circle-check"></i>
                  الإيميل مُفعّل
                </span>
              <?php else: ?>
                <span class="verify-badge verify-no">
                  <i class="fa-solid fa-triangle-exclamation"></i>
                  الإيميل غير مُفعّل
                </span>
              <?php endif; ?>
            </div>

            <!-- ===== صورة المدرس فقط ===== -->
            <?php if($role === 'teacher'): ?>
              <?php
                $img = !empty($user['profile_image'])
                  ? 'uploads/avatars/'.$user['profile_image']
                  : 'assets/img/default-teacher.png';
              ?>
              <div class="teacher-photo-box">
                <img class="teacher-avatar" src="<?= htmlspecialchars($img) ?>" alt="Teacher">

                <form method="POST" enctype="multipart/form-data" class="edu-form" style="margin:0; width:min(520px,100%);">
                  <label style="margin:0 0 8px; text-align:right;">صورة المدرس</label>
                  <input class="edu-input" type="file" name="profile_image" accept="image/*" required>

                  <div class="form-actions" style="margin-top:10px">
                    <button type="submit" name="upload_image" class="btn outline">
                      رفع الصورة <i class="fa-solid fa-upload"></i>
                    </button>
                  </div>
                </form>
              </div>
            <?php endif; ?>

            <!-- ===== تحديث بيانات الحساب ===== -->
            <form method="POST" class="edu-form" style="margin-top:14px">
              <div class="profile-grid">
                <div>
                  <label>الاسم</label>
                  <input class="edu-input" type="text" name="full_name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>
                </div>

                <div>
                  <label>الإيميل (لا يمكن تغييره هنا)</label>
                  <input class="edu-input" type="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" disabled>
                </div>

                <div>
                  <label>رقم الهاتف</label>
                  <input class="edu-input" type="text" name="phone" placeholder="مثال: 01xxxxxxxxx" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                </div>

                <!-- ولي الأمر للطلاب فقط -->
                <?php if($role === 'student'): ?>
                  <div>
                    <label>رقم ولي الأمر</label>
                    <input class="edu-input" type="text" name="parent_phone" placeholder="مثال: 01xxxxxxxxx" value="<?= htmlspecialchars($user['parent_phone'] ?? '') ?>">
                  </div>
                <?php endif; ?>
              </div>

              <div class="form-actions" style="margin-top:14px">
                <button type="submit" name="save_profile" class="btn primary">
                  حفظ <i class="fa-solid fa-floppy-disk"></i>
                </button>

                <?php if(empty($user['email_verified_at'])): ?>
                  <a class="btn outline" href="resend_verification.php">
                    إعادة إرسال كود التفعيل <i class="fa-solid fa-paper-plane"></i>
                  </a>
                <?php endif; ?>
              </div>
            </form>

            <!-- ===== رسالة تفعيل الإيميل ===== -->
            <?php if(empty($user['email_verified_at'])): ?>
              <div class="empty-state" style="margin-top:14px; text-align:center; color:inherit;">
                لازم تفعّل الإيميل علشان يكون الحساب “حقيقي”.
                بعد ما توصلك رسالة التفعيل اضغط على الرابط داخلها.
              </div>
            <?php endif; ?>

            <!-- ===== تغيير كلمة المرور ===== -->
            <hr style="margin:18px 0; opacity:.2">

            <h2 style="margin:0 0 10px; font-weight:1000; text-align:center;">تغيير كلمة المرور</h2>

            <form method="POST" class="edu-form">
              <div class="profile-grid">
                <div>
                  <label>كلمة المرور الحالية</label>
                  <input class="edu-input" type="password" name="current_password" required>
                </div>

                <div>
                  <label>كلمة المرور الجديدة</label>
                  <input class="edu-input" type="password" name="new_password" minlength="6" required>
                </div>

                <div>
                  <label>تأكيد كلمة المرور الجديدة</label>
                  <input class="edu-input" type="password" name="confirm_password" minlength="6" required>
                </div>
              </div>

              <div class="form-actions" style="margin-top:14px">
                <button type="submit" name="change_password" class="btn primary">
                  تحديث كلمة المرور <i class="fa-solid fa-key"></i>
                </button>
              </div>
            </form>

          </div>
        </div>
      </section>

      <!-- =========================================
           13) Footer
      ========================================= -->
      <footer class="footer">© <?= date('Y') ?> Edu Platform</footer>

    </section>
  </main>
</div>

<!-- =========================================
     14) Scripts
     - Sidebar toggle
     - Theme toggle (LocalStorage) نفس باقي الصفحات
========================================= -->
<script>
/* Sidebar toggle */
document.getElementById('sidebarToggle')
?.addEventListener('click', () => document.body.classList.toggle('sidebar-collapsed'));

/* Theme toggle (Dark default, Light optional) */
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
