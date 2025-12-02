<?php
/**
 * Integração Discord Bot
 * Integra o sistema PHP com o bot Discord para criar canais de voz automáticos
 */

class DiscordBotIntegration
{
    private $pdo;
    private $webhookUrl;
    private $secret;
    private $enabled;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;

        // Configuração do webhook (editar conforme seu deploy)
        $this->webhookUrl = getenv('DISCORD_WEBHOOK_URL') ?: 'http://localhost:3001';
        $this->secret = getenv('DISCORD_WEBHOOK_SECRET') ?: 'your_webhook_secret_here';
        $this->enabled = getenv('DISCORD_BOT_ENABLED') !== 'false'; // Ativado por padrão
    }

    /**
     * Notifica bot para criar canais quando partida é criada
     * Chamado automaticamente após draft ser concluído
     */
    public function notifyMatchCreated($matchId)
    {
        if (!$this->enabled) {
            error_log("[DISCORD] Bot desabilitado, pulando notificação");
            return false;
        }

        try {
            error_log("[DISCORD] Iniciando criação de canais para Match #$matchId");

            // Buscar dados da partida
            $matchData = $this->getMatchData($matchId);

            if (!$matchData) {
                error_log("[DISCORD] Match #$matchId não encontrado");
                return false;
            }

            // Montar payload
            $payload = [
                'match_id' => (int)$matchId,
                'expires_at' => (time() + (120 * 60)) * 1000, // 2 horas em milisegundos
                'queue_type' => $matchData['queue_type']
            ];

            // Enviar webhook
            $response = $this->sendWebhook('/webhook/partida-criada', $payload);

            if (isset($response['success']) && $response['success']) {
                error_log("[DISCORD] ✅ Canais criados para Match #$matchId");
                error_log("[DISCORD]    Team A: " . ($response['channels']['team_a']['name'] ?? 'N/A'));
                error_log("[DISCORD]    Team B: " . ($response['channels']['team_b']['name'] ?? 'N/A'));

                // Salvar IDs dos canais (opcional)
                $this->saveChannelIds($matchId, $response['channels']);

                return $response;
            } else {
                $errorMsg = $response['error'] ?? 'Erro desconhecido';
                error_log("[DISCORD] ❌ Erro ao criar canais: $errorMsg");
                return false;
            }

        } catch (Exception $e) {
            error_log("[DISCORD] Exception: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Notifica bot para deletar canais quando partida finaliza
     */
    public function notifyMatchFinished($matchId)
    {
        if (!$this->enabled) {
            return false;
        }

        try {
            error_log("[DISCORD] Deletando canais para Match #$matchId");

            $payload = ['match_id' => (int)$matchId];
            $response = $this->sendWebhook('/webhook/partida-finalizada', $payload);

            if (isset($response['success']) && $response['success']) {
                error_log("[DISCORD] ✅ Canais deletados para Match #$matchId");
                return true;
            } else {
                $errorMsg = $response['error'] ?? 'Erro desconhecido';
                error_log("[DISCORD] ❌ Erro ao deletar canais: $errorMsg");
                return false;
            }

        } catch (Exception $e) {
            error_log("[DISCORD] Exception: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Buscar dados da partida
     */
    private function getMatchData($matchId)
    {
        $stmt = $this->pdo->prepare("
            SELECT
                m.id,
                m.status,
                m.queue_type,
                d.captain_a_id,
                d.captain_b_id,
                d.team_a_picks,
                d.team_b_picks
            FROM matches m
            LEFT JOIN match_drafts d ON m.id = d.match_id
            WHERE m.id = ?
        ");
        $stmt->execute([$matchId]);
        $match = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$match) {
            return null;
        }

        // Decodificar picks
        $teamAPicks = json_decode($match['team_a_picks'] ?? '[]', true) ?: [];
        $teamBPicks = json_decode($match['team_b_picks'] ?? '[]', true) ?: [];

        return [
            'id' => $match['id'],
            'status' => $match['status'],
            'captain_a_id' => $match['captain_a_id'],
            'captain_b_id' => $match['captain_b_id'],
            'team_a_ids' => array_merge($teamAPicks, [$match['captain_a_id']]),
            'team_b_ids' => array_merge($teamBPicks, [$match['captain_b_id']]),
            'queue_type' => $match['queue_type'] ?? 'RANQUEADA'
        ];
    }

    /**
     * Buscar jogadores de um time com discord_id
     */
    private function getTeamPlayers($userIds, $captainId = null)
    {
        if (empty($userIds)) {
            return [];
        }

        // Garantir que capitão está na lista
        if ($captainId && !in_array($captainId, $userIds)) {
            $userIds[] = $captainId;
        }

        $userIds = array_unique(array_map('intval', $userIds));
        $inQuery = implode(',', array_fill(0, count($userIds), '?'));

        $stmt = $this->pdo->prepare("
            SELECT id, nickname, discord_id
            FROM users
            WHERE id IN ($inQuery)
        ");
        $stmt->execute($userIds);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Buscar jogador por ID
     */
    private function getPlayer($userId)
    {
        $stmt = $this->pdo->prepare("SELECT id, nickname, discord_id FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Verificar jogadores sem discord_id
     */
    private function checkMissingDiscordIds($teamA, $teamB)
    {
        $missing = [];

        foreach (array_merge($teamA, $teamB) as $player) {
            if (empty($player['discord_id']) || $player['discord_id'] === null) {
                $missing[] = $player['nickname'];
            }
        }

        return $missing;
    }

    /**
     * Formatar jogadores para enviar ao Discord
     */
    private function formatPlayersForDiscord($players)
    {
        return array_map(function($p) {
            return [
                'id' => (int)$p['id'],
                'nickname' => $p['nickname'],
                'discord_id' => $p['discord_id']
            ];
        }, $players);
    }

    /**
     * Enviar requisição HTTP para webhook
     */
    private function sendWebhook($endpoint, $payload)
    {
        $url = $this->webhookUrl . $endpoint;

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->secret
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            error_log("[DISCORD] cURL Error: $error");
            return ['success' => false, 'error' => "cURL Error: $error"];
        }

        if ($httpCode !== 200) {
            error_log("[DISCORD] HTTP $httpCode: $response");
            return ['success' => false, 'error' => "HTTP $httpCode: $response"];
        }

        $decoded = json_decode($response, true);

        if (!$decoded) {
            error_log("[DISCORD] Invalid JSON response: $response");
            return ['success' => false, 'error' => 'Invalid JSON response'];
        }

        return $decoded;
    }

    /**
     * Verificar se bot está disponível (health check)
     */
    public function checkBotHealth()
    {
        try {
            $ch = curl_init($this->webhookUrl . '/health');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200) {
                $data = json_decode($response, true);
                return [
                    'online' => true,
                    'bot' => $data['bot'] ?? 'Unknown'
                ];
            }

            return ['online' => false];

        } catch (Exception $e) {
            return ['online' => false, 'error' => $e->getMessage()];
        }
    }
}
