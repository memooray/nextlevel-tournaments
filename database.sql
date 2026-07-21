-- 1. إنشاء قاعدة البيانات باسم المنصة
CREATE DATABASE IF NOT EXISTS nextlevel_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nextlevel_db;

-- 2. جدول تخزين بيانات البطولات
CREATE TABLE IF NOT EXISTS tournaments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_name VARCHAR(255) NOT NULL,
    game_type VARCHAR(100) NOT NULL,
    prize_pool VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    status VARCHAR(50) DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. جدول تخزين بيانات الفرق المسجلة في البطولات
CREATE TABLE IF NOT EXISTS registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT NOT NULL,
    team_name VARCHAR(255) NOT NULL,
    leader_name VARCHAR(255) NOT NULL,
    leader_phone VARCHAR(50) NOT NULL,
    status VARCHAR(50) DEFAULT 'pending',
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;