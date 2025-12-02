# 📊 Diagramas Visuais - Arquitetura do Sistema

## 📐 Visão Geral da Arquitetura

```
┌─────────────────────────────────────────────────────────────────────┐
│                           USUÁRIO/JOGADOR                           │
│                         (Discord OAuth)                             │
└────────────────────────────────┬────────────────────────────────────┘
                                 │
                                 ▼
┌─────────────────────────────────────────────────────────────────────┐
│                        FRONTEND (Browser)                           │
├─────────────────────────────────────────────────────────────────────┤
│  HTML/CSS/JS  │  Chart.js  │  AJAX  │  LocalStorage (JWT)          │
├─────────────────────────────────────────────────────────────────────┤
│  • Hero Section          • Histórico de Partidas                   │
│  • Overview Stats        • Gráficos e Radar                         │
│  • Conquistas Grid       • Configurações                            │
└────────────────────────────────┬────────────────────────────────────┘
                                 │ HTTP/AJAX
                                 │ Authorization: Bearer {JWT}
                                 ▼
┌─────────────────────────────────────────────────────────────────────┐
│                        API REST (PHP)                               │
├─────────────────────────────────────────────────────────────────────┤
│  Endpoints:                                                         │
│  • GET  /api/profile/{id}              • GET  /api/achievements    │
│  • GET  /api/profile/{id}/matches      • POST /api/mvp-vote        │
│  • GET  /api/profile/{id}/stats        • POST /api/feedback        │
│  • POST /api/achievements/equip        • PUT  /api/settings        │
├─────────────────────────────────────────────────────────────────────┤
│  Middlewares: Auth, CORS, Rate Limit, Validation                   │
└────────────────────────────────┬────────────────────────────────────┘
                                 │
                                 ▼
┌─────────────────────────────────────────────────────────────────────┐
│                     LÓGICA DE NEGÓCIO (PHP)                         │
├─────────────────────────────────────────────────────────────────────┤
│  • calculateMMR()              • processMatchMVP()                  │
│  • calculatePerformanceRating()• calculateReputationScore()         │
│  • updatePlayerStats()         • checkAndUnlockAchievements()       │
│  • updateRadarAttributes()     • getLeagueAverage()                 │
└────────────────────────────────┬────────────────────────────────────┘
                                 │
                                 ▼
┌─────────────────────────────────────────────────────────────────────┐
│                      BANCO DE DADOS (MySQL)                         │
├─────────────────────────────────────────────────────────────────────┤
│  Tabelas Principais:                                                │
│  • players                     • match_player_performance           │
│  • player_stats                • match_mvp_votes                    │
│  • player_achievements         • match_player_feedback              │
│  • achievements_definitions    • player_reputation                  │
│  • player_equipped_achievements• player_settings                    │
│  • matches                     • player_position_preferences        │
└────────────────────────────────┬────────────────────────────────────┘
                                 │
                                 ▼
┌─────────────────────────────────────────────────────────────────────┐
│                    INTEGRAÇÕES EXTERNAS                             │
├─────────────────────────────────────────────────────────────────────┤
│  • Discord API (OAuth, Avatar, Username)                            │
│  • Discord Webhooks (Notificações de conquistas, MVP)               │
│  • Cron Jobs (Processar MVP, Verificar conquistas)                  │
└─────────────────────────────────────────────────────────────────────┘
```

---

## 🔄 Fluxo de Dados Completo

### Fluxo 1: Carregar Perfil do Jogador

```
1. USUÁRIO
   │ Acessa: /profile.php?id=1
   ▼

2. FRONTEND
   │ new ProfilePage(1)
   │ ProfileAPI.getProfile(1)
   ▼

3. API
   │ GET /api/profile/1
   │ Valida JWT token
   │ Verifica permissões (público/privado)
   ▼

4. BANCO DE DADOS
   │ SELECT FROM players WHERE id = 1
   │ JOIN player_stats (overall, season)
   │ JOIN player_equipped_achievements
   │ JOIN player_reputation
   ▼

5. LÓGICA DE NEGÓCIO
   │ Monta objeto de resposta
   │ Formata dados
   ▼

6. API
   │ Retorna JSON {success: true, data: {...}}
   ▼

7. FRONTEND
   │ renderHero(data)
   │ renderOverview(data)
   │ Anima elementos
   ▼

8. USUÁRIO
   │ Vê perfil completo renderizado
   └─ ✓ Concluído
```

