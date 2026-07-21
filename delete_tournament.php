<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

require_once 'config.php';

if (isset($_GET['id'])) {
    $tournament_id = intval($_GET['id']);

    // 1. جلب اسم الصورة لحذفها من المجلد الفعلي
    $stmt = $conn->prepare("SELECT tournament_image FROM tournaments WHERE id = ?");
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $image_name = $row['tournament_image'];
        
        // مسح الصورة من فولدر uploads إذا كانت موجودة
        if (!empty($image_name) && file_exists("uploads/" . $image_name)) {
            unlink("uploads/" . $image_name);
        }
    }
    $stmt->close();

    // 2. حذف البطولة من قاعدة البيانات
    $delete_stmt = $conn->prepare("DELETE FROM tournaments WHERE id = ?");
    $delete_stmt->bind_param("i", $tournament_id);
    $delete_stmt->execute();
    $delete_stmt->close();
}

// العودة للوحة التحكم بعد الحذف
header("Location: admin.php?deleted=1");
exit();
?>