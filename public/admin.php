<?php
// Garante UTF-8 no Header HTTP
header('Content-Type: text/html; charset=utf-8');

require_once '../config/autoload.php';
require_once '../classes/Rank.php';

// Carregar novas classes
require_once '../classes/ModerationService.php';
require_once '../classes/SystemSettingsService.php';
require_once '../classes/QueueLogService.php';
require_once '../classes/DiscordBotService.php';

Auth::check();
if (!Auth::isAdmin()) {
    die("Acesso negado.");
}

$matchService = new MatchService($pdo);
$queueService = new QueueService($pdo);
$userModel = new User($pdo);
$draftService = new DraftService($pdo);
$moderationService = new ModerationService($pdo);
$settingsService = new SystemSettingsService($pdo);
$queueLogService = new QueueLogService($pdo);
$discordBotService = new DiscordBotService($pdo);

// --- FILTROS ---
$userSearch = $_GET['search'] ?? '';
$userPosFilter = $_GET['position'] ?? '';
$userMinMmr = $_GET['min_mmr'] ?? '';
$userBannedFilter = $_GET['banned'] ?? '';
$reportStatus = $_GET['report_status'] ?? '';
$reportReason = $_GET['report_reason'] ?? '';
$reportPlayerName = $_GET['player_name'] ?? '';
$queueFilter = $_GET['queue_filter'] ?? 'RANQUEADA';
$permissionSearch = $_GET['permission_search'] ?? '';

// --- MENSAGENS ---
$msg = '';
$msgType = 'success';

function getModerationActionBadgeClass(?string $actionType): string
{
    $action = strtoupper($actionType ?? '');
    if (strpos($action, 'BAN') !== false) {
        return 'bg-red-500/20 text-red-300 border border-red-500/30';
    }
    if (strpos($action, 'CLEAR') !== false) {
        return 'bg-orange-500/20 text-orange-300 border border-orange-500/30';
    }
    if (strpos($action, 'FINISH') !== false) {
        return 'bg-green-500/20 text-green-300 border border-green-500/30';
    }
    return 'bg-blue-500/20 text-blue-300 border border-blue-500/30';
}

function getMatchStatusBadgeClass(?string $status): string
{
    $value = strtoupper($status ?? '');
    if ($value === 'FINALIZADA') {
        return 'bg-green-500/10 text-green-400 border-green-500/20';
    }
    if ($value === 'CANCELADA') {
        return 'bg-red-500/10 text-red-400 border-red-500/20';
    }
    if ($value === 'CRIADA') {
        return 'bg-blue-500/10 text-blue-400 border-blue-500/20';
    }
    return 'bg-dark-700 text-dark-300 border-dark-600';
}

function getReportStatusBadgeClass(?string $status): string
{
    $value = strtoupper($status ?? '');
    if ($value === 'PENDENTE') {
        return 'bg-yellow-500/20 text-yellow-300 border border-yellow-500/30';
    }
    if ($value === 'EM_ANALISE') {
        return 'bg-blue-500/20 text-blue-300 border border-blue-500/30';
    }
    if ($value === 'FINALIZADA') {
        return 'bg-green-500/20 text-green-300 border border-green-500/30';
    }
    return 'bg-slate-500/20 text-slate-300 border border-slate-500/30';
}

// --- PROCESSAMENTO DE AÇÕES (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $adminId = Auth::id();

    try {
        // ========== AÇÕES DE PARTIDAS ==========
        if ($_POST['action'] === 'cancel_match') {
            $matchService->cancelMatch($_POST['match_id']);
            $moderationService->logModerationAction($adminId, 'CANCEL_MATCH', null, $_POST['match_id'], []);
            $msg = 'Partida cancelada com sucesso.';
        }
        elseif ($_POST['action'] === 'finish_match') {
            $id = $_POST['match_id'];
            $winner = $_POST['winner'];

            $stmt = $pdo->prepare("UPDATE matches SET status = 'FINALIZADA', voting_status = 'closed', winner_team = ? WHERE id = ?");
            $stmt->execute([$winner, $id]);
            $matchService->processElo($id, $winner);

            $stmtChat = $pdo->prepare("INSERT INTO match_chat (match_id, message, type) VALUES (?, ?, 'system')");
            $stmtChat->execute([$id, "Admin finalizou a partida. Vencedor: " . ($winner == 'TIME_A' ? 'Verde' : 'Azul')]);

            // CORREÇÃO: Limpar votos antigos após finalizar
            $pdo->prepare("DELETE FROM match_votes WHERE match_id = ?")->execute([$id]);

            $moderationService->logModerationAction($adminId, 'FINISH_MATCH', null, $id, ['winner' => $winner]);
            $msg = 'Partida finalizada com sucesso.';
        }

        // ========== AÇÕES DE FILA ==========
        elseif ($_POST['action'] === 'clear_queue') {
            $queueType = $_POST['queue_type'] ?? 'RANQUEADA';
            $queueService->clearQueue($queueType);
            $moderationService->logModerationAction($adminId, 'CLEAR_QUEUE', null, null, ['queue_type' => $queueType]);
            $msg = "Fila $queueType limpa com sucesso.";
        }
        elseif ($_POST['action'] === 'remove_player') {
            $entryId = $_POST['entry_id'];
            $queueService->removePlayerFromQueue($entryId);
            $msg = 'Jogador removido da fila.';
        }
        elseif ($_POST['action'] === 'add_bots') {
            $queueType = $_POST['queue_type'] ?? 'RANQUEADA';

            for ($i = 1; $i <= 9; $i++) {
                $email = "bot{$i}@rematch.test";
                $nick = "Bot_{$i}";

                $bot = $userModel->findByEmail($email);
                if (!$bot) {
                    $userModel->create($nick, $email, '123456');
                    $bot = $userModel->findByEmail($email);
                }

                $role = ($i === 1) ? 'GOLEIRO' : 'LINHA';
                $queueService->joinQueue($bot['id'], $role, $queueType);
            }

            $msg = "9 Bots adicionados na fila $queueType.";
        }
        elseif ($_POST['action'] === 'toggle_queue') {
            $queueType = $_POST['queue_type'];
            $enabled = isset($_POST['enabled']) && $_POST['enabled'] === '1';
            $settingsService->toggleQueue($queueType, $enabled, $adminId);
            $status = $enabled ? 'habilitada' : 'desabilitada';
            $msg = "Fila $queueType $status.";
        }

        // ========== AÇÕES DE DRAFT ==========
        elseif ($_POST['action'] === 'cancel_draft_admin') {
            $draftId = (int)$_POST['draft_id'];
            $result = $draftService->cancelDraft($draftId, $adminId);
            if ($result) {
                $moderationService->logModerationAction($adminId, 'CANCEL_DRAFT', null, $draftId, []);
                $msg = 'Draft cancelado com sucesso.';
            } else {
                throw new Exception('Falha ao cancelar draft.');
            }
        }

        // ========== AÇÕES DE USUÁRIOS ==========
        elseif ($_POST['action'] === 'update_user') {
            $uid = $_POST['user_id'];
            $oldUser = $userModel->findById($uid);

            $newMmr = (int)$_POST['mmr'];
            $newPos = $_POST['position'];
            $isAdmin = isset($_POST['is_admin']) ? 1 : 0;
            $canLeague = isset($_POST['can_league_queue']) ? 1 : 0;

            // Log de alterações de permissão
            if ($oldUser['is_admin'] != $isAdmin) {
                $moderationService->logPermissionChange($uid, $adminId, 'is_admin', $oldUser['is_admin'], $isAdmin);
            }
            if (($oldUser['can_league_queue'] ?? 0) != $canLeague) {
                $moderationService->logPermissionChange($uid, $adminId, 'can_league_queue', $oldUser['can_league_queue'] ?? 0, $canLeague);
            }

            $stmt = $pdo->prepare("UPDATE users SET mmr = ?, position = ?, is_admin = ?, can_league_queue = ? WHERE id = ?");
            $stmt->execute([$newMmr, $newPos, $isAdmin, $canLeague, $uid]);

            $moderationService->logModerationAction($adminId, 'UPDATE_USER', $uid, null, [
                'mmr' => $newMmr,
                'position' => $newPos,
                'is_admin' => $isAdmin,
                'can_league_queue' => $canLeague
            ]);

            $msg = "Usuário atualizado com sucesso.";
        }
        elseif ($_POST['action'] === 'ban_user') {
            $userId = $_POST['user_id'];
            $reason = $_POST['reason'] ?? 'Sem motivo especificado';
            $moderationService->banUser($userId, $adminId, $reason);
            $msg = 'Usuário banido com sucesso.';
        }
        elseif ($_POST['action'] === 'unban_user') {
            $userId = $_POST['user_id'];
            $moderationService->unbanUser($userId, $adminId);
            $msg = 'Usuário desbanido com sucesso.';
        }
        elseif ($_POST['action'] === 'reset_password') {
            $userId = $_POST['user_id'];
            $result = $moderationService->resetUserPassword($userId, $adminId);
            $msg = "Senha resetada. Nova senha: <strong>{$result['new_password']}</strong>";
        }
        elseif ($_POST['action'] === 'force_unlink_discord') {
            $userId = $_POST['user_id'];
            $moderationService->forceUnlinkDiscord($userId, $adminId);
            $msg = 'Discord desvinculado com sucesso.';
        }
        elseif ($_POST['action'] === 'bulk_league_permission') {
            $userIds = $_POST['user_ids'] ?? [];
            $grant = isset($_POST['grant']) && $_POST['grant'] === '1';

            foreach ($userIds as $userId) {
                $oldUser = $userModel->findById($userId);
                $stmt = $pdo->prepare("UPDATE users SET can_league_queue = ? WHERE id = ?");
                $stmt->execute([$grant ? 1 : 0, $userId]);

                $moderationService->logPermissionChange($userId, $adminId, 'can_league_queue', $oldUser['can_league_queue'] ?? 0, $grant ? 1 : 0, 'Alteração em lote');
            }

            $count = count($userIds);
            $action = $grant ? 'concedida' : 'removida';
            $msg = "Permissão de League $action para $count usuário(s).";
        }

        // ========== AÇÕES DE REPORTS ==========
        elseif ($_POST['action'] === 'update_report') {
            $reportId = $_POST['report_id'];
            $status = $_POST['status'];
            $notes = $_POST['admin_notes'] ?? null;
            $moderationService->updateReportStatus($reportId, $status, $adminId, $notes);
            $msg = 'Denúncia atualizada com sucesso.';
        }
        elseif ($_POST['action'] === 'update_report_status') {
            $reportId = $_POST['report_id'];
            $newStatus = $_POST['new_status'];
            $adminNotes = $_POST['admin_notes'] ?? null;
            $moderationService->updateReportStatus($reportId, $newStatus, $adminId, $adminNotes);
            $msg = 'Status da denúncia atualizado com sucesso.';
        }

        // ========== AÇÕES DE PERMISSÕES ==========
        elseif ($_POST['action'] === 'toggle_permission') {
            $userId = $_POST['user_id'];
            $oldUser = $userModel->findById($userId);

            $isAdmin = isset($_POST['is_admin']) && $_POST['is_admin'] === '1' ? 1 : 0;
            $canLeagueQueue = isset($_POST['can_league_queue']) && $_POST['can_league_queue'] === '1' ? 1 : 0;
            $reason = $_POST['reason'] ?? null;

            // Log permission changes
            if ($oldUser['is_admin'] != $isAdmin) {
                $moderationService->logPermissionChange($userId, $adminId, 'is_admin', $oldUser['is_admin'], $isAdmin, $reason);
            }
            if (($oldUser['can_league_queue'] ?? 0) != $canLeagueQueue) {
                $moderationService->logPermissionChange($userId, $adminId, 'can_league_queue', $oldUser['can_league_queue'] ?? 0, $canLeagueQueue, $reason);
            }

            $stmt = $pdo->prepare("UPDATE users SET is_admin = ?, can_league_queue = ? WHERE id = ?");
            $stmt->execute([$isAdmin, $canLeagueQueue, $userId]);

            $msg = 'Permissões atualizadas com sucesso.';
        }

        // ========== AÇÕES DE DISCORD BOT ==========
        elseif ($_POST['action'] === 'cleanup_discord_channels') {
            $discordBotService->sendCleanupCommand();
            $msg = 'Comando de cleanup enviado ao bot Discord.';
        }
        elseif ($_POST['action'] === 'delete_match_channels') {
            $matchId = $_POST['match_id'];

            // Update match to remove Discord channel references
            $stmt = $pdo->prepare("UPDATE matches SET discord_voice_channel_id = NULL, discord_text_channel_id = NULL WHERE id = ?");
            $stmt->execute([$matchId]);

            // Log action
            $moderationService->logModerationAction($adminId, 'DELETE_MATCH_CHANNELS', null, $matchId, []);

            $msg = 'Canais Discord da partida marcados para remoção.';
        }

        // ========== AÇÕES DE USUÁRIOS (NOVAS) ==========
        elseif ($_POST['action'] === 'unlink_discord') {
            $userId = $_POST['user_id'];

            $stmt = $pdo->prepare("UPDATE users SET discord_id = NULL, discord_username = NULL, avatar = NULL WHERE id = ?");
            $stmt->execute([$userId]);

            $moderationService->logModerationAction($adminId, 'UNLINK_DISCORD', $userId, null, []);
            $msg = 'Discord desvinculado com sucesso.';
        }

        // ========== AÇÕES DE CONFIGURAÇÕES ==========
        elseif ($_POST['action'] === 'update_queue_settings') {
            $queueRanqueadaEnabled = isset($_POST['queue_ranqueada_enabled']) && $_POST['queue_ranqueada_enabled'] === '1';
            $queueLeagueEnabled = isset($_POST['queue_league_enabled']) && $_POST['queue_league_enabled'] === '1';
            $draftTimeout = (int)($_POST['draft_timeout'] ?? 30);

            $settingsService->set('queue_ranqueada_enabled', $queueRanqueadaEnabled, $adminId);
            $settingsService->set('queue_league_enabled', $queueLeagueEnabled, $adminId);
            $settingsService->set('draft_timeout', $draftTimeout, $adminId);

            // ENUM de moderation_logs é restrito; mapeamos para REPROCESS_OCR para evitar truncamento
            $moderationService->logModerationAction($adminId, 'REPROCESS_OCR', null, null, [
                'queue_ranqueada_enabled' => $queueRanqueadaEnabled,
                'queue_league_enabled' => $queueLeagueEnabled,
                'draft_timeout' => $draftTimeout
            ]);

            $msg = 'Configurações de filas atualizadas com sucesso.';
        }
        elseif ($_POST['action'] === 'update_maintenance_settings') {
            $maintenanceMode = isset($_POST['maintenance_mode']) && $_POST['maintenance_mode'] === '1';
            $bannerActive = isset($_POST['banner_active']) && $_POST['banner_active'] === '1';
            $bannerMessage = $_POST['banner_message'] ?? '';

            $settingsService->set('maintenance_mode', $maintenanceMode, $adminId);
            $settingsService->set('banner_active', $bannerActive, $adminId);
            $settingsService->set('banner_message', $bannerMessage, $adminId);

            // ENUM de moderation_logs é restrito; mapeamos para REPROCESS_OCR para evitar truncamento
            $moderationService->logModerationAction($adminId, 'REPROCESS_OCR', null, null, [
                'maintenance_mode' => $maintenanceMode,
                'banner_active' => $bannerActive
            ]);

            $msg = 'Configurações de manutenção atualizadas com sucesso.';
        }

        // ========== AÇÕES DE OCR ==========
        elseif ($_POST['action'] === 'reprocess_ocr') {
            $logId = $_POST['log_id'];
            $stmt = $pdo->prepare("SELECT * FROM ocr_logs WHERE id = ?");
            $stmt->execute([$logId]);
            $log = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($log && $log['raw_json_gemini']) {
                $json = json_decode($log['raw_json_gemini'], true);
                if ($json) {
                    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
                    $url = "$protocol://{$_SERVER['HTTP_HOST']}" . dirname($_SERVER['PHP_SELF']) . "/api/save_stats.php";

                    $payload = [
                        'partida_id' => (int)$log['partida_id'],
                        'resultado' => $json,
                        'numero_round' => (int)$log['numero_round']
                    ];

                    $ch = curl_init($url);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
                    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                    $response = curl_exec($ch);
                    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);

                    if ($httpCode === 200) {
                        $pdo->prepare("UPDATE ocr_logs SET status = 'processado', mensagem_erro = NULL WHERE id = ?")->execute([$logId]);
                        $moderationService->logModerationAction($adminId, 'REPROCESS_OCR', null, $logId, []);
                        $msg = "Log #$logId reprocessado com sucesso!";
                    } else {
                        $errorData = json_decode($response, true);
                        $erroMsg = $errorData['erro'] ?? 'Erro desconhecido na API';
                        $pdo->prepare("UPDATE ocr_logs SET mensagem_erro = ? WHERE id = ?")->execute([$erroMsg, $logId]);
                        throw new Exception("Falha ao reprocessar: $erroMsg");
                    }
                } else {
                    throw new Exception("JSON inválido no log.");
                }
            }
        }

        // ========== AÇÕES DE CONFIGURAÇÕES ==========
        elseif ($_POST['action'] === 'update_settings') {
            if (isset($_POST['draft_timeout'])) {
                $settingsService->setDraftTimeout((int)$_POST['draft_timeout'], $adminId);
            }

            if (isset($_POST['banner_message'])) {
                $settingsService->setBanner($_POST['banner_message'], isset($_POST['banner_active']), $adminId);
            }

            if (isset($_POST['maintenance_mode'])) {
                $settingsService->setMaintenanceMode(isset($_POST['maintenance_mode']), $adminId);
            }

            $msg = 'Configurações atualizadas com sucesso.';
        }

        // ========== AÇÕES DO DISCORD BOT ==========
        elseif ($_POST['action'] === 'discord_cleanup') {
            $result = $discordBotService->sendCleanupCommand();
            if ($result['success']) {
                $msg = 'Comando de limpeza enviado ao bot com sucesso.';
            } else {
                throw new Exception($result['error'] ?? 'Falha ao enviar comando');
            }
        }

    } catch (Exception $e) {
        $msg = "Erro: " . $e->getMessage();
        $msgType = 'error';
    }
}

