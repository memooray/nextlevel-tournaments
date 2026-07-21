<?php
session_start();
require_once 'config.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit();
}

// 🔒 حماية: إذا الزبون مو مسجل دخول، يروح لصفحة login.php مالتك
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = "register_tournament.php?id=" . intval($_GET['id']);
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);
$tournament_id = intval($_GET['id']);
$message = "";
$message_type = "";

// جلب بيانات الزبون من الجدول لمعرفة الهاتف لو مخزن مسبقاً
$user_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_data = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

$user_full_name = $_SESSION['user_name'] ?? $user_data['full_name'] ?? '';
$user_phone     = $user_data['phone'] ?? $user_data['phone_number'] ?? '';

// جلب تفاصيل البطولة
$stmt = $conn->prepare("SELECT * FROM tournaments WHERE id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$tournament = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$tournament) {
    header("Location: index.php");
    exit();
}

if (isset($_POST['submit_registration'])) {
    $team_name   = trim($_POST['team_name']);
    $leader_name  = $user_full_name;
    $leader_phone = !empty($user_phone) ? $user_phone : trim($_POST['leader_phone']);
    $teammates    = isset($_POST['teammates']) ? trim($_POST['teammates']) : '';

    $reg_stmt = $conn->prepare("INSERT INTO registrations (tournament_id, team_name, leader_name, leader_phone, teammates, status) VALUES (?, ?, ?, ?, ?, 'pending')");
    $reg_stmt->bind_param("issss", $tournament_id, $team_name, $leader_name, $leader_phone, $teammates);

    if ($reg_stmt->execute()) {
        $message = "✅ تم إرسال طلب انضمامك بنجاح! سيتم مراجعته من قبل الإدارة.";
        $message_type = "success";
    } else {
        $message = "❌ حدث خطأ أثناء التسجيل، يرجى المحاولة لاحقاً.";
        $message_type = "error";
    }
    $reg_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التسجيل في <?php echo htmlspecialchars($tournament['tournament_name']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;950&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { background: #060606; color: #fff; padding: 30px 4%; }
        header { max-width: 600px; margin: 0 auto 20px auto; display: flex; justify-content: space-between; align-items: center; }
        .back-link { color: #aaa; text-decoration: none; font-size: 14px; }
        .back-link:hover { color: #ff4655; }
        .container { max-width: 600px; margin: 0 auto; background: #0e0e0e; border: 1px solid #1f1f1f; padding: 30px; border-radius: 14px; }
        h2 span { color: #ff4655; }
        .badge { background: rgba(255, 70, 85, 0.1); color: #ff4655; font-size: 12px; font-weight: bold; padding: 4px 10px; border-radius: 4px; display: inline-block; margin-bottom: 25px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-size: 14px; color: #aaa; }
        input, textarea { width: 100%; padding: 12px 16px; background: #141414; border: 1px solid #222; border-radius: 8px; color: #fff; outline: none; font-size: 15px; }
        input[readonly] { background: #1a1a1a; color: #777; cursor: not-allowed; border-color: #2a2a2a; }
        input:focus:not([readonly]), textarea:focus { border-color: #ff4655; }
        .btn-submit { width: 100%; padding: 14px; background: #ff4655; color: #fff; border: none; border-radius: 8px; font-weight: bold; font-size: 16px; cursor: pointer; transition: 0.3s; }
        .btn-submit:hover { background: #b91c1c; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 25px; text-align: center; font-weight: bold; font-size: 14px; }
        .alert-success { background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2); }
    </style>
</head>
<body>
    <header>
        <a href="tournament.php?id=<?php echo $tournament_id; ?>" class="back-link">⬅️ العودة لتفاصيل البطولة</a>
    </header>
    <div class="container">
        <h2>استمارة التسجيل: <span><?php echo htmlspecialchars($tournament['tournament_name']); ?></span></h2>
        <span class="badge">نوع البطولة: <?php echo ($tournament['tournament_type'] == 'ffa') ? 'فردي (FFA)' : 'فرق (Teams)'; ?></span>

        <?php if (!empty($message)): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>اسم اللاعب القائد (مسجل بحسابك تلقائياً):</label>
                <input type="text" value="<?php echo htmlspecialchars($user_full_name); ?>" readonly>
            </div>

            <div class="form-group">
                <label>رقم الواتساب للتواصل:</label>
                <?php if (!empty($user_phone)): ?>
                    <input type="text" name="leader_phone" value="<?php echo htmlspecialchars($user_phone); ?>" readonly>
                <?php else: ?>
                    <input type="text" name="leader_phone" required placeholder="مثال: 077XXXXXXXX">
                <?php endif; ?>
            </div>

            <?php if ($tournament['tournament_type'] == 'team'): ?>
                <div class="form-group">
                    <label>اسم الفريق الرسمي:</label>
                    <input type="text" name="team_name" required placeholder="مثال: Team Falcons">
                </div>
                <div class="form-group">
                    <label>أسماء أو الـ IDs الخاصة بباقي أعضاء الفريق:</label>
                    <textarea name="teammates" rows="4" required placeholder="اللاعب 2: الاسم&#10;اللاعب 3: الاسم..."></textarea>
                </div>
            <?php else: ?>
                <div class="form-group">
                    <label>اسمك داخل اللعبة (IGN / ID):</label>
                    <input type="text" name="team_name" required placeholder="مثال: Legend_Player#1234">
                </div>
                <input type="hidden" name="teammates" value="">
            <?php endif; ?>

            <button type="submit" name="submit_registration" class="btn-submit">🚀 تأكيد وإرسال طلب التسجيل</button>
        </form>
    </div>
</body>
</html>