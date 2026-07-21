<?php
session_start();
require_once 'config.php';

// 1. التحقق من وجود معرف البطولة
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$tournament_id = intval($_GET['id']);

// 2. جلب تفاصيل البطولة
$stmt = $conn->prepare("SELECT * FROM tournaments WHERE id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$tournament = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$tournament) {
    echo "<h2 style='color:#fff; text-align:center; padding:50px; family:sans-serif;'>❌ البطولة غير موجودة أو تم حذفها!</h2>";
    exit();
}

// 3. حساب عدد المشتركين المقبولين والمستلمين حالياً
$count_stmt = $conn->prepare("SELECT COUNT(*) as current_count FROM registrations WHERE tournament_id = ? AND status != 'rejected'");
$count_stmt->bind_param("i", $tournament_id);
$count_stmt->execute();
$current_registered = $count_stmt->get_result()->fetch_assoc()['current_count'] ?? 0;
$count_stmt->close();

$max_participants = intval($tournament['max_participants']);
$is_full = ($current_registered >= $max_participants);
$progress_percent = $max_participants > 0 ? min(100, round(($current_registered / $max_participants) * 100)) : 0;

// 4. معالجة تقديم طلب التسجيل الجديد
$message = "";
$message_type = "";

if (isset($_POST['submit_registration'])) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login_user.php");
        exit();
    }

    $user_id      = $_SESSION['user_id'];
    $team_name    = trim($_POST['team_name'] ?? '');
    $leader_name  = trim($_POST['leader_name'] ?? '');
    $leader_phone = trim($_POST['leader_phone'] ?? '');
    $teammates    = trim($_POST['teammates'] ?? '');

    // التحقق هل المسجل مشترك مسبقاً
    $check_stmt = $conn->prepare("SELECT id FROM registrations WHERE tournament_id = ? AND user_id = ?");
    $check_stmt->bind_param("ii", $tournament_id, $user_id);
    $check_stmt->execute();
    $already = $check_stmt->get_result()->num_rows > 0;
    $check_stmt->close();

    if ($already) {
        $message = "⚠️ أنت مسجل بالفعل في هذه البطولة!";
        $message_type = "warning";
    } elseif ($is_full) {
        $message = "🚫 عذراً، اكتمل عدد المقاعد المتاحة لهذه البطولة!";
        $message_type = "error";
    } else {
        $reg_stmt = $conn->prepare("INSERT INTO registrations (tournament_id, user_id, team_name, leader_name, leader_phone, teammates, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
        $reg_stmt->bind_param("iissss", $tournament_id, $user_id, $team_name, $leader_name, $leader_phone, $teammates);
        
        if ($reg_stmt->execute()) {
            $message = "🎉 تم إرسال طلب تسجيلك بنجاح! طلبك الآن قيد المعالجة لدى الإدارة.";
            $message_type = "success";
            $current_registered++; // تحديث العداد فورياً
        } else {
            $message = "❌ حدث خطأ أثناء التسجيل: " . $conn->error;
            $message_type = "error";
        }
        $reg_stmt->close();
    }
}

// 5. جلب حالة تسجيل الزبون الحالي
$user_status = null;
if (isset($_SESSION['user_id'])) {
    $status_stmt = $conn->prepare("SELECT status FROM registrations WHERE tournament_id = ? AND user_id = ?");
    $status_stmt->bind_param("ii", $tournament_id, $_SESSION['user_id']);
    $status_stmt->execute();
    $res = $status_stmt->get_result();
    if ($res->num_rows > 0) {
        $user_status = $res->fetch_assoc()['status'];
    }
    $status_stmt->close();
}

