<?php
// sidebar.php
if (session_status() === PHP_SESSION_NONE) session_start();

$role = $_SESSION['role'] ?? null;
$isLoggedIn = isset($_SESSION['user_id']);

/*
  Fix paths when sidebar is included from:
  - /edu_platform/*.php         => base = ''
  - /edu_platform/teacher/*.php => base = '../'
  - /edu_platform/admin/*.php   => base = '../'
*/
$inTeacher = (strpos($_SERVER['PHP_SELF'], '/teacher/') !== false);
$inAdmin   = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false);
$inSubFolder = $inTeacher || $inAdmin;

$base = $inSubFolder ? '../' : '';

// Active helper
$current = basename($_SERVER['PHP_SELF']);
function is_active($file){
  global $current;
  return $current === $file ? 'active' : '';
}
?>
<aside id="sidebar" class="sidebar">
  <div class="sidebar-header">
    <div class="brand">Edu Platform</div>
    <div class="sub">Study Mode</div>
  </div>

  <nav class="sidebar-nav">
    <!-- ===== عام ===== -->
    <a class="nav-item <?= is_active('index.php') ?>" href="<?= $base ?>index.php">
      <i class="fa-solid fa-house"></i><span>الرئيسية</span>
    </a>

    <?php if(!$isLoggedIn): ?>

      <a class="nav-item <?= is_active('login.php') ?>" href="<?= $base ?>login.php">
        <i class="fa-solid fa-right-to-bracket"></i><span>تسجيل الدخول</span>
      </a>

      <a class="nav-item <?= is_active('register.php') ?>" href="<?= $base ?>register.php">
        <i class="fa-solid fa-user-plus"></i><span>إنشاء حساب</span>
      </a>

    <?php else: ?>

      <!-- ===== طالب ===== -->
      <?php if($role === 'student'): ?>
        <a class="nav-item <?= is_active('dashboard.php') ?>" href="<?= $base ?>dashboard.php">
          <i class="fa-solid fa-layer-group"></i><span>كل المواد</span>
        </a>

        <a class="nav-item <?= is_active('my_subjects.php') ?>" href="<?= $base ?>my_subjects.php">
          <i class="fa-solid fa-graduation-cap"></i><span>موادي</span>
        </a>

      <!-- ===== مدرس ===== -->
      <?php elseif($role === 'teacher'): ?>
        <!-- لو انت جوه /teacher/ خليه teacherindex.php مباشرة -->
        <a class="nav-item <?= is_active('teacherindex.php') ?>" href="<?= $inTeacher ? 'teacherindex.php' : ($base.'teacher/teacherindex.php') ?>">
          <i class="fa-solid fa-chalkboard-user"></i><span>لوحة المدرس</span>
        </a>

      <!-- ===== أدمن ===== -->
      <?php elseif($role === 'admin'): ?>
        <a class="nav-item <?= is_active('admin_dashboard.php') ?>" href="<?= $inAdmin ? 'admin_dashboard.php' : ($base.'admin/admin_dashboard.php') ?>">
          <i class="fa-solid fa-gauge"></i><span>لوحة الأدمن</span>
        </a>

        <a class="nav-item <?= is_active('manage_subscriptions.php') ?>" href="<?= $inAdmin ? 'manage_subscriptions.php' : ($base.'admin/manage_subscriptions.php') ?>">
          <i class="fa-solid fa-user-check"></i><span>إدارة الاشتراكات</span>
        </a>

        <a class="nav-item <?= is_active('add_teacher.php') ?>" href="<?= $inAdmin ? 'add_teacher.php' : ($base.'admin/add_teacher.php') ?>">
          <i class="fa-solid fa-user-tie"></i><span>إضافة مدرس</span>
        </a>

       
      <?php endif; ?>

      <!-- ===== بروفايل لكل الأدوار (مرة واحدة) ===== -->
      <a class="nav-item <?= is_active('profile.php') ?>" href="<?= $base ?>profile.php">
        <i class="fa-solid fa-user"></i><span>الملف الشخصي</span>
      </a>

      <!-- ===== خروج ===== -->
      <a class="nav-item danger" href="<?= $base ?>logout.php">
        <i class="fa-solid fa-arrow-right-from-bracket"></i><span>تسجيل الخروج</span>
      </a>

    <?php endif; ?>
  </nav>
</aside>
