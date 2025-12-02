<?php
/**
 * Script de Teste e Validação do Sistema de Draft
 * Executa testes automatizados para validar as correções
 */

require_once '../config/autoload.php';

header('Content-Type: text/html; charset=utf-8');

// Funções auxiliares
function testResult($name, $passed, $details = '') {
    $color = $passed ? '#22c55e' : '#ef4444';
    $icon = $passed ? '✅' : '❌';
    echo "<div style='padding: 10px; margin: 5px 0; background: #2a2a2a; border-left: 4px solid $color; border-radius: 4px;'>";
    echo "<strong style='color: $color;'>$icon $name</strong>";
    if ($details) {
        echo "<div style='margin-top: 5px; font-size: 12px; color: #aaa;'>$details</div>";
    }
    echo "</div>";
    return $passed;
}

function section($title) {
    echo "<h2 style='color: #60a5fa; border-bottom: 2px solid #60a5fa; padding: 10px 0; margin: 20px 0 10px 0;'>$title</h2>";
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Testes do Sistema de Draft</title>
    <style>
        body {
            font-family: monospace;
            background: #1a1a1a;
            color: #fff;
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }
        .summary {
            background: #2a2a2a;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border: 2px solid #60a5fa;
        }
        code {
            background: #1a1a1a;
            padding: 2px 6px;
            border-radius: 3px;
            color: #fbbf24;
        }
        .warning {
            background: #f59e0b20;
            border-left: 4px solid #f59e0b;
            padding: 15px;
            margin: 10px 0;
            border-radius: 4px;
        }
    </style>
</head>
<body>

<h1>🧪 Testes do Sistema de Draft</h1>
<p>Executado em: <?php echo date('Y-m-d H:i:s'); ?></p>

<?php

$totalTests = 0;
$passedTests = 0;

// ==================== TESTE 1: Estrutura do Banco ====================
section('1️⃣ Validação da Estrutura do Banco de Dados');

$totalTests++;
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'match_drafts'");
    $passed = $stmt->rowCount() > 0;
    $passedTests += testResult('Tabela match_drafts existe', $passed);
} catch (Exception $e) {
    testResult('Tabela match_drafts existe', false, 'Erro: ' . $e->getMessage());
}

$totalTests++;
try {
    $stmt = $pdo->query("DESCRIBE match_drafts");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $requiredColumns = ['pick_started_at', 'pick_deadline', 'pool_json', 'team_a_picks', 'team_b_picks'];
    $missing = array_diff($requiredColumns, $columns);
    $passed = empty($missing);
    $details = $passed ? 'Todas as colunas necessárias existem' : 'Faltam: ' . implode(', ', $missing);
    $passedTests += testResult('Colunas necessárias em match_drafts', $passed, $details);
} catch (Exception $e) {
    testResult('Colunas necessárias em match_drafts', false, 'Erro: ' . $e->getMessage());
}

// ==================== TESTE 2: Métodos da Classe ====================
section('2️⃣ Validação dos Métodos do DraftService');

$totalTests++;
$passed = class_exists('DraftService');
$passedTests += testResult('Classe DraftService existe', $passed);

if ($passed) {
    $methods = ['createDraft', 'getDraftState', 'makePick', 'cancelDraft', 'getActiveDrafts'];
    foreach ($methods as $method) {
        $totalTests++;
        $passed = method_exists('DraftService', $method);
        $passedTests += testResult("Método $method() existe", $passed);
    }
}

// ==================== TESTE 3: Criação de Draft de Teste ====================
section('3️⃣ Teste de Criação de Draft');

