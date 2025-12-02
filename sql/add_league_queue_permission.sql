-- Adiciona suporte à fila Leagues

-- Permissão no usuário
ALTER TABLE users
    ADD COLUMN can_league_queue TINYINT(1) NOT NULL DEFAULT 0 AFTER is_admin;

-- Tipo da fila no registro da fila
ALTER TABLE queue_entries
    ADD COLUMN queue_type ENUM('RANQUEADA', 'LEAGUE') NOT NULL DEFAULT 'RANQUEADA' AFTER status,
    ADD INDEX idx_queue_type_status (queue_type, status);
