<?php
session_start();
require_once 'config.php';

$error_message = "";

// تحقق إذا كان الأدمن مسجل دخول مسبقاً، يحوله مباشرة للوحة التحكم
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: admin.php");
    exit();
}

// معالجة إرسال بيانات تسجيل الدخول
if (isset($_POST['submit_login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // 💡 افتراضياً: الحساب هو admin والرمز هو admin123 (تكدرين تغيريها من هنا أو تربطيها بالداتابيز)
    if ($username === "admin" && $password === "admin123") {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $username;
        header("Location: admin.php");
        exit();
    } else {
        $error_message = "❌ اسم المستخدم أو كلمة المرور غير صحيحة!";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول | Next Level</title>
    <!-- خط القاهرة الاحترافي -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;950&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Cairo', sans-serif;
        }

        body {
            background-color: #050505;
            color: #fff;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: radial-gradient(circle at center, #1c0909 0%, #050505 80%);
            padding: 20px;
        }

        /* حاوية الكارت الرئيسي لتسجيل الدخول */
        .login-card {
            background: #0d0d0d;
            border: 1px solid #222;
            width: 100%;
            max-width: 420px;
            padding: 40px 30px;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.7);
            text-align: center;
            transition: border-color 0.3s ease;
        }

        .login-card:hover {
            border-color: #ff4655;
        }

        /* شعار المنصة */
        .brand-logo {
            font-size: 28px;
            font-weight: 950;
            margin-bottom: 10px;
            letter-spacing: 1px;
        }

        .brand-logo span {
            color: #ff4655;
            text-shadow: 0 0 15px rgba(255, 70, 85, 0.4);
        }

        .subtitle {
            font-size: 14px;
            color: #888;
            margin-bottom: 35px;
        }

        /* حقول الإدخال */
        .form-group {
            margin-bottom: 25px;
            text-align: right;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #aaa;
            font-size: 13px;
            font-weight: 600;
        }

        .input-control {
            width: 100%;
            padding: 14px 16px;
            background: #141414;
            border: 1px solid #262626;
            border-radius: 8px;
            color: #fff;
            font-size: 15px;
            outline: none;
            transition: all 0.3s ease;
        }

        .input-control:focus {
            border-color: #ff4655;
            background: #161616;
            box-shadow: 0 0 12px rgba(255, 70, 85, 0.15);
        }

        /* زر الدخول النيون */
        .btn-login {
            width: 100%;
            padding: 14px;
            background: #ff4655;
            color: #fff;
            border: none;
            font-size: 16px;
            font-weight: 700;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(255, 70, 85, 0.2);
            margin-top: 10px;
        }

        .btn-login:hover {
            background: #b91c1c;
            box-shadow: 0 4px 20px rgba(255, 70, 85, 0.4);
            transform: translateY(-1px);
        }

        /* تنبيه الأخطاء */
        .alert-danger {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.2);
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 25px;
            text-align: center;
        }

        /* روابط إضافية بأسفل الكارت */
        .footer-links {
            margin-top: 25px;
            font-size: 13px;
        }

        .footer-links a {
            color: #666;
            text-decoration: none;
            transition: color 0.2s;
        }

        .footer-links a:hover {
            color: #fff;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <!-- لوجو المنصة -->
        <div class="brand-logo">NEXT LEVEL <span>PANEL</span></div>
        <div class="subtitle">لوحة الإدارة الآمنة للمنصة</div>

        <!-- عرض الخطأ إن وجد -->
        <?php if (!empty($error_message)): ?>
            <div class="alert-danger">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <!-- فورم تسجيل الدخول -->
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">اسم المستخدم (Username)</label>
                <input type="text" id="username" name="username" class="input-control" placeholder="اكتب اسم المستخدم هنا" required autocomplete="off">
            </div>

            <div class="form-group">
                <label for="password">كلمة المرور (Password)</label>
                <input type="password" id="password" name="password" class="input-control" placeholder="••••••••" required>
            </div>

            <button type="submit" name="submit_login" class="btn-login">تسجيل الدخول الآمن 🔒</button>
        </form>

        <div class="footer-links">
            <a href="index.php">← العودة للصفحة الرئيسية للبطولات</a>
        </div>
    </div>

</body>
</html>