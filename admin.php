<?php
// إظهار الأخطاء للمساعدة في التتبع (تفيد أثناء التطوير)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// 🔒 حماية اللوحة: إذا لم تسجل دخول يحوله لصفحة اللوجن فوراً
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

require_once 'config.php';

// 📩 استقبال رسائل التنبيه عبر الجلسة (Session)
$message = "";
$message_type = "";
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    $message_type = $_SESSION['flash_message_type'];
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_message_type']);
}

// 🌐 دالة إرسال كليشة الواتساب التلقائية عبر UltraMsg
function sendWhatsAppNotification($phone, $participant_name, $tournament_name) {
    // تنظيف رقم الهاتف من المسافات والرموز
    $clean_phone = preg_replace('/[^0-9]/', '', $phone);

    $body_text = "أهلاً كابتن مبروك! 🔥\n\nتم قبول طلب انضمامك رسمياً للمشاركة في بطولة (*" . $tournament_name . "*) تحت اسم (*" . $participant_name . "*).\n\nجهزوا نفسكم للمواجهات القوية، وراح يتم التواصل وياكم بخصوص المواعيد والجدول قريباً جداً. بالتوفيق! ⚔️🏆\n\nNext Level Tournaments";

    $instance_id = 'instanceXXXX'; // امسحها واكتب رقم الـ Instance الخاص بك
    $token = 'your_api_token_here'; // امسحها واكتب الـ Token الخاص بك
    
    $params = array('token' => $token, 'to' => $clean_phone, 'body' => $body_text);
    
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => "https://api.ultramsg.com/" . $instance_id . "/messages/chat",
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($params),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false
    ));
    $response = curl_exec($curl);
    curl_close($curl);
    return $response;
}

// 🛠️ الإجراء الأول: إضافة بطولة جديدة
if (isset($_POST['add_tournament'])) {
    $name  = trim($_POST['tournament_name']);
    $game  = trim($_POST['game_type']);
    $type  = $_POST['tournament_type'];
    $max_p = intval($_POST['max_participants']);
    $desc  = trim($_POST['description']);
    $rules = trim($_POST['rules']);

    $stmt = $conn->prepare("INSERT INTO tournaments (tournament_name, game_type, tournament_type, max_participants, description, rules) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssiss", $name, $game, $type, $max_p, $desc, $rules);
    
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "🔥 تم إنشاء البطولة بنجاح ونشرها في الصفحة الرئيسية!";
        $_SESSION['flash_message_type'] = "success";
    } else {
        $_SESSION['flash_message'] = "❌ حدث خطأ أثناء إضافة البطولة، يرجى المحاولة مرة أخرى.";
        $_SESSION['flash_message_type'] = "error";
    }
    $stmt->close();
    header("Location: admin.php");
    exit();
}

// 🗑️ الإجراء الثاني: حذف بطولة
if (isset($_GET['delete_tournament'])) {
    $t_id = intval($_GET['delete_tournament']);
    
    $stmt1 = $conn->prepare("DELETE FROM registrations WHERE tournament_id = ?");
    $stmt1->bind_param("i", $t_id);
    $stmt1->execute();
    $stmt1->close();

    $stmt2 = $conn->prepare("DELETE FROM tournaments WHERE id = ?");
    $stmt2->bind_param("i", $t_id);
    $stmt2->execute();
    $stmt2->close();
    
    $_SESSION['flash_message'] = "🗑️ تم حذف البطولة وكافة الاشتراكات التابعة لها بنجاح!";
    $_SESSION['flash_message_type'] = "success";
    header("Location: admin.php");
    exit();
}