---

### Fluxo 2: Partida Concluída → Atualização do Perfil

```
1. SISTEMA DE PARTIDA
   │ Partida finalizada
   │ Time A: 5 x 3 :Time B
   ▼

2. LÓGICA DE NEGÓCIO
   │ Para cada jogador (10 total):
   │
   ├─> calculateMMR(player, teamAvg, opponentAvg, won)
   │   │ expected_score = Elo formula
   │   │ mmr_change = K * (actual - expected)
   │   └─> Retorna: +18 MMR
   │
   ├─> calculatePerformanceRating(stats, position, won)
   │   │ rating = 5.0 base
   │   │        + (gols * 1.2)
   │   │        + (assistências * 0.8)
   │   │        + (vitória ? 1.0 : -0.5)
   │   └─> Retorna: 8.5/10
   │
   ▼

3. BANCO DE DADOS - Inserções/Atualizações
   │
   ├─> INSERT INTO match_player_performance
   │   (match_id, player_id, position, rating, goals, assists,
   │    mmr_before, mmr_after, mmr_change, ...)
   │
   ├─> UPDATE players SET
   │   mmr = mmr + mmr_change,
   │   mmr_variation = mmr_change,
   │   total_matches_played = total_matches_played + 1,
   │   total_wins = total_wins + (won ? 1 : 0),
   │   current_winstreak = calculate_winstreak()
   │
   ├─> UPDATE player_stats SET (para cada posição × período)
   │   matches_played = matches_played + 1,
   │   total_goals = total_goals + goals,
   │   total_assists = total_assists + assists,
   │   (recalcular médias...)
   │
   ▼

4. PÓS-PROCESSAMENTO
   │
   ├─> updateRadarAttributes(player_id)
   │   │ Calcula 7 atributos (0-100)
   │   └─> UPDATE player_stats SET attr_finishing = X, ...
   │
   ├─> updateLeague(player_id, new_mmr)
   │   │ Verifica threshold de liga
   │   └─> UPDATE players SET league_tier = 'elite', division = 3
   │
   ├─> checkAndUnlockAchievements(player_id)
   │   │ Para cada conquista não desbloqueada:
   │   │   ├─> matches_played >= 100? ✓
   │   │   └─> INSERT INTO player_achievements
   │   │       └─> Notificar via Discord webhook
   │
   ▼

5. SISTEMA DE MVP (após 5 minutos)
   │ Abre janela de votação
   │ Jogadores votam
   │ [Cron Job] processMatchMVP(match_id)
   │   ├─> COUNT votos, encontra vencedor
   │   └─> UPDATE players SET mvp_count++
   │       └─> Verificar conquistas de MVP
   │
   ▼

6. NOTIFICAÇÕES
   │ Discord Webhook: "ProPlayer desbloqueou Centurião!"
   │ Frontend Toast: "Conquista desbloqueada!"
   │
   └─> ✓ Perfil atualizado completamente
```

---

## 🗄️ Modelo de Dados - Relacionamentos

