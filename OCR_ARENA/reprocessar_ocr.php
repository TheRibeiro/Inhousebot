<?php
/**
 * API: Reprocessar OCR (chama Gemini novamente com a imagem salva)
 * POST JSON: { "log_id": 123 }
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../autoload.php';

header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$logId = $input['log_id'] ?? null;

if (!$logId) {
    http_response_code(400);
    echo json_encode(['erro' => 'log_id é obrigatório']);
    exit;
}

try {
    $db = Database::getInstance();
    
    // Busca o log
    $log = $db->fetchOne("SELECT * FROM ocr_logs WHERE id = :id", ['id' => $logId]);
    if (!$log) {
        throw new Exception("Log ID {$logId} não encontrado");
    }
    
    // Verifica se tem imagem
    if (empty($log['caminho_imagem'])) {
        throw new Exception("Log não possui caminho de imagem salvo. Impossível reprocessar.");
    }
    
    // ✅ NORMALIZA O CAMINHO DA IMAGEM
    // Converte URLs antigas ou caminhos relativos para o caminho absoluto correto
    $caminhoImagem = $log['caminho_imagem'];
    
    // Se for uma URL (https://arena.blaidds.com/uploads/evidencias/...)
    if (strpos($caminhoImagem, 'http') === 0) {
        // Extrai apenas o nome do arquivo
        $nomeArquivo = basename(parse_url($caminhoImagem, PHP_URL_PATH));
        // Monta o caminho correto (sempre em /evidencias/)
        $caminhoImagem = '/home/blaiddsc/public_html/arena/uploads/evidencias/' . $nomeArquivo;
        error_log("✅ Convertido URL para caminho: {$caminhoImagem}");
    }
    // Se for caminho relativo (arena/uploads/...)
    elseif (strpos($caminhoImagem, '/home/') !== 0) {
        $nomeArquivo = basename($caminhoImagem);
        $caminhoImagem = '/home/blaiddsc/public_html/arena/uploads/evidencias/' . $nomeArquivo;
        error_log("✅ Convertido caminho relativo para absoluto: {$caminhoImagem}");
    }
    
    if (!file_exists($caminhoImagem)) {
        throw new Exception("Arquivo de imagem não existe: {$caminhoImagem}");
    }
    
    error_log("=== REPROCESSAMENTO OCR ===");
    error_log("Log ID: {$logId}");
    error_log("Imagem: {$caminhoImagem}");
    error_log("Partida: {$log['partida_id']}, Round: {$log['numero_round']}");
    
    // Detecta MIME usando método compatível
    $mime = null;
    
    // Método 1: Tenta finfo primeiro (mais confiável)
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = finfo_file($finfo, $caminhoImagem);
            finfo_close($finfo);
        }
    }
    
    // Método 2: Se não conseguiu, usa exif_imagetype
    if (!$mime && function_exists('exif_imagetype')) {
        $imageType = @exif_imagetype($caminhoImagem);
        if ($imageType) {
            $mime = image_type_to_mime_type($imageType);
        }
    }
    
    // Método 3: Fallback baseado na extensão
    if (!$mime) {
        $ext = strtolower(pathinfo($caminhoImagem, PATHINFO_EXTENSION));
        $map = [
            'jpg' => 'image/jpeg', 
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',  
            'gif' => 'image/gif',
            'webp' => 'image/webp', 
            'bmp' => 'image/bmp'
        ];
        $mime = $map[$ext] ?? 'application/octet-stream';
    }
    
    error_log("MIME detectado: {$mime}");
    
    // Prepara imagem
    $base64 = base64_encode(file_get_contents($caminhoImagem));
    
    // Prompt do Gemini (igual ao ocr_estatisticas.php)
    $prompt = <<<PROMPT
Você é um sistema de leitura de imagem (OCR) especializado em tabelas de estatísticas de jogos.

Analise cuidadosamente a imagem enviada. Extraia os dados visíveis e retorne **apenas** um JSON **válido** no formato:

{
  "ladoA": {
    "placar": int,
    "jogadores": [
      {"nome": "string", "gol": int, "assistencia": int, "passe": int, "intercepcao": int, "defesa": int, "pontuacao": int, "mvp": bool}
    ]
  },
  "ladoB": {
    "placar": int,
    "jogadores": [
      {"nome": "string", "gol": int, "assistencia": int, "passe": int, "intercepcao": int, "defesa": int, "pontuacao": int, "mvp": bool}
    ]
  },
  "mvp": "string"
}

Instruções obrigatórias:
- Leia todo o texto da imagem.
- Detecte o lado "CASA" e "VISITANTE" ou equivalentes.
- Retorne SOMENTE JSON puro, sem explicações, texto extra ou markdown.
- Se não conseguir ler algum campo, use null.
- Seja CONCISO no JSON para evitar cortes.
PROMPT;

    // Payload Gemini
    $payload = [
        "contents" => [[
            "role" => "user",
            "parts" => [
                ["text" => $prompt],
                ["inline_data" => [
                    "mime_type" => $mime,
                    "data" => $base64
                ]]
            ]
        ]],
        "generation_config" => [
            "temperature" => 0,
            "max_output_tokens" => 4096
        ]
    ];
    
    // Chama Gemini (usa gemini-2.5-pro igual ao ocr_estatisticas.php original)
    $endpoint = "https://generativelanguage.googleapis.com/v1/models/gemini-2.5-pro:generateContent?key=" . urlencode(GEMINI_API_KEY);
    
    // Debug: Verifica se a chave foi carregada
    if (!defined('GEMINI_API_KEY') || empty(GEMINI_API_KEY)) {
        throw new Exception("GEMINI_API_KEY não está definida no config.php");
    }
    
    error_log("Chamando Gemini...");
    error_log("Endpoint: " . str_replace(GEMINI_API_KEY, 'CHAVE_OCULTA', $endpoint));
    
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => 120
    ]);
    $res = curl_exec($ch);
    
    if ($res === false) {
        $erroMsg = "cURL: " . curl_error($ch);
        curl_close($ch);
        
        $db->query("UPDATE ocr_logs SET status = 'falha_ocr', mensagem_erro = :msg, updated_at = NOW() WHERE id = :id", [
            'id' => $logId,
            'msg' => $erroMsg
        ]);
        
        throw new Exception($erroMsg);
    }
    
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    error_log("Gemini HTTP Code: {$httpCode}");
    if ($httpCode !== 200) {
        error_log("Gemini Response: " . substr($res, 0, 500));
    }
    
    if ($httpCode !== 200) {
        $db->query("UPDATE ocr_logs SET status = 'falha_ocr', mensagem_erro = :msg, raw_json_gemini = :raw, updated_at = NOW() WHERE id = :id", [
            'id' => $logId,
            'msg' => "Gemini retornou HTTP {$httpCode}",
            'raw' => $res
        ]);
        
        http_response_code($httpCode);
        echo json_encode(["erro" => "Gemini retornou HTTP {$httpCode}", "resposta" => json_decode($res, true)]);
        exit;
    }
    
    // Processa resposta
    $data = json_decode($res, true);
    $jsonTexto = $data['candidates'][0]['content']['parts'][0]['text'] ?? '{}';
    $finishReason = $data['candidates'][0]['finishReason'] ?? '';
    
    // Remove markdown
    $jsonTexto = preg_replace('/^```json\s*|\s*```$/', '', trim($jsonTexto));
    
    // Corrige MAX_TOKENS
    if ($finishReason === 'MAX_TOKENS') {
        error_log("⚠️ Resposta cortada - Corrigindo...");
        $jsonTexto = rtrim($jsonTexto);
        
        $abreChave = substr_count($jsonTexto, '{');
        $fechaChave = substr_count($jsonTexto, '}');
        $abreColchete = substr_count($jsonTexto, '[');
        $fechaColchete = substr_count($jsonTexto, ']');
        
        for ($i = 0; $i < ($abreColchete - $fechaColchete); $i++) {
            $jsonTexto .= ']';
        }
        for ($i = 0; $i < ($abreChave - $fechaChave); $i++) {
            $jsonTexto .= '}';
        }
    }
    
    $estatisticas = json_decode($jsonTexto, true);
    
    if (!$estatisticas) {
        $db->query("UPDATE ocr_logs SET status = 'falha_ocr', mensagem_erro = :msg, raw_json_gemini = :raw, updated_at = NOW() WHERE id = :id", [
            'id' => $logId,
            'msg' => 'JSON inválido retornado pelo Gemini',
            'raw' => $jsonTexto
        ]);
        
        throw new Exception("JSON inválido retornado pelo Gemini");
    }
    
    // Atualiza o log com o novo JSON
    $db->query("UPDATE ocr_logs SET raw_json_gemini = :raw, status = 'pendente', mensagem_erro = NULL, updated_at = NOW() WHERE id = :id", [
        'id' => $logId,
        'raw' => $jsonTexto
    ]);
    
    error_log("✅ OCR reprocessado com sucesso");
    
    // Agora chama o salvamento
    $salvarUrl = "https://arena.blaidds.com/api/salvar_estatisticas.php";
    $payloadSalvar = [
        'partida_id' => (int)$log['partida_id'],
        'resultado'  => $estatisticas
    ];
    
    if ($log['numero_round'] !== null) {
        $payloadSalvar['numero_round'] = (int)$log['numero_round'];
    }
    
    $ch2 = curl_init($salvarUrl);
    curl_setopt_array($ch2, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payloadSalvar, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => 30
    ]);
    $resSalvamento = curl_exec($ch2);
    $httpSalvar = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
    curl_close($ch2);
    
    // Atualiza status final
    $sucesso = ($httpSalvar === 200);
    $db->query("UPDATE ocr_logs SET status = :status, mensagem_erro = :msg, updated_at = NOW() WHERE id = :id", [
        'id' => $logId,
        'status' => $sucesso ? 'processado' : 'falha_salvar',
        'msg' => $sucesso ? null : $resSalvamento
    ]);
    
    echo json_encode([
        'sucesso' => $sucesso,
        'log_id' => $logId,
        'ocr_resultado' => $estatisticas,
        'salvamento' => json_decode($resSalvamento, true)
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'erro' => $e->getMessage(),
        'linha' => $e->getLine()
    ]);
}