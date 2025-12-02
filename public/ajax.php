<?php
require_once '../config/autoload.php';

Auth::check();
header('Content-Type: application/json');

$queueService = new QueueService($pdo);
$matchService = new MatchService($pdo);
$draftService = new DraftService($pdo);

$action = $_REQUEST['action'] ?? '';
$userId = Auth::id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'join_queue') {
        $role = $_POST['role'] ?? 'LINHA';
        $queueType = strtoupper($_POST['queue_type'] ?? 'RANQUEADA');
        if (!in_array($queueType, ['RANQUEADA', 'LEAGUE'])) {
            $queueType = 'RANQUEADA';
        }

        // Busca permisses do usurio
        $stmtUser = $pdo->prepare("SELECT id, can_league_queue FROM users WHERE id = ?");
        $stmtUser->execute([$userId]);
        $currentUser = $stmtUser->fetch(PDO::FETCH_ASSOC);

        if ($queueType === 'LEAGUE' && (!$currentUser || !$currentUser['can_league_queue'])) {
            echo json_encode(['success' => false, 'error' => 'Sem permisso para entrar na fila Leagues']);
            exit;
        }

        // Limpa entradas antigas antes de validar
        $queueService->cleanupStaleEntries();

        // Check if user is already in ANY queue
        if ($queueService->isUserInQueue($userId)) {
            echo json_encode(['success' => false, 'error' => 'Você já está em uma fila! Saia da atual para entrar em outra.']);
            exit;
        }

        // Check Queue Limits (2 GK, 8 Line)
        $currentStatus = $queueService->getQueueStatus($queueType);
        if ($role === 'GOLEIRO' && $currentStatus['goleiros'] >= 2) {
            echo json_encode(['success' => false, 'error' => 'Fila de Goleiros cheia (Máx 2)! Aguarde o início da partida.']);
            exit;
        }
        if ($role === 'LINHA' && $currentStatus['linha'] >= 8) {
            echo json_encode(['success' => false, 'error' => 'Fila de Linha cheia (Máx 8)! Aguarde o início da partida.']);
            exit;
        }

        $success = $queueService->joinQueue($userId, $role, $queueType);

        // Check if we can start a draft considerando o tipo de fila
        $status = $queueService->getQueueStatus($queueType);
        if ($status['total'] >= 10 && $status['goleiros'] >= 2) {
            $players = $queueService->getQueuePlayers($queueType);

            // Validate we have exatamente 2 GKs e 8 linha
            $gks = array_filter($players, fn($p) => $p['role'] === 'GOLEIRO');
            $line = array_filter($players, fn($p) => $p['role'] === 'LINHA');

            if (count($gks) >= 2 && count($line) >= 8) {
                // Take first 10 players (2 GKs + 8 linha)
                $selectedGks = array_slice(array_values($gks), 0, 2);
                $selectedLine = array_slice(array_values($line), 0, 8);
                $draftPlayers = array_merge($selectedGks, $selectedLine);

                // Create draft
                $result = $draftService->createDraft($draftPlayers, $queueType);
                if ($result && isset($result['match_id'])) {
                    // Marcar como alocados somente nesta fila
                    $ids = array_column($draftPlayers, 'user_id');
                    $queueService->markAsAllocated($ids, $queueType);
                }
            }
        }

        echo json_encode(['success' => $success]);

    } elseif ($action === 'leave_queue') {
        $queueType = strtoupper($_POST['queue_type'] ?? null);
        if ($queueType && !in_array($queueType, ['RANQUEADA', 'LEAGUE'])) {
            $queueType = null;
        }
        $success = $queueService->leaveQueue($userId, $queueType);
        echo json_encode(['success' => $success]);

    } elseif ($action === 'make_pick') {
        // Draft pick endpoint
        $draftId = (int)($_POST['draft_id'] ?? 0);
        $playerId = (int)($_POST['player_id'] ?? 0);

        if (!$draftId || !$playerId) {
            echo json_encode(['success' => false, 'error' => 'Missing parameters']);
            exit;
        }

        $result = $draftService->makePick($draftId, $userId, $playerId);
        echo json_encode($result);

    } elseif ($action === 'cancel_draft') {
        // Cancel draft endpoint (admin only)
        $draftId = (int)($_POST['draft_id'] ?? 0);

        if (!$draftId) {
            echo json_encode(['success' => false, 'error' => 'Missing draft_id']);
            exit;
        }

        // Check if user is admin
        $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !$user['is_admin']) {
            echo json_encode(['success' => false, 'error' => 'Admin access required']);
            exit;
        }

        $result = $draftService->cancelDraft($draftId, $userId);
        echo json_encode(['success' => $result]);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'get_queue') {
        $queueType = strtoupper($_GET['queue_type'] ?? 'RANQUEADA');
        if (!in_array($queueType, ['RANQUEADA', 'LEAGUE'])) {
            $queueType = 'RANQUEADA';
        }
        $queueService->cleanupStaleEntries($queueType);
        $status = $queueService->getQueueStatus($queueType);
        $players = $queueService->getQueuePlayers($queueType);

        // Permiss�o leagues
        $stmtUser = $pdo->prepare("SELECT can_league_queue FROM users WHERE id = ?");
        $stmtUser->execute([$userId]);
        $currentUser = $stmtUser->fetch(PDO::FETCH_ASSOC);

        // Check if user has active draft (independente do tipo de fila)
        $activeDraft = $draftService->findUserActiveDraft($userId);

        // Check if user is in a match
        $activeMatchId = null;
        if (!$activeDraft) {
            $activeMatchId = $matchService->getLastMatchForUser($userId);
        }

        echo json_encode([
            'total' => $status['total'],
            'goleiros' => $status['goleiros'],
            'linha' => $status['linha'],
            'players' => $players,
            'queue_type' => $queueType,
            'can_league_queue' => (bool)($currentUser['can_league_queue'] ?? false),
            'draft_pending' => !!$activeDraft,
            'draft_id' => $activeDraft['draft_id'] ?? null,
            'match_ready' => !!$activeMatchId,
            'match_id' => $activeMatchId
        ]);

    } elseif ($action === 'get_draft_state') {
        // Get draft state endpoint
        $draftId = (int)($_GET['draft_id'] ?? 0);

        if (!$draftId) {
            echo json_encode(['error' => 'Missing draft_id']);
            exit;
        }

        $state = $draftService->getDraftState($draftId, $userId);

        if (!$state) {
            echo json_encode(['error' => 'Draft not found']);
            exit;
        }

        echo json_encode($state);

    } elseif ($action === 'debug_draft') {
        // Debug draft endpoint (admin only)
        $draftId = (int)($_GET['draft_id'] ?? 0);

        // Check if user is admin
        $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !$user['is_admin']) {
            echo json_encode(['error' => 'Admin access required']);
            exit;
        }

        if (!$draftId) {
            echo json_encode(['error' => 'Missing draft_id']);
            exit;
        }

        // Get raw draft data from database
        $stmt = $pdo->prepare("
            SELECT
                d.*,
                UNIX_TIMESTAMP(d.pick_deadline) as deadline_timestamp,
                UNIX_TIMESTAMP(NOW()) as now_timestamp,
                TIMESTAMPDIFF(SECOND, NOW(), d.pick_deadline) as seconds_remaining,
                m.status as match_status,
                u1.nickname as captain_a_name,
                u2.nickname as captain_b_name
            FROM match_drafts d
            LEFT JOIN matches m ON d.match_id = m.id
            LEFT JOIN users u1 ON d.captain_a_id = u1.id
            LEFT JOIN users u2 ON d.captain_b_id = u2.id
            WHERE d.id = ?
        ");
        $stmt->execute([$draftId]);
        $draft = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$draft) {
            echo json_encode(['error' => 'Draft not found']);
            exit;
        }

        // Parse JSON fields
        $draft['pool_array'] = json_decode($draft['pool_json'] ?? '[]', true);
        $draft['pick_order_array'] = json_decode($draft['pick_order_json'] ?? '[]', true);
        $draft['team_a_picks_array'] = json_decode($draft['team_a_picks'] ?? '[]', true);
        $draft['team_b_picks_array'] = json_decode($draft['team_b_picks'] ?? '[]', true);

        // Get pool player details
        if (!empty($draft['pool_array'])) {
            $poolIds = array_map('intval', $draft['pool_array']);
            $inQuery = implode(',', array_fill(0, count($poolIds), '?'));
            $stmt = $pdo->prepare("SELECT id, nickname, position FROM users WHERE id IN ($inQuery)");
            $stmt->execute($poolIds);
            $draft['pool_players'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $draft['pool_players'] = [];
        }

        echo json_encode([
            'draft' => $draft,
            'diagnostics' => [
                'pool_count' => count($draft['pool_array']),
                'pool_players_found' => count($draft['pool_players']),
                'team_a_picks_count' => count($draft['team_a_picks_array']),
                'team_b_picks_count' => count($draft['team_b_picks_array']),
                'current_pick_index' => $draft['current_pick'],
                'total_picks_expected' => 8,
                'is_complete' => $draft['status'] === 'COMPLETED',
                'time_remaining' => $draft['seconds_remaining'],
                'deadline_set' => !empty($draft['pick_deadline'])
            ]
        ]);

    } elseif ($action === 'get_active_drafts') {
        // Get all active drafts (admin only)
        $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !$user['is_admin']) {
            echo json_encode(['error' => 'Admin access required']);
            exit;
        }

        $stmt = $pdo->query("
            SELECT
                d.id,
                d.match_id,
                d.status,
                d.current_pick,
                d.created_at,
                TIMESTAMPDIFF(SECOND, NOW(), d.pick_deadline) as seconds_remaining,
                u1.nickname as captain_a,
                u2.nickname as captain_b,
                m.status as match_status
            FROM match_drafts d
            LEFT JOIN users u1 ON d.captain_a_id = u1.id
            LEFT JOIN users u2 ON d.captain_b_id = u2.id
            LEFT JOIN matches m ON d.match_id = m.id
            WHERE d.status = 'IN_PROGRESS'
            ORDER BY d.created_at DESC
        ");
        $drafts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['drafts' => $drafts]);
    }
}
