<?php
require_once 'config.php';

$search_result = null;
$phone_entered = "";

if (isset($_POST['search_status'])) {
    $phone_entered = trim($_POST['phone']);
    
    // جلب حالة الطلب مع اسم البطولة باستخدام رقم الهاتف
    $stmt = $conn->prepare("SELECT r.status, r.team_name, t.tournament_name 
                            FROM registrations r 
                            JOIN tournaments t ON r.tournament_id = t.id 
                            WHERE r.leader_phone = ? 
                            ORDER BY r.id DESC LIMIT 1");
    $stmt->bind_param("s", $phone_entered);
    $stmt->execute();
    $search_result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الاستعلام عن طلب الانضمام | Next Level</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;950&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body {
            background: radial-gradient(circle at center, #1a0202 0%, #050505 80%);
            color: #fff;
            padding: 40px 5%;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }
        .search-container {
            background: #121212;
            border: 1px solid #262626;
            padding: 30px;
            border-radius: 12px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            text-align: center;
            margin-top: 45px;
        }
        h2 span { color: #ff4655; text-shadow: 0 0 10px rgba(255, 70, 85, 0.4); }
        .form-group { margin: 20px 0; text-align: right; }
        label { display: block; margin-bottom: 8px; color: #a3a3a3; font-size: 14px; }
        input[type="text"] {
            width: 100%;
            padding: 12px;
            background: #1a1a1a;
            border: 1px solid #333;
            border-radius: 6px;
            color: #fff;
            font-size: 16px;
            text-align: center;
            outline: none;
            transition: 0.3s;
        }
        input[type="text"]:focus { border-color: #ff4655; box-shadow: 0 0 10px rgba(255, 70, 85, 0.2); }
        .btn-search {
            width: 100%;
            padding: 12px;
            background: #ff4655;
            color: white;
            border: none;
            font-weight: bold;
            font-size: 16px;
            border-radius: 6px;
            cursor: pointer;
            transition: 0.3s;
        }
        .btn-search:hover { background: #b91c1c; }
        
        /* كروت عرض النتيجة */
        .result-box { margin-top: 25px; padding: 20px; border-radius: 8px; text-align: center; font-weight: bold; }
        .status-pending { background: rgba(245, 158, 11, 0.15); color: #f59e0b; border: 1px solid #f59e0b; }
        .status-approved { background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid #10b981; }
        .status-rejected { background: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid #ef4444; }
    </style>
</head>
<body>

    <h2>استعلام عن حالة <span>الطلب</span></h2>
    <p style="color:#a3a3a3; margin-top:5px;">أدخل رقم الهاتف لمعرفة نتيجة مراجعة الإدارة لطلبك</p>

    <div class="search-container">
        <form method="POST" action="">
            <div class="form-group">
                <label>رقم الهاتف المـُسجل به:</label>
                <input type="text" name="phone" placeholder="مثال: 077XXXXXXXX" value="<?php echo htmlspecialchars($phone_entered); ?>" required>
            </div>
            <button type="submit" name="search_status" class="btn-search">فحص حالة الطلب 🔍</button>
        </form>

        <?php if (isset($_POST['search_status'])): ?>
            <?php if ($search_result): ?>
                <?php $status = strtolower($search_result['status']); ?>
                
                <?php if ($status === 'pending' || $status === ''): ?>
                    <div class="result-box status-pending">
                        <p style="font-size: 18px;">فريق: <?php echo htmlspecialchars($search_result['team_name']); ?></p>
                        <p style="margin-top: 10px;">⏳ طلبك قيد الانتظار والمراجعة حالياً لبطولة (<?php echo htmlspecialchars($search_result['tournament_name']); ?>).</p>
                    </div>
                <?php elseif ($status === 'approved' || $status === 'accepted'): ?>
                    <div class="result-box status-approved">
                        <p style="font-size: 18px;">فريق: <?php echo htmlspecialchars($search_result['team_name']); ?></p>
                        <p style="margin-top: 10px;">🎉 مبروك! تم قبول فريقك رسمياً في بطولة (<?php echo htmlspecialchars($search_result['tournament_name']); ?>). جهزوا نفسكم!</p>
                    </div>
                <?php else: ?>
                    <div class="result-box status-rejected">
                        <p style="font-size: 18px;">فريق: <?php echo htmlspecialchars($search_result['team_name']); ?></p>
                        <p style="margin-top: 10px;">❌ نعتذر منك، تم رفض طلب الانضمام لهذه البطولة. حظاً أوفر في البطولات القادمة.</p>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="result-box" style="background: #1f1f1f; color: #bbb; border: 1px solid #333;">
                    ❌ لم نجد أي طلب مسجل برقم الهاتف هذا! تأكد من الرقم المكتوب.
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

</body>
</html>