// Ação especial: Export CSV (GET)
if (isset($_GET['export']) && $_GET['export'] === 'csv' && isset($_GET['tab']) && $_GET['tab'] === 'users') {
    $filters = [
        'position' => $_GET['position'] ?? null,
        'is_banned' => $_GET['banned'] ?? null
    ];

    $csv = $moderationService->exportUsersToCSV($filters);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="usuarios_' . date('Y-m-d_His') . '.csv"');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM
    echo $csv;
    exit;
}

// --- BUSCA DE DADOS ---

// Dashboard
$matches = $matchService->getAllMatches();
$activeMatches = array_filter($matches, fn($m) => $m['status'] === 'CRIADA');
$finishedMatches = array_filter($matches, fn($m) => $m['status'] === 'FINALIZADA' || $m['status'] === 'CANCELADA');

// Filas independentes
$queueRanqueada = $pdo->query("SELECT q.*, u.nickname, u.avatar FROM queue_entries q JOIN users u ON q.user_id = u.id WHERE q.status = 'EM_FILA' AND q.queue_type = 'RANQUEADA' ORDER BY q.created_at ASC")->fetchAll();
$queueLeague = $pdo->query("SELECT q.*, u.nickname, u.avatar FROM queue_entries q JOIN users u ON q.user_id = u.id WHERE q.status = 'EM_FILA' AND q.queue_type = 'LEAGUE' ORDER BY q.created_at ASC")->fetchAll();

// Status das filas
$queueRanqueadaEnabled = $settingsService->isQueueEnabled('RANQUEADA');
$queueLeagueEnabled = $settingsService->isQueueEnabled('LEAGUE');

// Logs de fila
$queueLogs = $queueLogService->getRecentLogs($queueFilter, 30);
$blockedStats = $queueLogService->getBlockedStats('LEAGUE');

// Users
$userQuery = "SELECT * FROM users WHERE 1=1";
$userParams = [];

if ($userSearch) {
    $userQuery .= " AND (nickname LIKE ? OR email LIKE ? OR id = ?)";
    $userParams[] = "%$userSearch%";
    $userParams[] = "%$userSearch%";
    $userParams[] = is_numeric($userSearch) ? (int)$userSearch : 0;
}
if ($userPosFilter) {
    $userQuery .= " AND preferred_position = ?";
    $userParams[] = $userPosFilter;
}
if ($userMinMmr) {
    $userQuery .= " AND mmr >= ?";
    $userParams[] = (int)$userMinMmr;
}
if ($userBannedFilter !== '') {
    $userQuery .= " AND is_banned = ?";
    $userParams[] = (int)$userBannedFilter;
}
$userQuery .= " ORDER BY id DESC LIMIT 100";

$stmtUsers = $pdo->prepare($userQuery);
$stmtUsers->execute($userParams);
$users = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);

