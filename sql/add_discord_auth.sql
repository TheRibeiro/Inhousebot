-- ============================================================
-- MIGRATION: Adiciona suporte para autenticação via Discord
-- ============================================================
--
-- Esta migration adiciona os campos necessários para permitir
-- login e vinculação de contas Discord, mantendo 100% de
-- compatibilidade com o sistema existente.
--
-- IMPORTANTE: Não remove nenhum campo existente!
-- ============================================================

-- Adiciona campos do Discord à tabela users
ALTER TABLE users
ADD COLUMN IF NOT EXISTS discord_id VARCHAR(20) NULL UNIQUE COMMENT 'ID único do Discord (snowflake)',
ADD COLUMN IF NOT EXISTS discord_username VARCHAR(100) NULL COMMENT 'Username do Discord no momento da vinculação',
ADD COLUMN IF NOT EXISTS discord_avatar VARCHAR(255) NULL COMMENT 'URL do avatar do Discord',
ADD COLUMN IF NOT EXISTS discord_linked_at TIMESTAMP NULL COMMENT 'Data/hora da vinculação do Discord';

-- Índice para otimizar buscas por discord_id
CREATE INDEX IF NOT EXISTS idx_discord_id ON users(discord_id);

-- ============================================================
-- NOTAS IMPORTANTES:
-- ============================================================
-- 1. discord_id é UNIQUE - um Discord só pode vincular a uma conta
-- 2. discord_id pode ser NULL - nem todo usuário precisa ter Discord
-- 3. Todos os campos existentes foram mantidos intactos
-- 4. O login tradicional (email/senha) continua funcionando normalmente
-- ============================================================