```
┌─────────────────┐
│    players      │ (Tabela principal)
├─────────────────┤
│ • id (PK)       │
│ • discord_id    │
│ • mmr           │◄────┐
│ • league_tier   │     │
│ • mvp_count     │     │
└────────┬────────┘     │
         │              │
         │              │ 1:N
         │              │
    ┌────┴────────────────────────────────────┐
    │                                         │
    │                                         │
    ▼                                         ▼
┌──────────────────┐                 ┌───────────────────────┐
│  player_stats    │                 │ player_achievements   │
├──────────────────┤                 ├───────────────────────┤
│ • player_id (FK) │                 │ • player_id (FK)      │
│ • position       │                 │ • achievement_id (FK) │
│ • period         │                 │ • unlocked_at         │
│ • winrate        │                 └──────────┬────────────┘
│ • avg_rating     │                            │
│ • goals_per_match│                            │ N:1
└──────────────────┘                            │
                                                ▼
    ┌────┴────────────────────────────────────────────────┐
    │                                                     │
    ▼                                                     ▼
┌──────────────────────┐                  ┌────────────────────────────┐
│ player_reputation    │                  │ achievements_definitions   │
├──────────────────────┤                  ├────────────────────────────┤
│ • player_id (FK)     │                  │ • id (PK)                  │
│ • reputation_score   │                  │ • achievement_key          │
│ • feedback_positive  │                  │ • name, description, icon  │
│ • feedback_negative  │                  │ • rarity                   │
└──────────────────────┘                  │ • unlock_type, threshold   │
                                          └────────────────────────────┘
    │
    ▼
┌────────────────────────────┐
│player_equipped_achievements│
├────────────────────────────┤
│ • player_id (FK)           │
│ • slot_1_achievement_id    │
│ • slot_2_achievement_id    │
│ • slot_3_achievement_id    │
└────────────────────────────┘


┌─────────────────┐
│    matches      │
├─────────────────┤
│ • id (PK)       │
│ • team_a_score  │
│ • team_b_score  │
│ • mvp_player_id │◄────┐
└────────┬────────┘      │
         │               │
         │ 1:N           │
         │               │
         ▼               │
┌──────────────────────────┐
│match_player_performance  │
├──────────────────────────┤
│ • match_id (FK)          │
│ • player_id (FK)         │
│ • position_played        │
│ • performance_rating     │
│ • goals, assists, etc.   │
│ • mmr_before, mmr_after  │
│ • is_mvp                 │
└──────────────────────────┘

         │
         │ 1:N
         │
    ┌────┴────────────────┐
    │                     │
    ▼                     ▼
┌──────────────┐   ┌─────────────────────┐
│match_mvp_votes│  │match_player_feedback│
├──────────────┤   ├─────────────────────┤
│• match_id    │   │• match_id           │
│• voter_id    │   │• reviewer_id        │
│• voted_id    │   │• reviewed_id        │
└──────────────┘   │• feedback_type      │
                   └─────────────────────┘
```

---

## 🎨 Estrutura de Componentes - Frontend

```
┌─────────────────────────────────────────────────────────────┐
│                      profile.php                            │
│                    (Página Principal)                       │
└────────────────────────────┬────────────────────────────────┘
                             │
                             ▼
              ┌──────────────────────────┐
              │   ProfilePage (Class)    │
              │   ├─ playerId            │
              │   ├─ currentTab          │
              │   └─ methods:            │
              │      ├─ init()           │
              │      ├─ loadProfile()    │
              │      ├─ setupTabs()      │
              │      └─ loadTab()        │
              └──────────┬───────────────┘
                         │
         ┌───────────────┼───────────────┐
         │               │               │
         ▼               ▼               ▼
┌────────────────┐ ┌─────────┐ ┌──────────────┐
│  renderHero()  │ │renderTab│ │ API Client   │
│                │ │Contents │ │              │
│ • Avatar       │ │         │ │ ProfileAPI.  │
│ • Nome/Tag     │ │ • Over- │ │ ├─ get()     │
│ • Liga/MMR     │ │   view  │ │ ├─ post()    │
│ • Badges       │ │ • Match │ │ └─ put()     │
│ • Stats Quick  │ │   es    │ │              │
└────────────────┘ │ • Stats │ └──────────────┘
                   │ • Achiev│
                   │ • Settings
                   └─────────┘
         │
         ▼
┌─────────────────────────────────────┐
│      Componentes Reutilizáveis      │
├─────────────────────────────────────┤
│ • Cards            • Modals         │
│ • Badges           • Toasts         │
│ • Progress Bars    • Tabs           │
│ • Tooltips         • Skeleton       │
└─────────────────────────────────────┘
```

---

## 📊 Sistema de Conquistas - Árvore de Decisão

