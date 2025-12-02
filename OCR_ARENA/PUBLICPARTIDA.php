<?php
/**
 * partida.php - ETAPA 1: Adicionar Aba de Report
 * Apenas adiciona a interface, sem processar nada ainda
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// PASSO 1-4: Mantém todo código original (autoload, validações, busca de dados, evidências)
try {
    require_once '../autoload.php';
    require_once '../classes/ChatPartida.php'; // 👈 ADICIONE AQUI
    require_once '../classes/SuporteTicket.php';
} catch (Exception $e) {
    die("ERRO no autoload: " . $e->getMessage());
}


$partidaId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$partidaId) {
    session_start();
    $_SESSION['campeonato_msg'] = 'ID de partida inválido.';
    $_SESSION['campeonato_msg_type'] = 'error';
    header('Location: campeonatos.php');
    exit;
}

try {
    $partidaModel = new Partida();
    $campeonatoModel = new Campeonato();
    $timeModel = new Time();
    $usuario = new Usuario();
    $suporteModel = new SuporteTicket();

    $dadosPartida = $partidaModel->findById($partidaId);

    if (!$dadosPartida) {
        session_start();
        $_SESSION['campeonato_msg'] = 'Partida não encontrada.';
        $_SESSION['campeonato_msg_type'] = 'error';
        header('Location: campeonatos.php');
        exit;
    }

    $campeonato = $campeonatoModel->findById($dadosPartida['campeonato_id']);
    $time1 = $timeModel->findById($dadosPartida['time1_id']);
    $time2 = $timeModel->findById($dadosPartida['time2_id']);
} catch (Exception $e) {
    die("ERRO ao buscar dados essenciais: " . $e->getMessage());
}

try {
    $evidenciaModel = new Evidencia();
    $evidencias = $evidenciaModel->listarPorPartida($partidaId);
} catch (Exception $e) {
    $mensagem = "ERRO ao listar evidências: " . $e->getMessage();
    $tipoMensagem = 'error';
    $evidencias = [];
}

// PASSO 3.5: Buscar Contestações
try {
    $contestacaoModel = new Contestacao();
    $contestacoes = $contestacaoModel->listarContestacoes(['partida_id' => $partidaId]);
    $suporteTickets = $suporteModel->listarTicketsPorPartida($partidaId); // 👈 ADICIONE ESTA LINHA
} catch (Exception $e) {
    $contestacoes = [];
    $suporteTickets = []; // 👈 ADICIONE ESTA LINHA
}

try {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $logado = $usuario->estaLogado();
    $dadosUsuario = $logado ? $usuario->getUsuarioLogado() : null;
    $usuarioId = $dadosUsuario['id'] ?? null;

    $isCaptainT1 = $logado && $time1 && isset($time1['capitao_id']) && $usuarioId == $time1['capitao_id'];
    $isCaptainT2 = $logado && $time2 && isset($time2['capitao_id']) && $usuarioId == $time2['capitao_id'];
    $isCaptain = $isCaptainT1 || $isCaptainT2;
    $podeGerenciar = $logado && ($isCaptain || $usuario->ehAdmin() || $usuario->ehOrganizador());
    $ehDonoDoChampionship = $logado && $campeonato && isset($campeonato['organizador_id']) && $usuarioId == $campeonato['organizador_id'];
$podeForcarResultado = $logado && ($usuario->ehAdmin() || $ehDonoDoChampionship);
    
} catch (Exception $e) {
    $mensagem = "ERRO ao verificar permissões: " . $e->getMessage();
    $tipoMensagem = 'error';
    $logado = false;
    $podeGerenciar = false;
}

// PASSO 5: Processamento de POST (Upload de Evidências + Report de Resultado)
$mensagem = $mensagem ?? ($_SESSION['partida_msg'] ?? '');
$tipoMensagem = $tipoMensagem ?? ($_SESSION['partida_msg_type'] ?? 'info');
unset($_SESSION['partida_msg'], $_SESSION['partida_msg_type']);
$abaParaAtivar = null; // Variável para controlar a aba ativa

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $podeGerenciar) {
    try {
        $action = $_POST['action'] ?? '';
        
        // ========================================
        // AÇÃO 1: Upload de Evidência (original)
        // ========================================
        if ($action === 'upload_evidencia') {
            $abaParaAtivar = 'evidencias';
            $arquivo = $_FILES['arquivo_evidencia'] ?? null;
            $descricao = trim($_POST['descricao'] ?? '');
            $tipo = $_POST['tipo'] ?? 'screenshot';
            
            if ($arquivo && isset($arquivo['error']) && $arquivo['error'] === UPLOAD_ERR_OK) {
                if (!defined('MAX_FILE_SIZE')) define('MAX_FILE_SIZE', 5 * 1024 * 1024);
                if (!defined('ALLOWED_IMAGE_TYPES')) define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif']);
                if (!defined('ALLOWED_VIDEO_TYPES')) define('ALLOWED_VIDEO_TYPES', ['video/mp4', 'video/quicktime']);
                if (!defined('UPLOAD_EVIDENCIAS')) define('UPLOAD_EVIDENCIAS', __DIR__ . '/../uploads/evidencias/');
                if (!defined('SITE_URL')) define('SITE_URL', '');
                
                if (!is_dir(UPLOAD_EVIDENCIAS)) {
                    mkdir(UPLOAD_EVIDENCIAS, 0775, true);
                }

                $resultado = $evidenciaModel->uploadEvidencia(
                    $partidaId,
                    $usuarioId,
                    $arquivo,
                    $tipo,
                    $descricao
                );
                
                $mensagem = $resultado['sucesso'] ? $resultado['mensagem'] : $resultado['erro'];
                $tipoMensagem = $resultado['sucesso'] ? 'success' : 'error';
                
                if ($resultado['sucesso']) {
                    $evidencias = $evidenciaModel->listarPorPartida($partidaId);
                }
            } elseif ($arquivo && isset($arquivo['error']) && $arquivo['error'] !== UPLOAD_ERR_NO_FILE) {
                $mensagem = "Erro no upload do arquivo (Código: {$arquivo['error']}).";
                $tipoMensagem = 'error';
            } else {
                $mensagem = "Nenhum arquivo selecionado ou erro desconhecido.";
                $tipoMensagem = 'error';
            }
        }
        
// ========================================
        // AÇÃO 2: Reportar Round Individual (v5 - OCR CORRIGIDO)
        // ========================================
        elseif ($action === 'reportar_round') {
            $abaParaAtivar = 'reportar'; //  <- ADICIONE ESTA LINHA
            if ($dadosPartida['status'] !== 'agendada') {
                $mensagem = 'Esta partida não está mais disponível para reportar rounds.';
                $tipoMensagem = 'error';
            } else {
                $numeroRound = filter_input(INPUT_POST, 'numero_round', FILTER_VALIDATE_INT);
                
                // ETAPA 1: Apenas upload do print
                if (!isset($_POST['etapa']) || $_POST['etapa'] === '1') {
                    $printRound = $_FILES['print_round'] ?? null;
                    
                    // Validações da etapa 1
                    if (!$numeroRound) {
                        $mensagem = 'Número do round inválido.';
                        $tipoMensagem = 'error';
                    } elseif (!$printRound || $printRound['error'] !== UPLOAD_ERR_OK) {
                        $mensagem = 'O print do round é obrigatório!';
                        $tipoMensagem = 'error';
                    } else {
                        // Salva o print como evidência
                        if (!defined('MAX_FILE_SIZE')) define('MAX_FILE_SIZE', 5 * 1024 * 1024);
                        if (!defined('ALLOWED_IMAGE_TYPES')) define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif']);
                        if (!defined('UPLOAD_EVIDENCIAS')) define('UPLOAD_EVIDENCIAS', __DIR__ . '/../uploads/evidencias/');
                        if (!defined('SITE_URL')) define('SITE_URL', '');
                        
                        if (!is_dir(UPLOAD_EVIDENCIAS)) {
                            mkdir(UPLOAD_EVIDENCIAS, 0775, true);
                        }
                        
                        $resultadoUpload = $evidenciaModel->uploadEvidencia(
                            $partidaId,
                            $usuarioId,
                            $printRound,
                            'screenshot',
                            "Print do Round {$numeroRound} (Aguardando confirmação de resultado)"
                        );
                        
                        if (!$resultadoUpload['sucesso']) {
                            $mensagem = 'Erro ao fazer upload do print: ' . $resultadoUpload['erro'];
                            $tipoMensagem = 'error';
                        } else {
                            // Sucesso! Guarda o ID da evidência para associar depois
                            // ✅ CORREÇÃO: Salva a pendência na chave específica da partida
                            $_SESSION['report_pendente'][$partidaId] = [
                                'round' => $numeroRound,
                                'evidencia_id' => $resultadoUpload['id'],
                                'url' => $resultadoUpload['url']
                            ];
                            
                            // ========================================
                            // 🔥 PROCESSAMENTO OCR (CORRIGIDO v3)
                            // ========================================
                            $infoOCR = '';
                            try {
                                // URL CORRIGIDA (SEM WWW)
                                $urlOCR = 'https://arena.blaidds.com/api/ocr_estatisticas.php';
                                
                                // Busca o caminho FÍSICO do arquivo no servidor
                                $caminhoImagem = null;
                                $urlEvidencia = $resultadoUpload['url'];
                                
                                // Tenta vários métodos para encontrar o arquivo
                                $tentativas = [
                                    // Método 1: DOCUMENT_ROOT + path da URL
                                    $_SERVER['DOCUMENT_ROOT'] . parse_url($urlEvidencia, PHP_URL_PATH),
                                    // Método 2: Constante UPLOAD_EVIDENCIAS + basename
                                    UPLOAD_EVIDENCIAS . basename($urlEvidencia),
                                    // Método 3: Relativo ao diretório atual
                                    __DIR__ . '/../uploads/evidencias/' . basename($urlEvidencia),
                                    // Método 4: Absoluto (para servidores compartilhados)
                                    '/home/blaiddsc/public_html/arena/public/uploads/evidencias/' . basename($urlEvidencia)
                                ];
                                
                                foreach ($tentativas as $tentativa) {
                                    if ($tentativa && file_exists($tentativa)) {
                                        $caminhoImagem = $tentativa;
                                        error_log("OCR: Arquivo encontrado em: {$tentativa}");
                                        break;
                                    }
                                }
                                
                                if (!$caminhoImagem || !file_exists($caminhoImagem)) {
                                    error_log("OCR: Arquivo NÃO encontrado. Tentativas: " . print_r($tentativas, true));
                                    throw new Exception("Arquivo não encontrado");
                                }
                                
                                // Verifica se o arquivo é uma imagem válida
                                $imageInfo = @getimagesize($caminhoImagem);
                                if ($imageInfo === false) {
                                    throw new Exception("Arquivo não é uma imagem válida");
                                }
                                
                                // Prepara o arquivo para envio
                                $cfile = new CURLFile(
                                    $caminhoImagem,
                                    $imageInfo['mime'],
                                    basename($caminhoImagem)
                                );
                                
                                $postData = [
                                    'imagem' => $cfile,
                                    'partida_id' => $partidaId,
                                    'numero_round' => $numeroRound
                                ];
                                
                                error_log("OCR: Enviando - Partida: {$partidaId}, Round: {$numeroRound}, Arquivo: {$caminhoImagem}");
                                
                                // Envia para a API OCR
                                $ch = curl_init($urlOCR);
                                curl_setopt_array($ch, [
                                    CURLOPT_RETURNTRANSFER => true,
                                    CURLOPT_POST => true,
                                    CURLOPT_POSTFIELDS => $postData,
                                    CURLOPT_TIMEOUT => 120,
                                    CURLOPT_SSL_VERIFYPEER => true,
                                    CURLOPT_FOLLOWLOCATION => true,
                                    CURLOPT_HTTPHEADER => [
                                        'Accept: application/json'
                                    ]
                                ]);
                                
                                $respostaOCR = curl_exec($ch);
                                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                                $erroOCR = curl_error($ch);
                                curl_close($ch);
                                
                                error_log("OCR: HTTP Code: {$httpCode}");
                                
                                if ($erroOCR) {
                                    error_log("OCR: Erro cURL: {$erroOCR}");
                                    throw new Exception("Erro cURL: {$erroOCR}");
                                }
                                
                                if ($httpCode !== 200) {
                                    error_log("OCR: HTTP {$httpCode} - Resposta: " . substr($respostaOCR, 0, 500));
                                    throw new Exception("API retornou HTTP {$httpCode}");
                                }
                                
                                if (!$respostaOCR) {
                                    throw new Exception("Resposta vazia da API");
                                }
                                
                                $dadosOCR = json_decode($respostaOCR, true);
                                
                                if (json_last_error() !== JSON_ERROR_NONE) {
                                    error_log("OCR: Erro JSON: " . json_last_error_msg());
                                    error_log("OCR: Resposta raw: " . substr($respostaOCR, 0, 1000));
                                    throw new Exception("Resposta JSON inválida");
                                }
                                
                                // Log completo da resposta
                                error_log("OCR: Resposta completa: " . print_r($dadosOCR, true));
                                
                                // Verifica se as estatísticas foram salvas
                                if (isset($dadosOCR['resposta_salvamento'])) {
                                    $salvamento = $dadosOCR['resposta_salvamento'];
                                    
                                    // Tenta decodificar se vier como string JSON
                                    if (is_string($salvamento)) {
                                        $salvamento = json_decode($salvamento, true) ?? [];
                                    }
                                    
                                    if (isset($salvamento['sucesso']) && $salvamento['sucesso']) {
                                        $inseridos = $salvamento['inseridos'] ?? 0;
                                        $ignorados = $salvamento['ignorados'] ?? [];
                                        
                                        error_log("OCR: ✅ Sucesso! {$inseridos} jogadores registrados");
                                        
                                        $infoOCR = " | 📊 {$inseridos} estatística" . ($inseridos != 1 ? 's' : '') . " registrada" . ($inseridos != 1 ? 's' : '');
                                        
                                        if (!empty($ignorados)) {
                                            $total = count($ignorados);
                                            $nomes = implode(', ', array_slice($ignorados, 0, 3));
                                            if ($total > 3) $nomes .= '...';
                                            $infoOCR .= " (⚠️ {$total} não encontrado" . ($total != 1 ? 's' : '') . ": {$nomes})";
                                        }
                                        
                                    } elseif (isset($salvamento['erro'])) {
                                        $erro = $salvamento['erro'];
                                        error_log("OCR: ⚠️ Erro ao salvar: {$erro}");
                                        $infoOCR = " | ⚠️ " . substr($erro, 0, 80);
                                    } else {
                                        error_log("OCR: ⚠️ Salvamento sem confirmação: " . print_r($salvamento, true));
                                        $infoOCR = " | ℹ️ Print processado (verifique logs)";
                                    }
                                } else {
                                    // Verifica se pelo menos leu o print
                                    if (isset($dadosOCR['resultado']) && !empty($dadosOCR['resultado'])) {
                                        $totalJogadores = 
                                            count($dadosOCR['resultado']['ladoA']['jogadores'] ?? []) +
                                            count($dadosOCR['resultado']['ladoB']['jogadores'] ?? []);
                                        error_log("OCR: ℹ️ Print lido ({$totalJogadores} jogadores), mas salvamento falhou");
                                        $infoOCR = " | 📸 Print lido ({$totalJogadores} jogadores) mas não salvou";
                                    } else {
                                        error_log("OCR: ⚠️ Resposta vazia ou inválida");
                                        $infoOCR = " | ⚠️ Erro ao processar resposta";
                                    }
                                }
                                
                            } catch (Exception $eOCR) {
                                error_log("OCR: ❌ Exception: " . $eOCR->getMessage());
                                error_log("OCR: Stack: " . $eOCR->getTraceAsString());
                                $infoOCR = " | ⚠️ OCR falhou: " . $eOCR->getMessage();
                            }
                            // ========================================
                            // FIM DO PROCESSAMENTO OCR
                            // ========================================
                            
                            $mensagem = "✅ Print do round {$numeroRound} enviado com sucesso!{$infoOCR} Agora informe o vencedor e o placar.";
                            $tipoMensagem = 'success';
                            
                            // Recarrega evidências
                            $evidencias = $evidenciaModel->listarPorPartida($partidaId);
                        }
                    }
                }
                // ========================================
                // ETAPA 2: Informar resultado e placar
                // ========================================
                elseif ($_POST['etapa'] === '2') {
                    $vencedorId = filter_input(INPUT_POST, 'vencedor_id', FILTER_VALIDATE_INT);
                    $golsTime1 = filter_input(INPUT_POST, 'gols_time1', FILTER_VALIDATE_INT);
                    $golsTime2 = filter_input(INPUT_POST, 'gols_time2', FILTER_VALIDATE_INT);
                    $observacoesRound = trim($_POST['observacoes_round'] ?? '');

                    // ✅ Permitir empate (vencedor_id = 0)
                    if ($vencedorId === 0) {
                        $vencedorId = null; // salva como NULL no banco
                        $ehEmpate = true;
                    } else {
                        $ehEmpate = false;
                    }

                    // Validações da etapa 2
                    if (!$numeroRound) {
                        $mensagem = 'Número do round inválido.';
                        $tipoMensagem = 'error';
                    } elseif ($golsTime1 === false || $golsTime2 === false) {
                        $mensagem = 'Informe o placar da partida (gols de cada time são obrigatórios).';
                        $tipoMensagem = 'error';
                    } elseif ($golsTime1 < 0 || $golsTime2 < 0) {
                        $mensagem = 'O número de gols não pode ser negativo.';
                        $tipoMensagem = 'error';
                    } elseif (!$ehEmpate && !$vencedorId) { // <-- CORREÇÃO 1
                        $mensagem = 'Selecione o vencedor do round ou marque empate.';
                        $tipoMensagem = 'error';
                    } else {
                        // Valida coerência entre placar e vencedor (se houver)
                        if (!$ehEmpate) {
                            if ($vencedorId == $dadosPartida['time1_id'] && $golsTime1 <= $golsTime2) { // <-- CORREÇÃO 2
                                $mensagem = "Atenção: {$time1['tag']} foi marcado como vencedor, mas tem menos ou igual gols. Verifique o placar.";
                                $tipoMensagem = 'error';
                            } elseif ($vencedorId == $dadosPartida['time2_id'] && $golsTime2 <= $golsTime1) { // <-- CORREÇÃO 3
                                $mensagem = "Atenção: {$time2['tag']} foi marcado como vencedor, mas tem menos ou igual gols. Verifique o placar.";
                                $tipoMensagem = 'error';
                            }
                        }

                        // Se não houver erro, registra o round
                        if (empty($mensagem)) {
                            $resultadoRound = $partidaModel->registrarResultadoRound(
                                $partidaId,
                                $numeroRound,
                                $vencedorId, // NULL se empate
                                $golsTime1,
                                $golsTime2,
                                $observacoesRound
                            );

                            if ($resultadoRound['sucesso']) {
                                // Atualiza descrição da evidência, se houver
                                $reportPendente = $_SESSION['report_pendente'][$partidaId] ?? null;
                                if ($reportPendente && $reportPendente['round'] == $numeroRound) { // <-- CORREÇÃO 4
                                    $evidenciaId = $reportPendente['evidencia_id'];
                                    $roundId = $resultadoRound['id'] ?? null;

                                    if ($ehEmpate) {
                                        $descricaoAtualizada = "Print do Round {$numeroRound} - Empate ({$golsTime1} x {$golsTime2})";
                                    } else {
                                        $nomeVencedor = ($vencedorId == $dadosPartida['time1_id']) ? $time1['tag'] : $time2['tag'];
                                        $descricaoAtualizada = "Print do Round {$numeroRound} - {$nomeVencedor} venceu ({$golsTime1} x {$golsTime2})";
                                    }

                                    if ($observacoesRound) {
                                        $descricaoAtualizada .= " - " . $observacoesRound;
                                    }

                                    if ($roundId) {
                                        $evidenciaModel->update($evidenciaId, [
                                            'round_id' => $roundId,
                                            'numero_round' => $numeroRound,
                                            'descricao' => $descricaoAtualizada
                                        ]);
                                    }

                                    unset($_SESSION['report_pendente'][$partidaId]);
                                }

                                $mensagem = 'Round reportado com sucesso!';
                                $tipoMensagem = 'success';
                            } else {
                                $mensagem = $resultadoRound['mensagem'] ?? 'Erro ao registrar o round.';
                                $tipoMensagem = 'error';
                            }
                        }
                    }
                } // ← Fecha a ETAPA 2 (o elseif)
                
            } // <-- Fecha o 'else' do 'if (status !== agendada)'
            
        } // <-- Fecha o elseif ($action === 'reportar_round')

        
// ========================================
        // AÇÃO 3: Finalizar Report (enviar para confirmação)
        // ========================================
        elseif ($action === 'finalizar_report') {
            $abaParaAtivar = 'reportar'; //
            if ($dadosPartida['status'] !== 'agendada') {
                $mensagem = 'Esta partida não está mais disponível para finalizar.';
                $tipoMensagem = 'error';
            } else {
                // Conta rounds de cada time
                $rounds = $partidaModel->listarRounds($partidaId);
                $roundsTime1 = 0;
                $roundsTime2 = 0;
                
                // ✅ CORREÇÃO: Precisamos contar o total de rounds jogados (incluindo empates)
                $totalRoundsJogados = count($rounds);

                foreach ($rounds as $round) {
                    if ($round['vencedor_id'] == $dadosPartida['time1_id']) {
                        $roundsTime1++;
                    } elseif ($round['vencedor_id'] == $dadosPartida['time2_id']) {
                        $roundsTime2++;
                    }
                }
                
                // ✅ CORREÇÃO: Validar se há pelo menos 1 round para MD1
                $formato = strtolower($dadosPartida['formato'] ?? 'md3');
                $minimoRounds = ($formato === 'md1') ? 1 : 1; // MD1 precisa de pelo menos 1 round
                
                // ✅ CORREÇÃO: Usar $totalRoundsJogados para a verificação
                if ($totalRoundsJogados === 0) {
                    $mensagem = 'Nenhum round foi reportado ainda.';
                    $tipoMensagem = 'error';
                } elseif ($totalRoundsJogados < $minimoRounds) {
                    $mensagem = "É necessário reportar pelo menos {$minimoRounds} round(s) para finalizar.";
                    $tipoMensagem = 'error';
                } else {
                    // Atualiza resultado (envia 0 e 0 em caso de empate, o que está correto)
                    $resultado = $partidaModel->atualizarResultado($partidaId, $roundsTime1, $roundsTime2);
                    
                    if ($resultado['sucesso']) {
                        $dadosPartida = $partidaModel->findById($partidaId);
                        $mensagem = $resultado['mensagem'];
                        $tipoMensagem = 'success';
                    } else {
                        $mensagem = $resultado['erro'];
                        $tipoMensagem = 'error';
                    }
                }
            }
        }
        
        // ========================================
        // AÇÃO 4: Confirmar Resultado (MANTIDO)
        // ========================================
        elseif ($action === 'confirmar_resultado') {
            $abaParaAtivar = 'confirmar';
            // Valida se a partida está aguardando confirmação
            if ($dadosPartida['status'] !== 'aguardando_confirmacao') {
                $mensagem = 'Esta partida não está aguardando confirmação.';
                $tipoMensagem = 'error';
            } else {
                // Determina qual time está confirmando
                $timeConfirmando = null;
                if ($isCaptainT1 && !$dadosPartida['time1_confirmou']) {
                    $timeConfirmando = $dadosPartida['time1_id'];
                } elseif ($isCaptainT2 && !$dadosPartida['time2_confirmou']) {
                    $timeConfirmando = $dadosPartida['time2_id'];
                }
                
                if (!$timeConfirmando) {
                    $mensagem = 'Você não pode confirmar este resultado ou já confirmou anteriormente.';
                    $tipoMensagem = 'error';
                } else {
                    // Chama o método de confirmação
                    $resultado = $partidaModel->confirmarResultado($partidaId, $timeConfirmando, $usuarioId);
                    
                    if ($resultado['sucesso']) {
                        // Recarrega os dados da partida
                        $dadosPartida = $partidaModel->findById($partidaId);
                        
                        $mensagem = $resultado['mensagem'];
                        $tipoMensagem = 'success';
                        
                        // Se a partida foi finalizada (ambos confirmaram), pode enviar notificação
                        if ($dadosPartida['status'] === 'finalizada') {
                            $mensagem .= ' A partida foi finalizada!';
                        }
                    } else {
                        $mensagem = $resultado['erro'];
                        $tipoMensagem = 'error';
                    }
                }
            }
        }
        
        // ========================================
        // AÇÃO 5: Abrir Contestação (NOVO)
        // ========================================
        elseif ($action === 'abrir_contestacao') {
            $abaParaAtivar = 'contestacoes';
            // Valida se a partida está aguardando confirmação
            if ($dadosPartida['status'] !== 'aguardando_confirmacao') {
                $mensagem = 'Contestação só pode ser aberta para partidas aguardando confirmação.';
                $tipoMensagem = 'error';
            } else {
                // Determina qual time está contestando
                $timeContestando = null;
                if ($isCaptainT1) {
                    $timeContestando = $dadosPartida['time1_id'];
                } elseif ($isCaptainT2) {
                    $timeContestando = $dadosPartida['time2_id'];
                }
                
                if (!$timeContestando) {
                    $mensagem = 'Você não tem permissão para contestar esta partida.';
                    $tipoMensagem = 'error';
                } else {
                    $motivo = trim($_POST['motivo_contestacao'] ?? '');
                    $evidenciasAdicionais = trim($_POST['evidencias_adicionais'] ?? '');
                    
                    if (empty($motivo)) {
                        $mensagem = 'O motivo da contestação é obrigatório.';
                        $tipoMensagem = 'error';
                    } else {
                        // Abre a contestação
                        $resultado = $contestacaoModel->abrirContestacao(
                            $partidaId,
                            $timeContestando,
                            $usuarioId,
                            $motivo,
                            $evidenciasAdicionais
                        );
                        
                        if ($resultado['sucesso']) {
                            // Recarrega os dados da partida
                            $dadosPartida = $partidaModel->findById($partidaId);
                            $contestacoes = $contestacaoModel->listarContestacoes(['partida_id' => $partidaId]);
                            
                            $mensagem = $resultado['mensagem'];
                            $tipoMensagem = 'success';
                        } else {
                            $mensagem = $resultado['erro'];
                            $tipoMensagem = 'error';
                        }
                    }
                }
            }
        }
        
        // ========================================
        // AÇÃO 6: Analisar Contestação (Admin/Org) - APENAS UMA VEZ
        // ========================================
        elseif ($action === 'analisar_contestacao') {
            $abaParaAtivar = 'contestacoes';
            if (!$usuario->ehAdmin() && !$usuario->ehOrganizador()) {
                $mensagem = 'Apenas administradores e organizadores podem analisar contestações.';
                $tipoMensagem = 'error';
            } else {
                $contestacaoId = filter_input(INPUT_POST, 'contestacao_id', FILTER_VALIDATE_INT);
                $aceitar = isset($_POST['aceitar']);
                $resposta = trim($_POST['resposta_organizador'] ?? '');
                
                if (!$contestacaoId) {
                    $mensagem = 'ID de contestação inválido.';
                    $tipoMensagem = 'error';
                } elseif (empty($resposta)) {
                    $mensagem = 'A resposta do organizador é obrigatória.';
                    $tipoMensagem = 'error';
                } else {
                    $resultado = $contestacaoModel->analisarContestacao(
                        $contestacaoId,
                        $usuarioId,
                        $aceitar,
                        $resposta
                    );
                    
                    if ($resultado['sucesso']) {
                        $dadosPartida = $partidaModel->findById($partidaId);
                        $contestacoes = $contestacaoModel->listarContestacoes(['partida_id' => $partidaId]);
                        $mensagem = $resultado['mensagem'];
                        $tipoMensagem = 'success';
                    } else {
                        $mensagem = $resultado['erro'];
                        $tipoMensagem = 'error';
                    }
                }
            }
        }
        
        // ========================================
        // AÇÃO 7: Hard Reset (ADMIN ONLY)
        // ========================================
        elseif ($action === 'hard_reset') {
            $abaParaAtivar = 'resumo';
            if (!$usuario->ehAdmin()) {
                $mensagem = 'Apenas administradores podem resetar partidas.';
                $tipoMensagem = 'error';
            } else {
                $resultado = $partidaModel->hardResetPartida($partidaId);
                
                if ($resultado['sucesso']) {
                    $dadosPartida = $partidaModel->findById($partidaId);
                    $evidencias = $evidenciaModel->listarPorPartida($partidaId);
                    $contestacoes = $contestacaoModel->listarContestacoes(['partida_id' => $partidaId]);
                    $mensagem = $resultado['mensagem'];
                    $tipoMensagem = 'success';
                } else {
                    $mensagem = $resultado['erro'];
                    $tipoMensagem = 'error';
                }
            }
        }
        
        // ========================================
        // AÇÃO 8: Editar Round Individual (ADMIN/ORG/DONO)
        // ========================================
        elseif ($action === 'editar_round') {
            $abaParaAtivar = 'reportar';
            // Verifica permissão
            $ehDonoDoChampionship = $logado && isset($campeonato['criador_id']) && $usuarioId == $campeonato['criador_id'];
            
            if (!$usuario->ehAdmin() && !$usuario->ehOrganizador() && !$ehDonoDoChampionship) {
                $mensagem = 'Apenas administradores, organizadores e o dono do campeonato podem editar rounds.';
                $tipoMensagem = 'error';
            } else {
                $roundId = filter_input(INPUT_POST, 'round_id', FILTER_VALIDATE_INT);
                $novoVencedorId = filter_input(INPUT_POST, 'novo_vencedor_id', FILTER_VALIDATE_INT);
                $novosGolsTime1 = filter_input(INPUT_POST, 'novos_gols_time1', FILTER_VALIDATE_INT);
                $novosGolsTime2 = filter_input(INPUT_POST, 'novos_gols_time2', FILTER_VALIDATE_INT);
                
                if (!$roundId || !$novoVencedorId) {
                    $mensagem = 'Dados inválidos para edição do round.';
                    $tipoMensagem = 'error';
                } elseif ($novosGolsTime1 === false || $novosGolsTime2 === false) {
                    $mensagem = 'Informe o novo placar (gols de cada time são obrigatórios).';
                    $tipoMensagem = 'error';
                } elseif ($novosGolsTime1 < 0 || $novosGolsTime2 < 0) {
                    $mensagem = 'O número de gols não pode ser negativo.';
                    $tipoMensagem = 'error';
                } else {
                    // Valida se o vencedor bate com o placar
                    if ($novoVencedorId == $dadosPartida['time1_id'] && $novosGolsTime1 <= $novosGolsTime2) {
                        $mensagem = "Atenção: {$time1['tag']} foi marcado como vencedor, mas tem menos ou igual gols. Verifique o placar.";
                        $tipoMensagem = 'error';
                    } elseif ($novoVencedorId == $dadosPartida['time2_id'] && $novosGolsTime2 <= $novosGolsTime1) {
                        $mensagem = "Atenção: {$time2['tag']} foi marcado como vencedor, mas tem menos ou igual gols. Verifique o placar.";
                        $tipoMensagem = 'error';
                    } else {
                        try {
                            $db = Database::getInstance();
                            
                            // Atualiza o round
                            $sqlUpdate = "UPDATE rounds 
              SET vencedor_id = :vencedor,
                  gols_time1 = :gols1,
                  gols_time2 = :gols2
              WHERE id = :round_id AND partida_id = :partida_id";
                            
                            $resultado = $db->execute($sqlUpdate, [
                                ':vencedor' => $novoVencedorId,
                                ':gols1' => $novosGolsTime1,
                                ':gols2' => $novosGolsTime2,
                                ':round_id' => $roundId,
                                ':partida_id' => $partidaId
                            ]);
                            
                            if ($resultado) {
                                // Recalcula o placar geral
                                $rounds = $partidaModel->listarRounds($partidaId);
                                $roundsTime1 = 0;
                                $roundsTime2 = 0;
                                
                                foreach ($rounds as $round) {
                                    if ($round['vencedor_id'] == $dadosPartida['time1_id']) {
                                        $roundsTime1++;
                                    } elseif ($round['vencedor_id'] == $dadosPartida['time2_id']) {
                                        $roundsTime2++;
                                    }
                                }
                                
                                // Atualiza placar geral
                                $sqlUpdatePartida = "UPDATE partidas 
                                                     SET rounds_time1 = :rt1,
                                                         rounds_time2 = :rt2
                                                     WHERE id = :pid";
                                
                                $db->execute($sqlUpdatePartida, [
                                    ':rt1' => $roundsTime1,
                                    ':rt2' => $roundsTime2,
                                    ':pid' => $partidaId
                                ]);
                                
                                // Recarrega dados
                                $dadosPartida = $partidaModel->findById($partidaId);
                                
                                $mensagem = "✅ Round #{$roundId} editado com sucesso! Placar geral atualizado.";
                                $tipoMensagem = 'success';
                            } else {
                                $mensagem = 'Erro ao editar round.';
                                $tipoMensagem = 'error';
                            }
                        } catch (Exception $e) {
                            $mensagem = 'Erro ao editar round: ' . $e->getMessage();
                            $tipoMensagem = 'error';
                        }
                    }
                }
            }
        }

        // ========================================
        // AÇÃO 9: Deletar Round (ADMIN/ORG/DONO)
        // ========================================
        elseif ($action === 'deletar_round') {
            $abaParaAtivar = 'reportar';
            $ehDonoDoChampionship = $logado && isset($campeonato['criador_id']) && $usuarioId == $campeonato['criador_id'];
            
            if (!$usuario->ehAdmin() && !$usuario->ehOrganizador() && !$ehDonoDoChampionship) {
                $mensagem = 'Apenas administradores, organizadores e o dono do campeonato podem deletar rounds.';
                $tipoMensagem = 'error';
            } else {
                $roundId = filter_input(INPUT_POST, 'round_id', FILTER_VALIDATE_INT);
                
                if (!$roundId) {
                    $mensagem = 'ID de round inválido.';
                    $tipoMensagem = 'error';
                } else {
                    try {
                        $db = Database::getInstance();
                        
                        // Busca número do round antes de deletar
                        $roundInfo = $db->fetchOne(
                            "SELECT numero_round FROM rounds WHERE id = :id AND partida_id = :pid",
                            [':id' => $roundId, ':pid' => $partidaId]
                        );
                        
                        if (!$roundInfo) {
                            $mensagem = 'Round não encontrado.';
                            $tipoMensagem = 'error';
                        } else {
                            // Deleta estatísticas relacionadas
                            $db->execute(
                                "DELETE FROM estatisticas_jogador_partida WHERE partida_id = :pid AND numero_round = :nr",
                                [':pid' => $partidaId, ':nr' => $roundInfo['numero_round']]
                            );
                            
                            // Deleta o round
                            $db->execute(
    "DELETE FROM rounds WHERE id = :id AND partida_id = :pid",
    [':id' => $roundId, ':pid' => $partidaId]
);
                            
                            // Atualiza evidências que tinham esse round
                            $db->execute(
                                "UPDATE evidencias SET round_id = NULL, numero_round = NULL 
                                 WHERE partida_id = :pid AND numero_round = :nr",
                                [':pid' => $partidaId, ':nr' => $roundInfo['numero_round']]
                            );
                            
                            // Recalcula placar geral
                            $rounds = $partidaModel->listarRounds($partidaId);
                            $roundsTime1 = 0;
                            $roundsTime2 = 0;
                            
                            foreach ($rounds as $round) {
                                if ($round['vencedor_id'] == $dadosPartida['time1_id']) {
                                    $roundsTime1++;
                                } elseif ($round['vencedor_id'] == $dadosPartida['time2_id']) {
                                    $roundsTime2++;
                                }
                            }
                            
                            $db->execute(
                                "UPDATE partidas SET rounds_time1 = :rt1, rounds_time2 = :rt2 WHERE id = :pid",
                                [':rt1' => $roundsTime1, ':rt2' => $roundsTime2, ':pid' => $partidaId]
                            );
                            
                            // Recarrega dados
                            $dadosPartida = $partidaModel->findById($partidaId);
                            $evidencias = $evidenciaModel->listarPorPartida($partidaId);
                            
                            $mensagem = "🗑️ Round #{$roundInfo['numero_round']} deletado com sucesso! Placar atualizado.";
                            $tipoMensagem = 'success';
                        }
                    } catch (Exception $e) {
                        $mensagem = 'Erro ao deletar round: ' . $e->getMessage();
                        $tipoMensagem = 'error';
                    }
                }
            }
        }

// ========================================
// AÇÃO 10: Hard Reset COMPLETO (ADMIN ONLY)
// ✅ v3: Removidas colunas inexistentes
// ========================================
elseif ($action === 'hard_reset_completo') {
    $abaParaAtivar = 'resumo';
    if (!$usuario->ehAdmin()) {
        $mensagem = 'Apenas administradores podem resetar partidas.';
        $tipoMensagem = 'error';
    } else {
        try {
            $db = Database::getInstance();
            
            // 1. Busca e deleta ARQUIVOS físicos de evidências
            $arquivosDeletados = 0;
            $evidenciasParaDeletar = $evidenciaModel->listarPorPartida($partidaId);
            foreach ($evidenciasParaDeletar as $ev) {
                if (!empty($ev['url'])) {
                    $caminhos = [
                        $_SERVER['DOCUMENT_ROOT'] . parse_url($ev['url'], PHP_URL_PATH),
                        __DIR__ . '/../uploads/evidencias/' . basename($ev['url']),
                        UPLOAD_EVIDENCIAS . basename($ev['url'])
                    ];
                    
                    foreach ($caminhos as $caminho) {
                        if (file_exists($caminho)) {
                            if (@unlink($caminho)) {
                                $arquivosDeletados++;
                                break;
                            }
                        }
                    }
                }
            }
            
            // 2. DELETA TODOS OS DADOS DO BANCO
            $db->execute("DELETE FROM partida_chat_mensagens WHERE partida_id = :pid", [':pid' => $partidaId]);
            $db->execute("DELETE FROM estatisticas_jogador_partida WHERE partida_id = :pid", [':pid' => $partidaId]);
            $db->execute("DELETE FROM evidencias WHERE partida_id = :pid", [':pid' => $partidaId]);
            $db->execute("DELETE FROM contestacoes WHERE partida_id = :pid", [':pid' => $partidaId]);
            $db->execute("DELETE FROM confirmacoes_resultado WHERE partida_id = :pid", [':pid' => $partidaId]);
            $db->execute("DELETE FROM rounds WHERE partida_id = :pid", [':pid' => $partidaId]);
            $db->execute("DELETE FROM suporte_tickets WHERE partida_id = :pid", [':pid' => $partidaId]);
            
            // 3. Reseta a partida para estado inicial (✅ APENAS COLUNAS EXISTENTES)
            $sqlReset = "UPDATE partidas 
                         SET status = 'agendada',
                             rounds_time1 = 0,
                             rounds_time2 = 0,
                             total_gols_time1 = 0,
                             total_gols_time2 = 0,
                             vencedor_id = NULL,
                             empate = 0,
                             time1_confirmou = 0,
                             time2_confirmou = 0,
                             data_confirmacao_time1 = NULL,
                             data_confirmacao_time2 = NULL,
                             resultado_confirmado = 0,
                             wo_time_id = NULL,
                             motivo_wo = NULL,
                             observacoes = NULL
                         WHERE id = :pid";
            
            $db->execute($sqlReset, [':pid' => $partidaId]);
            
            // 4. Limpa sessão
            // 4. Limpa sessão
// ✅ CORREÇÃO: Limpa sessão específica da partida
if (isset($_SESSION['report_pendente'][$partidaId])) {
    unset($_SESSION['report_pendente'][$partidaId]);
}
            
            // 5. Recarrega TUDO
            $dadosPartida = $partidaModel->findById($partidaId);
            $evidencias = [];
            $contestacoes = [];
            $suporteTickets = [];
            
            $mensagem = "💣 HARD RESET COMPLETO! Todos os dados da partida foram apagados permanentemente. A partida voltou ao estado inicial. ({$arquivosDeletados} arquivo(s) deletado(s))";
            $tipoMensagem = 'success';
            
        } catch (Exception $e) {
            error_log("❌ Erro no Hard Reset: " . $e->getMessage());
            $mensagem = 'Erro ao executar o Hard Reset: ' . $e->getMessage();
            $tipoMensagem = 'error';
        }
    }
}
        // ========================================
        // ✅ NOVO: AÇÃO 11: Forçar Resultado (ADMIN/DONO)
        // ========================================
        elseif ($action === 'forcar_resultado') {
            $abaParaAtivar = 'confirmar';
            // Recalcula permissões por segurança
            $ehDonoDoChampionship = $logado && $campeonato && isset($campeonato['organizador_id']) && $usuarioId == $campeonato['organizador_id'];
            $podeForcarResultado = $logado && ($usuario->ehAdmin() || $ehDonoDoChampionship);
            
            if (!$podeForcarResultado) {
                $mensagem = 'Acesso negado. Apenas Admins ou Donos do campeonato.';
                $tipoMensagem = 'error';
            } elseif ($dadosPartida['status'] !== 'aguardando_confirmacao') {
                $mensagem = 'A partida não está aguardando confirmação.';
                $tipoMensagem = 'error';
            } else {
                // Chama o novo método da Classe Partida
                $resultado = $partidaModel->forcarConfirmacaoResultado($partidaId, $usuarioId);
                
                if ($resultado['sucesso']) {
                    // Recarrega tudo
                    $dadosPartida = $partidaModel->findById($partidaId);
                    $evidencias = $evidenciaModel->listarPorPartida($partidaId);
                    $contestacoes = $contestacaoModel->listarContestacoes(['partida_id' => $partidaId]);
                    $mensagem = $resultado['mensagem'];
                    $tipoMensagem = 'success';
                } else {
                    $mensagem = $resultado['erro'];
                    $tipoMensagem = 'error';
                }
            }
        }
        // ========================================
        // ✅ NOVO: AÇÃO 12: Abrir Ticket de Suporte
        // ========================================
        elseif ($action === 'abrir_ticket_suporte') {
            $abaParaAtivar = 'suporte';
            if (!$logado) {
                $mensagem = 'Você precisa estar logado para abrir um ticket.';
                $tipoMensagem = 'error';
            } else {
                $assunto = trim($_POST['assunto_ticket'] ?? '');
                $mensagemTicket = trim($_POST['mensagem_ticket'] ?? '');
                $prioridade = trim($_POST['prioridade_ticket'] ?? 'media');
                
                // Pega o timeId do capitão (se for capitão)
                $timeIdTicket = $isCaptainT1 ? $time1['id'] : ($isCaptainT2 ? $time2['id'] : null);
                
                if (empty($assunto) || empty($mensagemTicket)) {
                    $mensagem = 'Assunto e Mensagem são obrigatórios.';
                    $tipoMensagem = 'error';
                } else {
                    $resultado = $suporteModel->criarTicket(
                        $partidaId,
                        $campeonato['id'],
                        $usuarioId,
                        $timeIdTicket,
                        $assunto,
                        $mensagemTicket,
                        $prioridade
                    );
                    
                    if ($resultado['sucesso']) {
                        $mensagem = $resultado['mensagem'];
                        $tipoMensagem = 'success';
                        // Recarrega os tickets
                        $suporteTickets = $suporteModel->listarTicketsPorPartida($partidaId);
                    } else {
                        $mensagem = $resultado['erro'];
                        $tipoMensagem = 'error';
                    }
                }
            }
        }

    } catch (Exception $e) {
        // Garantia: qualquer erro GERAL no processamento do POST cai aqui
        $mensagem = 'Erro no processamento do POST: ' . $e->getMessage();
        $tipoMensagem = 'error';
    }
} // fim do if ($_SERVER['REQUEST_METHOD'] === 'POST' && $podeGerenciar)

$paginaTitulo = ($time1 ? $time1['tag'] : 'TBD') . ' vs ' . ($time2 ? $time2['tag'] : 'TBD');
try {
    require_once 'includes/header.php';
} catch (Exception $e) {
    die("ERRO ao incluir header: " . $e->getMessage());
}
?>

<style>
    /* CSS original mantido */
    * { margin: 0; padding: 0; box-sizing: border-box; }
    .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
    .hero {
        background: rgba(30, 41, 59, 0.8);
        border-radius: 20px;
        padding: 40px;
        margin-bottom: 30px;
        border: 1px solid rgba(139, 92, 246, 0.3);
    }
    .vs-container { display: flex; justify-content: space-between; align-items: center; gap: 30px; }
    .team { flex: 1; text-align: center; }
    .team-logo {
        width: 100px; height: 100px; margin: 0 auto 15px;
        background: rgba(139, 92, 246, 0.2); border-radius: 15px;
        display: flex; align-items: center; justify-content: center;
        font-size: 2rem; font-weight: bold; color: #8b5cf6;
        overflow: hidden;
    }
    .team-logo img { width: 100%; height: 100%; object-fit: cover; }
    .team-name { font-size: 1.5rem; font-weight: bold; margin-bottom: 5px; }
    .team-tag { color: #8b5cf6; font-size: 1.1rem; }
    .score { text-align: center; min-width: 200px; }
    .score-numbers { font-size: 4rem; font-weight: 900; line-height: 1; margin-bottom: 10px; }
    .vs-text { color: #94a3b8; font-size: 1.2rem; margin-bottom: 15px; }
    .status {
        display: inline-block; padding: 8px 20px; border-radius: 50px;
        font-weight: bold; background: rgba(59, 130, 246, 0.2);
        color: #3b82f6; border: 1px solid rgba(59, 130, 246, 0.4);
        text-transform: capitalize;
    }
    .status.status-agendada { background: rgba(59, 130, 246, 0.2); color: #3b82f6; border-color: rgba(59, 130, 246, 0.4); }
    .status.status-em_disputa { background: rgba(245, 158, 11, 0.2); color: #f59e0b; border-color: rgba(245, 158, 11, 0.4); }
    .status.status-finalizada { background: rgba(16, 185, 129, 0.2); color: #10b981; border-color: rgba(16, 185, 129, 0.4); }
    .status.status-aguardando_confirmacao { background: rgba(236, 72, 153, 0.2); color: #ec4899; border-color: rgba(236, 72, 153, 0.4); }
    .status.status-wo { background: rgba(239, 68, 68, 0.2); color: #ef4444; border-color: rgba(239, 68, 68, 0.4); }
    .status.status-cancelada { background: rgba(150, 150, 150, 0.2); color: #94A3B8; border-color: rgba(150, 150, 150, 0.4); }

    .tabs {
        display: flex; gap: 10px; margin-bottom: 30px;
        border-bottom: 2px solid rgba(139, 92, 246, 0.2);
    }
    .tab {
        padding: 15px 25px; background: none; border: none;
        color: #94a3b8; font-weight: 600; cursor: pointer;
        border-bottom: 3px solid transparent; transition: all 0.3s;
        display: inline-flex; align-items: center; gap: 8px;
    }
    .tab i { font-size: 1.1em; }
    .tab:hover { color: #8b5cf6; }
    .tab.active { color: #8b5cf6; border-bottom-color: #8b5cf6; }
    .tab-content { display: none; }
    .tab-content.active { display: block; animation: fadeIn 0.3s; }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .card {
        background: rgba(30, 41, 59, 0.8); border-radius: 12px;
        padding: 30px; margin-bottom: 20px;
        border: 1px solid rgba(139, 92, 246, 0.2);
    }
    .card h2 {
        font-size: 1.5rem; margin-bottom: 20px; color: #8b5cf6;
        border-bottom: 1px solid rgba(139, 92, 246, 0.2); padding-bottom: 10px;
        display: flex; align-items: center; gap: 10px;
    }
    .alert {
        padding: 15px 20px; border-radius: 10px; margin-bottom: 20px;
        display: flex; align-items: center; gap: 10px;
    }
    .alert-success { background: rgba(16, 185, 129, 0.2); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4); }
    .alert-error { background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4); }
    .alert-warning { background: rgba(245, 158, 11, 0.2); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.4); }
    .alert-info { background: rgba(59, 130, 246, 0.2); color: #3b82f6; border: 1px solid rgba(59, 130, 246, 0.4); }
    .form-group { margin-bottom: 20px; }
    .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #cbd5e1; }
    .form-control, select.form-control {
        width: 100%; padding: 12px 15px;
        border: 1px solid rgba(139, 92, 246, 0.3); border-radius: 8px;
        background: rgba(15, 23, 42, 0.7); color: #f1f5f9; font-size: 1rem;
    }
    textarea.form-control {
        resize: vertical;
        font-family: inherit;
    }
    input[type="file"].form-control { padding: 9px; }
    .btn {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 12px 25px; border-radius: 50px; font-weight: 700;
        border: none; cursor: pointer; transition: all 0.3s;
        background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
        color: white; text-decoration: none;
    }
    .btn:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(139, 92, 246, 0.4); }
    .btn-success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
    .btn-danger { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); }
    .evidencias-lista { list-style: none; padding: 0; }
    .evidencia-item {
        background: rgba(15, 23, 42, 0.5); padding: 15px;
        border-radius: 8px; margin-bottom: 15px;
        border: 1px solid rgba(139, 92, 246, 0.1);
    }
    .evidencia-item strong { color: #8b5cf6; display: block; margin-bottom: 5px; text-transform: capitalize; }
    .evidencia-item a { color: #60a5fa; text-decoration: none; }
    .evidencia-item a:hover { text-decoration: underline; }
    .evidencia-item small { color: #64748b; font-size: 0.85em; display: block; margin-top: 8px; }
    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px; margin-top: 20px;
    }
    .info-item { display: flex; flex-direction: column; gap: 5px; }
    .info-label { color: #94a3b8; font-size: 0.9rem; }
    .info-value { font-size: 1.1rem; font-weight: bold; }
    .back-link {
        display: inline-block; color: #8b5cf6;
        text-decoration: none; font-weight: 600; margin-bottom: 20px;
    }
    .back-link:hover { text-decoration: underline; }
    .empty-state {
        text-align: center; padding: 60px 20px; color: #64748b;
    }
    .empty-state i { font-size: 3rem; margin-bottom: 15px; opacity: 0.5; }
    
    /* NOVOS ESTILOS PARA REPORT */
    .score-input-group {
        display: flex;
        align-items: center;
        gap: 20px;
        justify-content: center;
        margin: 30px 0;
    }
    .score-input-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
    }
    .score-input-box label {
        font-size: 0.9rem;
        color: #94a3b8;
        font-weight: 600;
    }
    .score-input-box input {
        width: 80px;
        height: 80px;
        font-size: 2rem;
        font-weight: bold;
        text-align: center;
        border: 2px solid rgba(139, 92, 246, 0.3);
        border-radius: 12px;
        background: rgba(15, 23, 42, 0.7);
        color: #8b5cf6;
    }
    .score-separator {
        font-size: 2rem;
        color: #64748b;
        font-weight: bold;
    }
</style>

<div class="container">
    <?php
    // --- ✅ LÓGICA DINÂMICA PARA O LINK DE VOLTAR ---
    
    // Pega o tipo de chaveamento da variável $campeonato (já carregada no topo da página)
    $tipoChave = $campeonato['tipo_chaveamento'] ?? 'mata_mata';
    
    $urlVoltar = 'bracket.php'; // Padrão (mata_mata, dupla_eliminacao)
    $textoVoltar = 'Voltar para o Chaveamento';

    if ($tipoChave === 'grupos_mata_mata') {
        $urlVoltar = 'bracket-grupos.php';
        $textoVoltar = 'Voltar para a Chave (Grupos)';
        
    } elseif ($tipoChave === 'suico') {
        $urlVoltar = 'suico_bracket.php';
        $textoVoltar = 'Voltar para a Chave (Suíço)';
        
    } elseif ($tipoChave === 'pontos_corridos') {
        // Pontos corridos não tem "chave", então volta para a página principal do camp
        $urlVoltar = 'campeonato.php'; 
        $textoVoltar = 'Voltar para o Campeonato';
    }
    ?>

    <a href="<?php echo $urlVoltar; ?>?id=<?php echo htmlspecialchars($campeonato['id']); ?>" class="back-link">
        <i class="fas fa-arrow-left"></i> <?php echo $textoVoltar; ?>!
    </a>
    
    
    <div class="hero">
        <div class="vs-container">
            <?php
                $logo1 = isset($time1['logo']) && $time1['logo'] !== '' ? '../uploads/logos/' . rawurlencode(basename($time1['logo'])) : null;
                ?>
                <div class="team">
                <div class="team-logo">
                    <?php if ($logo1): ?>
                    <img src="<?= $logo1 ?>" alt="Logo <?= htmlspecialchars($time1['nome'] ?? 'Time 1') ?>">
                    <?php else: ?>
                    <?= strtoupper(substr($time1['tag'] ?? 'T1', 0, 2)) ?>
                    <?php endif; ?>
                </div>
                <div class="team-name"><?= htmlspecialchars($time1['nome'] ?? 'Time 1') ?></div>
                <div class="team-tag">[<?= htmlspecialchars($time1['tag'] ?? 'T1') ?>]</div>
                </div>

            
            <div class="score">
                <div class="score-numbers">
                    <?php echo $dadosPartida['rounds_time1'] ?? 0; ?> - <?php echo $dadosPartida['rounds_time2'] ?? 0; ?>
                </div>
                <div class="vs-text">VS</div>
                <span class="status status-<?php echo $dadosPartida['status']; ?>">
                    <?php echo str_replace('_', ' ', $dadosPartida['status']); ?>
                </span>
            </div>
            
           <?php
                $logo2 = isset($time2['logo']) && $time2['logo'] !== '' ? '../uploads/logos/' . rawurlencode(basename($time2['logo'])) : null;
                ?>
                <div class="team">
                <div class="team-logo">
                    <?php if ($logo2): ?>
                    <img src="<?= $logo2 ?>" alt="Logo <?= htmlspecialchars($time2['nome'] ?? 'Time 2') ?>">
                    <?php else: ?>
                    <?= strtoupper(substr($time2['tag'] ?? 'T2', 0, 2)) ?>
                    <?php endif; ?>
                </div>
                <div class="team-name"><?= htmlspecialchars($time2['nome'] ?? 'Time 2') ?></div>
                <div class="team-tag">[<?= htmlspecialchars($time2['tag'] ?? 'T2') ?>]</div>
                </div>
        </div>
    </div>
    
    <?php if ($mensagem): ?>
        <div class="alert alert-<?php echo $tipoMensagem == 'error' ? 'error' : 'success'; ?>">
            <i class="fas fa-<?php echo $tipoMensagem == 'error' ? 'exclamation-circle' : 'check-circle'; ?>"></i>
            <?php echo htmlspecialchars($mensagem); ?>
        </div>
    <?php endif; ?>
    <script>
// ✅ Função melhorada que aceita parâmetro direto (sem event)
function showTab(tabName, event) {
    // Remove classe 'active' de todas as abas e conteúdos
    document.querySelectorAll('.tab').forEach(tabButton => tabButton.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(tabContent => tabContent.classList.remove('active'));
    
    // Ativa o botão da aba clicada (se event foi passado)
    if (event && event.currentTarget) {
        event.currentTarget.classList.add('active');
    } else {
        // Se não tem event (chamada programática), busca o botão pelo onclick
        const botaoTab = document.querySelector(`.tab[onclick*="${tabName}"]`);
        if (botaoTab) {
            botaoTab.classList.add('active');
        }
    }
    
    // Ativa o conteúdo da aba
    const conteudoTab = document.getElementById(tabName);
    if (conteudoTab) {
        conteudoTab.classList.add('active');
    }
}

// ✅ NOVO: Ao carregar a página, ativa a aba correta
document.addEventListener('DOMContentLoaded', function() {
    <?php if (!empty($abaParaAtivar) && $abaParaAtivar !== 'resumo'): ?>
        // Se há uma aba específica para ativar (vinda do POST), ativa ela
        showTab('<?php echo $abaParaAtivar; ?>');
    <?php endif; ?>
});
</script>
    <?php 
// Define 'resumo' como ativa APENAS SE nenhuma outra aba foi solicitada pelo POST
$abaResumoAtiva = (empty($abaParaAtivar) || $abaParaAtivar === 'resumo'); 
?>


<!-- DEPOIS: -->
<div class="tabs">
    <button class="tab <?php echo (empty($abaParaAtivar) || $abaParaAtivar === 'resumo') ? 'active' : ''; ?>" onclick="showTab('resumo', event)">
        <i class="fas fa-info-circle"></i> Resumo
    </button>
    
    <button class="tab <?php echo ($abaParaAtivar === 'chat') ? 'active' : ''; ?>" onclick="showTab('chat', event)">
        <i class="fas fa-comments"></i> Chat
    </button>
    
    <?php if ($podeGerenciar && $dadosPartida['status'] === 'agendada'): ?>
    <button class="tab <?php echo $abaParaAtivar === 'reportar' ? 'active' : ''; ?>" onclick="showTab('reportar', event)">
        <i class="fas fa-trophy"></i> Reportar Resultado
    </button>
    <?php endif; ?>
    
    <?php if ($podeGerenciar && $dadosPartida['status'] === 'aguardando_confirmacao'): ?>
    <button class="tab <?php echo ($abaParaAtivar === 'confirmar') ? 'active' : ''; ?>" onclick="showTab('confirmar', event)">
        <i class="fas fa-check-circle"></i> Confirmar Resultado
    </button>
    <?php endif; ?>
    
    <?php if (!empty($contestacoes) || ($podeGerenciar && $dadosPartida['status'] === 'aguardando_confirmacao')): ?>
    <button class="tab <?php echo ($abaParaAtivar === 'contestacoes') ? 'active' : ''; ?>" onclick="showTab('contestacoes', event)">
        <i class="fas fa-exclamation-triangle"></i> Contestações (<?php echo count($contestacoes); ?>)
    </button>
    <?php endif; ?>
    
    <?php if ($logado): ?>
    <button class="tab <?php echo ($abaParaAtivar === 'suporte') ? 'active' : ''; ?>" onclick="showTab('suporte', event)">
        <i class="fas fa-life-ring"></i> Suporte (<?php echo count($suporteTickets); ?>)
    </button>
    <?php endif; ?>
    
    <button class="tab <?php echo $abaParaAtivar === 'evidencias' ? 'active' : ''; ?>" onclick="showTab('evidencias', event)">
        <i class="fas fa-camera"></i> Reportar Problema 
    </button>
</div>
    
    <!-- ABA RESUMO (mantida original) -->
    <div class="tab-content <?php echo (empty($abaParaAtivar) || $abaParaAtivar === 'resumo') ? 'active' : ''; ?>" id="resumo">
        <div class="card">
            <h2><i class="fas fa-info-circle"></i> Informações da Partida</h2>
            
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Campeonato</span>
                    <span class="info-value"><?php echo htmlspecialchars($campeonato ? $campeonato['nome'] : 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Formato</span>
                    <span class="info-value"><?php echo strtoupper($dadosPartida['formato'] ?? 'MD3'); ?></span>
                </div>
                <?php if ($dadosPartida['data_hora_agendada']): ?>
                <div class="info-item">
                    <span class="info-label">Data Agendada</span>
                    <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($dadosPartida['data_hora_agendada'])); ?></span>
                </div>
                <?php endif; ?>
                </div>
        </div>
    </div>
    
    <!-- ABA EVIDÊNCIAS (mantida original) -->
    <div class="tab-content <?php echo ($abaParaAtivar === 'evidencias') ? 'active' : ''; ?>" id="evidencias">
        <div class="card">
            <h2><i class="fas fa-camera"></i> Evidências da Partida</h2>
            
            <?php if ($podeGerenciar): ?>
                <form method="POST" enctype="multipart/form-data" style="margin-bottom: 30px; padding-bottom: 30px; border-bottom: 1px solid rgba(139, 92, 246, 0.2);">
                    <input type="hidden" name="action" value="upload_evidencia">
                    
                    <div class="form-group">
                        <label for="tipo">Tipo de Evidência</label>
                        <select name="tipo" id="tipo" class="form-control" required>
                            <option value="screenshot">Screenshot</option>
                            <option value="video">Link Vídeo (Youtube, etc)</option>
                            <option value="replay">Arquivo Replay</option>
                            <option value="outro">Outro</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="arquivo_evidencia">Arquivo ou Link *</label>
                        <input type="file" name="arquivo_evidencia" id="arquivo_evidencia" class="form-control">
                        <small style="color: #94a3b8; font-size: 0.8em;">Se for link de vídeo, cole na descrição e envie qualquer imagem pequena aqui.</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Descrição / Link</label>
                        <input type="text" name="descricao" id="descricao" class="form-control" placeholder="Ex: Print do resultado final OU Link do vídeo">
                    </div>
                    
                    <button type="submit" class="btn">
                        <i class="fas fa-upload"></i> Enviar Evidência
                    </button>
                </form>
            <?php endif; ?>
            
            <?php if (!empty($evidencias)): ?>
                <ul class="evidencias-lista">
                    <?php foreach ($evidencias as $ev): ?>
                    <li class="evidencia-item">
                        <strong><?php echo htmlspecialchars($ev['tipo']); ?></strong>
                        <a href="<?php echo htmlspecialchars($ev['url']); ?>" target="_blank">
                            <i class="fas fa-external-link-alt"></i> Ver Evidência
                        </a>
                        <?php if ($ev['descricao']): ?>
                            <p style="margin: 5px 0; color: #cbd5e1;"><?php echo htmlspecialchars($ev['descricao']); ?></p>
                        <?php endif; ?>
                        <small>
                            Por: <?php echo htmlspecialchars($ev['enviado_por_nome']); ?> 
                            em <?php echo date('d/m/Y H:i', strtotime($ev['data_envio'])); ?>
                        </small>
                    </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-images"></i>
                    <p>Nenhuma evidência enviada para esta partida ainda.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>


<?php if ($podeGerenciar && $dadosPartida['status'] === 'agendada'): ?>
<div class="tab-content <?php echo ($abaParaAtivar === 'reportar') ? 'active' : ''; ?>" id="reportar">
    <div class="card">
        <h2><i class="fas fa-trophy"></i> Reportar Resultado da Partida</h2>
        
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <div>
                <strong>Como funciona (2 etapas):</strong><br>
                1️⃣ Envie o PRINT do round<br>
                2️⃣ Informe o VENCEDOR e o PLACAR (gols)<br>
                3️⃣ Após todos os rounds, finalize para o outro time confirmar
            </div>
        </div>
        
        <?php
        // Busca rounds já reportados
        $rounds = $partidaModel->listarRounds($partidaId);
        $totalRounds = 0;
        $roundsTime1 = 0;
        $roundsTime2 = 0;
        $totalGolsTime1 = 0;
        $totalGolsTime2 = 0;

        foreach ($rounds as $round) {
            $totalRounds++; // <-- $totalRounds agora é o total de rounds JOGADOS
            if ($round['vencedor_id'] == $dadosPartida['time1_id']) {
                $roundsTime1++;
            } elseif ($round['vencedor_id'] == $dadosPartida['time2_id']) {
                $roundsTime2++;
            }
            
            $totalGolsTime1 += $round['gols_time1'] ?? 0;
            $totalGolsTime2 += $round['gols_time2'] ?? 0;
        }

        // ✅ CORREÇÃO: Detectar formato MD1 (pontos corridos)
        $formato = strtolower($dadosPartida['formato'] ?? 'md3');

        if ($formato === 'md1') {
            // MD1: Apenas 1 round (partida única)
            $maxRounds = 1;
            $roundsParaVencer = 1; // Quem vencer o único round, vence a partida
        } elseif ($formato === 'md5') {
            $maxRounds = 5;
            $roundsParaVencer = 3;
        } elseif ($formato === 'md7') {
            $maxRounds = 7;
            $roundsParaVencer = 4;
        } else {
            // MD3 (padrão)
            $maxRounds = 3;
            $roundsParaVencer = 2;
        }

        // ✅ CORREÇÃO PRINCIPAL AQUI:
        // Um jogo termina se (A) alguém ganhou rounds suficientes OU (B) é MD1 e 1 round já foi jogado (vitória, derrota OU empate)
        $alguemGanhou = $roundsTime1 >= $roundsParaVencer || $roundsTime2 >= $roundsParaVencer;
        $md1Concluido = ($formato === 'md1' && $totalRounds >= 1);
        $temVencedor = $alguemGanhou || $md1Concluido;
        ?>
        
        <div style="margin: 30px 0; padding: 20px; background: rgba(15, 23, 42, 0.5); border-radius: 12px;">
            <h3 style="color: #8b5cf6; margin-bottom: 15px; text-align: center;">Placar Geral</h3>
            <div class="score-input-group">
                <div class="score-input-box">
                    <label><?php echo htmlspecialchars($time1['tag']); ?></label>
                    <div style="width: 100px; height: 100px; font-size: 2.5rem; font-weight: bold; text-align: center; 
                                border: 2px solid rgba(139, 92, 246, 0.3); border-radius: 12px; 
                                background: rgba(15, 23, 42, 0.7); color: #8b5cf6; 
                                display: flex; flex-direction: column; align-items: center; justify-content: center;">
                        <div style="font-size: 0.5em; color: #94a3b8;">Rounds</div>
                        <div><?php echo $roundsTime1; ?></div>
                        <div style="font-size: 0.4em; color: #64748b;"><?php echo $totalGolsTime1; ?> gols</div>
                    </div>
                </div>
                
                <div class="score-separator">X</div>
                
                <div class="score-input-box">
                    <label><?php echo htmlspecialchars($time2['tag']); ?></label>
                    <div style="width: 100px; height: 100px; font-size: 2.5rem; font-weight: bold; text-align: center; 
                                border: 2px solid rgba(139, 92, 246, 0.3); border-radius: 12px; 
                                background: rgba(15, 23, 42, 0.7); color: #8b5cf6; 
                                display: flex; flex-direction: column; align-items: center; justify-content: center;">
                        <div style="font-size: 0.5em; color: #94a3b8;">Rounds</div>
                        <div><?php echo $roundsTime2; ?></div>
                        <div style="font-size: 0.4em; color: #64748b;"><?php echo $totalGolsTime2; ?> gols</div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if (!empty($rounds)): ?>
        <div style="margin: 30px 0;">
            <h3 style="color: #8b5cf6; margin-bottom: 15px;">Rounds Reportados:</h3>
            <?php foreach ($rounds as $round): ?>
            <div style="background: rgba(15, 23, 42, 0.5); padding: 15px; border-radius: 8px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <strong style="color: #cbd5e1;">Round <?php echo $round['numero_round']; ?>:</strong>
                    <span style="color: #8b5cf6; margin-left: 10px;">
                        <?php 
                        if ($round['vencedor_id'] == $dadosPartida['time1_id']) {
                            echo htmlspecialchars($time1['tag']) . ' venceu';
                        } elseif ($round['vencedor_id'] == $dadosPartida['time2_id']) {
                            echo htmlspecialchars($time2['tag']) . ' venceu';
                        } elseif ($round['vencedor_id'] === null) { // <-- Reconhece o empate
                            echo '🤝 Empate';
                        } else {
                            echo 'Aguardando resultado';
                        }
                        ?>
                    </span>
                    <span style="color: #94a3b8; margin-left: 15px; font-size: 0.9em;">
                        Placar: <?php echo ($round['gols_time1'] ?? 0); ?> x <?php echo ($round['gols_time2'] ?? 0); ?>
                    </span>
                </div>
                <span style="color: #10b981;">
                    <i class="fas fa-check-circle"></i> Reportado
                </span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <?php if (!$temVencedor): // <-- Esta lógica agora está correta ?>
        <div style="border-top: 1px solid rgba(139, 92, 246, 0.2); padding-top: 30px; margin-top: 30px;">
            <?php 
            // ✅ Busca o round pendente APENAS para ESTA partida
            $reportPendente = $_SESSION['report_pendente'][$partidaId] ?? null;
            $roundPendente = $reportPendente ? $reportPendente['round'] : null;

            $proximoRound = $totalRounds + 1;

            // ✅ Detecta se a partida é MD1 de Pontos Corridos
            $tipoChave = $campeonato['tipo_chaveamento'] ?? '';
            $formatoAtual = strtolower($dadosPartida['formato'] ?? 'md3');
            // A sua lógica de permitir empate está correta
            $permiteEmpate = ($formatoAtual === 'md1' && $tipoChave === 'pontos_corridos');
            ?>

            <?php if ($roundPendente === $proximoRound): ?>
                <h3 style="color: #10b981; margin-bottom: 20px;">
                    <i class="fas fa-check-circle"></i> Print enviado! Agora informe o resultado do Round <?php echo $proximoRound; ?>
                </h3>
                
                <form method="POST">
                    <input type="hidden" name="action" value="reportar_round">
                    <input type="hidden" name="etapa" value="2">
                    <input type="hidden" name="numero_round" value="<?php echo $proximoRound; ?>">
                    
                    <div class="form-group">
                        <label>Vencedor do Round *</label>
                        <select name="vencedor_id" class="form-control" required>
                            <option value="">
                                <?php echo $permiteEmpate ? 'Selecione o vencedor ou empate...' : 'Selecione o vencedor...'; ?>
                            </option>
                            <option value="<?php echo $dadosPartida['time1_id']; ?>">
                                <?php echo htmlspecialchars($time1['nome']); ?> [<?php echo htmlspecialchars($time1['tag']); ?>]
                            </option>
                            <option value="<?php echo $dadosPartida['time2_id']; ?>">
                                <?php echo htmlspecialchars($time2['nome']); ?> [<?php echo htmlspecialchars($time2['tag']); ?>]
                            </option>

                            <?php if ($permiteEmpate): ?>
                                <option value="0">🤝 Empate</option>
                            <?php endif; ?>
                        </select>
                        <?php if ($permiteEmpate): ?>
                            <small style="color:#94a3b8;">Para empate, selecione “Empate” e informe o placar (ex.: 1 x 1).</small>
                        <?php endif; ?>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Gols <?php echo htmlspecialchars($time1['tag']); ?> *</label>
                            <input type="number" 
                                   name="gols_time1" 
                                   class="form-control"
                                   min="0"
                                   max="50"
                                   required
                                   placeholder="0">
                        </div>
                        
                        <div class="form-group">
                            <label>Gols <?php echo htmlspecialchars($time2['tag']); ?> *</label>
                            <input type="number" 
                                   name="gols_time2" 
                                   class="form-control"
                                   min="0"
                                   max="50"
                                   required
                                   placeholder="0">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="observacoes_round">Observações (Opcional)</label>
                        <input type="text" 
                               name="observacoes_round" 
                               id="observacoes_round" 
                               class="form-control"
                               placeholder="Ex: Virada incrível no segundo tempo">
                    </div>
                    
                    <div style="text-align: center;">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Salvar Resultado do Round <?php echo $proximoRound; ?>
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <h3 style="color: #8b5cf6; margin-bottom: 20px;">
                            <i class="fas fa-plus-circle"></i> Reportar Round <?php echo $proximoRound; ?>
                        </h3>
                        
                        <form method="POST" enctype="multipart/form-data" id="formReportarEtapa1">
                            <input type="hidden" name="action" value="reportar_round">
                            <input type="hidden" name="etapa" value="1">
                            <input type="hidden" name="numero_round" value="<?php echo $proximoRound; ?>">
                            
                            <div class="form-group">
                                <label for="print_round">
    1️⃣ Envie o Print do 
    <?php echo ($formato === 'md1') ? 'Resultado Final' : "Round {$proximoRound}"; ?> 
    (OBRIGATÓRIO) *
</label>
                                <input type="file" 
                                       name="print_round" 
                                       id="print_round" 
                                       class="form-control"
                                       accept="image/jpeg,image/png,image/gif"
                                       required>
                                <small style="color: #94a3b8; font-size: 0.8em;">
                                    📸 Tire um print mostrando o resultado final do round (placar, estatísticas, etc.)
                                </small>
                            </div>
                            
                            <div style="text-align: center;">
                                <button type="submit" class="btn" id="btnEnviarPrint">
                                    <i class="fas fa-upload"></i> Enviar Print (Etapa 1/2)
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
        </div>
        <?php else: // <-- Este else agora será ativado corretamente após um empate MD1 ?>
        <div class="alert alert-success" style="margin-top: 30px;">
            <i class="fas fa-trophy"></i>
            <div>
                <strong>Partida Concluída!</strong><br>
                <?php if ($roundsTime1 > $roundsTime2): ?>
                    Vencedor: <?php echo htmlspecialchars($time1['nome']); ?>
                <?php elseif ($roundsTime2 > $roundsTime1): ?>
                    Vencedor: <?php echo htmlspecialchars($time2['nome']); ?>
                <?php else: ?>
                    Resultado: 🤝 Empate
                <?php endif; ?>
                <br>
                Placar Final: <?php echo $roundsTime1; ?> x <?php echo $roundsTime2; ?> (<?php echo $totalGolsTime1; ?>-<?php echo $totalGolsTime2; ?> em gols)<br>
                Agora finalize a partida para que o outro time possa confirmar o resultado.
            </div>
        </div>
        
        <form method="POST" style="text-align: center; margin-top: 20px;">
            <input type="hidden" name="action" value="finalizar_report">
            <button type="submit" class="btn btn-success">
                <i class="fas fa-flag-checkered"></i> Finalizar e Enviar para Confirmação
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

    <!-- NOVA ABA: CONFIRMAR RESULTADO -->
    <?php if ($podeGerenciar && $dadosPartida['status'] === 'aguardando_confirmacao'): ?>
    <div class="tab-content <?php echo ($abaParaAtivar === 'confirmar') ? 'active' : ''; ?>" id="confirmar">

        <div class="card">
            <h2><i class="fas fa-check-circle"></i> Confirmar Resultado da Partida</h2>
            
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Resultado Reportado:</strong><br>
                    O resultado abaixo foi reportado. Confira se está correto antes de confirmar!
                </div>
            </div>
            
            <!-- Mostra o placar reportado -->
            <div class="score-input-group" style="margin: 30px 0;">
                <div class="score-input-box">
                    <label><?php echo htmlspecialchars($time1['tag']); ?></label>
                    <div style="width: 80px; height: 80px; font-size: 2rem; font-weight: bold; text-align: center; 
                                border: 2px solid rgba(139, 92, 246, 0.3); border-radius: 12px; 
                                background: rgba(15, 23, 42, 0.7); color: #8b5cf6; 
                                display: flex; align-items: center; justify-content: center;">
                        <?php echo $dadosPartida['rounds_time1']; ?>
                    </div>
                </div>
                
                <div class="score-separator">X</div>
                
                <div class="score-input-box">
                    <label><?php echo htmlspecialchars($time2['tag']); ?></label>
                    <div style="width: 80px; height: 80px; font-size: 2rem; font-weight: bold; text-align: center; 
                                border: 2px solid rgba(139, 92, 246, 0.3); border-radius: 12px; 
                                background: rgba(15, 23, 42, 0.7); color: #8b5cf6; 
                                display: flex; align-items: center; justify-content: center;">
                        <?php echo $dadosPartida['rounds_time2']; ?>
                    </div>
                </div>
            </div>
            
            <!-- Status de confirmação -->
            <div style="margin: 30px 0; padding: 20px; background: rgba(15, 23, 42, 0.5); border-radius: 10px;">
                <h3 style="color: #8b5cf6; margin-bottom: 15px; font-size: 1.1rem;">Status de Confirmação:</h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <strong style="color: #cbd5e1;"><?php echo htmlspecialchars($time1['nome']); ?>:</strong>
                        <?php if ($dadosPartida['time1_confirmou']): ?>
                            <span style="color: #10b981;">
                                <i class="fas fa-check-circle"></i> Confirmado
                            </span>
                            <?php if ($dadosPartida['data_confirmacao_time1']): ?>
                                <br><small style="color: #64748b;">
                                    <?php echo date('d/m/Y H:i', strtotime($dadosPartida['data_confirmacao_time1'])); ?>
                                </small>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color: #f59e0b;">
                                <i class="fas fa-clock"></i> Aguardando
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <strong style="color: #cbd5e1;"><?php echo htmlspecialchars($time2['nome']); ?>:</strong>
                        <?php if ($dadosPartida['time2_confirmou']): ?>
                            <span style="color: #10b981;">
                                <i class="fas fa-check-circle"></i> Confirmado
                            </span>
                            <?php if ($dadosPartida['data_confirmacao_time2']): ?>
                                <br><small style="color: #64748b;">
                                    <?php echo date('d/m/Y H:i', strtotime($dadosPartida['data_confirmacao_time2'])); ?>
                                </small>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color: #f59e0b;">
                                <i class="fas fa-clock"></i> Aguardando
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <?php
            // Verifica qual time o usuário pode confirmar
            $podeConfirmarTime1 = $isCaptainT1 && !$dadosPartida['time1_confirmou'];
            $podeConfirmarTime2 = $isCaptainT2 && !$dadosPartida['time2_confirmou'];
            $jaConfirmou = ($isCaptainT1 && $dadosPartida['time1_confirmou']) || 
                           ($isCaptainT2 && $dadosPartida['time2_confirmou']);
            ?>
            
            <?php if ($podeConfirmarTime1 || $podeConfirmarTime2): ?>
                <form method="POST" style="margin-top: 30px;">
                    <input type="hidden" name="action" value="confirmar_resultado">
                    
                    <div style="text-align: center;">
                        <p style="margin-bottom: 20px; color: #cbd5e1;">
                            Ao confirmar, você declara que o resultado acima está correto.
                        </p>
                        
                        <button type="submit" class="btn btn-success" style="margin-right: 10px;">
                            <i class="fas fa-check"></i> Confirmar Resultado
                        </button>
                        
                        <button type="button" class="btn btn-danger" onclick="mostrarFormContestar(); return false;">
                            <i class="fas fa-exclamation-triangle"></i> Contestar Resultado
                        </button>
                    </div>
                </form>
                
                <!-- Form de contestação (oculto por padrão) -->
                <div id="formContestacaoDiv" style="display: none; margin-top: 30px; padding: 20px; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 10px;">
                    <h3 style="color: #ef4444; margin-bottom: 15px;">
                        <i class="fas fa-exclamation-triangle"></i> Contestar Resultado
                    </h3>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="abrir_contestacao">
                        
                        <div class="form-group">
                            <label for="motivo_contestacao">Motivo da Contestação *</label>
                            <textarea name="motivo_contestacao" 
                                      id="motivo_contestacao" 
                                      class="form-control" 
                                      rows="4" 
                                      required
                                      placeholder="Descreva detalhadamente o motivo da contestação..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="evidencias_adicionais">Links de Evidências (Opcional)</label>
                            <textarea name="evidencias_adicionais" 
                                      id="evidencias_adicionais" 
                                      class="form-control" 
                                      rows="2"
                                      placeholder="Cole links de vídeos, prints, etc."></textarea>
                        </div>
                        
                        <div style="text-align: center;">
                            <button type="submit" class="btn btn-danger" style="margin-right: 10px;">
                                <i class="fas fa-paper-plane"></i> Enviar Contestação
                            </button>
                            <button type="button" class="btn" onclick="esconderFormContestar()">
                                <i class="fas fa-times"></i> Cancelar
                            </button>
                        </div>
                    </form>
                </div>
                
            <?php elseif ($jaConfirmou): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    Você já confirmou o resultado. Aguardando o outro time confirmar.
                </div>
            <?php endif; ?>
            <?php 
            // Mostra se for admin/dono, se a partida estiver aguardando,
            // e se NÃO estiver finalizada (ambos confirmaram)
            $ambosConfirmaram = $dadosPartida['time1_confirmou'] && $dadosPartida['time2_confirmou'];
            ?>
            <?php if ($podeForcarResultado && $dadosPartida['status'] === 'aguardando_confirmacao' && !$ambosConfirmaram): ?>
            <div style="margin-top: 40px; padding: 20px; border: 2px solid rgba(245, 158, 11, 0.5); background: rgba(245, 158, 11, 0.1); border-radius: 10px;">
                <h3 style="color: #f59e0b; margin-bottom: 15px;">
                    <i class="fas fa-gavel"></i> Painel de Admin/Dono
                </h3>
                <p style="color: #cbd5e1; margin-bottom: 20px;">
                    O time adversário não confirmou? Force o resultado reportado como final.
                </p>
                <form method="POST" onsubmit="return confirm('Tem certeza que deseja FORÇAR este resultado?\n\nEsta ação é final e irá finalizar a partida como se o outro time tivesse confirmado.');">
                    <input type="hidden" name="action" value="forcar_resultado">
                    <button type="submit" class="btn" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                        <i class="fas fa-check-double"></i> Forçar Confirmação e Finalizar
                    </button>
                </form>
            </div>
            <?php endif; ?>
            </div> </div> <?php endif; ?>

    
    <!-- ========================================
     PAINEL DE EDIÇÃO DE ROUNDS (ADMIN/ORG/DONO)
     ======================================== -->
<?php 
$ehDonoDoChampionship = $logado && isset($campeonato['criador_id']) && $usuarioId == $campeonato['criador_id'];
$podeEditar = $usuario->ehAdmin() || $usuario->ehOrganizador() || $ehDonoDoChampionship;
?>

<?php if ($podeEditar && !empty($rounds)): ?>
<div style="margin-top: 50px; padding-top: 30px; border-top: 2px solid rgba(245, 158, 11, 0.3);">
    <h3 style="color: #f59e0b; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-edit"></i> Painel de Edição de Rounds
        <span style="font-size: 0.7em; color: #94a3b8;">(Admin/Organizador/Dono)</span>
    </h3>
    
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        <div>
            <strong>Atenção:</strong> Use esta função apenas para corrigir erros de digitação.
            Alterações aqui afetam o placar geral e as estatísticas da partida.
        </div>
    </div>
    
    <?php foreach ($rounds as $round): ?>
    <div style="background: rgba(15, 23, 42, 0.7); padding: 20px; border-radius: 10px; margin-bottom: 15px; border: 1px solid rgba(245, 158, 11, 0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
            <h4 style="color: #f59e0b; margin: 0;">
                <i class="fas fa-hashtag"></i> Round <?php echo $round['numero_round']; ?>
            </h4>
            
            <!-- Botão Deletar Round -->
            <form method="POST" style="margin: 0;" onsubmit="return confirm('⚠️ Tem certeza que deseja DELETAR o Round <?php echo $round['numero_round']; ?>?\n\nIsso irá apagar:\n- O resultado do round\n- Todas as estatísticas do round\n- Esta ação é IRREVERSÍVEL!');">
                <input type="hidden" name="action" value="deletar_round">
                <input type="hidden" name="round_id" value="<?php echo $round['id']; ?>">
                <button type="submit" class="btn btn-danger" style="padding: 8px 15px; font-size: 0.9em;">
                    <i class="fas fa-trash"></i> Deletar Round
                </button>
            </form>
        </div>
        
        <!-- Informações atuais -->
        <div style="background: rgba(0, 0, 0, 0.3); padding: 15px; border-radius: 8px; margin-bottom: 15px;">
            <strong style="color: #cbd5e1;">Atual:</strong><br>
            <span style="color: #8b5cf6;">Vencedor: 
                <?php 
                if ($round['vencedor_id'] == $dadosPartida['time1_id']) {
                    echo htmlspecialchars($time1['tag']);
                } else {
                    echo htmlspecialchars($time2['tag']);
                }
                ?>
            </span> | 
            <span style="color: #94a3b8;">Placar: <?php echo $round['gols_time1']; ?> x <?php echo $round['gols_time2']; ?></span>
        </div>
        
        <!-- Formulário de Edição -->
        <form method="POST" style="display: grid; grid-template-columns: 2fr 1fr 1fr 2fr; gap: 10px; align-items: end;">
            <input type="hidden" name="action" value="editar_round">
            <input type="hidden" name="round_id" value="<?php echo $round['id']; ?>">
            
            <div class="form-group" style="margin: 0;">
                <label style="font-size: 0.9em;">Novo Vencedor</label>
                <select name="novo_vencedor_id" class="form-control" required>
                    <option value="<?php echo $dadosPartida['time1_id']; ?>" <?php echo $round['vencedor_id'] == $dadosPartida['time1_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($time1['tag']); ?>
                    </option>
                    <option value="<?php echo $dadosPartida['time2_id']; ?>" <?php echo $round['vencedor_id'] == $dadosPartida['time2_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($time2['tag']); ?>
                    </option>
                </select>
            </div>
            
            <div class="form-group" style="margin: 0;">
                <label style="font-size: 0.9em;">Gols <?php echo htmlspecialchars($time1['tag']); ?></label>
                <input type="number" 
                       name="novos_gols_time1" 
                       class="form-control"
                       value="<?php echo $round['gols_time1']; ?>"
                       min="0"
                       max="50"
                       required>
            </div>
            
            <div class="form-group" style="margin: 0;">
                <label style="font-size: 0.9em;">Gols <?php echo htmlspecialchars($time2['tag']); ?></label>
                <input type="number" 
                       name="novos_gols_time2" 
                       class="form-control"
                       value="<?php echo $round['gols_time2']; ?>"
                       min="0"
                       max="50"
                       required>
            </div>
            
            <button type="submit" class="btn" style="padding: 10px 20px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                <i class="fas fa-save"></i> Salvar Alterações
            </button>
        </form>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

    <!-- NOVA ABA: CONTESTAÇÕES -->
    <?php if (!empty($contestacoes) || ($podeGerenciar && $dadosPartida['status'] === 'aguardando_confirmacao')): ?>
    <div class="tab-content <?php echo ($abaParaAtivar === 'contestacoes') ? 'active' : ''; ?>" id="contestacoes">
        <div class="card">
            <h2><i class="fas fa-exclamation-triangle"></i> Contestações da Partida</h2>
            
            <?php if (!empty($contestacoes)): ?>
                <?php foreach ($contestacoes as $contestacao): ?>
                <div style="background: rgba(15, 23, 42, 0.5); padding: 20px; border-radius: 10px; margin-bottom: 20px; border-left: 4px solid <?php 
                    echo $contestacao['status'] === 'aceita' ? '#10b981' : 
                        ($contestacao['status'] === 'rejeitada' ? '#ef4444' : 
                        ($contestacao['status'] === 'em_analise' ? '#f59e0b' : '#3b82f6')); 
                ?>;">
                    
                    <!-- Header da contestação -->
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                        <div>
                            <h3 style="color: #8b5cf6; margin-bottom: 5px;">
                                Contestação #<?php echo $contestacao['id']; ?>
                            </h3>
                            <small style="color: #64748b;">
                                por <strong><?php echo htmlspecialchars($contestacao['time_contestador_nome']); ?></strong>
                                em <?php echo date('d/m/Y H:i', strtotime($contestacao['data_contestacao'])); ?>
                            </small>
                        </div>
                        <span class="status" style="<?php 
                            echo $contestacao['status'] === 'aceita' ? 'background: rgba(16, 185, 129, 0.2); color: #10b981; border-color: rgba(16, 185, 129, 0.4);' : 
                                ($contestacao['status'] === 'rejeitada' ? 'background: rgba(239, 68, 68, 0.2); color: #ef4444; border-color: rgba(239, 68, 68, 0.4);' : 
                                ($contestacao['status'] === 'em_analise' ? 'background: rgba(245, 158, 11, 0.2); color: #f59e0b; border-color: rgba(245, 158, 11, 0.4);' : 
                                'background: rgba(59, 130, 246, 0.2); color: #3b82f6; border-color: rgba(59, 130, 246, 0.4);')); 
                        ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $contestacao['status'])); ?>
                        </span>
                    </div>
                    
                    <!-- Motivo -->
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #cbd5e1;">Motivo:</strong>
                        <p style="color: #94a3b8; margin-top: 5px; white-space: pre-wrap;"><?php echo htmlspecialchars($contestacao['motivo']); ?></p>
                    </div>
                    
                    <!-- Evidências adicionais -->
                    <?php if ($contestacao['evidencias_adicionais']): ?>
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #cbd5e1;">Evidências Adicionais:</strong>
                        <p style="color: #94a3b8; margin-top: 5px; white-space: pre-wrap;"><?php echo htmlspecialchars($contestacao['evidencias_adicionais']); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Resposta do organizador -->
                    <?php if ($contestacao['resposta_organizador']): ?>
                    <div style="background: rgba(139, 92, 246, 0.1); padding: 15px; border-radius: 8px; margin-top: 15px;">
                        <strong style="color: #8b5cf6;">Resposta da Organização:</strong>
                        <p style="color: #cbd5e1; margin-top: 5px; white-space: pre-wrap;"><?php echo htmlspecialchars($contestacao['resposta_organizador']); ?></p>
                        <small style="color: #64748b;">
                            Analisado por: <?php echo htmlspecialchars($contestacao['analisador_nome'] ?? 'Organização'); ?>
                            em <?php echo date('d/m/Y H:i', strtotime($contestacao['data_analise'])); ?>
                        </small>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Formulário de análise (apenas para admin/org) -->
                    <?php if (($usuario->ehAdmin() || $usuario->ehOrganizador()) && $contestacao['status'] === 'aberta'): ?>
                    <div style="background: rgba(59, 130, 246, 0.1); padding: 15px; border-radius: 8px; margin-top: 15px;">
                        <h4 style="color: #3b82f6; margin-bottom: 10px;">
                            <i class="fas fa-gavel"></i> Analisar Contestação
                        </h4>
                        
                        <form method="POST">
                            <input type="hidden" name="action" value="analisar_contestacao">
                            <input type="hidden" name="contestacao_id" value="<?php echo $contestacao['id']; ?>">
                            
                            <div class="form-group">
                                <label for="resposta_organizador_<?php echo $contestacao['id']; ?>">Resposta da Organização *</label>
                                <textarea name="resposta_organizador" 
                                          id="resposta_organizador_<?php echo $contestacao['id']; ?>"
                                          class="form-control" 
                                          rows="3" 
                                          required
                                          placeholder="Explique a decisão da organização..."></textarea>
                            </div>
                            
                            <div style="text-align: center;">
                                <button type="submit" name="aceitar" class="btn btn-success" style="margin-right: 10px;">
                                    <i class="fas fa-check"></i> Aceitar Contestação
                                </button>
                                <button type="submit" class="btn btn-danger">
                                    <i class="fas fa-times"></i> Rejeitar Contestação
                                </button>
                            </div>
                        </form>
                    </div>
                    <?php endif; ?>
                    
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-balance-scale"></i>
                    <p>Nenhuma contestação registrada para esta partida.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
<div class="tab-content <?php echo ($abaParaAtivar === 'chat') ? 'active' : ''; ?>" id="chat">
  <div class="card">
    <div class="chat-container">
      <div class="chat-header">
        <i class="fas fa-comments"></i>
        Chat da Partida
      </div>

      <div id="chatMensagens" class="chat-mensagens"></div>

      <div class="chat-input">
        <input type="text" id="chatMensagemInput" placeholder="Digite sua mensagem..." />
        <button id="enviarMensagemBtn">Enviar</button>
      </div>
    </div>
  </div>
</div>
<?php if ($logado): ?>
    <div class="tab-content <?php echo ($abaParaAtivar === 'suporte') ? 'active' : ''; ?>" id="suporte">
        <div class="card">
            <h2><i class="fas fa-life-ring"></i> Suporte da Partida</h2>
            
            <div class="alert alert-info" style="margin-bottom: 30px;">
                <i class="fas fa-info-circle"></i>
                <div>
                    <strong>Precisa de ajuda?</strong><br>
                    Use este canal para problemas urgentes (ex: oponente não apareceu, resultado não confirmado, bugs).
                    Nossa staff será notificada.
                </div>
            </div>

            <form method="POST" style="margin-bottom: 40px; padding-bottom: 30px; border-bottom: 1px solid rgba(139, 92, 246, 0.2);">
                <input type="hidden" name="action" value="abrir_ticket_suporte">
                
                <div class="form-group">
                    <label for="assunto_ticket">Assunto *</label>
                    <select name="assunto_ticket" id="assunto_ticket" class="form-control" required>
                        <option value="">Selecione o motivo...</option>
                        <option value="Oponente Ausente (W.O.)">Oponente Ausente (W.O.)</option>
                        <option value="Resultado não foi confirmado">Resultado não foi confirmado</option>
                        <option value="Contestação de resultado">Contestação de resultado</option>
                        <option value="Dúvida sobre regras">Dúvida sobre regras</option>
                        <option value="Reportar má conduta (Toxic)">Reportar má conduta (Toxic)</option>
                        <option value="Problema técnico / Bug">Problema técnico / Bug</option>
                        <option value="Outro">Outro</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="mensagem_ticket">Mensagem *</label>
                    <textarea name="mensagem_ticket" 
                              id="mensagem_ticket" 
                              class="form-control" 
                              rows="4" 
                              required
                              placeholder="Descreva seu problema com o máximo de detalhes. Se for W.O., aguarde 15min e anexe prints nas 'Evidências'."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="prioridade_ticket">Prioridade</label>
                    <select name="prioridade_ticket" id="prioridade_ticket" class="form-control">
                        <option value="media">Média (Padrão)</option>
                        <option value="baixa">Baixa (Dúvida geral)</option>
                        <option value="alta">Alta (Problema urgente/jogo travado)</option>
                    </select>
                </div>
                
                <button type="submit" class="btn">
                    <i class="fas fa-paper-plane"></i> Enviar Ticket de Suporte
                </button>
            </form>
            
            <h3>Histórico de Tickets</h3>
            <?php if (!empty($suporteTickets)): ?>
                <?php foreach ($suporteTickets as $ticket): ?>
                <div style="background: rgba(15, 23, 42, 0.5); padding: 20px; border-radius: 10px; margin-bottom: 15px; border-left: 4px solid <?php 
                    echo $ticket['status'] === 'resolvido' ? '#10b981' : 
                        ($ticket['status'] === 'aberto' ? '#f59e0b' : '#3b82f6'); 
                ?>;">
                    
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                        <div>
                            <h4 style="color: #8b5cf6; margin-bottom: 5px;">
                                <?php echo htmlspecialchars($ticket['assunto']); ?>
                            </h4>
                            <small style="color: #64748b;">
                                por <strong><?php echo htmlspecialchars($ticket['usuario_nome']); ?></strong>
                                em <?php echo date('d/m/Y H:i', strtotime($ticket['data_criacao'])); ?>
                            </small>
                        </div>
                        <span class="status" style="font-size: 0.9em; <?php 
                            echo $ticket['status'] === 'resolvido' ? 'background: rgba(16, 185, 129, 0.2); color: #10b981; border-color: rgba(16, 185, 129, 0.4);' : 
                                ($ticket['status'] === 'aberto' ? 'background: rgba(245, 158, 11, 0.2); color: #f59e0b; border-color: rgba(245, 158, 11, 0.4);' : 
                                'background: rgba(59, 130, 246, 0.2); color: #3b82f6; border-color: rgba(59, 130, 246, 0.4);'); 
                        ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                        </span>
                    </div>
                    
                    <p style="color: #cbd5e1; white-space: pre-wrap; margin-bottom: 15px;"><?php echo htmlspecialchars($ticket['mensagem']); ?></p>
                    
                    <?php if ($ticket['resposta_admin']): ?>
                    <div style="background: rgba(139, 92, 246, 0.1); padding: 15px; border-radius: 8px; margin-top: 15px;">
                        <strong style="color: #8b5cf6;">Resposta da Staff (<?php echo htmlspecialchars($ticket['admin_nome'] ?? 'Admin'); ?>):</strong>
                        <p style="color: #cbd5e1; margin-top: 5px; white-space: pre-wrap;"><?php echo htmlspecialchars($ticket['resposta_admin']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <p>Nenhum ticket de suporte aberto para esta partida.</p>
                </div>
            <?php endif; ?>
            
        </div>
    </div>
    <?php endif; ?>
<!-- ⭐ BOTÃO HARD RESET MELHORADO (ADMIN ONLY) ⭐ -->
<?php if ($usuario->ehAdmin()): ?>
<div class="card" style="border: 2px solid rgba(239, 68, 68, 0.5); margin-top: 30px; background: rgba(30, 41, 59, 0.95);">
    <h2 style="color: #ef4444; display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-skull-crossbones"></i> 
        Zona de Perigo (Admin)
    </h2>
    
    <div class="alert alert-error" style="margin: 20px 0;">
        <i class="fas fa-exclamation-triangle"></i>
        <div>
            <strong>⚠️ HARD RESET COMPLETO:</strong> Esta ação irá apagar PERMANENTEMENTE e IRREVERSIVELMENTE:
            <ul style="margin: 10px 0 0 20px; line-height: 1.8;">
                <li>🗑️ <strong>Todas as evidências</strong> (arquivos físicos E registros no banco)</li>
                <li>📊 <strong>Todas as estatísticas</strong> dos jogadores (gols, assistências, etc)</li>
                <li>🏆 <strong>Todos os rounds</strong> reportados (histórico completo)</li>
                <li>✅ <strong>Todas as confirmações</strong> de resultado</li>
                <li>⚠️ <strong>Todas as contestações</strong> abertas</li>
                <li>💬 <strong>Todo o histórico de chat</strong> da partida</li>
                <li>🔄 <strong>Status da partida</strong> voltará para "Agendada"</li>
                <li>📈 <strong>Placar geral</strong> será zerado (0x0)</li>
            </ul>
            <br>
            <strong style="color: #fca5a5;">A partida ficará como se nunca tivesse sido jogada.</strong>
        </div>
    </div>
    
    <form method="POST" 
          onsubmit="
              const confirma1 = confirm('⚠️⚠️⚠️ ATENÇÃO MÁXIMA ⚠️⚠️⚠️\n\nVocê está prestes a APAGAR PERMANENTEMENTE todos os dados desta partida!\n\nEsta ação é 100% IRREVERSÍVEL.\n\nTem CERTEZA ABSOLUTA?\n\nClique OK para continuar ou CANCELAR para voltar.');
              if (!confirma1) return false;
              
              const senha = prompt('🔐 Para confirmar, digite exatamente:\nRESET\n\n(em MAIÚSCULAS)');
              if (senha !== 'RESET') {
                  alert('❌ Senha incorreta. Operação cancelada.');
                  return false;
              }
              
              const confirma2 = confirm('⚠️ ÚLTIMA CONFIRMAÇÃO ⚠️\n\nApós clicar OK, TODOS OS DADOS serão APAGADOS PERMANENTEMENTE.\n\nNÃO HÁ VOLTA.\n\nConfirma o HARD RESET?');
              return confirma2;
          " 
          style="text-align: center; margin-top: 20px;">
        <input type="hidden" name="action" value="hard_reset_completo">
        <button type="submit" class="btn btn-danger" style="background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%); padding: 15px 30px; font-size: 1.1em;">
            <i class="fas fa-bomb"></i> HARD RESET COMPLETO - APAGAR TUDO
        </button>
        <p style="color: #94a3b8; margin-top: 15px; font-size: 0.9em;">
            <i class="fas fa-info-circle"></i> Você precisará confirmar 3 vezes antes de executar
        </p>
    </form>
</div>
<?php endif; ?>

</div>
<style>
/* Estilos adicionais para melhorar a aparência */
.form-control:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* Animação para alertas importantes */
@keyframes pulse-danger {
    0%, 100% { border-color: rgba(239, 68, 68, 0.5); }
    50% { border-color: rgba(239, 68, 68, 1); }
}

.card[style*="border: 2px solid rgba(239, 68, 68"] {
    animation: pulse-danger 2s infinite;
}
/* ================= CHAT DA PARTIDA ================= */
.chat-container {
    background: rgba(17, 18, 31, 0.9);
    border: 1px solid rgba(139, 92, 246, 0.25);
    border-radius: 14px;
    padding: 20px;
    color: #e0e0ff;
    box-shadow: 0 0 20px rgba(139, 92, 246, 0.1);
}

.chat-header {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 1.1rem;
    font-weight: 600;
    color: #a78bfa;
    margin-bottom: 10px;
}

.chat-header i {
    color: #a78bfa;
    font-size: 1.3rem;
}

.chat-mensagens {
    max-height: 350px;
    overflow-y: auto;
    background: rgba(12, 13, 22, 0.9);
    border: 1px solid rgba(139, 92, 246, 0.15);
    border-radius: 10px;
    padding: 15px;
    margin-bottom: 15px;
    scroll-behavior: smooth;
}

/* Cada mensagem */
.chat-mensagem {
    margin-bottom: 10px;
    padding: 10px 12px;
    border-radius: 8px;
    background: linear-gradient(145deg, rgba(25, 25, 35, 0.9), rgba(20, 18, 30, 0.9));
    transition: background 0.3s;
}
.chat-mensagem:hover {
    background: rgba(139, 92, 246, 0.08);
}

.chat-mensagem strong {
    color: #c4b5fd;
    font-weight: 600;
    margin-right: 5px;
}

.chat-mensagem small {
    color: #71717a;
    font-size: 0.75rem;
    margin-left: 5px;
}

/* Input + botão */
.chat-input {
    display: flex;
    gap: 10px;
}

.chat-input input {
    flex: 1;
    padding: 12px;
    border-radius: 8px;
    border: 1px solid rgba(139, 92, 246, 0.3);
    background: rgba(20, 20, 35, 0.8);
    color: #e5e5f5;
    font-size: 0.95rem;
    outline: none;
    transition: border 0.3s, background 0.3s;
}
.chat-input input:focus {
    border-color: #8b5cf6;
    background: rgba(25, 25, 40, 0.95);
}

.chat-input button {
    padding: 0 20px;
    background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
    color: #fff;
    font-weight: 600;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.25s;
}
.chat-input button:hover {
    background: linear-gradient(135deg, #9d7cfb 0%, #8454f2 100%);
    transform: translateY(-2px);
}

/* Barra de rolagem */
.chat-mensagens::-webkit-scrollbar {
    width: 6px;
}
.chat-mensagens::-webkit-scrollbar-thumb {
    background-color: rgba(139, 92, 246, 0.4);
    border-radius: 3px;
}
.chat-mensagens::-webkit-scrollbar-thumb:hover {
    background-color: rgba(139, 92, 246, 0.7);
}
</style>
<style>
#ocrLoadingOverlay {
    /* Oculto por padrão */
    display: none; 
    
    /* Tela cheia, por cima de tudo */
    position: fixed; 
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    
    /* Fundo escuro com desfoque */
    background: rgba(15, 23, 42, 0.85); 
    backdrop-filter: blur(5px);
    z-index: 9999;
    
    /* Centralizar o conteúdo */
    justify-content: center;
    align-items: center;
    text-align: center;
    
    /* Fonte e cor */
    color: #f1f5f9;
    font-family: inherit;
    
    /* Animação de entrada */
    animation: fadeIn 0.3s;
}

#ocrLoadingOverlay .spinner {
    font-size: 3rem;
    color: #8b5cf6; /* Cor roxa */
    margin-bottom: 20px;
    /* Animação de rotação */
    animation: fa-spin 1.5s linear infinite; 
}

#ocrLoadingOverlay h2 {
    font-size: 1.8rem;
    font-weight: 700;
    margin-bottom: 10px;
    color: #fff;
}

#ocrLoadingOverlay p {
    font-size: 1.1rem;
    color: #cbd5e1; /* Cinza claro */
    max-width: 400px;
}

/* Animações (caso o FontAwesome não as inclua) */
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
@keyframes fa-spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>

<div id="ocrLoadingOverlay">
    <div>
        <div class="spinner"><i class="fas fa-spinner"></i></div>
        <h2>Analisando o Print...</h2>
        <p>Isso pode levar alguns segundos. <strong>Por favor, NÃO recarregue ou feche esta página!</strong></p>
    </div>
</div>
<?php
try {
    require_once 'includes/footer.php';
} catch (Exception $e) {
    // Não usar die() aqui
}
?>
<script>
// ========================================
// JAVASCRIPT DO CHAT - VERSÃO CORRIGIDA v2
// ========================================

const partidaId = <?= intval($partidaId) ?>;
const chatMensagens = document.getElementById('chatMensagens');
const inputMensagem = document.getElementById('chatMensagemInput');
const btnEnviar = document.getElementById('enviarMensagemBtn');

/**
 * Carrega mensagens do servidor
 */
function carregarMensagens() {
    fetch(`chat_partida.php?acao=listar&partida_id=${partidaId}`)
        .then(res => {
            // Verifica se a resposta HTTP está OK
            if (!res.ok) {
                throw new Error(`HTTP ${res.status}: ${res.statusText}`);
            }
            return res.json();
        })
        .then(data => {
            if (!chatMensagens) {
                console.warn('Elemento #chatMensagens não encontrado');
                return;
            }

            // ✅ CORREÇÃO: Verifica se 'data' é um array ou objeto de erro
            if (data.erro) {
                console.error('Erro do servidor:', data.erro);
                chatMensagens.innerHTML = `
                    <div style="color: #ef4444; text-align: center; padding: 20px;">
                        <i class="fas fa-exclamation-triangle"></i><br>
                        ${data.erro}
                    </div>
                `;
                return;
            }

            // ✅ CORREÇÃO: Se não for array, trata como erro
            if (!Array.isArray(data)) {
                console.error('Resposta inesperada (não é array):', data);
                chatMensagens.innerHTML = `
                    <div style="color: #f59e0b; text-align: center; padding: 20px;">
                        <i class="fas fa-info-circle"></i><br>
                        Erro ao carregar mensagens. Tente recarregar a página.
                    </div>
                `;
                return;
            }

            // ✅ CORREÇÃO: Se array estiver vazio, mostra mensagem amigável
            if (data.length === 0) {
                chatMensagens.innerHTML = `
                    <div style="color: #94a3b8; text-align: center; padding: 40px;">
                        <i class="fas fa-comments" style="font-size: 2rem; opacity: 0.5;"></i><br>
                        <p style="margin-top: 10px;">Nenhuma mensagem ainda. Seja o primeiro a enviar!</p>
                    </div>
                `;
                return;
            }

            // ✅ Array válido com mensagens - renderiza normalmente
            chatMensagens.innerHTML = '';
            data.forEach(msg => {
                const div = document.createElement('div');
                div.classList.add('chat-mensagem');
                
                // Cria o HTML da mensagem
                const nomeUsuario = msg.usuario_nome || 'Anônimo';
                const textoMensagem = msg.mensagem || '';
                const dataEnvio = msg.data_envio ? new Date(msg.data_envio).toLocaleString('pt-BR') : '';
                
                div.innerHTML = `
                    <strong>${escapeHtml(nomeUsuario)}:</strong> 
                    ${escapeHtml(textoMensagem)}
                    ${dataEnvio ? `<small>${dataEnvio}</small>` : ''}
                `;
                
                chatMensagens.appendChild(div);
            });

            // Faz o scroll para a última mensagem
            chatMensagens.scrollTop = chatMensagens.scrollHeight;
        })
        .catch(err => {
            console.error('Erro ao carregar mensagens:', err);
            
            if (chatMensagens) {
                chatMensagens.innerHTML = `
                    <div style="color: #ef4444; text-align: center; padding: 20px;">
                        <i class="fas fa-exclamation-triangle"></i><br>
                        Erro de conexão. Verifique sua internet.
                    </div>
                `;
            }
        });
}

/**
 * Envia uma nova mensagem
 */
function enviarMensagem() {
    const texto = inputMensagem.value.trim();
    
    if (texto === '') {
        return; // Não envia mensagens vazias
    }

    // Desabilita o input/botão durante o envio
    inputMensagem.disabled = true;
    btnEnviar.disabled = true;
    btnEnviar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';

    fetch('chat_partida.php?acao=enviar', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ 
            partida_id: partidaId, 
            mensagem: texto 
        })
    })
    .then(res => {
        if (!res.ok) {
            throw new Error(`HTTP ${res.status}: ${res.statusText}`);
        }
        return res.json();
    })
    .then(data => {
        // ✅ CORREÇÃO: Verifica se houve erro no servidor
        if (data.erro || !data.sucesso) {
            alert('Erro ao enviar mensagem: ' + (data.erro || 'Erro desconhecido'));
            return;
        }

        // Sucesso!
        inputMensagem.value = '';
        carregarMensagens(); // Recarrega as mensagens
    })
    .catch(err => {
        console.error('Erro ao enviar mensagem:', err);
        alert('Erro de conexão. Tente novamente.');
    })
    .finally(() => {
        // Reabilita o input/botão
        inputMensagem.disabled = false;
        btnEnviar.disabled = false;
        btnEnviar.innerHTML = 'Enviar';
        inputMensagem.focus();
    });
}

/**
 * Função auxiliar para escapar HTML (previne XSS no front-end também)
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ========================================
// EVENT LISTENERS
// ========================================

// Clique no botão Enviar
if (btnEnviar && inputMensagem) {
    btnEnviar.addEventListener('click', enviarMensagem);
}

// Tecla Enter no input
if (inputMensagem) {
    inputMensagem.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            enviarMensagem();
        }
    });
}

// ========================================
// INICIALIZAÇÃO
// ========================================

// Carrega mensagens ao abrir a página
carregarMensagens();

// Atualiza o chat a cada 5 segundos
setInterval(carregarMensagens, 5000);
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // Seleciona os elementos da página
    const formEtapa1 = document.getElementById('formReportarEtapa1');
    const btnEtapa1 = document.getElementById('btnEnviarPrint');
    
    // ✅ NOVO: Seleciona o overlay que acabamos de criar
    const ocrOverlay = document.getElementById('ocrLoadingOverlay'); 
    
    // Verifica se todos os elementos necessários existem
    if (formEtapa1 && btnEtapa1 && ocrOverlay) {
        
        formEtapa1.addEventListener('submit', function(event) {
            
            // Pega o input do arquivo
            const printInput = document.getElementById('print_round');
            
            // 1. VERIFICAÇÃO DE ARQUIVO VAZIO
            if (!printInput || !printInput.files || printInput.files.length === 0) {
                // Se o arquivo estiver vazio, o 'required' do HTML vai avisar.
                // O script não faz nada e o form não é enviado.
                return; 
            }

            // 2. TRAVA DE SEGURANÇA (Prevenir spam)
            // Desabilita o botão IMEDIATAMENTE ao clicar
            btnEtapa1.disabled = true;
            
            // 3. ESTADO DE LOADING NO BOTÃO
            btnEtapa1.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processando...';

            // 4. ✅ NOVO: ATIVAR O AVISO GRANDE
            // Mostra o overlay em tela cheia
            ocrOverlay.style.display = 'flex';
            
            // O formulário agora será enviado. 
            // O usuário verá o aviso em tela cheia enquanto o PHP processa.
        });
    }
});
</script>
<script>    
    function mostrarFormContestar() {
        const formDiv = document.getElementById('formContestacaoDiv');
        if (formDiv) {
            formDiv.style.display = 'block';
            // Scroll suave até o formulário
            formDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        return false;
    }
    
    function esconderFormContestar() {
        const formDiv = document.getElementById('formContestacaoDiv');
        if (formDiv) {
            formDiv.style.display = 'none';
        }
        return false;
    }
</script>