// 📌 الإجراء الثالث: موافقة / رفض طلبات اللاعبين والفرق
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE registrations SET status = 'approved' WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            // جلب معلومات المشترك المقبول لإرسال الواتساب
            $info_stmt = $conn->prepare("SELECT r.team_name, r.leader_phone, t.tournament_name FROM registrations r JOIN tournaments t ON r.tournament_id = t.id WHERE r.id = ?");
            $info_stmt->bind_param("i", $id);
            $info_stmt->execute();
            $res = $info_stmt->get_result();
            if ($res && $res->num_rows > 0) {
                $info = $res->fetch_assoc();
                sendWhatsAppNotification($info['leader_phone'], $info['team_name'], $info['tournament_name']);
            }
            $info_stmt->close();

            $_SESSION['flash_message'] = "✅ تم قبول الطلب رسمياً وتحديث الحالة، وتم إرسال كليشة الواتساب بالخلفية!";
            $_SESSION['flash_message_type'] = "success";
        }
        $stmt->close();
    } elseif ($action === 'reject') {
        $stmt = $conn->prepare("UPDATE registrations SET status = 'rejected' WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        $_SESSION['flash_message'] = "❌ تم رفض طلب الاشتراك بنجاح.";
        $_SESSION['flash_message_type'] = "success";
    }
    header("Location: admin.php");
    exit();
}

// 📊 حساب الإحصائيات الفورية للوحة التحكم
$total_tournaments = $conn->query("SELECT COUNT(*) as count FROM tournaments")->fetch_assoc()['count'] ?? 0;
$pending_regs      = $conn->query("SELECT COUNT(*) as count FROM registrations WHERE status = 'pending'")->fetch_assoc()['count'] ?? 0;
$approved_regs     = $conn->query("SELECT COUNT(*) as count FROM registrations WHERE status = 'approved'")->fetch_assoc()['count'] ?? 0;