```
                    ┌─────────────────────────┐
                    │  Trigger de Verificação │
                    │                         │
                    │ • Pós-partida           │
                    │ • Mudança de liga       │
                    │ • Batch diário          │
                    └───────────┬─────────────┘
                                │
                                ▼
                    ┌──────────────────────────┐
                    │ checkAndUnlockAchieve-   │
                    │ ments(playerId)          │
                    └───────────┬──────────────┘
                                │
                                ▼
                    ┌───────────────────────────┐
                    │ Para cada conquista não   │
                    │ desbloqueada:             │
                    └───────────┬───────────────┘
                                │
                ┌───────────────┼────────────────┐
                │               │                │
                ▼               ▼                ▼
      ┌─────────────┐  ┌──────────────┐  ┌─────────────┐
      │matches_played│ │ mvp_count    │  │ custom      │
      │              │  │              │  │             │
      │ total >=     │  │ total >=     │  │ Verifica    │
      │ threshold?   │  │ threshold?   │  │ lógica      │
      └──────┬───────┘  └──────┬───────┘  │ específica  │
             │                 │           └──────┬──────┘
             └────────┬────────┘                  │
                      │                           │
                      ▼                           ▼
              ┌───────────────┐         ┌─────────────────┐
              │ Critério      │         │ Ex: league_tier │
              │ atendido?     │         │ == 'elite'?     │
              └───────┬───────┘         └────────┬────────┘
                      │                          │
          ┌───────────┴───────────┐              │
          │                       │              │
          ▼ SIM                   ▼ NÃO          │
┌──────────────────┐    ┌──────────────────┐    │
│ unlockAchievement│    │ updateProgress   │    │
│                  │    │                  │    │
│ 1. INSERT INTO   │    │ UPDATE current   │◄───┘
│    player_       │    │ progress         │
│    achievements  │    └──────────────────┘
│                  │
│ 2. Log evento    │
│                  │
│ 3. Notificar     │
│    ├─ Discord    │
│    └─ Frontend   │
└──────────────────┘
```

---

## 🎮 Jornada do Usuário - Visualizar Perfil

```
┌─────────────────────────────────────────────────────────────┐
│  INÍCIO: Usuário quer ver perfil de um jogador             │
└────────────────────┬────────────────────────────────────────┘
                     │
                     ▼
         ┌───────────────────────┐
         │ Clica em "Ver Perfil" │
         │ ou acessa URL direta  │
         └───────────┬───────────┘
                     │
                     ▼
         ┌───────────────────────┐
         │ GET /profile.php?id=X │
         └───────────┬───────────┘
                     │
                     ▼
         ┌───────────────────────────┐
         │ FRONTEND: Mostra skeleton │
         │ loading (shimmer)         │
         └───────────┬───────────────┘
                     │
                     ▼
         ┌───────────────────────────┐
         │ AJAX: GET /api/profile/X  │
         └───────────┬───────────────┘
                     │
          ┌──────────┴──────────┐
          │                     │
          ▼ Privado?            ▼ Público/League
    ┌──────────┐          ┌──────────────┐
    │ 403 Error│          │ 200 OK       │
    │          │          │ + JSON data  │
    │ "Perfil  │          └──────┬───────┘
    │ privado" │                 │
    └──────────┘                 ▼
                     ┌───────────────────────┐
                     │ FRONTEND: Renderiza   │
                     │                       │
                     │ ├─ Hero Section       │
                     │ │  • Avatar (fade-in) │
                     │ │  • Nome (slide-in)  │
                     │ │  • Liga (scale-in)  │
                     │ │  • Badges (bounce)  │
                     │ │                     │
                     │ ├─ Overview Tab       │
                     │ │  • Cards (stagger)  │
                     │ │  • Winrate circular │
                     │ │  • Posições (bars)  │
                     │ │                     │
                     │ └─ Esconde skeleton   │
                     └───────────┬───────────┘
                                 │
                                 ▼
              ┌──────────────────────────────┐
              │ USUÁRIO: Interage            │
              │                              │
              │ • Clica aba "Histórico"      │
              │   → AJAX: GET .../matches    │
              │   → Renderiza lista          │
              │                              │
              │ • Clica "Ver Detalhes"       │
              │   → Abre modal               │
              │   → GET .../matches/{id}     │
              │                              │
              │ • Clica aba "Conquistas"     │
              │   → AJAX: GET .../achievements│
              │   → Renderiza grade          │
              └──────────────────────────────┘
```

---

## ⚙️ Sistema de Configurações - Fluxo

