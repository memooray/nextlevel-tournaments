<?php
require_once 'config.php';

$t_id = isset($_GET['tournament_id']) ? intval($_GET['tournament_id']) : 0;

// جلب تفاصيل البطولة للتأكد من وجودها ومعرفة نظامها
$stmt = $conn->prepare("SELECT * FROM tournaments WHERE id = ?");
$stmt->bind_param("i", $t_id);
$stmt->execute();
$tournament = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$tournament) {
    die("<center style='color:white; padding-top:50px; font-family:Cairo;'><h2>عذراً، هذه البطولة غير متاحة للتسجيل حالياً ❌</h2></center>");
}

$message = "";
$message_type = "";

// معالجة إرسال الفورم من اللاعب
if (isset($_POST['submit_registration'])) {
    $team_name = trim($_POST['team_name']);
    $leader_name = trim($_POST['leader_name']);
    $leader_phone = trim($_POST['leader_phone']);
    $teammates = isset($_POST['teammates']) ? trim($_POST['teammates']) : "";

    $stmt = $conn->prepare("INSERT INTO registrations (tournament_id, team_name, leader_name, leader_phone, teammates, status) VALUES (?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("issss", $t_id, $team_name, $leader_name, $leader_phone, $teammates);
    
    if ($stmt->execute()) {
        $message = "🎉 تم استلام طلب تسجيلك بنجاح! انتظر موافقة الأدمن ورسالة الواتساب.";
        $message_type = "success";
    } else {
        $message = "❌ حدث خطأ، تأكد من البيانات وحاول مجدداً.";
        $message_type = "error";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استمارة التسجيل | <?php echo htmlspecialchars($tournament['tournament_name']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;950&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { background: #050505; color: #fff; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        
        .reg-box { background: #0d0d0d; border: 1px solid #222; padding: 30px; border-radius: 16px; width: 100%; max-width: 500px; box-shadow: 0 15px 35px rgba(0,0,0,0.6); }
        h2 { font-size: 22px; font-weight: 950; text-align: center; margin-bottom: 5px; }
        h2 span { color: #ff4655; }
        .subtitle { font-size: 13px; color: #888; text-align: center; margin-bottom: 25px; }
        
        .form-group { margin-bottom: 18px; }
        label { display: block; margin-bottom: 6px; font-size: 13px; color: #aaa; font-weight: bold; }
        input, textarea { width: 100%; padding: 12px; background: #141414; border: 1px solid #262626; border-radius: 8px; color: #fff; font-size: 14px; outline: none; }
        input:focus, textarea:focus { border-color: #ff4655; box-shadow: 0 0 10px rgba(255,70,85,0.1); }
        
        .btn-submit { width: 100%; padding: 14px; background: #ff4655; color: white; border: none; font-weight: bold; font-size: 16px; border-radius: 8px; cursor: pointer; transition: 0.3s; margin-top: 10px; }
        .btn-submit:hover { background: #b91c1c; }
        
        .alert { padding: 12px; border-radius: 8px; text-align: center; font-weight: bold; font-size: 14px; margin-bottom: 20px; }
        .alert-success { background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid #10b981; }
        .alert-error { background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid #ef4444; }
    </style>
</head>
<body>

    <div class="reg-box">
        <h2>التسجيل في <span><?php echo htmlspecialchars($tournament['tournament_name']); ?></span></h2>
        <div class="subtitle">املاً الحقول التالية للانضمام إلى المنافسة</div>

        <?php if(!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>
                    <?php echo ($tournament['tournament_type'] == 'ffa') ? 'اسم اللاعب المشترك (In-Game Name):' : 'اسم الفريق (Team Name):'; ?>
                </label>
                <input type="text" name="team_name" placeholder="اكتب الاسم هنا" required>
            </div>

            <div class="form-group">
                <label>اسم قائد الفريق / اللاعب الممثل:</label>
                <input type="text" name="leader_name" placeholder="الاسم الكامل" required>
            </div>

            <div class="form-group">
                <label>رقم الواتساب الخاص بك (مهم جداً للمواعيد):</label>
                <input type="text" name="leader_phone" placeholder="مثال: 9647700000000" required>
            </div>

            <!-- يظهر حقل الأعضاء فقط إذا كانت البطولة نظام فرق وليس فردي FFA -->
            <?php if ($tournament['tournament_type'] == 'team'): ?>
                <div class="form-group">
                    <label>أسماء أعضاء الفريق البدلاء والأساسيين (اكتب كل اسم في سطر):</label>
                    <textarea name="teammates" rows="4" placeholder="اللاعب 2&#10;اللاعب 3&#10;اللاعب 4"></textarea>
                </div>
            <?php endif; ?>

            <button type="submit" name="submit_registration" class="btn-submit">إرسال طلب الانضمام للبطولة 🔥</button>
        </form>
        
        <center style="margin-top: 20px;"><a href="tournament.php?id=<?php echo $t_id; ?>" style="color:#666; text-decoration:none; font-size:13px;">← العودة لصفحة تفاصيل البطولة</a></center>
    </div>

</body>
</html>