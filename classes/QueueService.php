<?php

class QueueService
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function joinQueue($userId, $role, $queueType = 'RANQUEADA')
    {
        // Verificar se já está em QUALQUER fila
        if ($this->isUserInQueue($userId)) {
            return false;
        }

        $stmt = $this->pdo->prepare("INSERT INTO queue_entries (user_id, role, status, queue_type) VALUES (?, ?, 'EM_FILA', ?)");
        return $stmt->execute([$userId, $role, $queueType]);
    }

    public function leaveQueue($userId, $queueType = null)
    {
        if ($queueType) {
            $stmt = $this->pdo->prepare("UPDATE queue_entries SET status = 'CANCELADO' WHERE user_id = ? AND status = 'EM_FILA' AND queue_type = ?");
            return $stmt->execute([$userId, $queueType]);
        }
        $stmt = $this->pdo->prepare("UPDATE queue_entries SET status = 'CANCELADO' WHERE user_id = ? AND status = 'EM_FILA'");
        return $stmt->execute([$userId]);
    }

    public function isUserInQueue($userId, $queueType = null)
    {
        // 1. Check Queue (EM_FILA)
        if ($queueType) {
            $stmt = $this->pdo->prepare("SELECT id FROM queue_entries WHERE user_id = ? AND status = 'EM_FILA' AND queue_type = ?");
            $stmt->execute([$userId, $queueType]);
        } else {
            $stmt = $this->pdo->prepare("SELECT id FROM queue_entries WHERE user_id = ? AND status = 'EM_FILA'");
            $stmt->execute([$userId]);
        }
        if ($stmt->fetch()) return true;

        // 2. Check Active Draft (IN_PROGRESS)
        // User can be captain or in pool/teams
        // We can use DraftService::findUserActiveDraft logic here or a simplified query
        $stmt = $this->pdo->prepare("
            SELECT id FROM match_drafts 
            WHERE status = 'IN_PROGRESS' 
              AND (
                  captain_a_id = ? 
                  OR captain_b_id = ? 
                  OR JSON_CONTAINS(pool_json, ?) 
                  OR JSON_CONTAINS(team_a_picks, ?) 
                  OR JSON_CONTAINS(team_b_picks, ?)
              )
        ");
        $userIdJson = json_encode((int)$userId);
        $stmt->execute([$userId, $userId, $userIdJson, $userIdJson, $userIdJson]);
        if ($stmt->fetch()) return true;

        // 3. Check Active Match (CRIADA)
        // User in match_players of a match that is not finished
        $stmt = $this->pdo->prepare("
            SELECT mp.id 
            FROM match_players mp
            JOIN matches m ON mp.match_id = m.id
            WHERE mp.user_id = ? AND m.status = 'CRIADA'
        ");
        $stmt->execute([$userId]);
        if ($stmt->fetch()) return true;

        return false;
    }

    public function getQueueStatus($queueType = 'RANQUEADA')
    {
        $stmt = $this->pdo->prepare("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN role = 'GOLEIRO' THEN 1 ELSE 0 END) as goleiros,
            SUM(CASE WHEN role = 'LINHA' THEN 1 ELSE 0 END) as linha
            FROM queue_entries WHERE status = 'EM_FILA' AND queue_type = ?");
        $stmt->execute([$queueType]);
        return $stmt->fetch();
    }

    public function getQueuePlayers($queueType = 'RANQUEADA')
    {
        $stmt = $this->pdo->prepare("SELECT u.id as user_id, u.nickname, u.position, q.role, q.created_at
            FROM queue_entries q
            JOIN users u ON q.user_id = u.id
            WHERE q.status = 'EM_FILA' AND q.queue_type = ?
            ORDER BY q.created_at ASC");
        $stmt->execute([$queueType]);
        return $stmt->fetchAll();
    }

    // Retorna lista de IDs de usuários na fila para matchmaking
    public function getEligiblePlayers($queueType = 'RANQUEADA')
    {
        $stmt = $this->pdo->prepare("SELECT user_id, role FROM queue_entries WHERE status = 'EM_FILA' AND queue_type = ? ORDER BY created_at ASC");
        $stmt->execute([$queueType]);
        return $stmt->fetchAll();
    }

    public function cleanupStaleEntries($queueType = null, $maxMinutes = 10)
    {
        $query = "UPDATE queue_entries SET status = 'CANCELADO' WHERE status = 'EM_FILA' AND created_at <= DATE_SUB(NOW(), INTERVAL :minutes MINUTE)";
        $params = ['minutes' => $maxMinutes];
        if ($queueType) {
            $query .= " AND queue_type = :queue_type";
            $params['queue_type'] = $queueType;
        }
        $stmt = $this->pdo->prepare($query);
        return $stmt->execute($params);
    }

    public function markAsAllocated($userIds, $queueType = 'RANQUEADA')
    {
        if (empty($userIds)) {
            return;
        }
        $inQuery = implode(',', array_fill(0, count($userIds), '?'));
        $params = array_merge($userIds, [$queueType]);
        $stmt = $this->pdo->prepare("UPDATE queue_entries SET status = 'ALOCADO' WHERE user_id IN ($inQuery) AND status = 'EM_FILA' AND queue_type = ?");
        $stmt->execute($params);
    }

    public function clearQueue($queueType = null)
    {
        if ($queueType) {
            $stmt = $this->pdo->prepare("UPDATE queue_entries SET status = 'CANCELADO' WHERE status = 'EM_FILA' AND queue_type = ?");
            return $stmt->execute([$queueType]);
        }
        $stmt = $this->pdo->prepare("UPDATE queue_entries SET status = 'CANCELADO' WHERE status = 'EM_FILA'");
        return $stmt->execute();
    }

    public function removePlayerFromQueue($entryId)
    {
        $stmt = $this->pdo->prepare("UPDATE queue_entries SET status = 'CANCELADO' WHERE id = ? AND status = 'EM_FILA'");
        return $stmt->execute([$entryId]);
    }
}
