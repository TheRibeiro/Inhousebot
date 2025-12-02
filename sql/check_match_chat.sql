-- ============================================
-- Verificação: Tabela match_chat
-- ============================================

-- Verificar se a tabela existe
SELECT
    'Tabela match_chat existe!' as status,
    COUNT(*) as total_mensagens
FROM match_chat;

-- Verificar estrutura da tabela
DESCRIBE match_chat;

-- Ver últimas 10 mensagens
SELECT
    mc.id,
    mc.match_id,
    mc.user_id,
    mc.message,
    mc.type,
    mc.created_at,
    u.nickname
FROM match_chat mc
LEFT JOIN users u ON mc.user_id = u.id
ORDER BY mc.created_at DESC
LIMIT 10;

-- Verificar mensagens por partida
SELECT
    match_id,
    COUNT(*) as total_mensagens,
    MAX(created_at) as ultima_mensagem
FROM match_chat
GROUP BY match_id
ORDER BY match_id DESC;
