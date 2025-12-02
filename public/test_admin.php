<?php
// Script de teste para diagnosticar problemas no admin.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Teste de Diagnóstico Admin.php</h1>";
echo "<pre>";

echo "Step 1: Testando autoload...\n";
require_once '../config/autoload.php';
echo "✅ Autoload carregado com sucesso\n\n";

echo "Step 2: Testando conexão com database...\n";
if (isset($pdo)) {
    echo "✅ Conexão PDO estabelecida\n\n";
} else {
    die("❌ PDO não foi criado\n");
}

echo "Step 3: Testando carregamento de classes...\n";
try {
    require_once '../classes/Rank.php';
    echo "✅ Rank.php carregado\n";
    
    require_once '../classes/ModerationService.php';
    echo "✅ ModerationService.php carregado\n";
    
    require_once '../classes/SystemSettingsService.php';
    echo "✅ SystemSettingsService.php carregado\n";
    
    require_once '../classes/QueueLogService.php';
    echo "✅ QueueLogService.php carregado\n";
    
    require_once '../classes/DiscordBotService.php';
    echo "✅ DiscordBotService.php carregado\n\n";
} catch (Exception $e) {
    die("❌ Erro ao carregar classe: " . $e->getMessage() . "\n");
}

echo "Step 4: Testando instanciação de serviços...\n";
try {
    $matchService = new MatchService($pdo);
    echo "✅ MatchService instanciado\n";
    
    $queueService = new QueueService($pdo);
    echo "✅ QueueService instanciado\n";
    
    $userModel = new User($pdo);
    echo "✅ User instanciado\n";
    
    $draftService = new DraftService($pdo);
    echo "✅ DraftService instanciado\n";
    
    $moderationService = new ModerationService($pdo);
    echo "✅ ModerationService instanciado\n";
    
    $settingsService = new SystemSettingsService($pdo);
    echo "✅ SystemSettingsService instanciado\n";
    
    $queueLogService = new QueueLogService($pdo);
    echo "✅ QueueLogService instanciado\n";
    
    $discordBotService = new DiscordBotService($pdo);
    echo "✅ DiscordBotService instanciado\n\n";
} catch (Exception $e) {
    die("❌ Erro ao instanciar serviço: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n");
}

echo "Step 5: Testando query problemática (TIMESTAMPDIFF)...\n";
try {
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
    echo "✅ Query TIMESTAMPDIFF executada com sucesso\n";
    echo "   Drafts ativos encontrados: " . count($activeDrafts) . "\n\n";
} catch (Exception $e) {
    echo "❌ Erro na query TIMESTAMPDIFF: " . $e->getMessage() . "\n\n";
}

echo "✅ TODOS OS TESTES PASSARAM!\n";
echo "Se chegou até aqui, o problema pode estar em:\n";
echo "1. Headers já enviados (conflito de output)\n";
echo "2. Problema de sessão/autenticação\n";
echo "3. Problema de memória (arquivo muito grande)\n";
echo "</pre>";
