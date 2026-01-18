<?php
// بيانات الاتصال بقاعدة البيانات
$host = "localhost";
$user = "root"; // المستخدم الافتراضي في XAMPP
$pass = "";     // كلمة المرور الافتراضية فارغة
$dbname = "edu_platform";

try {
    // إنشاء الاتصال باستخدام PDO (أكثر أماناً)
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    
    // ضبط وضع الأخطاء لإظهار التحذيرات أثناء البرمجة
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // سطر للتجربة فقط (سنحذفه لاحقاً)
    // echo "تم الاتصال بنجاح!"; 
} catch(PDOException $e) {
    die("فشل الاتصال بقاعدة البيانات: " . $e->getMessage());
}
?>