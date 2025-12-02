<?php
/**
 * Classe Partida - VERSÃƒO FINAL ORGANIZADA E CORRIGIDA
 */
class Partida extends Model {
    protected $table = 'partidas';

    // =========================================================================
    // ðŸ” MÃ‰TODOS DE LEITURA E LISTAGEM
    // =========================================================================

    /**
     * Listar todas as partidas com filtros
     */
    public function listarTodas($filtros = []) {
        $sql = "SELECT 
                    p.*,
                    c.nome as campeonato_nome,
                    c.tipo_chaveamento as campeonato_tipo,
                    f.nome as fase_nome,
                    t1.nome as time1_nome, t1.tag as time1_tag,
                    t2.nome as time2_nome, t2.tag as time2_tag
                FROM {$this->table} p
                LEFT JOIN campeonatos c ON p.campeonato_id = c.id
                LEFT JOIN fases f ON p.fase_id = f.id
                LEFT JOIN times t1 ON p.time1_id = t1.id
                LEFT JOIN times t2 ON p.time2_id = t2.id
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($filtros['status'])) {
            $sql .= " AND p.status = :status";
            $params[':status'] = $filtros['status'];
        }
        
        if (!empty($filtros['campeonato_id'])) {
            $sql .= " AND p.campeonato_id = :campeonato_id";
            $params[':campeonato_id'] = $filtros['campeonato_id'];
        }
        
        // OrdenaÃ§Ã£o: Campeonato > Rodada > Ãndice
        $sql .= " ORDER BY c.id ASC, p.round_number ASC, p.match_index ASC, p.id ASC";
        
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Listar partidas por time (Mostra TODAS as partidas)
     */
    public function listarPorTime($timeId) {
        $sql = "SELECT 
                    p.*,
                    c.nome as campeonato_nome,
                    c.tipo_chaveamento as campeonato_tipo,
                    f.nome as fase_nome,
                    t1.nome as time1_nome, t1.tag as time1_tag,
                    t2.nome as time2_nome, t2.tag as time2_tag
                FROM {$this->table} p
                LEFT JOIN campeonatos c ON p.campeonato_id = c.id
                LEFT JOIN fases f ON p.fase_id = f.id
                LEFT JOIN times t1 ON p.time1_id = t1.id
                LEFT JOIN times t2 ON p.time2_id = t2.id
                WHERE (p.time1_id = :time_id1 OR p.time2_id = :time_id2)
                ORDER BY c.id ASC, p.round_number ASC, p.match_index ASC, p.id ASC";
        
        return $this->db->fetchAll($sql, [
            ':time_id1' => $timeId,
            ':time_id2' => $timeId
        ]);
    }

