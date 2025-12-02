<?php

class ReportService
{
    private $pdo;
    private $reasons = [
        'TOXICIDADE',
        'OFENSA_VERBAL',
        'DESRESPEITO_PRECONCEITO',
        'AFK_TROLL',
        'HACK_TRAPACA',
        'OUTRO'
    ];

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function getReasons()
    {
        return $this->reasons;
    }

    public function createReport($reportedPlayerId, $reportedPlayerName, $reason, $customReason, $description, $reportedByUserId)
    {
        // Validações básicas
        if (empty($reportedPlayerName) || empty($reason) || empty($description)) {
            throw new Exception('Campos obrigatórios ausentes.');
        }
        if (strlen(trim($description)) < 15) {
            throw new Exception('Descrição muito curta.');
        }
        if (!in_array($reason, $this->reasons, true)) {
            throw new Exception('Motivo inválido.');
        }
        $stmt = $this->pdo->prepare("
            INSERT INTO reports (reported_player_id, reported_player_name, reason, custom_reason, description, reported_by_user_id)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $reportedPlayerId ?: null,
            $reportedPlayerName,
            $reason,
            $customReason,
            $description,
            $reportedByUserId
        ]);
    }

    public function listReports($filters = [])
    {
        $where = [];
        $params = [];

        if (!empty($filters['reason'])) {
            $where[] = 'reason = ?';
            $params[] = $filters['reason'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['reported_player_name'])) {
            $where[] = 'reported_player_name LIKE ?';
            $params[] = '%' . $filters['reported_player_name'] . '%';
        }

        $sql = "SELECT r.*, u.nickname AS reporter_nickname
                FROM reports r
                JOIN users u ON r.reported_by_user_id = u.id";
        if ($where) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY r.created_at DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
