<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

require_once 'config.php';

$selected_tournament = isset($_GET['tournament_id']) ? intval($_GET['tournament_id']) : 0;
$msg = "";

// 1. نظام توليد القرعة التلقائية (Auto Matchmaking Draw)
if (isset($_POST['generate_draw']) && $selected_tournament > 0) {
    // جلب كل الفرق المقبولة في هذه البطولة
    $teams_query = $conn->prepare("SELECT id FROM registrations WHERE tournament_id = ? AND status = 'approved'");
    $teams_query->bind_param("i", $selected_tournament);
    $teams_query->execute();
    $res = $teams_query->get_result();
    
    $teams = [];
    while($row = $res->fetch_assoc()) {
        $teams[] = $row['id'];
    }
    $teams_query->close();

    if (count($teams) < 2) {
        $msg = "error_low_teams";
    } else {
        // خبط الفرق عشوائياً لضمان نزاهة القرعة الالكترونية
        shuffle($teams);
        
        // مسح أي مواجهات قديمة لهذه البطولة لإعادة توليد قرعة جديدة ونظيفة
        $del = $conn->prepare("DELETE FROM matches WHERE tournament_id = ?");
        $del->bind_param("i", $selected_tournament);
        $del->execute();
        $del->close();

        // تزاوج الفرق (كل فريق ضد الفريق الذي يليه في المصفوفة المخلوطة)
        for ($i = 0; $i < count($teams) - 1; $i += 2) {
            $team1 = $teams[$i];
            $team2 = $teams[$i+1];
            $round = "دور الـ 16"; // جولة افتراضية أولى
            $match_time = date('Y-m-d H:i:s', strtotime('+1 day')); // موعد افتراضي غداً

            $ins = $conn->prepare("INSERT INTO matches (tournament_id, team1_id, team2_id, match_round, match_time) VALUES (?, ?, ?, ?, ?)");
            $ins->bind_param("iiiss", $selected_tournament, $team1, $team2, $round, $match_time);
            $ins->execute();
            $ins->close();
        }
        $msg = "draw_success";
    }
}

// 2. تحديث السكورات والأهداف للمواجهة
if (isset($_POST['update_score'])) {
    $match_id = intval($_POST['match_id']);
    $score1 = intval($_POST['score1']);
    $score2 = intval($_POST['score2']);
    $winner_id = ($score1 > $score2) ? intval($_POST['team1_id']) : (($score2 > $score1) ? intval($_POST['team2_id']) : NULL);

    $up_stmt = $conn->prepare("UPDATE matches SET team1_score = ?, team2_score = ?, winner_id = ?, match_status = 'finished' WHERE id = ?");
    $up_stmt->bind_param("iiii", $score1, $score2, $winner_id, $match_id);
    $up_stmt->execute();
    $up_stmt->close();
    $msg = "score_success";
}

// جلب البطولات للسلكتر
$tournaments = $conn->query("SELECT * FROM tournaments ORDER BY id DESC");

