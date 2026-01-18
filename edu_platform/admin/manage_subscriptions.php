<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';

/* =========================================
   1) حماية: أدمن فقط
========================================= */
if (($_SESSION['role'] ?? '') !== 'admin') {
    die("غير مسموح لك بالدخول");
}

/* =========================================
   2) تفعيل اشتراك Pending -> Active لمدة 30 يوم
========================================= */
if (isset($_POST['activate'])) {
    $sub_id = (int)($_POST['sub_id'] ?? 0);

    if ($sub_id > 0) {
        $check = $conn->prepare("SELECT id FROM subscriptions WHERE id = ? AND status = 'pending' LIMIT 1");
        $check->execute([$sub_id]);
        $row = $check->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $stmt = $conn->prepare("
                UPDATE subscriptions
                SET status = 'active',
                    start_at = NOW(),
                    expire_at = DATE_ADD(NOW(), INTERVAL 30 DAY)
                WHERE id = ?
            ");
            $stmt->execute([$sub_id]);
        }

        header("Location: manage_subscriptions.php?ok=1");
        exit;
    }
}

/* =========================================
   3) رفض طلب
========================================= */
if (isset($_POST['reject'])) {
    $sub_id = (int)($_POST['sub_id'] ?? 0);

    if ($sub_id > 0) {
        $stmt = $conn->prepare("
            UPDATE subscriptions 
            SET status = 'rejected' 
            WHERE id = ? AND status = 'pending'
        ");
        $stmt->execute([$sub_id]);
        header("Location: manage_subscriptions.php?rej=1");
        exit;
    }
}

/* =========================================
   4) جلب الطلبة والمواد (للتفعيل اليدوي)
========================================= */
$students = $conn->query("
    SELECT id, full_name, email 
    FROM users 
    WHERE role = 'student' 
    ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$subjects = $conn->query("
    SELECT id, subject_name 
    FROM subjects 
    ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   5) طلبات الانتظار
========================================= */
$pending = $conn->query("
    SELECT 
        sub.id AS sub_id,
        u.full_name,
        u.email,
        s.subject_name
    FROM subscriptions sub
    JOIN users u ON sub.user_id = u.id
    JOIN subjects s ON sub.subject_id = s.id
    WHERE sub.status = 'pending'
    ORDER BY sub.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   6) عدد المشتركين Active في كل مادة
========================================= */
$counts = $conn->query("
    SELECT 
        s.id,
        s.subject_name,
        COUNT(sub.id) AS active_count
    FROM subjects s
    LEFT JOIN subscriptions sub
        ON sub.subject_id = s.id
        AND sub.status = 'active'
        AND (sub.expire_at IS NULL OR sub.expire_at > NOW())
    GROUP BY s.id, s.subject_name
    ORDER BY active_count DESC
")->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   7) إحصائيات الزيارات
========================================= */
$visitStats = $conn->query("
    SELECT 
        s.subject_name,
        COALESCE(v_today.cnt, 0) AS today_visits,
        COALESCE(v_7.cnt, 0) AS last_7_days,
        COALESCE(v_all.cnt, 0) AS total_visits
    FROM subjects s
    LEFT JOIN (
        SELECT subject_id, COUNT(*) cnt
        FROM subject_visits
        WHERE visit_date = CURDATE()
        GROUP BY subject_id
    ) v_today ON v_today.subject_id = s.id
    LEFT JOIN (
        SELECT subject_id, COUNT(*) cnt
        FROM subject_visits
        WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY subject_id
    ) v_7 ON v_7.subject_id = s.id
    LEFT JOIN (
        SELECT subject_id, COUNT(*) cnt
        FROM subject_visits
        GROUP BY subject_id
    ) v_all ON v_all.subject_id = s.id
    ORDER BY today_visits DESC, last_7_days DESC
")->fetchAll(PDO::FETCH_ASSOC);

$ok  = isset($_GET['ok']);
$rej = isset($_GET['rej']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إدارة الاشتراكات | Edu Platform</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- =========================================
         Styles
    ========================================= -->
    <link rel="stylesheet" href="../assets/css/edu-theme.css?v=11">
    <link rel="stylesheet" href="../assets/css/pages/admin.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<!-- ✅ مهم: من غير light-surface هنا -->
<body id="appBody" class="core-center sidebar-collapsed">

<div class="app">
<?php include '../sidebar.php'; ?>

<main class="content">

    <!-- =========================================
         Topbar
    ========================================= -->
    <header class="topbar">
        <button class="icon-btn" id="sidebarToggle" type="button">
            <i class="fa-solid fa-bars"></i>
        </button>

        <div class="topbar-title">
            <div class="t1">إدارة الاشتراكات</div>
            <div class="t2">طلبات التفعيل + إحصائيات المواد</div>
        </div>

        <div class="topbar-actions">
            <button class="icon-btn" id="themeToggle" type="button" aria-label="Toggle theme" title="تغيير الوضع">
                <i class="fa-solid fa-sun"></i>
            </button>
            <a href="admin_dashboard.php" class="btn outline">لوحة الأدمن</a>
        </div>
    </header>

    <section class="page">

        <?php if($ok): ?>
            <div class="alert ok">تم تفعيل المادة بنجاح (30 يوم)</div>
        <?php endif; ?>

        <?php if($rej): ?>
            <div class="alert">تم رفض الطلب.</div>
        <?php endif; ?>

        <!-- =========================================
             عدد المشتركين
        ========================================= -->
        <section class="subjects">
            <h2>عدد المشتركين في كل مادة</h2>
            <div class="grid">
                <?php foreach($counts as $c): ?>
                 <a class="card card-link" href="subject_students.php?subject_id=<?= (int)$c['id'] ?>">
            <h3><?= htmlspecialchars($c['subject_name']) ?></h3>
            <p class="muted">عدد المشتركين: <b><?= (int)$c['active_count'] ?></b></p>
            <span class="muted" style="display:inline-block;margin-top:8px;">
                اضغط لعرض الطلاب <i class="fa-solid fa-arrow-left"></i>
            </span>
            </a>

                <?php endforeach; ?>
            </div>
        </section>

        <!-- =========================================
             إحصائيات الزيارات
        ========================================= -->
        <section class="subjects">
            <h2>إحصائيات الزيارات</h2>

            <div class="table-wrap">
                <table class="edu-table">
                    <thead>
                    <tr>
                        <th>المادة</th>
                        <th>اليوم</th>
                        <th>آخر 7 أيام</th>
                        <th>الإجمالي</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach($visitStats as $v): ?>
                        <tr>
                            <td><?= htmlspecialchars($v['subject_name']) ?></td>
                            <td><b><?= (int)$v['today_visits'] ?></b></td>
                            <td><?= (int)$v['last_7_days'] ?></td>
                            <td><?= (int)$v['total_visits'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- =========================================
             تفعيل يدوي مباشر
        ========================================= -->
        <section class="subjects" style="padding-top: 10px;">
            <h2>تفعيل يدوي مباشر</h2>

            <div class="card">
                <form method="POST" class="edu-form" action="manual_activate.php">
                    <div class="form-grid">
                        <div>
                            <label>الطالب</label>
                            <select name="student_id" required>
                                <?php foreach($students as $st): ?>
                                    <option value="<?= (int)$st['id'] ?>">
                                        <?= htmlspecialchars($st['full_name']) ?> (<?= htmlspecialchars($st['email']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label>المادة</label>
                            <select name="subject_id" required>
                                <?php foreach($subjects as $sub): ?>
                                    <option value="<?= (int)$sub['id'] ?>">
                                        <?= htmlspecialchars($sub['subject_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn primary">
                                إنشاء طلب Pending <i class="fa-solid fa-bolt"></i>
                            </button>
                            <p class="muted" style="margin-top:8px;">
                                سيتم إنشاء طلب جديد (pending) ثم تفعيله من جدول الطلبات.
                            </p>
                        </div>
                    </div>
                </form>
            </div>
        </section>

        <!-- =========================================
             طلبات التفعيل
        ========================================= -->
        <section class="subjects">
            <h2>طلبات تفعيل جديدة (<?= count($pending) ?>)</h2>

            <?php if(count($pending)): ?>
                <div class="table-wrap">
                    <table class="edu-table">
                        <thead>
                        <tr>
                            <th>الطالب</th>
                            <th>البريد</th>
                            <th>المادة</th>
                            <th>الإجراء</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach($pending as $p): ?>
                            <tr>
                                <td><?= htmlspecialchars($p['full_name']) ?></td>
                                <td><?= htmlspecialchars($p['email']) ?></td>
                                <td><?= htmlspecialchars($p['subject_name']) ?></td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="sub_id" value="<?= (int)$p['sub_id'] ?>">
                                        <button name="activate" class="btn small primary">تفعيل</button>
                                    </form>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="sub_id" value="<?= (int)$p['sub_id'] ?>">
                                        <button name="reject" class="btn small outline">رفض</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">لا توجد طلبات جديدة</div>
            <?php endif; ?>
        </section>

        <footer class="footer">© <?= date('Y') ?> Edu Platform</footer>

    </section>
</main>
</div>

<!-- =========================================
     Scripts (Sidebar + Theme)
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
