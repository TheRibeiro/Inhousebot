# ✅ Checklist de Implementação - Perfil do Jogador

## 📋 Como Usar Este Checklist

Este é um checklist completo e **imprimível** para acompanhar a implementação do redesign do perfil.

- ✅ = Concluído
- 🔄 = Em andamento
- ⏸️ = Pausado
- ❌ = Bloqueado
- ⏭️ = Pulado (não necessário)

---

## 🎯 FASE 0: Preparação (1-2 dias)

### Ambiente e Ferramentas
- [ ] Ambiente de desenvolvimento configurado
- [ ] MySQL/MariaDB instalado e funcionando
- [ ] PHP configurado (versão 7.4+ recomendada)
- [ ] Editor de código (VS Code, PHPStorm, etc.)
- [ ] Navegador com DevTools
- [ ] Postman/Insomnia para testar API
- [ ] Git configurado para versionamento

### Documentação
- [ ] Lido INICIO-RAPIDO.md
- [ ] Lido README.md
- [ ] Lido 00-RESUMO-EXECUTIVO.md
- [ ] Entendido DIAGRAMAS-VISUAIS.md
- [ ] Documentos específicos marcados para referência

### Planejamento
- [ ] Definido escopo inicial (quais features implementar)
- [ ] Definido timeline de implementação
- [ ] Alocado time/pessoas para cada parte
- [ ] Criado repositório Git
- [ ] Setup de branches (main, develop, features)

---

## 🗄️ FASE 1: Banco de Dados (3-5 dias)

### Preparação
- [ ] Backup do banco de dados atual
- [ ] Schema atual documentado
- [ ] Plano de rollback definido

### Tabelas Principais
- [ ] `players` - Campos adicionais criados
  - [ ] main_position
  - [ ] mmr_variation
  - [ ] profile_visibility
  - [ ] total_matches_played
  - [ ] total_wins, total_losses
  - [ ] mvp_count
  - [ ] current_winstreak, best_winstreak
  - [ ] last_match_at

### Tabelas Novas
- [ ] `player_stats` criada
  - [ ] Índices adicionados
  - [ ] Constraint UNIQUE (player_id, position, period)
  - [ ] Valores padrão configurados

- [ ] `player_position_preferences` criada
  - [ ] Índices adicionados
  - [ ] Constraints UNIQUE

- [ ] `player_settings` criada
  - [ ] Valores padrão configurados
  - [ ] Relacionamento com players

- [ ] `achievements_definitions` criada
  - [ ] Índices adicionados
  - [ ] achievement_key UNIQUE

- [ ] `player_achievements` criada
  - [ ] Relacionamentos configurados
  - [ ] UNIQUE (player_id, achievement_id)

- [ ] `player_equipped_achievements` criada
  - [ ] Foreign keys configuradas
  - [ ] ON DELETE SET NULL

- [ ] `player_reputation` criada
  - [ ] Campos de feedback
  - [ ] reputation_score com default 50

- [ ] `match_player_performance` criada
  - [ ] UNIQUE (match_id, player_id)
  - [ ] Todos os campos de stats

- [ ] `match_mvp_votes` criada
  - [ ] UNIQUE (match_id, voter_player_id)
  - [ ] Foreign keys

- [ ] `match_player_feedback` criada
  - [ ] ENUM feedback_type configurado
  - [ ] UNIQUE constraint correto

### Extensões da Tabela Matches
- [ ] `matches` - Campos adicionados
  - [ ] mvp_player_id
  - [ ] mvp_vote_count
  - [ ] Foreign key para players

### População Inicial
- [ ] Conquistas básicas inseridas (mínimo 20)
- [ ] player_stats inicializado para jogadores existentes
- [ ] player_settings criado para jogadores existentes
- [ ] player_reputation criado para jogadores existentes
- [ ] player_equipped_achievements criado (vazio)

### Testes de Banco
- [ ] Queries de teste executadas
- [ ] Performance testada (EXPLAIN em queries complexas)
- [ ] Integridade referencial verificada
- [ ] Índices otimizados

---

## 🌐 FASE 2: API Backend (5-7 dias)

### Estrutura Base
- [ ] Estrutura de pastas da API criada
- [ ] Sistema de roteamento configurado
- [ ] Middleware de autenticação (JWT)
- [ ] Middleware de CORS
- [ ] Middleware de rate limiting
- [ ] Handler de erros centralizado

### Endpoints de Perfil
- [ ] `GET /api/profile/{id}` implementado
  - [ ] Validação de permissões
  - [ ] Query otimizada (JOINs)
  - [ ] JSON de resposta formatado
  - [ ] Testado com Postman

