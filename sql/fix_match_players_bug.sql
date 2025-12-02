-- ============================================================================
-- SCRIPT DE CORREÇÃO: Bug de Jogadores Duplicados em Partidas
-- ============================================================================
--
-- PROBLEMA IDENTIFICADO:
-- - Múltiplos drafts estavam usando o mesmo match_id
-- - Isso causava inserções duplicadas na tabela match_players
-- - Resultado: partidas com 20+ jogadores ao invés de 10
--
-- CAUSA RAIZ:
-- - O método completeDraft() não limpava match_players antes de inserir
-- - Não havia constraint UNIQUE impedindo duplicação de (match_id, user_id)
--
-- SOLUÇÃO APLICADA:
-- 1. Adicionada limpeza no DraftService.php antes de inserir jogadores
-- 2. Adicionada validação para garantir exatamente 10 jogadores por partida
-- 3. Este script adiciona constraint UNIQUE no banco
-- 4. Este script limpa dados bugados existentes
--
-- ============================================================================

-- ============================================================================
-- PARTE 1: ANÁLISE DOS DADOS BUGADOS
-- ============================================================================

-- 1.1 Identificar partidas com mais de 10 jogadores
SELECT
    'PARTIDAS COM MAIS DE 10 JOGADORES:' as analise;

SELECT
    m.id as match_id,
    m.status,
    m.created_at,
    COUNT(mp.user_id) as total_players,
    SUM(CASE WHEN mp.team = 'TIME_A' THEN 1 ELSE 0 END) as time_a_count,
    SUM(CASE WHEN mp.team = 'TIME_B' THEN 1 ELSE 0 END) as time_b_count
FROM matches m
LEFT JOIN match_players mp ON m.id = mp.match_id
GROUP BY m.id, m.status, m.created_at
HAVING total_players > 10
ORDER BY m.id;

-- 1.2 Identificar partidas com jogadores duplicados (mesmo user_id aparecendo múltiplas vezes)
SELECT
    'PARTIDAS COM JOGADORES DUPLICADOS:' as analise;

SELECT
    match_id,
    user_id,
    COUNT(*) as vezes_duplicado
FROM match_players
GROUP BY match_id, user_id
HAVING vezes_duplicado > 1
ORDER BY match_id, vezes_duplicado DESC;

-- 1.3 Identificar match_ids que foram reutilizados em múltiplos drafts
SELECT
    'MATCH_IDS REUTILIZADOS EM MÚLTIPLOS DRAFTS:' as analise;

SELECT
    match_id,
    COUNT(*) as numero_drafts,
    GROUP_CONCAT(id ORDER BY id) as draft_ids,
    GROUP_CONCAT(status ORDER BY id) as draft_statuses,
    MIN(created_at) as primeiro_draft,
    MAX(created_at) as ultimo_draft
FROM match_drafts
GROUP BY match_id
HAVING numero_drafts > 1
ORDER BY match_id;

-- ============================================================================
-- PARTE 2: BACKUP DOS DADOS ANTES DA LIMPEZA
-- ============================================================================

-- Criar tabela de backup com os dados problemáticos
DROP TABLE IF EXISTS match_players_backup_bugados;

CREATE TABLE match_players_backup_bugados AS
SELECT
    mp.*,
    NOW() as backup_created_at,
    'Backup antes da correção do bug de jogadores duplicados' as motivo
FROM match_players mp
WHERE mp.match_id IN (
    -- Partidas com mais de 10 jogadores
    SELECT m.id
    FROM matches m
    LEFT JOIN match_players mp2 ON m.id = mp2.match_id
    GROUP BY m.id
    HAVING COUNT(mp2.user_id) > 10
)
OR (mp.match_id, mp.user_id) IN (
    -- Jogadores duplicados na mesma partida
    SELECT match_id, user_id
    FROM match_players
    GROUP BY match_id, user_id
    HAVING COUNT(*) > 1
);

SELECT
    CONCAT('Backup criado com ', COUNT(*), ' registros problemáticos') as resultado
FROM match_players_backup_bugados;

-- ============================================================================
-- PARTE 3: LIMPEZA DOS DADOS BUGADOS
-- ============================================================================

