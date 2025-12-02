<?php
require_once 'config/autoload.php';

// Check if run from CLI or if user is admin (if web)
if (php_sapi_name() !== 'cli') {
    Auth::check();
    $userId = Auth::id();
    $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user || !$user['is_admin']) {
        die("Acesso negado. Apenas administradores podem executar esta ação.");
    }
}

try {
    $pdo->beginTransaction();

    // Disable foreign key checks to allow truncation/deletion in any order
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    echo "Limpando tabelas do sistema...\n";

    // 1. Limpar filas
    $pdo->exec("TRUNCATE TABLE queue_entries");
    echo "- Fila limpa (queue_entries)\n";

    // 2. Limpar drafts
    $pdo->exec("TRUNCATE TABLE match_drafts");
    echo "- Drafts limpos (match_drafts)\n";

    // 3. Limpar chats e votos de partidas
    $pdo->exec("TRUNCATE TABLE match_chat");
    echo "- Chat limpo (match_chat)\n";

    $pdo->exec("TRUNCATE TABLE match_votes");
    echo "- Votos limpos (match_votes)\n";

    // 4. Limpar jogadores das partidas
    $pdo->exec("TRUNCATE TABLE match_players");
    echo "- Jogadores das partidas limpos (match_players)\n";

    // 5. Limpar partidas
    $pdo->exec("TRUNCATE TABLE matches");
    echo "- Partidas limpas (matches)\n";

    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    $pdo->commit();
    
    echo "\nSUCESSO: Todo o histórico de partidas e filas foi apagado.\n";
    echo "Os usuários foram mantidos, mas seus stats de partidas foram resetados (pois são calculados com base no histórico).\n";

} catch (Exception $e) {
    $pdo->rollBack();
    echo "ERRO: " . $e->getMessage() . "\n";
}