- [ ] `GET /api/profile/{id}/matches` implementado
  - [ ] Paginação funcionando
  - [ ] Filtros (posição, período) funcionando
  - [ ] Performance otimizada
  - [ ] Testado com múltiplos cenários

- [ ] `GET /api/profile/{id}/stats` implementado
  - [ ] Filtro de posição funcionando
  - [ ] Filtro de período funcionando
  - [ ] Atributos do radar calculados
  - [ ] Testado

- [ ] `GET /api/profile/{id}/achievements` implementado
  - [ ] Retorna unlocked + locked
  - [ ] Progresso calculado corretamente
  - [ ] Filtros funcionando
  - [ ] Testado

- [ ] `POST /api/profile/{id}/achievements/equip` implementado
  - [ ] Validações corretas
  - [ ] Apenas conquistas desbloqueadas
  - [ ] Atualiza banco corretamente
  - [ ] Testado

- [ ] `GET /api/profile/{id}/settings` implementado
  - [ ] Apenas próprio jogador ou admin
  - [ ] Retorna todos os settings
  - [ ] Testado

- [ ] `PUT /api/profile/{id}/settings` implementado
  - [ ] Validações de posição
  - [ ] Validações de valores
  - [ ] Atualiza corretamente
  - [ ] Testado

- [ ] `GET /api/profile/{id}/reputation` implementado
  - [ ] Feedbacks negativos ocultos (se não for próprio)
  - [ ] Score calculado
  - [ ] Testado

### Endpoints de Matches
- [ ] `GET /api/matches/{id}` implementado
  - [ ] Retorna detalhes completos
  - [ ] Players com stats
  - [ ] Testado

- [ ] `POST /api/matches/{id}/mvp-vote` implementado
  - [ ] Validações (período, já votou, etc.)
  - [ ] Insere voto
  - [ ] Testado

- [ ] `POST /api/matches/{id}/feedback` implementado
  - [ ] Validações de tipo de feedback
  - [ ] Atualiza reputação
  - [ ] Testado

- [ ] `GET /api/matches/{id}/draft` implementado
  - [ ] Retorna fluxo ABBAABBA
  - [ ] Testado

### Endpoint de Conquistas Global
- [ ] `GET /api/achievements` implementado
  - [ ] Retorna catálogo completo
  - [ ] Filtros funcionando
  - [ ] Testado

### Testes de API
- [ ] Todos endpoints testados individualmente
- [ ] Testes de integração entre endpoints
- [ ] Testes de error handling (400, 403, 404, 500)
- [ ] Testes de rate limiting
- [ ] Documentação de API atualizada

---

## ⚖️ FASE 3: Lógica de Negócio (4-6 dias)

### Cálculos de MMR
- [ ] `calculateMMR()` implementado
  - [ ] Fórmula Elo adaptada
  - [ ] K-factor configurável
  - [ ] Ajuste por diferença de MMR
  - [ ] Limites (±10 a ±30) aplicados
  - [ ] Testado com dados simulados

- [ ] `updatePlayerLeague()` implementado
  - [ ] Thresholds de liga corretos
  - [ ] Atualiza league_tier e division
  - [ ] Verifica conquistas de liga
  - [ ] Testado

### Cálculos de Performance Rating
- [ ] `calculateLinePlayerRating()` implementado
  - [ ] Fórmula com pesos corretos
  - [ ] Clamp 0-10
  - [ ] Testado

- [ ] `calculateGoalkeeperRating()` implementado
  - [ ] Fórmula específica para GK
  - [ ] Clean sheet bonus
  - [ ] Testado

- [ ] `getRatingLabel()` implementado
  - [ ] Labels corretos (Excelente, Bom, etc.)
  - [ ] Testado

### Atualização de Stats
- [ ] `updatePlayerStatsAfterMatch()` implementado
  - [ ] Incrementa todas as stats
  - [ ] Atualiza season e all_time
  - [ ] Atualiza overall e posição específica
  - [ ] Testado

- [ ] `recalculateAverages()` implementado
  - [ ] Winrate calculado
  - [ ] Médias por partida calculadas
  - [ ] Goal participation calculado
  - [ ] Testado

- [ ] `updateAverageRating()` implementado
  - [ ] Média correta
  - [ ] Testado

### Atributos do Radar
- [ ] `calculateRadarAttributes()` implementado
  - [ ] 7 atributos calculados
  - [ ] Normalização 0-100 funcionando
  - [ ] Testado

