<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

require_once 'config.php';

$selected_tournament = isset($_GET['tournament_id']) ? intval($_GET['tournament_id']) : 0;

// معالجة تحديث أو إدخال النقاط لفريق معين
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_points'])) {
    $t_id = intval($_POST['tournament_id']);
    $team_id = intval($_POST['team_id']);
    $played = intval($_POST['matches_played']);
    $placement = intval($_POST['placement_points']);
    $kills = intval($_POST['kill_points']);
    $total = $placement + $kills; // حساب مجموع النقاط تلقائياً

    // استخدام ON DUPLICATE KEY UPDATE لتحديث البيانات إذا كانت موجودة مسبقاً أو إنشائها إن لم توجد
    $stmt = $conn->prepare("INSERT INTO standings (tournament_id, team_id, matches_played, placement_points, kill_points, total_points) 
                            VALUES (?, ?, ?, ?, ?, ?) 
                            ON DUPLICATE KEY UPDATE matches_played = ?, placement_points = ?, kill_points = ?, total_points = ?");
    $stmt->bind_param("iiiiiiiiii", $t_id, $team_id, $played, $placement, $kills, $total, $played, $placement, $kills, $total);
    $stmt->execute();
    $stmt->close();
    
    header("Location: manage_standings.php?tournament_id=$t_id&msg=saved");
    exit();
}

// جلب جميع البطولات لعرضها في القائمة المنسدلة
$tournaments = $conn->query("SELECT * FROM tournaments ORDER BY id DESC");

// جلب الفرق المقبولة في البطولة المختارة مع جلب نقاطهم الحالية إن وجدت
$teams_list = [];
if ($selected_tournament > 0) {
    $query = "SELECT r.id AS team_id, r.team_name, 
                     IFNULL(s.matches_played, 0) AS matches_played, 
                     IFNULL(s.placement_points, 0) AS placement_points, 
                     IFNULL(s.kill_points, 0) AS kill_points, 
                     IFNULL(s.total_points, 0) AS total_points
              FROM registrations r
              LEFT JOIN standings s ON r.id = s.team_id AND s.tournament_id = ?
              WHERE r.tournament_id = ? AND r.status = 'approved'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $selected_tournament, $selected_tournament);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $teams_list[] = $row;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة جدول الصدارة | Next Level</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-style.css">
</head>
<body>

    <div class="admin-container">
        <!-- الشريط الجانبي الثابت والكامل للنظام -->
        <aside class="sidebar">
            <div class="sidebar-logo">NEXT<span>LEVEL</span> <small>النقاط</small></div>
            <nav class="sidebar-menu">
                <ul>
                    <li><a href="admin.php">الرئيسية (الإحصائيات)</a></li>
                    <li><a href="manage_matches.php">إدارة المباريات</a></li>
                    <li><a href="manage_standings.php" class="active">جدول الصدارة والنقاط</a></li>
                    <li><a href="index.php" target="_blank">الموقع الرئيسي</a></li>
                </ul>
            </nav>
            <div class="sidebar-footer"><a href="logout.php" class="logout-btn">تسجيل الخروج</a></div>
        </aside>

        <!-- المحتوى الرئيسي للملف -->
        <main class="main-content">
            <header class="content-header">
                <div class="welcome-text">
                    <h2>نظام إدارة وتقييد نقاط الفرق (Leaderboard) 🏆</h2>
                    <p>اختر البطولة لإدخال وتحديث نقاط الكيلز والمراكز للفرق المشاركة.</p>
                    
                    <?php if(isset($_GET['msg']) && $_GET['msg'] == 'saved'): ?>
                        <div style="background-color: rgba(16, 185, 129, 0.2); color: #10b981; padding: 10px; border-radius: 6px; margin-top: 15px; font-weight: bold; border: 1px solid #10b981;">
                            ✓ تم تحديث نقاط الفريق وحساب المجموع بنجاح!
                        </div>
                    <?php endif; ?>
                </div>
            </header>

            <div class="dashboard-body" style="display: block;">
                <!-- سلكتر اختيار البطولة -->
                <div class="form-container" style="max-width: 100%; margin-bottom: 25px;">
                    <h3>اختر البطولة المستهدفة</h3>
                    <form action="manage_standings.php" method="GET" class="admin-form" style="display: flex; gap: 15px; align-items: flex-end;">
                        <div class="form-group" style="flex: 1; margin-bottom: 0;">
                            <select name="tournament_id" onchange="this.form.submit()" style="margin-top: 0;">
                                <option value="0">-- اختر من البطولات المتاحة --</option>
                                <?php while($t = $tournaments->fetch_assoc()): ?>
                                    <option value="<?php echo $t['id']; ?>" <?php if($selected_tournament == $t['id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($t['tournament_name']); ?> (<?php echo htmlspecialchars($t['game_type']); ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </form>
                </div>

                <!-- جدول الفرق لإدخال النقاط حياً -->
                <?php if ($selected_tournament > 0): ?>
                    <div class="table-container" style="max-width: 100%;">
                        <h3>قائمة فرق البطولة المقبولة ونقاطها الحاليّة</h3>
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>اسم الفريق</th>
                                    <th>المباريات الملعوبة</th>
                                    <th>نقاط المركز (Placement)</th>
                                    <th>نقاط التصفية (Kills)</th>
                                    <th>المجموع الكلي</th>
                                    <th>حفظ الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($teams_list) > 0): ?>
                                    <?php foreach($teams_list as $team): ?>
                                        <tr>
                                            <form action="manage_standings.php?tournament_id=<?php echo $selected_tournament; ?>" method="POST">
                                                <input type="hidden" name="tournament_id" value="<?php echo $selected_tournament; ?>">
                                                <input type="hidden" name="team_id" value="<?php echo $team['team_id']; ?>">
                                                
                                                <td><strong><?php echo htmlspecialchars($team['team_name']); ?></strong></td>
                                                <td>
                                                    <input type="number" name="matches_played" value="<?php echo $team['matches_played']; ?>" min="0" style="width: 70px; padding: 5px; text-align: center; background: #191b28; border: 1px solid #2d334d; color: #fff; border-radius: 4px;">
                                                </td>
                                                <td>
                                                    <input type="number" name="placement_points" value="<?php echo $team['placement_points']; ?>" min="0" style="width: 80px; padding: 5px; text-align: center; background: #191b28; border: 1px solid #2d334d; color: #fff; border-radius: 4px;">
                                                </td>
                                                <td>
                                                    <input type="number" name="kill_points" value="<?php echo $team['kill_points']; ?>" min="0" style="width: 80px; padding: 5px; text-align: center; background: #191b28; border: 1px solid #2d334d; color: #fff; border-radius: 4px;">
                                                </td>
                                                <td>
                                                    <span style="font-size: 16px; font-weight: 900; color: #06b6d4;"><?php echo $team['total_points']; ?> نقطة</span>
                                                </td>
                                                <td>
                                                    <button type="submit" name="save_points" class="submit-btn" style="padding: 6px 15px; margin-top: 0; font-size: 13px;">تحديث النقاط</button>
                                                </td>
                                            </form>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" style="text-align:center; color:#64748b;">لا توجد فرق مقبولة (Approved) في هذه البطولة حتى الآن لتعديل نقاطها.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; color: #64748b; padding: 40px; background: #11131e; border-radius: 8px; border: 1px dashed #222531;">
                        يرجى تحديد واختيار بطولة من القائمة المنسدلة أعلاه لبدء رصد ونشر النقاط.
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

</body>
</html>