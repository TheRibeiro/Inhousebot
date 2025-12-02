<?php
/**
 * Debug Rápido - Draft Atual
 * Use este script para ver o que está acontecendo no draft ativo
 */

require_once '../config/autoload.php';

header('Content-Type: text/html; charset=utf-8');

echo "<html><head><title>Debug Draft</title>";
echo "<style>
body { font-family: monospace; background: #1a1a1a; color: #fff; padding: 20px; }
.ok { color: #22c55e; }
.erro { color: #ef4444; }
h2 { color: #60a5fa; border-bottom: 2px solid #60a5fa; padding-bottom: 10px; margin-top: 20px; }
pre { background: #2a2a2a; padding: 15px; border-radius: 5px; overflow-x: auto; }
.box { background: #2a2a2a; padding: 15px; margin: 10px 0; border-radius: 5px; }
</style></head><body>";

echo "<h1>🔍 Debug do Draft Atual</h1>";

// 1. Buscar draft ativo
echo "<h2>1. Drafts Ativos</h2>";
$stmt = $pdo->query("
    SELECT
        d.*,
        u1.nickname as cap_a,
        u2.nickname as cap_b,
        UNIX_TIMESTAMP(d.pick_deadline) as deadline_ts,
        UNIX_TIMESTAMP(NOW()) as now_ts,
        TIMESTAMPDIFF(SECOND, NOW(), d.pick_deadline) as seconds_remaining
    FROM match_drafts d
    LEFT JOIN users u1 ON d.captain_a_id = u1.id
    LEFT JOIN users u2 ON d.captain_b_id = u2.id
    WHERE d.status = 'IN_PROGRESS'
    ORDER BY d.id DESC
    LIMIT 1
");
$draft = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$draft) {
    echo "<div class='box erro'>❌ Nenhum draft ativo encontrado!</div>";
    echo "<p>Crie um draft primeiro adicionando 10 jogadores na fila.</p>";
    echo "</body></html>";
    exit;
}

echo "<div class='box ok'>✅ Draft #" . $draft['id'] . " encontrado</div>";
echo "<pre>";
echo "Match ID: " . $draft['match_id'] . "\n";
echo "Status: " . $draft['status'] . "\n";
echo "Capitão A: " . $draft['cap_a'] . " (ID: " . $draft['captain_a_id'] . ")\n";
echo "Capitão B: " . $draft['cap_b'] . " (ID: " . $draft['captain_b_id'] . ")\n";
echo "Pick atual: " . $draft['current_pick'] . " / 8\n";
echo "Timer: " . max(0, $draft['seconds_remaining']) . "s\n";
echo "</pre>";

// 2. Analisar pool_json
echo "<h2>2. Pool JSON (Raw)</h2>";
echo "<div class='box'>";
echo "<strong>Conteúdo do campo pool_json:</strong><br>";
echo "<pre>" . htmlspecialchars($draft['pool_json']) . "</pre>";
echo "</div>";

// 3. Decodificar pool
echo "<h2>3. Pool Decodificada</h2>";
$pool = json_decode($draft['pool_json'], true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo "<div class='box erro'>❌ ERRO ao decodificar JSON: " . json_last_error_msg() . "</div>";
} else {
    echo "<div class='box ok'>✅ JSON decodificado com sucesso</div>";
    echo "<pre>";
    print_r($pool);
    echo "</pre>";
    echo "<p><strong>Total de IDs na pool:</strong> " . count($pool) . "</p>";
}

// 4. Buscar jogadores da pool
echo "<h2>4. Jogadores da Pool no Banco</h2>";

if (empty($pool)) {
    echo "<div class='box erro'>❌ Pool está vazia! Nenhum jogador para buscar.</div>";
} else {
    $inQuery = implode(',', array_fill(0, count($pool), '?'));
    $stmt = $pdo->prepare("
        SELECT id, nickname, position, mmr
        FROM users
        WHERE id IN ($inQuery)
    ");
    $stmt->execute($pool);
    $players = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<div class='box'>";
    echo "<strong>IDs buscados:</strong> " . implode(', ', $pool) . "<br>";
    echo "<strong>Jogadores encontrados:</strong> " . count($players) . " / " . count($pool);
    echo "</div>";

    if (count($players) === 0) {
        echo "<div class='box erro'>❌ PROBLEMA: Nenhum jogador encontrado no banco!</div>";
        echo "<p><strong>Diagnóstico:</strong> Os IDs no pool_json não existem na tabela users.</p>";

        // Verificar se os IDs existem
        echo "<h3>Verificação de IDs:</h3>";
        foreach ($pool as $userId) {
            $stmt = $pdo->prepare("SELECT id, nickname FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                echo "<div class='box ok'>✅ ID $userId existe: " . $user['nickname'] . "</div>";
            } else {
                echo "<div class='box erro'>❌ ID $userId NÃO EXISTE no banco!</div>";
            }
        }
    } else if (count($players) < count($pool)) {
        echo "<div class='box erro'>⚠️ AVISO: Alguns jogadores não foram encontrados</div>";

        $foundIds = array_column($players, 'id');
        $missingIds = array_diff($pool, $foundIds);
        echo "<p><strong>IDs faltando:</strong> " . implode(', ', $missingIds) . "</p>";
    } else {
        echo "<div class='box ok'>✅ Todos os jogadores foram encontrados!</div>";
    }

    echo "<h3>Detalhes dos Jogadores:</h3>";
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #2a2a2a;'><th>ID</th><th>Nickname</th><th>Posição</th><th>MMR</th></tr>";
    foreach ($players as $p) {
        echo "<tr style='background: #1a1a1a;'>";
        echo "<td>" . $p['id'] . "</td>";
        echo "<td>" . htmlspecialchars($p['nickname']) . "</td>";
        echo "<td>" . ($p['position'] ?? 'N/A') . "</td>";
        echo "<td>" . ($p['mmr'] ?? 1000) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// 5. Verificar picks já feitos
echo "<h2>5. Picks Já Realizados</h2>";

$teamAPicks = json_decode($draft['team_a_picks'], true) ?: [];
$teamBPicks = json_decode($draft['team_b_picks'], true) ?: [];

echo "<div class='box'>";
echo "<strong>Time A:</strong> " . count($teamAPicks) . " picks<br>";
echo "IDs: " . implode(', ', $teamAPicks) . "<br><br>";
echo "<strong>Time B:</strong> " . count($teamBPicks) . " picks<br>";
echo "IDs: " . implode(', ', $teamBPicks) . "<br>";
echo "</div>";

// 6. SQL de correção (se necessário)
echo "<h2>6. Possíveis Soluções</h2>";

if (empty($pool)) {
    echo "<div class='box erro'>";
    echo "<h3>❌ Pool está vazia - Draft corrompido</h3>";
    echo "<p>Este draft não pode ser recuperado. Cancele-o e crie um novo.</p>";
    echo "<p><strong>Como cancelar:</strong></p>";
    echo "<pre>UPDATE match_drafts SET status = 'CANCELLED' WHERE id = " . $draft['id'] . ";</pre>";
    echo "</div>";
} else if (count($players) === 0) {
    echo "<div class='box erro'>";
    echo "<h3>❌ IDs da pool não existem no banco</h3>";
    echo "<p>Os usuários foram deletados ou os IDs estão incorretos.</p>";
    echo "<p>Cancele este draft e verifique os usuários antes de criar um novo.</p>";
    echo "</div>";
} else {
    echo "<div class='box ok'>";
    echo "<h3>✅ Pool está OK!</h3>";
    echo "<p>O problema pode estar no frontend (draft.php).</p>";
    echo "<p><strong>Teste o endpoint AJAX:</strong></p>";
    echo "<pre>GET /public/ajax.php?action=get_draft_state&draft_id=" . $draft['id'] . "</pre>";
    echo "</div>";
}

// 7. Teste do endpoint
echo "<h2>7. Testar Endpoint get_draft_state</h2>";
echo "<div class='box'>";
echo "<a href='ajax.php?action=get_draft_state&draft_id=" . $draft['id'] . "' target='_blank' style='color: #60a5fa;'>";
echo "🔗 Clique aqui para ver a resposta do endpoint";
echo "</a>";
echo "</div>";

// 8. Ver logs do PHP (se possível)
echo "<h2>8. Logs do PHP</h2>";
echo "<div class='box'>";
echo "<p>Verifique os logs do PHP para ver mensagens de [DRAFT]:</p>";
echo "<ul>";
echo "<li>error_log do servidor</li>";
echo "<li>Procure por linhas com <code>[DRAFT]</code></li>";
echo "<li>Especialmente: <code>getPlayersDetails chamado</code></li>";
echo "</ul>";
echo "</div>";

echo "</body></html>";
?>
