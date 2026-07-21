<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "nextlevel_db"; // عدلي الاسم إذا كان مختلف عندك

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("❌ فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>