<?php
session_start();
require_once 'config.php';

$error = "";

if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if ($user['status'] === 'banned') {
            $error = "❌ تم حظر حسابك من قبل الإدارة بسبب مخالفة الشروط!";
        } elseif (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_picture'] = $user['profile_picture'] ?? 'default_avatar.png';
            $_SESSION['role'] = $user['role'];

            header("Location: index.php");
            exit();
        } else {
            $error = "❌ كلمة المرور غير صحيحة!";
        }
    } else {
        $error = "❌ البريد الإلكتروني غير مسجل!";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تسجيل الدخول | Next Level</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;950&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { background: #050505; color: #fff; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .login-box { background: #0c0c0c; border: 1px solid #1c1c1c; padding: 40px; border-radius: 16px; width: 100%; max-width: 400px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .logo { font-size: 28px; font-weight: 950; text-align: center; margin-bottom: 5px; display: block; text-decoration: none; color: #fff;}
        .logo span { color: #ff4655; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-size: 14px; color: #aaa; font-weight: 600; }
        input { width: 100%; padding: 14px; background: #141414; border: 1px solid #222; border-radius: 8px; color: #fff; font-size: 15px; outline: none; transition: 0.3s; }
        input:focus { border-color: #ff4655; }
        .btn { width: 100%; padding: 14px; background: #ff4655; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.3s; margin-top: 10px; text-align: center; display: block; text-decoration: none; }
        .btn:hover { background: #b91c1c; }
        .btn-google { background: #fff; color: #000; display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 15px; }
        .btn-google:hover { background: #eee; }
        .btn-google img { width: 20px; }
        .divider { text-align: center; margin: 20px 0; color: #666; font-size: 14px; position: relative; }
        .divider::before, .divider::after { content: ""; position: absolute; top: 50%; width: 40%; height: 1px; background: #333; }
        .divider::before { right: 0; }
        .divider::after { left: 0; }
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
                <label>البريد الإلكتروني:</label>
                <input type="email" name="email" required autofocus>
            </div>
            <div class="form-group">
                <label>كلمة المرور:</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" name="login" class="btn">دخول</button>
        </form>

        <div class="divider">أو</div>

        <a href="google_auth.php" class="btn btn-google">
            <img src="https://upload.wikimedia.org/wikipedia/commons/c/c1/Google_%22G%22_logo.svg" alt="Google">
            تسجيل الدخول باستخدام جوجل
        </a>

        <div class="links">
            ليس لديك حساب؟ <a href="register_user.php">سجل الآن</a>
        </div>
    </div>
</body>
</html>