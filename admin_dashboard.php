<?php
session_start();
require_once 'config.php';

// حماية قوية: إذا ما مسجل دخول، أو مسجل بس مو أدمن، ينطرد للرئيسية!
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// 📊 جلب إحصائيات سريعة من الداتابيز
$total_users_query = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'");
$total_users = $total_users_query->fetch_assoc()['count'];

// هنا تكدرين تبدلين اسم جدول البطولات حسب ما مسميته عندج (مثلاً tournaments)
$total_tournaments = 0;
$table_check = $conn->query("SHOW TABLES LIKE 'tournaments'");
if($table_check->num_rows > 0) {
    $total_tournaments_query = $conn->query("SELECT COUNT(*) as count FROM tournaments");
    $total_tournaments = $total_tournaments_query->fetch_assoc()['count'];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة تحكم الإدارة | Next Level</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;950&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { background: #050505; color: #fff; padding: 30px 5%; }
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; border-bottom: 1px solid #1c1c1c; padding-bottom: 15px; }
        .logo { font-size: 24px; font-weight: 950; text-decoration: none; color: #fff; }
        .logo span { color: #ff4655; }
        .back-btn { background: #1c1c1c; color: #fff; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-weight: bold; border: 1px solid #333; transition: 0.3s;}
        .back-btn:hover { border-color: #ff4655; background: rgba(255, 70, 85, 0.1); color: #ff4655; }
        
        .welcome-box { background: #0c0c0c; border: 1px solid #1c1c1c; padding: 30px; border-radius: 12px; margin-bottom: 30px;}
        .welcome-box h1 span { color: #ff4655; }
        
        /* الإحصائيات */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .stat-card { background: #0c0c0c; border: 1px solid #1c1c1c; padding: 25px; border-radius: 12px; text-align: center; }
        .stat-card h3 { color: #888; font-size: 16px; margin-bottom: 10px; }
        .stat-card p { color: #ff4655; font-size: 32px; font-weight: bold; }

        /* أزرار التحكم والعمليات */
        .actions-section { background: #0c0c0c; border: 1px solid #1c1c1c; padding: 30px; border-radius: 12px; }
        .actions-section h2 { margin-bottom: 20px; font-size: 20px; border-right: 4px solid #ff4655; padding-right: 10px; }
        .btn-group { display: flex; flex-wrap: wrap; gap: 15px; }
        .action-btn { background: #141414; border: 1px solid #222; color: #fff; padding: 15px 25px; border-radius: 8px; text-decoration: none; font-weight: bold; transition: 0.3s; display: flex; align-items: center; gap: 10px; }
        .action-btn:hover { border-color: #ff4655; background: #ff4655; color: #fff; transform: translateY(-3px); }
    </style>
</head>
<body>

    <header>
        <div class="logo">Next <span>Level Panel 🛡️</span></div>
        <a href="index.php" class="back-btn">العودة للموقع 🌐</a>
    </header>

    <div class="welcome-box">
        <h1>👋 أهلاً بك يا <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span></h1>
        <p style="color: #666; margin-top: 5px;">لديك كامل الصلاحيات لإدارة نظام البطولات واللاعبين.</p>
    </div>

    <!-- قسم الإحصائيات الحقيقية -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>إجمالي اللاعبين المسجلين</h3>
            <p><?php echo $total_users; ?> 👥</p>
        </div>
        <div class="stat-card">
            <h3>عدد البطولات الحالية</h3>
            <p><?php echo $total_tournaments; ?> 🏆</p>
        </div>
        <div class="stat-card">
            <h3>طلبات الانضمام المعلقة</h3>
            <p>0 📩</p> <!-- سنربطها لاحقاً بجدول الطلبات -->
        </div>
    </div>

    <!-- قسم أدوات الإدارة -->
    <div class="actions-section">
        <h2>🛠️ أدوات التحكم السريعة</h2>
        <br>
        <div class="btn-group">
            <a href="add_tournament.php" class="action-btn">➕ إضافة بطولة جديدة</a>
            <a href="manage_tournaments.php" class="action-btn">📝 تعديل وحذف البطولات</a>
            <a href="view_requests.php" class="action-btn">📩 قبول / رفض طلبات اللاعبين</a>
            <a href="manage_users.php" class="action-btn">👥 إدارة المستخدمين وحظرهم</a>
        </div>
    </div>

</body>
</html>