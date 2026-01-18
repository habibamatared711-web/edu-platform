<?php
session_start();
session_destroy(); // بيمسح بيانات الجلسة من المتصفح
header("Location: login.php");
exit();
?>