-- Script para limpar jogadores órfãos com status ALOCADO
-- Execute este script para liberar jogadores que ficaram presos em filas antigas

-- 1. Identificar jogadores órfãos (ALOCADO sem draft ativo ou match ativa)
SELECT
    qe.id,
    qe.user_id,
    u.nickname,
    qe.role,
    qe.status,
    qe.created_at,
    qe.queue_type,
    'ORFAO - Sem draft/match ativo' as motivo
FROM queue_entries qe
JOIN users u ON qe.user_id = u.id
WHERE qe.status = 'ALOCADO'
  AND qe.user_id NOT IN (
      -- Jogadores em drafts ativos
      SELECT captain_a_id FROM match_drafts WHERE status = 'IN_PROGRESS'
      UNION
      SELECT captain_b_id FROM match_drafts WHERE status = 'IN_PROGRESS'
      UNION
      SELECT JSON_EXTRACT(pool_json, CONCAT('$[', seq.n, ']'))
      FROM match_drafts
      CROSS JOIN (
          SELECT 0 AS n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4
          UNION SELECT 5 UNION SELECT 6 UNION SELECT 7
      ) seq
      WHERE status = 'IN_PROGRESS'
        AND JSON_EXTRACT(pool_json, CONCAT('$[', seq.n, ']')) IS NOT NULL
  )
  AND qe.user_id NOT IN (
      -- Jogadores em matches ativas
      SELECT user_id FROM match_players mp
      JOIN matches m ON mp.match_id = m.id
      WHERE m.status IN ('CRIADA', 'EM_ANDAMENTO', 'DRAFT')
  );

-- 2. Cancelar jogadores órfãos
-- ATENÇÃO: Este comando irá modificar os dados. Revise a query acima primeiro!

UPDATE queue_entries
SET status = 'CANCELADO'
WHERE status = 'ALOCADO'
  AND user_id NOT IN (
      -- Jogadores em drafts ativos
      SELECT captain_a_id FROM match_drafts WHERE status = 'IN_PROGRESS'
      UNION
      SELECT captain_b_id FROM match_drafts WHERE status = 'IN_PROGRESS'
      UNION
      SELECT JSON_EXTRACT(pool_json, CONCAT('$[', seq.n, ']'))
      FROM match_drafts
      CROSS JOIN (
          SELECT 0 AS n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4
          UNION SELECT 5 UNION SELECT 6 UNION SELECT 7
      ) seq
      WHERE status = 'IN_PROGRESS'
        AND JSON_EXTRACT(pool_json, CONCAT('$[', seq.n, ']')) IS NOT NULL
  )
  AND user_id NOT IN (
      -- Jogadores em matches ativas
      SELECT user_id FROM match_players mp
      JOIN matches m ON mp.match_id = m.id
      WHERE m.status IN ('CRIADA', 'EM_ANDAMENTO', 'DRAFT')
  );

-- 3. Verificar resultado
SELECT
    status,
    COUNT(*) as total,
    queue_type
FROM queue_entries
GROUP BY status, queue_type
ORDER BY queue_type, status;
