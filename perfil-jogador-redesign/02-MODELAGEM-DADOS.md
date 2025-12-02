# 🗄️ Modelagem de Dados - Sistema de Perfil

## 📋 Visão Geral das Tabelas

```
players (já existe, estender)
├── player_stats (nova - estatísticas agregadas)
├── player_position_preferences (nova - preferências de posição)
├── player_settings (nova - configurações)
├── player_achievements (nova - conquistas desbloqueadas)
├── player_equipped_achievements (nova - conquistas equipadas)
├── player_reputation (nova - sistema de reputação)
└── match_player_performance (nova - performance individual por partida)

matches (já existe, estender)
├── match_mvp_votes (nova - votos de MVP)
└── match_player_feedback (nova - feedback pós-partida)

achievements_definitions (nova - catálogo de conquistas)
```

---

## 📊 1. TABELA: `players` (Extensão)

### Campos Existentes (assumidos)
```sql
id INT PRIMARY KEY AUTO_INCREMENT
discord_id VARCHAR(100) UNIQUE NOT NULL
discord_username VARCHAR(100) NOT NULL
discord_discriminator VARCHAR(10)
discord_avatar VARCHAR(255)
mmr INT DEFAULT 1000
league_tier ENUM('bronze','silver','gold','platinum','diamond','elite','master','challenger')
league_division INT DEFAULT 4  -- 4, 3, 2, 1
is_admin BOOLEAN DEFAULT FALSE
can_league_queue BOOLEAN DEFAULT TRUE
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
```

### Novos Campos a Adicionar
```sql
ALTER TABLE players ADD COLUMN main_position ENUM('gk','fixo','ala','pivo') DEFAULT NULL;
ALTER TABLE players ADD COLUMN mmr_variation INT DEFAULT 0;  -- variação do último jogo
ALTER TABLE players ADD COLUMN profile_visibility ENUM('public','league_only','private') DEFAULT 'public';
ALTER TABLE players ADD COLUMN total_matches_played INT DEFAULT 0;
ALTER TABLE players ADD COLUMN total_wins INT DEFAULT 0;
ALTER TABLE players ADD COLUMN total_losses INT DEFAULT 0;
ALTER TABLE players ADD COLUMN mvp_count INT DEFAULT 0;
ALTER TABLE players ADD COLUMN current_winstreak INT DEFAULT 0;  -- positivo = wins, negativo = losses
ALTER TABLE players ADD COLUMN best_winstreak INT DEFAULT 0;
ALTER TABLE players ADD COLUMN last_match_at TIMESTAMP NULL;
```

### Índices
```sql
CREATE INDEX idx_players_mmr ON players(mmr);
CREATE INDEX idx_players_league ON players(league_tier, league_division);
CREATE INDEX idx_players_discord ON players(discord_id);
```

---

## 📈 2. TABELA: `player_stats` (Nova)

