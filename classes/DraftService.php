<?php

class DraftService
{
    private $pdo;
    private $debug = true; // ATIVAR LOGS

    // ABBAABBA pick order (A = captain A, B = captain B)
    const PICK_ORDER = ['A', 'B', 'B', 'A', 'A', 'B', 'B', 'A'];
    const TOTAL_PICKS = 8;
    const PICK_TIMEOUT_SECONDS = 30;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Debug log
     */
    private function log($message, $data = null)
    {
        if (!$this->debug) return;

        $logMessage = "[DRAFT] " . $message;
        if ($data !== null) {
            $logMessage .= " | Data: " . json_encode($data);
        }
        error_log($logMessage);
    }

    /**
     * Creates a new draft from queue when 10 players are ready
     * Returns draft_id or false on failure
     */
    public function createDraft($queuePlayers, $queueType = null)
    {
        $queueType = $queueType ? strtoupper($queueType) : null;
        $this->log("createDraft iniciado", [
            'player_count' => count($queuePlayers),
            'queue_type' => $queueType
        ]);

        $userIds = array_map(fn($p) => (int)$p['user_id'], $queuePlayers);
        if (count($userIds) !== 10) {
            $this->log("ERRO: Quantidade de jogadores inesperada", ['count' => count($userIds)]);
            return false;
        }

        try {
            $this->pdo->beginTransaction();

            // 0. Revalida fila com lock para evitar corridas
            $inQuery = implode(',', array_fill(0, count($userIds), '?'));
            $lockParams = $userIds;
            $queueClause = '';
            if ($queueType) {
                $queueClause = " AND queue_type = ?";
                $lockParams[] = $queueType;
            }

            $lockStmt = $this->pdo->prepare("
                SELECT user_id, role, created_at
                FROM queue_entries
                WHERE user_id IN ($inQuery)
                  AND status = 'EM_FILA'
                  $queueClause
                ORDER BY created_at ASC
                FOR UPDATE
            ");
            $lockStmt->execute($lockParams);
            $lockedPlayers = $lockStmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($lockedPlayers) !== count($queuePlayers)) {
                $this->log("ERRO: Entradas na fila mudaram antes de criar o draft", [
                    'esperado' => count($queuePlayers),
                    'bloqueados' => count($lockedPlayers)
                ]);
                $this->pdo->rollBack();
                return false;
            }

            // Validate we have exactly 2 goalkeepers and 8 line players usando dados bloqueados
            $goalkeepers = array_values(array_filter($lockedPlayers, fn($p) => $p['role'] === 'GOLEIRO'));
            $linePlayers = array_values(array_filter($lockedPlayers, fn($p) => $p['role'] === 'LINHA'));

            $this->log("Jogadores separados", [
                'gk_count' => count($goalkeepers),
                'line_count' => count($linePlayers)
            ]);

            if (count($goalkeepers) !== 2 || count($linePlayers) !== 8) {
                $this->log("ERRO: Quantidade incorreta de jogadores após lock");
                $this->pdo->rollBack();
                return false;
            }

            // 1. Create match with DRAFT status
            $stmt = $this->pdo->prepare("INSERT INTO matches (status, created_at, queue_type) VALUES ('DRAFT', NOW(), ?)");
            $stmt->execute([$queueType ?: 'RANQUEADA']);
            $matchId = $this->pdo->lastInsertId();
            $this->log("Match criado", ['match_id' => $matchId]);

            // CORREÇÃO: Limpar dados antigos de chat e votos caso este match_id tenha sido reutilizado
            $this->pdo->prepare("DELETE FROM match_chat WHERE match_id = ?")->execute([$matchId]);
            $this->pdo->prepare("DELETE FROM match_votes WHERE match_id = ?")->execute([$matchId]);
            $this->log("Limpeza preventiva de dados antigos", ['match_id' => $matchId]);

            // 2. Determine captains (first 2 goalkeepers by queue entry time)
            $gkArray = array_values($goalkeepers);
            $captainA = (int)$gkArray[0]['user_id'];
            $captainB = (int)$gkArray[1]['user_id'];
            $this->log("Capitães definidos", ['captain_a' => $captainA, 'captain_b' => $captainB]);

            // 3. Build pool (8 line players only, captains auto-assigned to teams)
            $pool = array_map(fn($p) => (int)$p['user_id'], array_values($linePlayers));
            $this->log("Pool criada", ['pool' => $pool]);

            // CORREÇÃO 1: Validar que pool não está vazia
            if (empty($pool)) {
                throw new Exception("Pool vazia - sem jogadores de linha");
            }

            // CORREÇÃO 2: Validar que todos os IDs existem na tabela users
            $inQuery = implode(',', array_fill(0, count($pool), '?'));
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM users WHERE id IN ($inQuery)");
            $stmt->execute($pool);
            $userCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

            if ($userCount != count($pool)) {
                $this->log("ERRO: Alguns usuários do pool não existem no banco", [
                    'expected' => count($pool),
                    'found' => $userCount
                ]);
                throw new Exception("Usuários da pool não encontrados no banco");
            }

            // 4. Create draft record WITH TIMER
            // CORREÇÃO 3: Usar UNIX_TIMESTAMP para garantir timezone correto
            $stmt = $this->pdo->prepare("
                INSERT INTO match_drafts
                (match_id, captain_a_id, captain_b_id, pool_json, pick_order_json, current_pick, team_a_picks, team_b_picks, pick_started_at, pick_deadline)
                VALUES (?, ?, ?, ?, ?, 0, '[]', '[]', NOW(), DATE_ADD(NOW(), INTERVAL ? SECOND))
            ");

            $poolJson = json_encode($pool);
            $orderJson = json_encode(self::PICK_ORDER);

            $this->log("Salvando draft", [
                'pool_json' => $poolJson,
                'order_json' => $orderJson,
                'timeout' => self::PICK_TIMEOUT_SECONDS
            ]);

            $stmt->execute([
                $matchId,
                $captainA,
                $captainB,
                $poolJson,
                $orderJson,
                self::PICK_TIMEOUT_SECONDS
            ]);

            $draftId = $this->pdo->lastInsertId();
            $this->log("Draft criado com sucesso", ['draft_id' => $draftId]);

            // 5. Mark queue entries as ALOCADO (reserved for this draft)
            $allocatedIds = array_merge([$captainA, $captainB], $pool);
            $inQuery = implode(',', array_fill(0, count($allocatedIds), '?'));

            $queueFilter = '';
            $updateParams = $allocatedIds;
            if ($queueType) {
                $queueFilter = " AND queue_type = ?";
                $updateParams[] = $queueType;
            }

            $stmt = $this->pdo->prepare("
                DELETE FROM queue_entries
                WHERE user_id IN ($inQuery) AND status = 'EM_FILA' $queueFilter
            ");
            $stmt->execute($updateParams);

            $this->pdo->commit();
            $this->log("Draft finalizado e commitado");

            return [
                'draft_id' => $draftId,
                'match_id' => $matchId
            ];

        } catch (Exception $e) {
            $this->pdo->rollBack();
            $this->log("ERRO ao criar draft: " . $e->getMessage());
            error_log("Draft creation failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Gets current draft state for display
     */
    public function getDraftState($draftId, $userId = null)
    {
        $this->log("getDraftState chamado", ['draft_id' => $draftId, 'user_id' => $userId]);

        $stmt = $this->pdo->prepare("
            SELECT
                d.id, d.match_id, d.captain_a_id, d.captain_b_id,
                d.pool_json, d.pick_order_json, d.current_pick, d.status,
                d.team_a_picks, d.team_b_picks,
                d.pick_started_at, d.pick_deadline,
                ua.nickname as captain_a_name,
                ub.nickname as captain_b_name,
                UNIX_TIMESTAMP(d.pick_deadline) as deadline_timestamp,
                UNIX_TIMESTAMP(NOW()) as now_timestamp
            FROM match_drafts d
            JOIN users ua ON d.captain_a_id = ua.id
            JOIN users ub ON d.captain_b_id = ub.id
            WHERE d.id = ?
        ");
        $stmt->execute([$draftId]);
        $draft = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$draft) {
            $this->log("ERRO: Draft não encontrado", ['draft_id' => $draftId]);
            return null;
        }

        $this->log("Draft encontrado", [
            'status' => $draft['status'],
            'current_pick' => $draft['current_pick'],
            'deadline' => $draft['pick_deadline'],
            'deadline_ts' => $draft['deadline_timestamp'],
            'now_ts' => $draft['now_timestamp']
        ]);

        // Check for timeout and auto-pick if needed
        if ($draft['status'] === 'IN_PROGRESS' && $draft['deadline_timestamp']) {
            $timeRemaining = (int)$draft['deadline_timestamp'] - (int)$draft['now_timestamp'];

            $this->log("Timer check", [
                'deadline_ts' => $draft['deadline_timestamp'],
                'now_ts' => $draft['now_timestamp'],
                'remaining' => $timeRemaining
            ]);

            if ($timeRemaining <= 0) {
                $this->log("TIMEOUT! Auto-pick será executado");
                // Timeout! Auto-pick random player
                $this->autoPickRandom($draftId);

                // Reload draft state after auto-pick
                return $this->getDraftState($draftId, $userId);
            }
        }

        // Decode JSON fields
        $pool = json_decode($draft['pool_json'], true) ?: [];
        $pickOrder = json_decode($draft['pick_order_json'], true);
        $teamAPicks = json_decode($draft['team_a_picks'], true) ?: [];
        $teamBPicks = json_decode($draft['team_b_picks'], true) ?: [];

        $this->log("JSON decoded", [
            'pool_count' => count($pool),
            'team_a_count' => count($teamAPicks),
            'team_b_count' => count($teamBPicks),
            'pool_ids' => $pool
        ]);

        // CORREÇÃO 4: Validar pool antes de buscar detalhes
        if (empty($pool) && $draft['current_pick'] < self::TOTAL_PICKS) {
            $this->log("AVISO: Pool vazia mas draft não completo!");
        }

        // Get player details for pool
        $poolDetails = $this->getPlayersDetails($pool);
        $this->log("Pool details carregados", ['count' => count($poolDetails)]);

        // Get picked player details
        $teamADetails = $this->getPlayersDetails($teamAPicks);
        $teamBDetails = $this->getPlayersDetails($teamBPicks);

        // Determine current picker
        $currentPick = (int)$draft['current_pick'];
        $isComplete = $currentPick >= self::TOTAL_PICKS;

        $currentCaptain = null;
        $currentTeam = null;
        $timeRemaining = null;

        if (!$isComplete) {
            $currentTeam = $pickOrder[$currentPick]; // 'A' or 'B'
            $currentCaptain = ($currentTeam === 'A') ? $draft['captain_a_id'] : $draft['captain_b_id'];

            // CORREÇÃO 5: Calcular tempo usando UNIX_TIMESTAMP
            if ($draft['deadline_timestamp'] && $draft['now_timestamp']) {
                $timeRemaining = max(0, (int)$draft['deadline_timestamp'] - (int)$draft['now_timestamp']);
                $this->log("Tempo calculado", ['remaining' => $timeRemaining]);
            } else {
                $this->log("AVISO: deadline_timestamp ou now_timestamp NULL");
                $timeRemaining = self::PICK_TIMEOUT_SECONDS; // Fallback
            }
        }

        // Check if current user is a captain
        $isUserCaptain = false;
        $isUserTurn = false;
        if ($userId) {
            $isUserCaptain = ($userId == $draft['captain_a_id'] || $userId == $draft['captain_b_id']);
            $isUserTurn = ($userId == $currentCaptain);
        }

        $result = [
            'draft_id' => $draft['id'],
            'match_id' => $draft['match_id'],
            'status' => $draft['status'],
            'current_pick' => $currentPick,
            'total_picks' => self::TOTAL_PICKS,
            'is_complete' => $isComplete,

            // Captains
            'captain_a' => [
                'id' => $draft['captain_a_id'],
                'nickname' => $draft['captain_a_name']
            ],
            'captain_b' => [
                'id' => $draft['captain_b_id'],
                'nickname' => $draft['captain_b_name']
            ],

            // Current state
            'current_team' => $currentTeam,
            'current_captain_id' => $currentCaptain,
            'pick_order' => $pickOrder,
            'time_remaining' => $timeRemaining,
            'pick_timeout' => self::PICK_TIMEOUT_SECONDS,

            // Pool and teams
            'pool' => $poolDetails,
            'team_a' => $teamADetails,
            'team_b' => $teamBDetails,

            // User permissions
            'is_user_captain' => $isUserCaptain,
            'is_user_turn' => $isUserTurn,

            // DEBUG info
            'debug' => [
                'pool_json' => $draft['pool_json'],
                'pool_count_raw' => count($pool),
                'pool_count_details' => count($poolDetails),
                'deadline_timestamp' => $draft['deadline_timestamp'],
                'now_timestamp' => $draft['now_timestamp']
            ]
        ];

        $this->log("Estado retornado", [
            'pool_count' => count($poolDetails),
            'time_remaining' => $timeRemaining,
            'is_complete' => $isComplete
        ]);

        return $result;
    }

    /**
     * Auto-picks a random player when timer expires
     */
    private function autoPickRandom($draftId)
    {
        $this->log("autoPickRandom chamado", ['draft_id' => $draftId]);

        try {
            $this->pdo->beginTransaction();

            // Get current draft state
            $stmt = $this->pdo->prepare("
                SELECT
                    id, match_id, captain_a_id, captain_b_id,
                    pool_json, pick_order_json, current_pick, status,
                    team_a_picks, team_b_picks
                FROM match_drafts
                WHERE id = ? AND status = 'IN_PROGRESS'
                FOR UPDATE
            ");
            $stmt->execute([$draftId]);
            $draft = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$draft || $draft['current_pick'] >= self::TOTAL_PICKS) {
                $this->pdo->rollBack();
                $this->log("Auto-pick cancelado - draft completo ou não encontrado");
                return;
            }

            $pool = json_decode($draft['pool_json'], true) ?: [];
            if (empty($pool)) {
                $this->pdo->rollBack();
                $this->log("Auto-pick cancelado - pool vazia");
                return;
            }

            // Pick random player from pool
            $randomIndex = array_rand($pool);
            $playerId = $pool[$randomIndex];

            $pickOrder = json_decode($draft['pick_order_json'], true);
            $currentTeam = $pickOrder[$draft['current_pick']];
            $captainId = ($currentTeam === 'A') ? $draft['captain_a_id'] : $draft['captain_b_id'];

            $this->log("Auto-pick selecionado", [
                'player_id' => $playerId,
                'team' => $currentTeam,
                'captain_id' => $captainId
            ]);

            // Use makePick logic
            $this->pdo->rollBack(); // Release lock

            // Call makePick (it will handle the transaction)
            $result = $this->makePick($draftId, $captainId, $playerId, true);
            $this->log("Auto-pick resultado", $result);

        } catch (Exception $e) {
            $this->pdo->rollBack();
            $this->log("ERRO no auto-pick: " . $e->getMessage());
            error_log("Auto-pick failed: " . $e->getMessage());
        }
    }

    /**
     * Makes a pick (captain selects a player from pool)
     */
    public function makePick($draftId, $captainId, $playerId, $isAutoPick = false)
    {
        $this->log("makePick chamado", [
            'draft_id' => $draftId,
            'captain_id' => $captainId,
            'player_id' => $playerId,
            'is_auto' => $isAutoPick
        ]);

        try {
            $this->pdo->beginTransaction();

            // 1. Get current draft state
            $stmt = $this->pdo->prepare("
                SELECT
                    id, match_id, captain_a_id, captain_b_id,
                    pool_json, pick_order_json, current_pick, status,
                    team_a_picks, team_b_picks
                FROM match_drafts
                WHERE id = ? AND status = 'IN_PROGRESS'
                FOR UPDATE
            ");
            $stmt->execute([$draftId]);
            $draft = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$draft) {
                throw new Exception("Draft not found or already completed");
            }

            // 2. Validate current pick
            $currentPick = (int)$draft['current_pick'];
            if ($currentPick >= self::TOTAL_PICKS) {
                throw new Exception("Draft already complete");
            }

            $pickOrder = json_decode($draft['pick_order_json'], true);
            $currentTeam = $pickOrder[$currentPick];

            // 3. Validate captain is authorized
            $expectedCaptain = ($currentTeam === 'A') ? $draft['captain_a_id'] : $draft['captain_b_id'];
            if ($captainId != $expectedCaptain) {
                throw new Exception("Not your turn to pick");
            }

            // 4. Validate player is in pool
            $pool = json_decode($draft['pool_json'], true) ?: [];
            if (!in_array($playerId, $pool)) {
                $this->log("ERRO: Jogador não está na pool", [
                    'player_id' => $playerId,
                    'pool' => $pool
                ]);
                throw new Exception("Player not available in pool");
            }

            // 5. Remove player from pool
            $pool = array_values(array_filter($pool, fn($id) => $id != $playerId));

            // 6. Add player to appropriate team
            $teamAPicks = json_decode($draft['team_a_picks'], true) ?: [];
            $teamBPicks = json_decode($draft['team_b_picks'], true) ?: [];

            if ($currentTeam === 'A') {
                $teamAPicks[] = (int)$playerId;
                $teamEnum = 'TEAM_A';
            } else {
                $teamBPicks[] = (int)$playerId;
                $teamEnum = 'TEAM_B';
            }

            // 7. Advance to next pick
            $nextPick = $currentPick + 1;

            // 8. Calculate new deadline for next pick
            $newDeadline = ($nextPick < self::TOTAL_PICKS)
                ? "DATE_ADD(NOW(), INTERVAL " . self::PICK_TIMEOUT_SECONDS . " SECOND)"
                : "NULL";

            // 9. Update draft state
            $stmt = $this->pdo->prepare("
                UPDATE match_drafts
                SET pool_json = ?,
                    team_a_picks = ?,
                    team_b_picks = ?,
                    current_pick = ?,
                    pick_started_at = NOW(),
                    pick_deadline = $newDeadline
                WHERE id = ?
            ");

            $poolJson = json_encode($pool);
            $teamAJson = json_encode($teamAPicks);
            $teamBJson = json_encode($teamBPicks);

            $this->log("Atualizando draft", [
                'pool_json' => $poolJson,
                'team_a_json' => $teamAJson,
                'team_b_json' => $teamBJson,
                'next_pick' => $nextPick
            ]);

            $stmt->execute([
                $poolJson,
                $teamAJson,
                $teamBJson,
                $nextPick,
                $draftId
            ]);

            // 10. Log the pick
            $stmt = $this->pdo->prepare("
                INSERT INTO draft_picks
                (draft_id, pick_number, captain_id, player_id, team)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$draftId, $currentPick, $captainId, $playerId, $teamEnum]);

            // 11. If draft is complete, finalize match
            $shouldNotifyDiscord = false;
            $discordMatchId = null;
            if ($nextPick >= self::TOTAL_PICKS) {
                $this->log("Draft completo! Finalizando match...");
                $this->completeDraft($draftId, $draft['match_id'], $draft['captain_a_id'], $draft['captain_b_id'], $teamAPicks, $teamBPicks);
                $shouldNotifyDiscord = true;
                $discordMatchId = $draft['match_id'];
            }

            $this->pdo->commit();
            $this->log("Pick completado com sucesso");

            // Notifica bot do Discord ap��s commit para evitar travar a transa��ǜo
            if ($shouldNotifyDiscord && $discordMatchId) {
                try {
                    $discordBot = new DiscordBotIntegration($this->pdo);
                    $discordBot->notifyMatchCreated($discordMatchId);
                } catch (Exception $e) {
                    $this->log("Falha ao notificar Discord: " . $e->getMessage());
                }
            }

            return [
                'success' => true,
                'current_pick' => $nextPick,
                'is_complete' => ($nextPick >= self::TOTAL_PICKS),
                'was_auto_pick' => $isAutoPick
            ];

        } catch (Exception $e) {
            $this->pdo->rollBack();
            $this->log("ERRO no makePick: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Completes the draft and creates the match
     */
    private function completeDraft($draftId, $matchId, $captainA, $captainB, $teamAPicks, $teamBPicks)
    {
        $this->log("completeDraft iniciado", [
            'draft_id' => $draftId,
            'match_id' => $matchId
        ]);

        // 1. Mark draft as completed
        $stmt = $this->pdo->prepare("
            UPDATE match_drafts
            SET status = 'COMPLETED', completed_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$draftId]);

        // 2. CORREÇÃO CRÍTICA: Limpar jogadores existentes da partida antes de inserir
        //    Isso previne duplicação quando múltiplos drafts usam o mesmo match_id
        $this->log("Limpando jogadores existentes do match_id: $matchId");
        $stmt = $this->pdo->prepare("DELETE FROM match_players WHERE match_id = ?");
        $stmt->execute([$matchId]);

        // 3. Validar que os jogadores existem no banco de dados
        $allPlayerIds = array_merge([$captainA, $captainB], $teamAPicks, $teamBPicks);
        $allPlayerIds = array_unique($allPlayerIds);

        $this->log("Validando existência dos jogadores", ['player_ids' => $allPlayerIds]);
        $inQuery = implode(',', array_fill(0, count($allPlayerIds), '?'));
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM users WHERE id IN ($inQuery)");
        $stmt->execute($allPlayerIds);
        $userCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        if ($userCount != count($allPlayerIds)) {
            $this->log("ERRO: Alguns jogadores não existem no banco", [
                'expected' => count($allPlayerIds),
                'found' => $userCount,
                'player_ids' => $allPlayerIds
            ]);
            throw new Exception("Erro crítico: Jogadores do draft não encontrados no banco de dados");
        }

        // 4. Create match_players for Team A (captain + picks) - SOMENTE DO DRAFT ATUAL
        $teamAPlayers = array_merge([$captainA], $teamAPicks);
        $this->log("Inserindo Time A", ['players' => $teamAPlayers, 'count' => count($teamAPlayers)]);

        foreach ($teamAPlayers as $playerId) {
            $role = ($playerId == $captainA) ? 'GOLEIRO' : 'LINHA';
            $stmt = $this->pdo->prepare("
                INSERT INTO match_players (match_id, user_id, team, role)
                VALUES (?, ?, 'TIME_A', ?)
            ");
            $stmt->execute([$matchId, $playerId, $role]);
        }

        // 5. Create match_players for Team B (captain + picks) - SOMENTE DO DRAFT ATUAL
        $teamBPlayers = array_merge([$captainB], $teamBPicks);
        $this->log("Inserindo Time B", ['players' => $teamBPlayers, 'count' => count($teamBPlayers)]);

        foreach ($teamBPlayers as $playerId) {
            $role = ($playerId == $captainB) ? 'GOLEIRO' : 'LINHA';
            $stmt = $this->pdo->prepare("
                INSERT INTO match_players (match_id, user_id, team, role)
                VALUES (?, ?, 'TIME_B', ?)
            ");
            $stmt->execute([$matchId, $playerId, $role]);
        }

        // 6. Validação final: Verificar se temos exatamente 10 jogadores
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM match_players WHERE match_id = ?");
        $stmt->execute([$matchId]);
        $totalPlayers = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        if ($totalPlayers != 10) {
            $this->log("ERRO CRÍTICO: Partida criada com número incorreto de jogadores!", [
                'match_id' => $matchId,
                'expected' => 10,
                'found' => $totalPlayers
            ]);
            throw new Exception("Erro crítico: Partida criada com $totalPlayers jogadores ao invés de 10");
        }

        // 7. Update match status to CRIADA
        $stmt = $this->pdo->prepare("
            UPDATE matches
            SET status = 'CRIADA'
            WHERE id = ?
        ");
        $stmt->execute([$matchId]);

        $this->log("Draft finalizado e match criado com sucesso!", [
            'total_players' => $totalPlayers,
            'team_a_size' => count($teamAPlayers),
            'team_b_size' => count($teamBPlayers)
        ]);
    }

    /**
     * Finds active draft for a user
     */
    public function findUserActiveDraft($userId)
    {
        // First check if user is captain or in pool
        $stmt = $this->pdo->prepare("
            SELECT d.id as draft_id, d.match_id
            FROM match_drafts d
            WHERE d.status = 'IN_PROGRESS'
              AND (
                  d.captain_a_id = ?
                  OR d.captain_b_id = ?
                  OR JSON_CONTAINS(d.pool_json, ?)
                  OR JSON_CONTAINS(d.team_a_picks, ?)
                  OR JSON_CONTAINS(d.team_b_picks, ?)
              )
            LIMIT 1
        ");

        // Usa JSON numérico para compatibilidade com pool_json armazenado como inteiros
        $userIdJson = json_encode((int)$userId);
        $stmt->execute([$userId, $userId, $userIdJson, $userIdJson, $userIdJson]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Checks if there's any active draft
     */
    public function hasActiveDraft()
    {
        $stmt = $this->pdo->query("
            SELECT COUNT(*) as count
            FROM match_drafts
            WHERE status = 'IN_PROGRESS'
        ");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    }

    /**
     * Helper: Get player details from user IDs
     */
    private function getPlayersDetails($userIds)
    {
        if (empty($userIds)) {
            $this->log("getPlayersDetails: array vazio");
            return [];
        }

        // Ensure all IDs are integers
        $userIds = array_map('intval', $userIds);
        $this->log("getPlayersDetails chamado", ['ids' => $userIds]);

        $inQuery = implode(',', array_fill(0, count($userIds), '?'));
        $stmt = $this->pdo->prepare("
            SELECT id, nickname, avatar, position
            FROM users
            WHERE id IN ($inQuery)
        ");
        $stmt->execute($userIds);
        $players = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->log("getPlayersDetails resultado", [
            'requested' => count($userIds),
            'found' => count($players)
        ]);

        // Preserve order
        $playersMap = [];
        foreach ($players as $p) {
            $playersMap[$p['id']] = $p;
        }

        $result = [];
        foreach ($userIds as $id) {
            if (isset($playersMap[$id])) {
                $result[] = $playersMap[$id];
            } else {
                $this->log("AVISO: Usuário não encontrado", ['id' => $id]);
            }
        }

        return $result;
    }

    /**
     * Cancels a draft (admin function)
     */
    public function cancelDraft($draftId, $adminId = null)
    {
        $this->log("cancelDraft chamado", ['draft_id' => $draftId, 'admin_id' => $adminId]);

        try {
            $this->pdo->beginTransaction();

            // Get draft details
            $stmt = $this->pdo->prepare("SELECT match_id, status FROM match_drafts WHERE id = ?");
            $stmt->execute([$draftId]);
            $draft = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$draft) {
                throw new Exception("Draft not found");
            }

            if ($draft['status'] !== 'IN_PROGRESS') {
                throw new Exception("Only IN_PROGRESS drafts can be cancelled");
            }

            // Update draft status
            $stmt = $this->pdo->prepare("UPDATE match_drafts SET status = 'CANCELLED' WHERE id = ?");
            $stmt->execute([$draftId]);

            // Update match status
            $stmt = $this->pdo->prepare("UPDATE matches SET status = 'CANCELADA' WHERE id = ?");
            $stmt->execute([$draft['match_id']]);

            // Release players back to queue (mark as CANCELADO)
            // Get all player IDs from the draft itself (not match_players which may not exist yet)
            $draftDetailsStmt = $this->pdo->prepare("
                SELECT captain_a_id, captain_b_id, pool_json, team_a_picks, team_b_picks
                FROM match_drafts
                WHERE id = ?
            ");
            $draftDetailsStmt->execute([$draftId]);
            $draftDetails = $draftDetailsStmt->fetch(PDO::FETCH_ASSOC);

            // Build complete list of player IDs
            $allPlayerIds = [
                (int)$draftDetails['captain_a_id'],
                (int)$draftDetails['captain_b_id']
            ];

            // Add pool players
            $pool = json_decode($draftDetails['pool_json'], true) ?: [];
            $allPlayerIds = array_merge($allPlayerIds, array_map('intval', $pool));

            // Add already picked players
            $teamAPicks = json_decode($draftDetails['team_a_picks'], true) ?: [];
            $teamBPicks = json_decode($draftDetails['team_b_picks'], true) ?: [];
            $allPlayerIds = array_merge(
                $allPlayerIds,
                array_map('intval', $teamAPicks),
                array_map('intval', $teamBPicks)
            );

            // Remove duplicates
            $allPlayerIds = array_unique($allPlayerIds);

            if (!empty($allPlayerIds)) {
                $inQuery = implode(',', array_fill(0, count($allPlayerIds), '?'));
                $stmt = $this->pdo->prepare("
                    UPDATE queue_entries
                    SET status = 'CANCELADO'
                    WHERE status = 'ALOCADO'
                      AND user_id IN ($inQuery)
                ");
                $stmt->execute($allPlayerIds);

                $this->log("Jogadores liberados da fila", [
                    'player_ids' => $allPlayerIds,
                    'count' => count($allPlayerIds)
                ]);
            }

            $this->pdo->commit();
            $this->log("Draft cancelado com sucesso");

            return true;

        } catch (Exception $e) {
            $this->pdo->rollBack();
            $this->log("ERRO ao cancelar draft: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all active drafts (admin function)
     */
    public function getActiveDrafts()
    {
        $stmt = $this->pdo->query("
            SELECT
                d.id as draft_id,
                d.match_id,
                d.current_pick,
                d.status,
                d.created_at,
                ua.nickname as captain_a,
                ub.nickname as captain_b,
                TIMESTAMPDIFF(SECOND, d.created_at, NOW()) as draft_age_seconds
            FROM match_drafts d
            JOIN users ua ON d.captain_a_id = ua.id
            JOIN users ub ON d.captain_b_id = ub.id
            WHERE d.status = 'IN_PROGRESS'
            ORDER BY d.created_at DESC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
