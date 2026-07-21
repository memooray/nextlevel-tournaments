<?php
session_start();
require_once 'config.php';

$clientID = '120577923468-lkod0vqcb82c1g4rjavgd4p4pn89a7e3.apps.googleusercontent.com'; 
$clientSecret = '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'; // 👈 استبدلي هذا بالرمز الخاص بكِ
$redirectUri = 'http://localhost/nextlevel/google_auth.php'; 

if (isset($_GET['code'])) {
    $token_url = 'https://oauth2.googleapis.com/token';
    $post_data = [
        'code' => $_GET['code'],
        'client_id' => $clientID,
        'client_secret' => $clientSecret,
        'redirect_uri' => $redirectUri,
        'grant_type' => 'authorization_code'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $token_url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
    
    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    curl_close($ch);

    $token_data = json_decode($response, true);

    if (isset($token_data['access_token'])) {
        $access_token = $token_data['access_token'];

        $info_url = 'https://www.googleapis.com/oauth2/v2/userinfo';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $info_url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $access_token]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $user_info_response = curl_exec($ch);
        curl_close($ch);

        $google_account_info = json_decode($user_info_response, true);
        
        $email = $google_account_info['email'];
        $full_name = $google_account_info['name'];
        $profile_pic = $google_account_info['picture'];

        $check_stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $result = $check_stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            if ($user['status'] === 'banned') {
                echo "<div style='background:#0c0c0c; color:#ef4444; padding:50px; text-align:center; font-family:sans-serif;'>
                        <h2>❌ هذا الحساب محظور من دخول الموقع بقرار من الإدارة!</h2>
                        <a href='login_user.php' style='color:#fff;'>العودة لصفحة الدخول</a>
                      </div>";
                exit();
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_picture'] = $user['profile_picture'];
            $_SESSION['role'] = $user['role']; 
        } else {
            $role = 'user';
            $phone = ''; 
            
            $insert_stmt = $conn->prepare("INSERT INTO users (full_name, email, phone, profile_picture, role) VALUES (?, ?, ?, ?, ?)");
            $insert_stmt->bind_param("sssss", $full_name, $email, $phone, $profile_pic, $role);
            
            if ($insert_stmt->execute()) {
                $_SESSION['user_id'] = $insert_stmt->insert_id;
                $_SESSION['user_name'] = $full_name;
                $_SESSION['user_picture'] = $profile_pic;
                $_SESSION['role'] = $role; 
            }
            $insert_stmt->close();
        }
        $check_stmt->close();

        header("Location: index.php");
        exit();
    } else {
        echo "<h3>❌ حدث خطأ في الحصول على التوكن من جوجل.</h3>";
        if ($curl_error) {
            echo "<b>خطأ cURL:</b> " . $curl_error;
        } else {
            echo "<pre>"; print_r($token_data); echo "</pre>";
        }
        echo "<br><a href='login_user.php'>العودة لصفحة الدخول</a>";
    }
} else {
    $auth_url = 'https://accounts.google.com/o/oauth2/auth?client_id=' . $clientID . '&redirect_uri=' . urlencode($redirectUri) . '&response_type=code&scope=email%20profile';
    header('Location: ' . filter_var($auth_url, FILTER_SANITIZE_URL));
    exit();
}
?>