<?php
session_start();
require_once 'config.php';

$error = "";

if (isset($_POST['register'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];

    // التحقق من عدم وجود الإيميل مسبقاً
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        $error = "❌ البريد الإلكتروني مسجل مسبقاً!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $role = 'user'; // كل حساب جديد هو لاعب عادي
        $default_pic = 'default_avatar.png';

        $stmt = $conn->prepare("INSERT INTO users (full_name, email, phone, password, profile_picture, role) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $full_name, $email, $phone, $hashed_password, $default_pic, $role);
        
        if ($stmt->execute()) {
            $_SESSION['user_id'] = $stmt->insert_id;
            $_SESSION['user_name'] = $full_name;
            $_SESSION['user_picture'] = $default_pic;
            $_SESSION['role'] = $role;

            header("Location: index.php");
            exit();
        } else {
            $error = "❌ حدث خطأ أثناء التسجيل.";
        }
        $stmt->close();
    }
    $check_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إنشاء حساب | Next Level</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;950&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { background: #050505; color: #fff; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px;}
        .login-box { background: #0c0c0c; border: 1px solid #1c1c1c; padding: 40px; border-radius: 16px; width: 100%; max-width: 400px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .logo { font-size: 28px; font-weight: 950; text-align: center; margin-bottom: 5px; display: block; text-decoration: none; color: #fff;}
        .logo span { color: #ff4655; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-size: 14px; color: #aaa; font-weight: 600; }
        input { width: 100%; padding: 12px; background: #141414; border: 1px solid #222; border-radius: 8px; color: #fff; font-size: 14px; outline: none; transition: 0.3s; }
        input:focus { border-color: #ff4655; }
        .btn { width: 100%; padding: 14px; background: #ff4655; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.3s; margin-top: 10px; }
        .btn:hover { background: #b91c1c; }
        .error { background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid #ef4444; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; font-weight: bold; }
        .links { text-align: center; margin-top: 20px; font-size: 14px; }
        .links a { color: #ff4655; text-decoration: none; }
    </style>
</head>
<body>
    <div class="login-box">
        <a href="index.php" class="logo">Next <span>Level</span></a>
        <br>
        <?php if (!empty($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>الاسم الكامل:</label>
                <input type="text" name="full_name" required autofocus>
            </div>
            <div class="form-group">
                <label>البريد الإلكتروني:</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>رقم الواتساب:</label>
                <input type="tel" name="phone" required>
            </div>
            <div class="form-group">
                <label>كلمة المرور:</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" name="register" class="btn">إنشاء حساب</button>
        </form>
        <div class="links">
            لديك حساب بالفعل؟ <a href="login_user.php">سجل الدخول</a>
        </div>
    </div>
</body>
</html>