```
┌────────────────────────────────────────┐
│ Usuário acessa aba "Configurações"    │
└──────────────┬─────────────────────────┘
               │
               ▼
    ┌──────────────────────┐
    │ GET /api/profile/{id}│
    │ /settings            │
    └──────────┬───────────┘
               │
         ┌─────┴─────┐
         │           │
         ▼ Próprio?  ▼ Outro jogador
    ┌────────┐   ┌────────┐
    │ 200 OK │   │ 403    │
    │ {...}  │   │Forbidden│
    └────┬───┘   └────────┘
         │
         ▼
┌────────────────────────┐
│ Renderiza formulário   │
│                        │
│ ┌────────────────────┐ │
│ │ Posição Preferida  │ │
│ │ 1ª [Pivô    ▼]    │ │
│ │ 2ª [Ala     ▼]    │ │
│ │ 3ª [Fixo    ▼]    │ │
│ │ 4ª [Goleiro ▼]    │ │
│ │                    │ │
│ │ ☑ Aceito capitão   │ │
│ └────────────────────┘ │
│                        │
│ ┌────────────────────┐ │
│ │ Notificações       │ │
│ │ ☑ Fila 8+ jogadores│ │
│ │ ☑ Partida criada   │ │
│ └────────────────────┘ │
│                        │
│ ┌────────────────────┐ │
│ │ Privacidade        │ │
│ │ ○ Público          │ │
│ │ ● League Only      │ │
│ │ ○ Privado          │ │
│ └────────────────────┘ │
│                        │
│ [Cancelar] [Salvar]    │
└───────────┬────────────┘
            │
            ▼ Usuário clica "Salvar"
    ┌───────────────────┐
    │ Valida no frontend│
    │ • 4 posições?     │
    │ • Sem duplicatas? │
    └────────┬──────────┘
             │
             ▼ Válido
    ┌────────────────────┐
    │ PUT /api/profile/  │
    │ {id}/settings      │
    │ {                  │
    │   preferences: {}, │
    │   notifications:{},│
    │   privacy: {}      │
    │ }                  │
    └────────┬───────────┘
             │
      ┌──────┴──────┐
      │             │
      ▼ Erro        ▼ Sucesso
┌──────────┐   ┌────────────┐
│ 400 Bad  │   │ 200 OK     │
│ Request  │   │            │
│          │   │ UPDATE ...  │
│ Toast:   │   └─────┬──────┘
│ "Erro X" │         │
└──────────┘         ▼
            ┌────────────────┐
            │ Toast: "Salvo!"│
            │ (verde, ✓)     │
            └────────────────┘
```

---

## 🏆 Sistema de MVP - Fluxo Temporal

```
T=0: Partida termina
│
│ matches.match_status = 'completed'
│ matches.completed_at = NOW()
│
▼
T=0 a T+5min: Janela de votação aberta
│
├─ Jogador A: POST /api/matches/{id}/mvp-vote
│              body: {voted_player_id: 3}
│              → INSERT INTO match_mvp_votes
│
├─ Jogador B: POST /api/matches/{id}/mvp-vote
│              body: {voted_player_id: 3}
│              → INSERT INTO match_mvp_votes
│
├─ Jogador C: POST /api/matches/{id}/mvp-vote
│              body: {voted_player_id: 1}
│              → INSERT INTO match_mvp_votes
│
└─ Jogador D: (não vota)
│
▼
T+5min: Janela fecha
│
│ Votação:
│ Player 3: 2 votos  ← VENCEDOR
│ Player 1: 1 voto
│
▼
T+5min: [Cron Job executa a cada minuto]
│
│ processMatchMVP(match_id)
│
├─> SELECT voted_player_id, COUNT(*) as votes
│   FROM match_mvp_votes
│   WHERE match_id = X
│   GROUP BY voted_player_id
│   ORDER BY votes DESC
│   LIMIT 1
│
│   Resultado: Player 3 (2 votos)
│
├─> UPDATE matches
│   SET mvp_player_id = 3,
│       mvp_vote_count = 2
│   WHERE id = X
│
├─> UPDATE match_player_performance
│   SET is_mvp = TRUE,
│       received_mvp_votes = 2
│   WHERE match_id = X AND player_id = 3
│
├─> UPDATE players
│   SET mvp_count = mvp_count + 1
│   WHERE id = 3
│
└─> checkAndUnlockAchievements(3)
    │
    └─> Se mvp_count == 10:
        └─> Desbloquear "MVP Frequente"
            └─> Discord Webhook: "Player 3 desbloqueou MVP Frequente!"
```

---

## 🎨 Hierarquia Visual - Design System

