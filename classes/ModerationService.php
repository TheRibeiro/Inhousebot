<?php
/**
 * ModerationService.php
 * Serviço de moderação e gerenciamento de denúncias
 */

class ModerationService {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Busca reports com filtros
     */
    public function getReports($filters = []) {
        $query = "
            SELECT
                r.*,
                u_reporter.nickname AS reporter_name,
                u_reporter.email AS reporter_email,
                u_admin.nickname AS reviewed_by_name
            FROM reports r
            LEFT JOIN users u_reporter ON r.reported_by_user_id = u_reporter.id
            LEFT JOIN users u_admin ON r.reviewed_by_admin_id = u_admin.id
            WHERE 1=1
        ";

        $params = [];

        if (!empty($filters['status'])) {
            $query .= " AND r.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['reason'])) {
            $query .= " AND r.reason = ?";
            $params[] = $filters['reason'];
        }

        if (!empty($filters['player_name'])) {
            $query .= " AND r.reported_player_name LIKE ?";
            $params[] = "%{$filters['player_name']}%";
        }

        if (!empty($filters['date_from'])) {
            $query .= " AND DATE(r.created_at) >= ?";
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $query .= " AND DATE(r.created_at) <= ?";
            $params[] = $filters['date_to'];
        }

        $query .= " ORDER BY r.created_at DESC";

        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Atualiza status de um report
     */
    public function updateReportStatus($reportId, $status, $adminId, $adminNotes = null) {
        $stmt = $this->pdo->prepare("
            UPDATE reports
            SET status = ?,
                admin_notes = ?,
                reviewed_by_admin_id = ?,
                reviewed_at = NOW()
            WHERE id = ?
        ");

        $result = $stmt->execute([$status, $adminNotes, $adminId, $reportId]);

        if ($result) {
            $this->logModerationAction($adminId, 'REPORT_STATUS', null, $reportId, [
                'status' => $status,
                'notes' => $adminNotes
            ]);
        }

        return $result;
    }

    /**
     * Banir usuário
     */
    public function banUser($userId, $adminId, $reason) {
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET is_banned = 1,
                banned_at = NOW(),
                banned_by_admin_id = ?,
                ban_reason = ?
            WHERE id = ?
        ");

        $result = $stmt->execute([$adminId, $reason, $userId]);

        if ($result) {
            $this->logModerationAction($adminId, 'BAN_USER', $userId, null, ['reason' => $reason]);
        }

        return $result;
    }

    /**
     * Desbanir usuário
     */
    public function unbanUser($userId, $adminId) {
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET is_banned = 0,
                banned_at = NULL,
                banned_by_admin_id = NULL,
                ban_reason = NULL
            WHERE id = ?
        ");

        $result = $stmt->execute([$userId]);

        if ($result) {
            $this->logModerationAction($adminId, 'UNBAN_USER', $userId, null, []);
        }

        return $result;
    }

    /**
     * Registra ação de moderação
     */
    public function logModerationAction($adminId, $actionType, $targetUserId = null, $targetEntityId = null, $details = []) {
        // Normaliza action_type para caber no ENUM criado em add_admin_features.sql
        $allowed = [
            'BAN_USER',
            'UNBAN_USER',
            'RESET_PASSWORD',
            'UNLINK_DISCORD',
            'CLEAR_QUEUE',
            'CANCEL_MATCH',
            'FINISH_MATCH',
            'CANCEL_DRAFT',
            'UPDATE_USER',
            'REPROCESS_OCR'
        ];
        // Qualquer ação não prevista cai em REPROCESS_OCR para evitar truncamento/avisos
        if (!in_array($actionType, $allowed, true)) {
            $actionType = 'REPROCESS_OCR';
        }
        $stmt = $this->pdo->prepare("
            INSERT INTO moderation_logs (admin_id, action_type, target_user_id, target_entity_id, details)
            VALUES (?, ?, ?, ?, ?)
        ");

        return $stmt->execute([
            $adminId,
            $actionType,
            $targetUserId,
            $targetEntityId,
            json_encode($details)
        ]);
    }

    /**
     * Busca logs de moderação
     */
    public function getModerationLogs($limit = 100) {
        $stmt = $this->pdo->prepare("
            SELECT
                ml.*,
                u_admin.nickname AS admin_name,
                u_target.nickname AS target_user_name
            FROM moderation_logs ml
            LEFT JOIN users u_admin ON ml.admin_id = u_admin.id
            LEFT JOIN users u_target ON ml.target_user_id = u_target.id
            ORDER BY ml.created_at DESC
            LIMIT ?
        ");

        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Registra log de permissão
     */
    public function logPermissionChange($userId, $adminId, $permissionType, $oldValue, $newValue, $reason = null) {
        $stmt = $this->pdo->prepare("
            INSERT INTO permission_logs (user_id, admin_id, permission_type, old_value, new_value, reason)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        return $stmt->execute([$userId, $adminId, $permissionType, $oldValue, $newValue, $reason]);
    }

    /**
     * Busca logs de permissões
     */
    public function getPermissionLogs($userId = null, $limit = 50) {
        $query = "
            SELECT
                pl.*,
                u_user.nickname AS user_name,
                u_admin.nickname AS admin_name
            FROM permission_logs pl
            LEFT JOIN users u_user ON pl.user_id = u_user.id
            LEFT JOIN users u_admin ON pl.admin_id = u_admin.id
        ";

        if ($userId) {
            $query .= " WHERE pl.user_id = ?";
        }

        $query .= " ORDER BY pl.created_at DESC LIMIT ?";

        $stmt = $this->pdo->prepare($query);

        if ($userId) {
            $stmt->execute([$userId, $limit]);
        } else {
            $stmt->execute([$limit]);
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Reset de senha de usuário
     */
    public function resetUserPassword($userId, $adminId, $newPassword = null) {
        // Gera senha aleatória se não fornecida
        if (!$newPassword) {
            $newPassword = bin2hex(random_bytes(8));
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

        $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $result = $stmt->execute([$hashedPassword, $userId]);

        if ($result) {
            $this->logModerationAction($adminId, 'RESET_PASSWORD', $userId, null, []);
        }

        return ['success' => $result, 'new_password' => $newPassword];
    }

    /**
     * Desvincular Discord de um usuário (forçado por admin)
     */
    public function forceUnlinkDiscord($userId, $adminId) {
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET discord_id = NULL,
                discord_username = NULL,
                discord_avatar = NULL,
                discord_linked_at = NULL
            WHERE id = ?
        ");

        $result = $stmt->execute([$userId]);

        if ($result) {
            $this->logModerationAction($adminId, 'UNLINK_DISCORD', $userId, null, []);
        }

        return $result;
    }

    /**
     * Exportar usuários para CSV
     */
    public function exportUsersToCSV($filters = []) {
        $query = "SELECT id, nickname, email, mmr, position, is_admin, can_league_queue, is_banned, created_at FROM users WHERE 1=1";
        $params = [];

        if (!empty($filters['position'])) {
            $query .= " AND position = ?";
            $params[] = $filters['position'];
        }

        if (!empty($filters['is_banned'])) {
            $query .= " AND is_banned = ?";
            $params[] = $filters['is_banned'];
        }

        $query .= " ORDER BY id DESC";

        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Criar CSV em memória
        $output = fopen('php://temp', 'r+');

        // Header
        fputcsv($output, ['ID', 'Nickname', 'Email', 'MMR', 'Posição', 'Admin', 'Pode League', 'Banido', 'Criado em']);

        // Dados
        foreach ($users as $user) {
            fputcsv($output, [
                $user['id'],
                $user['nickname'],
                $user['email'],
                $user['mmr'],
                $user['position'] ?? 'Flex',
                $user['is_admin'] ? 'Sim' : 'Não',
                $user['can_league_queue'] ? 'Sim' : 'Não',
                $user['is_banned'] ? 'Sim' : 'Não',
                $user['created_at']
            ]);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv;
    }
}
