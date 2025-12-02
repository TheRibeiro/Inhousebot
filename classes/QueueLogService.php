<?php
/**
 * QueueLogService.php
 * Serviço de logs de fila
 */

class QueueLogService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Registra entrada na fila
     */
    public function logJoin($userId, $queueType, $role) {
        $stmt = $this->pdo->prepare("
            INSERT INTO queue_logs (user_id, queue_type, action, role)
            VALUES (?, ?, 'JOINED', ?)
        ");

        return $stmt->execute([$userId, $queueType, $role]);
    }

    /**
     * Registra saída da fila
     */
    public function logLeave($userId, $queueType) {
        $stmt = $this->pdo->prepare("
            INSERT INTO queue_logs (user_id, queue_type, action)
            VALUES (?, ?, 'LEFT')
        ");

        return $stmt->execute([$userId, $queueType]);
    }

    /**
     * Registra remoção por admin
     */
    public function logRemovedByAdmin($userId, $queueType, $reason = null) {
        $stmt = $this->pdo->prepare("
            INSERT INTO queue_logs (user_id, queue_type, action, reason)
            VALUES (?, ?, 'REMOVED_BY_ADMIN', ?)
        ");

        return $stmt->execute([$userId, $queueType, $reason]);
    }

    /**
     * Registra bloqueio (falta de permissão)
     */
    public function logBlocked($userId, $queueType, $reason) {
        $stmt = $this->pdo->prepare("
            INSERT INTO queue_logs (user_id, queue_type, action, reason)
            VALUES (?, ?, 'BLOCKED', ?)
        ");

        return $stmt->execute([$userId, $queueType, $reason]);
    }

    /**
     * Busca logs recentes
     */
    public function getRecentLogs($queueType = null, $limit = 50) {
        $query = "
            SELECT
                ql.*,
                u.nickname,
                u.avatar
            FROM queue_logs ql
            LEFT JOIN users u ON ql.user_id = u.id
        ";

        if ($queueType) {
            $query .= " WHERE ql.queue_type = ?";
        }

        $query .= " ORDER BY ql.created_at DESC LIMIT ?";

        $stmt = $this->pdo->prepare($query);

        if ($queueType) {
            $stmt->execute([$queueType, $limit]);
        } else {
            $stmt->execute([$limit]);
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Busca logs de um usuário específico
     */
    public function getUserLogs($userId, $limit = 20) {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM queue_logs
            WHERE user_id = ?
            ORDER BY created_at DESC
            LIMIT ?
        ");

        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Estatísticas de bloqueios
     */
    public function getBlockedStats($queueType = 'LEAGUE') {
        $stmt = $this->pdo->prepare("
            SELECT
                COUNT(*) as total_blocks,
                COUNT(DISTINCT user_id) as unique_users
            FROM queue_logs
            WHERE queue_type = ? AND action = 'BLOCKED'
            AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ");

        $stmt->execute([$queueType]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
