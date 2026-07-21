<?php
session_start();
require_once 'config.php';

// 🛡️ حماية الصفحة: فقط الأدمن يدخل
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$message = "";

// 🗑️ كود حذف البطولة عند الضغط على زر الحذف
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    // جلب مسار الصورة لحذفها من المجلد أيضاً (لتوفير المساحة)
    $img_stmt = $conn->prepare("SELECT image_url FROM tournaments WHERE id = ?");
    $img_stmt->bind_param("i", $delete_id);
    $img_stmt->execute();
    $img_result = $img_stmt->get_result()->fetch_assoc();
    
    if ($img_result) {
        $image_path = $img_result['image_url'];
        if ($image_path !== 'default_tournament.png' && file_exists($image_path)) {
            unlink($image_path); // حذف الصورة من مجلد uploads
        }
    }
    $img_stmt->close();

    // حذف البطولة من الداتابيز
    $del_stmt = $conn->prepare("DELETE FROM tournaments WHERE id = ?");
    $del_stmt->bind_param("i", $delete_id);
    
    if ($del_stmt->execute()) {
        header("Location: manage_tournaments.php?msg=success");
        exit();
    } else {
        $message = "❌ حدث خطأ أثناء محاولة حذف البطولة.";
    }
    $del_stmt->close();
}

// جلب جميع البطولات الحالية لعرضها
$tournaments_query = $conn->query("SELECT * FROM tournaments ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إدارة وتعديل البطولات | Next Level</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;950&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { background: #050505; color: #fff; padding: 30px 5%; }
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; border-bottom: 1px solid #1c1c1c; padding-bottom: 15px; }
        .logo { font-size: 24px; font-weight: 950; text-decoration: none; color: #fff; }
        .logo span { color: #ff4655; }
        .back-btn { background: #1c1c1c; color: #fff; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-weight: bold; border: 1px solid #333; transition: 0.3s;}
        .back-btn:hover { border-color: #ff4655; background: rgba(255, 70, 85, 0.1); color: #ff4655; }
        
        .table-container { background: #0c0c0c; border: 1px solid #1c1c1c; padding: 30px; border-radius: 16px; overflow-x: auto; }
        h2 { margin-bottom: 25px; font-size: 22px; border-right: 4px solid #ff4655; padding-right: 10px;}
        
        table { width: 100%; border-collapse: collapse; text-align: right; margin-top: 10px; }
        th, td { padding: 15px; border-bottom: 1px solid #1c1c1c; }
        th { color: #888; font-weight: 600; font-size: 14px; background: #0f0f0f; }
        td { font-size: 15px; }
        
        .tour-img-thumb { width: 50px; height: 50px; border-radius: 6px; object-fit: cover; background: #222; }
        
        .btn-delete { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid #ef4444; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: bold; transition: 0.3s; }
        .btn-delete:hover { background: #ef4444; color: #fff; }
        
        .msg { padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; font-weight: bold; }
        .msg-success { background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid #10b981; }
        .msg-error { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid #ef4444; }
        .no-data { text-align: center; color: #666; padding: 40px 0; }
    </style>
</head>
<body>

    <header>
        <div class="logo">إدارة <span>البطولات 📝</span></div>
        <a href="admin_dashboard.php" class="back-btn">العودة للوحة التحكم 🛡️</a>
    </header>

    <div class="table-container">
        <h2>كل البطولات <span>الموجودة حالياً</span></h2>
        <br>

        <!-- عرض رسائل النجاح أو الفشل -->
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'success'): ?>
            <div class="msg msg-success">✅ تم حذف البطولة بنجاح من النظام!</div>
        <?php endif; ?>
        <?php if (!empty($message)): ?>
            <div class="msg msg-error"><?php echo $message; ?></div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>الغلاف</th>
                    <th>اسم البطولة</th>
                    <th>اللعبة</th>
                    <th>الجوائز</th>
                    <th>العدد الأقصى</th>
                    <th>تاريخ الانطلاق</th>
                    <th>التحكم</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($tournaments_query->num_rows > 0): ?>
                    <?php while($row = $tournaments_query->fetch_assoc()): ?>
                        <tr>
                            <td><img src="<?php echo htmlspecialchars($row['image_url']); ?>" class="tour-img-thumb" alt="Thumb"></td>
                            <td><b><?php echo htmlspecialchars($row['title']); ?></b></td>
                            <td><?php echo htmlspecialchars($row['game_name']); ?></td>
                            <td style="color: #ff4655; font-weight: bold;"><?php echo htmlspecialchars($row['prize_pool']); ?></td>
                            <td><?php echo $row['max_teams']; ?> فريق</td>
                            <td><?php echo date('Y-m-d g:i A', strtotime($row['start_date'])); ?></td>
                            <td>
                                <!-- زر الحذف يرسل الـ ID عبر رابط GET وتأكيد عبر جافاسكريبت لحماية الحذف بالخطأ -->
                                <a href="manage_tournaments.php?delete_id=<?php echo $row['id']; ?>" 
                                   class="btn-delete" 
                                   onclick="return confirm('هل أنتِ متأكدة من حذف هذه البطولة نهائياً؟');">🗑️ حذف</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="no-data">لا توجد أي بطولات مضافة في قاعدة البيانات حالياً.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</body>
</html>