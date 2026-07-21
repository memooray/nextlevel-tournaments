USE nextlevel_db;

-- إنشاء جدول حساب النقاط وجدول الصدارة
CREATE TABLE IF NOT EXISTS standings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT NOT NULL,
    team_id INT NOT NULL,
    matches_played INT DEFAULT 0,
    placement_points INT DEFAULT 0,
    kill_points INT DEFAULT 0,
    total_points INT DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
    FOREIGN KEY (team_id) REFERENCES registrations(id) ON DELETE CASCADE,
    UNIQUE KEY unique_tournament_team (tournament_id, team_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;