<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/db.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    die("عفواً، هذه الصفحة للمديرين فقط.");
}

/* ===== إضافة مادة ===== */
$msg = null;
$err = null;

if (isset($_POST['add_subject'])) {
    $subject_name = trim($_POST['subject_name'] ?? '');
    $teacher_id   = (int)($_POST['teacher_id'] ?? 0);
    $price        = (float)($_POST['price'] ?? 0);

    if ($subject_name === '' || $teacher_id <= 0 || $price <= 0) {
        $err = "من فضلك اكتب اسم المادة واختر المدرس وحدد السعر بشكل صحيح.";
    } else {
        // هات اسم المدرس من جدول users
        $t = $conn->prepare("SELECT full_name FROM users WHERE id = ? AND role = 'teacher' LIMIT 1");
        $t->execute([$teacher_id]);
        $teacher = $t->fetch(PDO::FETCH_ASSOC);

        if (!$teacher) {
            $err = "المدرس المختار غير صحيح.";
        } else {
            $teacher_name = $teacher['full_name'];

            $stmt = $conn->prepare("
                INSERT INTO subjects (subject_name, teacher_id, teacher_name, price)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$subject_name, $teacher_id, $teacher_name, $price]);

            $msg = "تم إضافة المادة بنجاح ✅";
        }
    }
}

/* ===== حذف مادة (تأكيد + باسورد الأدمن) ===== */
if (isset($_POST['delete_subject'])) {
    $subject_id = (int)($_POST['subject_id'] ?? 0);
    $admin_password = (string)($_POST['admin_password'] ?? '');

    if ($subject_id <= 0 || $admin_password === '') {
        $err = "من فضلك أدخل كلمة مرور الأدمن بشكل صحيح.";
    } else {
        try {
            $adminId = (int)($_SESSION['user_id'] ?? 0);

            // تأكيد إن الأدمن الحالي باسورده صح
            $st = $conn->prepare("SELECT password FROM users WHERE id = ? AND role = 'admin' LIMIT 1");
            $st->execute([$adminId]);
            $adminRow = $st->fetch(PDO::FETCH_ASSOC);

            if (!$adminRow || !password_verify($admin_password, $adminRow['password'])) {
                throw new Exception("كلمة مرور الأدمن غير صحيحة.");
            }

            $conn->beginTransaction();

            // احذف الحصص المرتبطة بالمادة
            $delLessons = $conn->prepare("DELETE FROM lessons WHERE subject_id = ?");
            $delLessons->execute([$subject_id]);

            // احذف الاشتراكات المرتبطة بالمادة
            $delSubs = $conn->prepare("DELETE FROM subscriptions WHERE subject_id = ?");
            $delSubs->execute([$subject_id]);

            // احذف الزيارات (لو جدول subject_visits موجود)
            try {
                $delVisits = $conn->prepare("DELETE FROM subject_visits WHERE subject_id = ?");
                $delVisits->execute([$subject_id]);
            } catch (Exception $e) {
                // تجاهل
            }

            // احذف المادة نفسها
            $delSubject = $conn->prepare("DELETE FROM subjects WHERE id = ? LIMIT 1");
            $delSubject->execute([$subject_id]);

            $conn->commit();
            $msg = "تم حذف المادة بنجاح ✅";
        } catch (Exception $e) {
            if ($conn->inTransaction()) $conn->rollBack();
            $err = "تعذر الحذف: " . $e->getMessage();
        }
    }
}

/* ===== المدرسين ===== */
$teachers = $conn->query("SELECT id, full_name, email FROM users WHERE role='teacher' ORDER BY full_name ASC")->fetchAll(PDO::FETCH_ASSOC);

