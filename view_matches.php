<?php
require_once 'config.php';

// 1. خطوة ذكية: إنشاء جدول المباريات تلقائياً إذا انمسح أو مموجود بقاعدة البيانات
$table_query = "CREATE TABLE IF NOT EXISTS `matches` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `tournament_id` INT NOT NULL,
    `team1_name` VARCHAR(100) NOT NULL,
    `team2_name` VARCHAR(100) NOT NULL,
    `team1_score` INT DEFAULT 0,
    `team2_score` INT DEFAULT 0,
    `match_date` DATE NOT NULL,
    `match_time` TIME NOT NULL,
    `status` ENUM('upcoming', 'live', 'finished') DEFAULT 'upcoming'
);";
$conn->query($table_query);

// جلب رقم البطولة إذا جان جاي من الرابط
$tournament_id = isset($_GET['tournament_id']) ? intval($_GET['tournament_id']) : 0;

// إذا ماكو رقم بطولة بالرابط، نجيب آخر بطولة مضافة تلقائياً حتى الصفحة ما تظهر فارغة
if ($tournament_id === 0) {
    $last_t = $conn->query("SELECT id FROM tournaments ORDER BY id DESC LIMIT 1");
    if ($last_t->num_rows > 0) {
        $tournament_id = $last_t->fetch_assoc()['id'];
    }
}

// جلب اسم البطولة الحالية
$t_stmt = $conn->prepare("SELECT tournament_name, game_type FROM tournaments WHERE id = ?");
$t_stmt->bind_param("i", $tournament_id);
$t_stmt->execute();
$tournament = $t_stmt->get_result()->fetch_assoc();
$t_stmt->close();