// 🔍 جلب البيانات الحالية
$tournaments_list   = $conn->query("SELECT * FROM tournaments ORDER BY id DESC");
$registrations_list = $conn->query("SELECT r.*, t.tournament_name, t.tournament_type FROM registrations r JOIN tournaments t ON r.tournament_id = t.id ORDER BY r.id DESC");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم الشاملة | Next Level</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;950&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { background: #060606; color: #fff; padding: 30px 4%; }
        
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 1px solid #222; padding-bottom: 20px; }
        h1 span { color: #ff4655; }
        .logout-btn { padding: 8px 16px; background: #333; color: #ff4655; text-decoration: none; border-radius: 6px; font-weight: bold; border: 1px solid #444; transition: 0.2s; }
        .logout-btn:hover { background: #ff4655; color: #fff; }

        .alert { padding: 15px; border-radius: 8px; margin-bottom: 25px; text-align: center; font-weight: bold; }
        .alert-success { background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid #10b981; }
        .alert-error { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid #ef4444; }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .stat-card { background: #111; border: 1px solid #222; padding: 20px; border-radius: 10px; text-align: center; border-bottom: 3px solid #ff4655; }
        .stat-card h3 { font-size: 14px; color: #a3a3a3; margin-bottom: 5px; }
        .stat-card p { font-size: 28px; font-weight: 950; color: #fff; }

        .dashboard-layout { display: grid; grid-template-columns: 1fr 2fr; gap: 30px; margin-bottom: 40px; }
        @media (max-width: 950px) { .dashboard-layout { grid-template-columns: 1fr; } }
        
        .panel-box { background: #111; border: 1px solid #222; padding: 25px; border-radius: 12px; }
        .panel-title { font-size: 18px; font-weight: 700; color: #ff4655; margin-bottom: 20px; border-bottom: 1px solid #222; padding-bottom: 10px; }

        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 6px; font-size: 13px; color: #aaa; }
        input, select, textarea { width: 100%; padding: 11px; background: #181818; border: 1px solid #333; border-radius: 6px; color: #fff; outline: none; font-size: 14px; }
        input:focus, select:focus, textarea:focus { border-color: #ff4655; }
        .btn-primary { width: 100%; padding: 12px; background: #ff4655; color: white; border: none; font-weight: bold; border-radius: 6px; cursor: pointer; transition: 0.3s; }
        .btn-primary:hover { background: #b91c1c; }

        .table-responsive { overflow-x: auto; width: 100%; }
        table { width: 100%; border-collapse: collapse; background: #111; border-radius: 8px; overflow: hidden; font-size: 14px; }
        th, td { padding: 14px 15px; text-align: right; border-bottom: 1px solid #222; }
        th { background: #181818; color: #ff4655; font-weight: 700; }
        tr:hover { background: #151515; }
        
        .btn-action { padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; display: inline-block; margin-left: 3px; border: none; cursor: pointer; }
        .btn-approve { background: #10b981; color: #000; }
        .btn-approve:hover { background: #059669; }
        .btn-reject { background: #ef4444; color: #fff; }
        .btn-reject:hover { background: #dc2626; }
        .btn-delete { background: #7f1d1d; color: #fca5a5; border: 1px solid #991b1b; }
        .btn-delete:hover { background: #b91c1c; color: #fff; }
        .btn-live { background: #3b82f6; color: #fff; }
        .btn-live:hover { background: #2563eb; }

        .status-badge { padding: 4px 10px; border-radius: 4px; font-size: 11px; font-weight: bold; display: inline-block; }
        .status-pending { background: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid #f59e0b; }
        .status-approved { background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid #10b981; }
        .status-rejected { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid #ef4444; }
        
        .teammates-box { max-width: 220px; font-size: 12px; color: #aaa; white-space: pre-line; background: #161616; padding: 6px 10px; border-radius: 4px; border: 1px solid #222; }
        .section-separator { margin: 45px 0 20px 0; font-size: 22px; font-weight: 950; color: #fff; border-right: 4px solid #ff4655; padding-right: 12px; }
    </style>
</head>
<body>

    <header>
        <h1>لوحة التحكم الشاملة 🛡️ <span>Next Level</span></h1>
        <div>
            <a href="index.php" target="_blank" style="color:#aaa; text-decoration:none; margin-left:25px; font-size:14px; font-weight:bold;">👁️ استعراض الموقع الرئيسي</a>
            <a href="logout.php" class="logout-btn">تسجيل الخروج 🚪</a>
        </div>
    </header>

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card"><h3>إجمالي البطولات المتاحة</h3><p><?php echo $total_tournaments; ?></p></div>
        <div class="stat-card" style="border-bottom-color: #f59e0b;"><h3>طلبات اشتراك تنتظر المراجعة</h3><p><?php echo $pending_regs; ?></p></div>
        <div class="stat-card" style="border-bottom-color: #10b981;"><h3>اللاعبين المقبولين بالبطولات</h3><p><?php echo $approved_regs; ?></p></div>
    </div>

    <div class="dashboard-layout">
        <div class="panel-box">
            <div class="panel-title">➕ إنشاء بطولة جديدة</div>
            <form method="POST" action="">
                <div class="form-group">
                    <label>اسم البطولة:</label>
                    <input type="text" name="tournament_name" placeholder="مثال: بطولة رمضان للأبطال" required>
                </div>
                <div class="form-group">
                    <label>اللعبة المخصصة:</label>
                    <input type="text" name="game_type" placeholder="مثال: PUBG Mobile أو Valorant" required>
                </div>
                <div class="form-group">
                    <label>نظام اللعب وطبيعة البطولة:</label>
                    <select name="tournament_type">
                        <option value="team">👥 نظام تيمات / فرق (Teams)</option>
                        <option value="ffa">🏆 نظام فردي (Free For All - FFA)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>الحد الأقصى للمقاعد (الفرق أو اللاعبين):</label>
                    <input type="number" name="max_participants" value="16" min="2" required>
                </div>
                <div class="form-group">
                    <label>شروط وقوانين البطولة الأساسية:</label>
                    <textarea name="rules" rows="3" placeholder="ضعي شروط وقوانين المشاركة هنا..."></textarea>
                </div>
                <div class="form-group">
                    <label>الوصف العام والجوائز:</label>
                    <textarea name="description" rows="2" placeholder="اكتبي تفاصيل الجوائز والمواعيد هنا..."></textarea>
                </div>
                <button type="submit" name="add_tournament" class="btn-primary">نشر البطولة فوراً بالرئيسية 🚀</button>
            </form>
        </div>

        <div class="panel-box">
            <div class="panel-title">🎮 البطولات النشطة والمنشورة حالياً</div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>اسم البطولة</th>
                            <th>اللعبة</th>
                            <th>النظام</th>
                            <th>المقاعد</th>
                            <th>إجراءات التحكم والتصميم</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($tournaments_list && $tournaments_list->num_rows > 0): ?>
                            <?php while($t = $tournaments_list->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($t['tournament_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($t['game_type']); ?></td>
                                    <td><?php echo ($t['tournament_type'] === 'ffa') ? 'فردي FFA' : 'تيمات'; ?></td>
                                    <td><?php echo $t['max_participants']; ?></td>
                                    <td>
                                        <a href="tournament.php?id=<?php echo $t['id']; ?>" class="btn-action btn-live">عرض وتعديل لايف 👁️🛠️</a>
                                        <a href="admin.php?delete_tournament=<?php echo $t['id']; ?>" class="btn-action btn-delete" onclick="return confirm('🚨 تحذير صارم: هل أنتِ متأكدة تماماً من حذف البطولة؟ سيتم مسح كافة سجلات وطلبات اللاعبين المسجلين بداخلها نهائياً ولا يمكن التراجع!')">حذف 🗑️</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center; color:#666; padding:30px;">لا توجد أي بطولات منشورة بالموقع حالياً.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="section-separator">📥 طلبات اشتراك اللاعبين والفرق المستلمة</div>
    <div class="panel-box">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>البطولة المستهدفة</th>
                        <th>اسم اللاعب / الفريق</th>
                        <th>اسم القائد</th>
                        <th>رقم الواتساب</th>
                        <th>أعضاء الفريق (إن وجد)</th>
                        <th>حالة الطلب</th>
                        <th>خيارات اتخاذ القرار</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($registrations_list && $registrations_list->num_rows > 0): ?>
                        <?php while($reg = $registrations_list->fetch_assoc()): 
                            $badge = 'status-pending'; $text = 'قيد الانتظار ⏳';
                            if ($reg['status'] === 'approved') { $badge = 'status-approved'; $text = 'مقبول رسمياً ✅'; }
                            if ($reg['status'] === 'rejected') { $badge = 'status-rejected'; $text = 'مرفوض ❌'; }
                        ?>
                            <tr>
                                <td>
                                    <span style="color:#ff4655; font-weight:bold;"><?php echo htmlspecialchars($reg['tournament_name']); ?></span> 
                                    <br><small style="color:#666;">(<?php echo ($reg['tournament_type']=='ffa')?'فردي FFA':'نظام تيم'; ?>)</small>
                                </td>
                                <td><strong><?php echo htmlspecialchars($reg['team_name'] ?? ''); ?></strong></td>
                                <td><?php echo htmlspecialchars($reg['leader_name'] ?? ''); ?></td>
                                <td>
                                    <a href="https://wa.me/<?php echo $reg['leader_phone'] ?? ''; ?>" target="_blank" style="color:#10b981; text-decoration:none; font-weight:bold;">📱 <?php echo htmlspecialchars($reg['leader_phone'] ?? ''); ?></a>
                                </td>
                                <td>
                                    <?php if(!empty($reg['teammates'])): ?>
                                        <div class="teammates-box"><?php echo htmlspecialchars($reg['teammates']); ?></div>
                                    <?php else: ?>
                                        <span style="color:#555; font-size:12px;">مشاركة فردية</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="status-badge <?php echo $badge; ?>"><?php echo $text; ?></span></td>
                                <td>
                                    <?php if ($reg['status'] === 'pending'): ?>
                                        <a href="admin.php?action=approve&id=<?php echo $reg['id']; ?>" class="btn-action btn-approve" onclick="return confirm('هل أنتِ متأكدة؟ الموافقة ستقوم بتفعيل المقعد للاعب وإرسال كليشة الواتساب الفخمة له بالخلفية تلقائياً.')">قبول وإرسال 💬</a>
                                        <a href="admin.php?action=reject&id=<?php echo $reg['id']; ?>" class="btn-action btn-reject" onclick="return confirm('هل أنتِ متأكدة من رفض هذا الطلب؟')">رفض ❌</a>
                                    <?php else: ?>
                                        <span style="color:#444; font-size:12px; font-weight:bold;">تمت معالجته</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align:center; padding:40px; color:#555;">لا توجد أي طلبات تسجيل واردة بالمنصة حالياً. 📥</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>