/* ===== المواد ===== */
$subjects = $conn->query("
    SELECT s.*
    FROM subjects s
    ORDER BY s.id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>إضافة مادة | لوحة الأدمن</title>

    <link rel="stylesheet" href="../assets/css/edu-theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
      .form-grid{ display:grid; grid-template-columns: 1.2fr 1fr .7fr auto; gap:12px; }
      @media (max-width: 900px){ .form-grid{ grid-template-columns: 1fr; } }
      .input{
        width:100%;
        padding:12px 12px;
        border-radius:14px;
        border:1px solid rgba(148,163,184,.35);
        background: rgba(255,255,255,.85);
        outline:none;
      }
      .input:focus{
        border-color: rgba(99,102,241,.55);
        box-shadow: 0 0 0 4px rgba(99,102,241,.12);
      }
      .table-wrap{ overflow:auto; border-radius:16px; border:1px solid rgba(148,163,184,.35); }
      .edu-table{ width:100%; border-collapse:collapse; background: rgba(255,255,255,.75); }
      .edu-table th, .edu-table td{ padding:14px 12px; border-bottom:1px solid rgba(148,163,184,.25); text-align:right; white-space:nowrap; }
      .edu-table thead th{ background: rgba(15,23,42,.08); font-weight:800; }
      .hint{ color:#64748b; font-size: 13px; margin-top: 6px; }
      .alert{ padding:12px 14px; border-radius:14px; border:1px solid rgba(148,163,184,.35); background: rgba(255,255,255,.7); }
      .alert.ok{ border-color: rgba(34,197,94,.35); background: rgba(34,197,94,.08); }
      .alert.err{ border-color: rgba(239,68,68,.35); background: rgba(239,68,68,.08); }

      /* ===== Delete Modal + Danger Button ===== */
      .btn.danger{
        background: rgba(239,68,68,.92);
        border: 1px solid rgba(239,68,68,.35);
        color: #fff;
      }
      .btn.danger:hover{ filter: brightness(1.03); }

      .modal-backdrop{
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,.45);
        display: none;
        z-index: 9998;
      }
      .modal-backdrop.show{ display:block; }

      .modal{
        position: fixed;
        inset: 0;
        display: none;
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 16px;
      }
      .modal.show{ display:flex; }

      .modal-card{
        width: min(520px, 100%);
        border-radius: 18px;
        border: 1px solid rgba(148,163,184,.35);
        background: rgba(255,255,255,.92);
        backdrop-filter: blur(12px);
        box-shadow: 0 18px 60px rgba(0,0,0,.25);
        overflow: hidden;
      }
      .modal-head{
        display:flex;
        align-items:center;
        justify-content: space-between;
        padding: 14px 14px;
        border-bottom: 1px solid rgba(148,163,184,.25);
      }
      .modal-body{ padding: 14px; }
      .modal-actions{
        display:flex;
        gap: 10px;
        justify-content: flex-end;
        margin-top: 12px;
        flex-wrap: wrap;
      }
      @media (max-width: 480px){
        .modal-actions .btn{ width: 100%; }
      }
      /* ❌ إخفاء أي مودال قديم */
.popup,
.confirm,
.delete-popup,
.old-modal {
  display: none !important;
}

    </style>
</head>

<body class="light-surface" id="appBody">

<div class="app">
    <?php include '../sidebar.php'; ?>

    <main class="content">

        <!-- Topbar -->
        <header class="topbar">
            <button class="icon-btn" id="sidebarToggle" aria-label="Toggle sidebar">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="topbar-title">
                <div class="t1">لوحة الأدمن</div>
                <div class="t2">إضافة مادة وإدارة المواد</div>
            </div>

            <div class="topbar-actions">
                <button class="icon-btn" id="themeToggle" title="تغيير الوضع">
                    <i class="fa-solid fa-moon"></i>
                </button>
                <a class="btn outline" href="admin_dashboard.php">رجوع</a>
                <a class="btn outline" href="../logout.php">خروج</a>
            </div>
        </header>

        <section class="page">

            <section class="hero hero-compact">
                <h1>إدارة المواد</h1>
                <p>أضف مادة وحدد سعرها واختر المدرس بسهولة</p>
            </section>

            <section class="subjects" style="padding-top: 16px;">
                <?php if($msg): ?>
                    <div class="alert ok"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($msg) ?></div>
                <?php endif; ?>
                <?php if($err): ?>
                    <div class="alert err"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($err) ?></div>
                <?php endif; ?>

                <div class="card" style="margin-top:14px;">
                    <h3 style="margin-bottom:10px;">إضافة مادة جديدة</h3>

                    <form method="POST" class="form-grid">
                        <input class="input" type="text" name="subject_name" placeholder="اسم المادة (مثال: فيزياء تالته ثانوي)" required>

                        <select class="input" name="teacher_id" required>
                            <option value="">اختر المدرس</option>
                            <?php foreach($teachers as $t): ?>
                                <option value="<?= (int)$t['id'] ?>">
                                    <?= htmlspecialchars($t['full_name']) ?> — <?= htmlspecialchars($t['email']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <input class="input" type="number" step="0.01" min="1" name="price" placeholder="السعر بالجنيه" required>

                        <button type="submit" name="add_subject" class="btn primary">
                            إضافة <i class="fa-solid fa-plus"></i>
                        </button>
                    </form>

                    <div class="hint">
                        * السعر هيتسجل زي ما تكتبه. * المدرس بيتسجل باسم + ID.
                    </div>
                </div>

                <div style="display:flex; gap:10px; flex-wrap:wrap; margin:16px 0;">
                    <a class="btn outline" href="manage_subscriptions.php"><i class="fa-solid fa-user-check"></i> تفعيل اشتراكات الطلاب</a>
                    <a class="btn outline" href="add_teacher.php"><i class="fa-solid fa-user-tie"></i> إضافة مدرس</a>
                </div>

                <h2 style="margin-top:10px;">المواد الحالية</h2>

                <div class="table-wrap">
                    <table class="edu-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>اسم المادة</th>
                                <th>المدرس</th>
                                <th>السعر</th>
                                <th>عمليات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($subjects) === 0): ?>
                                <tr><td colspan="5" class="muted" style="padding:18px;">لا توجد مواد بعد.</td></tr>
                            <?php else: ?>
                                <?php foreach($subjects as $i => $sub): ?>
                                    <tr>
                                        <td class="muted"><?= $i+1 ?></td>
                                        <td><b><?= htmlspecialchars($sub['subject_name']) ?></b></td>
                                        <td><?= htmlspecialchars($sub['teacher_name'] ?? 'غير محدد') ?></td>
                                        <td><?= htmlspecialchars($sub['price']) ?> ج.م</td>
                                        <td>
                                            <a class="btn small primary" href="add_lesson.php?id=<?= (int)$sub['id'] ?>">
                                                إضافة حصص <i class="fa-solid fa-video"></i>
                                            </a>

                                            <button
                                                type="button"
                                                class="btn small danger"
                                                data-open-delete
                                                data-subject-id="<?= (int)$sub['id'] ?>"
                                                data-subject-name="<?= htmlspecialchars($sub['subject_name'], ENT_QUOTES) ?>"
                                            >
                                                حذف <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- ✅ Delete Modal -->
                <div class="modal-backdrop" id="deleteBackdrop" aria-hidden="true"></div>

                <div class="modal" id="deleteModal" aria-hidden="true" role="dialog" aria-modal="true">
                    <div class="modal-card">
                        <div class="modal-head">
                            <h3 style="margin:0;">تأكيد حذف المادة</h3>
                            <button type="button" class="icon-btn" id="closeDeleteModal" aria-label="Close">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <div class="modal-body">
                            <p id="deleteText" style="margin:0 0 12px;">هل أنت متأكد أنك تريد حذف هذه المادة؟</p>

                            <form method="POST" id="deleteForm">
                                <input type="hidden" name="subject_id" id="deleteSubjectId" value="">

                                <label style="display:block; margin:0 0 6px;">أدخل كلمة مرور الأدمن للتأكيد</label>
                                <input class="input" type="password" name="admin_password" id="adminPassword" placeholder="كلمة مرور الأدمن" required>

                                <div class="modal-actions">
                                    <button type="button" class="btn outline" id="cancelDelete">إلغاء</button>
                                    <button type="submit" name="delete_subject" class="btn danger">
                                        حذف نهائي <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </section>

            <footer class="footer">© <?= date('Y') ?> Edu Platform</footer>
        </section>

    </main>
</div>

<script>
document.getElementById('sidebarToggle')
?.addEventListener('click', () => document.body.classList.toggle('sidebar-collapsed'));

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

// ===== Delete Subject Modal =====
const deleteModal = document.getElementById('deleteModal');
const deleteBackdrop = document.getElementById('deleteBackdrop');
const closeDeleteModalBtn = document.getElementById('closeDeleteModal');
const cancelDeleteBtn = document.getElementById('cancelDelete');
const deleteText = document.getElementById('deleteText');
const deleteSubjectId = document.getElementById('deleteSubjectId');
const adminPassword = document.getElementById('adminPassword');

function openDeleteModal(id, name){
  deleteSubjectId.value = id;
  deleteText.textContent = `هل أنت متأكد أنك تريد حذف مادة: "${name}" ؟ سيتم حذف الحصص والاشتراكات المرتبطة بها.`;
  deleteModal.classList.add('show');
  deleteBackdrop.classList.add('show');
  deleteModal.setAttribute('aria-hidden', 'false');
  deleteBackdrop.setAttribute('aria-hidden', 'false');
  setTimeout(() => adminPassword?.focus(), 50);
}

function closeDeleteModal(){
  deleteModal.classList.remove('show');
  deleteBackdrop.classList.remove('show');
  deleteModal.setAttribute('aria-hidden', 'true');
  deleteBackdrop.setAttribute('aria-hidden', 'true');
  if (adminPassword) adminPassword.value = '';
}

document.querySelectorAll('[data-open-delete]').forEach(btn => {
  btn.addEventListener('click', () => {
    const id = btn.getAttribute('data-subject-id');
    const name = btn.getAttribute('data-subject-name') || '';
    openDeleteModal(id, name);
  });
});

closeDeleteModalBtn?.addEventListener('click', closeDeleteModal);
cancelDeleteBtn?.addEventListener('click', closeDeleteModal);
deleteBackdrop?.addEventListener('click', closeDeleteModal);

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') closeDeleteModal();
});
</script>

</body>
</html>
