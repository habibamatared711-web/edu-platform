<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';

/* =========================================
   Admin only
========================================= */
if (($_SESSION['role'] ?? '') !== 'admin') {
  die("غير مسموح لك بالدخول");
}

/* =========================================
   Subject id
========================================= */
$subjectId = (int)($_GET['subject_id'] ?? 0);
if ($subjectId <= 0) {
  header("Location: manage_subscriptions.php");
  exit;
}

/* =========================================
   Get subject info
========================================= */
$st = $conn->prepare("SELECT id, subject_name FROM subjects WHERE id=? LIMIT 1");
$st->execute([$subjectId]);
$subject = $st->fetch(PDO::FETCH_ASSOC);

if (!$subject) {
  header("Location: manage_subscriptions.php");
  exit;
}

/* =========================================
   Search
========================================= */
$q = trim($_GET['q'] ?? '');

/* =========================================
   Get active students in this subject
   - active + not expired
========================================= */
$sql = "
  SELECT
    u.id,
    u.full_name,
    u.email,
    u.phone,
    u.parent_phone,
    sub.start_at,
    sub.expire_at
  FROM subscriptions sub
  JOIN users u ON u.id = sub.user_id
  WHERE sub.subject_id = ?
    AND sub.status = 'active'
    AND (sub.expire_at IS NULL OR sub.expire_at > NOW())
";

$params = [$subjectId];

if ($q !== '') {
  $sql .= " AND (
      u.full_name LIKE ?
      OR u.email LIKE ?
      OR u.phone LIKE ?
      OR u.parent_phone LIKE ?
    )";
  $like = "%{$q}%";
  array_push($params, $like, $like, $like, $like);
}

$sql .= " ORDER BY sub.start_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = count($rows);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>قائمة الطلاب | <?= htmlspecialchars($subject['subject_name']) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <link rel="stylesheet" href="../assets/css/edu-theme.css?v=12">
  <link rel="stylesheet" href="../assets/css/pages/admin.css?v=1">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body id="appBody" class="core-center sidebar-collapsed">

<div class="app">
  <?php include '../sidebar.php'; ?>

  <main class="content">

    <!-- Topbar -->
    <header class="topbar">
      <button class="icon-btn" id="sidebarToggle" type="button">
        <i class="fa-solid fa-bars"></i>
      </button>

      <div class="topbar-title">
        <div class="t1">قائمة الطلاب</div>
        <div class="t2"><?= htmlspecialchars($subject['subject_name']) ?> (Active فقط)</div>
      </div>

      <div class="topbar-actions">
        <button class="icon-btn" id="themeToggle" type="button" title="تغيير الوضع">
          <i class="fa-solid fa-sun"></i>
        </button>
        <a href="manage_subscriptions.php" class="btn outline">رجوع</a>
      </div>
    </header>

    <section class="page">

      <!-- Header Card -->
      <section class="hero hero-compact">
        <div class="welcome-card">
          <h1 class="welcome-title"><?= htmlspecialchars($subject['subject_name']) ?></h1>
          <p class="welcome-msg">هنا هتشوف الطلبة المشتركين في المادة (Active فقط).</p>

          <div class="subject-actions" style="margin-top:12px;">
            <span class="badge ok"><i class="fa-solid fa-users"></i> إجمالي الطلاب: <?= (int)$total ?></span>
          </div>

          <!-- Search -->
          <form method="GET" class="edu-form" style="margin-top:14px;">
            <input type="hidden" name="subject_id" value="<?= (int)$subjectId ?>">
            <div class="form-grid" style="grid-template-columns: 1fr auto;">
              <div>
                <label>بحث بالاسم أو الإيميل أو الهاتف</label>
                <input name="q" value="<?= htmlspecialchars($q) ?>" placeholder="ابحث بالاسم أو الإيميل..." />
              </div>
              <div class="form-actions" style="align-items:end;">
                <button class="btn primary" type="submit">
                  بحث <i class="fa-solid fa-magnifying-glass"></i>
                </button>
              </div>
            </div>
          </form>
        </div>
      </section>

      <!-- Table -->
      <section class="subjects">
        <h2>الطلاب</h2>

        <?php if(!$rows): ?>
          <div class="empty-state">لا يوجد طلاب مطابقين للبحث.</div>
        <?php else: ?>
          <div class="table-wrap">
            <table class="edu-table">
              <thead>
              <tr>
                <th>#</th>
                <th>اسم الطالب</th>
                <th>الإيميل</th>
                <th>رقم الهاتف</th>
                <th>رقم ولي الأمر</th>
                <th>تاريخ الاشتراك</th>
                <th>ينتهي في</th>
              </tr>
              </thead>
              <tbody>
              <?php foreach($rows as $i => $r): ?>
                <tr>
                  <td><?= $i+1 ?></td>
                  <td><?= htmlspecialchars($r['full_name']) ?></td>
                  <td><?= htmlspecialchars($r['email']) ?></td>
                  <td><?= htmlspecialchars($r['phone'] ?? '-') ?></td>
                  <td><?= htmlspecialchars($r['parent_phone'] ?? '-') ?></td>
                  <td><?= htmlspecialchars($r['start_at'] ?? '-') ?></td>
                  <td><?= htmlspecialchars($r['expire_at'] ?? '-') ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <footer class="footer">© <?= date('Y') ?> Edu Platform</footer>
    </section>
  </main>
</div>

<script>
  // Sidebar toggle
  document.getElementById('sidebarToggle')?.addEventListener('click', () => {
    document.body.classList.toggle('sidebar-collapsed');
  });

  // Theme toggle
  const body = document.getElementById('appBody');
  const toggleBtn = document.getElementById('themeToggle');
  const icon = toggleBtn?.querySelector('i');
  const savedTheme = localStorage.getItem('theme') || 'dark';

  if (savedTheme === 'light') {
    body.classList.add('light-surface');
    icon?.classList.replace('fa-sun','fa-moon');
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
