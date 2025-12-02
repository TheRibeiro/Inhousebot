<?php
require_once '../config/autoload.php';
Auth::check();

header('Content-Type: application/json');

$reportService = new ReportService($pdo);
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$userId = $_SESSION['user_id'];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
        $reportedPlayerId = !empty($_POST['reported_player_id']) ? (int)$_POST['reported_player_id'] : null;
        $reportedPlayerName = trim($_POST['reported_player_name'] ?? '');
        $reason = $_POST['reason'] ?? '';
        $customReason = trim($_POST['custom_reason'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (!$reportedPlayerId && !$reportedPlayerName) {
            throw new Exception('Jogador denunciado é obrigatório.');
        }
        if ($reason === 'OUTRO' && strlen($customReason) < 3) {
            throw new Exception('Descreva o motivo em "Outro".');
        }

        $reportService->createReport(
            $reportedPlayerId,
            $reportedPlayerName ?: 'Jogador',
            $reason,
            $customReason ?: null,
            $description,
            $userId
        );
        echo json_encode(['success' => true]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'list') {
        // Apenas admins
        if (!Auth::isAdmin()) {
            throw new Exception('Acesso negado.');
        }
        $filters = [
            'reason' => $_GET['reason'] ?? null,
            'status' => $_GET['status'] ?? null,
            'reported_player_name' => $_GET['reported_player_name'] ?? null
        ];
        $reports = $reportService->listReports($filters);
        echo json_encode(['success' => true, 'reports' => $reports]);
        exit;
    }

    throw new Exception('Ação inválida.');
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
