<?php
session_start();
require_once 'config.php';

// 1. حماية الصفحة: التأكد من أن الداخل هو الأدمن
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// 2. التأكد من إرسال رقم البطولة عبر الرابط
if (!isset($_GET['tournament_id']) || empty($_GET['tournament_id'])) {
    header("Location: admin.php");
    exit();
}

$tournament_id = intval($_GET['tournament_id']);
$current_file = basename($_SERVER['PHP_SELF']);

// 3. معالجة عمليات القبول والرفض فوراً عند الضغط (استخدمنا r_id لتفادي مشكلة المتصفح)
if (isset($_GET['action']) && isset($_GET['r_id'])) {
    $r_id = intval($_GET['r_id']);
    $action = $_GET['action'];
    $new_status = ($action === 'approve') ? 'approved' : 'rejected';
    
    // تحديث الحالة مباشرة بقاعدة البيانات
    $status_stmt = $conn->prepare("UPDATE registrations SET status = ? WHERE id = ?");
    if ($status_stmt) {
        $status_stmt->bind_param("si", $new_status, $r_id);
        $status_stmt->execute();
        $status_stmt->close();
    }
    
    // إعادة توجيه سريعة لتحديث الصفحة تلقائياً واختفاء الأزرار
    header("Location: " . $current_file . "?tournament_id=" . $tournament_id);
    exit();
}

// 4. جلب معلومات البطولة الحالية للعرض
$t_stmt = $conn->prepare("SELECT tournament_name, game_type FROM tournaments WHERE id = ?");
$t_stmt->bind_param("i", $tournament_id);
$t_stmt->execute();
$tournament = $t_stmt->get_result()->fetch_assoc();
$t_stmt->close();

if (!$tournament) {
    die("<h2 style='text-align:center; color:#ff4655; margin-top:50px; font-family:Cairo;'>عذراً، البطولة غير موجودة!</h2>");
}

// 5. جلب كافة طلبات التسجيل المرتبطة بهذه البطولة
$query = "SELECT * FROM registrations WHERE tournament_id = ? ORDER BY id DESC";
$r_stmt = $conn->prepare($query);
$r_stmt->bind_param("i", $tournament_id);
$r_stmt->execute();
$requests_result = $r_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة طلبات الانضمام | Next Level</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;950&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { background-color: #050505; color: #fff; padding: 40px 5%; }
        
        .header-box { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #ff4655; padding-bottom: 20px; margin-bottom: 30px; }
        .header-box h2 span { color: #ff4655; text-shadow: 0 0 10px rgba(255, 70, 85, 0.4); }
        
        .btn-back { padding: 8px 20px; background-color: #1a1a1a; color: #fff; text-decoration: none; border-radius: 6px; border: 1px solid #333; font-weight: bold; transition: 0.3s; }
        .btn-back:hover { background-color: #ff4655; border-color: #ff4655; }

        .requests-table { width: 100%; border-collapse: collapse; background-color: #121212; border-radius: 8px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.5); }
        .requests-table th, .requests-table td { padding: 15px 20px; text-align: right; border-bottom: 1px solid #262626; }
        .requests-table th { background-color: #1a1a1a; color: #ff4655; font-weight: 700; }
        .requests-table tr:hover { background-color: #161616; }

        .badge { padding: 5px 12px; border-radius: 4px; font-size: 13px; font-weight: bold; display: inline-block; }
        .badge-pending { background-color: rgba(245, 158, 11, 0.15); color: #f59e0b; border: 1px solid #f59e0b; }
        .badge-approved { background-color: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid #10b981; }
        .badge-rejected { background-color: rgba(239, 68, 68, 0.15); color: #ef4444; border: 1px solid #ef4444; }

        .action-btn { padding: 6px 14px; border-radius: 4px; text-decoration: none; font-size: 13px; font-weight: bold; margin-left: 5px; display: inline-block; transition: 0.2s; color: white; }
        .btn-approve { background-color: #10b981; }
        .btn-approve:hover { background-color: #059669; }
        .btn-reject { background-color: #ef4444; }
        .btn-reject:hover { background-color: #dc2626; }
        
        .empty-state { text-align: center; padding: 60px; color: #a3a3a3; background-color: #121212; border-radius: 8px; border: 1px dashed #262626; }
    </style>
</head>
<body>

    <div class="header-box">
        <div>
            <h2>طلبات انضمام بطولة: <span><?php echo htmlspecialchars($tournament['tournament_name']); ?></span></h2>
            <p style="color: #a3a3a3; margin-top: 5px;">نوع اللعبة: <?php echo htmlspecialchars($tournament['game_type']); ?></p>
        </div>
        <a href="admin.php" class="btn-back">← العودة للوحة التحكم</a>
    </div>

    <?php if ($requests_result->num_rows > 0): ?>
        <table class="requests-table">
            <thead>
                <tr>
                    <th>اسم الفريق</th>
                    <th>اسم كابتن الفريق</th>
                    <th>رقم الهاتف / الواتساب</th>
                    <th>حالة الطلب</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $requests_result->fetch_assoc()): ?>
                    <?php $current_status = strtolower($row['status']); ?>
                    <tr>
                        <td style="font-weight: bold; color: #fff;"><?php echo htmlspecialchars($row['team_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['leader_name']); ?></td>
                        <td style="color: #a3a3a3;"><?php echo htmlspecialchars($row['leader_phone']); ?></td>
                        <td>
                            <?php if ($current_status === 'pending' || $current_status === ''): ?>
                                <span class="badge badge-pending">قيد الانتظار ⏳</span>
                            <?php elseif ($current_status === 'approved' || $current_status === 'accepted'): ?>
                                <span class="badge badge-approved">تمت الموافقة ✓</span>
                            <?php else: ?>
                                <span class="badge badge-rejected">مرفوض ❌</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($current_status === 'pending' || $current_status === ''): ?>
                                <!-- تم تغيير الرمز السري هنا إلى r_id لكسر عناد المتصفح -->
                                <a href="<?php echo $current_file; ?>?tournament_id=<?php echo $tournament_id; ?>&action=approve&r_id=<?php echo $row['id']; ?>" class="action-btn btn-approve">موافقة ✅</a>
                                <a href="<?php echo $current_file; ?>?tournament_id=<?php echo $tournament_id; ?>&action=reject&r_id=<?php echo $row['id']; ?>" class="action-btn btn-reject">رفض ❌</a>
                            <?php else: ?>
                                <span style="color: #525252; font-size: 13px; font-weight: bold;">مكتمل</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-state">
            <h3>لا توجد أي طلبات تسجيل لهذه البطولة بعد!</h3>
        </div>
    <?php endif; ?>

</body>
</html>
<?php 
$r_stmt->close(); 
?>