<?php
// استدعاء ملف الاتصال بقاعدة البيانات
require_once 'config.php';

// التحقق من وصول المعرف (ID) ونوع الإجراء عبر الرابط (GET)
if (isset($_GET['id']) && isset($_GET['action'])) {
    
    $id = intval($_GET['id']);
    $action = $_GET['action'];

    if ($action === 'approve') {
        // تحديث حالة الفريق إلى مقبول
        $stmt = $conn->prepare("UPDATE registrations SET status = 'approved' WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        header("Location: admin.php?msg=updated");
        exit();

    } elseif ($action === 'reject') {
        // تحديث حالة الفريق إلى مرفوض
        $stmt = $conn->prepare("UPDATE registrations SET status = 'rejected' WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        header("Location: admin.php?msg=updated");
        exit();

    } elseif ($action === 'delete') {
        // حذف طلب التسجيل نهائياً من قاعدة البيانات
        $stmt = $conn->prepare("DELETE FROM registrations WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        header("Location: admin.php?msg=deleted");
        exit();
    }
}

// إعادة توجيه افتراضية إلى لوحة التحكم إذا تمت محاولة الدخول بشكل خاطئ
header("Location: admin.php");
exit();
?>