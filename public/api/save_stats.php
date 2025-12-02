<?php
/**
 * API: Salvar Estatísticas
 * Recebe o JSON processado e salva no banco de dados.
 * Implementa lógica avançada de matching de nomes (Fuzzy Search).
 */

require_once '../../config/autoload.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["erro" => "Método não permitido."]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['partida_id']) || !isset($input['resultado'])) {
    http_response_code(400);
    echo json_encode(["erro" => "Dados inválidos."]);
    exit;
}

$partidaId = (int) $input['partida_id'];
$resultado = $input['resultado'];
$numeroRound = isset($input['numero_round']) ? (int) $input['numero_round'] : 1;

// --- Funções Auxiliares de Matching ---

function removerAcentos($str)
{
    $map = [
        'á' => 'a',
        'à' => 'a',
        'ã' => 'a',
        'â' => 'a',
        'ä' => 'a',
        'é' => 'e',
        'è' => 'e',
        'ê' => 'e',
        'ë' => 'e',
        'í' => 'i',
        'ì' => 'i',
        'î' => 'i',
        'ï' => 'i',
        'ó' => 'o',
        'ò' => 'o',
        'õ' => 'o',
        'ô' => 'o',
        'ö' => 'o',
        'ú' => 'u',
        'ù' => 'u',
        'û' => 'u',
        'ü' => 'u',
        'ç' => 'c',
        'ñ' => 'n'
    ];
    return strtr($str, $map);
}

function normalizar($s)
{
    if (!is_string($s) || trim($s) === '')
        return '';
    $s = strtolower(trim($s));
    $s = removerAcentos($s);

    // Remove prefixos de clã/tag no início (Ex: "DL | ", "Rkz / ")
    $s = preg_replace('/^([a-z0-9_]+)\s*[|\\/:-]\s*/', '', $s);

    // Remove caracteres especiais e extras
    $s = preg_replace('/(\[[^\]]*\]|\([^\)]*\)|\{[^\}]*\})/', ' ', $s);
    $s = preg_replace('/[|_\-\*\.\,;:]/', ' ', $s);
    $s = preg_replace('/(s\d+|t\d+|wl|clan|team|guild|x+)/i', ' ', $s);
    $s = preg_replace('/[^a-z0-9\s]/', ' ', $s);
    $s = preg_replace('/\s+/', ' ', $s);
    return trim($s);
}

function compararNomes($a, $b)
{
    $a = normalizar($a);
    $b = normalizar($b);
    if ($a === '' || $b === '')
        return 0;

    similar_text($a, $b, $pct);

    // Bônus se um estiver contido no outro
    if (strpos($a, $b) !== false || strpos($b, $a) !== false) {
        $pct += 15;
    }

    return min($pct, 100);
}

function encontrarJogadorNaPartida($nomeOCR, $listaJogadoresPartida)
{
    $melhor = null;
    $melhorScore = 0;
    $nOCR = normalizar($nomeOCR);

    foreach ($listaJogadoresPartida as $jogador) {
        $nBancoNickname = normalizar($jogador['nickname']);

        // Compara com nickname
        $score = compararNomes($nOCR, $nBancoNickname);

        if ($score > $melhorScore) {
            $melhorScore = $score;
            $melhor = $jogador;
        }
    }

    // Threshold de aceitação (60%)
    return ($melhorScore >= 60) ? $melhor : null;
}

try {
    $db = Database::getInstance();

    // Busca os jogadores da partida atual para fazer o matching
    $matchService = new MatchService($db);
    $match = $matchService->getMatch($partidaId);

    if (!$match) {
        throw new Exception("Partida não encontrada.");
    }

    $jogadoresPartida = $match['players']; // Array com user_id, nickname, etc.

    $db->beginTransaction();

    // Limpa estatísticas anteriores deste round (se houver) para evitar duplicatas
    $db->query("DELETE FROM player_stats WHERE match_id = ? AND round_number = ?", [$partidaId, $numeroRound]);

    $inseridos = 0;
    $ignorados = [];

    // Função interna para processar lista de jogadores do OCR
    $processarLista = function ($listaOCR) use ($db, $partidaId, $numeroRound, $jogadoresPartida, &$inseridos, &$ignorados) {
        foreach ($listaOCR as $jogadorOCR) {
            $nomeOCR = $jogadorOCR['nome'] ?? '';

            // Tenta encontrar o jogador na lista da partida
            $jogadorEncontrado = encontrarJogadorNaPartida($nomeOCR, $jogadoresPartida);

            if ($jogadorEncontrado) {
                $db->query("INSERT INTO player_stats (match_id, user_id, round_number, goals, assists, passes, interceptions, saves, score, is_mvp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [
                    $partidaId,
                    $jogadorEncontrado['user_id'],
                    $numeroRound,
                    (int) ($jogadorOCR['gol'] ?? 0),
                    (int) ($jogadorOCR['assistencia'] ?? 0),
                    (int) ($jogadorOCR['passe'] ?? 0),
                    (int) ($jogadorOCR['intercepcao'] ?? 0),
                    (int) ($jogadorOCR['defesa'] ?? 0),
                    (float) ($jogadorOCR['pontuacao'] ?? 0),
                    (int) ($jogadorOCR['mvp'] ?? 0)
                ]);
                $inseridos++;
            } else {
                $ignorados[] = $nomeOCR;
            }
        }
    };

    if (isset($resultado['ladoA']['jogadores'])) {
        $processarLista($resultado['ladoA']['jogadores']);
    }
    if (isset($resultado['ladoB']['jogadores'])) {
        $processarLista($resultado['ladoB']['jogadores']);
    }

    $db->commit();

    echo json_encode([
        "sucesso" => true,
        "inseridos" => $inseridos,
        "ignorados" => $ignorados
    ]);

} catch (Exception $e) {
    if (isset($db))
        $db->rollBack();
    http_response_code(500);
    echo json_encode(["erro" => "Erro ao salvar estatísticas: " . $e->getMessage()]);
}