// جلب كافة مباريات هذه البطولة
$m_stmt = $conn->prepare("SELECT * FROM matches WHERE tournament_id = ? ORDER BY match_date ASC, match_time ASC");
$m_stmt->bind_param("i", $tournament_id);
$m_stmt->execute();
$matches_result = $m_stmt->get_result();
$m_stmt->close();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>جدول المباريات والمواجهات | Next Level</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;950&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body {
            background: radial-gradient(circle at center, #2b0303 0%, #050505 80%);
            color: #fff;
            padding: 40px 8%;
            min-height: 100vh;
        }
        
        .header-section {
            text-align: center;
            margin-bottom: 50px;
            border-bottom: 2px solid #ff4655;
            padding-bottom: 25px;
        }
        .header-section h1 { font-size: 32px; font-weight: 950; text-transform: uppercase; }
        .header-section h1 span { color: #ff4655; text-shadow: 0 0 15px rgba(255, 70, 85, 0.6); }
        .header-section p { color: #a3a3a3; font-size: 16px; margin-top: 5px; }

        /* حاوية بطاقات المواجهات */
        .matches-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 25px;
        }
        @media (max-width: 500px) { .matches-grid { grid-template-columns: 1fr; } }

        /* كارت المباراة الاحترافي */
        .match-card {
            background: #121212;
            border: 1px solid #262626;
            border-radius: 12px;
            padding: 25px;
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            overflow: hidden;
            transition: 0.3s;
            box-shadow: 0 10px 20px rgba(0,0,0,0.5);
        }
        .match-card:hover {
            border-color: #ff4655;
            box-shadow: 0 10px 25px rgba(255, 70, 85, 0.2);
            transform: translateY(-3px);
        }

        /* باج حالة المباراة المباشرة أو القادمة */
        .status-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .status-live { background-color: #ef4444; color: white; animation: pulse 1.5s infinite; }
        .status-upcoming { background-color: #3b82f6; color: white; }
        .status-finished { background-color: #4b5563; color: #d1d5db; }

        @keyframes pulse {
            0% { opacity: 0.6; }
            50% { opacity: 1; }
            100% { opacity: 0.6; }
        }

        /* منطقة تفاصيل الفريقين والمواجهة */
        .versus-area {
            display: flex;
            width: 100%;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0 10px 0;
        }
        .team-box {
            flex: 1;
            text-align: center;
        }
        .team-box h3 { font-size: 18px; font-weight: 700; color: #ffffff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        
        .score-vs-box {
            padding: 0 20px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .vs-text {
            font-size: 14px;
            font-weight: 950;
            color: #ff4655;
            background: rgba(255, 70, 85, 0.1);
            padding: 3px 10px;
            border-radius: 4px;
            border: 1px solid rgba(255, 70, 85, 0.3);
            margin-bottom: 5px;
        }
        .score-text { font-size: 28px; font-weight: 950; color: #fff; letter-spacing: 5px; }

        /* توقيت وتاريخ المباراة */
        .match-details {
            margin-top: 15px;
            border-top: 1px solid #262626;
            width: 100%;
            padding-top: 12px;
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: #a3a3a3;
        }

        .empty-state {
            text-align: center;
            grid-column: 1 / -1;
            padding: 60px;
            background: #121212;
            border: 1px dashed #333;
            border-radius: 8px;
            color: #a3a3a3;
        }
        .btn-action {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 25px;
            background: #ff4655;
            color: white;
            text-decoration: none;
            font-weight: bold;
            border-radius: 5px;
            transition: 0.3s;
        }
        .btn-action:hover { background: #b91c1c; }
    </style>
</head>
<body>

    <div class="header-section">
        <?php if ($tournament): ?>
            <h1>جدول مواجهات <span><?php echo htmlspecialchars($tournament['tournament_name']); ?></span></h1>
            <p>نوع اللعبة المستهدفة: <?php echo htmlspecialchars($tournament['game_type']); ?></p>
        <?php else: ?>
            <h1>جدول مباريات <span>NEXT LEVEL</span></h1>
            <p>تصفح مواجهات ومواعيد المباريات الحماسية</p>
        <?php endif; ?>
    </div>

    <div class="matches-grid">
        <?php if ($matches_result && $matches_result->num_rows > 0): ?>
            <?php while($row = $matches_result->fetch_assoc()): ?>
                <div class="match-card">
                    <!-- باج الحالة التفاعلي -->
                    <?php if($row['status'] == 'live'): ?>
                        <span class="status-badge status-live">● مباشر LIVE</span>
                    <?php elseif($row['status'] == 'finished'): ?>
                        <span class="status-badge status-finished">انتهت</span>
                    <?php else: ?>
                        <span class="status-badge status-upcoming">قادمة</span>
                    <?php endif; ?>

                    <!-- منطقة الفريقين والسكور -->
                    <div class="versus-area">
                        <div class="team-box">
                            <h3><?php echo htmlspecialchars($row['team1_name']); ?></h3>
                        </div>
                        
                        <div class="score-vs-box">
                            <span class="vs-text">VS</span>
                            <?php if($row['status'] != 'upcoming'): ?>
                                <span class="score-text"><?php echo $row['team1_score'] . '-' . $row['team2_score']; ?></span>
                            <?php else: ?>
                                <span class="score-text" style="color:#525252; font-size:20px;">-- : --</span>
                            <?php endif; ?>
                        </div>

                        <div class="team-box">
                            <h3><?php echo htmlspecialchars($row['team2_name']); ?></h3>
                        </div>
                    </div>

                    <!-- التوقيت والتاريخ بالأسفل -->
                    <div class="match-details">
                        <span>📅 تاريخ: <?php echo $row['match_date']; ?></span>
                        <span>⏰ توقيت: <?php echo date('h:i A', strtotime($row['match_time'])); ?></span>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <h3>لم يتم جدولة أي مباريات لهذه البطولة بعد!</h3>
                <p style="margin-top: 10px;">بمجرد قيام الإدارة بتوزيع الفرق وتحديد مواعيد الماتشات، ستظهر الجداول هنا فوراً للجمهور.</p>
                <a href="index.php" class="btn-action">← العودة للرئيسية</a>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>