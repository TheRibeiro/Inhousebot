<?php
/**
 * Script para verificar qual é o erro exato do admin.php
 * Este script mostra erros do PHP e tenta identificar o problema
 */

// Ativar todos os erros
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Diagnóstico Admin</title>";
echo "<style>body{font-family:monospace;background:#1a1a1a;color:#0f0;padding:20px}h1{color:#0ff}.error{color:#f00;background:#300;padding:10px;margin:10px 0}.success{color:#0f0;background:#030;padding:10px;margin:10px 0}</style>";
echo "</head><body>";
echo "<h1>🔍 Diagnóstico do Erro Admin.php</h1>";

// Função para mostrar status
function showStatus($message, $isError = false) {
    $class = $isError ? 'error' : 'success';
    $icon = $isError ? '❌' : '✅';
    echo "<div class='$class'>$icon $message</div>";
}

// Verificar memória disponível
echo "<h2>📊 Informações do Sistema</h2>";
showStatus("Versão PHP: " . phpversion());
showStatus("Limite de Memória: " . ini_get('memory_limit'));
showStatus("Max Execution Time: " . ini_get('max_execution_time') . "s");
showStatus("Error Log: " . ini_get('error_log'));

// Verificar arquivos necessários
echo "<h2>📁 Verificando Arquivos</h2>";

$requiredFiles = [
    '../config/autoload.php',
    '../config/config.php',
    '../config/database.php',
    '../classes/Auth.php',
    '../classes/MatchService.php',
    '../classes/QueueService.php',
    '../classes/User.php',
    '../classes/DraftService.php',
    '../classes/ModerationService.php',
    '../classes/SystemSettingsService.php',
    '../classes/QueueLogService.php',
    '../classes/DiscordBotService.php',
    '../includes/header.php'
];

$allFilesExist = true;
foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        showStatus("Arquivo encontrado: $file");
    } else {
        showStatus("Arquivo AUSENTE: $file", true);
        $allFilesExist = false;
    }
}

if (!$allFilesExist) {
    die("<h2>❌ Faltam arquivos necessários!</h2>");
}

// Tentar carregar autoload
echo "<h2>🔧 Carregando Autoload</h2>";
try {
    require_once '../config/autoload.php';
    showStatus("Autoload carregado com sucesso!");
} catch (Exception $e) {
    showStatus("ERRO ao carregar autoload: " . $e->getMessage(), true);
    die();
} catch (Error $e) {
    showStatus("ERRO FATAL ao carregar autoload: " . $e->getMessage(), true);
    die();
}

// Verificar PDO
echo "<h2>💾 Verificando Banco de Dados</h2>";
if (isset($pdo) && $pdo instanceof PDO) {
    showStatus("Conexão PDO estabelecida!");
    try {
        $stmt = $pdo->query("SELECT 1");
        showStatus("Query de teste executada com sucesso!");
    } catch (Exception $e) {
        showStatus("ERRO ao executar query: " . $e->getMessage(), true);
    }
} else {
    showStatus("PDO não foi inicializado!", true);
    die();
}

// Tentar instanciar as classes
echo "<h2>🏗️ Instanciando Classes</h2>";

$classes = [
    'MatchService' => MatchService::class,
    'QueueService' => QueueService::class,
    'User' => User::class,
    'DraftService' => DraftService::class,
    'ModerationService' => ModerationService::class,
    'SystemSettingsService' => SystemSettingsService::class,
    'QueueLogService' => QueueLogService::class,
    'DiscordBotService' => DiscordBotService::class
];

foreach ($classes as $name => $class) {
    try {
        $instance = new $class($pdo);
        showStatus("$name instanciado com sucesso!");
    } catch (Exception $e) {
        showStatus("ERRO ao instanciar $name: " . $e->getMessage(), true);
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    } catch (Error $e) {
        showStatus("ERRO FATAL ao instanciar $name: " . $e->getMessage(), true);
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    }
}

// Teste de memória - simular carregamento de queries pesadas
echo "<h2>🧪 Testando Queries Pesadas</h2>";

try {
    // Query OCR Logs (pode ser pesada)
    $ocrLogs = $pdo->query("SELECT COUNT(*) as total FROM ocr_logs WHERE status != 'processado'")->fetch();
    showStatus("OCR Logs: " . $ocrLogs['total'] . " registros com erro");
    
    // Query Users
    $users = $pdo->query("SELECT COUNT(*) as total FROM users")->fetch();
    showStatus("Usuários: " . $users['total'] . " total");
    
    // Query Matches
    $matches = $pdo-> query("SELECT COUNT(*) as total FROM matches")->fetch();
    showStatus("Partidas: " . $matches['total'] . " total");
    
    showStatus("Memória usada: " . round(memory_get_usage()/1024/1024, 2) . " MB");
    
} catch (Exception $e) {
    showStatus("ERRO nas queries: " . $e->getMessage(), true);
}

echo "<h2>✨ Diagnóstico Concluído!</h2>";
echo "<p>Se chegou até aqui sem erros, o problema pode ser:</p>";
echo "<ul>";
echo "<li>🔴 Problema de autenticação (Auth::check() ou Auth::isAdmin())</li>";
echo "<li>🔴 Problema ao carregar header.php</li>";
echo "<li>🔴 Problema com query específica do admin.php</li>";
echo "<li>🔴 Estouro de memória ao processar muitos dados</li>";
echo "<li>🔴 Problema com Alpine.js ou Javascript no HTML</li>";
echo "</ul>";

echo "<h3>Próximos passos:</h3>";
echo "<ol>";
echo  "<li>Execute inhouse.blaidds.com/test_minimal.php para teste rápido</li>";
echo "<li>Execute inhouse.blaidds.com/test_admin.php para teste completo</li>";
echo "<li>Verifique o arquivo de log: " . ini_get('error_log') . "</li>";
echo "<li>Se nada funcionar, aumente memory_limit no php.ini para 512M</li>";
echo "</ol>";

echo "</body></html>";
?>
