<?php
/* =========================================
   1) Auth + DB
   - حماية الصفحة + الاتصال بقاعدة البيانات
========================================= */
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/db.php';

$userId    = (int)($_SESSION['user_id'] ?? 0);
$subjectId = (int)($_GET['id'] ?? 0);

if ($subjectId <= 0) {
    header("Location: index.php");
    exit;
}

/* =========================================
   2) Latest subscription for this subject
   - جلب آخر اشتراك للطالب في المادة
========================================= */
$subStmt = $conn->prepare("
    SELECT id, status, start_at, expire_at
    FROM subscriptions
    WHERE user_id = ? AND subject_id = ?
    ORDER BY id DESC
    LIMIT 1
");
$subStmt->execute([$userId, $subjectId]);
$sub = $subStmt->fetch(PDO::FETCH_ASSOC);

/* =========================================
   3) Auto-expire (إذا انتهت المدة)
   - لو الاشتراك Active وانتهى expire_at يتحول Expired
========================================= */
if ($sub && $sub['status'] === 'active' && !empty($sub['expire_at'])) {
    if (strtotime($sub['expire_at']) <= time()) {
        $upd = $conn->prepare("UPDATE subscriptions SET status='expired' WHERE id=?");
        $upd->execute([(int)$sub['id']]);
        $sub['status'] = 'expired';
    }
}

$isSubscribed = ($sub && $sub['status'] === 'active');
$isPending    = ($sub && $sub['status'] === 'pending');

/* =========================================
   4) Register visit (مرة واحدة يوميًا)
   - تسجيل زيارة للمادة لو مشترك
========================================= */
if ($isSubscribed) {
    $visitStmt = $conn->prepare("
        INSERT INTO subject_visits (subject_id, user_id, visit_date)
        VALUES (?, ?, CURDATE())
        ON DUPLICATE KEY UPDATE created_at = created_at
    ");
    $visitStmt->execute([$subjectId, $userId]);
}

/* =========================================
   5) Days left
   - حساب الأيام المتبقية لو الاشتراك له expire_at
========================================= */
$daysLeft = null;
if ($isSubscribed && !empty($sub['expire_at'])) {
    $daysLeft = (int)floor((strtotime($sub['expire_at']) - time()) / 86400);
    if ($daysLeft < 0) $daysLeft = 0;
}

/* =========================================
   6) Subject info
   - جلب بيانات المادة + اسم المدرس من users لو موجود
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
   7) Create pending request (سجل جديد)
   - إرسال طلب اشتراك (Pending) لو مش مشترك ولا Pending
   - (الكود ده كان موجود عندك، وده مكانه الطبيعي)
========================================= */
$msg = null;
$err = null;

if (isset($_POST['request_subscribe'])) {
    if ($isSubscribed) {
        $msg = "أنت بالفعل مشترك في المادة ✅";
    } elseif ($isPending) {
        $msg = "طلبك بالفعل قيد المراجعة ⏳";
    } else {
        try {
            $ins = $conn->prepare("
                INSERT INTO subscriptions (user_id, subject_id, status, created_at, start_at, expire_at)
                VALUES (?, ?, 'pending', NOW(), NULL, NULL)
                ON DUPLICATE KEY UPDATE
                    status = 'pending',
                    start_at = NULL,
                    expire_at = NULL,
                    created_at = NOW()
            ");
            $ins->execute([$userId, $subjectId]);

            $msg = "تم إرسال طلب الاشتراك ✅ (بانتظار موافقة الأدمن)";
            $isPending = true;
        } catch (Exception $e) {
            $err = "حصل خطأ أثناء إرسال الطلب.. حاول تاني";
        }
    }
}

/* =========================================
   8) Lessons
   - جلب الدروس الخاصة بالمادة
========================================= */
$ls = $conn->prepare("
    SELECT id, lesson_title, video_url, pdf_url, created_at, is_free
    FROM lessons
    WHERE subject_id = ?
    ORDER BY id DESC
");
$ls->execute([$subjectId]);
$lessons = $ls->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($subject['subject_name']) ?> | Edu Platform</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- =========================================
         9) Styles
         - cache bust عشان أي تعديل يظهر فورًا
    ========================================= -->
    <link rel="stylesheet" href="assets/css/edu-theme.css?v=8">
    <link rel="stylesheet" href="assets/css/pages/subject-details.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<!-- =========================================
     10) Body
     - core-center: توسيط الأساسيات
     - دارك افتراضي / لايت حسب LocalStorage
========================================= -->
<body class="core-center sidebar-collapsed" id="appBody">

<div class="app">
    <!-- =========================================
         11) Sidebar
    ========================================= -->
    <?php include 'sidebar.php'; ?>
    <div class="sidebar-overlay"></div>

    <main class="content">

        <!-- =========================================
             12) Topbar
             - زر السايدبار
             - عنوان المادة + اسم المدرس
             - زر تغيير الثيم
             - رجوع للوحة التحكم
        ========================================= -->
        <header class="topbar">
            <button class="icon-btn" id="sidebarToggle" aria-label="Toggle sidebar" type="button">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="topbar-title">
                <div class="t1"><?= htmlspecialchars($subject['subject_name']) ?></div>
                <div class="t2">
                    المدرس:
                    <?= htmlspecialchars($subject['teacher_full_name'] ?? $subject['teacher_name'] ?? 'غير محدد') ?>
                </div>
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
                 13) Hero / Welcome Card
                 - ترحيب واضح في النص + حالة الاشتراك
            ========================================= -->
            <section class="hero hero-compact">
                <div class="welcome-card">
                    <h1 class="welcome-title"><?= htmlspecialchars($subject['subject_name']) ?></h1>

                    <p class="welcome-msg">
                        <?php if ($isSubscribed): ?>
                            ✅ أنت مشترك في المادة — كل الدروس مفتوحة.
                        <?php elseif ($isPending): ?>
                            ⏳ طلب الاشتراك قيد المراجعة من الأدمن.
                        <?php else: ?>
                            🔒 بعض الدروس مقفولة — اشترك لفتح المحتوى بالكامل.
                        <?php endif; ?>
                    </p>

                    <?php if ($isSubscribed && $daysLeft !== null): ?>
                        <div class="welcome-hint">
                            <i class="fa-regular fa-clock"></i>
                            فاضل <b><?= (int)$daysLeft ?></b> يوم على انتهاء الاشتراك
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($subject['price'])): ?>
                        <div class="welcome-hint" style="margin-top:10px;">
                            السعر: <b><?= htmlspecialchars($subject['price']) ?></b> جنيه
                        </div>
                    <?php endif; ?>

                    <!-- رسائل نجاح/خطأ -->
                    <?php if ($msg): ?>
                        <div class="alert ok" style="margin-top:14px;">
                            <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($msg) ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($err): ?>
                        <div class="alert danger" style="margin-top:14px;">
                            <i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($err) ?>
                        </div>
                    <?php endif; ?>

                    <!-- أزرار / حالة الاشتراك -->
                    <div class="subject-actions" style="margin-top:14px;">

                        <?php if ($isSubscribed): ?>
                            <span class="badge ok">
                                <i class="fa-solid fa-circle-check"></i> مشترك
                            </span>

                        <?php elseif ($isPending): ?>
                            <span class="badge pro">
                                <i class="fa-solid fa-hourglass-half"></i> قيد المراجعة
                            </span>

                        <?php else: ?>
                            <!-- 1) زر يودّي لصفحة الاشتراكات (زي ما كان عندك) -->
                            <a class="btn primary big" href="subscriptions.php?subject_id=<?= (int)$subjectId ?>">
                                اشترك الآن <i class="fa-solid fa-paper-plane"></i>
                            </a>

                            <!-- 2) زر إرسال طلب Pending (تشغيل الكود الموجود بدون حذف) -->
                            <form method="POST" style="margin:0; display:inline;">
                                <button type="submit" name="request_subscribe" class="btn outline big">
                                    إرسال طلب اشتراك <i class="fa-solid fa-hourglass-half"></i>
                                </button>
                            </form>
                        <?php endif; ?>

                        <a class="btn outline big" href="index.php">
                            رجوع للمواد <i class="fa-solid fa-arrow-left"></i>
                        </a>
                    </div>
                </div>
            </section>

            <!-- =========================================
                 14) Lessons Section
                 - الدروس + قفل/فتح حسب الاشتراك أو مجاني
            ========================================= -->
            <section class="subjects">
                <h2>الدروس</h2>

                <?php if (count($lessons) === 0): ?>
                    <div class="empty-state">لا توجد دروس مضافة لهذه المادة حاليًا.</div>
                <?php else: ?>
                    <div class="lesson-list">
                        <?php foreach ($lessons as $l): ?>
                            <?php
                                $free = ((int)$l['is_free'] === 1);
                                $canOpen = $free || $isSubscribed;
                            ?>
                            <div class="lesson-item <?= $canOpen ? '' : 'locked-item' ?>">
                                <div class="lesson-main">

                                    <!-- عنوان الدرس -->
                                    <div class="lesson-title">
                                        <i class="fa-solid <?= $canOpen ? 'fa-circle-play' : 'fa-lock' ?>"></i>
                                        <?= htmlspecialchars($l['lesson_title']) ?>
                                    </div>

                                    <!-- ميتا -->
                                    <div class="lesson-meta">
                                        <?= $free
                                            ? '<span class="badge ok"><i class="fa-solid fa-gift"></i> مجاني</span>'
                                            : '<span class="badge pro"><i class="fa-solid fa-crown"></i> مدفوع</span>'
                                        ?>

                                        <?php if (!empty($l['created_at'])): ?>
                                            <span class="date">
                                                <i class="fa-regular fa-clock"></i>
                                                <?= htmlspecialchars($l['created_at']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- أزرار الفيديو/PDF -->
                                <div class="lesson-actions">
                                    <?php if ($canOpen): ?>

                                        <?php if (!empty($l['video_url'])): ?>
                                            <a class="btn small primary" target="_blank" href="<?= htmlspecialchars($l['video_url']) ?>">
                                                فيديو <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                            </a>
                                        <?php endif; ?>

                                        <?php if (!empty($l['pdf_url'])): ?>
                                            <a class="btn small outline" target="_blank" href="view_pdf.php?lesson_id=<?= (int)$l['id'] ?>">
                                                PDF <i class="fa-solid fa-file-pdf"></i>
                                            </a>
                                        <?php endif; ?>

                                        <?php if (empty($l['video_url']) && empty($l['pdf_url'])): ?>
                                            <span class="muted">لا يوجد محتوى بعد</span>
                                        <?php endif; ?>

                                    <?php else: ?>
                                        <span class="locked">
                                            <i class="fa-solid fa-lock"></i>
                                            اشترك لفتح الدرس
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- =========================================
                 15) Footer
            ========================================= -->
            <footer class="footer">© <?= date('Y') ?> Edu Platform</footer>

        </section>
    </main>
</div>

<!-- =========================================
     16) Scripts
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
