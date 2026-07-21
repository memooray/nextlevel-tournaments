<?php
session_start();
require_once 'config.php';

// 🛡️ حماية الصفحة: فقط الأدمن يدخل
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$message = "";

// 🚫 كود الحظر أو إلغاء الحظر
if (isset($_GET['action']) && isset($_GET['user_id'])) {
    $target_user_id = intval($_GET['user_id']);
    $action = $_GET['action'];

    // حماية: منع الأدمن من حظر نفسه!
    if ($target_user_id === $_SESSION['user_id']) {
        $message = "❌ لا يمكنك حظر حسابك الشخصي!";
    } else {
        $new_status = ($action === 'ban') ? 'banned' : 'active';
        
        $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $target_user_id);
        
        if ($stmt->execute()) {
            $msg_type = ($new_status === 'banned') ? 'banned_success' : 'unbanned_success';
            header("Location: manage_users.php?msg=" . $msg_type);
            exit();
        } else {
            $message = "❌ حدث خطأ أثناء تحديث حالة المستخدم.";
        }
        $stmt->close();
    }
}

// جلب جميع المستخدمين من الداتابيز
$users_query = $conn->query("SELECT * FROM users ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إدارة المستخدمين | Next Level</title>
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
        
        .user-avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; background: #222; }
        
        /* شارات الحالة والرتبة */
        .badge { padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: bold; display: inline-block; }
        .badge-admin { background: rgba(255, 70, 85, 0.1); color: #ff4655; }
        .badge-user { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .badge-active { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .badge-banned { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        
        /* أزرار التحكم */
        .btn-action { padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: bold; transition: 0.3s; display: inline-block; }
        .btn-ban { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid #ef4444; }
        .btn-ban:hover { background: #ef4444; color: #fff; }
        .btn-unban { background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid #10b981; }
        .btn-unban:hover { background: #10b981; color: #fff; }
        .disabled-link { opacity: 0.3; cursor: not-allowed; pointer-events: none; }
        
        .msg { padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; font-weight: bold; }
        .msg-success { background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid #10b981; }
        .msg-error { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid #ef4444; }
    </style>
</head>
<body>

    <header>
        <div class="logo">إدارة <span>المستخدمين 👥</span></div>
        <a href="admin_dashboard.php" class="back-btn">العودة للوحة التحكم 🛡️</a>
    </header>

    <div class="table-container">
        <h2>كل الأعضاء <span>المسجلين</span></h2>
        <br>

        <!-- عرض الرسائل التنبيهية -->
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'banned_success'): ?>
            <div class="msg msg-error">🔒 تم حظر المستخدم بنجاح. لن يتمكن من دخول الموقع.</div>
        <?php json_encode($_GET); endif; ?>
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'unbanned_success'): ?>
            <div class="msg msg-success">🔓 تم إلغاء الحظر عن المستخدم واستعادة حسابه.</div>
        <?php endif; ?>
        <?php if (!empty($message)): ?>
            <div class="msg msg-error"><?php echo $message; ?></div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>الصورة</th>
                    <th>الاسم الكامل</th>
                    <th>البريد الإلكتروني</th>
                    <th>رقم الهاتف</th>
                    <th>الرتبة</th>
                    <th>الحالة</th>
                    <th>الإجراء</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users_query->num_rows > 0): ?>
                    <?php while($user = $users_query->fetch_assoc()): ?>
                        <tr>
                            <td><img src="<?php echo htmlspecialchars($user['profile_picture'] ?? 'default_avatar.png'); ?>" class="user-avatar" alt="Avatar"></td>
                            <td><b><?php echo htmlspecialchars($user['full_name']); ?></b></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['phone'] ?: 'غير متوفر'); ?></td>
                            <td>
                                <span class="badge <?php echo ($user['role'] === 'admin') ? 'badge-admin' : 'badge-user'; ?>">
                                    <?php echo ($user['role'] === 'admin') ? '🛡️ أدمن' : '🎮 لاعب'; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?php echo ($user['status'] === 'banned') ? 'badge-banned' : 'badge-active'; ?>">
                                    <?php echo ($user['status'] === 'banned') ? '❌ محظور' : '✅ نشط'; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user['id'] === $_SESSION['user_id']): ?>
                                    <span class="btn-action disabled-link" style="color: #666;">حسابك الحالي</span>
                                <?php else: ?>
                                    <?php if ($user['status'] === 'banned'): ?>
                                        <a href="manage_users.php?action=unban&user_id=<?php echo $user['id']; ?>" class="btn-action btn-unban" onclick="return confirm('هل تريد إلغاء حظر هذا اللاعب؟')">🔓 إلغاء الحظر</a>
                                    <?php else: ?>
                                        <a href="manage_users.php?action=ban&user_id=<?php echo $user['id']; ?>" class="btn-action btn-ban" onclick="return confirm('هل أنت متأكد من حظر هذا اللاعب ومنعه من دخول الموقع؟')">🚫 حظر</a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: #666; padding: 30px 0;">لا يوجد مستخدمين مسجلين.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</body>
</html>