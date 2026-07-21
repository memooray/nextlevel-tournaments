<?php
session_start();
require_once 'config.php';

// حماية الصفحة: فقط الأدمن يدخل
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$message = "";

if (isset($_POST['add_tournament'])) {
    $tournament_name  = trim($_POST['title']);
    $game_type        = trim($_POST['game_name']);
    $description      = trim($_POST['prize_pool']); // الجوائز والوصف
    $max_participants = intval($_POST['max_teams']);
    $start_date       = $_POST['start_date'];
    
    // إعدادات رفع الصورة
    $image_name = 'default_tournament.png'; // الصورة الافتراضية
    if (isset($_FILES['tournament_image']) && $_FILES['tournament_image']['error'] == 0) {
        $allowed  = ['jpg', 'jpeg', 'png', 'webp'];
        $filename = $_FILES['tournament_image']['name'];
        $ext      = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            // إنشاء اسم فريد للصورة لمنع التكرار
            $image_name = 'tour_' . time() . '.' . $ext;
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            move_uploaded_file($_FILES['tournament_image']['tmp_name'], 'uploads/' . $image_name);
            $image_name = 'uploads/' . $image_name; // حفظ المسار بالكامل
        } else {
            $message = "❌ صيغة الصورة غير مدعومة! مسموح فقط بـ PNG, JPG, WEBP.";
        }
    }

    if (empty($message)) {
        // تم تعديل أسماء الأعمدة لتطابق قاعدة البيانات (tournament_name, game_type, description, max_participants)
        $stmt = $conn->prepare("INSERT INTO tournaments (tournament_name, game_type, description, max_participants, image_url) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssis", $tournament_name, $game_type, $description, $max_participants, $image_name);
        
        if ($stmt->execute()) {
            $message = "✅ تم إضافة البطولة بنجاح ونشرها بالموقع!";
        } else {
            $message = "❌ حدث خطأ أثناء إضافة البطولة بقاعدة البيانات: " . $conn->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إضافة بطولة جديدة | Next Level</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;950&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { background: #050505; color: #fff; padding: 30px 5%; }
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; border-bottom: 1px solid #1c1c1c; padding-bottom: 15px; }
        .logo { font-size: 24px; font-weight: 950; text-decoration: none; color: #fff; }
        .logo span { color: #ff4655; }
        .back-btn { background: #1c1c1c; color: #fff; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-weight: bold; border: 1px solid #333; transition: 0.3s;}
        .back-btn:hover { border-color: #ff4655; background: rgba(255, 70, 85, 0.1); color: #ff4655; }
        
        .form-container { background: #0c0c0c; border: 1px solid #1c1c1c; padding: 40px; border-radius: 16px; max-width: 600px; margin: 0 auto; }
        h2 { margin-bottom: 25px; font-size: 22px; text-align: center; color: #fff; }
        h2 span { color: #ff4655; }
        
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-size: 14px; color: #aaa; font-weight: 600; }
        input, select { width: 100%; padding: 12px; background: #141414; border: 1px solid #222; border-radius: 8px; color: #fff; font-size: 15px; outline: none; transition: 0.3s; }
        input:focus, select:focus { border-color: #ff4655; }
        
        .btn-submit { width: 100%; padding: 14px; background: #ff4655; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.3s; margin-top: 10px; }
        .btn-submit:hover { background: #b91c1c; }
        
        .msg { padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; font-weight: bold; }
        .msg-success { background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid #10b981; }
        .msg-error { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid #ef4444; }
    </style>
</head>
<body>

    <header>
        <div class="logo">إدارة <span>البطولات 🏆</span></div>
        <a href="admin.php" class="back-btn">العودة للوحة التحكم 🛡️</a>
    </header>

    <div class="form-container">
        <h2>إنشاء <span>بطولة جديدة</span></h2>
        
        <?php if (!empty($message)): ?>
            <div class="msg <?php echo (strpos($message, '✅') !== false) ? 'msg-success' : 'msg-error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-group">
                <label>اسم البطولة (مثال: بطولة رمضان الكبرى):</label>
                <input type="text" name="title" required placeholder="أدخل اسم البطولة">
            </div>
            
            <div class="form-group">
                <label>اللعبة:</label>
                <select name="game_name" required>
                    <option value="PUBG Mobile">PUBG Mobile</option>
                    <option value="Valorant">Valorant</option>
                    <option value="Mobile Legends">Mobile Legends</option>
                    <option value="Free Fire">Free Fire</option>
                    <option value="FIFA / FC">FIFA / FC</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>الجوائز والوصف (Prize Pool):</label>
                <input type="text" name="prize_pool" required placeholder="مثال: 500$ أو 100,000 شدة">
            </div>
            
            <div class="form-group">
                <label>العدد الأقصى للفرق/اللاعبين:</label>
                <input type="number" name="max_teams" required placeholder="مثال: 32">
            </div>
            
            <div class="form-group">
                <label>تاريخ ووقت انطلاق البطولة:</label>
                <input type="datetime-local" name="start_date" required>
            </div>
            
            <div class="form-group">
                <label>صورة غلاف البطولة (اختر صورة مميزة):</label>
                <input type="file" name="tournament_image" accept="image/*">
            </div>
            
            <button type="submit" name="add_tournament" class="btn-submit">🚀 نشر البطولة الآن</button>
        </form>
    </div>

</body>
</html>