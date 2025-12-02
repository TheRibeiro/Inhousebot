# 📊 Resumo Executivo - Redesign do Perfil do Jogador

## 🎯 Visão Geral do Projeto

Redesign completo do perfil do jogador para transformá-lo em uma experiência de **e-sports profissional**, com foco em:
- Estatísticas detalhadas e performance
- Sistema de conquistas e reconhecimento
- Reputação social
- Design moderno e atraente

---

## 📐 Arquitetura do Sistema

```
┌─────────────────────────────────────────────────────────────┐
│                    CAMADA DE APRESENTAÇÃO                   │
│  (Frontend: HTML/CSS/JS - Design Dark Roxo Neon)           │
├─────────────────────────────────────────────────────────────┤
│  Hero Section  │  Overview  │  Histórico  │  Stats  │  etc │
└─────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                      CAMADA DE API REST                     │
│        (13 endpoints PHP com autenticação JWT)              │
├─────────────────────────────────────────────────────────────┤
│  /profile/{id}  │  /matches  │  /stats  │  /achievements  │
└─────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                   CAMADA DE LÓGICA DE NEGÓCIO               │
│  (Cálculos de MMR, Rating, Stats, Conquistas, Reputação)  │
├─────────────────────────────────────────────────────────────┤
│  calculateMMR()  │  updateStats()  │  unlockAchievements() │
└─────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                   CAMADA DE PERSISTÊNCIA                    │
│              (MySQL - 12+ tabelas novas/modificadas)        │
├─────────────────────────────────────────────────────────────┤
│  players  │  player_stats  │  achievements  │  matches  │   │
└─────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                      INTEGRAÇÕES EXTERNAS                   │
│           (Discord API - Auth, Webhooks, Notificações)      │
└─────────────────────────────────────────────────────────────┘
```

---

## 🎨 Interface do Usuário - Estrutura

```
╔══════════════════════════════════════════════════════════════╗
║                        HERO SECTION                          ║
║  ┌────────┐  ProPlayer#1234  🎮  ELITE III  MMR 1,845 (+23) ║
║  │ Avatar │  Pivô ⚽  Badges: [🌟][💯][🎯]                   ║
║  └────────┘  Win Rate: 54.3%  │  120 Partidas  │  W W L W   ║
╚══════════════════════════════════════════════════════════════╝

╔══════════════════════════════════════════════════════════════╗
║  [RESUMO] [HISTÓRICO] [ESTATÍSTICAS] [CONQUISTAS] [CONFIG]  ║
╠══════════════════════════════════════════════════════════════╣
║                                                              ║
║                      CONTEÚDO DA ABA                         ║
║                                                              ║
║  • Resumo: Winrate geral + por posição                     ║
║  • Histórico: Lista de partidas com filtros                 ║
║  • Estatísticas: Gráficos + Radar de habilidades            ║
║  • Conquistas: Grade de badges 45+ conquistas               ║
║  • Configurações: Preferências e privacidade                ║
║                                                              ║
╚══════════════════════════════════════════════════════════════╝
```

---

## 📊 Dados e Estatísticas

### Tabelas Principais

| Tabela | Propósito | Registros/Jogador |
|--------|-----------|-------------------|
| `player_stats` | Stats agregadas por posição/período | 10 (5 posições × 2 períodos) |
| `player_achievements` | Conquistas desbloqueadas | 0-45+ |
| `player_equipped_achievements` | Badges equipadas (3 slots) | 1 |
| `player_reputation` | Score de reputação + feedbacks | 1 |
| `match_player_performance` | Performance individual/partida | 1 por partida |
| `match_mvp_votes` | Votos de MVP | Variável |

### Métricas Rastreadas

**Por Partida:**
- Rating (0-10)
- MMR ganho/perdido
- Gols, assistências, finalizações
- Desarmes, interceptações, recuperações
- Defesas (GK), gols sofridos

**Agregadas:**
- Winrate geral e por posição
- Média de rating
- Count de MVPs
- Sequências de vitória/derrota
- Atributos do radar (7 eixos, 0-100)
- Score de reputação (0-100)

---

## 🏆 Sistema de Conquistas

### Categorias (45+ conquistas)

