-- ============================================
-- ATUALIZAÇÃO COMPLETA DO SERVIDOR
-- Execute este SQL no phpMyAdmin do servidor
-- ============================================

-- PARTE 1: PERFIS PERSONALIZADOS
-- ============================================

-- Adicionar campos de bio e redes sociais
ALTER TABLE users ADD COLUMN IF NOT EXISTS bio TEXT NULL AFTER avatar;
ALTER TABLE users ADD COLUMN IF NOT EXISTS twitter_url VARCHAR(255) NULL AFTER bio;
ALTER TABLE users ADD COLUMN IF NOT EXISTS instagram_url VARCHAR(255) NULL AFTER twitter_url;
ALTER TABLE users ADD COLUMN IF NOT EXISTS twitch_url VARCHAR(255) NULL AFTER instagram_url;
ALTER TABLE users ADD COLUMN IF NOT EXISTS youtube_url VARCHAR(255) NULL AFTER twitch_url;
ALTER TABLE users ADD COLUMN IF NOT EXISTS discord_tag VARCHAR(100) NULL AFTER youtube_url;

-- Atualizar posições para sistema de futsal
ALTER TABLE users MODIFY COLUMN position ENUM('Goleiro', 'Fixo', 'Ala Def', 'Ala Of', 'Pivo') NULL;

-- Adicionar MMR se não existir
ALTER TABLE users ADD COLUMN IF NOT EXISTS mmr INT DEFAULT 1000 AFTER position;

-- PARTE 2: SISTEMA DE DRAFT
-- ============================================

-- Adicionar status DRAFT em matches
ALTER TABLE matches MODIFY COLUMN status ENUM('DRAFT', 'CRIADA', 'FINALIZADA', 'CANCELADA') DEFAULT 'CRIADA';

-- Criar tabela match_drafts
CREATE TABLE IF NOT EXISTS match_drafts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    match_id INT NOT NULL,
    captain_a_id INT NOT NULL COMMENT 'Primeiro goleiro (Capitão A)',
    captain_b_id INT NOT NULL COMMENT 'Segundo goleiro (Capitão B)',
    pool_json TEXT NOT NULL COMMENT 'Array JSON de IDs disponíveis para pick',
    pick_order_json TEXT NOT NULL COMMENT 'Array JSON com ordem [A,B,B,A,A,B,B,A]',
    current_pick INT DEFAULT 0 COMMENT 'Índice do pick atual (0-7)',
    status ENUM('IN_PROGRESS', 'COMPLETED', 'CANCELLED') DEFAULT 'IN_PROGRESS',
    team_a_picks JSON COMMENT 'IDs escolhidos pelo capitão A',
    team_b_picks JSON COMMENT 'IDs escolhidos pelo capitão B',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    pick_started_at TIMESTAMP NULL COMMENT 'Quando o pick atual começou',
    pick_deadline TIMESTAMP NULL COMMENT 'Deadline do pick (30s depois)',
    FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    FOREIGN KEY (captain_a_id) REFERENCES users(id),
    FOREIGN KEY (captain_b_id) REFERENCES users(id),
    INDEX idx_status (status),
    INDEX idx_match (match_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Criar tabela draft_picks (log de picks)
CREATE TABLE IF NOT EXISTS draft_picks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    draft_id INT NOT NULL,
    pick_number INT NOT NULL COMMENT 'Número do pick (0-7)',
    captain_id INT NOT NULL COMMENT 'Capitão que fez o pick',
    player_id INT NOT NULL COMMENT 'Jogador escolhido',
    team ENUM('TEAM_A', 'TEAM_B') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (draft_id) REFERENCES match_drafts(id) ON DELETE CASCADE,
    FOREIGN KEY (captain_id) REFERENCES users(id),
    FOREIGN KEY (player_id) REFERENCES users(id),
    INDEX idx_draft (draft_id),
    UNIQUE KEY unique_pick (draft_id, pick_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Adicionar índice na fila
ALTER TABLE queue_entries ADD INDEX IF NOT EXISTS idx_status_role (status, role, created_at);

-- ============================================
-- VERIFICAÇÃO
-- ============================================

-- Verificar se tudo foi criado
SELECT 'Perfis' as tipo, COUNT(*) as campos FROM information_schema.COLUMNS
WHERE TABLE_NAME = 'users' AND COLUMN_NAME IN ('bio', 'twitter_url', 'instagram_url')
UNION ALL
SELECT 'Draft tables' as tipo, COUNT(*) as campos FROM information_schema.TABLES
WHERE TABLE_NAME IN ('match_drafts', 'draft_picks')
UNION ALL
SELECT 'Status DRAFT' as tipo, COUNT(*) as campos FROM information_schema.COLUMNS
WHERE TABLE_NAME = 'matches' AND COLUMN_NAME = 'status' AND COLUMN_TYPE LIKE '%DRAFT%';

-- Mensagem final
SELECT '✅ Atualização completa! Agora faça upload dos arquivos PHP.' as mensagem;
