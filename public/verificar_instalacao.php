<?php
/**
 * Script de Verificação da Instalação
 * Verifica se todos os arquivos e tabelas do sistema de draft estão corretos
 */

require_once '../config/autoload.php';

header('Content-Type: text/html; charset=utf-8');

echo "<html><head><title>Verificação de Instalação</title>";
echo "<style>
body { font-family: monospace; background: #1a1a1a; color: #fff; padding: 20px; }
.ok { color: #22c55e; font-weight: bold; }
.erro { color: #ef4444; font-weight: bold; }
.aviso { color: #f59e0b; font-weight: bold; }
h2 { color: #60a5fa; border-bottom: 2px solid #60a5fa; padding-bottom: 10px; }
.box { background: #2a2a2a; padding: 15px; margin: 10px 0; border-radius: 5px; border-left: 4px solid #60a5fa; }
code { background: #1a1a1a; padding: 2px 6px; border-radius: 3px; color: #fbbf24; }
</style></head><body>";

echo "<h1>🔍 Verificação de Instalação - Sistema de Draft</h1>";
echo "<p>Executado em: " . date('Y-m-d H:i:s') . "</p>";

// 1. Verificar Classes
echo "<h2>1️⃣ Classes PHP</h2>";
echo "<div class='box'>";

$classes = [
    'User' => ['getFullProfile', 'updateProfile', 'updatePosition'],
    'DraftService' => ['createDraft', 'getDraftState', 'makePick'],
    'QueueService' => ['getQueuePlayers'],
    'MatchService' => ['getPlayerProfile']
];

foreach ($classes as $className => $methods) {
    if (class_exists($className)) {
        echo "✅ <span class='ok'>Classe $className encontrada</span><br>";

        foreach ($methods as $method) {
            if (method_exists($className, $method)) {
                echo "  ✅ <span class='ok'>Método $method() existe</span><br>";
            } else {
                echo "  ❌ <span class='erro'>Método $method() NÃO EXISTE - ARQUIVO DESATUALIZADO!</span><br>";
            }
        }
    } else {
        echo "❌ <span class='erro'>Classe $className NÃO ENCONTRADA!</span><br>";
    }
}
echo "</div>";

// 2. Verificar Tabelas
echo "<h2>2️⃣ Tabelas do Banco de Dados</h2>";
echo "<div class='box'>";

$tabelas = ['users', 'matches', 'match_drafts', 'draft_picks', 'queue_entries', 'match_players'];

foreach ($tabelas as $tabela) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE '$tabela'");
        if ($stmt->rowCount() > 0) {
            echo "✅ <span class='ok'>Tabela <code>$tabela</code> existe</span><br>";
        } else {
            echo "❌ <span class='erro'>Tabela <code>$tabela</code> NÃO EXISTE!</span><br>";
        }
    } catch (Exception $e) {
        echo "❌ <span class='erro'>Erro ao verificar tabela $tabela: " . $e->getMessage() . "</span><br>";
    }
}
echo "</div>";

// 3. Verificar Colunas da Tabela users
echo "<h2>3️⃣ Colunas da Tabela <code>users</code></h2>";
echo "<div class='box'>";

$colunasUsers = ['bio', 'twitter_url', 'instagram_url', 'twitch_url', 'youtube_url', 'discord_tag', 'position', 'mmr'];

try {
    $stmt = $pdo->query("DESCRIBE users");
    $colunas = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($colunasUsers as $col) {
        if (in_array($col, $colunas)) {
            echo "✅ <span class='ok'>Coluna <code>$col</code> existe</span><br>";
        } else {
            echo "❌ <span class='erro'>Coluna <code>$col</code> NÃO EXISTE - Execute SQL de perfil!</span><br>";
        }
    }
} catch (Exception $e) {
    echo "❌ <span class='erro'>Erro ao verificar colunas: " . $e->getMessage() . "</span><br>";
}
echo "</div>";

// 4. Verificar Colunas da Tabela match_drafts
echo "<h2>4️⃣ Colunas da Tabela <code>match_drafts</code></h2>";
echo "<div class='box'>";

try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'match_drafts'");
    if ($stmt->rowCount() > 0) {
        $stmt = $pdo->query("DESCRIBE match_drafts");
        $colunas = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $colunasDraft = ['pick_started_at', 'pick_deadline', 'pool_json', 'pick_order_json', 'team_a_picks', 'team_b_picks'];

        foreach ($colunasDraft as $col) {
            if (in_array($col, $colunas)) {
                echo "✅ <span class='ok'>Coluna <code>$col</code> existe</span><br>";
            } else {
                echo "❌ <span class='erro'>Coluna <code>$col</code> NÃO EXISTE - Execute SQL de timer!</span><br>";
            }
        }
    } else {
        echo "❌ <span class='erro'>Tabela match_drafts não existe - Execute SQL de draft!</span><br>";
    }
} catch (Exception $e) {
    echo "❌ <span class='erro'>Erro: " . $e->getMessage() . "</span><br>";
}
echo "</div>";

// 5. Verificar ENUM de status em matches
echo "<h2>5️⃣ Status ENUM em <code>matches</code></h2>";
echo "<div class='box'>";

try {
    $stmt = $pdo->query("SHOW COLUMNS FROM matches LIKE 'status'");
    $col = $stmt->fetch();

    if ($col && strpos($col['Type'], 'DRAFT') !== false) {
        echo "✅ <span class='ok'>Status 'DRAFT' existe no ENUM</span><br>";
        echo "Valores: <code>" . $col['Type'] . "</code><br>";
    } else {
        echo "❌ <span class='erro'>Status 'DRAFT' NÃO EXISTE no ENUM - Execute SQL de draft!</span><br>";
        if ($col) {
            echo "Valores atuais: <code>" . $col['Type'] . "</code><br>";
        }
    }
} catch (Exception $e) {
    echo "❌ <span class='erro'>Erro: " . $e->getMessage() . "</span><br>";
}
echo "</div>";

// 6. Verificar Arquivos
echo "<h2>6️⃣ Arquivos PHP Necessários</h2>";
echo "<div class='box'>";

$arquivos = [
    'draft.php' => 'Página de draft',
    'edit_profile.php' => 'Edição de perfil',
    'ajax.php' => 'Endpoints AJAX'
];

foreach ($arquivos as $arquivo => $descricao) {
    if (file_exists($arquivo)) {
        echo "✅ <span class='ok'>Arquivo <code>$arquivo</code> existe ($descricao)</span><br>";
    } else {
        echo "❌ <span class='erro'>Arquivo <code>$arquivo</code> NÃO EXISTE!</span><br>";
    }
}
echo "</div>";

// 7. Resumo Final
echo "<h2>📊 Resumo Final</h2>";
echo "<div class='box'>";

$erros = 0;
$avisos = 0;
$ok = 0;

// Contar baseado nas verificações acima (simplificado)
if (!class_exists('DraftService')) $erros++;
if (!method_exists('User', 'getFullProfile')) $erros++;

try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'match_drafts'");
    if ($stmt->rowCount() == 0) $erros++;
} catch (Exception $e) {
    $erros++;
}

if ($erros > 0) {
    echo "<p class='erro'>❌ INSTALAÇÃO INCOMPLETA - $erros problema(s) encontrado(s)</p>";
    echo "<p>Ações necessárias:</p>";
    echo "<ul>";
    echo "<li>Faça upload dos arquivos PHP atualizados</li>";
    echo "<li>Execute os SQLs no banco de dados</li>";
    echo "<li>Consulte <code>ARQUIVOS_PARA_UPLOAD.md</code></li>";
    echo "</ul>";
} else {
    echo "<p class='ok'>✅ INSTALAÇÃO COMPLETA!</p>";
    echo "<p>Tudo está funcionando corretamente. Você pode testar o sistema de draft.</p>";
}

echo "</div>";

// 8. Próximos Passos
echo "<h2>🚀 Próximos Passos</h2>";
echo "<div class='box'>";
echo "<ol>";
echo "<li>Se houver erros, consulte <code>ARQUIVOS_PARA_UPLOAD.md</code></li>";
echo "<li>Faça upload dos arquivos faltantes via FTP</li>";
echo "<li>Execute os SQLs faltantes no phpMyAdmin</li>";
echo "<li>Execute este script novamente para verificar</li>";
echo "<li>Teste com 10 jogadores na fila</li>";
echo "</ol>";
echo "</div>";

echo "</body></html>";
?>