-- 3.1 Para partidas com jogadores duplicados, manter apenas a primeira ocorrência
-- Estratégia: Deletar todas as duplicatas exceto a de ID mais baixo

-- Criar tabela temporária com IDs a serem mantidos
DROP TEMPORARY TABLE IF EXISTS temp_keep_ids;

CREATE TEMPORARY TABLE temp_keep_ids AS
SELECT MIN(id) as id_to_keep
FROM match_players
GROUP BY match_id, user_id;

-- Deletar registros duplicados (manter apenas o de menor ID)
DELETE FROM match_players
WHERE id NOT IN (SELECT id_to_keep FROM temp_keep_ids);

SELECT
    CONCAT('Duplicatas removidas: ', ROW_COUNT(), ' registros deletados') as resultado;

-- 3.2 Para partidas que ainda têm mais de 10 jogadores após remover duplicatas,
--     precisamos de uma estratégia mais específica

-- Primeiro, vamos identificar essas partidas
DROP TEMPORARY TABLE IF EXISTS temp_overloaded_matches;

CREATE TEMPORARY TABLE temp_overloaded_matches AS
SELECT
    match_id,
    COUNT(*) as player_count
FROM match_players
GROUP BY match_id
HAVING player_count > 10;

-- Para essas partidas, vamos tentar identificar qual draft era o "correto"
-- baseado no draft mais recente que foi COMPLETED para aquele match_id

-- ATENÇÃO: Esta parte requer decisão manual em alguns casos
-- Por segurança, vamos apenas listar as partidas problemáticas

SELECT
    'PARTIDAS QUE AINDA TÊM MAIS DE 10 JOGADORES (REQUEREM REVISÃO MANUAL):' as aviso;

SELECT
    tom.match_id,
    tom.player_count as jogadores_atuais,
    m.status as match_status,
    m.created_at,
    (SELECT GROUP_CONCAT(CONCAT('Draft_', md.id, '(', md.status, ')') ORDER BY md.id)
     FROM match_drafts md
     WHERE md.match_id = tom.match_id) as drafts_associados
FROM temp_overloaded_matches tom
JOIN matches m ON tom.match_id = m.id
ORDER BY tom.match_id;

-- 3.3 Para partidas onde há múltiplos drafts COMPLETED, manter apenas os jogadores
--     do draft mais recente

-- Identificar partidas com múltiplos drafts completed
DROP TEMPORARY TABLE IF EXISTS temp_multi_draft_matches;

CREATE TEMPORARY TABLE temp_multi_draft_matches AS
SELECT
    match_id,
    MAX(id) as latest_draft_id
FROM match_drafts
WHERE status = 'COMPLETED'
GROUP BY match_id
HAVING COUNT(*) > 1;

-- Para cada uma dessas partidas, deletar os match_players e recriar baseado no draft correto
-- ATENÇÃO: Isso é perigoso se a partida já foi finalizada com estatísticas!
-- Vamos criar um relatório ao invés de executar automaticamente

SELECT
    'PARTIDAS QUE PRECISAM TER JOGADORES RECRIADOS DO DRAFT MAIS RECENTE:' as aviso;

SELECT
    tmdm.match_id,
    tmdm.latest_draft_id,
    m.status,
    md.created_at as draft_created_at,
    md.completed_at as draft_completed_at,
    (SELECT COUNT(*) FROM match_players WHERE match_id = tmdm.match_id) as current_player_count
FROM temp_multi_draft_matches tmdm
JOIN matches m ON tmdm.match_id = m.id
JOIN match_drafts md ON tmdm.latest_draft_id = md.id
WHERE m.status IN ('CRIADA', 'DRAFT');  -- Apenas partidas não finalizadas

-- ============================================================================
-- PARTE 4: ADICIONAR CONSTRAINTS DE SEGURANÇA
-- ============================================================================

-- 4.1 Verificar se já existe a constraint antes de adicionar
SELECT
    'Verificando constraints existentes...' as status;

SELECT
    CONSTRAINT_NAME,
    CONSTRAINT_TYPE
FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'match_players';

