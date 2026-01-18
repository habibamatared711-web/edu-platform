<?php
require_once __DIR__ . '/../includes/auth_check.php';
include '../includes/db.php';
if (isset($_POST['add'])) {
    $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'teacher')");
    $stmt->execute([$_POST['name'], $_POST['email'], $_POST['pass']]);
    echo "تم إضافة المدرس بنجاح!";
}
?>
<form method="POST" class="p-5">
    <input type="text" name="name" placeholder="اسم المدرس" class="form-control mb-2">
    <input type="email" name="email" placeholder="ايميل المدرس" class="form-control mb-2">
    <input type="password" name="pass" placeholder="باسورد" class="form-control mb-2">
    <button name="add" class="btn btn-dark">إضافة مدرس</button>
</form>