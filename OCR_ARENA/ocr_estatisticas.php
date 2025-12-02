<?php
/**
 * API: OCR de Estatísticas (Gemini) + Salvamento automático no BD
 * POST multipart/form-data: imagem=@arquivo.png, partida_id=123, numero_round=1
 *
 * CORREÇÃO v5:
 * - Aumentado max_output_tokens para 4096
 * - Corrige JSON incompleto automaticamente
 * - Melhor tratamento de erros
 * - *** SALVA CAMINHO DA IMAGEM NO LOG ***
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(204);
  exit;
}

require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/config.php';

// 1️⃣ Verifica envio
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['imagem'])) {
  http_response_code(400);
  echo json_encode(["erro" => "Envie a imagem via POST (campo 'imagem') e o ID da partida."]);
  exit;
}

$partidaId = isset($_POST['partida_id']) ? (int)$_POST['partida_id'] : null;
$numeroRound = isset($_POST['numero_round']) ? (int)$_POST['numero_round'] : null;

error_log("=== OCR ESTATÍSTICAS ===");
error_log("Partida: {$partidaId}, Round: {$numeroRound}");

// 2️⃣ Salva arquivo localmente
$uploadDir = UPLOAD_DIR_PRINTS;
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

$nomeArquivo = time() . '_' . preg_replace('/[^a-z0-9\.\-_]/i', '_', $_FILES['imagem']['name']);
$caminhoFinal = $uploadDir . $nomeArquivo;

if (!move_uploaded_file($_FILES['imagem']['tmp_name'], $caminhoFinal)) {
  http_response_code(500);
  echo json_encode(["erro" => "Falha ao salvar o arquivo localmente."]);
  exit;
}

error_log("Arquivo salvo: {$caminhoFinal}");

// ✅ NORMALIZA O CAMINHO PARA O PADRÃO CORRETO DO SERVIDOR
// Sempre usa /evidencias/ que é onde as imagens ficam de verdade
if (strpos($caminhoFinal, '/home/blaiddsc/public_html/arena/uploads/evidencias/') === 0) {
    // Já está no formato correto
    $caminhoImagemSalva = $caminhoFinal;
} else {
    // Pega apenas o nome do arquivo e monta o caminho correto
    $nomeArquivoFinal = basename($caminhoFinal);
    $caminhoImagemSalva = '/home/blaiddsc/public_html/arena/uploads/evidencias/' . $nomeArquivoFinal;
}

error_log("Caminho salvo no log: {$caminhoImagemSalva}");

// 3️⃣ Detecta MIME
$mime = null;
if (function_exists('mime_content_type')) {
  $mime = @mime_content_type($caminhoFinal);
}
if (!$mime && function_exists('finfo_open')) {
  $fi = @finfo_open(FILEINFO_MIME_TYPE);
  if ($fi) {
    $mime = @finfo_file($fi, $caminhoFinal);
    @finfo_close($fi);
  }
}
if (!$mime && function_exists('exif_imagetype')) {
  $type = @exif_imagetype($caminhoFinal);
  if ($type) $mime = image_type_to_mime_type($type);
}
if (!$mime) {
  $ext = strtolower(pathinfo($caminhoFinal, PATHINFO_EXTENSION));
  $map = [
    'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
    'png' => 'image/png',  'gif' => 'image/gif',
    'webp'=> 'image/webp', 'bmp' => 'image/bmp'
  ];
  $mime = $map[$ext] ?? 'application/octet-stream';
}

error_log("MIME: {$mime}");

// 4️⃣ Prepara imagem e prompt pro Gemini
$base64 = base64_encode(file_get_contents($caminhoFinal));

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

// 5️⃣ Envia pro Gemini
$endpoint = "https://generativelanguage.googleapis.com/v1/models/gemini-2.5-pro:generateContent?key=" . urlencode(GEMINI_API_KEY);

error_log("Enviando para Gemini...");

$ch = curl_init($endpoint);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
  CURLOPT_POST => true,
  CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
  CURLOPT_TIMEOUT => 120
]);
$res = curl_exec($ch);

// Instancia o DB para usar no log
$db = null;
try {
    $db = Database::getInstance();
} catch (Exception $e) {
    error_log("Falha CRÍTICA ao conectar no DB para logs: " . $e->getMessage());
}

if ($res === false) {
  $erroMsg = "cURL: " . curl_error($ch);
  
  // --- LOG DE FALHA (CURL) ---
  if ($db) {
      $db->insert('ocr_logs', [
          'partida_id' => $partidaId,
          'numero_round' => $numeroRound,
          'caminho_imagem' => $caminhoImagemSalva, // ✅ ADICIONA CAMINHO
          'raw_json_gemini' => null,
          'status' => 'falha_ocr',
          'mensagem_erro' => $erroMsg
      ]);
  }
  
  http_response_code(502);
  echo json_encode(["erro" => $erroMsg]);
  exit;
}
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

error_log("Gemini HTTP: {$httpCode}");

// 6️⃣ Processa resposta do Gemini
$data = json_decode($res, true);
$jsonTexto = $data['candidates'][0]['content']['parts'][0]['text'] ?? '{}';
$finishReason = $data['candidates'][0]['finishReason'] ?? '';

if ($httpCode !== 200) {
  // --- LOG DE FALHA (GEMINI) ---
  if ($db) {
      $db->insert('ocr_logs', [
          'partida_id' => $partidaId,
          'numero_round' => $numeroRound,
          'caminho_imagem' => $caminhoImagemSalva, // ✅ ADICIONA CAMINHO
          'raw_json_gemini' => $res,
          'status' => 'falha_ocr',
          'mensagem_erro' => "Gemini retornou HTTP {$httpCode}"
      ]);
  }
  
  http_response_code($httpCode);
  echo json_encode(["erro" => "Gemini retornou HTTP {$httpCode}", "resposta" => $res]);
  exit;
}

// Remove markdown se houver
$jsonTexto = preg_replace('/^```json\s*|\s*```$/', '', trim($jsonTexto));

// Trata MAX_TOKENS
if ($finishReason === 'MAX_TOKENS') {
  error_log("OCR: ⚠️ Resposta cortada (MAX_TOKENS) - Tentando corrigir...");
  
  $jsonTexto = rtrim($jsonTexto);
  
  // Conta chaves/colchetes abertos
  $abreChave = substr_count($jsonTexto, '{');
  $fechaChave = substr_count($jsonTexto, '}');
  $abreColchete = substr_count($jsonTexto, '[');
  $fechaColchete = substr_count($jsonTexto, ']');
  
  // Fecha arrays e objetos
  for ($i = 0; $i < ($abreColchete - $fechaColchete); $i++) {
      $jsonTexto .= ']';
  }
  for ($i = 0; $i < ($abreChave - $fechaChave); $i++) {
      $jsonTexto .= '}';
  }
  
  error_log("OCR: JSON auto-corrigido");
}

$estatisticas = json_decode($jsonTexto, true);
$logId = null;

// --- 6.5️⃣ SALVA O LOG DE PROCESSAMENTO ---
if ($db) {
    try {
        $logStatus = ($estatisticas) ? 'pendente' : 'falha_ocr';
        $erroMsg = ($estatisticas) ? null : 'JSON extraído inválido mesmo após correção';
        
        $db->insert('ocr_logs', [
            'partida_id' => $partidaId,
            'numero_round' => $numeroRound,
            'caminho_imagem' => $caminhoImagemSalva, // ✅ ADICIONA CAMINHO
            'raw_json_gemini' => $jsonTexto,
            'status' => $logStatus,
            'mensagem_erro' => $erroMsg
        ]);
        $logId = $db->lastInsertId();
        error_log("Log de OCR criado com ID: {$logId} (Status: {$logStatus})");
        
    } catch (Exception $e) {
        error_log("Falha grave: não foi possível salvar o ocr_log. " . $e->getMessage());
    }
}

if (!$estatisticas) {
  error_log("OCR: ❌ JSON inválido mesmo após correção");
  error_log("JSON tentado: " . substr($jsonTexto, 0, 500));
  
  http_response_code(500);
  echo json_encode([
      "erro" => "Falha ao decodificar o JSON retornado pelo Gemini.",
      "log_id" => $logId,
      "debug" => [
          "json_extraido" => substr($jsonTexto, 0, 1000)
      ]
  ]);
  exit;
}

// 7️⃣ Chama salvar_estatisticas.php automaticamente
$resSalvamento = null;
$httpSalvar = null;

if ($partidaId) {
    $salvarUrl = "https://arena.blaidds.com/api/salvar_estatisticas.php";
    $payloadSalvar = [
        'partida_id' => $partidaId,
        'resultado'  => $estatisticas
    ];
    
    if ($numeroRound !== null) {
        $payloadSalvar['numero_round'] = $numeroRound;
    }
    
    error_log("Salvando estatísticas (Log ID: {$logId})...");
    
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
    
    error_log("Salvamento HTTP: {$httpSalvar}");
    
    // --- ATUALIZA O STATUS DO LOG ---
    if ($db && $logId) {
        $sucessoSalvamento = ($httpSalvar === 200);
        $db->query("UPDATE ocr_logs SET status = :status, mensagem_erro = :mensagem_erro WHERE id = :id", [
            'id' => $logId,
            'status' => $sucessoSalvamento ? 'processado' : 'falha_salvar',
            'mensagem_erro' => $sucessoSalvamento ? null : $resSalvamento
        ]);
        error_log("Log ID {$logId} atualizado para: " . ($sucessoSalvamento ? 'processado' : 'falha_salvar'));
    }
}

// 8️⃣ Retorno completo
$response = [
  "log_id" => $logId,
  "arquivo" => $nomeArquivo,
  "mime_detectado" => $mime,
  "resultado" => $estatisticas ?: null,
  "numero_round" => $numeroRound,
  "resposta_salvamento" => $resSalvamento ? json_decode($resSalvamento, true) : null,
  "status_salvamento_http" => $httpSalvar,
  "debug" => [
    "json_valido" => ($estatisticas !== null),
    "finish_reason" => $finishReason,
    "tokens_usados" => $data['usageMetadata'] ?? null
  ]
];

if ($httpSalvar !== 200) {
    http_response_code($httpSalvar ?: 500);
}

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);