-- 4.2 Adicionar UNIQUE constraint em (match_id, user_id)
--     Isso impede que o mesmo jogador seja adicionado duas vezes na mesma partida

-- Primeiro, verificar se não há violações
SELECT
    'Verificando se há violações de unicidade antes de criar constraint...' as status;

SELECT
    match_id,
    user_id,
    COUNT(*) as duplicatas
FROM match_players
GROUP BY match_id, user_id
HAVING duplicatas > 1;

-- Se a query acima retornar 0 linhas, é seguro adicionar a constraint
-- DESCOMENTAR A LINHA ABAIXO APÓS GARANTIR QUE NÃO HÁ DUPLICATAS:
-- ALTER TABLE match_players ADD UNIQUE KEY unique_match_user (match_id, user_id);

-- Por segurança, não vamos executar automaticamente.
-- Execute manualmente após revisar os dados:
SELECT
    'PARA ADICIONAR A CONSTRAINT, EXECUTE MANUALMENTE:' as instrucao,
    'ALTER TABLE match_players ADD UNIQUE KEY unique_match_user (match_id, user_id);' as comando;

-- 4.3 Adicionar CHECK constraint para garantir que uma partida tenha no máximo 10 jogadores
--     Nota: MySQL 8.0.16+ suporta CHECK constraints

-- Esta constraint seria aplicada no nível da aplicação (já implementado no DraftService.php)
-- mas podemos criar uma trigger como camada adicional de segurança

DROP TRIGGER IF EXISTS before_insert_match_player_limit;

DELIMITER $$

CREATE TRIGGER before_insert_match_player_limit
BEFORE INSERT ON match_players
FOR EACH ROW
BEGIN
    DECLARE player_count INT;

    SELECT COUNT(*) INTO player_count
    FROM match_players
    WHERE match_id = NEW.match_id;

    IF player_count >= 10 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Erro: Partida já possui 10 jogadores. Não é possível adicionar mais.';
    END IF;
END$$

DELIMITER ;

SELECT
    'Trigger criada: before_insert_match_player_limit' as status,
    'Esta trigger impede adicionar mais de 10 jogadores em uma partida' as descricao;

-- ============================================================================
-- PARTE 5: VALIDAÇÃO FINAL
-- ============================================================================

SELECT
    'VALIDAÇÃO FINAL - RESUMO DO ESTADO ATUAL:' as status;

-- 5.1 Contar partidas por número de jogadores
SELECT
    player_count,
    COUNT(*) as num_partidas
FROM (
    SELECT
        match_id,
        COUNT(*) as player_count
    FROM match_players
    GROUP BY match_id
) as counts
GROUP BY player_count
ORDER BY player_count;

-- 5.2 Listar partidas que ainda têm problemas
SELECT
    'PARTIDAS QUE AINDA REQUEREM ATENÇÃO:' as aviso;

SELECT
    m.id as match_id,
    m.status,
    m.created_at,
    COUNT(mp.user_id) as total_players,
    SUM(CASE WHEN mp.team = 'TIME_A' THEN 1 ELSE 0 END) as time_a,
    SUM(CASE WHEN mp.team = 'TIME_B' THEN 1 ELSE 0 END) as time_b
FROM matches m
LEFT JOIN match_players mp ON m.id = mp.match_id
GROUP BY m.id, m.status, m.created_at
HAVING total_players != 10 OR total_players IS NULL
ORDER BY m.created_at DESC
LIMIT 20;

-- 5.3 Verificar integridade dos drafts
SELECT
    'DRAFTS COMPLETED COM PARTIDAS ASSOCIADAS:' as status;

SELECT
    md.id as draft_id,
    md.match_id,
    md.status as draft_status,
    m.status as match_status,
    (SELECT COUNT(*) FROM match_players WHERE match_id = md.match_id) as player_count,
    md.created_at,
    md.completed_at
FROM match_drafts md
JOIN matches m ON md.match_id = m.id
WHERE md.status = 'COMPLETED'
ORDER BY md.completed_at DESC
LIMIT 20;

-- ============================================================================
-- PARTE 6: SCRIPT DE LIMPEZA ESPECÍFICA (EXECUTAR MANUALMENTE SE NECESSÁRIO)
-- ============================================================================

