-- ==============================================
-- PASSO 1: Adicionar status DRAFT em matches
-- ==============================================
-- Execute este comando primeiro:

ALTER TABLE matches
MODIFY COLUMN status ENUM('DRAFT', 'CRIADA', 'FINALIZADA', 'CANCELADA') DEFAULT 'CRIADA';

-- ==============================================
-- PASSO 2: Criar tabela match_drafts
-- ==============================================
-- Depois execute este:

CREATE TABLE IF NOT EXISTS match_drafts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    match_id INT NOT NULL,
    captain_a_id INT NOT NULL,
    captain_b_id INT NOT NULL,
    pool_json TEXT NOT NULL,
    pick_order_json TEXT NOT NULL,
    current_pick INT DEFAULT 0,
    status ENUM('IN_PROGRESS', 'COMPLETED', 'CANCELLED') DEFAULT 'IN_PROGRESS',
    team_a_picks JSON,
    team_b_picks JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    FOREIGN KEY (captain_a_id) REFERENCES users(id),
    FOREIGN KEY (captain_b_id) REFERENCES users(id),
    INDEX idx_status (status),
    INDEX idx_match (match_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================
-- PASSO 3: Criar tabela draft_picks
-- ==============================================
-- Depois execute este:

CREATE TABLE IF NOT EXISTS draft_picks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    draft_id INT NOT NULL,
    pick_number INT NOT NULL,
    captain_id INT NOT NULL,
    player_id INT NOT NULL,
    team ENUM('TEAM_A', 'TEAM_B') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (draft_id) REFERENCES match_drafts(id) ON DELETE CASCADE,
    FOREIGN KEY (captain_id) REFERENCES users(id),
    FOREIGN KEY (player_id) REFERENCES users(id),
    INDEX idx_draft (draft_id),
    UNIQUE KEY unique_pick (draft_id, pick_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================
-- PASSO 4: Adicionar índice em queue_entries
-- ==============================================
-- Por último execute este:

ALTER TABLE queue_entries
ADD INDEX idx_status_role (status, role, created_at);

-- ==============================================
-- PASSO 5: Verificar instalação
-- ==============================================
-- Execute para confirmar que deu certo:

SHOW TABLES LIKE 'match_drafts';
SHOW TABLES LIKE 'draft_picks';
DESCRIBE matches;