| Categoria | Quantidade | Exemplos |
|-----------|------------|----------|
| Partidas Jogadas | 6 | Iniciante (10), Centurião (100), Imortal (1000) |
| Vitórias | 6 | Primeira Vitória, Campeão (50), Dominador (500) |
| MVP | 6 | Primeira Estrela, Superstar (25), GOAT (100) |
| Winstreaks | 5 | Aquecendo (3), Imparável (10), Lendário (20) |
| Multi-Posição | 5 | Polivalente, Curinga, Especialista Total |
| Comportamento | 7 | Jogador Exemplar, Comunicador, Reputação Elite |
| Ligas | 8 | Bronze → Challenger |
| Por Posição | 6 | Muralha (GK), Artilhador (Pivô), Garçom (Ala) |
| Especiais | 6+ | Pioneiro, Coruja Noturna, Temporada Perfeita |

### Sistema de Raridade

```
🟢 COMMON (Comum)      - Fácil de conseguir (~60% dos jogadores)
🔵 RARE (Rara)         - Dedicação moderada (~30% dos jogadores)
🟣 EPIC (Épica)        - Difícil, comprometimento (~8% dos jogadores)
🟠 LEGENDARY (Lendária) - Extremamente rara (~2% dos jogadores)
```

---

## 🔢 Fórmulas Principais

### MMR (Matchmaking Rating)
```
expected_score = 1 / (1 + 10^((opponent_mmr - player_mmr) / 400))
mmr_change = K * (actual_score - expected_score)

Ganho/perda: ±10 a ±30 MMR por partida
```

### Performance Rating (0-10)
```
rating = 5.0 (base)
       + (gols * 1.2)
       + (assistências * 0.8)
       + (desarmes * 0.25)
       + (vitória ? 1.0 : -0.5)
       + (MVP ? 1.5 : 0)

Clamp: 0-10
```

### Reputation Score (0-100)
```
score = 50 (base)
      + (feedback_positivo * 0.4-0.6)
      - (feedback_negativo * 2.5-3.0)

Tiers: Crítica (0-29) → Excelente (90-100)
```

---

## 🎨 Design System

### Paleta de Cores

```css
Backgrounds:   #0a0a0f (primário) → #1a0a1f (secundário)
Brand:         #8b5cf6 (roxo neon) → #6d28d9 (roxo escuro)
Sucesso:       #10b981 (verde)
Erro:          #ef4444 (vermelho)
Aviso:         #f59e0b (laranja)
Info:          #3b82f6 (azul)
```

### Ligas (Gradientes)

```
Bronze:     #cd7f32 → #8b5a00
Prata:      #c0c0c0 → #808080
Ouro:       #ffd700 → #daa520
Platina:    #00ced1 → #008b8b
Diamante:   #b9f2ff → #00bfff
Elite:      #8b5cf6 → #6d28d9
Master:     #ff0080 → #ff6ec7
Challenger: Gradiente arco-íris animado
```

### Componentes Visuais

- **Cards**: Background dark, borda roxa, glow ao hover
- **Badges**: Arredondados, cores por status
- **Progress Bars**: Animadas, fill gradiente
- **Modals**: Overlay com blur, animação scale-in
- **Toasts**: Slide-in, auto-dismiss, ícones por tipo
- **Skeleton**: Shimmer loading animado

---

## 🔄 Fluxos Principais

### Fluxo 1: Pós-Partida → Atualização Perfil

```
1. Partida concluída
   ↓
2. Calcular MMR de cada jogador
   ↓
3. Atualizar ligas/divisões
   ↓
4. Registrar performance individual (rating, stats)
   ↓
5. Atualizar player_stats (season + all_time)
   ↓
6. Recalcular médias e atributos do radar
   ↓
7. Atualizar winstreak
   ↓
8. Abrir período de votação de MVP (5 min)
   ↓
9. Permitir feedbacks de reputação
   ↓
10. Verificar e desbloquear conquistas
    ↓
11. Notificar jogador (Discord/Frontend)
```

### Fluxo 2: Votar em MVP

```
1. Jogador clica em "Votar MVP"
   ↓
2. Frontend valida: dentro do período? já votou?
   ↓
3. POST /api/matches/{id}/mvp-vote
   ↓
4. Backend valida: jogou na partida? não vota em si?
   ↓
5. Registra voto em match_mvp_votes
   ↓
6. [Job agendado] Após 5 min: processar votos
   ↓
7. Contar votos, definir MVP
   ↓
8. Atualizar matches.mvp_player_id
   ↓
9. Incrementar players.mvp_count
   ↓
10. Marcar match_player_performance.is_mvp
    ↓
11. Verificar conquistas de MVP
```