// صورة افتراضية للعبة في حال عدم توفر صورة
$banner_image = !empty($tournament['image_url']) ? $tournament['image_url'] : 'https://images.unsplash.com/photo-1542751371-adc38448a05e?auto=format&fit=crop&w=1200&q=80';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($tournament['tournament_name']); ?> | Next Level</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900;950&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { background: #08080a; color: #f3f4f6; padding-bottom: 60px; line-height: 1.6; }

        /* Navbar */
        nav { display: flex; justify-content: space-between; align-items: center; padding: 18px 5%; background: rgba(12, 12, 16, 0.95); border-bottom: 1px solid #1f1f28; position: sticky; top: 0; z-index: 100; backdrop-filter: blur(10px); }
        .logo { font-size: 22px; font-weight: 950; text-decoration: none; color: #fff; }
        .logo span { color: #ff4655; }
        .back-link { color: #aaa; text-decoration: none; font-size: 14px; font-weight: bold; background: #16161e; padding: 8px 16px; border-radius: 8px; border: 1px solid #2a2a38; transition: 0.3s; }
        .back-link:hover { color: #fff; border-color: #ff4655; background: rgba(255, 70, 85, 0.1); }

        /* Hero Banner */
        .hero { position: relative; height: 380px; background: url('<?php echo htmlspecialchars($banner_image); ?>') center/cover no-repeat; display: flex; align-items: flex-end; padding: 40px 5%; border-bottom: 1px solid #1f1f28; }
        .hero-overlay { position: absolute; inset: 0; background: linear-gradient(to top, #08080a 5%, rgba(8,8,10,0.7) 60%, rgba(8,8,10,0.3) 100%); }
        .hero-content { position: relative; z-index: 2; width: 100%; max-width: 1200px; margin: 0 auto; }
        
        .badges-row { display: flex; gap: 10px; margin-bottom: 12px; flex-wrap: wrap; }
        .tag-badge { background: #ff4655; color: #fff; font-size: 12px; font-weight: 800; padding: 4px 12px; border-radius: 6px; text-transform: uppercase; letter-spacing: 0.5px; }
        .tag-mode { background: #1e1f29; color: #a1a1aa; border: 1px solid #2d2e3d; font-size: 12px; font-weight: 700; padding: 4px 12px; border-radius: 6px; }

        .hero-title { font-size: 36px; font-weight: 950; color: #fff; text-shadow: 0 4px 20px rgba(0,0,0,0.8); margin-bottom: 10px; }

        /* Main Container Layout */
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; display: grid; grid-template-columns: 2fr 1fr; gap: 30px; }
        @media (max-width: 900px) { .container { grid-template-columns: 1fr; } .hero { height: 300px; } .hero-title { font-size: 26px; } }

        /* Alert Messages */
        .alert { padding: 14px 20px; border-radius: 10px; font-weight: 700; margin-bottom: 25px; grid-column: 1 / -1; }
        .alert-success { background: rgba(16, 185, 129, 0.12); color: #10b981; border: 1px solid #10b981; }
        .alert-error { background: rgba(239, 68, 68, 0.12); color: #ef4444; border: 1px solid #ef4444; }
        .alert-warning { background: rgba(245, 158, 11, 0.12); color: #f59e0b; border: 1px solid #f59e0b; }

        /* Content Cards */
        .content-box { background: #111116; border: 1px solid #1f1f28; border-radius: 16px; padding: 28px; margin-bottom: 25px; }
        .box-title { font-size: 18px; font-weight: 900; color: #fff; margin-bottom: 18px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid #1f1f28; padding-bottom: 12px; }
        .box-title span { color: #ff4655; }

        .description-text { color: #a1a1aa; font-size: 15px; white-space: pre-line; line-height: 1.8; }

        /* Slots Bar */
        .slots-card { background: #16161e; border: 1px solid #2a2a38; border-radius: 12px; padding: 20px; margin-bottom: 25px; }
        .slots-header { display: flex; justify-content: space-between; font-weight: 800; font-size: 14px; margin-bottom: 10px; }
        .progress-bar-bg { background: #08080a; height: 10px; border-radius: 20px; overflow: hidden; border: 1px solid #272730; }
        .progress-bar-fill { height: 100%; background: linear-gradient(90deg, #ff4655, #ff7682); border-radius: 20px; transition: width 0.5s ease; }

        /* Sidebar & Forms */
        .sidebar { position: sticky; top: 90px; height: fit-content; }

        .status-card { text-align: center; padding: 25px 20px; border-radius: 14px; border: 1px solid; margin-bottom: 20px; }
        .status-pending { background: rgba(245, 158, 11, 0.08); color: #f59e0b; border-color: rgba(245, 158, 11, 0.3); }
        .status-approved { background: rgba(16, 185, 129, 0.08); color: #10b981; border-color: rgba(16, 185, 129, 0.3); }
        .status-rejected { background: rgba(239, 68, 68, 0.08); color: #ef4444; border-color: rgba(239, 68, 68, 0.3); }
        .status-full { background: rgba(255, 70, 85, 0.08); color: #ff4655; border-color: rgba(255, 70, 85, 0.3); }

        .status-icon { font-size: 32px; margin-bottom: 8px; display: block; }
        .status-title { font-size: 18px; font-weight: 900; margin-bottom: 6px; }
        .status-desc { font-size: 13px; opacity: 0.85; }

        /* Form Inputs */
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 13px; font-weight: 700; color: #a1a1aa; margin-bottom: 6px; }
        .form-control { width: 100%; padding: 12px 14px; background: #08080a; border: 1px solid #272730; border-radius: 8px; color: #fff; font-size: 14px; outline: none; transition: 0.2s; }
        .form-control:focus { border-color: #ff4655; box-shadow: 0 0 0 3px rgba(255, 70, 85, 0.15); }
        textarea.form-control { resize: vertical; min-height: 80px; }

        .btn-submit { width: 100%; padding: 14px; background: #ff4655; color: #fff; border: none; border-radius: 10px; font-size: 16px; font-weight: 900; cursor: pointer; transition: 0.3s; box-shadow: 0 4px 15px rgba(255, 70, 85, 0.3); }
        .btn-submit:hover { background: #e03e4d; transform: translateY(-2px); }
        .btn-login { display: block; text-align: center; text-decoration: none; width: 100%; padding: 14px; background: #16161e; color: #fff; border: 1px solid #2d2e3d; border-radius: 10px; font-weight: 800; transition: 0.3s; }
        .btn-login:hover { border-color: #ff4655; color: #ff4655; }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav>
        <a href="index.php" class="logo">Next <span>Level</span></a>
        <a href="index.php" class="back-link">⬅️ القائمة الرئيسية</a>
    </nav>

    <!-- Hero Header -->
    <div class="hero">
        <div class="hero-overlay"></div>
        <div class="hero-content">
            <div class="badges-row">
                <span class="tag-badge">🎯 <?php echo htmlspecialchars($tournament['game_type']); ?></span>
                <span class="tag-mode"><?php echo ($tournament['tournament_type'] === 'ffa') ? '👤 فردي (FFA)' : '👥 نظام فرق (Teams)'; ?></span>
            </div>
            <h1 class="hero-title"><?php echo htmlspecialchars($tournament['tournament_name']); ?></h1>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">

        <!-- Flash Alert -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Left Column: Details & Rules -->
        <div class="main-column">

            <!-- Slot Progress Card -->
            <div class="slots-card">
                <div class="slots-header">
                    <span>حالة المقاعد المسجلة</span>
                    <span style="color: #ff4655;"><?php echo $current_registered; ?> / <?php echo $max_participants; ?> فريق</span>
                </div>
                <div class="progress-bar-bg">
                    <div class="progress-bar-fill" style="width: <?php echo $progress_percent; ?>%;"></div>
                </div>
            </div>

            <!-- Description Card -->
            <div class="content-box">
                <div class="box-title">🏆 الجوائز والوصف <span>العام</span></div>
                <div class="description-text">
                    <?php echo !empty($tournament['description']) ? nl2br(htmlspecialchars($tournament['description'])) : 'لم يتم إضافة تفاصيل للجوائز بعد.'; ?>
                </div>
            </div>

            <!-- Rules Card -->
            <div class="content-box">
                <div class="box-title">📜 القوانين والشروط <span>الأساسية</span></div>
                <div class="description-text">
                    <?php echo !empty($tournament['rules']) ? nl2br(htmlspecialchars($tournament['rules'])) : 'التزم بالحضور في الموعد المحدد واعتمد الروح الرياضية.'; ?>
                </div>
            </div>

        </div>

        <!-- Right Column: Registration / Status Widget -->
        <div class="sidebar">
            <div class="content-box">
                <div class="box-title">🚀 الانضمام <span>للبطولة</span></div>

                <?php if ($user_status === 'pending'): ?>
                    <!-- حالة الطلب: قيد المعالجة -->
                    <div class="status-card status-pending">
                        <span class="status-icon">⏳</span>
                        <div class="status-title">طلبك قيد المعالجة</div>
                        <div class="status-desc">تم استلام بياناتك وتجري مراجعة الطلب من قبل الإدارة حالياً.</div>
                    </div>

                <?php elseif ($user_status === 'approved'): ?>
                    <!-- حالة الطلب: تم القبول -->
                    <div class="status-card status-approved">
                        <span class="status-icon">🎉</span>
                        <div class="status-title">تم قبولك رسمياً!</div>
                        <div class="status-desc">مبروك! تم تأكيد مقعدك في البطولة، وسيتم التواصل معك عبر الواتساب.</div>
                    </div>

                <?php elseif ($user_status === 'rejected'): ?>
                    <!-- حالة الطلب: مرفوض -->
                    <div class="status-card status-rejected">
                        <span class="status-icon">❌</span>
                        <div class="status-title">تم رفض الطلب</div>
                        <div class="status-desc">للأسف، لم يتم قبول طلب تسجيلك في هذه البطولة.</div>
                    </div>

                <?php elseif ($is_full): ?>
                    <!-- المقاعد مكتملة -->
                    <div class="status-card status-full">
                        <span class="status-icon">🚫</span>
                        <div class="status-title">المقاعد مكتملة</div>
                        <div class="status-desc">وصلت البطولة للعدد الأقصى من المشاركين.</div>
                    </div>

                <?php elseif (isset($_SESSION['user_id'])): ?>
                    <!-- نموذج التسجيل المباشر -->
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>اسم الفريق / اللاعب:</label>
                            <input type="text" name="team_name" class="form-control" placeholder="أدخل الاسم التجاري أو اسم التيم" required>
                        </div>

                        <div class="form-group">
                            <label>اسم قائد الفريق (الاسم الكامل):</label>
                            <input type="text" name="leader_name" class="form-control" placeholder="اسمك الكامل" required>
                        </div>

                        <div class="form-group">
                            <label>رقم الواتساب للتواصل (مع الرمز):</label>
                            <input type="tel" name="leader_phone" class="form-control" placeholder="مثال: 9647700000000" required>
                        </div>

                        <?php if ($tournament['tournament_type'] !== 'ffa'): ?>
                            <div class="form-group">
                                <label>أسماء/ID أعضاء الفريق (مفصولة بأسطر):</label>
                                <textarea name="teammates" class="form-control" placeholder="1. اللاعب الثاني&#10;2. اللاعب الثالث&#10;3. اللاعب الرابع"></textarea>
                            </div>
                        <?php endif; ?>

                        <button type="submit" name="submit_registration" class="btn-submit">تأكيد ورسائل طلب الاشتراك 🚀</button>
                    </form>

                <?php else: ?>
                    <!-- غير مسجل دخول -->
                    <p style="color:#aaa; font-size:14px; text-align:center; margin-bottom:15px;">يجب عليك تسجيل الدخول بحسابك لتتمكن من حجز مقعد بالبطولة.</p>
                    <a href="login_user.php" class="btn-login">🔑 تسجيل الدخول الآن</a>
                <?php endif; ?>

            </div>
        </div>

    </div>

</body>
</html>