- [ ] `updateRadarAttributes()` implementado
  - [ ] Atualiza player_stats
  - [ ] Testado

### Sistema de Reputação
- [ ] `calculateReputationScore()` implementado
  - [ ] Fórmula com pesos corretos
  - [ ] Clamp 0-100
  - [ ] Testado

- [ ] `processFeedback()` implementado
  - [ ] Validações corretas
  - [ ] Incrementa contadores
  - [ ] Recalcula score
  - [ ] Testado

### Sistema de Winstreak
- [ ] `updateWinstreak()` implementado
  - [ ] Lógica positiva/negativa correta
  - [ ] Atualiza best_winstreak
  - [ ] Testado

### Sistema de MVP
- [ ] `processMatchMVP()` implementado
  - [ ] Conta votos corretamente
  - [ ] Atualiza tables corretas
  - [ ] Incrementa mvp_count
  - [ ] Verifica conquistas
  - [ ] Testado

- [ ] Cron job configurado
  - [ ] Executa a cada minuto
  - [ ] Processa MVPs pendentes
  - [ ] Log de execução

### Sistema de Conquistas
- [ ] `checkAndUnlockAchievements()` implementado
  - [ ] Verifica todos os tipos
  - [ ] Insere em player_achievements
  - [ ] Atualiza progresso
  - [ ] Notifica jogador
  - [ ] Testado

- [ ] Funções auxiliares implementadas
  - [ ] `checkMultiPositionRequirement()`
  - [ ] `checkCleanRecordStreak()`
  - [ ] `checkCustomAchievement()`
  - [ ] Todas testadas

- [ ] Notificações configuradas
  - [ ] Discord webhook funcionando
  - [ ] Frontend toast funcionando

### Validações
- [ ] `validateEquipAchievements()` implementado
- [ ] `validateSettings()` implementado
- [ ] Todas validações testadas

### Fluxo Completo Pós-Partida
- [ ] Integração completa testada
- [ ] Partida → Stats → MMR → Liga → Conquistas
- [ ] Performance medida e otimizada

---

## 🎨 FASE 4: Design System Frontend (2-3 dias)

### CSS - Variáveis e Base
- [ ] `design-system.css` criado
  - [ ] Variáveis de cores definidas
  - [ ] Variáveis de tipografia
  - [ ] Variáveis de espaçamento
  - [ ] Variáveis de sombras
  - [ ] Variáveis de transições
  - [ ] Reset CSS aplicado
  - [ ] Utilitários criados

### CSS - Componentes
- [ ] `components.css` criado
  - [ ] .card e variações
  - [ ] .badge e variações
  - [ ] .btn e variações
  - [ ] .tabs funcionando
  - [ ] .progress-bar animado
  - [ ] .tooltip funcionando
  - [ ] .skeleton shimmer
  - [ ] .toast e .toast-container
  - [ ] .modal e .modal-overlay

### CSS - Perfil
- [ ] `profile.css` criado
  - [ ] .profile-hero
  - [ ] .profile-avatar com hover
  - [ ] .profile-league-badge
  - [ ] .equipped-achievements
  - [ ] .overview-grid
  - [ ] .winrate-by-position
  - [ ] .match-card
  - [ ] .achievement-card
  - [ ] Raridades de conquistas
  - [ ] Media queries (responsividade)

### Testes de CSS
- [ ] Testado em Chrome
- [ ] Testado em Firefox
- [ ] Testado em Safari (se aplicável)
- [ ] Testado em diferentes resoluções
- [ ] Responsividade mobile verificada
- [ ] Responsividade tablet verificada

---

## 💻 FASE 5: JavaScript Frontend (4-6 dias)

### Estrutura de Arquivos
- [ ] Pasta /js criada
- [ ] Subpastas (utils, components) criadas

### API Client
- [ ] `api.js` criado
  - [ ] Classe API com get/post/put
  - [ ] Tratamento de erros
  - [ ] JWT token gerenciado
  - [ ] ProfileAPI com todos os métodos
  - [ ] Testado

### Utilitários
- [ ] `formatters.js` criado
  - [ ] formatNumber()
  - [ ] formatDate()
  - [ ] formatPercentage()
  - [ ] Testados

- [ ] `toast.js` criado
  - [ ] Classe Toast
  - [ ] show(), success(), error(), warning()
  - [ ] Auto-dismiss funcionando
  - [ ] Testado

- [ ] `charts.js` criado (se usar Chart.js)
  - [ ] Função para radar chart
  - [ ] Função para outros gráficos
  - [ ] Testadas

