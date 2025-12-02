<?php
/**
 * API: OCR de Estatísticas (Gemini)
 * POST multipart/form-data: imagem=@arquivo.png, partida_id=123, numero_round=1
 */

require_once '../../config/autoload.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['imagem'])) {
    http_response_code(400);
    echo json_encode(["erro" => "Envie a imagem via POST (campo 'imagem') e o ID da partida."]);
    exit;
}

$partidaId = isset($_POST['partida_id']) ? (int) $_POST['partida_id'] : null;
$numeroRound = isset($_POST['numero_round']) ? (int) $_POST['numero_round'] : 1;

// 1. Salva arquivo localmente
$uploadDir = __DIR__ . '/../../uploads/evidencias/';
if (!is_dir($uploadDir))
    mkdir($uploadDir, 0755, true);

$nomeArquivo = time() . '_' . preg_replace('/[^a-z0-9\.\-_]/i', '_', $_FILES['imagem']['name']);
$caminhoFinal = $uploadDir . $nomeArquivo;

if (!move_uploaded_file($_FILES['imagem']['tmp_name'], $caminhoFinal)) {
    http_response_code(500);
    echo json_encode(["erro" => "Falha ao salvar o arquivo localmente."]);
    exit;
}

// 2. Detecta MIME
$mime = 'application/octet-stream';
if (function_exists('mime_content_type')) {
    $mime = mime_content_type($caminhoFinal);
} elseif (function_exists('finfo_open')) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $caminhoFinal);
    finfo_close($finfo);
} elseif ($info = @getimagesize($caminhoFinal)) {
    $mime = $info['mime'];
}

// 3. Prepara imagem e prompt pro Gemini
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
    "contents" => [
        [
            "role" => "user",
            "parts" => [
                ["text" => $prompt],
                [
                    "inline_data" => [
                        "mime_type" => $mime,
                        "data" => $base64
                    ]
                ]
            ]
        ]
    ],
    "generation_config" => [
        "temperature" => 0,
        "max_output_tokens" => 4096
    ]
];

// 4. Envia pro Gemini
$endpoint = "https://generativelanguage.googleapis.com/v1/models/gemini-2.0-flash:generateContent?key=" . urlencode(GEMINI_API_KEY);

$ch = curl_init($endpoint);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
    CURLOPT_TIMEOUT => 120
]);
$res = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// 5. Processa resposta
if ($httpCode !== 200) {
    http_response_code($httpCode);
    echo json_encode(["erro" => "Gemini retornou HTTP {$httpCode}", "resposta" => $res]);
    exit;
}

$data = json_decode($res, true);
$jsonTexto = $data['candidates'][0]['content']['parts'][0]['text'] ?? '{}';

// Remove markdown se houver
$jsonTexto = preg_replace('/^```json\s*|\s*```$/', '', trim($jsonTexto));
$estatisticas = json_decode($jsonTexto, true);

// 6. Log no Banco de Dados
try {
    $db = Database::getInstance();
    $db->query("INSERT INTO ocr_logs (partida_id, numero_round, caminho_imagem, raw_json_gemini, status) VALUES (?, ?, ?, ?, ?)", [
        $partidaId,
        $numeroRound,
        $caminhoFinal,
        $jsonTexto,
        $estatisticas ? 'processado' : 'falha_ocr'
    ]);
    $logId = $db->lastInsertId();
} catch (Exception $e) {
    error_log("Erro ao salvar log OCR: " . $e->getMessage());
    $logId = null;
}

echo json_encode([
    "log_id" => $logId,
    "resultado" => $estatisticas
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