### Estrutura
```sql
CREATE TABLE player_stats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    player_id INT NOT NULL,
    position ENUM('gk','fixo','ala','pivo','overall') NOT NULL,  -- 'overall' = todas posições
    period ENUM('season','all_time') DEFAULT 'season',

    -- Partidas
    matches_played INT DEFAULT 0,
    matches_won INT DEFAULT 0,
    matches_lost INT DEFAULT 0,
    winrate DECIMAL(5,2) DEFAULT 0.00,  -- 0-100

    -- Performance Geral
    average_rating DECIMAL(3,2) DEFAULT 0.00,  -- 0-10
    mvp_count INT DEFAULT 0,

    -- Estatísticas Ofensivas
    total_goals INT DEFAULT 0,
    total_assists INT DEFAULT 0,
    total_dangerous_shots INT DEFAULT 0,
    goals_per_match DECIMAL(4,2) DEFAULT 0.00,
    assists_per_match DECIMAL(4,2) DEFAULT 0.00,
    goal_participation_percent DECIMAL(5,2) DEFAULT 0.00,  -- % de gols que participou

    -- Estatísticas Defensivas
    total_tackles INT DEFAULT 0,
    total_interceptions INT DEFAULT 0,
    total_ball_recoveries INT DEFAULT 0,
    tackles_per_match DECIMAL(4,2) DEFAULT 0.00,
    interceptions_per_match DECIMAL(4,2) DEFAULT 0.00,

    -- Goleiro (apenas position='gk')
    total_saves INT DEFAULT 0,
    total_goals_conceded INT DEFAULT 0,
    saves_per_match DECIMAL(4,2) DEFAULT 0.00,
    clean_sheets INT DEFAULT 0,

    -- Atributos do Radar (0-100)
    attr_finishing INT DEFAULT 50,
    attr_passing INT DEFAULT 50,
    attr_defense INT DEFAULT 50,
    attr_physical INT DEFAULT 50,
    attr_vision INT DEFAULT 50,
    attr_positioning INT DEFAULT 50,
    attr_speed INT DEFAULT 50,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    UNIQUE KEY unique_player_position_period (player_id, position, period)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Índices
```sql
CREATE INDEX idx_player_stats_player ON player_stats(player_id);
CREATE INDEX idx_player_stats_position ON player_stats(position);
CREATE INDEX idx_player_stats_period ON player_stats(period);
```

### Explicação
- Cada jogador tem **múltiplos registros**: 1 para cada posição + 1 'overall'
- Cada registro pode ser 'season' (temporada atual) ou 'all_time'
- Exemplo: Player ID 1 terá 10 registros (5 posições × 2 períodos)
- Atributos do radar são calculados com base nas estatísticas ao final de cada partida

---

## 🎯 3. TABELA: `player_position_preferences` (Nova)

### Estrutura
```sql
CREATE TABLE player_position_preferences (
    id INT PRIMARY KEY AUTO_INCREMENT,
    player_id INT NOT NULL,
    position ENUM('gk','fixo','ala','pivo') NOT NULL,
    priority INT NOT NULL,  -- 1 (mais preferida) a 4 (menos preferida)
    accept_captain BOOLEAN DEFAULT FALSE,  -- aceita ser capitão nessa posição

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    UNIQUE KEY unique_player_position (player_id, position),
    UNIQUE KEY unique_player_priority (player_id, priority)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Exemplo de Dados
```sql
-- Jogador 1: Prefere Pivô > Ala > Fixo > GK
INSERT INTO player_position_preferences VALUES
(1, 1, 'pivo', 1, TRUE),   -- aceita capitão como pivô
(2, 1, 'ala', 2, TRUE),     -- aceita capitão como ala
(3, 1, 'fixo', 3, FALSE),   -- não aceita capitão como fixo
(4, 1, 'gk', 4, FALSE);     -- não aceita capitão como GK
```

### Índices
```sql
CREATE INDEX idx_position_prefs_player ON player_position_preferences(player_id);
```

---

## ⚙️ 4. TABELA: `player_settings` (Nova)

### Estrutura
```sql
CREATE TABLE player_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    player_id INT NOT NULL UNIQUE,

    -- Preferências Gerais
    prefer_not_gk BOOLEAN DEFAULT FALSE,

    -- Notificações Discord
    notify_queue_threshold INT DEFAULT 8,  -- notificar quando fila atingir X jogadores (0 = desabilitado)
    notify_match_created BOOLEAN DEFAULT TRUE,
    notify_draft_turn BOOLEAN DEFAULT TRUE,
    notify_friends_in_queue BOOLEAN DEFAULT FALSE,

    -- Notificações E-mail
    email_weekly_summary BOOLEAN DEFAULT FALSE,
    email_moderation_alerts BOOLEAN DEFAULT TRUE,

    -- Privacidade
    show_full_history BOOLEAN DEFAULT TRUE,
    show_achievements BOOLEAN DEFAULT TRUE,
    hide_stats_from_others BOOLEAN DEFAULT FALSE,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Valores Padrão
Ao criar um novo jogador, inserir registro com padrões acima.

---

## 🏆 5. TABELA: `achievements_definitions` (Nova)

### Estrutura
```sql
CREATE TABLE achievements_definitions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    achievement_key VARCHAR(50) UNIQUE NOT NULL,  -- ex: 'matches_100', 'mvp_10'
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    icon VARCHAR(50) NOT NULL,  -- emoji ou nome do SVG
    rarity ENUM('common','rare','epic','legendary') DEFAULT 'common',

    -- Critérios de Desbloqueio (JSON ou campos separados)
    unlock_type ENUM('matches_played','wins','mvp_count','winstreak','multi_position','clean_record','custom') NOT NULL,
    unlock_threshold INT DEFAULT NULL,  -- ex: 100 para 'matches_100'
    unlock_criteria JSON DEFAULT NULL,  -- para critérios complexos

    -- Ordem de exibição
    display_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Exemplo de Dados
```sql
INSERT INTO achievements_definitions (achievement_key, name, description, icon, rarity, unlock_type, unlock_threshold) VALUES
('matches_10', 'Iniciante', 'Jogou 10 partidas ranqueadas', '🎮', 'common', 'matches_played', 10),
('matches_50', 'Veterano', 'Jogou 50 partidas ranqueadas', '⚔️', 'common', 'matches_played', 50),
('matches_100', 'Centurião', 'Jogou 100 partidas ranqueadas', '💯', 'rare', 'matches_played', 100),
('matches_500', 'Lenda Viva', 'Jogou 500 partidas ranqueadas', '👑', 'legendary', 'matches_played', 500),

('mvp_1', 'Primeira Estrela', 'Foi MVP pela primeira vez', '⭐', 'common', 'mvp_count', 1),
('mvp_10', 'MVP Frequente', 'Foi MVP 10 vezes', '🌟', 'rare', 'mvp_count', 10),
('mvp_50', 'Superstar', 'Foi MVP 50 vezes', '✨', 'epic', 'mvp_count', 50),

('winstreak_5', 'Sequência de Ouro', '5 vitórias seguidas', '🔥', 'rare', 'winstreak', 5),
('winstreak_10', 'Imparável', '10 vitórias seguidas', '💥', 'epic', 'winstreak', 10),

('multi_position', 'Multi-Função', 'Jogou pelo menos 10 partidas em cada posição', '🎯', 'epic', 'multi_position', 10),

('clean_record_30', 'Jogador Exemplar', '30 partidas seguidas sem denúncia', '🛡️', 'rare', 'clean_record', 30),

('first_win', 'Primeira Vitória', 'Venceu sua primeira partida', '🏅', 'common', 'wins', 1),
('wins_50', 'Campeão', '50 vitórias', '🏆', 'rare', 'wins', 50),
('wins_100', 'Grande Campeão', '100 vitórias', '👑', 'epic', 'wins', 100),

('elite_tier', 'Elite Alcançada', 'Alcançou a liga Elite', '💎', 'epic', 'custom', NULL),
('challenger_tier', 'Challenger', 'Alcançou a liga Challenger', '🌠', 'legendary', 'custom', NULL);
```

### Índices
```sql
CREATE INDEX idx_achievements_key ON achievements_definitions(achievement_key);
CREATE INDEX idx_achievements_rarity ON achievements_definitions(rarity);
```

---

## 🎖️ 6. TABELA: `player_achievements` (Nova)

### Estrutura
```sql
CREATE TABLE player_achievements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    player_id INT NOT NULL,
    achievement_id INT NOT NULL,

    unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Progresso (para mostrar barra de progresso em conquistas bloqueadas)
    progress_current INT DEFAULT 0,  -- ex: jogou 45 partidas
    progress_required INT DEFAULT 0, -- ex: precisa de 100

    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    FOREIGN KEY (achievement_id) REFERENCES achievements_definitions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_player_achievement (player_id, achievement_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Índices
```sql
CREATE INDEX idx_player_achievements_player ON player_achievements(player_id);
CREATE INDEX idx_player_achievements_unlocked ON player_achievements(unlocked_at);
```

---

## 🌟 7. TABELA: `player_equipped_achievements` (Nova)

### Estrutura
```sql
CREATE TABLE player_equipped_achievements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    player_id INT NOT NULL UNIQUE,

    slot_1_achievement_id INT DEFAULT NULL,
    slot_2_achievement_id INT DEFAULT NULL,
    slot_3_achievement_id INT DEFAULT NULL,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    FOREIGN KEY (slot_1_achievement_id) REFERENCES achievements_definitions(id) ON DELETE SET NULL,
    FOREIGN KEY (slot_2_achievement_id) REFERENCES achievements_definitions(id) ON DELETE SET NULL,
    FOREIGN KEY (slot_3_achievement_id) REFERENCES achievements_definitions(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Validação
- Apenas conquistas desbloqueadas (que existem em `player_achievements`) podem ser equipadas
- Validação no backend antes de salvar

---

## 💬 8. TABELA: `player_reputation` (Nova)

### Estrutura
```sql
CREATE TABLE player_reputation (
    id INT PRIMARY KEY AUTO_INCREMENT,
    player_id INT NOT NULL UNIQUE,

    -- Contadores de Feedback Positivo
    feedback_good_communication INT DEFAULT 0,
    feedback_played_serious INT DEFAULT 0,
    feedback_team_player INT DEFAULT 0,
    feedback_positive_attitude INT DEFAULT 0,

    -- Contadores de Feedback Negativo (privado, apenas para admins)
    feedback_toxic INT DEFAULT 0,
    feedback_afk INT DEFAULT 0,
    feedback_troll INT DEFAULT 0,

    -- Score geral de reputação (0-100, calculado)
    reputation_score INT DEFAULT 50,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Cálculo do Reputation Score
```
reputation_score = 50 (base)
                   + (feedback_good_communication * 2)
                   + (feedback_played_serious * 2)
                   + (feedback_team_player * 3)
                   + (feedback_positive_attitude * 2)
                   - (feedback_toxic * 5)
                   - (feedback_afk * 4)
                   - (feedback_troll * 4)

Mínimo: 0, Máximo: 100
```

Atualizar após cada feedback recebido.

---

## 🏅 9. TABELA: `matches` (Extensão)

### Campos Existentes (assumidos)
```sql
id INT PRIMARY KEY AUTO_INCREMENT
draft_id INT
team_a_score INT
team_b_score INT
winning_team ENUM('team_a','team_b',NULL)
match_status ENUM('pending','in_progress','completed','cancelled')
created_at TIMESTAMP
completed_at TIMESTAMP NULL
```

### Novos Campos a Adicionar
```sql
ALTER TABLE matches ADD COLUMN mvp_player_id INT DEFAULT NULL;
ALTER TABLE matches ADD COLUMN mvp_vote_count INT DEFAULT 0;

ALTER TABLE matches ADD FOREIGN KEY (mvp_player_id) REFERENCES players(id) ON DELETE SET NULL;
```

---

## 🎖️ 10. TABELA: `match_mvp_votes` (Nova)

### Estrutura
```sql
CREATE TABLE match_mvp_votes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    match_id INT NOT NULL,
    voter_player_id INT NOT NULL,  -- quem votou
    voted_player_id INT NOT NULL,  -- em quem votou

    voted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    FOREIGN KEY (voter_player_id) REFERENCES players(id) ON DELETE CASCADE,
    FOREIGN KEY (voted_player_id) REFERENCES players(id) ON DELETE CASCADE,
    UNIQUE KEY unique_voter_match (match_id, voter_player_id)  -- 1 voto por jogador por partida
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Índices
```sql
CREATE INDEX idx_mvp_votes_match ON match_mvp_votes(match_id);
CREATE INDEX idx_mvp_votes_voted_player ON match_mvp_votes(voted_player_id);
```

### Lógica de Contagem
Após período de votação (ex: 5 minutos pós-partida):
1. Contar votos: `SELECT voted_player_id, COUNT(*) as votes FROM match_mvp_votes WHERE match_id = X GROUP BY voted_player_id ORDER BY votes DESC LIMIT 1`
2. Atualizar `matches.mvp_player_id` e `matches.mvp_vote_count`
3. Incrementar `players.mvp_count` do vencedor

---

## 💭 11. TABELA: `match_player_feedback` (Nova)

### Estrutura
```sql
CREATE TABLE match_player_feedback (
    id INT PRIMARY KEY AUTO_INCREMENT,
    match_id INT NOT NULL,
    reviewer_player_id INT NOT NULL,  -- quem está dando feedback
    reviewed_player_id INT NOT NULL,  -- quem está recebendo feedback

    feedback_type ENUM(
        'good_communication',
        'played_serious',
        'team_player',
        'positive_attitude',
        'toxic',
        'afk',
        'troll'
    ) NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_player_id) REFERENCES players(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_player_id) REFERENCES players(id) ON DELETE CASCADE,
    UNIQUE KEY unique_feedback (match_id, reviewer_player_id, reviewed_player_id, feedback_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Índices
```sql
CREATE INDEX idx_feedback_match ON match_player_feedback(match_id);
CREATE INDEX idx_feedback_reviewed ON match_player_feedback(reviewed_player_id);
```

### Regras
- Cada jogador pode dar **múltiplos tipos de feedback** para outro jogador na mesma partida
- Ex: Pode marcar "good_communication" + "team_player" para o mesmo jogador
- Não pode dar feedback para si mesmo
- Apenas jogadores da partida podem dar feedback

### Processamento
Após partida, ao receber feedbacks:
1. Inserir em `match_player_feedback`
2. Atualizar contadores em `player_reputation`
3. Recalcular `reputation_score`

---

## 📊 12. TABELA: `match_player_performance` (Nova)

### Estrutura
```sql
CREATE TABLE match_player_performance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    match_id INT NOT NULL,
    player_id INT NOT NULL,

    position_played ENUM('gk','fixo','ala','pivo') NOT NULL,
    team ENUM('team_a','team_b') NOT NULL,

    -- Rating da Partida
    performance_rating DECIMAL(3,2) DEFAULT NULL,  -- 0-10 (calculado ou manual)

    -- Estatísticas Ofensivas
    goals INT DEFAULT 0,
    assists INT DEFAULT 0,
    dangerous_shots INT DEFAULT 0,

    -- Estatísticas Defensivas
    tackles INT DEFAULT 0,
    interceptions INT DEFAULT 0,
    ball_recoveries INT DEFAULT 0,

    -- Goleiro
    saves INT DEFAULT 0,
    goals_conceded INT DEFAULT 0,

    -- MMR
    mmr_before INT NOT NULL,
    mmr_after INT NOT NULL,
    mmr_change INT NOT NULL,  -- pode ser negativo

    -- MVP
    received_mvp_votes INT DEFAULT 0,
    is_mvp BOOLEAN DEFAULT FALSE,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    UNIQUE KEY unique_match_player (match_id, player_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Índices
```sql
CREATE INDEX idx_performance_match ON match_player_performance(match_id);
CREATE INDEX idx_performance_player ON match_player_performance(player_id);
CREATE INDEX idx_performance_rating ON match_player_performance(performance_rating);
```

### Cálculo do Performance Rating

**Fórmula Base** (0-10):
```
rating = 5.0 (base)
       + (goals * 0.8)
       + (assists * 0.5)
       + (dangerous_shots * 0.1)
       + (tackles * 0.2)
       + (interceptions * 0.15)
       + (ball_recoveries * 0.1)
       + (is_winner ? 1.0 : -0.5)
       + (is_mvp ? 1.5 : 0)

Para Goleiro:
rating = 5.0
       + (saves * 0.3)
       - (goals_conceded * 0.4)
       + (clean_sheet ? 2.0 : 0)
       + (is_winner ? 1.0 : -0.5)
       + (is_mvp ? 1.5 : 0)

Clamp entre 0 e 10
```

Ajustar pesos conforme balanceamento desejado.

---

## 🔄 13. Fluxo de Atualização Pós-Partida

Quando uma partida é **concluída**:

### 1. Inserir Performances
```sql
INSERT INTO match_player_performance (match_id, player_id, position_played, team, mmr_before, mmr_after, mmr_change, goals, assists, ...)
VALUES (...);
```

### 2. Calcular Rating de Cada Jogador
```php
foreach ($players as $player) {
    $rating = calculatePerformanceRating($player->stats, $player->position, $won);
    updatePerformanceRating($matchId, $playerId, $rating);
}
```

### 3. Atualizar Stats Agregadas
```php
foreach ($players as $player) {
    updatePlayerStats($player->id, $player->position, 'season', $matchStats);
    updatePlayerStats($player->id, $player->position, 'all_time', $matchStats);
    updatePlayerStats($player->id, 'overall', 'season', $matchStats);
    updatePlayerStats($player->id, 'overall', 'all_time', $matchStats);
}
```

### 4. Atualizar Tabela Players
```sql
UPDATE players SET
    total_matches_played = total_matches_played + 1,
    total_wins = total_wins + (is_winner ? 1 : 0),
    total_losses = total_losses + (is_winner ? 0 : 1),
    mmr = new_mmr,
    mmr_variation = mmr_change,
    current_winstreak = calculate_winstreak(),
    last_match_at = NOW()
WHERE id = ?;
```

### 5. Verificar e Desbloquear Conquistas
```php
checkAndUnlockAchievements($playerId);
// Ex: Se jogou 100 partidas, desbloquear 'matches_100'
// Se atingiu 10 wins seguidas, desbloquear 'winstreak_10'
```

### 6. Processar Votos de MVP (após período de votação)
```sql
-- Contar votos
SELECT voted_player_id, COUNT(*) as votes
FROM match_mvp_votes
WHERE match_id = ?
GROUP BY voted_player_id
ORDER BY votes DESC
LIMIT 1;

-- Atualizar match
UPDATE matches SET mvp_player_id = ?, mvp_vote_count = ? WHERE id = ?;

-- Atualizar jogador
UPDATE players SET mvp_count = mvp_count + 1 WHERE id = ?;

-- Marcar na performance
UPDATE match_player_performance SET is_mvp = TRUE WHERE match_id = ? AND player_id = ?;
```

### 7. Processar Feedbacks de Reputação
```php
foreach ($feedbacks as $feedback) {
    insertFeedback($matchId, $reviewerId, $reviewedId, $feedbackType);
    updateReputationCounter($reviewedId, $feedbackType);
}
recalculateReputationScore($reviewedId);
```

---

## 📐 14. Queries Úteis

### Buscar Perfil Completo
```sql
SELECT
    p.*,
    ps_overall.average_rating,
    ps_overall.winrate,
    pr.reputation_score,
    pr.feedback_good_communication,
    pr.feedback_played_serious,
    pr.feedback_team_player
FROM players p
LEFT JOIN player_stats ps_overall ON ps_overall.player_id = p.id
    AND ps_overall.position = 'overall'
    AND ps_overall.period = 'season'
LEFT JOIN player_reputation pr ON pr.player_id = p.id
WHERE p.id = ?;
```

### Buscar Histórico de Partidas (paginado)
```sql
SELECT
    m.id,
    m.team_a_score,
    m.team_b_score,
    m.winning_team,
    m.completed_at,
    mpp.position_played,
    mpp.team,
    mpp.mmr_change,
    mpp.performance_rating,
    mpp.is_mvp
FROM match_player_performance mpp
JOIN matches m ON m.id = mpp.match_id
WHERE mpp.player_id = ?
    AND m.match_status = 'completed'
ORDER BY m.completed_at DESC
LIMIT ? OFFSET ?;
```

### Buscar Stats por Posição
```sql
SELECT * FROM player_stats
WHERE player_id = ?
    AND period = 'season'
    AND position IN ('gk','fixo','ala','pivo')
ORDER BY FIELD(position, 'gk','fixo','ala','pivo');
```

### Buscar Conquistas Desbloqueadas
```sql
SELECT
    ad.id,
    ad.achievement_key,
    ad.name,
    ad.description,
    ad.icon,
    ad.rarity,
    pa.unlocked_at
FROM player_achievements pa
JOIN achievements_definitions ad ON ad.id = pa.achievement_id
WHERE pa.player_id = ?
ORDER BY pa.unlocked_at DESC;
```

### Buscar Conquistas Bloqueadas (com progresso)
```sql
SELECT
    ad.id,
    ad.achievement_key,
    ad.name,
    ad.description,
    ad.icon,
    ad.rarity,
    ad.unlock_type,
    ad.unlock_threshold,
    CASE
        WHEN ad.unlock_type = 'matches_played' THEN p.total_matches_played
        WHEN ad.unlock_type = 'wins' THEN p.total_wins
        WHEN ad.unlock_type = 'mvp_count' THEN p.mvp_count
        WHEN ad.unlock_type = 'winstreak' THEN p.best_winstreak
        ELSE 0
    END as current_progress,
    ad.unlock_threshold as required_progress
FROM achievements_definitions ad
CROSS JOIN players p
LEFT JOIN player_achievements pa ON pa.achievement_id = ad.id AND pa.player_id = p.id
WHERE p.id = ?
    AND pa.id IS NULL  -- não desbloqueada
    AND ad.is_active = TRUE
ORDER BY ad.display_order;
```

### Buscar Conquistas Equipadas
```sql
SELECT
    ad1.id as slot_1_id,
    ad1.name as slot_1_name,
    ad1.icon as slot_1_icon,
    ad2.id as slot_2_id,
    ad2.name as slot_2_name,
    ad2.icon as slot_2_icon,
    ad3.id as slot_3_id,
    ad3.name as slot_3_name,
    ad3.icon as slot_3_icon
FROM player_equipped_achievements pea
LEFT JOIN achievements_definitions ad1 ON ad1.id = pea.slot_1_achievement_id
LEFT JOIN achievements_definitions ad2 ON ad2.id = pea.slot_2_achievement_id
LEFT JOIN achievements_definitions ad3 ON ad3.id = pea.slot_3_achievement_id
WHERE pea.player_id = ?;
```

---

## 🔧 15. Migrations (Exemplo em PHP)

### Migration: Criar Tabelas
```php
<?php
// migrations/2025_01_create_player_profile_tables.php

function up($pdo) {
    // player_stats
    $pdo->exec("CREATE TABLE player_stats (...);");

    // player_position_preferences
    $pdo->exec("CREATE TABLE player_position_preferences (...);");

    // player_settings
    $pdo->exec("CREATE TABLE player_settings (...);");

    // achievements_definitions
    $pdo->exec("CREATE TABLE achievements_definitions (...);");

    // player_achievements
    $pdo->exec("CREATE TABLE player_achievements (...);");

    // player_equipped_achievements
    $pdo->exec("CREATE TABLE player_equipped_achievements (...);");

    // player_reputation
    $pdo->exec("CREATE TABLE player_reputation (...);");

    // match_mvp_votes
    $pdo->exec("CREATE TABLE match_mvp_votes (...);");

    // match_player_feedback
    $pdo->exec("CREATE TABLE match_player_feedback (...);");

    // match_player_performance
    $pdo->exec("CREATE TABLE match_player_performance (...);");

    echo "✅ Tabelas criadas com sucesso!\n";
}

function down($pdo) {
    // Reverter em ordem inversa
    $pdo->exec("DROP TABLE IF EXISTS match_player_performance;");
    $pdo->exec("DROP TABLE IF EXISTS match_player_feedback;");
    $pdo->exec("DROP TABLE IF EXISTS match_mvp_votes;");
    $pdo->exec("DROP TABLE IF EXISTS player_reputation;");
    $pdo->exec("DROP TABLE IF EXISTS player_equipped_achievements;");
    $pdo->exec("DROP TABLE IF EXISTS player_achievements;");
    $pdo->exec("DROP TABLE IF EXISTS achievements_definitions;");
    $pdo->exec("DROP TABLE IF EXISTS player_settings;");
    $pdo->exec("DROP TABLE IF EXISTS player_position_preferences;");
    $pdo->exec("DROP TABLE IF EXISTS player_stats;");

    echo "⚠️ Tabelas removidas!\n";
}
```

### Migration: Popular Conquistas
```php
<?php
// migrations/2025_02_seed_achievements.php

function up($pdo) {
    $achievements = [
        ['matches_10', 'Iniciante', 'Jogou 10 partidas ranqueadas', '🎮', 'common', 'matches_played', 10],
        ['matches_50', 'Veterano', 'Jogou 50 partidas ranqueadas', '⚔️', 'common', 'matches_played', 50],
        // ... (todas as conquistas do exemplo anterior)
    ];

    $stmt = $pdo->prepare("INSERT INTO achievements_definitions (achievement_key, name, description, icon, rarity, unlock_type, unlock_threshold) VALUES (?, ?, ?, ?, ?, ?, ?)");

    foreach ($achievements as $ach) {
        $stmt->execute($ach);
    }

    echo "✅ " . count($achievements) . " conquistas inseridas!\n";
}
```

### Migration: Inicializar Stats Existentes
```php
<?php
// migrations/2025_03_init_existing_player_stats.php

function up($pdo) {
    // Para cada jogador existente, criar registros em player_stats, player_settings, etc.
    $players = $pdo->query("SELECT id FROM players")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($players as $playerId) {
        // Criar stats
        $positions = ['overall', 'gk', 'fixo', 'ala', 'pivo'];
        $periods = ['season', 'all_time'];

        foreach ($positions as $pos) {
            foreach ($periods as $period) {
                $pdo->prepare("INSERT INTO player_stats (player_id, position, period) VALUES (?, ?, ?)")
                    ->execute([$playerId, $pos, $period]);
            }
        }

        // Criar settings com defaults
        $pdo->prepare("INSERT INTO player_settings (player_id) VALUES (?)")
            ->execute([$playerId]);

        // Criar reputation
        $pdo->prepare("INSERT INTO player_reputation (player_id) VALUES (?)")
            ->execute([$playerId]);

        // Criar equipped achievements (vazio)
        $pdo->prepare("INSERT INTO player_equipped_achievements (player_id) VALUES (?)")
            ->execute([$playerId]);
    }

    echo "✅ Stats inicializadas para " . count($players) . " jogadores!\n";
}
```

---

## 📊 16. Backup e Otimização

### Backup Recomendado
```bash
# Backup diário automatizado
mysqldump -u user -p database_name \
    players \
    player_stats \
    player_achievements \
    match_player_performance \
    > backup_$(date +%Y%m%d).sql
```

### Otimização de Índices
```sql
-- Analisar queries lentas
EXPLAIN SELECT ... FROM player_stats WHERE ...;

-- Adicionar índices compostos se necessário
CREATE INDEX idx_stats_player_period ON player_stats(player_id, period);
CREATE INDEX idx_performance_player_date ON match_player_performance(player_id, created_at DESC);
```

### Limpeza de Dados Antigos
```sql
-- Opcional: Limpar feedbacks muito antigos (> 1 ano)
DELETE FROM match_player_feedback
WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR);

-- Arquivar partidas antigas em tabela separada
INSERT INTO matches_archived SELECT * FROM matches
WHERE completed_at < DATE_SUB(NOW(), INTERVAL 2 YEAR);
```

---

**Próximo documento**: Endpoints de API com Exemplos JSON