### Lógica Principal
- [ ] `profile.js` criado
  - [ ] Classe ProfilePage
  - [ ] init() funcionando
  - [ ] loadProfile() com skeleton
  - [ ] renderHero() completo
  - [ ] renderOverview() completo
  - [ ] setupTabs() funcionando
  - [ ] loadTab() com routing
  - [ ] Testado

### Componentes por Aba
- [ ] Aba Resumo
  - [ ] Cards de stats renderizados
  - [ ] Winrate por posição com barras animadas
  - [ ] Sequência recente com chips
  - [ ] Testado

- [ ] Aba Histórico
  - [ ] loadMatches() implementado
  - [ ] Filtros funcionando
  - [ ] Paginação funcionando
  - [ ] renderMatchCard() completo
  - [ ] Modais de detalhes
  - [ ] Testado

- [ ] Aba Estatísticas
  - [ ] loadStats() implementado
  - [ ] Gráficos renderizados
  - [ ] Radar chart funcionando
  - [ ] Filtros funcionando
  - [ ] Testado

- [ ] Aba Conquistas
  - [ ] loadAchievements() implementado
  - [ ] Grade renderizada
  - [ ] Locked vs unlocked visual correto
  - [ ] Modal de detalhes
  - [ ] Equipar conquistas funcionando
  - [ ] Testado

- [ ] Aba Configurações
  - [ ] loadSettings() implementado
  - [ ] Formulário renderizado
  - [ ] Validações client-side
  - [ ] Salvar funcionando
  - [ ] Dirty state detectado
  - [ ] Testado

### Microinterações
- [ ] Animações de entrada (fade-in, slide-in)
- [ ] Hover states funcionando
- [ ] Loading states (skeleton)
- [ ] Transições suaves entre abas
- [ ] Count-up animation em números grandes
- [ ] Progress bar fill animation

### Testes de JavaScript
- [ ] Sem erros no console
- [ ] Todas funcionalidades testadas
- [ ] Performance aceitável
- [ ] Memory leaks verificados

---

## 📄 FASE 6: HTML e Integração (2-3 dias)

### Página Principal
- [ ] `profile.php` criado
  - [ ] Estrutura HTML semântica
  - [ ] Meta tags configuradas
  - [ ] Links CSS corretos
  - [ ] Scripts JS carregados na ordem correta
  - [ ] data-player-id configurado
  - [ ] Testado

