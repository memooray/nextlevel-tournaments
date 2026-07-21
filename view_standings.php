<?php
require_once 'config.php';

if (!isset($_GET['tournament_id']) || empty($_GET['tournament_id'])) {
    header("Location: index.php");
    exit();
}

$tournament_id = intval($_GET['tournament_id']);

// جلب تفاصيل واسم البطولة
$t_stmt = $conn->prepare("SELECT tournament_name, game_type FROM tournaments WHERE id = ?");
$t_stmt->bind_param("i", $tournament_id);
$t_stmt->execute();
$t_res = $t_stmt->get_result();
if($t_res->num_rows == 0) {
    die("البطولة غير مدرجة بالنظام الحقيقي.");
}
$tournament_data = $t_res->fetch_assoc();
$t_stmt->close();

// جلب جدول الترتيب مرتباً تنازلياً حسب إجمالي النقاط ثم نقاط الكيلز
$s_query = "SELECT s.*, r.team_name 
            FROM standings s
            JOIN registrations r ON s.team_id = r.id
            WHERE s.tournament_id = ?
            ORDER BY s.total_points DESC, s.kill_points DESC";
$s_stmt = $conn->prepare($s_query);
$s_stmt->bind_param("i", $tournament_id);
$s_stmt->execute();
$standings_result = $s_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>جدول الترتيب العام للصدارة | Next Level</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { background-color: #0d0e12; color: #ffffff; padding: 40px 20px; }
        .container { width: 100%; max-width: 950px; margin: 0 auto; }
        .header-title { text-align: center; margin-bottom: 40px; }
        .header-title h1 { font-size: 32px; font-weight: 900; margin-bottom: 10px; }
        .header-title h1 span { color: #8b5cf6; text-shadow: 0 0 10px #8b5cf6; }
        .header-title p { color: #06b6d4; font-weight: 700; font-size: 18px; }
        
        .leaderboard-table { width: 100%; border-collapse: collapse; background-color: #13151a; border: 1px solid #222531; border-radius: 12px; overflow: hidden; margin-top: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .leaderboard-table th { background-color: #1c1f2b; color: #94a3b8; font-weight: 700; padding: 15px; text-align: center; font-size: 15px; border-bottom: 2px solid #222531; }
        .leaderboard-table td { padding: 15px; text-align: center; color: #cbd5e1; border-bottom: 1px solid #1e2231; font-size: 16px; }
        .leaderboard-table tr:hover td { background-color: #191c26; }
        
        /* ستايل خاص بالمراكز الثلاثة الأولى */
        .rank-badge { display: inline-flex; justify-content: center; align-items: center; width: 32px; height: 32px; border-radius: 50%; font-weight: 900; font-size: 14px; }
        .rank-1 { background-color: #f59e0b; color: #000; box-shadow: 0 0 12px #f59e0b; }
        .rank-2 { background-color: #e2e8f0; color: #000; box-shadow: 0 0 12px #e2e8f0; }
        .rank-3 { background-color: #b45309; color: #fff; box-shadow: 0 0 12px #b45309; }
        .rank-normal { color: #64748b; font-weight: bold; }

        .total-highlight { font-weight: 900; color: #06b6d4; font-size: 18px; text-shadow: 0 0 5px rgba(6, 182, 212, 0.3); }
        .back-btn { display: inline-block; text-decoration: none; color: #94a3b8; font-weight: bold; margin-bottom: 30px; transition: 0.3s; }
        .back-btn:hover { color: #fff; }
    </style>
</head>
<body>

    <div class="container">
        <a href="index.php" class="back-btn">← العودة للموقع الرئيسي للبطولات</a>
        
        <div class="header-title">
            <h1>جدول الترتيب والنقاط الحية <span>LEADERBOARD</span></h1>
            <p>البطولة: <?php echo htmlspecialchars($tournament_data['tournament_name']); ?> (<?php echo htmlspecialchars($tournament_data['game_type']); ?>)</p>
        </div>

        <table class="leaderboard-table">
            <thead>
                <tr>
                    <th style="width: 80px;">الترتيب</th>
                    <th style="text-align: right; padding-right: 30px;">اسم الفريق (Team Name)</th>
                    <th>المباريات (WW)</th>
                    <th>نقاط المركز (Placement)</th>
                    <th>نقاط التصفية (Kills)</th>
                    <th style="color: #06b6d4;">إجمالي النقاط</th>
                </tr>
            </thead>
            <tbody>
                <?php if($standings_result->num_rows > 0): ?>
                    <?php 
                    $rank = 1;
                    while($row = $standings_result->fetch_assoc()): 
                        // تحديد الكلاس الخاص بالأوسمة للمراكز الأولى
                        $rank_class = "rank-normal";
                        $rank_display = $rank;
                        if($rank == 1) { $rank_class = "rank-badge rank-1"; $rank_display = "1"; }
                        elseif($rank == 2) { $rank_class = "rank-badge rank-2"; $rank_display = "2"; }
                        elseif($rank == 3) { $rank_class = "rank-badge rank-3"; $rank_display = "3"; }
                    ?>
                        <tr>
                            <td><span class="<?php echo $rank_class; ?>"><?php echo $rank_display; ?></span></td>
                            <td style="text-align: right; padding-right: 30px; font-weight: 700; color: #fff;">
                                <?php echo htmlspecialchars($row['team_name']); ?>
                            </td>
                            <td><?php echo $row['matches_played']; ?></td>
                            <td><?php echo $row['placement_points']; ?></td>
                            <td><?php echo $row['kill_points']; ?></td>
                            <td><span class="total-highlight"><?php echo $row['total_points']; ?></span></td>
                        </tr>
                    <?php 
                    $rank++;
                    endwhile; 
                    ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center; color:#64748b; padding: 40px 0;">لم يتم احتساب أو إدراج نقاط لأي فريق في هذه البطولة حتى الآن. انتظروا انتهاء الجولات!</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</body>
</html>