### Fluxo 3: Desbloquear Conquista

```
1. Trigger: pós-partida, mudança de liga, etc.
   ↓
2. checkAndUnlockAchievements(playerId)
   ↓
3. Para cada conquista não desbloqueada:
   ↓
4. Verificar critério (matches_played, mvp_count, etc.)
   ↓
5. Se atende critério:
   ├─ Inserir em player_achievements
   ├─ Log do evento
   ├─ Notificar jogador (toast + Discord webhook)
   └─ Atualizar progresso
```

---

## 🚀 Endpoints da API

### Principais

| Método | Endpoint | Descrição |
|--------|----------|-----------|
| GET | `/api/profile/{id}` | Perfil completo (hero + overview) |
| GET | `/api/profile/{id}/matches` | Histórico paginado com filtros |
| GET | `/api/profile/{id}/stats` | Estatísticas avançadas + radar |
| GET | `/api/profile/{id}/achievements` | Todas conquistas (locked/unlocked) |
| POST | `/api/profile/{id}/achievements/equip` | Equipar 3 badges no perfil |
| GET | `/api/profile/{id}/settings` | Configurações (privado) |
| PUT | `/api/profile/{id}/settings` | Atualizar configurações |
| POST | `/api/matches/{id}/mvp-vote` | Votar em MVP |
| POST | `/api/matches/{id}/feedback` | Dar feedback de reputação |
| GET | `/api/matches/{id}` | Detalhes completos da partida |
| GET | `/api/matches/{id}/draft` | Ver fluxo do draft ABBAABBA |
| GET | `/api/achievements` | Catálogo público de conquistas |

---

## 📱 Responsividade

### Breakpoints

- **Desktop**: > 1024px (layout padrão)
- **Tablet**: 768px - 1023px (ajustes moderados)
- **Mobile**: < 767px (layout vertical, componentes compactos)

### Adaptações Mobile

- Hero: Layout vertical, avatar menor
- Abas: Scroll horizontal com snap
- Cards: Empilhados verticalmente
- Gráficos: Responsivos, labels menores
- Conquistas: Grid 2-3 colunas

---

## ⚡ Performance e Otimização

### Backend

- **Índices**: Em todas as foreign keys e campos de filtro
- **Queries otimizadas**: JOINs eficientes, uso de agregações SQL
- **Cache**: Considerar Redis para stats mais acessadas
- **Jobs assíncronos**: Processamento de MVP, verificação de conquistas

### Frontend

- **Lazy loading**: Imagens e abas sob demanda
- **Skeleton screens**: Loading states elegantes
- **Debounce**: Em filtros e buscas
- **Code splitting**: Carregar apenas JS necessário por aba
- **Minificação**: CSS/JS minificados em produção

---

## 🔐 Segurança e Privacidade

### Autenticação
- JWT tokens via Discord OAuth
- Refresh tokens para sessões longas

### Autorização
- Níveis: Público, Autenticado, Próprio, Admin
- Validação de permissões em cada endpoint

### Privacidade
- 3 níveis: Público, League Only, Privado
- Feedbacks negativos visíveis apenas para próprio jogador e admins

### Validações
- Input sanitization
- Rate limiting (100 req/min GET, 30 req/min POST)
- CSRF protection
- SQL injection prevention (prepared statements)

---

## 📅 Plano de Implementação Sugerido

### Fase 1: Fundação (2-3 semanas)
- ✅ Criar migrations e tabelas
- ✅ Implementar endpoints básicos de perfil
- ✅ Implementar cálculos de MMR e rating
- ✅ Criar design system frontend

### Fase 2: Conquistas (1-2 semanas)
- ✅ Popular catálogo de conquistas
- ✅ Implementar lógica de desbloqueio
- ✅ Criar endpoints de conquistas
- ✅ Implementar UI de conquistas

### Fase 3: Estatísticas (1-2 semanas)
- ✅ Implementar agregação de stats
- ✅ Criar gráficos (Chart.js)
- ✅ Implementar gráfico radar
- ✅ Histórico de partidas com filtros

### Fase 4: Social (1-2 semanas)
- ✅ Sistema de MVP
- ✅ Sistema de reputação
- ✅ Feedbacks pós-partida
- ✅ Notificações Discord

