<?php
require_once 'config.php';

$t_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// جلب تفاصيل البطولة المحددة
$query = "SELECT * FROM tournaments WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $t_id);
$stmt->execute();
$tournament = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$tournament) {
    die("البطولة غير موجودة!");
}

// حساب المقاعد المقبولة
$count_query = "SELECT COUNT(*) as approved_count FROM registrations WHERE tournament_id = ? AND (status = 'approved' OR status = 'accepted')";
$stmt = $conn->prepare($count_query);
$stmt->bind_param("i", $t_id);
$stmt->execute();
$current_approved = $stmt->get_result()->fetch_assoc()['approved_count'];
$stmt->close();

$type_text = ($tournament['tournament_type'] == 'ffa') ? 'بطولة فردية (Free For All)' : 'بطولة تيمات (فرق)';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($tournament['tournament_name']); ?> | تفاصيل البطولة</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;950&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { background: radial-gradient(circle at center, #1a0202 0%, #050505 80%); color: #fff; padding: 40px 5%; min-height: 100vh; }
        .details-container { max-width: 800px; margin: 0 auto; background: #121212; border: 1px solid #262626; border-radius: 12px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .title span { color: #ff4655; text-shadow: 0 0 10px rgba(255, 70, 85, 0.3); }
        .meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 25px 0; background: #1a1a1a; padding: 20px; border-radius: 8px; border-right: 4px solid #ff4655; }
        .meta-item { font-size: 16px; color: #a3a3a3; }
        .meta-item strong { color: #fff; }
        .section-title { font-size: 20px; color: #ff4655; margin-top: 30px; margin-bottom: 10px; font-weight: bold; border-bottom: 1px solid #262626; padding-bottom: 5px; }
        .content-box { color: #e5e5e5; line-height: 1.8; white-space: pre-line; font-size: 15px; }
        .btn-action { display: block; width: 100%; padding: 15px; background: #ff4655; color: white; text-align: center; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 18px; margin-top: 35px; transition: 0.3s; }
        .btn-action:hover { background: #b91c1c; box-shadow: 0 0 15px rgba(255, 70, 85, 0.4); }
        .back-link { display: inline-block; margin-top: 20px; color: #a3a3a3; text-decoration: none; }
        .back-link:hover { color: #fff; }
    </style>
</head>
<body>

<div class="details-container">
    <h1 class="title">بطولة: <span><?php echo htmlspecialchars($tournament['tournament_name']); ?></span></h1>
    
    <div class="meta-grid">
        <div class="meta-item">🎮 اللعبة: <strong><?php echo htmlspecialchars($tournament['game_type']); ?></strong></div>
        <div class="meta-item">⚔️ نظام اللعب: <strong><?php echo $type_text; ?></strong></div>
        <div class="meta-item">👥 المقاعد المحجوزة: <strong><?php echo $current_approved; ?> من <?php echo $tournament['max_participants']; ?></strong></div>
        <div class="meta-item">🚨 الحالة: <strong><?php echo ($current_approved >= $tournament['max_participants']) ? '🔒 ممتلئة' : '🔓 التسجيل مفتوح'; ?></strong></div>
    </div>

    <div class="section-title">📝 وصف البطولة</div>
    <div class="content-box"><?php echo htmlspecialchars($tournament['description'] ?: 'لا يوجد وصف متاح حالياً لهذه البطولة.'); ?></div>

    <div class="section-title">📜 قوانين وشروط البطولة</div>
    <div class="content-box"><?php echo htmlspecialchars($tournament['rules'] ?: 'الالتزام بالروح الرياضية وعدم استخدام أي وسائل غش.'); ?></div>

    <?php if ($current_approved >= $tournament['max_participants']): ?>
        <div class="btn-action" style="background: #333; color: #777; cursor: not-allowed;">عذراً، اكتمل عدد المشتركين 🔒</div>
    <?php else: ?>
        <a href="register.php?tournament_id=<?php echo $t_id; ?>" class="btn-action">اضغط هنا لتسجيل بياناتك والاشتراك فوراً 🎮</a>
    <?php endif; ?>

    <a href="index.php" class="back-link">← العودة للرئيسية</a>
</div>

</body>
</html>