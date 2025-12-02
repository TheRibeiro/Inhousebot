<?php
require_once '../../config/autoload.php';

header('Content-Type: application/json');

function logMatchApiError(string $message, array $context = []): void
{
    $parts = [];
    foreach ($context as $key => $value) {
        if (is_scalar($value) || $value === null) {
            $parts[] = "{$key}=" . (is_bool($value) ? ($value ? 'true' : 'false') : (string)$value);
        }
    }

    $suffix = $parts ? ' | ' . implode(' | ', $parts) : '';
    error_log('[MATCH_API] ' . $message . $suffix);
}

function jsonResponseSafe(array $payload, int $status = 200, array $context = []): void
{
    http_response_code($status);
    header('Content-Type: application/json');

    if ($status >= 400) {
        $message = $payload['error'] ?? ($payload['message'] ?? 'unknown error');
        logMatchApiError('API error response', array_merge($context, [
            'status' => $status,
            'message' => is_scalar($message) ? $message : 'non-scalar error'
        ]));
    }

    $json = json_encode($payload);
    if ($json === false) {
        $jsonError = json_last_error_msg();
        $responseStatus = 500;
        logMatchApiError('JSON encode failed', array_merge($context, [
            'status' => $responseStatus,
            'json_error' => $jsonError
        ]));

        http_response_code($responseStatus);
        $fallback = json_encode(['error' => 'Erro ao gerar resposta do chat: ' . $jsonError]) ?: '{"error":"Erro ao gerar resposta do chat."}';
        echo $fallback;
        exit;
    }

    echo $json;
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? null;
$matchId = $_POST['match_id'] ?? $_GET['match_id'] ?? null;
$user = getCurrentUser();

if (!$user) {
    jsonResponseSafe(
        ['error' => 'Sessão expirada ou não autenticado.'],
        401,
        ['action' => $action, 'match_id' => $matchId, 'user_id' => null]
    );
}

if (!$matchId) {
    jsonResponseSafe(
        ['error' => 'Match ID required'],
        400,
        ['action' => $action, 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
    );
}

try {
    $matchService = new MatchService($pdo);

    switch ($action) {
        case 'get_data':
            // Busca dados da sala (tenta trazer last_code_update se existir)
            try {
                $stmt = $pdo->prepare("SELECT room_code, voting_status, status, last_code_update FROM matches WHERE id = ?");
                $stmt->execute([$matchId]);
                $matchData = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                // Coluna pode não existir em bancos antigos; faz fallback sem ela
                $stmt = $pdo->prepare("SELECT room_code, voting_status, status FROM matches WHERE id = ?");
                $stmt->execute([$matchId]);
                $matchData = $stmt->fetch(PDO::FETCH_ASSOC);
                $matchData['last_code_update'] = null;
            }

            if (!$matchData) {
                jsonResponseSafe(
                    ['error' => 'Match not found'],
                    404,
                    ['action' => 'get_data', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
                );
            }

            // Já existe estatística salva?
            $stmtStats = $pdo->prepare("SELECT COUNT(*) FROM player_stats WHERE match_id = ?");
            $stmtStats->execute([$matchId]);
            $hasStats = $stmtStats->fetchColumn() > 0;

            // Busca mensagens (com filtro de data para evitar mensagens de partidas antigas com mesmo ID)
            $stmt = $pdo->prepare("
                SELECT mc.*, u.nickname
                FROM match_chat mc
                LEFT JOIN users u ON mc.user_id = u.id
                INNER JOIN matches m ON mc.match_id = m.id
                WHERE mc.match_id = ? AND mc.created_at >= m.created_at
                ORDER BY mc.created_at ASC
            ");
            $stmt->execute([$matchId]);
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Garante que messages é sempre um array
            if ($messages === false || $messages === null) {
                $messages = [];
            }

            // Busca Votos (com filtro de data para evitar votos de partidas antigas com mesmo ID)
            $stmt = $pdo->prepare("
                SELECT mv.*, u.nickname
                FROM match_votes mv
                JOIN users u ON mv.user_id = u.id
                INNER JOIN matches m ON mv.match_id = m.id
                WHERE mv.match_id = ? AND mv.created_at >= m.created_at
            ");
            $stmt->execute([$matchId]);
            $votes = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Contagem de votos
            $voteCounts = ['TIME_A' => 0, 'TIME_B' => 0, 'CANCEL' => 0];
            foreach ($votes as $v) {
                if (isset($voteCounts[$v['vote']])) {
                    $voteCounts[$v['vote']]++;
                }
            }

            // Busca canais do Discord (se existirem)
            $channelsStmt = $pdo->prepare("SELECT channel_id, channel_type FROM discord_active_channels WHERE match_id = ?");
            $channelsStmt->execute([$matchId]);
            $channels = $channelsStmt->fetchAll(PDO::FETCH_ASSOC);
            $voiceA = null;
            $voiceB = null;
            foreach ($channels as $ch) {
                $type = strtoupper($ch['channel_type'] ?? '');
                if (strpos($type, 'A') !== false) {
                    $voiceA = $ch['channel_id'];
                } elseif (strpos($type, 'B') !== false) {
                    $voiceB = $ch['channel_id'];
                }
            }

            jsonResponseSafe([
                    'room_code' => $matchData['room_code'],
                    'last_code_update' => $matchData['last_code_update'],
                    'voting_status' => $matchData['voting_status'],
                    'match_status' => $matchData['status'],
                    'messages' => $messages,
                    'votes' => $votes,
                    'vote_counts' => $voteCounts,
                    'current_user_id' => $user['id'],
                    'has_stats' => $hasStats,
                    'discord_channels' => [
                        'voice_a' => $voiceA,
                        'voice_b' => $voiceB
                    ]
                ],
                200,
                ['action' => 'get_data', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
            );
            break;

        case 'update_code':
            $newCode = trim($_POST['code'] ?? '');
            if (empty($newCode)) {
                jsonResponseSafe(
                    ['error' => 'Code empty'],
                    400,
                    ['action' => 'update_code', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
                );
            }

            try {
                $stmt = $pdo->prepare("UPDATE matches SET room_code = ?, last_code_update = NOW() WHERE id = ?");
                $stmt->execute([$newCode, $matchId]);
            } catch (PDOException $e) {
                // Fallback se a coluna last_code_update não existir
                $stmt = $pdo->prepare("UPDATE matches SET room_code = ? WHERE id = ?");
                $stmt->execute([$newCode, $matchId]);
            }

            $stmt = $pdo->prepare("INSERT INTO match_chat (match_id, message, type) VALUES (?, ?, 'system')");
            $who = $user['nickname'] ?? ('Usuário #' . $user['id']);
            $stmt->execute([$matchId, "$who atualizou o código da sala para: $newCode"]);

            jsonResponseSafe(
                ['success' => true],
                200,
                ['action' => 'update_code', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
            );
            break;

        case 'send_message':
            $message = trim($_POST['message'] ?? '');
            if (empty($message)) {
                jsonResponseSafe(
                    ['error' => 'Empty message'],
                    400,
                    ['action' => 'send_message', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
                );
            }
            
            $stmt = $pdo->prepare("INSERT INTO match_chat (match_id, user_id, message, type) VALUES (?, ?, ?, 'user')");
            $stmt->execute([$matchId, $user['id'], $message]);
            
            jsonResponseSafe(
                ['success' => true],
                200,
                ['action' => 'send_message', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
            );
            break;

        case 'vote':
            $vote = $_POST['vote'] ?? '';
            if (!in_array($vote, ['TIME_A', 'TIME_B', 'CANCEL'])) {
                jsonResponseSafe(
                    ['error' => 'Invalid vote'],
                    400,
                    ['action' => 'vote', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
                );
            }

            // Registra voto
            $stmt = $pdo->prepare("INSERT INTO match_votes (match_id, user_id, vote) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE vote = VALUES(vote)");
            $stmt->execute([$matchId, $user['id'], $vote]);

            // Verifica se atingiu 6 votos (com filtro de data para evitar contar votos antigos)
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM match_votes mv
                INNER JOIN matches m ON mv.match_id = m.id
                WHERE mv.match_id = ? AND mv.vote = ? AND mv.created_at >= m.created_at
            ");
            $stmt->execute([$matchId, $vote]);
            $count = $stmt->fetchColumn();

            if ($count >= 6) {
                if ($vote === 'CANCEL') {
                    // Status: canceled
                    $matchService->cancelMatch($matchId); // Usa o método do service para padronizar
                    $sysMsg = "Partida cancelada por votação da maioria.";
                } else {
                    // Finaliza e calcula ELO
                    $winner = ($vote === 'TIME_A') ? 'TIME_A' : 'TIME_B';
                    
                    // Atualiza status da partida
                    $stmt = $pdo->prepare("UPDATE matches SET status = 'FINALIZADA', voting_status = 'closed', winner_team = ? WHERE id = ?");
                    $stmt->execute([$winner, $matchId]);
                    
                    // CALCULA O NOVO RANKING (ELO)
                    $matchService->processElo($matchId, $winner);

                    $sysMsg = "Votação encerrada! Vencedor confirmado: " . ($winner == 'TIME_A' ? 'Time Verde' : 'Time Vermelho');
                }

                $stmt = $pdo->prepare("INSERT INTO match_chat (match_id, message, type) VALUES (?, ?, 'system')");
                $stmt->execute([$matchId, $sysMsg]);

                // CORREÇÃO: Limpar votos antigos após finalizar (chat pode ser mantido para histórico)
                // Aguarda um momento para garantir que a mensagem de sistema foi inserida
                $pdo->prepare("DELETE FROM match_votes WHERE match_id = ?")->execute([$matchId]);
            }
            jsonResponseSafe(
                ['success' => true],
                200,
                ['action' => 'vote', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
            );
            break;

        // --- AÇÕES DE ADMIN ---

        case 'admin_cancel':
            if (!$user['is_admin']) {
                jsonResponseSafe(
                    ['error' => 'Unauthorized'],
                    403,
                    ['action' => 'admin_cancel', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
                );
            }

            $matchService->cancelMatch($matchId); // Usa o método do service

            $stmt = $pdo->prepare("INSERT INTO match_chat (match_id, message, type) VALUES (?, ?, 'system')");
            $stmt->execute([$matchId, "ADMIN cancelou a partida manualmente."]);

            jsonResponseSafe(
                ['success' => true],
                200,
                ['action' => 'admin_cancel', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
            );
            break;

        case 'admin_finish':
            if (!$user['is_admin']) {
                jsonResponseSafe(
                    ['error' => 'Unauthorized'],
                    403,
                    ['action' => 'admin_finish', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
                );
            }

            $winner = $_POST['winner'] ?? '';
            if (!in_array($winner, ['TIME_A', 'TIME_B'])) {
                jsonResponseSafe(
                    ['error' => 'Vencedor inválido'],
                    400,
                    ['action' => 'admin_finish', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
                );
            }

            // Atualiza status da partida
            $stmt = $pdo->prepare("UPDATE matches SET status = 'FINALIZADA', voting_status = 'closed', winner_team = ? WHERE id = ?");
            $stmt->execute([$winner, $matchId]);

            // CALCULA O NOVO RANKING (ELO)
            $matchService->processElo($matchId, $winner);

            $winnerName = ($winner == 'TIME_A' ? 'Time Verde' : 'Time Vermelho');
            $stmt = $pdo->prepare("INSERT INTO match_chat (match_id, message, type) VALUES (?, ?, 'system')");
            $stmt->execute([$matchId, "ADMIN definiu o resultado: $winnerName Venceu."]);

            // CORREÇÃO: Limpar votos antigos após finalizar
            $pdo->prepare("DELETE FROM match_votes WHERE match_id = ?")->execute([$matchId]);

            jsonResponseSafe(
                ['success' => true],
                200,
                ['action' => 'admin_finish', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
            );
            break;

        case 'admin_retry_discord':
            if (!$user['is_admin']) {
                jsonResponseSafe(
                    ['error' => 'Unauthorized'],
                    403,
                    ['action' => 'admin_retry_discord', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
                );
            }

            $discordBot = new DiscordBotIntegration($pdo);
            $result = $discordBot->notifyMatchCreated($matchId);

            if ($result && isset($result['success']) && $result['success']) {
                $stmt = $pdo->prepare("INSERT INTO match_chat (match_id, message, type) VALUES (?, ?, 'system')");
                $stmt->execute([$matchId, "ADMIN recriou os canais do Discord."]);

                jsonResponseSafe(
                    ['success' => true, 'channels' => $result['channels'] ?? []],
                    200,
                    ['action' => 'admin_retry_discord', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
                );
            } else {
                jsonResponseSafe(
                    ['error' => 'Falha ao criar canais: ' . ($result['error'] ?? 'Erro desconhecido')],
                    500,
                    ['action' => 'admin_retry_discord', 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
                );
            }
            break;

        default:
            jsonResponseSafe(
                ['error' => 'Invalid action'],
                400,
                ['action' => $action, 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
            );
            break;
    }

} catch (Exception $e) {
    logMatchApiError('Unhandled exception', [
        'action' => $action,
        'match_id' => $matchId,
        'user_id' => $user['id'] ?? null,
        'error' => $e->getMessage()
    ]);

    jsonResponseSafe(
        ['error' => 'Erro DB: ' . $e->getMessage()],
        500,
        ['action' => $action, 'match_id' => $matchId, 'user_id' => $user['id'] ?? null]
    );
}
