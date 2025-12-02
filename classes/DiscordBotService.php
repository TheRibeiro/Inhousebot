<?php
/**
 * DiscordBotService.php
 * Gerenciamento de status e saúde do Discord bot
 */

class DiscordBotService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Atualiza heartbeat do bot
     */
    public function updateHeartbeat($status = 'ONLINE', $activeChannels = 0, $errorMessage = null) {
        $stmt = $this->pdo->prepare("
            UPDATE discord_bot_status
            SET status = ?,
                active_channels = ?,
                last_heartbeat = NOW(),
                error_message = ?
            WHERE id = 1
        ");

        return $stmt->execute([$status, $activeChannels, $errorMessage]);
    }

    /**
     * Busca status atual do bot
     */
    public function getStatus() {
        $stmt = $this->pdo->query("SELECT * FROM discord_bot_status WHERE id = 1");
        $status = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$status) {
            return [
                'status' => 'OFFLINE',
                'active_channels' => 0,
                'last_heartbeat' => null,
                'error_message' => null,
                'is_healthy' => false
            ];
        }

        // Considera saudável se heartbeat foi nos últimos 2 minutos
        $isHealthy = false;
        if ($status['last_heartbeat']) {
            $lastHeartbeat = strtotime($status['last_heartbeat']);
            $isHealthy = (time() - $lastHeartbeat) < 120; // 2 minutos
        }

        $status['is_healthy'] = $isHealthy;

        return $status;
    }

    /**
     * Registra canal ativo
     */
    public function registerChannel($channelId, $matchId, $channelType) {
        $stmt = $this->pdo->prepare("
            INSERT INTO discord_active_channels (channel_id, match_id, channel_type)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE match_id = ?, channel_type = ?
        ");

        return $stmt->execute([$channelId, $matchId, $channelType, $matchId, $channelType]);
    }

    /**
     * Remove canal
     */
    public function unregisterChannel($channelId) {
        $stmt = $this->pdo->prepare("DELETE FROM discord_active_channels WHERE channel_id = ?");
        return $stmt->execute([$channelId]);
    }

    /**
     * Busca canais ativos
     */
    public function getActiveChannels() {
        $stmt = $this->pdo->query("
            SELECT
                dac.*,
                m.status as match_status
            FROM discord_active_channels dac
            LEFT JOIN matches m ON dac.match_id = m.id
            ORDER BY dac.created_at DESC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Limpa canais órfãos (sem partida ou partida finalizada)
     */
    public function cleanupOrphanChannels() {
        $stmt = $this->pdo->prepare("
            DELETE dac FROM discord_active_channels dac
            LEFT JOIN matches m ON dac.match_id = m.id
            WHERE m.id IS NULL OR m.status IN ('FINALIZADA', 'CANCELADA')
        ");

        return $stmt->execute();
    }

    /**
     * Envia comando de reset/cleanup para o bot via webhook
     */
    public function sendCleanupCommand() {
        if (!defined('DISCORD_WEBHOOK_URL') || empty(DISCORD_WEBHOOK_URL)) {
            return ['success' => false, 'error' => 'Webhook não configurado'];
        }

        $payload = [
            'content' => null,
            'embeds' => [[
                'title' => '🔧 Cleanup Solicitado',
                'description' => 'Admin solicitou limpeza de canais via painel',
                'color' => 16776960, // Amarelo
                'timestamp' => date('c')
            ]]
        ];

        $ch = curl_init(DISCORD_WEBHOOK_URL);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            // Limpa canais órfãos do banco
            $this->cleanupOrphanChannels();
            return ['success' => true];
        }

        return ['success' => false, 'error' => 'Falha ao enviar comando', 'http_code' => $httpCode];
    }

    /**
     * Estatísticas de canais
     */
    public function getChannelStats() {
        $stmt = $this->pdo->query("
            SELECT
                channel_type,
                COUNT(*) as total
            FROM discord_active_channels
            GROUP BY channel_type
        ");

        $stats = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $stats[$row['channel_type']] = $row['total'];
        }

        return $stats;
    }
}