// جلب المواجهات الحالية للبطولة المختارة
$matches_list = [];
if ($selected_tournament > 0) {
    $m_query = "SELECT m.*, t1.team_name AS team1_name, t2.team_name AS team2_name 
                FROM matches m
                JOIN registrations t1 ON m.team1_id = t1.id
                JOIN registrations t2 ON m.team2_id = t2.id
                WHERE m.tournament_id = ?";
    $stmt = $conn->prepare($m_query);
    $stmt->bind_param("i", $selected_tournament);
    $stmt->execute();
    $matches_list = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة وتوليد القرعة والمباريات | Next Level</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-style.css">
</head>
<body>

    <div class="admin-container">
        <!-- الشريط الجانبي -->
        <aside class="sidebar">
            <div class="sidebar-logo">NEXT<span>LEVEL</span> <small>القرعة</small></div>
            <nav class="sidebar-menu">
                <ul>
                    <li><a href="admin.php">الرئيسية (الإحصائيات)</a></li>
                    <li><a href="manage_matches.php" class="active">إدارة المباريات ⚔️</a></li>
                    <li><a href="manage_standings.php">جدول الصدارة والنقاط 🏆</a></li>
                    <li><a href="index.php" target="_blank">الموقع الرئيسي 🌐</a></li>
                </ul>
            </nav>
            <div class="sidebar-footer"><a href="logout.php" class="logout-btn">تسجيل الخروج</a></div>
        </aside>

        <!-- المحتوى الرئيسي -->
        <main class="main-content">
            <header class="content-header">
                <div class="welcome-text">
                    <h2>نظام إدارة المواجهات وتوليد القرعة الذكية الإلكترونية ⚔️</h2>
                    <p>اختر البطولة واضغط زر توليد لتوزيع الفرق عشوائياً وإنشاء جدول مباريات حي ومباشر.</p>
                    
                    <?php 
                    if($msg == "draw_success") echo '<div style="background:#10b981; color:#fff; padding:10px; border-radius:6px; margin-top:10px;">✓ تمت القرعة الالكترونية بنجاح وتوزيع المواجهات عشوائياً!</div>';
                    if($msg == "score_success") echo '<div style="background:#06b6d4; color:#fff; padding:10px; border-radius:6px; margin-top:10px;">✓ تم تحديث نتيجة المباراة وتحديد الفريق الفائز بنجاح!</div>';
                    if($msg == "error_low_teams") echo '<div style="background:#ef4444; color:#fff; padding:10px; border-radius:6px; margin-top:10px;">❌ خطأ: يجب أن تحتوي البطولة على فريقين مقبولين (Approved) على الأقل لإجراء القرعة!</div>';
                    ?>
                </div>
            </header>

            <div class="dashboard-body" style="display: block;">
                <!-- سلكتر اختيار البطولة -->
                <div class="form-container" style="max-width: 100%; margin-bottom: 25px;">
                    <h3>اختر البطولة المستهدفة للقرعة</h3>
                    <form action="manage_matches.php" method="GET" style="display: flex; gap: 15px; align-items: center;">
                        <select name="tournament_id" onchange="this.form.submit()" style="flex: 1; padding: 12px; background: #191b28; color:#fff; border:1px solid #2d334d; border-radius:6px;">
                            <option value="0">-- اختر البطولة لرؤية مواجهاتها --</option>
                            <?php while($t = $tournaments->fetch_assoc()): ?>
                                <option value="<?php echo $t['id']; ?>" <?php if($selected_tournament == $t['id']) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($t['tournament_name']); ?> (<?php echo htmlspecialchars($t['game_type']); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </form>
                </div>

                <?php if($selected_tournament > 0): ?>
                    <!-- زر توليد القرعة التلقائية المباشر -->
                    <div style="margin-bottom: 25px; background: #11131e; padding: 20px; border-radius: 8px; border: 1px solid #1e2235; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <h4 style="margin-bottom: 5px;">توليد قرعة آلية (خروج المغلوب)</h4>
                            <p style="color: #64748b; font-size: 13px;">تنبيه: توليد القرعة سيمسح أي مباريات سابقة مخزونة لهذه البطولة وينشئ مواجهات جديدة عشوائية.</p>
                        </div>
                        <form action="manage_matches.php?tournament_id=<?php echo $selected_tournament; ?>" method="POST">
                            <button type="submit" name="generate_draw" class="submit-btn" style="background: linear-gradient(45deg, #8b5cf6, #06b6d4); margin-top: 0; padding: 12px 25px;">توليد قرعة عشوائية فوراً ⚡</button>
                        </form>
                    </div>

                    <!-- جدول عرض وتحديث نتائج المباريات حياً -->
                    <div class="table-container" style="max-width: 100%;">
                        <h3>جدول المباريات الحالي</h3>
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>الجولة</th>
                                    <th>الفريق الأول</th>
                                    <th>النتيجة</th>
                                    <th>الفريق الثاني</th>
                                    <th>حالة المباراة</th>
                                    <th>تحديث النتيجة</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($matches_list && $matches_list->num_rows > 0): ?>
                                    <?php while($match = $matches_list->fetch_assoc()): ?>
                                        <tr>
                                            <form action="manage_matches.php?tournament_id=<?php echo $selected_tournament; ?>" method="POST">
                                                <input type="hidden" name="match_id" value="<?php echo $match['id']; ?>">
                                                <input type="hidden" name="team1_id" value="<?php echo $match['team1_id']; ?>">
                                                <input type="hidden" name="team2_id" value="<?php echo $match['team2_id']; ?>">
                                                
                                                <td><span class="game-tag" style="background:#1e1b4b; color:#8b5cf6;"><?php echo htmlspecialchars($match['match_round']); ?></span></td>
                                                <td><strong style="color: #fff;"><?php echo htmlspecialchars($match['team1_name']); ?></strong></td>
                                                <td>
                                                    <input type="number" name="score1" value="<?php echo $match['team1_score']; ?>" min="0" style="width: 50px; text-align:center; background:#191b28; border:1px solid #2d334d; color:#fff; padding:4px; border-radius:4px;">
                                                    <span style="color:#64748b; margin: 0 5px;">X</span>
                                                    <input type="number" name="score2" value="<?php echo $match['team2_score']; ?>" min="0" style="width: 50px; text-align:center; background:#191b28; border:1px solid #2d334d; color:#fff; padding:4px; border-radius:4px;">
                                                </td>
                                                <td><strong style="color: #fff;"><?php echo htmlspecialchars($match['team2_name']); ?></strong></td>
                                                <td>
                                                    <?php if($match['match_status'] == 'finished'): ?>
                                                        <span style="color: #10b981; font-weight: bold;">✓ انتهت</span>
                                                    <?php else: ?>
                                                        <span style="color: #f59e0b; font-weight: bold;">⏳ مجدولة</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <button type="submit" name="update_score" class="submit-btn" style="padding: 5px 12px; font-size: 12px; margin-top:0;">حفظ النتيجة</button>
                                                </td>
                                            </form>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" style="text-align:center; color:#64748b; padding: 30px 0;">لا توجد مواجهات منشأة لهذه البطولة حتى الآن. اضغط زر "توليد قرعة" بالأعلى للبدء!</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; color: #64748b; padding: 40px; background: #11131e; border-radius: 8px; border: 1px dashed #222531;">
                        يرجى اختيار بطولة من القائمة أعلاه للبدء بالتحكم بقرعتها ومبارياتها.
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

</body>
</html>