    /**
     * Listar prÃ³ximas partidas agendadas
     */
    public function listarProximas($limit = 5) {
        $sql = "SELECT 
                    p.*,
                    c.nome as campeonato_nome,
                    c.tipo_chaveamento as campeonato_tipo,
                    f.nome as fase_nome,
                    t1.nome as time1_nome, t1.tag as time1_tag, t1.logo as logo1,
                    t2.nome as time2_nome, t2.tag as time2_tag, t2.logo as logo2
                FROM {$this->table} p
                LEFT JOIN campeonatos c ON p.campeonato_id = c.id
                LEFT JOIN fases f ON p.fase_id = f.id
                LEFT JOIN times t1 ON p.time1_id = t1.id
                LEFT JOIN times t2 ON p.time2_id = t2.id
                WHERE p.status IN ('agendada', 'em_disputa')
                AND p.data_hora_agendada >= NOW()
                ORDER BY p.data_hora_agendada ASC
                LIMIT :limit";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Listar rounds de uma partida
     */
    public function listarRounds($partidaId) {
        try {
            $sql = "SELECT * FROM rounds 
                    WHERE partida_id = :pid 
                    ORDER BY numero_round ASC";
            
            return $this->db->fetchAll($sql, [':pid' => $partidaId]);
        } catch (Exception $e) {
            error_log("Erro ao listar rounds: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Busca uma partida pelo ID com todos os dados relacionados
     */
    public function buscarPorId($id) {
        $sql = "SELECT p.*, 
                       f.nome as fase_nome,
                       t1.nome as time1_nome, t1.tag as time1_tag, t1.logo as time1_logo,
                       t2.nome as time2_nome, t2.tag as time2_tag, t2.logo as time2_logo,
                       c.nome as campeonato_nome, c.formato as campeonato_formato, c.tipo_chaveamento as campeonato_tipo
                FROM partidas p
                LEFT JOIN fases f ON p.fase_id = f.id
                LEFT JOIN times t1 ON p.time1_id = t1.id
                LEFT JOIN times t2 ON p.time2_id = t2.id
                LEFT JOIN campeonatos c ON p.campeonato_id = c.id
                WHERE p.id = :id";
        
        return $this->db->fetchOne($sql, ['id' => $id]);
    }

    /**
     * Lista todas as partidas de um campeonato com filtros
     */
    public function listarPorCampeonato($campeonatoId, $filtros = []) {
        $where = ['p.campeonato_id = :campeonato_id'];
        $params = ['campeonato_id' => $campeonatoId];
        
        if (!empty($filtros['status'])) {
            $where[] = 'p.status = :status';
            $params['status'] = $filtros['status'];
        }
        
        if (!empty($filtros['fase_id'])) {
            $where[] = 'p.fase_id = :fase_id';
            $params['fase_id'] = $filtros['fase_id'];
        }
        
        if (!empty($filtros['time_id'])) {
            $where[] = '(p.time1_id = :time_id OR p.time2_id = :time_id)';
            $params['time_id'] = $filtros['time_id'];
        }
        
        $whereClause = implode(' AND ', $where);
        
        $sql = "SELECT p.*, 
                       f.nome as fase_nome,
                       c.tipo_chaveamento as campeonato_tipo,
                       t1.nome as time1_nome, t1.tag as time1_tag, t1.logo as time1_logo,
                       t2.nome as time2_nome, t2.tag as time2_tag, t2.logo as time2_logo
                FROM partidas p
                LEFT JOIN fases f ON p.fase_id = f.id
                LEFT JOIN campeonatos c ON p.campeonato_id = c.id
                LEFT JOIN times t1 ON p.time1_id = t1.id
                LEFT JOIN times t2 ON p.time2_id = t2.id
                WHERE {$whereClause}
                ORDER BY p.round_number ASC, p.match_index ASC, p.data_hora_agendada ASC";
        
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Busca partidas para a fase de grupos
     */
    public function buscarPartidasParaGrupos($campeonatoId) {
        $sql = "SELECT p.*, 
                    f.nome as fase_nome,
                    t1.nome as time1_nome, t1.tag as time1_tag, t1.logo as time1_logo,
                    t2.nome as time2_nome, t2.tag as time2_tag, t2.logo as time2_logo
              FROM partidas p
              LEFT JOIN fases f ON p.fase_id = f.id
              LEFT JOIN times t1 ON p.time1_id = t1.id
              LEFT JOIN times t2 ON p.time2_id = t2.id
              WHERE p.campeonato_id = :id AND p.bracket_type = 'grupo'
              ORDER BY p.grupo ASC, p.match_index ASC";
        
        return $this->db->fetchAll($sql, ['id' => $campeonatoId]);
    }

    /**
     * Busca dados estruturados para visualizaÃ§Ã£o de bracket
     */
    public function buscarParaBracket($campeonatoId) {
        $sql = "SELECT p.*, 
                       f.nome as fase_nome, f.tipo as fase_tipo,
                       t1.nome as time1_nome, t1.tag as time1_tag, t1.logo as time1_logo,
                       t2.nome as time2_nome, t2.tag as time2_tag, t2.logo as time2_logo,
                       tv.nome as vencedor_nome
                FROM partidas p
                LEFT JOIN fases f ON p.fase_id = f.id
                LEFT JOIN times t1 ON p.time1_id = t1.id
                LEFT JOIN times t2 ON p.time2_id = t2.id
                LEFT JOIN times tv ON p.vencedor_id = tv.id
                WHERE p.campeonato_id = :id
                ORDER BY p.bracket_type ASC, p.round_number ASC, p.match_index ASC";

        $partidas = $this->db->fetchAll($sql, ['id' => $campeonatoId]);
        if (empty($partidas)) return null;

        $estrutura = [
            'upper' => [],
            'lower' => [],
            'final' => [],
            'playoffs' => [],
            'grupo' => []
        ];

        foreach ($partidas as $partida) {
            $bracket = $partida['bracket_type'];
            
            // Normalizar mata_mata -> playoffs
            if ($bracket === 'mata_mata') {
                $bracket = 'playoffs';
            }

            // Grupos usam letra, outros usam nÃºmero
            if ($bracket === 'grupo') {
                $round = $partida['grupo'] ?? 'A';
            } else {
                $round = (int)($partida['round_number'] ?? 1);
            }

            // Criar estrutura dinamicamente
            if (!isset($estrutura[$bracket])) {
                $estrutura[$bracket] = [];
            }

            if (!isset($estrutura[$bracket][$round])) {
                $estrutura[$bracket][$round] = [
                    'nome_fase' => $partida['fase_nome'] ?? "Round $round",
                    'tipo_fase' => $partida['fase_tipo'] ?? 'rodada',
                    'partidas' => []
                ];
            }

            $estrutura[$bracket][$round]['partidas'][] = $partida;
        }

        // Limpar vazios
        foreach ($estrutura as $bracket => $rounds) {
            if (empty($rounds)) {
                unset($estrutura[$bracket]);
            }
        }

        return $estrutura;
    }

    /**
     * Busca a classificaÃ§Ã£o de um grupo especÃ­fico
     */
    public function buscarClassificacaoParaGrupo($campeonatoId, $letra) {
        $sqlClass = "SELECT i.*, t.nome as time_nome, t.tag, t.logo
                 FROM inscricoes i
                 JOIN times t ON i.time_id = t.id
                 LEFT JOIN partidas p ON (p.time1_id = i.time_id OR p.time2_id = i.time_id) 
                                     AND p.grupo = :grupo 
                                     AND p.campeonato_id = :cid_partida
                 WHERE i.campeonato_id = :cid_inscricao 
                 AND i.status = 'aprovada'
                 AND p.id IS NOT NULL
                 GROUP BY i.time_id
                 ORDER BY i.pontos DESC, 
                          i.saldo_rounds DESC, 
                          i.rounds_vencidos DESC,
                          i.vitorias DESC";
    
        return $this->db->fetchAll($sqlClass, [
            'cid_inscricao' => $campeonatoId,
            'cid_partida'   => $campeonatoId,
            'grupo'         => $letra
        ]);
    }

    /**
     * Conta partidas com condiÃ§Ãµes
     */
    public function count($where = '1=1', $params = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE {$where}";
        $resultado = $this->db->fetchOne($sql, $params);
        return $resultado['total'] ?? 0;
    }

    // =========================================================================
    // ðŸŽ® AÃ‡Ã•ES PRINCIPAIS (CRIAR, ATUALIZAR, CONFIRMAR)
    // =========================================================================

    /**
     * Criar nova partida
     */
    public function criar($dados) {
        try {
            $campos = [
                'campeonato_id' => $dados['campeonato_id'],
                'time1_id' => $dados['time1_id'],
                'time2_id' => $dados['time2_id'],
                'formato' => $dados['formato'] ?? 'md3',
                'data_hora_agendada' => $dados['data_hora_agendada'] ?? null,
                'fase_id' => $dados['fase_id'] ?? null,
                'grupo' => $dados['grupo'] ?? null,
                'match_index' => $dados['match_index'] ?? null,
                'bracket_type' => $dados['bracket_type'] ?? null,
                'round_number' => $dados['round_number'] ?? 1,
                'status' => 'agendada'
            ];
            
            $id = $this->db->insert($this->table, $campos);
            
            return [
                'sucesso' => true,
                'mensagem' => 'Partida criada com sucesso!',
                'id' => $id
            ];
        } catch (Exception $e) {
            return [
                'sucesso' => false,
                'erro' => 'Erro ao criar partida: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Atualizar resultado da partida (Antes da confirmaÃ§Ã£o)
     */
    public function atualizarResultado($id, $roundsTime1, $roundsTime2) {
        try {
            $partida = $this->db->fetchOne("SELECT p.*, c.tipo_chaveamento 
                                            FROM {$this->table} p
                                            JOIN campeonatos c ON p.campeonato_id = c.id
                                            WHERE p.id = :id", ['id' => $id]);
            if (!$partida) {
                throw new Exception('Partida nÃ£o encontrada');
            }

            $formato = strtolower($partida['formato']);
            $vencedorId = null;
            $empate = 0;

            // LÃ³gica para MD1 (pontos corridos) â€” empate permitido
            if ($formato === 'md1') {
                if ($roundsTime1 > $roundsTime2) {
                    $vencedorId = $partida['time1_id'];
                } elseif ($roundsTime2 > $roundsTime1) {
                    $vencedorId = $partida['time2_id'];
                } else {
                    $vencedorId = null; // empate
                    $empate = 1;
                }
            }
            // LÃ³gica para MD3, MD5, MD7 â€” sem empates
            else {
                if ($roundsTime1 > $roundsTime2) {
                    $vencedorId = $partida['time1_id'];
                } elseif ($roundsTime2 > $roundsTime1) {
                    $vencedorId = $partida['time2_id'];
                }
                $empate = 0;
            }

            // Atualiza a partida
            $this->db->update($this->table, [
                'rounds_time1' => $roundsTime1,
                'rounds_time2' => $roundsTime2,
                'vencedor_id' => $vencedorId,
                'empate' => $empate,
                'status' => 'aguardando_confirmacao'
            ], "id = :id", ['id' => $id]);

            return [
                'sucesso' => true,
                'mensagem' => $empate ? 'Empate registrado! Aguardando confirmaÃ§Ã£o.' : 'Resultado registrado! Aguardando confirmaÃ§Ã£o.'
            ];
        } catch (Exception $e) {
            return [
                'sucesso' => false,
                'erro' => 'Erro ao atualizar resultado: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Confirmar resultado da partida (Times)
     */
    public function confirmarResultado($partidaId, $timeId, $usuarioId) {
        try {
            $partida = $this->db->fetchOne("SELECT * FROM {$this->table} WHERE id = :id", ['id' => $partidaId]);
            if (!$partida) {
                throw new Exception('Partida nÃ£o encontrada');
            }
            
            // Verifica se jÃ¡ existe confirmaÃ§Ã£o deste time
            $sqlCheck = "SELECT id FROM confirmacoes_resultado 
                         WHERE partida_id = :pid AND time_id = :tid LIMIT 1";
            $jaConfirmou = $this->db->fetchOne($sqlCheck, [
                ':pid' => $partidaId,
                ':tid' => $timeId
            ]);
            
            // Se jÃ¡ confirmou, apenas verifica se precisa atualizar flags e finaliza
            if ($jaConfirmou) {
                if ($timeId == $partida['time1_id'] && !$partida['time1_confirmou']) {
                    $this->db->update($this->table, [
                        'time1_confirmou' => 1,
                        'data_confirmacao_time1' => date('Y-m-d H:i:s')
                    ], "id = :id", ['id' => $partidaId]);
                } elseif ($timeId == $partida['time2_id'] && !$partida['time2_confirmou']) {
                    $this->db->update($this->table, [
                        'time2_confirmou' => 1,
                        'data_confirmacao_time2' => date('Y-m-d H:i:s')
                    ], "id = :id", ['id' => $partidaId]);
                }
                
                // Recarrega a partida
                $partida = $this->db->fetchOne("SELECT * FROM {$this->table} WHERE id = :id", ['id' => $partidaId]);
                
                if ($partida['time1_confirmou'] && $partida['time2_confirmou']) {
                    $this->finalizarPartida($partida, $partidaId);
                    
                    // Check extra para SuÃ­Ã§o
                    $sqlTipoChave = "SELECT tipo_chaveamento FROM campeonatos WHERE id = :cid";
                    $tipo = $this->db->fetchOne($sqlTipoChave, ['cid' => $partida['campeonato_id']]);

                    if ($tipo && $tipo['tipo_chaveamento'] === 'suico') {
                        error_log("ðŸ”„ [SUÃÃ‡O] ForÃ§ando verificaÃ§Ã£o final (bloco jaConfirmou)");
                        $campeonato = new Campeonato();
                        $campeonato->verificarFaseSuicaConcluida($partida['campeonato_id']);
                    }
                    
                    return [
                        'sucesso' => true,
                        'mensagem' => 'Ambos os times confirmaram! Partida finalizada.'
                    ];
                }
                
                return [
                    'sucesso' => true,
                    'mensagem' => 'VocÃª jÃ¡ havia confirmado este resultado anteriormente.'
                ];
            }
            
            // INSERÃ‡ÃƒO: Nova confirmaÃ§Ã£o
            $sql = "INSERT INTO confirmacoes_resultado 
                    (partida_id, time_id, usuario_id, rounds_time1, rounds_time2, ip_address) 
                    VALUES (:partida_id, :time_id, :usuario_id, :rounds_time1, :rounds_time2, :ip_address)";
            
            $this->db->query($sql, [
                ':partida_id' => $partidaId,
                ':time_id' => $timeId,
                ':usuario_id' => $usuarioId,
                ':rounds_time1' => $partida['rounds_time1'],
                ':rounds_time2' => $partida['rounds_time2'],
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? ''
            ]);
            
            // Atualiza flags de confirmaÃ§Ã£o
            if ($timeId == $partida['time1_id']) {
                $this->db->update($this->table, [
                    'time1_confirmou' => 1,
                    'data_confirmacao_time1' => date('Y-m-d H:i:s')
                ], "id = :id", ['id' => $partidaId]);
            } else {
                $this->db->update($this->table, [
                    'time2_confirmou' => 1,
                    'data_confirmacao_time2' => date('Y-m-d H:i:s')
                ], "id = :id", ['id' => $partidaId]);
            }
            
            // Recarrega a partida
            $partida = $this->db->fetchOne("SELECT * FROM {$this->table} WHERE id = :id", ['id' => $partidaId]);
            
            // Verifica se ambos confirmaram agora
            if ($partida['time1_confirmou'] && $partida['time2_confirmou']) {
                error_log("ðŸ”µ [CONFIRMAÃ‡ÃƒO] Ambos confirmaram partida #{$partidaId}");
                $this->finalizarPartida($partida, $partidaId);
                
                // âœ… VERIFICAÃ‡ÃƒO EXTRA: ForÃ§ar check da fase suÃ­Ã§a
                $sqlTipoChave = "SELECT tipo_chaveamento FROM campeonatos WHERE id = :cid";
                $tipo = $this->db->fetchOne($sqlTipoChave, ['cid' => $partida['campeonato_id']]);
                
                if ($tipo && $tipo['tipo_chaveamento'] === 'suico') {
                    error_log("ðŸ”„ [SUÃÃ‡O] ForÃ§ando verificaÃ§Ã£o final apÃ³s confirmaÃ§Ã£o");
                    $campeonato = new Campeonato();
                    $campeonato->verificarFaseSuicaConcluida($partida['campeonato_id']);
                }
            }
            
            return [
                'sucesso' => true,
                'mensagem' => 'Resultado confirmado com sucesso!'
            ];
        } catch (Exception $e) {
            error_log("âŒ [ERRO] confirmarResultado: " . $e->getMessage());
            return [
                'sucesso' => false,
                'erro' => 'Erro ao confirmar resultado: ' . $e->getMessage()
            ];
        }
    }

    /**
     * ForÃ§a a confirmaÃ§Ã£o de um resultado (Admin/Dono)
     */
    public function forcarConfirmacaoResultado($partidaId, $adminUsuarioId) {
        try {
            $partida = $this->db->fetchOne("SELECT * FROM {$this->table} WHERE id = :id", ['id' => $partidaId]);
            if (!$partida) {
                throw new Exception('Partida nÃ£o encontrada');
            }
            
            if ($partida['status'] !== 'aguardando_confirmacao') {
                throw new Exception('A partida nÃ£o estÃ¡ aguardando confirmaÃ§Ã£o.');
            }
            
            // ForÃ§a a confirmaÃ§Ã£o de ambos os times e finaliza
            $this->db->update($this->table, [
                'status' => 'finalizada',
                'resultado_confirmado' => 1,
                'time1_confirmou' => 1,
                'time2_confirmou' => 1,
                'observacoes' => ($partida['observacoes'] ?? '') . "\nResultado forÃ§ado por Admin/Dono (ID: {$adminUsuarioId})."
            ], "id = :id", ['id' => $partidaId]);
            
            // Chama a funÃ§Ã£o centralizada de finalizaÃ§Ã£o para garantir estatÃ­sticas e chaves
            $this->finalizarPartida($partida, $partidaId);
            
            // LÃ³gica extra de tÃ­tulos e suÃ­Ã§o (se necessÃ¡rio chamar explicitamente alÃ©m do finalizarPartida)
            $sqlCampFase = "SELECT c.tipo_chaveamento, f.nome as fase_nome, f.tipo as fase_tipo
                            FROM campeonatos c
                            LEFT JOIN partidas p ON p.campeonato_id = c.id
                            LEFT JOIN fases f ON p.fase_id = f.id
                            WHERE c.id = :cid AND p.id = :pid
                            LIMIT 1";
            
            $dadosCamp = $this->db->fetchOne($sqlCampFase, [
                'cid' => $partida['campeonato_id'],
                'pid' => $partidaId
            ]);

            // Verifica SuÃ­Ã§o
            if ($dadosCamp && $dadosCamp['tipo_chaveamento'] === 'suico') {
                $campeonato = new Campeonato();
                $campeonato->verificarFaseSuicaConcluida($partida['campeonato_id']);
            }

            return [
                'sucesso' => true,
                'mensagem' => 'Resultado forÃ§ado e partida finalizada com sucesso!'
            ];
            
        } catch (Exception $e) {
            return [
                'sucesso' => false,
                'erro' => 'Erro ao forÃ§ar resultado: ' . $e->getMessage()
            ];
        }
    }

    // =========================================================================
    // âš™ï¸ LÃ“GICA DE FINALIZAÃ‡ÃƒO E ESTATÃSTICAS
    // =========================================================================

    /**
     * Finaliza a partida e processa todas as regras de negÃ³cio
     */
    private function finalizarPartida($partida, $partidaId) {
        error_log("🎬 [FINALIZAR] Iniciando finalização da partida #{$partidaId}");
        
        // Atualizar status
        $this->db->update($this->table, [
            'status' => 'finalizada',
            'resultado_confirmado' => 1
        ], "id = :id", ['id' => $partidaId]);
        
        error_log("✅ [FINALIZAR] Status atualizado para 'finalizada'");
        
        // Atualizar estatísticas das inscrições
        $this->atualizarEstatisticasInscricao($partidaId);

        // Se for ranking stage do formato draft suíço, recalcular ranking imediatamente
        if (!empty($partida['bracket_type']) && $partida['bracket_type'] === 'ranking_stage') {
            $formato = new FormatoDraftPotesSuico16();
            $formato->recalcularRankingStage($partida['campeonato_id']);
        }
        
        // Se for grupo do formato draft suíço, recalcular standings dos grupos
        if (!empty($partida['bracket_type']) && $partida['bracket_type'] === 'grupo') {
            $sqlCheckTipo = "SELECT tipo_chaveamento FROM campeonatos WHERE id = :cid";
            $campData = $this->db->fetchOne($sqlCheckTipo, ['cid' => $partida['campeonato_id']]);
            
            if ($campData && $campData['tipo_chaveamento'] === 'draft_potes_suico') {
                $formato = new FormatoDraftPotesSuico16();
                $resultado = $formato->calcularStandingsGrupos($partida['campeonato_id']);
                error_log("✅ [DRAFT SUÍÇO] Standings dos grupos atualizados automaticamente");
            }
        }

        // ================================================================
        // NOVO BLOCO INSERIDO AQUI
        // ================================================================
        
        // 🎯 SISTEMA AUTOMÁTICO: Verificar se rodada acabou e gerar próxima
        if (!empty($partida['bracket_type']) && $partida['bracket_type'] === 'grupo' 
            && !empty($partida['grupo']) && !empty($partida['round_number'])) {
            
            error_log("🔍 Verificando se rodada {$partida['round_number']} do grupo {$partida['grupo']} está completa...");
            
            $formato = new FormatoDraftPotesSuico16();
            $resultadoAuto = $formato->verificarEGerarProximaRodada(
                $partida['campeonato_id'],
                $partida['grupo'],
                $partida['round_number']
            );
            
            if ($resultadoAuto['sucesso']) {
                error_log("✅ " . $resultadoAuto['mensagem']);
            } else {
                error_log("ℹ️ " . ($resultadoAuto['mensagem'] ?? 'Rodada ainda não está completa'));
            }
        }

        // ================================================================
        // FIM DO NOVO BLOCO
        // ================================================================
        
        // Buscar tipo de chaveamento e fase
        $sqlCampFase = "SELECT c.tipo_chaveamento, f.nome as fase_nome, f.tipo as fase_tipo
                        FROM campeonatos c
                        LEFT JOIN partidas p ON p.campeonato_id = c.id
                        LEFT JOIN fases f ON p.fase_id = f.id
                        WHERE c.id = :cid AND p.id = :pid
                        LIMIT 1";
        
        $dadosCamp = $this->db->fetchOne($sqlCampFase, [
            'cid' => $partida['campeonato_id'],
            'pid' => $partidaId
        ]);
        
        if ($dadosCamp) {
            error_log("📊 [FINALIZAR] Tipo de chaveamento: {$dadosCamp['tipo_chaveamento']}");
        }
        
        // 🏆 REGISTRAR TÍTULOS SE FOR FINAL
        if ($dadosCamp) {
            $ehFinal = false;
            
            // Verificar se é final por nome ou tipo
            if (!empty($dadosCamp['fase_nome'])) {
                $faseNomeLower = strtolower($dadosCamp['fase_nome']);
                $ehFinal = (
                    strpos($faseNomeLower, 'final') !== false ||
                    strpos($faseNomeLower, 'grande final') !== false
                );
            }
            
            if (!$ehFinal && !empty($dadosCamp['fase_tipo'])) {
                $ehFinal = ($dadosCamp['fase_tipo'] === 'final');
            }
            
            // Se é final E tem vencedor, registrar títulos
            if ($ehFinal && $partida['vencedor_id']) {
                $vencedorId = $partida['vencedor_id'];
                $perdedorId = ($vencedorId == $partida['time1_id']) 
                                ? $partida['time2_id'] 
                                : $partida['time1_id'];
                
                $campeonato = new Campeonato();
                
                // Registrar campeão
                $campeonato->registrarTitulo(
                    $partida['campeonato_id'], 
                    $vencedorId, 
                    'campeao'
                );
                
                // Registrar vice
                if ($perdedorId) {
                    $campeonato->registrarTitulo(
                        $partida['campeonato_id'], 
                        $perdedorId, 
                        'vice'
                    );
                }
                
                error_log("🏆 [TÍTULOS] Final confirmada! Campeão: Time#{$vencedorId}, Vice: Time#{$perdedorId}");
            }
            
            // ✅ NOVO: VERIFICAR SE É SEMIFINAL E PREENCHER 3º LUGAR
            if (!empty($dadosCamp['fase_tipo']) && $dadosCamp['fase_tipo'] === 'semi') {
                error_log("🥉 [3º LUGAR] Semifinal detectada, tentando preencher partida de 3º lugar");
                
                $campeonato = new Campeonato();
                $resultado = $campeonato->preencherPartidaTerceiroLugar($partida['campeonato_id']);
                
                if ($resultado['sucesso']) {
                    error_log("✅ [3º LUGAR] Partida de 3º lugar preenchida automaticamente!");
                    error_log("🥉 [3º LUGAR] Times: {$resultado['time1_id']} vs {$resultado['time2_id']}");
                } else {
                    error_log("ℹ️ [3º LUGAR] {$resultado['erro']}");
                }
            }
        }
        
        // 🎯 SISTEMA SUÍÇO: Processar resultado automaticamente
        if ($dadosCamp && $dadosCamp['tipo_chaveamento'] === 'suico' && $partida['bracket_type'] === 'suico') {
            error_log("🎯 [SUÍÇO] Detectado campeonato suíço, processando partida #{$partidaId}");
            
            $sqlPartidaSuica = "SELECT ps.id, ps.inscricao1_id, ps.inscricao2_id, ps.rodada_id
                                FROM partidas_suicas ps
                                WHERE ps.partida_id = :pid";
            
            $partidaSuica = $this->db->fetchOne($sqlPartidaSuica, ['pid' => $partidaId]);
            
            if ($partidaSuica) {
                error_log("✅ [SUÍÇO] Partida suíça encontrada - ID: {$partidaSuica['id']}, Rodada: {$partidaSuica['rodada_id']}");
                
                if ($partida['vencedor_id']) {
                    
                    // Determinar vencedor por inscrição (CORRIGIDO)
                    $vencedorTimeId = $partida['vencedor_id'];
                    $perdedorTimeId = ($vencedorTimeId == $partida['time1_id']) ? $partida['time2_id'] : $partida['time1_id'];

                    // Buscar inscricao_id do vencedor
                    $sqlInscV = "SELECT id FROM inscricoes WHERE campeonato_id = :cid AND time_id = :tid LIMIT 1";
                    $vencedorInsc = $this->db->fetchOne($sqlInscV, ['cid' => $partida['campeonato_id'], 'tid' => $vencedorTimeId]);
                    $vencedorInscricaoId = $vencedorInsc['id'] ?? null;

                    // Buscar inscricao_id do perdedor
                    $sqlInscP = "SELECT id FROM inscricoes WHERE campeonato_id = :cid AND time_id = :tid LIMIT 1";
                    $perdedorInsc = $this->db->fetchOne($sqlInscP, ['cid' => $partida['campeonato_id'], 'tid' => $perdedorTimeId]);
                    $perdedorInscricaoId = $perdedorInsc['id'] ?? null;

                    if (!$vencedorInscricaoId || !$perdedorInscricaoId) {
                        error_log("❌ [SUÍÇO] FALHA CRÍTICA: Não foi possível encontrar IDs de inscrição. Vencedor: {$vencedorTimeId}, Perdedor: {$perdedorTimeId}");
                        throw new Exception("Falha ao mapear IDs de inscrição do Suíço.");
                    }
                    
                    error_log("🎯 [SUÍÇO] Vencedor: Inscrição#{$vencedorInscricaoId}, Perdedor: Inscrição#{$perdedorInscricaoId}");
                    
                    // Atualizar partida suíça
                    $this->db->update('partidas_suicas', [
                        'vencedor_inscricao_id' => $vencedorInscricaoId,
                        'perdedor_inscricao_id' => $perdedorInscricaoId,
                        'resultado_status' => 'finalizado'
                    ], "id = :id", ['id' => $partidaSuica['id']]);
                    
                    // Atualizar estatísticas
                    $this->db->execute(
                        "UPDATE inscricoes SET suico_vitorias = suico_vitorias + 1 WHERE id = :id",
                        ['id' => $vencedorInscricaoId]
                    );
                    
                    $this->db->execute(
                        "UPDATE inscricoes SET suico_derrotas = suico_derrotas + 1 WHERE id = :id",
                        ['id' => $perdedorInscricaoId]
                    );
                    
                    error_log("✅ [SUÍÇO] Estatísticas V/D atualizadas");
                    
                    // Verificar classificação/eliminação e gerar rodadas
                    $campeonato = new Campeonato();
                    
                    error_log("🔍 [SUÍÇO] Verificando status do vencedor...");
                    $campeonato->verificarStatusTimeSuico($vencedorInscricaoId);
                    
                    error_log("🔍 [SUÍÇO] Verificando status do perdedor...");
                    $campeonato->verificarStatusTimeSuico($perdedorInscricaoId);
                    
                    error_log("🔍 [SUÍÇO] Recalculando força...");
                    $campeonato->recalcularForcaSuico($partida['campeonato_id']);
                    
                    error_log("🔍 [SUÍÇO] Verificando se rodada #{$partidaSuica['rodada_id']} está concluída...");
                    $campeonato->verificarRodadaConcluidaSuico($partidaSuica['rodada_id']);
                    
                    error_log("🔍 [SUÍÇO] Verificando se fase está concluída...");
                    $campeonato->verificarFaseSuicaConcluida($partida['campeonato_id']);
                    
                    error_log("✅ [SUÍÇO] Processamento completo!");
                } else {
                    error_log("⚠️ [SUÍÇO] Partida sem vencedor definido");
                }
            } else {
                error_log("⚠️ [SUÍÇO] Partida suíça NÃO encontrada no banco!");
            }
        }
        
        // Tentar preencher mata-mata se for grupos
        $this->tentarPreencherMataMataSeGruposConcluidos($partida);
        
        // Avançar vencedor (exceto pontos corridos, rodadas suíças e grupos)
        if ($partida['bracket_type'] !== 'pontos_corridos' && 
            $partida['bracket_type'] !== 'suico' &&
            $partida['bracket_type'] !== 'grupo') {
            
            // Esta lógica agora PERMITE o avanço em: 'playoffs_suico', 'mata_mata', 'upper', 'lower', 'final'
            
            if ($partida['vencedor_id']) {
                $vencedorId = $partida['vencedor_id'];
                $perdedorId = ($vencedorId == $partida['time1_id']) ? $partida['time2_id'] : $partida['time1_id'];
                $campeonato = new Campeonato();
                $campeonato->avancarVencedor($partidaId, $vencedorId, $perdedorId);
                error_log("🏆 [FINALIZAR] Avançando vencedor {$vencedorId} da partida {$partidaId} (Bracket: {$partida['bracket_type']})");
            }
        } else {
            error_log("ℹ️ [FINALIZAR] Avanço de vencedor não aplicável para bracket type '{$partida['bracket_type']}'");
        }
        
        error_log("🏁 [FINALIZAR] Finalização da partida #{$partidaId} completa!");
    }

    private function atualizarEstatisticasInscricao($partidaId) {
        $partida = $this->db->fetchOne("SELECT p.*, c.tipo_chaveamento 
                                        FROM {$this->table} p
                                        JOIN campeonatos c ON p.campeonato_id = c.id
                                        WHERE p.id = :id", ['id' => $partidaId]);
        if (!$partida) {
            return;
        }
        
        $time1_id = $partida['time1_id'];
        $time2_id = $partida['time2_id'];
        $roundsTime1 = $partida['rounds_time1'];
        $roundsTime2 = $partida['rounds_time2'];
        $golsTime1 = $partida['total_gols_time1'] ?? 0;
        $golsTime2 = $partida['total_gols_time2'] ?? 0;
        $ehEmpate = ($partida['empate'] == 1);
        
        // LÃ“GICA PARA PONTOS CORRIDOS (com empate)
        if ($partida['tipo_chaveamento'] === 'pontos_corridos' || $partida['bracket_type'] === 'grupo') {
            if ($ehEmpate) {
                // EMPATE: 1 ponto para cada
                $sql_empate = "UPDATE inscricoes SET 
                              empates = empates + 1,
                              pontos = pontos + 1,
                              rounds_vencidos = rounds_vencidos + :rounds_vencidos,
                              rounds_perdidos = rounds_perdidos + :rounds_perdidos,
                              saldo_rounds = saldo_rounds + :saldo_rounds,
                              gols_marcados = gols_marcados + :gols_marcados,
                              gols_sofridos = gols_sofridos + :gols_sofridos,
                              saldo_gols = saldo_gols + :saldo_gols,
                              partidas_disputadas = partidas_disputadas + 1
                              WHERE campeonato_id = :campeonato_id AND time_id = :time_id";
                
                // Time 1 empatou
                $this->db->query($sql_empate, [
                    ':rounds_vencidos' => $roundsTime1,
                    ':rounds_perdidos' => $roundsTime2,
                    ':saldo_rounds' => ($roundsTime1 - $roundsTime2),
                    ':gols_marcados' => $golsTime1,
                    ':gols_sofridos' => $golsTime2,
                    ':saldo_gols' => ($golsTime1 - $golsTime2),
                    ':campeonato_id' => $partida['campeonato_id'],
                    ':time_id' => $time1_id
                ]);
                
                // Time 2 empatou
                $this->db->query($sql_empate, [
                    ':rounds_vencidos' => $roundsTime2,
                    ':rounds_perdidos' => $roundsTime1,
                    ':saldo_rounds' => ($roundsTime2 - $roundsTime1),
                    ':gols_marcados' => $golsTime2,
                    ':gols_sofridos' => $golsTime1,
                    ':saldo_gols' => ($golsTime2 - $golsTime1),
                    ':campeonato_id' => $partida['campeonato_id'],
                    ':time_id' => $time2_id
                ]);
                
            } else {
                // HÃ VENCEDOR: 3 pontos para vencedor, 0 para perdedor
                $vencedorId = $partida['vencedor_id'];
                $perdedorId = ($vencedorId == $time1_id) ? $time2_id : $time1_id;
                $roundsVencedor = ($vencedorId == $time1_id) ? $roundsTime1 : $roundsTime2;
                $roundsPerdedor = ($vencedorId == $time1_id) ? $roundsTime2 : $roundsTime1;
                $golsVencedor = ($vencedorId == $time1_id) ? $golsTime1 : $golsTime2;
                $golsPerdedor = ($vencedorId == $time1_id) ? $golsTime2 : $golsTime1;
                
                // Vencedor
                $sql_vencedor = "UPDATE inscricoes SET 
                                vitorias = vitorias + 1,
                                pontos = pontos + 3,
                                rounds_vencidos = rounds_vencidos + :rounds_vencidos,
                                rounds_perdidos = rounds_perdidos + :rounds_perdidos,
                                saldo_rounds = saldo_rounds + :saldo_rounds,
                                gols_marcados = gols_marcados + :gols_marcados,
                                gols_sofridos = gols_sofridos + :gols_sofridos,
                                saldo_gols = saldo_gols + :saldo_gols,
                                partidas_disputadas = partidas_disputadas + 1
                                WHERE campeonato_id = :campeonato_id AND time_id = :time_id";
                
                $this->db->query($sql_vencedor, [
                    ':rounds_vencidos' => $roundsVencedor,
                    ':rounds_perdidos' => $roundsPerdedor,
                    ':saldo_rounds' => ($roundsVencedor - $roundsPerdedor),
                    ':gols_marcados' => $golsVencedor,
                    ':gols_sofridos' => $golsPerdedor,
                    ':saldo_gols' => ($golsVencedor - $golsPerdedor),
                    ':campeonato_id' => $partida['campeonato_id'],
                    ':time_id' => $vencedorId
                ]);
                
                // Perdedor
                $sql_perdedor = "UPDATE inscricoes SET 
                                derrotas = derrotas + 1,
                                rounds_vencidos = rounds_vencidos + :rounds_vencidos,
                                rounds_perdidos = rounds_perdidos + :rounds_perdidos,
                                saldo_rounds = saldo_rounds + :saldo_rounds,
                                gols_marcados = gols_marcados + :gols_marcados,
                                gols_sofridos = gols_sofridos + :gols_sofridos,
                                saldo_gols = saldo_gols + :saldo_gols,
                                partidas_disputadas = partidas_disputadas + 1
                                WHERE campeonato_id = :campeonato_id AND time_id = :time_id";
                
                $this->db->query($sql_perdedor, [
                    ':rounds_vencidos' => $roundsPerdedor,
                    ':rounds_perdidos' => $roundsVencedor,
                    ':saldo_rounds' => ($roundsPerdedor - $roundsVencedor),
                    ':gols_marcados' => $golsPerdedor,
                    ':gols_sofridos' => $golsVencedor,
                    ':saldo_gols' => ($golsPerdedor - $golsVencedor),
                    ':campeonato_id' => $partida['campeonato_id'],
                    ':time_id' => $perdedorId
                ]);
            }
        } 
        else {
            // Mata-mata ou EliminaÃ§Ã£o Dupla - sem empate
            if (!$partida['vencedor_id']) {
                return;
            }
            
            $vencedorId = $partida['vencedor_id'];
            $perdedorId = ($vencedorId == $time1_id) ? $time2_id : $time1_id;
            $roundsVencedor = ($vencedorId == $time1_id) ? $roundsTime1 : $roundsTime2;
            $roundsPerdedor = ($vencedorId == $time1_id) ? $roundsTime2 : $roundsTime1;
            $golsVencedor = ($vencedorId == $time1_id) ? $golsTime1 : $golsTime2;
            $golsPerdedor = ($vencedorId == $time1_id) ? $golsTime2 : $golsTime1;

            $sql_vencedor = "UPDATE inscricoes SET 
                             vitorias = vitorias + 1, 
                             pontos = pontos + 3, 
                             rounds_vencidos = rounds_vencidos + :rounds_vencidos, 
                             rounds_perdidos = rounds_perdidos + :rounds_perdidos, 
                             saldo_rounds = saldo_rounds + :saldo_rounds,
                             gols_marcados = gols_marcados + :gols_marcados,
                             gols_sofridos = gols_sofridos + :gols_sofridos,
                             saldo_gols = saldo_gols + :saldo_gols,
                             partidas_disputadas = partidas_disputadas + 1 
                             WHERE campeonato_id = :campeonato_id AND time_id = :time_id";
            
            $this->db->query($sql_vencedor, [
                ':rounds_vencidos' => $roundsVencedor,
                ':rounds_perdidos' => $roundsPerdedor,
                ':saldo_rounds' => ($roundsVencedor - $roundsPerdedor),
                ':gols_marcados' => $golsVencedor,
                ':gols_sofridos' => $golsPerdedor,
                ':saldo_gols' => ($golsVencedor - $golsPerdedor),
                ':campeonato_id' => $partida['campeonato_id'],
                ':time_id' => $vencedorId
            ]);
            
            $sql_perdedor = "UPDATE inscricoes SET 
                             derrotas = derrotas + 1, 
                             rounds_vencidos = rounds_vencidos + :rounds_vencidos, 
                             rounds_perdidos = rounds_perdidos + :rounds_perdidos, 
                             saldo_rounds = saldo_rounds + :saldo_rounds,
                             gols_marcados = gols_marcados + :gols_marcados,
                             gols_sofridos = gols_sofridos + :gols_sofridos,
                             saldo_gols = saldo_gols + :saldo_gols,
                             partidas_disputadas = partidas_disputadas + 1 
                             WHERE campeonato_id = :campeonato_id AND time_id = :time_id";
            
            $this->db->query($sql_perdedor, [
                ':rounds_vencidos' => $roundsPerdedor,
                ':rounds_perdidos' => $roundsVencedor,
                ':saldo_rounds' => ($roundsPerdedor - $roundsVencedor),
                ':gols_marcados' => $golsPerdedor,
                ':gols_sofridos' => $golsVencedor,
                ':saldo_gols' => ($golsPerdedor - $golsVencedor),
                ':campeonato_id' => $partida['campeonato_id'],
                ':time_id' => $perdedorId
            ]);
        }
    }

    /**
     * Reverte as estatÃ­sticas das inscriÃ§Ãµes quando faz hard reset
     */
    private function reverterEstatisticasInscricao($partida) {
        $time1_id = $partida['time1_id'];
        $time2_id = $partida['time2_id'];
        $roundsTime1 = $partida['rounds_time1'];
        $roundsTime2 = $partida['rounds_time2'];
        $golsTime1 = $partida['total_gols_time1'] ?? 0;
        $golsTime2 = $partida['total_gols_time2'] ?? 0;
        $ehEmpate = ($partida['empate'] == 1);
        
        $sqlCamp = "SELECT tipo_chaveamento FROM campeonatos WHERE id = :id";
        $camp = $this->db->fetchOne($sqlCamp, ['id' => $partida['campeonato_id']]);
        $tipoCamp = $camp ? $camp['tipo_chaveamento'] : 'mata_mata';
        
        if ($tipoCamp === 'pontos_corridos') {
            if ($ehEmpate) {
                $sql_empate = "UPDATE inscricoes SET 
                              empates = GREATEST(empates - 1, 0),
                              pontos = GREATEST(pontos - 1, 0),
                              rounds_vencidos = GREATEST(rounds_vencidos - :rounds_vencidos, 0),
                              rounds_perdidos = GREATEST(rounds_perdidos - :rounds_perdidos, 0),
                              saldo_rounds = saldo_rounds - :saldo_rounds,
                              gols_marcados = GREATEST(gols_marcados - :gols_marcados, 0),
                              gols_sofridos = GREATEST(gols_sofridos - :gols_sofridos, 0),
                              saldo_gols = saldo_gols - :saldo_gols,
                              partidas_disputadas = GREATEST(partidas_disputadas - 1, 0)
                              WHERE campeonato_id = :campeonato_id AND time_id = :time_id";
                
                $this->db->query($sql_empate, [
                    ':rounds_vencidos' => $roundsTime1,
                    ':rounds_perdidos' => $roundsTime2,
                    ':saldo_rounds' => ($roundsTime1 - $roundsTime2),
                    ':gols_marcados' => $golsTime1,
                    ':gols_sofridos' => $golsTime2,
                    ':saldo_gols' => ($golsTime1 - $golsTime2),
                    ':campeonato_id' => $partida['campeonato_id'],
                    ':time_id' => $time1_id
                ]);
                
                $this->db->query($sql_empate, [
                    ':rounds_vencidos' => $roundsTime2,
                    ':rounds_perdidos' => $roundsTime1,
                    ':saldo_rounds' => ($roundsTime2 - $roundsTime1),
                    ':gols_marcados' => $golsTime2,
                    ':gols_sofridos' => $golsTime1,
                    ':saldo_gols' => ($golsTime2 - $golsTime1),
                    ':campeonato_id' => $partida['campeonato_id'],
                    ':time_id' => $time2_id
                ]);
            } else {
                $vencedorId = $partida['vencedor_id'];
                $perdedorId = ($vencedorId == $time1_id) ? $time2_id : $time1_id;
                $roundsVencedor = ($vencedorId == $time1_id) ? $roundsTime1 : $roundsTime2;
                $roundsPerdedor = ($vencedorId == $time1_id) ? $roundsTime2 : $roundsTime1;
                $golsVencedor = ($vencedorId == $time1_id) ? $golsTime1 : $golsTime2;
                $golsPerdedor = ($vencedorId == $time1_id) ? $golsTime2 : $golsTime1;
                
                $sql_vencedor = "UPDATE inscricoes SET 
                                vitorias = GREATEST(vitorias - 1, 0),
                                pontos = GREATEST(pontos - 3, 0),
                                rounds_vencidos = GREATEST(rounds_vencidos - :rounds_vencidos, 0),
                                rounds_perdidos = GREATEST(rounds_perdidos - :rounds_perdidos, 0),
                                saldo_rounds = saldo_rounds - :saldo_rounds,
                                gols_marcados = GREATEST(gols_marcados - :gols_marcados, 0),
                                gols_sofridos = GREATEST(gols_sofridos - :gols_sofridos, 0),
                                saldo_gols = saldo_gols - :saldo_gols,
                                partidas_disputadas = GREATEST(partidas_disputadas - 1, 0)
                                WHERE campeonato_id = :campeonato_id AND time_id = :time_id";
                
                $this->db->query($sql_vencedor, [
                    ':rounds_vencidos' => $roundsVencedor,
                    ':rounds_perdidos' => $roundsPerdedor,
                    ':saldo_rounds' => ($roundsVencedor - $roundsPerdedor),
                    ':gols_marcados' => $golsVencedor,
                    ':gols_sofridos' => $golsPerdedor,
                    ':saldo_gols' => ($golsVencedor - $golsPerdedor),
                    ':campeonato_id' => $partida['campeonato_id'],
                    ':time_id' => $vencedorId
                ]);
                
                $sql_perdedor = "UPDATE inscricoes SET 
                                derrotas = GREATEST(derrotas - 1, 0),
                                rounds_vencidos = GREATEST(rounds_vencidos - :rounds_vencidos, 0),
                                rounds_perdidos = GREATEST(rounds_perdidos - :rounds_perdidos, 0),
                                saldo_rounds = saldo_rounds - :saldo_rounds,
                                gols_marcados = GREATEST(gols_marcados - :gols_marcados, 0),
                                gols_sofridos = GREATEST(gols_sofridos - :gols_sofridos, 0),
                                saldo_gols = saldo_gols - :saldo_gols,
                                partidas_disputadas = GREATEST(partidas_disputadas - 1, 0)
                                WHERE campeonato_id = :campeonato_id AND time_id = :time_id";
                
                $this->db->query($sql_perdedor, [
                    ':rounds_vencidos' => $roundsPerdedor,
                    ':rounds_perdidos' => $roundsVencedor,
                    ':saldo_rounds' => ($roundsPerdedor - $roundsVencedor),
                    ':gols_marcados' => $golsPerdedor,
                    ':gols_sofridos' => $golsVencedor,
                    ':saldo_gols' => ($golsPerdedor - $golsVencedor),
                    ':campeonato_id' => $partida['campeonato_id'],
                    ':time_id' => $perdedorId
                ]);
            }
        } else {
            // Mata-mata (mesmo cÃ³digo com gols)
            if (!$partida['vencedor_id']) return;
            
            $vencedorId = $partida['vencedor_id'];
            $perdedorId = ($vencedorId == $time1_id) ? $time2_id : $time1_id;
            $roundsVencedor = ($vencedorId == $time1_id) ? $roundsTime1 : $roundsTime2;
            $roundsPerdedor = ($vencedorId == $time1_id) ? $roundsTime2 : $roundsTime1;
            $golsVencedor = ($vencedorId == $time1_id) ? $golsTime1 : $golsTime2;
            $golsPerdedor = ($vencedorId == $time1_id) ? $golsTime2 : $golsTime1;

            $sql_vencedor = "UPDATE inscricoes SET 
                             vitorias = GREATEST(vitorias - 1, 0), 
                             pontos = GREATEST(pontos - 3, 0), 
                             rounds_vencidos = GREATEST(rounds_vencidos - :rounds_vencidos, 0), 
                             rounds_perdidos = GREATEST(rounds_perdidos - :rounds_perdidos, 0), 
                             saldo_rounds = saldo_rounds - :saldo_rounds,
                             gols_marcados = GREATEST(gols_marcados - :gols_marcados, 0),
                             gols_sofridos = GREATEST(gols_sofridos - :gols_sofridos, 0),
                             saldo_gols = saldo_gols - :saldo_gols,
                             partidas_disputadas = GREATEST(partidas_disputadas - 1, 0) 
                             WHERE campeonato_id = :campeonato_id AND time_id = :time_id";
            
            $this->db->query($sql_vencedor, [
                ':rounds_vencidos' => $roundsVencedor,
                ':rounds_perdidos' => $roundsPerdedor,
                ':saldo_rounds' => ($roundsVencedor - $roundsPerdedor),
                ':gols_marcados' => $golsVencedor,
                ':gols_sofridos' => $golsPerdedor,
                ':saldo_gols' => ($golsVencedor - $golsPerdedor),
                ':campeonato_id' => $partida['campeonato_id'],
                ':time_id' => $vencedorId
            ]);
            
            $sql_perdedor = "UPDATE inscricoes SET 
                             derrotas = GREATEST(derrotas - 1, 0), 
                             rounds_vencidos = GREATEST(rounds_vencidos - :rounds_vencidos, 0), 
                             rounds_perdidos = GREATEST(rounds_perdidos - :rounds_perdidos, 0), 
                             saldo_rounds = saldo_rounds - :saldo_rounds,
                             gols_marcados = GREATEST(gols_marcados - :gols_marcados, 0),
                             gols_sofridos = GREATEST(gols_sofridos - :gols_sofridos, 0),
                             saldo_gols = saldo_gols - :saldo_gols,
                             partidas_disputadas = GREATEST(partidas_disputadas - 1, 0) 
                             WHERE campeonato_id = :campeonato_id AND time_id = :time_id";
            
            $this->db->query($sql_perdedor, [
                ':rounds_vencidos' => $roundsPerdedor,
                ':rounds_perdidos' => $roundsVencedor,
                ':saldo_rounds' => ($roundsPerdedor - $roundsVencedor),
                ':gols_marcados' => $golsPerdedor,
                ':gols_sofridos' => $golsVencedor,
                ':saldo_gols' => ($golsPerdedor - $golsVencedor),
                ':campeonato_id' => $partida['campeonato_id'],
                ':time_id' => $perdedorId
            ]);
        }
    }

    // =========================================================================
    // ðŸ”§ HELPERS E ROTINAS DE ROUND
    // =========================================================================

    /**
     * Adicionar round Ã  partida
     */
    public function adicionarRound($partidaId, $dados) {
        try {
            $sql = "INSERT INTO rounds (partida_id, numero_round, vencedor_id, duracao_segundos, kills_time1, kills_time2, pontos_time1, pontos_time2, observacoes) 
                    VALUES (:p_id, :n_r, :v_id, :dur, :k1, :k2, :p1, :p2, :obs)";
            $this->db->query($sql, [
                ':p_id' => $partidaId,
                ':n_r' => $dados['numero_round'],
                ':v_id' => $dados['vencedor_id'] ?? null,
                ':dur' => $dados['duracao_segundos'] ?? null,
                ':k1' => $dados['kills_time1'] ?? 0,
                ':k2' => $dados['kills_time2'] ?? 0,
                ':p1' => $dados['pontos_time1'] ?? 0,
                ':p2' => $dados['pontos_time2'] ?? 0,
                ':obs' => $dados['observacoes'] ?? null
            ]);
            
            return [
                'sucesso' => true,
                'mensagem' => 'Round adicionado com sucesso!'
            ];
        } catch (Exception $e) {
            return [
                'sucesso' => false,
                'erro' => 'Erro ao adicionar round: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Registra ou atualiza resultado de um round
     */
    public function registrarResultadoRound($partidaId, $numeroRound, $vencedorId = null, $golsTime1 = 0, $golsTime2 = 0, $obs = null) {
        try {
            // 1. ValidaÃ§Ã£o de inputs
            $partidaId = filter_var($partidaId, FILTER_VALIDATE_INT);
            $numeroRound = filter_var($numeroRound, FILTER_VALIDATE_INT);
            $vencedorId = ($vencedorId === null || $vencedorId === 0)
                ? null
                : filter_var($vencedorId, FILTER_VALIDATE_INT);
            $golsTime1 = filter_var($golsTime1, FILTER_VALIDATE_INT) ?: 0;
            $golsTime2 = filter_var($golsTime2, FILTER_VALIDATE_INT) ?: 0;

            if (!$partidaId || !$numeroRound) {
                return ['sucesso' => false, 'erro' => 'Dados invÃ¡lidos fornecidos.'];
            }

            // 2. Verifica se jÃ¡ existe um round registrado
            $sqlVerifica = "SELECT id FROM rounds WHERE partida_id = :pid AND numero_round = :nr LIMIT 1";
            $roundExistente = $this->db->fetchOne($sqlVerifica, [':pid' => $partidaId, ':nr' => $numeroRound]);

            // 3. Prepara dados
            $dadosRound = [
                'vencedor_id' => $vencedorId, // pode ser NULL (empate)
                'gols_time1' => $golsTime1,
                'gols_time2' => $golsTime2,
                'observacoes' => $obs ? trim(htmlspecialchars($obs, ENT_QUOTES, 'UTF-8')) : null
            ];

            // 4. UPDATE ou INSERT
            if ($roundExistente) {
                $this->db->update('rounds', $dadosRound, "id = :id", [':id' => $roundExistente['id']]);
                $roundId = $roundExistente['id'];
                error_log("âœ… Round {$numeroRound} ATUALIZADO (ID: {$roundId})");
            } else {
                $dadosRound['partida_id'] = $partidaId;
                $dadosRound['numero_round'] = $numeroRound;
                $roundId = $this->db->insert('rounds', $dadosRound);
                error_log("âœ… Round {$numeroRound} CRIADO (ID: {$roundId})");
            }

            // 5. Recalcula totais
            $this->recalcularTotaisPartida($partidaId);
            $this->recalcularPlacarRounds($partidaId);

            return [
                'sucesso' => true,
                'id' => $roundId,
                'mensagem' => "Round {$numeroRound} registrado com sucesso."
            ];

        } catch (Exception $e) {
            error_log("âŒ Erro ao registrar round {$numeroRound} para partida {$partidaId}: " . $e->getMessage());
            return ['sucesso' => false, 'erro' => "Erro ao processar round {$numeroRound}. Tente novamente."];
        }
    }

    /**
     * Recalcula o placar de rounds vencidos
     */
    private function recalcularPlacarRounds($partidaId) {
        try {
            // Busca informaÃ§Ãµes da partida
            $partida = $this->findById($partidaId);
            if (!$partida) return false;
            
            // Conta rounds vencidos por cada time
            $sqlRounds = "SELECT vencedor_id, COUNT(*) as total 
                          FROM rounds 
                          WHERE partida_id = :pid AND vencedor_id IS NOT NULL
                          GROUP BY vencedor_id";
            
            $resultados = $this->db->fetchAll($sqlRounds, [':pid' => $partidaId]);
            
            $roundsTime1 = 0;
            $roundsTime2 = 0;
            
            foreach ($resultados as $r) {
                if ($r['vencedor_id'] == $partida['time1_id']) {
                    $roundsTime1 = $r['total'];
                } elseif ($r['vencedor_id'] == $partida['time2_id']) {
                    $roundsTime2 = $r['total'];
                }
            }
            
            // Atualiza a tabela partidas
            $this->db->update('partidas', [
                'rounds_time1' => $roundsTime1,
                'rounds_time2' => $roundsTime2
            ], "id = :id", ['id' => $partidaId]);
            
            error_log("âœ… Placar recalculado: {$roundsTime1} x {$roundsTime2}");
            
            return true;
        } catch (Exception $e) {
            error_log("âŒ Erro ao recalcular placar da partida {$partidaId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Recalcula os totais de gols da partida baseado nos rounds
     */
    private function recalcularTotaisPartida($partidaId) {
        try {
            $sql = "SELECT 
                        COALESCE(SUM(gols_time1), 0) as total_gols_time1,
                        COALESCE(SUM(gols_time2), 0) as total_gols_time2
                    FROM rounds 
                    WHERE partida_id = :pid";
            
            $totais = $this->db->fetchOne($sql, [':pid' => $partidaId]);
            
            if ($totais) {
                $this->db->update('partidas', [
                    'total_gols_time1' => $totais['total_gols_time1'],
                    'total_gols_time2' => $totais['total_gols_time2']
                ], "id = :id", ['id' => $partidaId]);
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Erro ao recalcular totais da partida {$partidaId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Helper: usado apenas para torneios Grupo + Mata-Mata
     */
    private function tentarPreencherMataMataSeGruposConcluidos(array $partida): void {
        try {
            if (!empty($partida['bracket_type']) && $partida['bracket_type'] === 'grupo') {
                error_log("HOOK gruposâžœmata-mata: tentando preencher (camp {$partida['campeonato_id']}, partida {$partida['id']})");
                $camp = new Campeonato();
                $camp->verificarEPreencherMataMata((int)$partida['campeonato_id']);
            }
        } catch (Exception $e) {
            error_log("Erro no hook gruposâžœmata-mata (Partida {$partida['id']}): " . $e->getMessage());
        }
    }
    
    /**
     * Busca os perdedores das semifinais de um campeonato
     */
    private function buscarPerdedoresSemifinais($campeonatoId) {
        try {
            $sql = "
                SELECT 
                    p.id as partida_id,
                    p.time1_id,
                    p.time2_id,
                    p.vencedor_id,
                    p.rounds_time1,
                    p.rounds_time2,
                    CASE 
                        WHEN p.vencedor_id = p.time1_id THEN p.time2_id
                        WHEN p.vencedor_id = p.time2_id THEN p.time1_id
                        ELSE NULL
                    END as time_perdedor_id
                FROM partidas p
                WHERE p.campeonato_id = ?
                AND p.status = 'finalizada'
                AND p.vencedor_id IS NOT NULL
                AND p.round_number = (
                    SELECT MAX(round_number) - 1 
                    FROM partidas 
                    WHERE campeonato_id = ? 
                    AND grupo != 'terceiro_lugar'
                )
                AND p.grupo != 'terceiro_lugar'
                HAVING time_perdedor_id IS NOT NULL
            ";
            
            $stmt = $this->db->query($sql, [$campeonatoId, $campeonatoId]);
            $perdedores = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Formatar resultado
            $resultado = [];
            foreach ($perdedores as $perdedor) {
                if ($perdedor['time_perdedor_id']) {
                    $resultado[] = [
                        'partida_id' => $perdedor['partida_id'],
                        'time_id' => $perdedor['time_perdedor_id']
                    ];
                }
            }
            
            return $resultado;
            
        } catch (Exception $e) {
            error_log("Erro ao buscar perdedores das semifinais: " . $e->getMessage());
            return [];
        }
    }

    // =========================================================================
    // ðŸ—‘ï¸ ADMINISTRAÃ‡ÃƒO E RESET
    // =========================================================================

    /**
     * Cancelar partida
     */
    public function cancelar($id, $motivo = '') {
        try {
            $this->db->update($this->table, [
                'status' => 'cancelada',
                'observacoes' => $motivo
            ], "id = :id", ['id' => $id]);
            
            return [
                'sucesso' => true,
                'mensagem' => 'Partida cancelada com sucesso!'
            ];
        } catch (Exception $e) {
            return [
                'sucesso' => false,
                'erro' => 'Erro ao cancelar partida: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Registrar WO (Walk Over)
     */
    public function registrarWO($partidaId, $timeWoId, $motivo) {
        try {
            $partida = $this->db->fetchOne("SELECT * FROM {$this->table} WHERE id = :id", ['id' => $partidaId]);
            if (!$partida) {
                throw new Exception("Partida nÃ£o encontrada para WO.");
            }
            
            $vencedorId = $timeWoId == $partida['time1_id'] ? $partida['time2_id'] : $partida['time1_id'];
            
            $this->db->update($this->table, [
                'status' => 'wo',
                'wo_time_id' => $timeWoId,
                'motivo_wo' => $motivo,
                'vencedor_id' => $vencedorId,
                'rounds_time1' => $vencedorId == $partida['time1_id'] ? 2 : 0,
                'rounds_time2' => $vencedorId == $partida['time2_id'] ? 2 : 0,
                'resultado_confirmado' => 1
            ], "id = :id", ['id' => $partidaId]);
            
            $this->atualizarEstatisticasInscricao($partidaId);
            // Novo: garantir geraÃ§Ã£o do mata-mata mesmo em WO de grupos
            $partida = $this->db->fetchOne("SELECT * FROM {$this->table} WHERE id = :id", ['id' => $partidaId]);
            $this->tentarPreencherMataMataSeGruposConcluidos($partida);
            
            $perdedorId = $timeWoId;
            $campeonato = new Campeonato();
            $campeonato->avancarVencedor($partidaId, $vencedorId, $perdedorId);
            
            return [
                'sucesso' => true,
                'mensagem' => 'WO registrado com sucesso!'
            ];
        } catch (Exception $e) {
            return [
                'sucesso' => false,
                'erro' => 'Erro ao registrar WO: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Hard Reset - Apaga TUDO da partida e volta ao estado inicial
     * âš ï¸ APENAS PARA ADMINISTRADORES
     */
    public function hardResetPartida($partidaId) {
        try {
            $db = $this->db;
            
            // 1. Busca a partida
            $partida = $this->findById($partidaId);
            if (!$partida) {
                return [
                    'sucesso' => false,
                    'erro' => 'Partida nÃ£o encontrada.'
                ];
            }
            
            // 2. Reverter EstatÃ­sticas
            $this->reverterEstatisticasInscricao($partida);

            // 3. DELETA ARQUIVOS FÃSICOS DE EVIDÃŠNCIAS
            $sqlEvidencias = "SELECT url FROM evidencias WHERE partida_id = :pid";
            $evidencias = $db->fetchAll($sqlEvidencias, [':pid' => $partidaId]);
            
            $arquivosDeletados = 0;
            foreach ($evidencias as $ev) {
                if (!empty($ev['url'])) {
                    $caminhos = [
                        $_SERVER['DOCUMENT_ROOT'] . parse_url($ev['url'], PHP_URL_PATH),
                        __DIR__ . '/../../uploads/evidencias/' . basename($ev['url']),
                        (defined('UPLOAD_EVIDENCIAS') ? UPLOAD_EVIDENCIAS : '') . basename($ev['url']),
                        '/home/blaiddsc/public_html/arena/public/uploads/evidencias/' . basename($ev['url'])
                    ];
                    
                    foreach ($caminhos as $caminho) {
                        if ($caminho && file_exists($caminho) && is_file($caminho)) {
                            if (@unlink($caminho)) {
                                $arquivosDeletados++;
                                break;
                            }
                        }
                    }
                }
            }
            
            // 4. DELETA TODOS OS DADOS DO BANCO
            $db->execute("DELETE FROM partida_chat_mensagens WHERE partida_id = :pid", [':pid' => $partidaId]);
            $db->execute("DELETE FROM estatisticas_jogador_partida WHERE partida_id = :pid", [':pid' => $partidaId]);
            $db->execute("DELETE FROM evidencias WHERE partida_id = :pid", [':pid' => $partidaId]);
            $db->execute("DELETE FROM contestacoes WHERE partida_id = :pid", [':pid' => $partidaId]);
            $db->execute("DELETE FROM confirmacoes_resultado WHERE partida_id = :pid", [':pid' => $partidaId]);
            $db->execute("DELETE FROM rounds WHERE partida_id = :pid", [':pid' => $partidaId]);
            $db->execute("DELETE FROM suporte_tickets WHERE partida_id = :pid", [':pid' => $partidaId]);
            
            // 5. RESETA A PARTIDA
            $this->db->update('partidas', [
                'status' => 'agendada',
                'rounds_time1' => 0,
                'rounds_time2' => 0,
                'total_gols_time1' => 0,
                'total_gols_time2' => 0,
                'vencedor_id' => null,
                'empate' => 0,
                'time1_confirmou' => 0,
                'time2_confirmou' => 0,
                'data_confirmacao_time1' => null,
                'data_confirmacao_time2' => null,
                'resultado_confirmado' => 0,
                'wo_time_id' => null,
                'motivo_wo' => null,
                'observacoes' => null
            ], "id = :id", ['id' => $partidaId]);
            
            // 6. Log da aÃ§Ã£o
            try {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                
                $usuarioId = $_SESSION['usuario']['id'] ?? null;
                if ($usuarioId) {
                    $sqlLog = "INSERT INTO logs_auditoria 
                              (usuario_id, acao, descricao, data_hora) 
                              VALUES 
                              (:uid, 'HARD_RESET_PARTIDA', :desc, NOW())";
                    
                    $db->execute($sqlLog, [
                        ':uid' => $usuarioId,
                        ':desc' => "Hard Reset da partida #{$partidaId}. Arquivos deletados: {$arquivosDeletados}"
                    ]);
                }
            } catch (Exception $e) {
                error_log("Aviso: NÃ£o foi possÃ­vel registrar log do Hard Reset: " . $e->getMessage());
            }
            
            return [
                'sucesso' => true,
                'mensagem' => "ðŸ’£ Hard Reset completo! Partida #{$partidaId} resetada com sucesso. {$arquivosDeletados} arquivo(s) de evidÃªncia deletado(s)."
            ];
            
        } catch (Exception $e) {
            error_log("âŒ Erro no Hard Reset da partida #{$partidaId}: " . $e->getMessage());
            return [
                'sucesso' => false,
                'erro' => 'Erro ao resetar partida: ' . $e->getMessage()
            ];
        }
    }
}
?>