$totalTests++;
try {
    // Buscar 10 usuários para teste
    $stmt = $pdo->query("SELECT id FROM users ORDER BY id ASC LIMIT 10");
    $users = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (count($users) < 10) {
        testResult('Usuários suficientes para teste', false, 'Encontrados apenas ' . count($users) . ' usuários. Necessários 10.');
    } else {
        $passedTests += testResult('Usuários suficientes para teste', true, 'Encontrados ' . count($users) . ' usuários');

        // Criar draft de teste
        $draftService = new DraftService($pdo);

        $playerData = array_map(function($id) {
            return ['user_id' => $id];
        }, $users);

        $totalTests++;
        try {
            $result = $draftService->createDraft($playerData);
            $passed = isset($result['draft_id']) && $result['draft_id'] > 0;
            $testDraftId = $result['draft_id'] ?? null;
            $passedTests += testResult('Criação de draft', $passed, 'Draft ID: ' . $testDraftId);

            // ==================== TESTE 4: Timer ====================
            if ($passed && $testDraftId) {
                section('4️⃣ Teste do Sistema de Timer');

                $totalTests++;
                $stmt = $pdo->prepare("
                    SELECT
                        pick_deadline,
                        pick_started_at,
                        UNIX_TIMESTAMP(pick_deadline) as deadline_timestamp,
                        UNIX_TIMESTAMP(NOW()) as now_timestamp,
                        TIMESTAMPDIFF(SECOND, NOW(), pick_deadline) as seconds_remaining
                    FROM match_drafts
                    WHERE id = ?
                ");
                $stmt->execute([$testDraftId]);
                $draft = $stmt->fetch(PDO::FETCH_ASSOC);

                $passed = !empty($draft['pick_deadline']) && !empty($draft['pick_started_at']);
                $passedTests += testResult('Deadline e started_at definidos', $passed,
                    "Deadline: {$draft['pick_deadline']}, Started: {$draft['pick_started_at']}");

                $totalTests++;
                $secondsRemaining = (int)$draft['seconds_remaining'];
                $passed = $secondsRemaining > 0 && $secondsRemaining <= 30;
                $passedTests += testResult('Timer entre 0 e 30 segundos', $passed,
                    "Tempo restante: {$secondsRemaining}s");

                // ==================== TESTE 5: Pool de Jogadores ====================
                section('5️⃣ Teste da Pool de Jogadores');

                $totalTests++;
                $state = $draftService->getDraftState($testDraftId, $users[0]);
                $passed = isset($state['pool']) && count($state['pool']) > 0;
                $passedTests += testResult('Pool contém jogadores', $passed,
                    'Jogadores na pool: ' . count($state['pool'] ?? []));

                $totalTests++;
                $passed = isset($state['pool']) && count($state['pool']) === 8;
                $passedTests += testResult('Pool tem exatamente 8 jogadores', $passed,
                    'Esperado: 8, Encontrado: ' . count($state['pool'] ?? []));

                // Validar que cada jogador tem os campos necessários
                if (isset($state['pool']) && count($state['pool']) > 0) {
                    $totalTests++;
                    $firstPlayer = $state['pool'][0];
                    $requiredFields = ['id', 'nickname', 'position'];
                    $hasAllFields = true;
                    foreach ($requiredFields as $field) {
                        if (!isset($firstPlayer[$field])) {
                            $hasAllFields = false;
                            break;
                        }
                    }
                    $passedTests += testResult('Jogadores têm campos necessários', $hasAllFields,
                        'Campos: ' . implode(', ', array_keys($firstPlayer)));
                }

                // ==================== TESTE 6: Estado do Draft ====================
                section('6️⃣ Teste do Estado do Draft');

                $totalTests++;
                $passed = isset($state['currentTurn']) && in_array($state['currentTurn'], ['TEAM_A', 'TEAM_B']);
                $passedTests += testResult('Turn definido corretamente', $passed,
                    'Turn: ' . ($state['currentTurn'] ?? 'undefined'));

                $totalTests++;
                $passed = isset($state['isYourTurn']);
                $passedTests += testResult('isYourTurn está definido', $passed);

                $totalTests++;
                $passed = isset($state['timeRemaining']) && is_numeric($state['timeRemaining']);
                $passedTests += testResult('timeRemaining é numérico', $passed,
                    'Valor: ' . ($state['timeRemaining'] ?? 'undefined'));

                // ==================== TESTE 7: Cancelamento de Draft ====================
                section('7️⃣ Teste de Cancelamento');

                $totalTests++;
                try {
                    $result = $draftService->cancelDraft($testDraftId, $users[0]);
                    $passedTests += testResult('Cancelamento de draft', $result,
                        'Draft cancelado com sucesso');

                    // Verificar se o status foi alterado
                    $totalTests++;
                    $stmt = $pdo->prepare("SELECT status FROM match_drafts WHERE id = ?");
                    $stmt->execute([$testDraftId]);
                    $status = $stmt->fetchColumn();
                    $passed = $status === 'CANCELLED';
                    $passedTests += testResult('Status alterado para CANCELLED', $passed,
                        'Status: ' . $status);
                } catch (Exception $e) {
                    testResult('Cancelamento de draft', false, 'Erro: ' . $e->getMessage());
                }
            }

        } catch (Exception $e) {
            testResult('Criação de draft', false, 'Erro: ' . $e->getMessage());
        }
    }
} catch (Exception $e) {
    testResult('Busca de usuários para teste', false, 'Erro: ' . $e->getMessage());
}

// ==================== TESTE 8: Endpoints AJAX ====================
section('8️⃣ Validação dos Endpoints AJAX');

$totalTests++;
$ajaxFile = __DIR__ . '/ajax.php';
$passed = file_exists($ajaxFile);
$passedTests += testResult('Arquivo ajax.php existe', $passed);

if ($passed) {
    $ajaxContent = file_get_contents($ajaxFile);

    $endpoints = [
        'get_draft_state' => "action === 'get_draft_state'",
        'make_pick' => "action === 'make_pick'",
        'cancel_draft' => "action === 'cancel_draft'",
        'debug_draft' => "action === 'debug_draft'",
        'get_active_drafts' => "action === 'get_active_drafts'"
    ];

    foreach ($endpoints as $name => $pattern) {
        $totalTests++;
        $passed = strpos($ajaxContent, $pattern) !== false;
        $passedTests += testResult("Endpoint $name existe", $passed);
    }
}

// ==================== TESTE 9: Painel Admin ====================
section('9️⃣ Validação do Painel Admin');

$totalTests++;
$adminFile = __DIR__ . '/admin.php';
$passed = file_exists($adminFile);
$passedTests += testResult('Arquivo admin.php existe', $passed);

if ($passed) {
    $adminContent = file_get_contents($adminFile);

    $totalTests++;
    $passed = strpos($adminContent, 'cancel_draft_admin') !== false;
    $passedTests += testResult('Action cancel_draft_admin existe', $passed);

    $totalTests++;
    $passed = strpos($adminContent, 'activeDrafts') !== false;
    $passedTests += testResult('Variável activeDrafts definida', $passed);

    $totalTests++;
    $passed = strpos($adminContent, "activeTab === 'drafts'") !== false;
    $passedTests += testResult('Tab de drafts existe', $passed);
}

// ==================== RESUMO FINAL ====================
section('📊 Resumo dos Testes');

$percentage = ($totalTests > 0) ? round(($passedTests / $totalTests) * 100, 1) : 0;
$color = $percentage >= 80 ? '#22c55e' : ($percentage >= 60 ? '#f59e0b' : '#ef4444');

echo "<div class='summary'>";
echo "<div style='font-size: 48px; font-weight: bold; color: $color; text-align: center;'>$percentage%</div>";
echo "<div style='text-align: center; font-size: 20px; margin-top: 10px;'>";
echo "<strong>$passedTests</strong> de <strong>$totalTests</strong> testes passaram";
echo "</div>";
echo "</div>";

if ($percentage >= 80) {
    echo "<div style='background: #22c55e20; border-left: 4px solid #22c55e; padding: 20px; margin: 20px 0; border-radius: 4px;'>";
    echo "<h3 style='margin: 0 0 10px 0; color: #22c55e;'>✅ Sistema Validado!</h3>";
    echo "<p style='margin: 0;'>O sistema de draft está funcionando corretamente. Você pode testar com usuários reais.</p>";
    echo "</div>";
} elseif ($percentage >= 60) {
    echo "<div class='warning'>";
    echo "<h3 style='margin: 0 0 10px 0; color: #f59e0b;'>⚠️ Atenção!</h3>";
    echo "<p style='margin: 0;'>Alguns testes falharam. Revise os problemas antes de usar em produção.</p>";
    echo "</div>";
} else {
    echo "<div style='background: #ef444420; border-left: 4px solid #ef4444; padding: 20px; margin: 20px 0; border-radius: 4px;'>";
    echo "<h3 style='margin: 0 0 10px 0; color: #ef4444;'>❌ Sistema com Problemas</h3>";
    echo "<p style='margin: 0;'>Muitos testes falharam. Corrija os problemas identificados acima.</p>";
    echo "</div>";
}

// ==================== PRÓXIMOS PASSOS ====================
section('🚀 Próximos Passos');

echo "<div style='background: #2a2a2a; padding: 20px; border-radius: 8px;'>";
echo "<ol style='line-height: 1.8;'>";
echo "<li>Se todos os testes passaram, faça upload dos arquivos para o servidor</li>";
echo "<li>Execute este script no servidor para validar a instalação</li>";
echo "<li>Teste manualmente com 10 usuários reais</li>";
echo "<li>Verifique o timer contando corretamente de 30s para 0</li>";
echo "<li>Confirme que todos os 8 jogadores aparecem na pool</li>";
echo "<li>Teste o cancelamento de draft pelo painel admin</li>";
echo "<li>Valide que o auto-pick funciona quando o timer chega a 0</li>";
echo "</ol>";
echo "</div>";

?>

</body>
</html>
