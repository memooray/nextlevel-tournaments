<?php
session_start();
require_once 'config.php';

// جلب البطولات من قاعدة البيانات
$query = "SELECT * FROM tournaments ORDER BY id DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Next Level - منصة البطولات</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;950&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { background: #060606; color: #fff; padding-bottom: 50px; }
        
        header { display: flex; justify-content: space-between; align-items: center; padding: 15px 5%; border-bottom: 1px solid #1c1c1c; background: #0c0c0c; }
        .logo { font-size: 24px; font-weight: 950; text-decoration: none; color: #fff; }
        .logo span { color: #ff4655; }
        
        .nav-buttons { display: flex; gap: 12px; align-items: center; }
        
        /* تصميم صندوق الحساب الشخصي */
        .user-profile-box { display: flex; align-items: center; gap: 8px; background: #141414; padding: 6px 14px; border-radius: 30px; border: 1px solid #222; }
        .user-avatar { width: 28px; height: 28px; border-radius: 50%; object-fit: cover; border: 2px solid #ff4655; }
        .username { font-size: 14px; color: #fff; font-weight: 600; }

        .admin-link { background: #1c1c1c; color: #aaa; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-weight: bold; border: 1px solid #333; transition: 0.3s; font-size: 14px; }
        .admin-link:hover { color: #fff; border-color: #ff4655; }
        
        .logout-link { background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-weight: bold; border: 1px solid rgba(239, 68, 68, 0.2); transition: 0.3s; font-size: 14px; }
        .logout-link:hover { background: #ef4444; color: #fff; }

        .hero { text-align: center; padding: 60px 20px; background: radial-gradient(circle, rgba(255,70,85,0.1) 0%, rgba(6,6,6,1) 80%); }
        .hero h1 { font-size: 38px; font-weight: 950; margin-bottom: 10px; }
        .hero h1 span { color: #ff4655; }
        .hero p { color: #888; font-size: 16px; max-width: 600px; margin: 0 auto; }

        .container { max-width: 1200px; margin: 40px auto; padding: 0 20px; }
        .section-title { font-size: 22px; font-weight: 950; margin-bottom: 25px; border-right: 4px solid #ff4655; padding-right: 12px; }

        .tournaments-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 25px; }
        .card { background: #0e0e0e; border: 1px solid #1f1f1f; border-radius: 14px; overflow: hidden; transition: 0.3s; display: flex; flex-direction: column; justify-content: space-between; text-decoration: none; color: inherit; cursor: pointer; }
        .card:hover { border-color: #ff4655; transform: translateY(-5px); box-shadow: 0 10px 30px rgba(255, 46, 85, 0.15); }
        
        .card-header { padding: 20px; background: #141414; border-bottom: 1px solid #1f1f1f; }
        .card-tag { background: rgba(255, 70, 85, 0.1); color: #ff4655; font-size: 12px; font-weight: bold; padding: 4px 10px; border-radius: 4px; display: inline-block; margin-bottom: 10px; }
        .card-title { font-size: 20px; font-weight: 700; color: #fff; }

        .card-body { padding: 20px; flex-grow: 1; }
        .info-row { display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 14px; border-bottom: 1px dashed #222; padding-bottom: 8px; }
        .info-label { color: #777; }
        .info-value { color: #fff; font-weight: bold; }

        .card-footer { padding: 20px; background: #111; border-top: 1px solid #1f1f1f; }
        .btn-register { display: block; width: 100%; text-align: center; background: #ff4655; color: #fff; padding: 12px; border-radius: 8px; font-weight: bold; transition: 0.3s; }
        .card:hover .btn-register { background: #b91c1c; }

        .no-data { text-align: center; color: #666; padding: 50px; background: #0e0e0e; border-radius: 12px; border: 1px solid #1f1f1f; grid-column: 1 / -1; }
    </style>
</head>
<body>

    <header>
        <a href="index.php" class="logo">Next <span>Level</span></a>
        
        <div class="nav-buttons">
            <?php if (isset($_SESSION['user_id'])): ?>
                <!-- عرض بيانات الزبون مسجل الدخول -->
                <div class="user-profile-box">
                    <?php 
                    if (!empty($_SESSION['user_picture'])) {
                        $img_src = $_SESSION['user_picture'];
                        if (!filter_var($img_src, FILTER_VALIDATE_URL) && $img_src !== 'default_avatar.png') {
                            $img_src = 'uploads/' . $img_src;
                        }
                        echo '<img src="' . htmlspecialchars($img_src) . '" alt="avatar" class="user-avatar">';
                    } else {
                        echo '<span>👤</span>';
                    }
                    ?>
                    <span class="username"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                </div>

                <!-- 🔒 زر لوحة التحكم يظهر فقط إذا كان الحساب أدمن -->
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="admin_dashboard.php" class="admin-link" style="border-color: #ff4655; color: #ff4655;">لوحة التحكم 🛡️</a>
                <?php endif; ?>

                <a href="logout.php" class="logout-link">تسجيل الخروج 🚪</a>
            <?php else: ?>
                <!-- توجيه المستخدم لصفحة الدخول مالتك -->
                <a href="login_user.php" class="admin-link">تسجيل الدخول 🔑</a>
            <?php endif; ?>
        </div>
    </header>

    <section class="hero">
        <h1>منصة البطولات والرياضات الإلكترونية <span>Next Level</span></h1>
        <p>انضم لأقوى البطولات، تنافس مع أفضل اللاعبين، وحقق الفوز مع فريقك!</p>
    </section>

    <div class="container">
        <h2 class="section-title">🎮 البطولات المتاحة حالياً</h2>

        <div class="tournaments-grid">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <a href="tournament.php?id=<?php echo $row['id']; ?>" class="card">
                        <div>
                            <div class="card-header">
                                <span class="card-tag"><?php echo htmlspecialchars($row['game_type']); ?></span>
                                <h3 class="card-title"><?php echo htmlspecialchars($row['tournament_name']); ?></h3>
                            </div>
                            <div class="card-body">
                                <div class="info-row">
                                    <span class="info-label">نظام اللعب:</span>
                                    <span class="info-value"><?php echo ($row['tournament_type'] == 'ffa') ? 'فردي (FFA)' : 'فرق (Teams)'; ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">الحد الأقصى للمشاركين:</span>
                                    <span class="info-value"><?php echo htmlspecialchars($row['max_participants']); ?></span>
                                </div>
                                <?php if (!empty($row['description'])): ?>
                                    <div class="info-row">
                                        <span class="info-label">الجوائز والوصف:</span>
                                        <span class="info-value" style="color: #10b981;"><?php echo htmlspecialchars($row['description']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="card-footer">
                            <span class="btn-register">عرض التفاصيل والتسجيل 🚀</span>
                        </div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-data">
                    <h3>لا توجد أي بطولات متاحة حالياً ⌛</h3>
                    <p style="margin-top: 8px;">تابعنا قريباً لإطلاق بطولات جديدة!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>