USE nextlevel_db;

-- إنشاء جدول لإدارة المباريات والمواجهات
CREATE TABLE IF NOT EXISTS matches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT NOT NULL,
    team1_id INT NOT NULL,
    team2_id INT NOT NULL,
    team1_score INT DEFAULT 0,
    team2_score INT DEFAULT 0,
    match_round VARCHAR(50) DEFAULT 'دور الـ 16', -- مثال: دور الـ 8، النصف نهائي، النهائي
    match_time DATETIME NOT NULL,
    match_status VARCHAR(50) DEFAULT 'scheduled', -- scheduled (مجدولة), live (مباشر), finished (منتهية)
    winner_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
    FOREIGN KEY (team1_id) REFERENCES registrations(id) ON DELETE CASCADE,
    FOREIGN KEY (team2_id) REFERENCES registrations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;