<?php
/**
 * API/Painel Híbrido: Painel de Reprocessamento OCR
 * - Se acessado via GET: Mostra o painel HTML/JS
 * - Se acessado via POST: Age como API (listar ou reprocessar)
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../autoload.php';

// --- SEÇÃO 1: LÓGICA DE API (POST) ---

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    error_reporting(E_ALL);
    ini_set('display_errors', 1);

    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? null;
    $db = Database::getInstance();

    try {
        switch ($action) {
            
            // --- AÇÃO: LISTAR LOGS ---
            case 'listar':
                error_log("PAINEL OCR: Listando logs");
                $logs = $db->fetchAll("
                    SELECT id, partida_id, numero_round, status, mensagem_erro, updated_at
                    FROM ocr_logs 
                    WHERE status IN ('falha_ocr', 'falha_salvar')
                    ORDER BY updated_at DESC
                    LIMIT 100
                ");
                echo json_encode(['sucesso' => true, 'logs' => $logs]);
                exit;

            // --- AÇÃO: REPROCESSAR LOG (CHAMA NOVA API) ---
            case 'reprocessar':
                $logId = $input['log_id'] ?? null;
                if (!$logId) throw new Exception('log_id é obrigatório');
                
                error_log("PAINEL OCR: Reprocessando log_id: {$logId}");
                
                // Chama a nova API de reprocessamento
                $reprocessarUrl = "https://arena.blaidds.com/api/reprocessar_ocr.php";
                
                $ch = curl_init($reprocessarUrl);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => json_encode(['log_id' => $logId]),
                    CURLOPT_TIMEOUT => 150 // Tempo maior porque vai chamar Gemini
                ]);
                $resultado = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                
                http_response_code($httpCode);
                echo $resultado;
                exit;

            default:
                throw new Exception('Ação inválida');
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'sucesso' => false,
            'erro' => $e->getMessage(),
            'linha' => $e->getLine()
        ]);
        exit;
    }
}

// --- SEÇÃO 2: TELA DE ADMIN (GET) ---
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reprocessamento de Logs OCR</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f4f4f4; }
        h1 { color: #333; }
        table { width: 100%; border-collapse: collapse; background: #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        th { background-color: #eee; }
        .status-falha { color: #D8000C; font-weight: bold; }
        button { cursor: pointer; padding: 8px 12px; border: none; border-radius: 4px; color: #fff; }
        .btn-reprocessar { background-color: #007bff; }
        .btn-atualizar { background-color: #28a745; margin-bottom: 20px; }
        .btn-reprocessar:disabled { background-color: #aaa; }
        .erro-msg { font-family: monospace; font-size: 0.9em; color: #555; max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    </style>
</head>
<body>

    <h1>Reprocessamento de Logs OCR</h1>
    <button class="btn-atualizar" onclick="carregarLogs()">Atualizar Lista</button>
    
    <table>
        <thead>
            <tr>
                <th>Log ID</th>
                <th>Partida ID</th>
                <th>Round</th>
                <th>Status</th>
                <th>Mensagem de Erro</th>
                <th>Última Ação</th>
                <th>Ação</th>
            </tr>
        </thead>
        <tbody id="tabela-logs">
        </tbody>
    </table>

<script>
    const API_URL = ''; 

    // 1. Função para carregar os logs na tabela
    async function carregarLogs() {
        const tabelaBody = document.getElementById('tabela-logs');
        tabelaBody.innerHTML = '<tr><td colspan="7">Carregando...</td></tr>';

        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'listar' })
            });
            
            const data = await response.json();

            if (!data.sucesso || data.logs.length === 0) {
                tabelaBody.innerHTML = '<tr><td colspan="7">Nenhum log com falha encontrado.</td></tr>';
                return;
            }

            tabelaBody.innerHTML = '';
            data.logs.forEach(log => {
                const tr = document.createElement('tr');
                tr.id = `log-${log.id}`;
                tr.innerHTML = `
                    <td>${log.id}</td>
                    <td>${log.partida_id || 'N/A'}</td>
                    <td>${log.numero_round || 'N/A'}</td>
                    <td><span class="status-falha">${log.status}</span></td>
                    <td><div class="erro-msg" title="${log.mensagem_erro}">${log.mensagem_erro || ''}</div></td>
                    <td>${new Date(log.updated_at).toLocaleString('pt-BR')}</td>
                    <td>
                        <button class="btn-reprocessar" onclick="reprocessar(${log.id}, this)">
                            Reprocessar
                        </button>
                    </td>
                `;
                tabelaBody.appendChild(tr);
            });

        } catch (error) {
            tabelaBody.innerHTML = `<tr><td colspan="7">Erro ao carregar logs: ${error.message}</td></tr>`;
        }
    }

    // 2. Função para chamar a API de reprocessamento
    async function reprocessar(logId, botao) {
        if (!confirm(`Deseja reprocessar o Log ID ${logId}?\n\nIsso irá chamar o Gemini novamente com a imagem original.`)) {
            return;
        }

        botao.disabled = true;
        botao.textContent = 'Processando...';

        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'reprocessar', log_id: logId }) 
            });

            // Pega o texto da resposta primeiro
            const responseText = await response.text();
            
            // Tenta fazer parse do JSON
            let resultado;
            try {
                resultado = JSON.parse(responseText);
            } catch (e) {
                // Se não for JSON válido, mostra o texto bruto
                console.error('Resposta não é JSON:', responseText);
                alert(`❌ Erro no servidor (resposta inválida):\n\n${responseText.substring(0, 500)}`);
                botao.disabled = false;
                botao.textContent = 'Reprocessar';
                return;
            }

            if (response.ok && resultado.sucesso) {
                alert('✅ Sucesso! Log reprocessado e estatísticas salvas.');
                document.getElementById(`log-${logId}`).remove();
            } else {
                alert(`❌ Falha! ${resultado.erro || 'Erro desconhecido.'}`);
                botao.disabled = false;
                botao.textContent = 'Reprocessar';
            }
        
        } catch (error) {
            alert(`❌ Erro grave na requisição: ${error.message}`);
            botao.disabled = false;
            botao.textContent = 'Reprocessar';
        }
    }

    // Carrega os logs assim que a página abrir
    document.addEventListener('DOMContentLoaded', carregarLogs);
</script>

</body>
</html>