### Componentes HTML
- [ ] #profile-hero container
- [ ] Sistema de tabs funcional
- [ ] Containers de abas (#tab-overview, etc.)
- [ ] Filtros e inputs
- [ ] Loading overlay
- [ ] Toast container

### Integração Backend-Frontend
- [ ] PHP renderiza playerId corretamente
- [ ] JWT token passado para frontend
- [ ] AJAX calls funcionando
- [ ] CORS configurado (se necessário)
- [ ] Testado end-to-end

### Acessibilidade
- [ ] Semântica HTML correta
- [ ] ARIA labels onde necessário
- [ ] Tab navigation funcionando
- [ ] Contraste de cores adequado (WCAG AA)
- [ ] Screen reader testado (básico)

---

## 🧪 FASE 7: Testes e QA (3-5 dias)

### Testes Funcionais
- [ ] Fluxo completo: Partida → Perfil atualizado
- [ ] Votar MVP funciona
- [ ] Dar feedback funciona
- [ ] Equipar conquistas funciona
- [ ] Configurações salvam corretamente
- [ ] Privacidade do perfil respeitada

### Testes de Borda
- [ ] Perfil sem partidas
- [ ] Perfil sem conquistas
- [ ] Perfil privado
- [ ] Dados inválidos na API
- [ ] Rede offline (graceful degradation)

### Testes de Performance
- [ ] Tempo de carregamento do perfil < 2s
- [ ] Queries SQL otimizadas (< 100ms)
- [ ] Bundle JS otimizado
- [ ] Imagens otimizadas
- [ ] Lighthouse score > 80

### Testes de Segurança
- [ ] SQL injection prevenido
- [ ] XSS prevenido
- [ ] CSRF tokens implementados
- [ ] Rate limiting testado
- [ ] Autenticação validada

### Testes Cross-Browser
- [ ] Chrome (última versão)
- [ ] Firefox (última versão)
- [ ] Safari (se aplicável)
- [ ] Edge (última versão)

### Testes Responsivos
- [ ] Desktop 1920x1080
- [ ] Desktop 1366x768
- [ ] Tablet 768x1024
- [ ] Mobile 375x667
- [ ] Mobile landscape

### Bugs e Issues
- [ ] Lista de bugs criada
- [ ] Bugs priorizados
- [ ] Bugs críticos resolvidos
- [ ] Bugs menores documentados

---

## 🚀 FASE 8: Deploy e Lançamento (2-3 dias)

### Preparação
- [ ] Ambiente de staging configurado
- [ ] Deploy em staging realizado
- [ ] Testes em staging completos
- [ ] Rollback plan documentado

### Migração de Dados
- [ ] Script de migração testado
- [ ] Backup pré-migração criado
- [ ] Migração executada
- [ ] Dados verificados

### Deploy Produção
- [ ] Banco de dados atualizado (migrations)
- [ ] Conquistas populadas
- [ ] Backend deployado
- [ ] Frontend deployado
- [ ] Cache limpo
- [ ] CDN atualizado (se aplicável)

### Monitoramento
- [ ] Logs configurados
- [ ] Alertas configurados
- [ ] Métricas coletadas
- [ ] Dashboard de monitoramento ativo

### Comunicação
- [ ] Changelog criado
- [ ] Usuários notificados (Discord)
- [ ] Documentação interna atualizada
- [ ] Tutorial criado (se necessário)

---

## 📚 FASE 9: Pós-Lançamento (Contínuo)

### Semana 1
- [ ] Monitorar erros e bugs
- [ ] Coletar feedback dos usuários
- [ ] Resolver bugs críticos imediatamente
- [ ] Ajustar fórmulas se necessário (MMR, rating)

### Semana 2-4
- [ ] Analisar métricas de uso
- [ ] Otimizar performance baseado em dados reais
- [ ] Resolver bugs não-críticos
- [ ] Implementar pequenas melhorias

### Mês 2+
- [ ] Revisar conquistas (adicionar novas?)
- [ ] Ajustar balanceamento de MMR
- [ ] Implementar features adicionais (se planejadas)
- [ ] Continuar coletando feedback

---

## 🎯 Critérios de Sucesso

### Mínimo Viável (MVP)
- [ ] Perfil carrega e mostra informações básicas
- [ ] Histórico de partidas funciona
- [ ] Stats agregadas corretas
- [ ] Conquistas básicas funcionando
- [ ] Sem bugs críticos

### Completo
- [ ] Todas as 6 abas funcionando
- [ ] Sistema de MVP funcionando
- [ ] Sistema de reputação funcionando
- [ ] 45+ conquistas ativas
- [ ] Gráficos e radar funcionando
- [ ] Configurações funcionando
- [ ] Responsivo em todos os dispositivos
- [ ] Performance excelente

### Excelente
- [ ] Tudo do "Completo" +
- [ ] Notificações Discord funcionando
- [ ] Microinterações polidas
- [ ] Acessibilidade WCAG AA
- [ ] Lighthouse score > 90
- [ ] 0 bugs conhecidos
- [ ] Documentação completa para usuários
- [ ] Feedback positivo dos jogadores

---

## 📊 Progress Tracker

```
FASE 0: Preparação           [ ] 0%   [ ] 25%  [ ] 50%  [ ] 75%  [ ] 100%
FASE 1: Banco de Dados       [ ] 0%   [ ] 25%  [ ] 50%  [ ] 75%  [ ] 100%
FASE 2: API Backend          [ ] 0%   [ ] 25%  [ ] 50%  [ ] 75%  [ ] 100%
FASE 3: Lógica de Negócio    [ ] 0%   [ ] 25%  [ ] 50%  [ ] 75%  [ ] 100%
FASE 4: Design System        [ ] 0%   [ ] 25%  [ ] 50%  [ ] 75%  [ ] 100%
FASE 5: JavaScript           [ ] 0%   [ ] 25%  [ ] 50%  [ ] 75%  [ ] 100%
FASE 6: HTML e Integração    [ ] 0%   [ ] 25%  [ ] 50%  [ ] 75%  [ ] 100%
FASE 7: Testes e QA          [ ] 0%   [ ] 25%  [ ] 50%  [ ] 75%  [ ] 100%
FASE 8: Deploy               [ ] 0%   [ ] 25%  [ ] 50%  [ ] 75%  [ ] 100%

PROGRESSO GERAL:             [ ] 0%   [ ] 25%  [ ] 50%  [ ] 75%  [ ] 100%
```

---

**Data de Início:** ___/___/_____
**Data Prevista de Conclusão:** ___/___/_____
**Data Real de Conclusão:** ___/___/_____

**Responsáveis:**
- Backend: _______________________
- Frontend: _______________________
- QA: _______________________
- DevOps: _______________________

---

**Boa implementação! 🚀**
