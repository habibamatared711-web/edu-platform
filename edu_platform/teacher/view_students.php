<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';

/* حماية: مدرس فقط */
if (($_SESSION['role'] ?? '') !== 'teacher') {
    die("دخول غير مصرح");
}

$teacherId = (int)($_SESSION['user_id'] ?? 0);
$subjectId = (int)($_GET['id'] ?? 0);

if ($subjectId <= 0) {
    header("Location: teacherindex.php");
    exit;
}

/* تأكد إن المادة تخص المدرس */
$subStmt = $conn->prepare("SELECT id, subject_name FROM subjects WHERE id = ? AND teacher_id = ? LIMIT 1");
$subStmt->execute([$subjectId, $teacherId]);
$subject = $subStmt->fetch(PDO::FETCH_ASSOC);

if (!$subject) {
    die("خطأ: لا تملك صلاحية الوصول لهذه المادة.");
}

/* جلب الطلاب المشتركين (Active) */
$stmt = $conn->prepare("
    SELECT
        u.id,
        u.full_name,
        u.email,
        u.phone,
        sub.created_at
    FROM subscriptions sub
    INNER JOIN users u ON u.id = sub.user_id
    WHERE sub.subject_id = ?
      AND sub.status = 'active'
      AND u.role = 'student'
    ORDER BY u.full_name ASC
");
$stmt->execute([$subjectId]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = count($students);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>طلاب المادة | <?= htmlspecialchars($subject['subject_name']) ?></title>

    <link rel="stylesheet" href="../assets/css/edu-theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
      /* جدول بسيط لو مش موجود في css */
      .table-wrap{ overflow:auto; border-radius:16px; border:1px solid rgba(148,163,184,.35); }
      .edu-table{ width:100%; border-collapse:collapse; background: rgba(255,255,255,.75); }
      .edu-table th, .edu-table td{ padding:14px 12px; border-bottom:1px solid rgba(148,163,184,.25); text-align:right; white-space:nowrap; }
      .edu-table thead th{ background: rgba(15,23,42,.08); font-weight:800; }
      .muted{ color:#64748b; }
      .toolbar{
        display:flex; gap:12px; align-items:center; justify-content:space-between;
        flex-wrap:wrap; margin: 14px 0;
      }
      .search-box{ display:flex; gap:10px; align-items:center; }
      .search-box input{
        width:min(360px, 82vw);
        padding:12px 12px;
        border-radius: 14px;
        border: 1px solid rgba(148,163,184,.35);
        background: rgba(255,255,255,.9);
        outline: none;
      }
      .search-box input:focus{
        border-color: rgba(99,102,241,.55);
        box-shadow: 0 0 0 4px rgba(99,102,241,.12);
      }
      .pill{
        display:inline-flex; gap:10px; align-items:center;
        padding:10px 14px; border-radius: 999px;
        border: 1px solid rgba(148,163,184,.35);
        background: rgba(255,255,255,.55);
        font-weight:700;
      }
    </style>
</head>

<body class="light-surface" id="appBody">

<div class="app">
    <?php include '../sidebar.php'; ?>
    <div class="sidebar-overlay"></div>

    <main class="content">

        <!-- Topbar -->
        <header class="topbar">
            <button class="icon-btn" id="sidebarToggle" aria-label="Toggle sidebar">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="topbar-title">
                <div class="t1">طلاب المادة</div>
                <div class="t2"><?= htmlspecialchars($subject['subject_name']) ?></div>
            </div>

            <div class="topbar-actions">
                <button class="icon-btn" id="themeToggle" title="تغيير الوضع">
                    <i class="fa-solid fa-moon"></i>
                </button>
                <a class="btn outline" href="teacherindex.php">رجوع</a>
            </div>
        </header>

        <section class="page">

            <section class="hero hero-compact">
                <h1>قائمة الطلاب</h1>
                <p>هنا هتشوف الطلاب المشتركين في المادة (Active فقط)</p>

                <div class="subject-actions">
                    <span class="badge pro">
                        <i class="fa-solid fa-users"></i>
                        إجمالي الطلاب: <?= (int)$total ?>
                    </span>
                </div>
            </section>

            <section class="subjects" style="padding-top: 10px;">
                <div class="toolbar">
                    <div class="pill">
                        <i class="fa-solid fa-book"></i>
                        <?= htmlspecialchars($subject['subject_name']) ?>
                    </div>

                    <div class="search-box">
                        <i class="fa-solid fa-magnifying-glass muted"></i>
                        <input id="searchInput" type="text" placeholder="ابحث بالاسم أو الإيميل..." />
                    </div>
                </div>

                <?php if ($total === 0): ?>
                    <div class="empty-state">لا يوجد طلاب مشتركين في هذه المادة حاليًا.</div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="edu-table" id="studentsTable">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>اسم الطالب</th>
                                    <th>الإيميل</th>
                                    <th>رقم الهاتف</th>
                                    <th>تاريخ الاشتراك</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($students as $i => $st): ?>
                                    <tr>
                                        <td class="muted"><?= $i + 1 ?></td>
                                        <td><b><?= htmlspecialchars($st['full_name'] ?? '') ?></b></td>
                                        <td><?= htmlspecialchars($st['email'] ?? '') ?></td>
                                        <td class="muted"><?= htmlspecialchars($st['phone'] ?? '—') ?></td>
                                        <td class="muted"><?= htmlspecialchars($st['created_at'] ?? '') ?></td>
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
/* Sidebar toggle */
document.getElementById('sidebarToggle')
?.addEventListener('click', () => document.body.classList.toggle('sidebar-collapsed'));

/* Theme toggle */
const body = document.getElementById('appBody');
const toggleBtn = document.getElementById('themeToggle');
const icon = toggleBtn.querySelector('i');

const savedTheme = localStorage.getItem('theme');
if (savedTheme === 'dark') {
  body.classList.remove('light-surface');
  icon.classList.replace('fa-moon', 'fa-sun');
}

toggleBtn.addEventListener('click', () => {
  body.classList.toggle('light-surface');
  const isDark = !body.classList.contains('light-surface');
  localStorage.setItem('theme', isDark ? 'dark' : 'light');
  icon.classList.toggle('fa-moon');
  icon.classList.toggle('fa-sun');
});

/* Search filter */
const input = document.getElementById('searchInput');
const table = document.getElementById('studentsTable');
input?.addEventListener('input', () => {
  const q = input.value.trim().toLowerCase();
  const rows = table.querySelectorAll('tbody tr');
  rows.forEach(r => {
    const txt = r.innerText.toLowerCase();
    r.style.display = txt.includes(q) ? '' : 'none';
  });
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
