<?php
/* =========================================
   1) Auth + DB
========================================= */
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/db.php';

$userId    = (int)($_SESSION['user_id'] ?? 0);
$subjectId = (int)($_GET['subject_id'] ?? 0);

/* =========================================
   2) Fetch subject
========================================= */
$st = $conn->prepare("
    SELECT s.*, u.full_name AS teacher_full_name
    FROM subjects s
    LEFT JOIN users u ON s.teacher_id = u.id
    WHERE s.id = ?
    LIMIT 1
");
$st->execute([$subjectId]);
$subject = $st->fetch(PDO::FETCH_ASSOC);

if (!$subject) {
    header("Location: index.php");
    exit;
}

/* =========================================
   3) Latest subscription (if exists)
========================================= */
$subStmt = $conn->prepare("
    SELECT status
    FROM subscriptions
    WHERE user_id = ? AND subject_id = ?
    ORDER BY id DESC
    LIMIT 1
");
$subStmt->execute([$userId, $subjectId]);
$sub = $subStmt->fetch(PDO::FETCH_ASSOC);

$isSubscribed = ($sub && $sub['status'] === 'active');
$isPending    = ($sub && $sub['status'] === 'pending');

/* =========================================
   4) Create pending request
========================================= */
$msg = null;
$err = null;

if (isset($_POST['subscribe'])) {
    if ($isSubscribed) {
        $msg = "أنت بالفعل مشترك في المادة ✅";
    } elseif ($isPending) {
        $msg = "طلبك قيد المراجعة ⏳";
    } else {
        try {
            $ins = $conn->prepare("
                INSERT INTO subscriptions (user_id, subject_id, status, created_at)
                VALUES (?, ?, 'pending', NOW())
            ");
            $ins->execute([$userId, $subjectId]);
            $msg = "تم إرسال طلب الاشتراك بنجاح ✅";
            $isPending = true;
        } catch (Exception $e) {
            $err = "حصل خطأ أثناء إرسال الطلب";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>الاشتراك | <?= htmlspecialchars($subject['subject_name']) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- =========================================
         5) Styles
    ========================================= -->
    <link rel="stylesheet" href="assets/css/edu-theme.css?v=9">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body id="appBody" class="core-center">

<div class="app">
    <?php include 'sidebar.php'; ?>
    <div class="sidebar-overlay"></div>

    <main class="content">

        <!-- =========================================
             6) Topbar
        ========================================= -->
        <header class="topbar">
            <button class="icon-btn" id="sidebarToggle" type="button">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="topbar-title">
                <div class="t1">الاشتراك في المادة</div>
                <div class="t2"><?= htmlspecialchars($subject['subject_name']) ?></div>
            </div>

            <div class="topbar-actions">
                <button class="icon-btn" id="themeToggle" type="button">
                    <i class="fa-solid fa-sun"></i>
                </button>
                <a href="index.php" class="btn outline">رجوع</a>
            </div>
        </header>

        <section class="page">

            <!-- =========================================
                 7) Welcome Card
            ========================================= -->
            <section class="hero hero-compact">
                <div class="welcome-card">

                    <h1 class="welcome-title">
                        <?= htmlspecialchars($subject['subject_name']) ?>
                    </h1>

                    <p class="welcome-msg">
                        المدرس:
                        <?= htmlspecialchars($subject['teacher_full_name'] ?? $subject['teacher_name'] ?? 'غير محدد') ?>
                    </p>

                    <?php if (!empty($subject['price'])): ?>
                        <div class="welcome-hint">
                            السعر: <b><?= htmlspecialchars($subject['price']) ?></b> جنيه
                        </div>
                    <?php endif; ?>

                    <!-- Messages -->
                    <?php if ($msg): ?>
                        <div class="alert ok">
                            <i class="fa-solid fa-circle-check"></i>
                            <?= htmlspecialchars($msg) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($err): ?>
                        <div class="alert danger">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <?= htmlspecialchars($err) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Actions -->
                    <div class="subject-actions">

                        <?php if ($isSubscribed): ?>
                            <span class="badge ok">
                                <i class="fa-solid fa-circle-check"></i>
                                مشترك
                            </span>

                        <?php elseif ($isPending): ?>
                            <span class="badge pro">
                                <i class="fa-solid fa-hourglass-half"></i>
                                قيد المراجعة
                            </span>

                        <?php else: ?>
                            <form method="POST">
                                <button type="submit" name="subscribe" class="btn primary big">
                                    إرسال طلب اشتراك
                                    <i class="fa-solid fa-paper-plane"></i>
                                </button>
                            </form>
                        <?php endif; ?>

                        <a href="subject_details.php?id=<?= (int)$subjectId ?>" class="btn outline big">
                            رجوع للمادة
                        </a>
                    </div>

                </div>
            </section>

            <!-- =========================================
                 8) Footer
            ========================================= -->
            <footer class="footer">
                © <?= date('Y') ?> Edu Platform
            </footer>

        </section>
    </main>
</div>

<!-- =========================================
     9) Scripts
========================================= -->
<script>
  // Sidebar
  document.getElementById('sidebarToggle')?.addEventListener('click', () => {
    document.body.classList.toggle('sidebar-collapsed');
  });

  // Theme
  const body = document.getElementById('appBody');
  const toggle = document.getElementById('themeToggle');
  const icon = toggle?.querySelector('i');

  const saved = localStorage.getItem('theme') || 'dark';
  if (saved === 'light') {
    body.classList.add('light-surface');
    icon?.classList.replace('fa-sun','fa-moon');
  }

  toggle?.addEventListener('click', () => {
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
