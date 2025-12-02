-- ============================================================
-- MIGRATION: Admin Features Enhancement
-- Adiciona tabelas para sistema avançado de administração
-- ============================================================

-- 1. Atualizar tabela de reports (denúncias)
ALTER TABLE reports
ADD COLUMN IF NOT EXISTS status ENUM('PENDENTE', 'EM_ANALISE', 'FINALIZADA') DEFAULT 'PENDENTE' AFTER description,
ADD COLUMN IF NOT EXISTS admin_notes TEXT NULL AFTER status,
ADD COLUMN IF NOT EXISTS reviewed_by_admin_id INT NULL AFTER admin_notes,
ADD COLUMN IF NOT EXISTS reviewed_at TIMESTAMP NULL AFTER reviewed_by_admin_id,
ADD INDEX IF NOT EXISTS idx_status (status),
ADD INDEX IF NOT EXISTS idx_reviewed_at (reviewed_at);

-- 2. Tabela de logs de alteração de permissões
CREATE TABLE IF NOT EXISTS permission_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    admin_id INT NOT NULL,
    permission_type ENUM('is_admin', 'can_league_queue') NOT NULL,
    old_value TINYINT(1) NOT NULL,
    new_value TINYINT(1) NOT NULL,
    reason TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_admin_id (admin_id),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabela de logs de ações de moderação
CREATE TABLE IF NOT EXISTS moderation_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action_type ENUM('BAN_USER', 'UNBAN_USER', 'RESET_PASSWORD', 'UNLINK_DISCORD', 'CLEAR_QUEUE', 'CANCEL_MATCH', 'FINISH_MATCH', 'CANCEL_DRAFT', 'UPDATE_USER', 'REPROCESS_OCR') NOT NULL,
    target_user_id INT NULL,
    target_entity_id INT NULL COMMENT 'ID da partida, draft, etc',
    details JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_id (admin_id),
    INDEX idx_action_type (action_type),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabela de logs de fila (queue logs)
CREATE TABLE IF NOT EXISTS queue_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    queue_type ENUM('RANQUEADA', 'LEAGUE') NOT NULL,
    action ENUM('JOINED', 'LEFT', 'REMOVED_BY_ADMIN', 'BLOCKED') NOT NULL,
    role ENUM('GOLEIRO', 'LINHA') NULL,
    reason TEXT NULL COMMENT 'Motivo se foi removido ou bloqueado',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_queue_type (queue_type),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabela de configurações do sistema
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    setting_type ENUM('STRING', 'INTEGER', 'BOOLEAN', 'JSON') DEFAULT 'STRING',
    description TEXT NULL,
    updated_by_admin_id INT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_setting_key (setting_key),
    FOREIGN KEY (updated_by_admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Inserir configurações padrão
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('draft_timeout_seconds', '60', 'INTEGER', 'Tempo limite para cada pick no draft (em segundos)'),
('queue_ranqueada_enabled', '1', 'BOOLEAN', 'Habilitar/desabilitar fila Ranqueada'),
('queue_league_enabled', '1', 'BOOLEAN', 'Habilitar/desabilitar fila Leagues'),
('banner_message', '', 'STRING', 'Mensagem de banner para todos os usuários'),
('banner_active', '0', 'BOOLEAN', 'Exibir banner de aviso'),
('maintenance_mode', '0', 'BOOLEAN', 'Modo de manutenção (bloqueia acesso ao sistema)')
ON DUPLICATE KEY UPDATE setting_key = setting_key;

-- 7. Adicionar campo de banimento aos usuários
ALTER TABLE users
ADD COLUMN IF NOT EXISTS is_banned TINYINT(1) DEFAULT 0 AFTER is_admin,
ADD COLUMN IF NOT EXISTS banned_at TIMESTAMP NULL AFTER is_banned,
ADD COLUMN IF NOT EXISTS banned_by_admin_id INT NULL AFTER banned_at,
ADD COLUMN IF NOT EXISTS ban_reason TEXT NULL AFTER banned_by_admin_id,
ADD INDEX IF NOT EXISTS idx_is_banned (is_banned);

-- 8. Tabela de heartbeat/status do Discord bot
CREATE TABLE IF NOT EXISTS discord_bot_status (
    id INT AUTO_INCREMENT PRIMARY KEY,
    status ENUM('ONLINE', 'OFFLINE', 'ERROR') NOT NULL DEFAULT 'OFFLINE',
    active_channels INT DEFAULT 0,
    last_heartbeat TIMESTAMP NULL,
    error_message TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inserir registro inicial de status do bot
INSERT INTO discord_bot_status (status, active_channels, last_heartbeat)
VALUES ('OFFLINE', 0, NULL)
ON DUPLICATE KEY UPDATE id = 1;

-- 9. Tabela de canais Discord ativos
CREATE TABLE IF NOT EXISTS discord_active_channels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    channel_id VARCHAR(100) NOT NULL UNIQUE,
    match_id INT NULL,
    channel_type ENUM('VOICE', 'TEXT') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_match_id (match_id),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- FIM DA MIGRATION
-- ============================================================
