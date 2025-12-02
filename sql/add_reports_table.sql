-- Tabela de denúncias (reports)
CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reported_player_id INT NULL,
    reported_player_name VARCHAR(255) NOT NULL,
    reason VARCHAR(100) NOT NULL,
    custom_reason VARCHAR(255) NULL,
    description TEXT NOT NULL,
    status ENUM('PENDENTE', 'EM_ANALISE', 'FINALIZADA') DEFAULT 'PENDENTE',
    reported_by_user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reported_player (reported_player_id),
    INDEX idx_status (status),
    INDEX idx_created (created_at),
    FOREIGN KEY (reported_by_user_id) REFERENCES users(id) ON DELETE CASCADE
);
