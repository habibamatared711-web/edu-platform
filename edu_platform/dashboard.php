<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/db.php';

$userId = (int)($_SESSION['user_id'] ?? 0);

/* ===== تنبيهات قرب انتهاء الاشتراك (0..3 أيام) ===== */
$warnStmt = $conn->prepare("
    SELECT 
      s.id AS subject_id,
      s.subject_name,
      DATEDIFF(sub.expire_at, CURDATE()) AS days_left
    FROM subscriptions sub
    JOIN subjects s ON s.id = sub.subject_id
    WHERE sub.user_id = ?
      AND sub.status = 'active'
      AND sub.expire_at IS NOT NULL
      AND DATEDIFF(sub.expire_at, CURDATE()) BETWEEN 0 AND 3
    ORDER BY days_left ASC
");
$warnStmt->execute([$userId]);
$expiringSubs = $warnStmt->fetchAll(PDO::FETCH_ASSOC);

/* ===== خزّن التنبيهات في جدول الإشعارات (مرة واحدة لكل مادة) ===== */
if (!empty($expiringSubs)) {
    $insN = $conn->prepare("
        INSERT IGNORE INTO user_notifications (user_id, type, ref_id, message)
        VALUES (?, 'expiring_sub', ?, ?)
    ");

    foreach ($expiringSubs as $e) {
        $days = (int)$e['days_left'];
        $msg  = "تنبيه: مادة {$e['subject_name']} — فاضل {$days} يوم";
        $insN->execute([$userId, (int)$e['subject_id'], $msg]);
    }
}

/* ===== اقرأ إشعارات غير مقروءة للجرس ===== */
$notifStmt = $conn->prepare("
    SELECT id, message, created_at
    FROM user_notifications
    WHERE user_id = ? AND is_read = 0
    ORDER BY created_at DESC
    LIMIT 10
");
$notifStmt->execute([$userId]);
$notifs = $notifStmt->fetchAll(PDO::FETCH_ASSOC);
$notifCount = count($notifs);

/* ===== كل المواد + حالة الاشتراك (active ولا لأ) ===== */
$stmt = $conn->prepare("
    SELECT
        s.id,
        s.subject_name,
        u.full_name AS teacher_name,
        s.price,
        CASE
            WHEN sub.status = 'active' THEN 1
            ELSE 0
        END AS is_subscribed
    FROM subjects s
    LEFT JOIN users u ON s.teacher_id = u.id
    LEFT JOIN subscriptions sub
        ON sub.subject_id = s.id
        AND sub.user_id = ?
        AND sub.status = 'active'
    ORDER BY s.id DESC
");
$stmt->execute([$userId]);
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ===== رسالة البار أعلى الصفحة ===== */
$pageAlertText = null;
if (!empty($expiringSubs)) {
    $first = $expiringSubs[0];
    $pageAlertText = "تنبيه: اشتراكات هتنتهي قريب — مادة {$first['subject_name']} — فاضل {$first['days_left']} يوم";
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>Dashboard | Edu Platform</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- ✅ cache bust -->
    <link rel="stylesheet" href="assets/css/edu-theme.css?v=3">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<!-- ✅ Dark by default (NO light-surface here) -->
<body id="appBody">

<div class="app">
    <?php include 'sidebar.php'; ?>
    <div class="sidebar-overlay"></div>

    <main class="content">

        <!-- ===== Topbar ===== -->
        <header class="topbar">
            <button class="icon-btn" id="sidebarToggle" aria-label="Toggle sidebar" type="button">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="topbar-title">
                <div class="t1">لوحة التحكم</div>
                <div class="t2">أهلاً <?= htmlspecialchars($_SESSION['name']) ?></div>
            </div>

            <div class="topbar-actions">

                <!-- 🔔 Notifications -->
                <div class="notif-wrap">
                    <button class="icon-btn" id="notifBtn" type="button" title="الإشعارات">
                        <i class="fa-solid fa-bell"></i>
                        <?php if($notifCount > 0): ?>
                            <span class="notif-badge"><?= (int)$notifCount ?></span>
                        <?php endif; ?>
                    </button>

                    <div class="notif-menu" id="notifMenu" style="display:none;">
                        <div class="notif-head">الإشعارات</div>

                        <?php if($notifCount === 0): ?>
                            <div class="notif-empty">لا يوجد إشعارات</div>
                        <?php else: ?>
                            <?php foreach($notifs as $n): ?>
                                <div class="notif-item" data-id="<?= (int)$n['id'] ?>">
                                    <div>
                                        <div class="notif-msg"><?= htmlspecialchars($n['message']) ?></div>
                                        <div class="notif-time"><?= htmlspecialchars($n['created_at']) ?></div>
                                    </div>
                                    <button class="btn small outline notif-ok" type="button">موافق</button>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <button class="icon-btn" id="themeToggle" title="تغيير الوضع" type="button">
                    <i class="fa-solid fa-sun"></i>
                </button>

                <a href="logout.php" class="btn outline">خروج</a>
            </div>
        </header>

        <!-- ===== Page ===== -->
        <section class="page">

            <section class="hero hero-compact">
                <h1>كل المواد</h1>
                <p>اختار المادة… ولو مشترك هتدخلها مباشرة</p>
            </section>

            <!-- ✅ bar تنبيه أعلى الصفحة -->
            <?php if(!empty($pageAlertText)): ?>
                <div class="page-alert" id="pageAlert">
                    <div class="left">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span><?= htmlspecialchars($pageAlertText) ?></span>
                    </div>
                    <button class="btn outline okbtn" id="pageAlertOk" type="button">موافق</button>
                </div>
            <?php endif; ?>

            <section class="subjects">
                <div class="grid">
                    <?php if(count($subjects) > 0): ?>
                        <?php foreach($subjects as $sub): ?>
                            <div class="card">
                                <h3><?= htmlspecialchars($sub['subject_name']) ?></h3>
                                <p class="muted">المدرس: <?= htmlspecialchars($sub['teacher_name'] ?? 'غير محدد') ?></p>

                                <?php if((int)$sub['is_subscribed'] === 1): ?>
                                    <span class="badge ok badge-spaced">
                                        <i class="fa-solid fa-circle-check"></i> مشترك
                                    </span>

                                    <a href="subject_details.php?id=<?= (int)$sub['id'] ?>" class="btn primary small">
                                        دخول المادة <i class="fa-solid fa-arrow-left"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="badge pro badge-spaced">
                                        <i class="fa-solid fa-lock"></i> غير مشترك
                                    </span>

                                    <a href="subscriptions.php?subject_id=<?= (int)$sub['id'] ?>" class="btn outline small">
                                        اشترك الآن <i class="fa-solid fa-unlock-keyhole"></i>
                                    </a>
                                <?php endif; ?>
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

<script>
/* Sidebar toggle */
document.getElementById('sidebarToggle')
?.addEventListener('click', () => document.body.classList.toggle('sidebar-collapsed'));

/* Theme toggle: Dark default, Light optional */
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

/* Notifications UI */
const notifBtn  = document.getElementById('notifBtn');
const notifMenu = document.getElementById('notifMenu');

notifBtn?.addEventListener('click', () => {
  notifMenu.style.display = (notifMenu.style.display === 'block') ? 'none' : 'block';
});

document.addEventListener('click', (e) => {
  if (!e.target.closest('.notif-wrap')) notifMenu.style.display = 'none';
});

/* Mark read */
document.querySelectorAll('.notif-ok').forEach(btn => {
  btn.addEventListener('click', async () => {
    const item = btn.closest('.notif-item');
    const id = item.getAttribute('data-id');
    item.remove();

    try{
      await fetch('mark_notification_read.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'id=' + encodeURIComponent(id)
      });
    }catch(e){}

    if (document.querySelectorAll('.notif-item').length === 0) {
      notifMenu.innerHTML =
        '<div class="notif-head">الإشعارات</div><div class="notif-empty">لا يوجد إشعارات</div>';
    }
  });
});

/* Page alert dismiss for the day */
const pageAlert   = document.getElementById('pageAlert');
const pageAlertOk = document.getElementById('pageAlertOk');

if (pageAlert && pageAlertOk) {
  const key = 'dismiss_page_alert_' + <?= (int)$userId ?> + '_' + new Date().toISOString().slice(0,10);

  if (localStorage.getItem(key) === '1') pageAlert.style.display = 'none';

  pageAlertOk.addEventListener('click', () => {
    pageAlert.style.display = 'none';
    localStorage.setItem(key, '1');
  });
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
<script>
  if (window.matchMedia('(max-width: 900px)').matches) {
    document.body.classList.add('sidebar-collapsed');
  }
</script>

</body>
</html>
