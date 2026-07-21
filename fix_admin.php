<?php
// ملف إصلاح وتعيين باسورد الأدمن
require_once 'config.php';

$username = 'admin';
$password = 'nextlevel2026'; // الباسورد مالتج

// تشفير الباسورد بنظام الـ Bcrypt العالمي عن طريق الـ PHP نفسه
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// تنظيف الجدول القديم وإعادة إدخال الحساب بشكل سليم
$conn->query("TRUNCATE TABLE admins");

$stmt = $conn->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
$stmt->bind_param("ss", $username, $hashed_password);

if ($stmt->execute()) {
    echo "<div style='text-align:center; margin-top:50px; font-family:Cairo, sans-serif;'>";
    echo "<h2 style='color:#10b981;'>🔥 تم إصلاح وتفعيل حساب الأدمن بنجاح كاااامل!</h2>";
    echo "<p style='color:#6b7280;'>اليوزر نيم: <b>admin</b> | الباسورد: <b>nextlevel2026</b></p>";
    echo "<a href='login.php' style='display:inline-block; margin-top:20px; padding:10px 20px; background:#ff4655; color:white; text-decoration:none; border-radius:5px; font-weight:bold;'>توجه إلى صفحة تسجيل الدخول الآن ←</a>";
    echo "</div>";
} else {
    echo "حدث خطأ أثناء الإصلاح: " . $conn->error;
}
$stmt->close();
?>