-- Este procedimento limpa e reconstrói os jogadores de uma partida específica
-- baseado no draft mais recente

DELIMITER $$

DROP PROCEDURE IF EXISTS fix_match_players_from_draft$$

CREATE PROCEDURE fix_match_players_from_draft(IN p_match_id INT)
BEGIN
    DECLARE v_draft_id INT;
    DECLARE v_captain_a INT;
    DECLARE v_captain_b INT;
    DECLARE v_team_a_picks JSON;
    DECLARE v_team_b_picks JSON;

    -- Buscar o draft mais recente COMPLETED para esta partida
    SELECT
        id, captain_a_id, captain_b_id, team_a_picks, team_b_picks
    INTO
        v_draft_id, v_captain_a, v_captain_b, v_team_a_picks, v_team_b_picks
    FROM match_drafts
    WHERE match_id = p_match_id AND status = 'COMPLETED'
    ORDER BY completed_at DESC
    LIMIT 1;

    IF v_draft_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Nenhum draft COMPLETED encontrado para esta partida';
    END IF;

    -- Limpar jogadores existentes
    DELETE FROM match_players WHERE match_id = p_match_id;

    -- Inserir capitão A
    INSERT INTO match_players (match_id, user_id, team, role)
    VALUES (p_match_id, v_captain_a, 'TIME_A', 'GOLEIRO');

    -- Inserir capitão B
    INSERT INTO match_players (match_id, user_id, team, role)
    VALUES (p_match_id, v_captain_b, 'TIME_B', 'GOLEIRO');

    -- Inserir picks do Time A
    -- Nota: Requer MySQL 8.0+ para JSON_TABLE
    INSERT INTO match_players (match_id, user_id, team, role)
    SELECT
        p_match_id,
        player_id,
        'TIME_A',
        'LINHA'
    FROM JSON_TABLE(
        v_team_a_picks,
        '$[*]' COLUMNS(player_id INT PATH '$')
    ) as jt;

    -- Inserir picks do Time B
    INSERT INTO match_players (match_id, user_id, team, role)
    SELECT
        p_match_id,
        player_id,
        'TIME_B',
        'LINHA'
    FROM JSON_TABLE(
        v_team_b_picks,
        '$[*]' COLUMNS(player_id INT PATH '$')
    ) as jt;

    SELECT
        CONCAT('Partida ', p_match_id, ' corrigida com sucesso!') as resultado,
        CONCAT('Draft usado: ', v_draft_id) as draft_info,
        (SELECT COUNT(*) FROM match_players WHERE match_id = p_match_id) as total_jogadores;
END$$

DELIMITER ;

SELECT
    'Procedimento criado: fix_match_players_from_draft' as status,
    'Use: CALL fix_match_players_from_draft(<match_id>);' as uso;

-- ============================================================================
-- INSTRUÇÕES FINAIS
-- ============================================================================

SELECT '
============================================================================
INSTRUÇÕES PARA EXECUTAR ESTE SCRIPT:
============================================================================

1. BACKUP: Sempre faça backup completo antes de executar!
   mysqldump -u root -p blaiddsc_inhouse > backup_before_fix.sql

2. ANÁLISE: Execute as queries da PARTE 1 para entender o problema

3. BACKUP SELETIVO: A PARTE 2 cria backup dos dados problemáticos

4. LIMPEZA: A PARTE 3 remove duplicatas automáticas
   - Revise os resultados antes de prosseguir
   - Partidas com problemas complexos podem requerer intervenção manual

5. CONSTRAINTS: A PARTE 4 adiciona proteções
   - A constraint UNIQUE está comentada por segurança
   - Descomente após validar que não há duplicatas
   - A trigger é criada automaticamente

6. VALIDAÇÃO: A PARTE 5 mostra o estado final

7. CORREÇÃO MANUAL: Use o procedimento fix_match_players_from_draft()
   para corrigir partidas específicas:

   CALL fix_match_players_from_draft(1);  -- Corrige match_id 1

8. TESTE: Após executar, crie uma nova partida via draft e valide
   que ela é criada corretamente com exatamente 10 jogadores

============================================================================
' as instrucoes;
