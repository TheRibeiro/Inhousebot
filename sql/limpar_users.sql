-- ============================================
-- SQL para Limpar Tabela Users
-- Mantém apenas usuários com ID de 2 a 12
-- ============================================

-- ATENÇÃO: Este script remove PERMANENTEMENTE dados!
-- Faça backup antes de executar!

-- Backup sugerido:
-- mysqldump -u root -p nome_do_banco users > backup_users_$(date +%Y%m%d_%H%M%S).sql

-- ============================================
-- INÍCIO DA LIMPEZA
-- ============================================

-- 1. Desabilitar verificações de foreign key temporariamente
SET FOREIGN_KEY_CHECKS = 0;

-- 2. Limpar dados relacionados aos usuários que serão deletados
-- (Evita erros de foreign key)

-- Limpar queue_entries de usuários que serão deletados
DELETE FROM queue_entries
WHERE user_id NOT IN (2,3,4,5,6,7,8,9,10,11,12);

-- Limpar match_players de usuários que serão deletados
DELETE FROM match_players
WHERE user_id NOT IN (2,3,4,5,6,7,8,9,10,11,12);

-- Limpar reports feitos POR usuários que serão deletados
DELETE FROM reports
WHERE reported_by_user_id NOT IN (2,3,4,5,6,7,8,9,10,11,12);

-- Limpar reports feitos CONTRA usuários que serão deletados
DELETE FROM reports
WHERE reported_user_id NOT IN (2,3,4,5,6,7,8,9,10,11,12);

-- Limpar draft_picks de usuários que serão deletados
DELETE FROM draft_picks
WHERE user_id NOT IN (2,3,4,5,6,7,8,9,10,11,12);

-- Limpar match_drafts onde os capitães serão deletados
DELETE FROM match_drafts
WHERE captain_a_id NOT IN (2,3,4,5,6,7,8,9,10,11,12)
   OR captain_b_id NOT IN (2,3,4,5,6,7,8,9,10,11,12);

-- Limpar user_stats de usuários que serão deletados
DELETE FROM user_stats
WHERE user_id NOT IN (2,3,4,5,6,7,8,9,10,11,12);

-- Limpar permission_logs de usuários que serão deletados
DELETE FROM permission_logs
WHERE user_id NOT IN (2,3,4,5,6,7,8,9,10,11,12);

-- Limpar moderation_logs de usuários que serão deletados (como alvo)
DELETE FROM moderation_logs
WHERE target_user_id NOT IN (2,3,4,5,6,7,8,9,10,11,12);

-- Limpar queue_logs de usuários que serão deletados
DELETE FROM queue_logs
WHERE user_id NOT IN (2,3,4,5,6,7,8,9,10,11,12);

-- Limpar match_chat de usuários que serão deletados
DELETE FROM match_chat
WHERE user_id NOT IN (2,3,4,5,6,7,8,9,10,11,12);

-- 3. DELETAR os usuários fora do range 2-12
DELETE FROM users
WHERE id NOT IN (2,3,4,5,6,7,8,9,10,11,12);

-- 4. Reabilitar verificações de foreign key
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- VERIFICAÇÃO
-- ============================================

-- Mostrar usuários restantes
SELECT id, nickname, email, is_admin, can_league_queue, created_at
FROM users
ORDER BY id ASC;

-- Mostrar contagem
SELECT COUNT(*) AS total_users_restantes FROM users;

-- ============================================
-- RESET AUTO_INCREMENT (OPCIONAL)
-- ============================================

-- Se quiser que o próximo usuário criado tenha ID 13:
-- ALTER TABLE users AUTO_INCREMENT = 13;

-- ============================================
-- INFORMAÇÕES
-- ============================================

-- Usuários mantidos: IDs 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12
-- Total: 11 usuários

-- Para reverter (se tiver backup):
-- mysql -u root -p nome_do_banco < backup_users_YYYYMMDD_HHMMSS.sql