// OCR Logs
$ocrLogs = $pdo->query("SELECT l.*, m.status as match_status FROM ocr_logs l LEFT JOIN matches m ON l.partida_id = m.id WHERE l.status != 'processado' ORDER BY l.created_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);

// Drafts
$activeDrafts = $pdo->query("
    SELECT d.*, u1.nickname as captain_a, u2.nickname as captain_b, m.status as match_status,
           TIMESTAMPDIFF(SECOND, NOW(), d.pick_deadline) as seconds_remaining
    FROM match_drafts d
    LEFT JOIN users u1 ON d.captain_a_id = u1.id
    LEFT JOIN users u2 ON d.captain_b_id = u2.id
    LEFT JOIN matches m ON d.match_id = m.id
    WHERE d.status = 'IN_PROGRESS'
    ORDER BY d.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Reports
$reports = $moderationService->getReports([
    'status' => $reportStatus,
    'reason' => $reportReason,
    'player_name' => $reportPlayerName
]);

// Logs de moderação
$moderationLogs = $moderationService->getModerationLogs(50);

// Logs de permissões
$permissionLogs = $moderationService->getPermissionLogs(null, 30);

// Status do Discord Bot
$discordStatus = $discordBotService->getStatus();
$activeChannels = $discordBotService->getActiveChannels();
$channelStats = $discordBotService->getChannelStats();

// Configurações
$settings = $settingsService->getAll();
$banner = $settingsService->getBanner();
$draftTimeout = $settingsService->getDraftTimeout();
$maintenanceMode = $settingsService->isMaintenanceMode();

// Erro logs (últimos erros do PHP)
$errorLogPath = ini_get('error_log') ?: '/var/log/php_errors.log';
$phpErrors = [];
if (file_exists($errorLogPath) && is_readable($errorLogPath)) {
    // CORREÇÃO: Ler apenas as últimas linhas sem carregar o arquivo inteiro na memória
    // Isso previne estouro de memória com arquivos de log grandes
    try {
        $maxLines = 20;
        $fileSize = @filesize($errorLogPath);

        // SEMPRE ler apenas o final do arquivo para evitar estouro de memória
        // Ler últimos 100KB do arquivo (suficiente para ~200-500 linhas, dependendo do tamanho)
        $chunkSize = 102400; // 100KB

        $handle = @fopen($errorLogPath, 'r');
        if ($handle && $fileSize !== false) {
            // Posicionar no final do arquivo
            $seekPos = max(0, $fileSize - $chunkSize);
            fseek($handle, $seekPos);

            // Ler o chunk
            $content = fread($handle, $chunkSize);
            fclose($handle);

            if ($content !== false) {
                // Dividir em linhas e pegar as últimas
                $errorLines = explode("\n", $content);

                // Remover primeira linha parcial (se começamos no meio do arquivo)
                if ($seekPos > 0) {
                    array_shift($errorLines);
                }

                // Filtrar linhas vazias e pegar as últimas 20
                $errorLines = array_filter($errorLines, function($line) {
                    return !empty(trim($line));
                });

                $phpErrors = array_slice(array_reverse($errorLines), 0, $maxLines);
            }
        } else {
            $phpErrors = ["⚠️ Não foi possível ler o arquivo de log"];
        }
    } catch (Exception $e) {
        $phpErrors = ["❌ Erro ao ler log: " . $e->getMessage()];
    } catch (Error $e) {
        $phpErrors = ["❌ Erro crítico ao ler log: " . $e->getMessage()];
    }
}

include '../includes/header.php';
?>

<meta charset="UTF-8">

<!-- Background effects -->
<div class="fixed inset-0 bg-grid-pattern opacity-20 pointer-events-none"></div>
<div class="fixed top-1/4 left-1/4 w-96 h-96 bg-primary-500/5 rounded-full blur-3xl pointer-events-none"></div>
<div class="fixed bottom-1/4 right-1/4 w-96 h-96 bg-secondary-500/5 rounded-full blur-3xl pointer-events-none"></div>

<div class="min-h-[calc(100vh-4rem)] py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10"
         x-data="{
             activeTab: '<?php echo ($userSearch || $userPosFilter) ? 'users' : ($reportStatus || $reportReason ? 'reports' : 'dashboard'); ?>'
         }">

        <!-- Header -->
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between mb-8 gap-4">
            <div class="flex items-center gap-4">
                <div class="p-3 rounded-xl bg-gradient-to-br from-yellow-500/20 to-orange-500/20 border border-yellow-500/30">
                    <svg class="w-7 h-7 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-3xl font-display font-bold text-white">Painel Admin Pro</h1>
                    <p class="text-dark-400 text-sm mt-1">Gerenciamento completo do sistema</p>
                </div>
            </div>

            <button onclick="location.reload()"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-dark-800 hover:bg-dark-700 border border-dark-700 text-white transition-all duration-200">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                Atualizar
            </button>
        </div>

        <!-- Mensagens -->
        <?php if ($msg): ?>
            <div class="mb-6 p-4 rounded-xl border flex items-center gap-3 animate-fade-in backdrop-blur-sm
                <?php echo $msgType === 'success' ? 'bg-green-500/10 border-green-500/30' : 'bg-red-500/10 border-red-500/30'; ?>">
                <?php if ($msgType === 'success'): ?>
                    <svg class="w-5 h-5 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                <?php else: ?>
                    <svg class="w-5 h-5 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                <?php endif; ?>
                <p class="font-medium <?php echo $msgType === 'success' ? 'text-green-400' : 'text-red-400'; ?>">
                    <?php echo $msg; ?>
                </p>
            </div>
        <?php endif; ?>

        <!-- Navigation Tabs -->
        <div class="mb-8 flex flex-wrap gap-2 bg-dark-900/50 p-2 rounded-xl border border-dark-800 backdrop-blur-sm overflow-x-auto">
            <button @click="activeTab = 'dashboard'"
                    :class="activeTab === 'dashboard' ? 'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-lg shadow-primary-500/20' : 'text-dark-400 hover:text-white hover:bg-dark-800'"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                Dashboard
            </button>
            <button @click="activeTab = 'queues'"
                    :class="activeTab === 'queues' ? 'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-lg shadow-primary-500/20' : 'text-dark-400 hover:text-white hover:bg-dark-800'"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                Filas
            </button>
            <button @click="activeTab = 'reports'"
                    :class="activeTab === 'reports' ? 'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-lg shadow-primary-500/20' : 'text-dark-400 hover:text-white hover:bg-dark-800'"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                Denúncias
                <?php if(count(array_filter($reports, fn($r) => $r['status'] === 'PENDENTE')) > 0): ?>
                    <span class="px-1.5 py-0.5 bg-red-500 text-white text-[10px] rounded-full"><?= count(array_filter($reports, fn($r) => $r['status'] === 'PENDENTE')) ?></span>
                <?php endif; ?>
            </button>
            <button @click="activeTab = 'permissions'"
                    :class="activeTab === 'permissions' ? 'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-lg shadow-primary-500/20' : 'text-dark-400 hover:text-white hover:bg-dark-800'"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>
                Permissões
            </button>
            <button @click="activeTab = 'users'"
                    :class="activeTab === 'users' ? 'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-lg shadow-primary-500/20' : 'text-dark-400 hover:text-white hover:bg-dark-800'"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                Usuários
            </button>
            <button @click="activeTab = 'discord'"
                    :class="activeTab === 'discord' ? 'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-lg shadow-primary-500/20' : 'text-dark-400 hover:text-white hover:bg-dark-800'"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M20.317 4.492c-1.53-.69-3.17-1.2-4.885-1.49a.075.075 0 0 0-.079.036c-.21.369-.444.85-.608 1.23a18.566 18.566 0 0 0-5.487 0 12.36 12.36 0 0 0-.617-1.23A.077.077 0 0 0 8.562 3c-1.714.29-3.354.8-4.885 1.491a.07.07 0 0 0-.032.027C.533 9.093-.32 13.555.099 17.961a.08.08 0 0 0 .031.055 20.03 20.03 0 0 0 5.993 2.98.078.078 0 0 0 .084-.026 13.83 13.83 0 0 0 1.226-1.963.074.074 0 0 0-.041-.104 13.201 13.201 0 0 1-1.872-.878.075.075 0 0 1-.008-.125c.126-.093.252-.19.372-.287a.075.075 0 0 1 .078-.01c3.927 1.764 8.18 1.764 12.061 0a.075.075 0 0 1 .079.009c.12.098.245.195.372.288a.075.075 0 0 1-.006.125c-.598.344-1.22.635-1.873.877a.075.075 0 0 0-.041.105c.36.687.772 1.341 1.225 1.962a.077.077 0 0 0 .084.028 19.963 19.963 0 0 0 6.002-2.981.076.076 0 0 0 .032-.054c.5-5.094-.838-9.52-3.549-13.442a.06.06 0 0 0-.031-.028zM8.02 15.278c-1.182 0-2.157-1.069-2.157-2.38 0-1.312.956-2.38 2.157-2.38 1.21 0 2.176 1.077 2.157 2.38 0 1.312-.956 2.38-2.157 2.38zm7.975 0c-1.183 0-2.157-1.069-2.157-2.38 0-1.312.955-2.38 2.157-2.38 1.21 0 2.176 1.077 2.157 2.38 0 1.312-.946 2.38-2.157 2.38z"/></svg>
                Discord Bot
                <?php if(!$discordStatus['is_healthy']): ?>
                    <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                <?php endif; ?>
            </button>
            <button @click="activeTab = 'settings'"
                    :class="activeTab === 'settings' ? 'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-lg shadow-primary-500/20' : 'text-dark-400 hover:text-white hover:bg-dark-800'"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                Configurações
            </button>
            <button @click="activeTab = 'logs'"
                    :class="activeTab === 'logs' ? 'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-lg shadow-primary-500/20' : 'text-dark-400 hover:text-white hover:bg-dark-800'"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                Logs
            </button>
            <button @click="activeTab = 'ocr'"
                    :class="activeTab === 'ocr' ? 'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-lg shadow-primary-500/20' : 'text-dark-400 hover:text-white hover:bg-dark-800'"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                OCR
                <?php if(count($ocrLogs) > 0): ?>
                    <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                <?php endif; ?>
            </button>
            <button @click="activeTab = 'drafts'"
                    :class="activeTab === 'drafts' ? 'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-lg shadow-primary-500/20' : 'text-dark-400 hover:text-white hover:bg-dark-800'"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                Drafts
                <?php if(count($activeDrafts) > 0): ?>
                    <span class="w-2 h-2 rounded-full bg-yellow-500 animate-pulse"></span>
                <?php endif; ?>
            </button>
            <button @click="activeTab = 'history'"
                    :class="activeTab === 'history' ? 'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-lg shadow-primary-500/20' : 'text-dark-400 hover:text-white hover:bg-dark-800'"
                    class="px-4 py-2 rounded-lg text-xs font-bold transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                Histórico
            </button>
        </div>

        <!-- TAB: DASHBOARD -->
        <div x-show="activeTab === 'dashboard'"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4"
             x-transition:enter-end="opacity-100 translate-y-0">

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Partidas Ativas -->
                <div class="lg:col-span-2">
                    <div class="bg-dark-900/50 rounded-xl border border-dark-800 overflow-hidden shadow-xl backdrop-blur-sm">
                        <div class="p-5 border-b border-dark-800 bg-dark-950/50 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <svg class="w-5 h-5 text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                                </svg>
                                <h3 class="font-bold text-white">Partidas Ativas (<?= count($activeMatches) ?>)</h3>
                            </div>
                        </div>
                        <div class="p-5 space-y-3 max-h-96 overflow-y-auto">
                            <?php if (count($activeMatches) === 0): ?>
                                <div class="text-center py-12 text-dark-500">
                                    <svg class="w-12 h-12 mx-auto mb-3 opacity-20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    <p class="text-sm italic">Nenhuma partida ativa</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($activeMatches as $m): ?>
                                    <div class="p-4 rounded-lg bg-dark-800/80 border border-dark-700">
                                        <div class="flex items-center justify-between mb-3">
                                            <div class="flex items-center gap-3">
                                                <span class="px-3 py-1 rounded-lg text-xs font-bold bg-green-500/10 text-green-400 border border-green-500/30 uppercase">
                                                    <?= $m['status'] ?>
                                                </span>
                                                <span class="text-sm text-dark-400 font-mono">#<?= $m['id'] ?></span>
                                            </div>
                                        </div>
                                        <div class="flex flex-wrap gap-2">
                                            <form method="POST" onsubmit="return confirm('Vitória VERDE?');" class="inline-block">
                                                <input type="hidden" name="action" value="finish_match">
                                                <input type="hidden" name="match_id" value="<?= $m['id'] ?>">
                                                <input type="hidden" name="winner" value="TIME_A">
                                                <button class="px-4 py-2 bg-gradient-to-r from-green-600 to-green-500 hover:from-green-500 hover:to-green-400 text-white rounded-lg text-xs font-bold transition-all shadow-lg shadow-green-500/20">
                                                    Verde Venceu
                                                </button>
                                            </form>
                                            <form method="POST" onsubmit="return confirm('Vitória AZUL?');" class="inline-block">
                                                <input type="hidden" name="action" value="finish_match">
                                                <input type="hidden" name="match_id" value="<?= $m['id'] ?>">
                                                <input type="hidden" name="winner" value="TIME_B">
                                                <button class="px-4 py-2 bg-gradient-to-r from-blue-600 to-blue-500 hover:from-blue-500 hover:to-blue-400 text-white rounded-lg text-xs font-bold transition-all shadow-lg shadow-blue-500/20">
                                                    Azul Venceu
                                                </button>
                                            </form>
                                            <form method="POST" onsubmit="return confirm('Cancelar partida?');" class="inline-block">
                                                <input type="hidden" name="action" value="cancel_match">
                                                <input type="hidden" name="match_id" value="<?= $m['id'] ?>">
                                                <button class="px-4 py-2 bg-dark-700 hover:bg-red-500/20 text-dark-300 hover:text-red-400 border border-dark-600 hover:border-red-500/30 rounded-lg text-xs font-bold transition-all">
                                                    Cancelar
                                                </button>
                                            </form>
                                            <button onclick="retryDiscord(<?= $m['id'] ?>)" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg text-xs font-bold transition-all shadow-lg shadow-indigo-500/20 flex items-center gap-1">
                                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24"><path d="M20.317 4.492c-1.53-.69-3.17-1.2-4.885-1.49a.075.075 0 0 0-.079.036c-.21.369-.444.85-.608 1.23a18.566 18.566 0 0 0-5.487 0 12.36 12.36 0 0 0-.617-1.23A.077.077 0 0 0 8.562 3c-1.714.29-3.354.8-4.885 1.491a.07.07 0 0 0-.032.027C.533 9.093-.32 13.555.099 17.961a.08.08 0 0 0 .031.055 20.03 20.03 0 0 0 5.993 2.98.078.078 0 0 0 .084-.026 13.83 13.83 0 0 0 1.226-1.963.074.074 0 0 0-.041-.104 13.201 13.201 0 0 1-1.872-.878.075.075 0 0 1-.008-.125c.126-.093.252-.19.372-.287a.075.075 0 0 1 .078-.01c3.927 1.764 8.18 1.764 12.061 0a.075.075 0 0 1 .079.009c.12.098.245.195.372.288a.075.075 0 0 1-.006.125c-.598.344-1.22.635-1.873.877a.075.075 0 0 0-.041.105c.36.687.772 1.341 1.225 1.962a.077.077 0 0 0 .084.028 19.963 19.963 0 0 0 6.002-2.981.076.076 0 0 0 .032-.054c.5-5.094-.838-9.52-3.549-13.442a.06.06 0 0 0-.031-.028zM8.02 15.278c-1.182 0-2.157-1.069-2.157-2.38 0-1.312.956-2.38 2.157-2.38 1.21 0 2.176 1.077 2.157 2.38 0 1.312-.956 2.38-2.157 2.38zm7.975 0c-1.183 0-2.157-1.069-2.157-2.38 0-1.312.955-2.38 2.157-2.38 1.21 0 2.176 1.077 2.157 2.38 0 1.312-.946 2.38-2.157 2.38z"/></svg>
                                                Retry Discord
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Resumo Rápido -->
                <div class="lg:col-span-1">
                    <div class="bg-dark-900/50 rounded-xl border border-dark-800 overflow-hidden shadow-xl backdrop-blur-sm p-5 space-y-4">
                        <h3 class="font-bold text-white mb-4">Resumo do Sistema</h3>

                        <div class="p-3 bg-primary-500/10 border border-primary-500/20 rounded-lg">
                            <div class="text-xs text-primary-400 mb-1">Fila Ranqueada</div>
                            <div class="text-2xl font-bold text-white"><?= count($queueRanqueada) ?> <span class="text-sm text-dark-400">jogadores</span></div>
                            <div class="text-xs text-dark-500 mt-1">Status: <?= $queueRanqueadaEnabled ? '✅ Ativa' : '❌ Desativada' ?></div>
                        </div>

                        <div class="p-3 bg-green-500/10 border border-green-500/20 rounded-lg">
                            <div class="text-xs text-green-400 mb-1">Fila Leagues</div>
                            <div class="text-2xl font-bold text-white"><?= count($queueLeague) ?> <span class="text-sm text-dark-400">jogadores</span></div>
                            <div class="text-xs text-dark-500 mt-1">Status: <?= $queueLeagueEnabled ? '✅ Ativa' : '❌ Desativada' ?></div>
                        </div>

                        <div class="p-3 bg-yellow-500/10 border border-yellow-500/20 rounded-lg">
                            <div class="text-xs text-yellow-400 mb-1">Drafts Ativos</div>
                            <div class="text-2xl font-bold text-white"><?= count($activeDrafts) ?></div>
                        </div>

                        <div class="p-3 bg-red-500/10 border border-red-500/20 rounded-lg">
                            <div class="text-xs text-red-400 mb-1">Denúncias Pendentes</div>
                            <div class="text-2xl font-bold text-white"><?= count(array_filter($reports, fn($r) => $r['status'] === 'PENDENTE')) ?></div>
                        </div>

                        <div class="p-3 bg-purple-500/10 border border-purple-500/20 rounded-lg">
                            <div class="text-xs text-purple-400 mb-1">Erros OCR</div>
                            <div class="text-2xl font-bold text-white"><?= count($ocrLogs) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB: HISTÓRICO -->
        <div x-show="activeTab === 'history'"
             style="display: none;"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4"
             x-transition:enter-end="opacity-100 translate-y-0">
            
            <div class="bg-dark-900/50 rounded-xl border border-dark-800 shadow-xl backdrop-blur-sm overflow-hidden">
                <div class="p-5 border-b border-dark-800 bg-dark-950/50 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <h3 class="font-bold text-white">Histórico de Partidas (Últimas 50)</h3>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="text-xs text-dark-400 border-b border-dark-800 bg-dark-900/50 uppercase tracking-wider">
                                <th class="p-4 font-medium">ID</th>
                                <th class="p-4 font-medium">Data/Hora</th>
                                <th class="p-4 font-medium">Status</th>
                                <th class="p-4 font-medium">Vencedor</th>
                                <th class="p-4 font-medium text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-dark-800">
                            <?php foreach ($matches as $m): ?>
                                <tr class="hover:bg-dark-800/50 transition-colors">
                                    <td class="p-4 text-sm font-mono text-dark-300">#<?= $m['id'] ?></td>
                                    <td class="p-4 text-sm text-white">
                                        <?= date('d/m/Y H:i', strtotime($m['created_at'])) ?>
                                    </td>
                                    <td class="p-4">
                                        <?php $statusColor = getMatchStatusBadgeClass($m['status']); ?>
                                        <span class="px-2.5 py-0.5 rounded text-xs font-bold border <?= $statusColor ?>">
                                            <?= $m['status'] ?>
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <?php if ($m['winner_team'] === 'TIME_A'): ?>
                                            <span class="text-blue-400 font-bold text-xs">TIME A (Azul)</span>
                                        <?php elseif ($m['winner_team'] === 'TIME_B'): ?>
                                            <span class="text-red-400 font-bold text-xs">TIME B (Vermelho)</span>
                                        <?php else: ?>
                                            <span class="text-dark-500 text-xs">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 text-right">
                                        <a href="match.php?id=<?= $m['id'] ?>" target="_blank" 
                                           class="inline-flex items-center gap-1 px-3 py-1.5 bg-dark-800 hover:bg-dark-700 border border-dark-700 hover:border-dark-600 rounded-lg text-xs font-bold text-white transition-all">
                                            Ver
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                            </svg>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB: FILAS -->
        <div x-show="activeTab === 'queues'"
             style="display: none;"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4"
             x-transition:enter-end="opacity-100 translate-y-0">

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                <!-- Fila Ranqueada -->
                <div class="bg-dark-900/50 rounded-xl border border-dark-800 shadow-xl backdrop-blur-sm">
                    <div class="p-5 border-b border-dark-800 bg-dark-950/50 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full <?= $queueRanqueadaEnabled ? 'bg-green-500 animate-pulse' : 'bg-red-500' ?>"></div>
                            <h3 class="font-bold text-white">Fila Ranqueada (<?= count($queueRanqueada) ?>)</h3>
                        </div>
                        <div class="flex gap-2">
                            <form method="POST">
                                <input type="hidden" name="action" value="add_bots">
                                <input type="hidden" name="queue_type" value="RANQUEADA">
                                <button type="submit" class="px-3 py-1.5 bg-purple-600 hover:bg-purple-500 text-white rounded-lg text-xs font-bold transition">
                                    + Bots
                                </button>
                            </form>
                            <form method="POST" onsubmit="return confirm('Limpar fila Ranqueada?');">
                                <input type="hidden" name="action" value="clear_queue">
                                <input type="hidden" name="queue_type" value="RANQUEADA">
                                <button type="submit" class="px-3 py-1.5 bg-red-600/20 hover:bg-red-600/40 text-red-400 rounded-lg text-xs font-bold transition border border-red-600/30">
                                    Limpar
                                </button>
                            </form>
                        </div>
                    </div>
                    <div class="p-3 space-y-2 max-h-96 overflow-y-auto">
                        <?php if (empty($queueRanqueada)): ?>
                            <div class="text-center py-8 text-dark-500 italic text-sm">Fila vazia</div>
                        <?php else: ?>
                            <?php foreach ($queueRanqueada as $entry): ?>
                                <div class="flex items-center justify-between p-3 rounded-lg bg-dark-800/80 border border-dark-700/50">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-primary-500/20 to-secondary-500/20 flex items-center justify-center border border-dark-700">
                                            <span class="text-xs font-bold text-white"><?= strtoupper(substr($entry['nickname'], 0, 1)) ?></span>
                                        </div>
                                        <div>
                                            <div class="text-sm font-bold text-white"><?= htmlspecialchars($entry['nickname']) ?></div>
                                            <div class="text-[10px] uppercase font-bold px-2 py-0.5 rounded w-fit mt-0.5 <?= $entry['role'] === 'GOLEIRO' ? 'bg-yellow-500/10 text-yellow-400 border border-yellow-500/20' : 'bg-blue-500/10 text-blue-400 border border-blue-500/20' ?>">
                                                <?= $entry['role'] ?>
                                            </div>
                                        </div>
                                    </div>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="remove_player">
                                        <input type="hidden" name="entry_id" value="<?= $entry['id'] ?>">
                                        <button class="text-dark-500 hover:text-red-400 transition">
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Fila Leagues -->
                <div class="bg-dark-900/50 rounded-xl border border-dark-800 shadow-xl backdrop-blur-sm">
                    <div class="p-5 border-b border-dark-800 bg-dark-950/50 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full <?= $queueLeagueEnabled ? 'bg-green-500 animate-pulse' : 'bg-red-500' ?>"></div>
                            <h3 class="font-bold text-white">Fila Leagues (<?= count($queueLeague) ?>)</h3>
                        </div>
                        <div class="flex gap-2">
                            <form method="POST">
                                <input type="hidden" name="action" value="add_bots">
                                <input type="hidden" name="queue_type" value="LEAGUE">
                                <button type="submit" class="px-3 py-1.5 bg-green-600 hover:bg-green-500 text-white rounded-lg text-xs font-bold transition">
                                    + Bots
                                </button>
                            </form>
                            <form method="POST" onsubmit="return confirm('Limpar fila Leagues?');">
                                <input type="hidden" name="action" value="clear_queue">
                                <input type="hidden" name="queue_type" value="LEAGUE">
                                <button type="submit" class="px-3 py-1.5 bg-red-600/20 hover:bg-red-600/40 text-red-400 rounded-lg text-xs font-bold transition border border-red-600/30">
                                    Limpar
                                </button>
                            </form>
                        </div>
                    </div>
                    <div class="p-3 space-y-2 max-h-96 overflow-y-auto">
                        <?php if (empty($queueLeague)): ?>
                            <div class="text-center py-8 text-dark-500 italic text-sm">Fila vazia</div>
                        <?php else: ?>
                            <?php foreach ($queueLeague as $entry): ?>
                                <div class="flex items-center justify-between p-3 rounded-lg bg-dark-800/80 border border-dark-700/50">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-green-500/20 to-blue-500/20 flex items-center justify-center border border-dark-700">
                                            <span class="text-xs font-bold text-white"><?= strtoupper(substr($entry['nickname'], 0, 1)) ?></span>
                                        </div>
                                        <div>
                                            <div class="text-sm font-bold text-white"><?= htmlspecialchars($entry['nickname']) ?></div>
                                            <div class="text-[10px] uppercase font-bold px-2 py-0.5 rounded w-fit mt-0.5 <?= $entry['role'] === 'GOLEIRO' ? 'bg-yellow-500/10 text-yellow-400 border border-yellow-500/20' : 'bg-blue-500/10 text-blue-400 border border-blue-500/20' ?>">
                                                <?= $entry['role'] ?>
                                            </div>
                                        </div>
                                    </div>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="remove_player">
                                        <input type="hidden" name="entry_id" value="<?= $entry['id'] ?>">
                                        <button class="text-dark-500 hover:text-red-400 transition">
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Logs de Fila -->
            <div class="bg-dark-900/50 rounded-xl border border-dark-800 shadow-xl backdrop-blur-sm">
                <div class="p-5 border-b border-dark-800 bg-dark-950/50 flex items-center justify-between">
                    <h3 class="font-bold text-white">Logs Recentes de Fila</h3>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-dark-400">Bloqueios (7d):</span>
                        <span class="px-2 py-1 bg-red-500/10 text-red-400 rounded text-xs font-bold"><?= $blockedStats['total_blocks'] ?? 0 ?></span>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-dark-950/80 text-dark-400 text-xs uppercase font-bold tracking-wider">
                            <tr>
                                <th class="p-3">Jogador</th>
                                <th class="p-3">Fila</th>
                                <th class="p-3">Ação</th>
                                <th class="p-3">Role</th>
                                <th class="p-3">Motivo</th>
                                <th class="p-3">Data</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-dark-800 text-sm">
                            <?php foreach ($queueLogs as $log): ?>
                                <tr class="hover:bg-dark-800/50 transition">
                                    <td class="p-3 text-white font-semibold"><?= htmlspecialchars($log['nickname']) ?></td>
                                    <td class="p-3">
                                        <span class="px-2 py-0.5 rounded text-xs font-bold <?= $log['queue_type'] === 'RANQUEADA' ? 'bg-primary-500/10 text-primary-400' : 'bg-green-500/10 text-green-400' ?>">
                                            <?= $log['queue_type'] ?>
                                        </span>
                                    </td>
                                    <td class="p-3">
                                        <span class="px-2 py-0.5 rounded text-xs font-bold <?php
                                            echo $log['action'] === 'JOINED' ? 'bg-green-500/10 text-green-400' :
                                                 ($log['action'] === 'LEFT' ? 'bg-yellow-500/10 text-yellow-400' :
                                                 ($log['action'] === 'BLOCKED' ? 'bg-red-500/10 text-red-400' :
                                                 'bg-orange-500/10 text-orange-400'));
                                        ?>">
                                            <?= $log['action'] ?>
                                        </span>
                                    </td>
                                    <td class="p-3 text-dark-300"><?= $log['role'] ?? '-' ?></td>
                                    <td class="p-3 text-dark-400 text-xs max-w-xs truncate"><?= htmlspecialchars($log['reason'] ?? '-') ?></td>
                                    <td class="p-3 text-dark-500 text-xs"><?= date('d/m H:i', strtotime($log['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB: REPORTS/DENÚNCIAS -->
        <div x-show="activeTab === 'reports'" class="space-y-6">
            <!-- Filtros de Denúncias -->
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                <h3 class="text-lg font-bold text-white mb-4">🔍 Filtros</h3>
                <form method="GET" action="admin.php" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <input type="hidden" name="tab" value="reports">

                    <div>
                        <label class="text-sm text-slate-400 mb-1 block">Status</label>
                        <select name="report_status" class="w-full px-3 py-2 bg-slate-700/50 border border-slate-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Todos</option>
                            <option value="PENDENTE" <?= ($_GET['report_status'] ?? '') === 'PENDENTE' ? 'selected' : '' ?>>Pendente</option>
                            <option value="EM_ANALISE" <?= ($_GET['report_status'] ?? '') === 'EM_ANALISE' ? 'selected' : '' ?>>Em Análise</option>
                            <option value="FINALIZADA" <?= ($_GET['report_status'] ?? '') === 'FINALIZADA' ? 'selected' : '' ?>>Finalizada</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-sm text-slate-400 mb-1 block">Motivo</label>
                        <select name="report_reason" class="w-full px-3 py-2 bg-slate-700/50 border border-slate-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Todos</option>
                            <option value="AFK" <?= ($_GET['report_reason'] ?? '') === 'AFK' ? 'selected' : '' ?>>AFK</option>
                            <option value="TOXICIDADE" <?= ($_GET['report_reason'] ?? '') === 'TOXICIDADE' ? 'selected' : '' ?>>Toxicidade</option>
                            <option value="TROLLAGEM" <?= ($_GET['report_reason'] ?? '') === 'TROLLAGEM' ? 'selected' : '' ?>>Trollagem</option>
                            <option value="OUTROS" <?= ($_GET['report_reason'] ?? '') === 'OUTROS' ? 'selected' : '' ?>>Outros</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-sm text-slate-400 mb-1 block">Jogador Denunciado</label>
                        <input type="text" name="player_name" value="<?= htmlspecialchars($_GET['player_name'] ?? '') ?>" placeholder="Nome/ID" class="w-full px-3 py-2 bg-slate-700/50 border border-slate-600 rounded-lg text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="flex items-end">
                        <button type="submit" class="w-full px-4 py-2 bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white rounded-lg font-semibold shadow-lg shadow-blue-500/30 transition-all duration-200">
                            Filtrar
                        </button>
                    </div>
                </form>
            </div>

            <!-- Lista de Denúncias -->
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                <h3 class="text-lg font-bold text-white mb-4">📋 Denúncias (<?= count($reports) ?>)</h3>

                <?php if (empty($reports)): ?>
                    <p class="text-center text-slate-400 py-8">Nenhuma denúncia encontrada.</p>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($reports as $report): ?>
                            <div class="bg-slate-700/30 border border-slate-600/50 rounded-lg p-4 hover:bg-slate-700/50 transition-colors">
                                <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                                    <!-- Info da Denúncia -->
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-2">
                                            <span class="px-2 py-1 rounded-lg text-xs font-semibold <?= getReportStatusBadgeClass($report['status']); ?>">
                                                <?= $report['status'] ?>
                                            </span>
                                            <span class="px-2 py-1 bg-red-500/20 text-red-300 border border-red-500/30 rounded-lg text-xs font-semibold">
                                                <?= $report['reason'] ?>
                                            </span>
                                            <span class="text-xs text-slate-500">
                                                <?= date('d/m/Y H:i', strtotime($report['created_at'])) ?>
                                            </span>
                                        </div>

                                        <p class="text-sm text-slate-300 mb-2">
                                            <strong>Denunciante:</strong>
                                            <a href="profile.php?id=<?= $report['reported_by_user_id'] ?>" class="text-blue-400 hover:underline">
                                                <?= htmlspecialchars($report['reporter_name'] ?? 'Desconhecido') ?>
                                            </a>
                                        </p>

                                        <p class="text-sm text-slate-300 mb-2">
                                            <strong>Denunciado:</strong>
                                            <?php if (!empty($report['reported_user_id'])): ?>
                                                <a href="profile.php?id=<?= $report['reported_user_id'] ?>" class="text-blue-400 hover:underline">
                                                    ID <?= $report['reported_user_id'] ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-slate-400"><?= htmlspecialchars($report['reported_player_name'] ?? 'Não informado') ?></span>
                                            <?php endif; ?>
                                        </p>

                                        <?php if (!empty($report['description'])): ?>
                                            <p class="text-sm text-slate-400 italic">"<?= htmlspecialchars($report['description']) ?>"</p>
                                        <?php endif; ?>

                                        <?php if (!empty($report['admin_notes'])): ?>
                                            <div class="mt-2 p-2 bg-blue-500/10 border border-blue-500/20 rounded">
                                                <p class="text-xs text-blue-300"><strong>Notas do Admin:</strong> <?= htmlspecialchars($report['admin_notes']) ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Ações -->
                                    <div class="flex flex-col gap-2 lg:min-w-[200px]">
                                        <form method="POST" action="admin.php">
                                            <input type="hidden" name="action" value="update_report_status">
                                            <input type="hidden" name="report_id" value="<?= $report['id'] ?>">
                                            <input type="hidden" name="tab" value="reports">

                                            <select name="new_status" class="w-full px-3 py-1.5 bg-slate-700 border border-slate-600 rounded-lg text-white text-sm mb-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                                <option value="PENDENTE" <?= $report['status'] === 'PENDENTE' ? 'selected' : '' ?>>Pendente</option>
                                                <option value="EM_ANALISE" <?= $report['status'] === 'EM_ANALISE' ? 'selected' : '' ?>>Em Análise</option>
                                                <option value="FINALIZADA" <?= $report['status'] === 'FINALIZADA' ? 'selected' : '' ?>>Finalizada</option>
                                            </select>

                                            <textarea name="admin_notes" placeholder="Notas do admin..." class="w-full px-3 py-2 bg-slate-700 border border-slate-600 rounded-lg text-white text-sm mb-2 focus:outline-none focus:ring-2 focus:ring-blue-500 placeholder-slate-500" rows="2"><?= htmlspecialchars($report['admin_notes'] ?? '') ?></textarea>

                                            <button type="submit" class="w-full px-3 py-1.5 bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white text-sm rounded-lg font-semibold shadow-lg shadow-green-500/30 transition-all duration-200">
                                                Salvar
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB: PERMISSIONS -->
        <div x-show="activeTab === 'permissions'" class="space-y-6">
            <!-- Gestão de Permissões -->
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                <h3 class="text-lg font-bold text-white mb-4">🔐 Gerenciamento de Permissões</h3>

                <!-- Busca de Usuário -->
                <form method="GET" action="admin.php" class="mb-6">
                    <input type="hidden" name="tab" value="permissions">
                    <label class="text-sm text-slate-400 mb-2 block">Buscar Usuário</label>
                    <div class="flex gap-2">
                        <input type="text" name="permission_search" value="<?= htmlspecialchars($permissionSearch) ?>" placeholder="Nome, ID ou Email..." class="flex-1 px-4 py-2 bg-slate-700/50 border border-slate-600 rounded-lg text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="submit" class="px-6 py-2 bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white rounded-lg font-semibold shadow-lg shadow-blue-500/30 transition-all duration-200">
                            Buscar
                        </button>
                    </div>
                </form>

                <!-- Lista de Usuários -->
                <div class="space-y-3">
                    <h4 class="text-sm font-semibold text-slate-300 mb-3">Usuários (admin / Leagues)</h4>

                    <?php
                    $params = [];
                    $sqlPerm = "SELECT id, nickname, email, is_admin, can_league_queue, discord_id FROM users";
                    if (!empty($permissionSearch)) {
                        $sqlPerm .= " WHERE nickname LIKE ? OR email LIKE ? OR id = ?";
                        $params[] = "%{$permissionSearch}%";
                        $params[] = "%{$permissionSearch}%";
                        $params[] = is_numeric($permissionSearch) ? (int)$permissionSearch : 0;
                    }
                    $sqlPerm .= " ORDER BY id DESC";
                    $stmtPerm = $pdo->prepare($sqlPerm);
                    $stmtPerm->execute($params);
                    $permissionUsers = $stmtPerm->fetchAll();
                    ?>

                    <?php if (empty($permissionUsers)): ?>
                        <p class="text-center text-slate-400 py-4">Nenhum usuário encontrado.</p>
                    <?php else: ?>
                        <?php foreach ($permissionUsers as $user): ?>
                            <div class="bg-slate-700/30 border border-slate-600/50 rounded-lg p-4">
                                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-1">
                                            <span class="font-semibold text-white"><?= htmlspecialchars($user['nickname']) ?></span>
                                            <?php if ($user['is_admin']): ?>
                                                <span class="px-2 py-0.5 bg-purple-500/20 text-purple-300 border border-purple-500/30 rounded text-xs font-semibold">ADMIN</span>
                                            <?php endif; ?>
                                            <?php if ($user['can_league_queue']): ?>
                                                <span class="px-2 py-0.5 bg-blue-500/20 text-blue-300 border border-blue-500/30 rounded text-xs font-semibold">LEAGUE</span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-xs text-slate-400">ID: <?= $user['id'] ?> | <?= htmlspecialchars($user['email']) ?></p>
                                    </div>

                                    <form method="POST" action="admin.php" class="flex items-center gap-3">
                                        <input type="hidden" name="action" value="toggle_permission">
                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                        <input type="hidden" name="tab" value="permissions">

                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" name="is_admin" value="1" <?= $user['is_admin'] ? 'checked' : '' ?> class="w-4 h-4 rounded border-slate-600 bg-slate-700 text-purple-500 focus:ring-2 focus:ring-purple-500">
                                            <span class="text-sm text-slate-300">Admin</span>
                                        </label>

                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" name="can_league_queue" value="1" <?= $user['can_league_queue'] ? 'checked' : '' ?> class="w-4 h-4 rounded border-slate-600 bg-slate-700 text-blue-500 focus:ring-2 focus:ring-blue-500">
                                            <span class="text-sm text-slate-300">League Queue</span>
                                        </label>

                                        <input type="text" name="reason" placeholder="Motivo..." class="px-3 py-1.5 bg-slate-700 border border-slate-600 rounded-lg text-white text-sm placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 w-40">

                                        <button type="submit" class="px-4 py-1.5 bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white text-sm rounded-lg font-semibold shadow-lg shadow-green-500/30 transition-all duration-200">
                                            Salvar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Logs de Alterações de Permissão -->
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                <h3 class="text-lg font-bold text-white mb-4">📜 Histórico de Alterações</h3>

                <?php
                $permissionLogs = $pdo->query("SELECT pl.*,
                                                       u.nickname AS user_nickname,
                                                       a.nickname AS admin_nickname
                                                FROM permission_logs pl
                                                LEFT JOIN users u ON pl.user_id = u.id
                                                LEFT JOIN users a ON pl.admin_id = a.id
                                                ORDER BY pl.created_at DESC
                                                LIMIT 50")->fetchAll();
                ?>

                <?php if (empty($permissionLogs)): ?>
                    <p class="text-center text-slate-400 py-4">Nenhuma alteração registrada.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-700 text-slate-400">
                                    <th class="text-left py-2 px-3">Data</th>
                                    <th class="text-left py-2 px-3">Usuário</th>
                                    <th class="text-left py-2 px-3">Permissão</th>
                                    <th class="text-left py-2 px-3">Alteração</th>
                                    <th class="text-left py-2 px-3">Admin</th>
                                    <th class="text-left py-2 px-3">Motivo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($permissionLogs as $log): ?>
                                    <tr class="border-b border-slate-700/50 hover:bg-slate-700/20">
                                        <td class="py-2 px-3 text-slate-400 whitespace-nowrap">
                                            <?= date('d/m/Y H:i', strtotime($log['created_at'])) ?>
                                        </td>
                                        <td class="py-2 px-3 text-white">
                                            <?= htmlspecialchars($log['user_nickname'] ?? 'ID ' . $log['user_id']) ?>
                                        </td>
                                        <td class="py-2 px-3">
                                            <span class="px-2 py-0.5 rounded text-xs font-semibold <?= $log['permission_type'] === 'is_admin' ? 'bg-purple-500/20 text-purple-300 border border-purple-500/30' : 'bg-blue-500/20 text-blue-300 border border-blue-500/30' ?>">
                                                <?= $log['permission_type'] === 'is_admin' ? 'Admin' : 'League Queue' ?>
                                            </span>
                                        </td>
                                        <td class="py-2 px-3">
                                            <span class="text-slate-500"><?= $log['old_value'] ? '✓' : '✗' ?></span>
                                            <span class="text-slate-500 mx-1">→</span>
                                            <span class="<?= $log['new_value'] ? 'text-green-400' : 'text-red-400' ?>"><?= $log['new_value'] ? '✓' : '✗' ?></span>
                                        </td>
                                        <td class="py-2 px-3 text-slate-300">
                                            <?= htmlspecialchars($log['admin_nickname'] ?? 'Sistema') ?>
                                        </td>
                                        <td class="py-2 px-3 text-slate-400 italic">
                                            <?= htmlspecialchars($log['reason'] ?? '-') ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB: USERS -->
        <div x-show="activeTab === 'users'" class="space-y-6">
            <!-- Filtros de Usuários -->
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                <h3 class="text-lg font-bold text-white mb-4">🔍 Filtros e Busca</h3>
                <form method="GET" action="admin.php" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <input type="hidden" name="tab" value="users">

                    <div>
                        <label class="text-sm text-slate-400 mb-1 block">Buscar</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" placeholder="Nome, Email ou ID..." class="w-full px-3 py-2 bg-slate-700/50 border border-slate-600 rounded-lg text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="text-sm text-slate-400 mb-1 block">Posição</label>
                        <select name="position" class="w-full px-3 py-2 bg-slate-700/50 border border-slate-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Todas</option>
                            <option value="TOP" <?= ($_GET['position'] ?? '') === 'TOP' ? 'selected' : '' ?>>Top</option>
                            <option value="JUNGLE" <?= ($_GET['position'] ?? '') === 'JUNGLE' ? 'selected' : '' ?>>Jungle</option>
                            <option value="MID" <?= ($_GET['position'] ?? '') === 'MID' ? 'selected' : '' ?>>Mid</option>
                            <option value="ADC" <?= ($_GET['position'] ?? '') === 'ADC' ? 'selected' : '' ?>>ADC</option>
                            <option value="SUPPORT" <?= ($_GET['position'] ?? '') === 'SUPPORT' ? 'selected' : '' ?>>Support</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-sm text-slate-400 mb-1 block">MMR Mínimo</label>
                        <input type="number" name="min_mmr" value="<?= htmlspecialchars($_GET['min_mmr'] ?? '') ?>" placeholder="Ex: 1000" class="w-full px-3 py-2 bg-slate-700/50 border border-slate-600 rounded-lg text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="text-sm text-slate-400 mb-1 block">Status</label>
                        <select name="banned" class="w-full px-3 py-2 bg-slate-700/50 border border-slate-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Todos</option>
                            <option value="0" <?= ($_GET['banned'] ?? '') === '0' ? 'selected' : '' ?>>Ativos</option>
                            <option value="1" <?= ($_GET['banned'] ?? '') === '1' ? 'selected' : '' ?>>Banidos</option>
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <button type="submit" class="flex-1 px-4 py-2 bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white rounded-lg font-semibold shadow-lg shadow-blue-500/30 transition-all duration-200">
                            Filtrar
                        </button>
                        <a href="admin.php?tab=users&export=csv" class="px-4 py-2 bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white rounded-lg font-semibold shadow-lg shadow-green-500/30 transition-all duration-200">
                            📥 CSV
                        </a>
                    </div>
                </form>
            </div>

            <!-- Lista de Usuários -->
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                <h3 class="text-lg font-bold text-white mb-4">👥 Usuários (<?= count($users) ?>)</h3>

                <?php if (empty($users)): ?>
                    <p class="text-center text-slate-400 py-8">Nenhum usuário encontrado.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-700 text-slate-400">
                                    <th class="text-left py-2 px-3">ID</th>
                                    <th class="text-left py-2 px-3">Usuário</th>
                                    <th class="text-left py-2 px-3">Email</th>
                                    <th class="text-left py-2 px-3">Posição</th>
                                    <th class="text-left py-2 px-3">MMR</th>
                                    <th class="text-left py-2 px-3">Discord</th>
                                    <th class="text-left py-2 px-3">Status</th>
                                    <th class="text-right py-2 px-3">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr class="border-b border-slate-700/50 hover:bg-slate-700/20">
                                        <td class="py-2 px-3 text-slate-400"><?= $user['id'] ?></td>
                                        <td class="py-2 px-3">
                                            <div class="flex items-center gap-2">
                                                <?php if (!empty($user['avatar'])): ?>
                                                    <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" class="w-6 h-6 rounded-full">
                                                <?php endif; ?>
                                                <span class="text-white font-semibold"><?= htmlspecialchars($user['nickname']) ?></span>
                                                <?php if ($user['is_admin']): ?>
                                                    <span class="px-1.5 py-0.5 bg-purple-500/20 text-purple-300 border border-purple-500/30 rounded text-xs font-semibold">ADMIN</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="py-2 px-3 text-slate-300"><?= htmlspecialchars($user['email']) ?></td>
                                        <td class="py-2 px-3">
                                            <span class="px-2 py-0.5 bg-blue-500/20 text-blue-300 border border-blue-500/30 rounded text-xs font-semibold">
                                                <?= htmlspecialchars($user['preferred_position'] ?? 'N/A') ?>
                                            </span>
                                        </td>
                                        <td class="py-2 px-3 text-white font-semibold"><?= $user['mmr'] ?? 1000 ?></td>
                                        <td class="py-2 px-3 text-slate-400">
                                            <?= !empty($user['discord_id']) ? '✓' : '✗' ?>
                                        </td>
                                        <td class="py-2 px-3">
                                            <?php if ($user['is_banned']): ?>
                                                <span class="px-2 py-0.5 bg-red-500/20 text-red-300 border border-red-500/30 rounded text-xs font-semibold">BANIDO</span>
                                            <?php else: ?>
                                                <span class="px-2 py-0.5 bg-green-500/20 text-green-300 border border-green-500/30 rounded text-xs font-semibold">ATIVO</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2 px-3">
                                            <div class="flex items-center justify-end gap-2">
                                                <!-- Reset Password -->
                                                <form method="POST" action="admin.php" class="inline" onsubmit="return confirm('Resetar senha deste usuário?')">
                                                    <input type="hidden" name="action" value="reset_password">
                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                    <input type="hidden" name="tab" value="users">
                                                    <button type="submit" class="px-2 py-1 bg-blue-500/20 text-blue-300 border border-blue-500/30 rounded text-xs hover:bg-blue-500/30 transition-colors" title="Reset senha">
                                                        🔑
                                                    </button>
                                                </form>

                                                <!-- Unlink Discord -->
                                                <?php if (!empty($user['discord_id'])): ?>
                                                    <form method="POST" action="admin.php" class="inline" onsubmit="return confirm('Desvincular Discord deste usuário?')">
                                                        <input type="hidden" name="action" value="unlink_discord">
                                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                        <input type="hidden" name="tab" value="users">
                                                        <button type="submit" class="px-2 py-1 bg-yellow-500/20 text-yellow-300 border border-yellow-500/30 rounded text-xs hover:bg-yellow-500/30 transition-colors" title="Desvincular Discord">
                                                            🔗
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                                <!-- Ban/Unban -->
                                                <form method="POST" action="admin.php" class="inline" onsubmit="return confirm('<?= $user['is_banned'] ? 'Desbanir' : 'Banir' ?> este usuário?')">
                                                    <input type="hidden" name="action" value="<?= $user['is_banned'] ? 'unban_user' : 'ban_user' ?>">
                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                    <input type="hidden" name="tab" value="users">
                                                    <?php if (!$user['is_banned']): ?>
                                                        <input type="text" name="reason" placeholder="Motivo do ban..." class="px-2 py-1 bg-slate-700 border border-slate-600 rounded text-white text-xs w-32" required>
                                                    <?php endif; ?>
                                                    <button type="submit" class="px-2 py-1 <?= $user['is_banned'] ? 'bg-green-500/20 text-green-300 border-green-500/30' : 'bg-red-500/20 text-red-300 border-red-500/30' ?> border rounded text-xs hover:opacity-80 transition-colors" title="<?= $user['is_banned'] ? 'Desbanir' : 'Banir' ?>">
                                                        <?= $user['is_banned'] ? '✓' : '🚫' ?>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB: DISCORD BOT -->
        <div x-show="activeTab === 'discord'" class="space-y-6">
            <!-- Status do Bot -->
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                <h3 class="text-lg font-bold text-white mb-4">🤖 Status do Discord Bot</h3>

                <?php
                $botStatus = $discordBotService->getStatus();
                $lastHeartbeat = $botStatus['last_heartbeat'] ?? null;
                $isHealthy = $botStatus && $lastHeartbeat && (time() - strtotime($lastHeartbeat)) < 120;
                ?>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Status Card -->
                    <div class="bg-slate-700/30 border border-slate-600/50 rounded-lg p-4">
                        <div class="flex items-center gap-3 mb-2">
                            <div class="w-4 h-4 rounded-full <?= $isHealthy ? 'bg-green-500 animate-pulse' : 'bg-red-500' ?>"></div>
                            <h4 class="font-semibold text-white">Status Geral</h4>
                        </div>
                        <p class="text-2xl font-bold <?= $isHealthy ? 'text-green-400' : 'text-red-400' ?>">
                            <?= $isHealthy ? 'ONLINE' : 'OFFLINE' ?>
                        </p>
                        <p class="text-xs text-slate-400 mt-1">
                            Último heartbeat: <?= ($botStatus && $lastHeartbeat) ? date('d/m/Y H:i:s', strtotime($lastHeartbeat)) : 'N/A' ?>
                        </p>
                    </div>

                    <!-- Canais Ativos -->
                    <div class="bg-slate-700/30 border border-slate-600/50 rounded-lg p-4">
                        <h4 class="font-semibold text-white mb-2">📡 Canais Ativos</h4>
                        <p class="text-2xl font-bold text-blue-400">
                            <?= $botStatus['active_channels'] ?? 0 ?>
                        </p>
                        <p class="text-xs text-slate-400 mt-1">
                            Canais de voz/texto criados
                        </p>
                    </div>

                    <!-- Ações Rápidas -->
                    <div class="bg-slate-700/30 border border-slate-600/50 rounded-lg p-4">
                        <h4 class="font-semibold text-white mb-3">⚡ Ações</h4>
                        <form method="POST" action="admin.php" onsubmit="return confirm('Limpar canais órfãos do Discord?')">
                            <input type="hidden" name="action" value="cleanup_discord_channels">
                            <input type="hidden" name="tab" value="discord">
                            <button type="submit" class="w-full px-4 py-2 bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white rounded-lg font-semibold shadow-lg shadow-orange-500/30 transition-all duration-200">
                                🧹 Cleanup Canais
                            </button>
                        </form>
                    </div>
                </div>

                <?php if ($botStatus && !empty($botStatus['error_message'])): ?>
                    <div class="mt-4 p-4 bg-red-500/10 border border-red-500/30 rounded-lg">
                        <p class="text-sm text-red-300">
                            <strong>Erro:</strong> <?= htmlspecialchars($botStatus['error_message']) ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Canais por Partida -->
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                <h3 class="text-lg font-bold text-white mb-4">📋 Canais por Partida</h3>

                <?php
                $activeChannels = [];
                ?>

                <?php if (empty($activeChannels)): ?>
                    <p class="text-center text-slate-400 py-4">Nenhum canal ativo no momento.</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($activeChannels as $channel): ?>
                            <div class="bg-slate-700/30 border border-slate-600/50 rounded-lg p-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="flex items-center gap-2 mb-1">
                                            <span class="font-semibold text-white">Partida #<?= $channel['id'] ?></span>
                                            <span class="px-2 py-0.5 <?= $channel['status'] === 'EM_ANDAMENTO' ? 'bg-green-500/20 text-green-300 border-green-500/30' : 'bg-blue-500/20 text-blue-300 border-blue-500/30' ?> border rounded text-xs font-semibold">
                                                <?= $channel['status'] ?>
                                            </span>
                                        </div>
                                        <div class="text-xs text-slate-400 space-y-1">
                                            <?php if ($channel['discord_voice_channel_id']): ?>
                                                <p>🔊 Voz: <?= htmlspecialchars($channel['discord_voice_channel_id']) ?></p>
                                            <?php endif; ?>
                                            <?php if ($channel['discord_text_channel_id']): ?>
                                                <p>💬 Texto: <?= htmlspecialchars($channel['discord_text_channel_id']) ?></p>
                                            <?php endif; ?>
                                            <p>⏰ Criado: <?= date('d/m/Y H:i', strtotime($channel['created_at'])) ?></p>
                                        </div>
                                    </div>
                                    <form method="POST" action="admin.php" class="inline" onsubmit="return confirm('Deletar canais desta partida?')">
                                        <input type="hidden" name="action" value="delete_match_channels">
                                        <input type="hidden" name="match_id" value="<?= $channel['id'] ?>">
                                        <input type="hidden" name="tab" value="discord">
                                        <button type="submit" class="px-3 py-1.5 bg-red-500/20 text-red-300 border border-red-500/30 rounded text-xs hover:bg-red-500/30 transition-colors">
                                            🗑️ Deletar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB: SETTINGS -->
        <div x-show="activeTab === 'settings'" class="space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Configurações de Filas -->
                <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                    <h3 class="text-lg font-bold text-white mb-4">⚙️ Configurações de Filas</h3>

                    <form method="POST" action="admin.php" class="space-y-4">
                        <input type="hidden" name="action" value="update_queue_settings">
                        <input type="hidden" name="tab" value="settings">

                        <div>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="queue_ranqueada_enabled" value="1" <?= $settingsService->isQueueEnabled('RANQUEADA') ? 'checked' : '' ?> class="w-5 h-5 rounded border-slate-600 bg-slate-700 text-blue-500 focus:ring-2 focus:ring-blue-500">
                                <div>
                                    <span class="text-white font-semibold">Fila Ranqueada Ativa</span>
                                    <p class="text-xs text-slate-400">Permitir que jogadores entrem na fila ranqueada</p>
                                </div>
                            </label>
                        </div>

                        <div>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="queue_league_enabled" value="1" <?= $settingsService->isQueueEnabled('LEAGUE') ? 'checked' : '' ?> class="w-5 h-5 rounded border-slate-600 bg-slate-700 text-blue-500 focus:ring-2 focus:ring-blue-500">
                                <div>
                                    <span class="text-white font-semibold">Fila Leagues Ativa</span>
                                    <p class="text-xs text-slate-400">Permitir que jogadores com permissão entrem na fila leagues</p>
                                </div>
                            </label>
                        </div>

                        <div>
                            <label class="text-sm text-slate-400 mb-2 block">Timeout do Draft (segundos)</label>
                            <input type="number" name="draft_timeout" value="<?= $settingsService->get('draft_timeout', 30) ?>" min="10" max="120" class="w-full px-4 py-2 bg-slate-700/50 border border-slate-600 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-slate-400 mt-1">Tempo limite para cada pick no draft (10-120 segundos)</p>
                        </div>

                        <button type="submit" class="w-full px-4 py-2 bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white rounded-lg font-semibold shadow-lg shadow-green-500/30 transition-all duration-200">
                            Salvar Configurações
                        </button>
                    </form>
                </div>

                <!-- Modo Manutenção e Banner -->
                <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                    <h3 class="text-lg font-bold text-white mb-4">🚧 Manutenção e Avisos</h3>

                    <form method="POST" action="admin.php" class="space-y-4">
                        <input type="hidden" name="action" value="update_maintenance_settings">
                        <input type="hidden" name="tab" value="settings">

                        <div>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="maintenance_mode" value="1" <?= $settingsService->get('maintenance_mode', false) ? 'checked' : '' ?> class="w-5 h-5 rounded border-slate-600 bg-slate-700 text-orange-500 focus:ring-2 focus:ring-orange-500">
                                <div>
                                    <span class="text-white font-semibold">Modo Manutenção</span>
                                    <p class="text-xs text-slate-400">Bloquear acesso ao sistema (exceto admins)</p>
                                </div>
                            </label>
                        </div>

                        <div>
                            <label class="flex items-center gap-3 cursor-pointer mb-2">
                                <input type="checkbox" name="banner_active" value="1" <?= $settingsService->get('banner_active', false) ? 'checked' : '' ?> class="w-5 h-5 rounded border-slate-600 bg-slate-700 text-blue-500 focus:ring-2 focus:ring-blue-500">
                                <span class="text-white font-semibold">Banner de Aviso Ativo</span>
                            </label>
                            <textarea name="banner_message" placeholder="Mensagem do banner para os usuários..." class="w-full px-4 py-2 bg-slate-700/50 border border-slate-600 rounded-lg text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500" rows="3"><?= htmlspecialchars($settingsService->get('banner_message', '')) ?></textarea>
                            <p class="text-xs text-slate-400 mt-1">Esta mensagem aparecerá no topo de todas as páginas</p>
                        </div>

                        <button type="submit" class="w-full px-4 py-2 bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white rounded-lg font-semibold shadow-lg shadow-orange-500/30 transition-all duration-200">
                            Salvar Manutenção
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- TAB: LOGS -->
        <div x-show="activeTab === 'logs'" class="space-y-6">
            <!-- Logs de Moderação -->
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                <h3 class="text-lg font-bold text-white mb-4">📋 Logs de Moderação</h3>

                <?php
                $moderationLogs = $pdo->query("SELECT ml.*, a.nickname AS admin_nickname, u.nickname AS target_nickname
                                               FROM moderation_logs ml
                                               LEFT JOIN users a ON ml.admin_id = a.id
                                               LEFT JOIN users u ON ml.target_user_id = u.id
                                               ORDER BY ml.created_at DESC
                                               LIMIT 100")->fetchAll();
                ?>

                <?php if (empty($moderationLogs)): ?>
                    <p class="text-center text-slate-400 py-4">Nenhum log de moderação.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-700 text-slate-400">
                                    <th class="text-left py-2 px-3">Data</th>
                                    <th class="text-left py-2 px-3">Admin</th>
                                    <th class="text-left py-2 px-3">Ação</th>
                                    <th class="text-left py-2 px-3">Alvo</th>
                                    <th class="text-left py-2 px-3">Detalhes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($moderationLogs as $log): ?>
                                    <tr class="border-b border-slate-700/50 hover:bg-slate-700/20">
                                        <td class="py-2 px-3 text-slate-400 whitespace-nowrap">
                                            <?= date('d/m/Y H:i', strtotime($log['created_at'])) ?>
                                        </td>
                                        <td class="py-2 px-3 text-white">
                                            <?= htmlspecialchars($log['admin_nickname'] ?? 'Sistema') ?>
                                        </td>
                        <td class="py-2 px-3">
                                            <span class="px-2 py-0.5 rounded text-xs font-semibold <?= getModerationActionBadgeClass($log['action_type']); ?>">
                                                <?= str_replace('_', ' ', $log['action_type']) ?>
                                            </span>
                                        </td>
                                        <td class="py-2 px-3 text-slate-300">
                                            <?= $log['target_nickname'] ? htmlspecialchars($log['target_nickname']) : ($log['target_user_id'] ? 'ID ' . $log['target_user_id'] : '-') ?>
                                        </td>
                                        <td class="py-2 px-3 text-slate-400 text-xs">
                                            <?php
                                            $details = json_decode($log['details'], true);
                                            if ($details) {
                                                echo htmlspecialchars(json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Logs de Erros PHP (se arquivo existir) -->
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                <h3 class="text-lg font-bold text-white mb-4">⚠️ Erros PHP Recentes</h3>

                <?php
                $errorLogPath = '../logs/error.log';
                if (file_exists($errorLogPath)) {
                    $errorLines = array_slice(file($errorLogPath), -50);
                    $errorLines = array_reverse($errorLines);
                } else {
                    $errorLines = [];
                }
                ?>

                <?php if (empty($errorLines)): ?>
                    <p class="text-center text-slate-400 py-4">Nenhum erro registrado ou arquivo de log não encontrado.</p>
                <?php else: ?>
                    <div class="bg-slate-900/50 rounded-lg p-4 overflow-x-auto">
                        <pre class="text-xs text-red-300 font-mono"><?php
                            foreach ($errorLines as $line) {
                                echo htmlspecialchars($line);
                            }
                        ?></pre>
                    </div>
                <?php endif; ?>
            </div>
        </div>

                <!-- TAB: OCR -->
        <div x-show="activeTab === 'ocr'" style="display:none;" x-transition:enter="transition ease-out duration-200 opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6 mb-6">
                <h3 class="text-lg font-bold text-white mb-4">Pend?ncias de OCR</h3>
                <?php if (empty($ocrLogs)): ?>
                    <p class="text-center text-slate-400 py-4">Nenhuma pend?ncia de OCR.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="border-b border-slate-700 text-slate-400">
                                <tr>
                                    <th class="py-2 px-3 text-left">ID</th>
                                    <th class="py-2 px-3 text-left">Partida</th>
                                    <th class="py-2 px-3 text-left">Status</th>
                                    <th class="py-2 px-3 text-left">Criado em</th>
                                    <th class="py-2 px-3 text-left">A??o</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-700/50">
                                <?php foreach ($ocrLogs as $log): ?>
                                    <tr class="hover:bg-slate-700/20">
                                        <td class="py-2 px-3 text-slate-300 font-mono">#<?= $log['id']; ?></td>
                                        <td class="py-2 px-3 text-white font-semibold"><?= htmlspecialchars($log['partida_id'] ?? '-'); ?></td>
                                        <td class="py-2 px-3 text-xs">
                                            <span class="px-2 py-1 rounded border border-yellow-500/30 bg-yellow-500/10 text-yellow-300 uppercase font-bold">
                                                <?= htmlspecialchars($log['status']); ?>
                                            </span>
                                        </td>
                                        <td class="py-2 px-3 text-slate-400"><?= $log['created_at']; ?></td>
                                        <td class="py-2 px-3">
                                            <form method="POST" action="admin.php">
                                                <input type="hidden" name="action" value="reprocess_ocr">
                                                <input type="hidden" name="log_id" value="<?= $log['id']; ?>">
                                                <button type="submit" class="text-primary-400 hover:text-white text-xs font-bold">Reprocessar</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB: Drafts -->
        <div x-show="activeTab === 'drafts'" style="display:none;" x-transition:enter="transition ease-out duration-200 opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                <h3 class="text-lg font-bold text-white mb-4">Drafts em andamento</h3>
                <?php if (empty($activeDrafts)): ?>
                    <p class="text-center text-slate-400 py-4">Nenhum draft ativo no momento.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="border-b border-slate-700 text-slate-400">
                                <tr>
                                    <th class="py-2 px-3 text-left">ID</th>
                                    <th class="py-2 px-3 text-left">Capit?es</th>
                                    <th class="py-2 px-3 text-left">Pick</th>
                                    <th class="py-2 px-3 text-left">Timer</th>
                                    <th class="py-2 px-3 text-left">Match</th>
                                    <th class="py-2 px-3 text-left">Criado</th>
                                    <th class="py-2 px-3 text-left">A??es</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-700/50">
                                <?php foreach ($activeDrafts as $draft): ?>
                                    <tr class="hover:bg-slate-700/20">
                                        <td class="py-2 px-3 text-slate-300 font-mono">#<?= $draft['id']; ?></td>
                                        <td class="py-2 px-3">
                                            <div class="flex flex-col gap-1 text-white">
                                                <span class="font-semibold"><?= htmlspecialchars($draft['captain_a']); ?></span>
                                                <span class="font-semibold text-red-300"><?= htmlspecialchars($draft['captain_b']); ?></span>
                                            </div>
                                        </td>
                                        <td class="py-2 px-3 text-slate-300"><?= $draft['current_pick']; ?>/8</td>
                                        <td class="py-2 px-3 text-slate-300"><?= max(0, (int)$draft['seconds_remaining']); ?>s</td>
                                        <td class="py-2 px-3 text-slate-400"><?= htmlspecialchars($draft['match_status'] ?? 'DRAFT'); ?></td>
                                        <td class="py-2 px-3 text-slate-400"><?= $draft['created_at']; ?></td>
                                        <td class="py-2 px-3">
                                            <form method="POST" onsubmit="return confirm('Cancelar este draft?');">
                                                <input type="hidden" name="action" value="cancel_draft_admin">
                                                <input type="hidden" name="draft_id" value="<?= $draft['id']; ?>">
                                                <button type="submit" class="text-red-400 hover:text-white text-xs font-bold">Cancelar</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB: LOGS -->
        <div x-show="activeTab === 'logs'" class="space-y-6">
            <!-- Logs de Moderação -->
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                <h3 class="text-lg font-bold text-white mb-4">📋 Logs de Moderação</h3>

                <?php
                $moderationLogs = $pdo->query("SELECT ml.*, a.nickname AS admin_nickname, u.nickname AS target_nickname
                                               FROM moderation_logs ml
                                               LEFT JOIN users a ON ml.admin_id = a.id
                                               LEFT JOIN users u ON ml.target_user_id = u.id
                                               ORDER BY ml.created_at DESC
                                               LIMIT 100")->fetchAll();
                ?>

                <?php if (empty($moderationLogs)): ?>
                    <p class="text-center text-slate-400 py-4">Nenhum log de moderação.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-700 text-slate-400">
                                    <th class="text-left py-2 px-3">Data</th>
                                    <th class="text-left py-2 px-3">Admin</th>
                                    <th class="text-left py-2 px-3">Ação</th>
                                    <th class="text-left py-2 px-3">Alvo</th>
                                    <th class="text-left py-2 px-3">Detalhes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($moderationLogs as $log): ?>
                                    <tr class="border-b border-slate-700/50 hover:bg-slate-700/20">
                                        <td class="py-2 px-3 text-slate-400 whitespace-nowrap">
                                            <?= date('d/m/Y H:i', strtotime($log['created_at'])) ?>
                                        </td>
                                        <td class="py-2 px-3 text-white">
                                            <?= htmlspecialchars($log['admin_nickname'] ?? 'Sistema') ?>
                                        </td>
                                        <td class="py-2 px-3">
                                            <span class="px-2 py-0.5 rounded text-xs font-semibold <?= getModerationActionBadgeClass($log['action_type']); ?>">
                                                <?= str_replace('_', ' ', $log['action_type']) ?>
                                            </span>
                                        </td>
                                        <td class="py-2 px-3 text-slate-300">
                                            <?= $log['target_nickname'] ? htmlspecialchars($log['target_nickname']) : ($log['target_user_id'] ? 'ID ' . $log['target_user_id'] : '-') ?>
                                        </td>
                                        <td class="py-2 px-3 text-slate-400 text-xs">
                                            <?php
                                            $details = json_decode($log['details'], true);
                                            if ($details) {
                                                echo htmlspecialchars(json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Logs de Erros PHP (se arquivo existir) -->
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                <h3 class="text-lg font-bold text-white mb-4">⚠️ Erros PHP Recentes</h3>

                <?php
                $errorLogPath = '../logs/error.log';
                if (file_exists($errorLogPath)) {
                    $errorLines = array_slice(file($errorLogPath), -50);
                    $errorLines = array_reverse($errorLines);
                } else {
                    $errorLines = [];
                }
                ?>

                <?php if (empty($errorLines)): ?>
                    <p class="text-center text-slate-400 py-4">Nenhum erro registrado ou arquivo de log não encontrado.</p>
                <?php else: ?>
                    <div class="bg-slate-900/50 rounded-lg p-4 overflow-x-auto">
                        <pre class="text-xs text-red-300 font-mono"><?php
                            foreach ($errorLines as $line) {
                                echo htmlspecialchars($line);
                            }
                        ?></pre>
                    </div>
                <?php endif; ?>
            </div>
        </div>

                <!-- TAB: OCR -->
        <div x-show="activeTab === 'ocr'" style="display:none;" x-transition:enter="transition ease-out duration-200 opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6 mb-6">
                <h3 class="text-lg font-bold text-white mb-4">Pend?ncias de OCR</h3>
                <?php if (empty($ocrLogs)): ?>
                    <p class="text-center text-slate-400 py-4">Nenhuma pend?ncia de OCR.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="border-b border-slate-700 text-slate-400">
                                <tr>
                                    <th class="py-2 px-3 text-left">ID</th>
                                    <th class="py-2 px-3 text-left">Partida</th>
                                    <th class="py-2 px-3 text-left">Status</th>
                                    <th class="py-2 px-3 text-left">Criado em</th>
                                    <th class="py-2 px-3 text-left">A??o</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-700/50">
                                <?php foreach ($ocrLogs as $log): ?>
                                    <tr class="hover:bg-slate-700/20">
                                        <td class="py-2 px-3 text-slate-300 font-mono">#<?= $log['id']; ?></td>
                                        <td class="py-2 px-3 text-white font-semibold"><?= htmlspecialchars($log['partida_id'] ?? '-'); ?></td>
                                        <td class="py-2 px-3 text-xs">
                                            <span class="px-2 py-1 rounded border border-yellow-500/30 bg-yellow-500/10 text-yellow-300 uppercase font-bold">
                                                <?= htmlspecialchars($log['status']); ?>
                                            </span>
                                        </td>
                                        <td class="py-2 px-3 text-slate-400"><?= $log['created_at']; ?></td>
                                        <td class="py-2 px-3">
                                            <form method="POST" action="admin.php">
                                                <input type="hidden" name="action" value="reprocess_ocr">
                                                <input type="hidden" name="log_id" value="<?= $log['id']; ?>">
                                                <button type="submit" class="text-primary-400 hover:text-white text-xs font-bold">Reprocessar</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB: Drafts -->
        <div x-show="activeTab === 'drafts'" style="display:none;" x-transition:enter="transition ease-out duration-200 opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
            <div class="bg-slate-800/40 backdrop-blur-sm border border-slate-700/50 rounded-xl p-6">
                <h3 class="text-lg font-bold text-white mb-4">Drafts em andamento</h3>
                <?php if (empty($activeDrafts)): ?>
                    <p class="text-center text-slate-400 py-4">Nenhum draft ativo no momento.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="border-b border-slate-700 text-slate-400">
                                <tr>
                                    <th class="py-2 px-3 text-left">ID</th>
                                    <th class="py-2 px-3 text-left">Capit?es</th>
                                    <th class="py-2 px-3 text-left">Pick</th>
                                    <th class="py-2 px-3 text-left">Timer</th>
                                    <th class="py-2 px-3 text-left">Match</th>
                                    <th class="py-2 px-3 text-left">Criado</th>
                                    <th class="py-2 px-3 text-left">A??es</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-700/50">
                                <?php foreach ($activeDrafts as $draft): ?>
                                    <tr class="hover:bg-slate-700/20">
                                        <td class="py-2 px-3 text-slate-300 font-mono">#<?= $draft['id']; ?></td>
                                        <td class="py-2 px-3">
                                            <div class="flex flex-col gap-1 text-white">
                                                <span class="font-semibold"><?= htmlspecialchars($draft['captain_a']); ?></span>
                                                <span class="font-semibold text-red-300"><?= htmlspecialchars($draft['captain_b']); ?></span>
                                            </div>
                                        </td>
                                        <td class="py-2 px-3 text-slate-300"><?= $draft['current_pick']; ?>/8</td>
                                        <td class="py-2 px-3 text-slate-300"><?= max(0, (int)$draft['seconds_remaining']); ?>s</td>
                                        <td class="py-2 px-3 text-slate-400"><?= htmlspecialchars($draft['match_status'] ?? 'DRAFT'); ?></td>
                                        <td class="py-2 px-3 text-slate-400"><?= $draft['created_at']; ?></td>
                                        <td class="py-2 px-3">
                                            <form method="POST" onsubmit="return confirm('Cancelar este draft?');">
                                                <input type="hidden" name="action" value="cancel_draft_admin">
                                                <input type="hidden" name="draft_id" value="<?= $draft['id']; ?>">
                                                <button type="submit" class="text-red-400 hover:text-white text-xs font-bold">Cancelar</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>


    </div>
</div>

<script>
        function retryDiscord(matchId) {
        if (!confirm('Tentar recriar canais do Discord para Match #' + matchId + '?')) return;

        const btn = event.currentTarget;
        const originalText = btn.innerHTML;
        btn.innerHTML = '...';
        btn.disabled = true;

        const formData = new FormData();
        formData.append('action', 'admin_retry_discord');
        formData.append('match_id', matchId);

        fetch('api/match_api.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Canais recriados com sucesso!');
            } else {
                alert('Erro: ' + (data.error || 'Erro desconhecido'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Erro na requisição');
        })
        .finally(() => {
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    }
</script>
<?php include '../includes/footer.php'; ?>
