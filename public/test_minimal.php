<?php
// Mini teste - verificar apenas se podemos carregar o autoload
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "# Teste Mínimo Admin<br><br>";

try {
    echo "1. Carregando autoload...<br>";
    require_once '../config/autoload.php';
    echo "✅ Autoload OK<br><br>";
    
    echo "2. Testando PDO...<br>";
    if (isset($pdo)) {
        echo "✅ PDO está disponível<br><br>";
    }
    
    echo "3. Testando Auth::check()...<br>";
    // Comentar temporariamente para ver se passa
    // Auth::check();
    echo "⚠️ Auth::check() comentado para teste<br><br>";
    
    echo "4. Testando instanciação de classes...<br>";
    $matchService = new MatchService($pdo);
    echo "✅ MatchService OK<br>";
    
    $queueService = new QueueService($pdo);
    echo "✅ QueueService OK<br>";
    
    $userModel = new User($pdo);
    echo "✅ User OK<br>";
    
    $draftService = new DraftService($pdo);
    echo "✅ DraftService OK<br>";
    
    echo "<br>✨ <strong>SUCESSO!</strong> Todas as classes carregaram corretamente.<br>";
    echo "O problema está em outro lugar no admin.php<br>";
    
} catch (Exception $e) {
    echo "❌ ERRO: " . $e->getMessage() . "<br>";
    echo "Arquivo: " . $e->getFile() . "<br>";
    echo "Linha: " . $e->getLine() . "<br>";
    echo "<pre>" . $e->getTrace AsString() . "</pre>";
}
