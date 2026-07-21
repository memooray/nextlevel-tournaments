<?php
require_once 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // استقبال وتطهير مدخلات المستخدم لحماية قاعدة البيانات
    $tournament_id = intval($_POST['tournament_id']);
    $team_name     = mysqli_real_escape_string($conn, $_POST['team_name']);
    $leader_name   = mysqli_real_escape_string($conn, $_POST['leader_name']);
    $leader_phone  = mysqli_real_escape_string($conn, $_POST['leader_phone']);

    if (!empty($tournament_id) && !empty($team_name) && !empty($leader_name) && !empty($leader_phone)) {
        
        // تحضير استعلام الإدخال الآمن لجدول التسجيلات
        $stmt = $conn->prepare("INSERT INTO registrations (tournament_id, team_name, leader_name, leader_phone) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $tournament_id, $team_name, $leader_name, $leader_phone);
        
        if ($stmt->execute()) {
            // النجاح: العودة للرئيسية مع إرسال بارامتر النجاح لفتح رسالة الترحيب
            header("Location: index.php?registered=1");
            exit();
        } else {
            echo "حدث خطأ غير متوقع أثناء إرسال طلبك: " . $stmt->error;
        }
        
        $stmt->close();
    } else {
        echo "يرجى إكمال جميع الحقول المطلوبة بالكامل.";
    }
} else {
    header("Location: index.php");
    exit();
}

$conn->close();
?>