### Fase 5: Configurações (1 semana)
- ✅ Preferências de posição
- ✅ Notificações personalizadas
- ✅ Privacidade do perfil
- ✅ Página de configurações

### Fase 6: Polimento (1-2 semanas)
- ✅ Microinterações e animações
- ✅ Responsividade completa
- ✅ Otimização de performance
- ✅ Testes de carga
- ✅ Documentação para time

**Total estimado: 7-12 semanas** (dependendo do time e complexidade)

---

## 📈 Métricas de Sucesso

### Engajamento
- ↑ Tempo médio no perfil
- ↑ % de jogadores que equipam conquistas
- ↑ Taxa de votação em MVP (meta: >70% dos jogadores votam)
- ↑ Feedbacks dados por partida

### Qualidade
- ↑ Número de conquistas desbloqueadas por jogador
- ↑ Score médio de reputação da plataforma
- ↓ Feedbacks negativos (toxicidade)

### Técnicas
- ↓ Tempo de carregamento do perfil (<2s)
- ↓ Erros de API (<0.1%)
- ↑ Taxa de sucesso de queries SQL (>99.9%)

---

## 🎯 Diferenciais Competitivos

Comparado a outras plataformas de inhouse:

✅ **Design profissional** estilo e-sports (não genérico)
✅ **Sistema de conquistas rico** (45+ badges, não apenas "jogou X partidas")
✅ **Reputação social** (não apenas stats, mas comportamento)
✅ **Performance rating individual** (não apenas vitória/derrota)
✅ **Gráfico radar de habilidades** (visualização única)
✅ **MVP votado pelos jogadores** (reconhecimento social)
✅ **Configurações granulares** (preferências de posição, notificações)
✅ **Integração Discord nativa** (não apenas login, mas notificações)

---

## ⚠️ Limitações e Considerações

### O que NÃO foi incluído (propositalmente)
- ❌ Sistema de XP/Levels
- ❌ Missões diárias/semanais
- ❌ Shop de itens/cosméticos
- ❌ Sistema de amigos/social interno
- ❌ Chat integrado
- ❌ Replays de partidas

### Pontos de Atenção
- **Balanceamento**: Fórmulas de MMR e rating precisarão ser ajustadas com dados reais
- **Escalabilidade**: Com 10.000+ jogadores, considerar particionamento de tabelas
- **Moderação**: Feedbacks negativos precisam de revisão manual para evitar abuso
- **Season reset**: Definir política clara de reset (trimestral? semestral?)

---

## 📚 Documentos Relacionados

1. **[README.md](README.md)** - Índice principal e guia de uso
2. **[01-ESTRUTURA-UX-UI.md](01-ESTRUTURA-UX-UI.md)** - Layout e design completo
3. **[02-MODELAGEM-DADOS.md](02-MODELAGEM-DADOS.md)** - Schema MySQL
4. **[03-ENDPOINTS-API.md](03-ENDPOINTS-API.md)** - API REST documentada
5. **[04-SISTEMA-CONQUISTAS.md](04-SISTEMA-CONQUISTAS.md)** - 45+ badges
6. **[05-REGRAS-NEGOCIO.md](05-REGRAS-NEGOCIO.md)** - Fórmulas e cálculos
7. **[06-GUIA-IMPLEMENTACAO-FRONTEND.md](06-GUIA-IMPLEMENTACAO-FRONTEND.md)** - HTML/CSS/JS

---

## ✅ Checklist Rápido

**Para começar agora:**
- [ ] Ler README.md completo
- [ ] Revisar estrutura UX/UI (01)
- [ ] Executar migrations (02)
- [ ] Implementar endpoint principal (03)
- [ ] Popular conquistas (04)
- [ ] Implementar cálculo de MMR (05)
- [ ] Criar HTML base (06)
- [ ] Testar fluxo completo

---

## 🎉 Conclusão

Este redesign transforma o perfil do jogador em uma **experiência completa e engajante**, focada em:

🎯 **Performance** - Estatísticas ricas e detalhadas
🏆 **Reconhecimento** - Conquistas e MVP
🤝 **Comunidade** - Reputação e feedbacks
🎨 **Visual** - Design moderno e profissional

Tudo **sem XP/levels ou missões diárias**, mantendo o foco em métricas reais e reconhecimento por performance.

**Pronto para implementar! 🚀**
