<?php
require_once 'config.php';

// التأكد من إرسال رقم البطولة عبر الرابط
if (!isset($_GET['tournament_id']) || empty($_GET['tournament_id'])) {
    header("Location: index.php");
    exit();
}

$tournament_id = intval($_GET['tournament_id']);
$success_msg = "";
$error_msg = "";

// جلب معلومات البطولة المحددة لعرض اسمها للاعبين
$t_stmt = $conn->prepare("SELECT tournament_name, game_type FROM tournaments WHERE id = ?");
$t_stmt->bind_param("i", $tournament_id);
$t_stmt->execute();
$t_result = $t_stmt->get_result();

if ($t_result->num_rows === 0) {
    die("<h2 style='text-align:center; color:#ff4655; margin-top:50px; font-family:Cairo;'>عذراً، هذه البطولة غير موجودة في النظام!</h2>");
}

$tournament = $t_result->fetch_assoc();
$t_stmt->close();

// معالجة فورم تسجيل الفريق عند الضغط على زر الإرسال
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $team_name    = mysqli_real_escape_string($conn, $_POST['team_name']);
    $leader_name  = mysqli_real_escape_string($conn, $_POST['leader_name']);
    $leader_phone = mysqli_real_escape_string($conn, $_POST['leader_phone']);

    if (!empty($team_name) && !empty($leader_name) && !empty($leader_phone)) {
        // إدخال بيانات الفريق في جدول التسجيلات وحالته الافتراضية تكون معلقة (pending)
        $ins_stmt = $conn->prepare("INSERT INTO registrations (tournament_id, team_name, leader_name, leader_phone, status) VALUES (?, ?, ?, ?, 'pending')");
        $ins_stmt->bind_param("isss", $tournament_id, $team_name, $leader_name, $leader_phone);
        
        if ($ins_stmt->execute()) {
            $success_msg = "تم إرسال طلب تسجيل فريقك بنجاح! يرجى انتظار موافقة المسؤولين.";
        } else {
            $error_msg = "حدث خطأ أثناء التسجيل، يرجى المحاولة مرة أخرى.";
        }
        $ins_stmt->close();
    } else {
        $error_msg = "يرجى ملء جميع الحقول المطلوبة!";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل فريق جديد | Next Level</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;950&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body {
            background: radial-gradient(circle at center, #3a0505 0%, #050505 85%);
            color: #fff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 20px;
        }
        .register-container {
            background-color: #121212;
            border: 2px solid #262626;
            border-top: 4px solid #ff4655; /* خط النيون الأحمر */
            padding: 40px 30px;
            border-radius: 12px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.8), 0 0 20px rgba(255, 70, 85, 0.1);
        }
        .register-header { text-align: center; margin-bottom: 30px; }
        .register-header h2 { font-size: 24px; font-weight: 950; color: #fff; }
        .register-header h2 span { color: #ff4655; text-shadow: 0 0 10px rgba(255, 70, 85, 0.5); }
        .register-header p { color: #a3a3a3; font-size: 14px; margin-top: 8px; line-height: 1.6; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; color: #d4d4d4; font-size: 14px; margin-bottom: 8px; font-weight: 600; }
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            background-color: #1a1a1a;
            border: 1px solid #333;
            border-radius: 6px;
            color: white;
            font-size: 15px;
            outline: none;
            transition: 0.3s;
        }
        .form-group input:focus { border-color: #ff4655; box-shadow: 0 0 8px rgba(255, 70, 85, 0.3); background-color: #222; }
        
        .alert {
            padding: 12px;
            border-radius: 6px;
            font-size: 14px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: bold;
        }
        .alert-success { background-color: rgba(16, 185, 129, 0.15); border: 1px solid #10b981; color: #10b981; }
        .alert-error { background-color: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #ef4444; }
        
        .btn-submit {
            width: 100%;
            padding: 13px;
            background: linear-gradient(45deg, #b91c1c, #ff4655);
            border: none;
            color: white;
            font-size: 16px;
            font-weight: bold;
            border-radius: 6px;
            cursor: pointer;
            transition: 0.3s;
            box-shadow: 0 4px 15px rgba(255, 70, 85, 0.3);
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(255, 70, 85, 0.6); }
        
        .back-link { display: block; text-align: center; margin-top: 25px; color: #a3a3a3; text-decoration: none; font-size: 14px; transition: 0.3s; }
        .back-link:hover { color: #ff4655; }
    </style>
</head>
<body>

    <div class="register-container">
        <div class="register-header">
            <h2>تسجيل الفريق في <span>NEXT LEVEL</span></h2>
            <p>أنت تقوم بالتسجيل حالياً في: <br><strong style="color: #ff4655; font-size:16px;"><?php echo htmlspecialchars($tournament['tournament_name']); ?> (<?php echo htmlspecialchars($tournament['game_type']); ?>)</strong></p>
        </div>

        <!-- عرض رسائل النجاح أو الأخطاء إن وجدت -->
        <?php if(!empty($success_msg)): ?>
            <div class="alert alert-success">✓ <?php echo $success_msg; ?></div>
        <?php endif; ?>
        
        <?php if(!empty($error_msg)): ?>
            <div class="alert alert-error">❌ <?php echo $error_msg; ?></div>
        <?php endif; ?>

        <!-- فورم التسجيل الحقيقي لللاعبين -->
        <?php if(empty($success_msg)): ?>
            <form action="register_team.php?tournament_id=<?php echo $tournament_id; ?>" method="POST">
                <div class="form-group">
                    <label for="team_name">اسم الفريق الافتراضي (Team Name)</label>
                    <input type="text" id="team_name" name="team_name" placeholder="مثال: فريق الفرسان أو العراق الاسطوري" required autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="leader_name">اسم كابتن / قائد الفريق (Leader Name)</label>
                    <input type="text" id="leader_name" name="leader_name" placeholder="أدخل الاسم الكامل للقائد" required autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="leader_phone">رقم هاتف القائد أو معرف الواتساب (Phone / WhatsApp)</label>
                    <input type="text" id="leader_phone" name="leader_phone" placeholder="مثال: 077XXXXXXXX" required autocomplete="off">
                </div>

                <button type="submit" class="btn-submit">تأكيد إرسال طلب الانضمام 📝</button>
            </form>
        <?php endif; ?>

        <a href="index.php" class="back-link">← العودة للرئيسية وإلغاء التسجيل</a>
    </div>

</body>
</html>