```
┌─────────────────────────────────────────────────────────────┐
│                     CSS VARIABLES (Root)                    │
├─────────────────────────────────────────────────────────────┤
│ • Cores (--purple-neon, --bg-primary, ...)                 │
│ • Tipografia (--text-xl, --weight-bold, ...)               │
│ • Espaçamento (--space-4, --space-6, ...)                  │
│ • Sombras (--shadow-lg, --shadow-glow, ...)                │
│ • Transições (--transition-base, ...)                      │
└────────────────────────┬────────────────────────────────────┘
                         │
          ┌──────────────┼──────────────┐
          │              │              │
          ▼              ▼              ▼
┌──────────────┐ ┌────────────┐ ┌────────────┐
│ COMPONENTES  │ │  LAYOUTS   │ │  PÁGINAS   │
│ ATÔMICOS     │ │            │ │            │
├──────────────┤ ├────────────┤ ├────────────┤
│ • .btn       │ │ • .card    │ │ • .profile │
│ • .badge     │ │ • .container│ │   -hero   │
│ • .progress  │ │ • .grid    │ │ • .match   │
│   -bar       │ │            │ │   -card   │
│ • .tooltip   │ │            │ │ • .achieve │
│ • .skeleton  │ │            │ │   -grid   │
└──────────────┘ └────────────┘ └────────────┘
          │              │              │
          └──────────────┼──────────────┘
                         │
                         ▼
              ┌──────────────────┐
              │  TEMAS/VARIAÇÕES │
              ├──────────────────┤
              │ • .btn-primary   │
              │ • .btn-outline   │
              │ • .card-hero     │
              │ • .badge-success │
              │ • .rarity-epic   │
              └──────────────────┘
                         │
                         ▼
              ┌──────────────────┐
              │  ESTADOS         │
              ├──────────────────┤
              │ • :hover         │
              │ • :active        │
              │ • :disabled      │
              │ • .loading       │
              │ • .error         │
              └──────────────────┘
```

---

## 📱 Responsividade - Breakpoints

```
┌────────────────────────────────────────────────────────────┐
│                    DESKTOP (> 1024px)                      │
├────────────────────────────────────────────────────────────┤
│  ┌──────────┐  ┌─────────────────────────────────────┐   │
│  │          │  │  Hero Section                       │   │
│  │  Avatar  │  │  Nome + Liga + MMR                  │   │
│  │  150px   │  │  Badges [🌟] [💯] [🎯]             │   │
│  │          │  │  Stats: 54% | 120 | WWLW            │   │
│  └──────────┘  └─────────────────────────────────────┘   │
│                                                            │
│  [Resumo] [Histórico] [Stats] [Conquistas] [Config]      │
│                                                            │
│  ┌──────────┬──────────┬──────────┐                      │
│  │  Card 1  │  Card 2  │  Card 3  │  (Grid 3 cols)       │
│  └──────────┴──────────┴──────────┘                      │
└────────────────────────────────────────────────────────────┘

                         ▼ 768px - 1023px

┌────────────────────────────────────────────────────────────┐
│                    TABLET (768-1023px)                     │
├────────────────────────────────────────────────────────────┤
│         ┌────────┐                                         │
│         │ Avatar │   Nome + Liga + MMR                    │
│         │ 120px  │   Badges [🌟] [💯]                    │
│         └────────┘   Stats: 54% | 120                     │
│                                                            │
│  [Resumo] [Histórico] [Stats] [Conquistas] →             │
│                                                            │
│  ┌──────────┬──────────┐                                  │
│  │  Card 1  │  Card 2  │  (Grid 2 cols)                  │
│  ├──────────┴──────────┤                                  │
│  │      Card 3         │                                  │
│  └─────────────────────┘                                  │
└────────────────────────────────────────────────────────────┘

                         ▼ < 767px

┌──────────────────────────┐
│   MOBILE (< 767px)       │
├──────────────────────────┤
│     ┌────────┐           │
│     │ Avatar │           │
│     │ 100px  │           │
│     └────────┘           │
│   Nome + Liga            │
│   MMR: 1,845 (+23)       │
│   [🌟] [💯]             │
│   54% | 120              │
│                          │
│ < [Resumo][Histórico] > │
│                          │
│ ┌──────────────────────┐ │
│ │      Card 1          │ │
│ ├──────────────────────┤ │
│ │      Card 2          │ │ (1 col)
│ ├──────────────────────┤ │
│ │      Card 3          │ │
│ └──────────────────────┘ │
└──────────────────────────┘
```

---

**Fim dos diagramas visuais!**

Consulte os outros documentos para detalhes de implementação.
