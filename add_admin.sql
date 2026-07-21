USE nextlevel_db;

-- 1. إنشاء جدول حسابات المدراء
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. إضافة حساب الأدمن الافتراضي (الباسورد مشفر بتقنية bcrypt الآمنة عالمياً)
-- اسم المستخدم: admin | الباسورد: next1234
INSERT INTO admins (username, password) 
VALUES ('admin', '$2y$10$7zB3rR8WJmWhG7qQxO0.Ougp/jK1V9YdPhLwS/iP6eLz6e56mKG2G')
ON DUPLICATE KEY UPDATE username=username;