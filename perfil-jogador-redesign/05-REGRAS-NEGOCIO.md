# ⚖️ Regras de Negócio e Cálculos

## 📋 Visão Geral

Documentação completa das regras de negócio, fórmulas de cálculo e lógica do sistema de perfil.

---

## 🎮 1. Sistema de MMR (Matchmaking Rating)

### Conceito
O MMR é a pontuação que determina a liga/divisão do jogador e é usado para balancear partidas.

### Valores Iniciais
- **Novo jogador**: 1000 MMR
- **Liga Bronze IV**: 0-999 MMR
- **Liga Bronze III**: 1000-1099 MMR
- (E assim por diante)

### Cálculo de MMR Ganho/Perdido por Partida

#### Fórmula Base (inspirada em Elo)
```
expected_score = 1 / (1 + 10^((opponent_avg_mmr - player_mmr) / 400))

mmr_change = K * (actual_score - expected_score)

Onde:
- K = fator de ajuste (16-32 dependendo do contexto)
- actual_score = 1 para vitória, 0 para derrota
- opponent_avg_mmr = MMR médio do time adversário
```

#### Implementação Simplificada
```php
function calculateMMRChange($playerMMR, $teamAvgMMR, $opponentAvgMMR, $won) {
    // K-factor: maior para jogadores novos, menor para veteranos
    $kFactor = 24;

    // Diferença de MMR entre os times
    $mmrDiff = $opponentAvgMMR - $teamAvgMMR;

    // Base de ganho/perda
    $baseChange = 18;

    // Ajuste baseado na diferença de MMR
    // Se vencer time mais forte, ganha mais; se perder para mais fraco, perde mais
    $adjustment = ($mmrDiff / 100) * 5;  // ±5 pontos a cada 100 MMR de diferença

    if ($won) {
        $mmrChange = $baseChange + $adjustment;
    } else {
        $mmrChange = -($baseChange - $adjustment);
    }

    // Limites: mínimo ±10, máximo ±30
    $mmrChange = max(-30, min(30, $mmrChange));

    return round($mmrChange);
}
```

#### Exemplo
```
Jogador A (MMR 1800) no Time A (avg 1780) vs Time B (avg 1820)

Se vencer:
  base = 18
  adjustment = (1820 - 1780) / 100 * 5 = 2
  mmr_change = 18 + 2 = +20 MMR

Se perder:
  mmr_change = -(18 - 2) = -16 MMR
```

### Atualização de Liga/Divisão

#### Thresholds de Liga
```php
$leagueTiers = [
    ['tier' => 'bronze',     'division' => 4, 'min_mmr' => 0,    'max_mmr' => 999],
    ['tier' => 'bronze',     'division' => 3, 'min_mmr' => 1000, 'max_mmr' => 1099],
    ['tier' => 'bronze',     'division' => 2, 'min_mmr' => 1100, 'max_mmr' => 1199],
    ['tier' => 'bronze',     'division' => 1, 'min_mmr' => 1200, 'max_mmr' => 1299],

    ['tier' => 'silver',     'division' => 4, 'min_mmr' => 1300, 'max_mmr' => 1399],
    ['tier' => 'silver',     'division' => 3, 'min_mmr' => 1400, 'max_mmr' => 1499],
    ['tier' => 'silver',     'division' => 2, 'min_mmr' => 1500, 'max_mmr' => 1599],
    ['tier' => 'silver',     'division' => 1, 'min_mmr' => 1600, 'max_mmr' => 1699],

    ['tier' => 'gold',       'division' => 4, 'min_mmr' => 1700, 'max_mmr' => 1799],
    ['tier' => 'gold',       'division' => 3, 'min_mmr' => 1800, 'max_mmr' => 1899],
    ['tier' => 'gold',       'division' => 2, 'min_mmr' => 1900, 'max_mmr' => 1999],
    ['tier' => 'gold',       'division' => 1, 'min_mmr' => 2000, 'max_mmr' => 2099],

    ['tier' => 'platinum',   'division' => 4, 'min_mmr' => 2100, 'max_mmr' => 2199],
    ['tier' => 'platinum',   'division' => 3, 'min_mmr' => 2200, 'max_mmr' => 2299],
    ['tier' => 'platinum',   'division' => 2, 'min_mmr' => 2300, 'max_mmr' => 2399],
    ['tier' => 'platinum',   'division' => 1, 'min_mmr' => 2400, 'max_mmr' => 2499],

    ['tier' => 'diamond',    'division' => 4, 'min_mmr' => 2500, 'max_mmr' => 2599],
    ['tier' => 'diamond',    'division' => 3, 'min_mmr' => 2600, 'max_mmr' => 2699],
    ['tier' => 'diamond',    'division' => 2, 'min_mmr' => 2700, 'max_mmr' => 2799],
    ['tier' => 'diamond',    'division' => 1, 'min_mmr' => 2800, 'max_mmr' => 2899],

    ['tier' => 'elite',      'division' => 4, 'min_mmr' => 2900, 'max_mmr' => 2999],
    ['tier' => 'elite',      'division' => 3, 'min_mmr' => 3000, 'max_mmr' => 3099],
    ['tier' => 'elite',      'division' => 2, 'min_mmr' => 3100, 'max_mmr' => 3199],
    ['tier' => 'elite',      'division' => 1, 'min_mmr' => 3200, 'max_mmr' => 3299],

    ['tier' => 'master',     'division' => 1, 'min_mmr' => 3300, 'max_mmr' => 3499],

    ['tier' => 'challenger', 'division' => 1, 'min_mmr' => 3500, 'max_mmr' => 9999],
];
```

#### Função de Atualização
```php
function updatePlayerLeague($playerId, $newMMR) {
    global $pdo, $leagueTiers;

    $currentLeague = null;

    foreach ($leagueTiers as $league) {
        if ($newMMR >= $league['min_mmr'] && $newMMR <= $league['max_mmr']) {
            $currentLeague = $league;
            break;
        }
    }

    if (!$currentLeague) {
        return; // Erro, MMR fora do range
    }

    $stmt = $pdo->prepare("
        UPDATE players
        SET mmr = ?,
            league_tier = ?,
            league_division = ?
        WHERE id = ?
    ");

    $stmt->execute([
        $newMMR,
        $currentLeague['tier'],
        $currentLeague['division'],
        $playerId
    ]);

    // Verificar se houve promoção/rebaixamento
    checkLeagueAchievements($playerId, $currentLeague['tier']);
}
```

---

## ⭐ 2. Sistema de Performance Rating (0-10)

### Conceito
Cada jogador recebe uma nota de 0 a 10 por partida, calculada automaticamente com base em suas estatísticas.

### Fórmula por Posição

#### Para Linha (Pivô, Ala, Fixo)
```php
function calculateLinePlayerRating($stats, $won) {
    $rating = 5.0; // Base

    // Ofensivo
    $rating += ($stats->goals * 1.2);
    $rating += ($stats->assists * 0.8);
    $rating += ($stats->dangerous_shots * 0.15);

    // Defensivo
    $rating += ($stats->tackles * 0.25);
    $rating += ($stats->interceptions * 0.20);
    $rating += ($stats->ball_recoveries * 0.10);

    // Resultado da partida
    if ($won) {
        $rating += 1.0;
    } else {
        $rating -= 0.5;
    }

    // MVP bonus
    if ($stats->is_mvp) {
        $rating += 1.5;
    }

    // Clamp entre 0 e 10
    return max(0, min(10, round($rating, 1)));
}
```

#### Para Goleiro
```php
function calculateGoalkeeperRating($stats, $won) {
    $rating = 5.0; // Base

    // Defesas
    $rating += ($stats->saves * 0.4);

    // Gols sofridos (penalização)
    $rating -= ($stats->goals_conceded * 0.5);

    // Clean sheet (não sofreu gols)
    if ($stats->goals_conceded == 0) {
        $rating += 2.5;
    }

    // Resultado da partida
    if ($won) {
        $rating += 1.0;
    } else {
        $rating -= 0.5;
    }

    // MVP bonus
    if ($stats->is_mvp) {
        $rating += 1.5;
    }

    // Clamp entre 0 e 10
    return max(0, min(10, round($rating, 1)));
}
```

### Qualificação do Rating
```php
function getRatingLabel($rating) {
    if ($rating >= 9.0) return 'Excelente';
    if ($rating >= 7.5) return 'Muito Bom';
    if ($rating >= 6.0) return 'Bom';
    if ($rating >= 4.0) return 'Regular';
    return 'Fraco';
}
```

### Cálculo de Rating Médio
Após cada partida, atualizar `player_stats.average_rating`:

```php
function updateAverageRating($playerId, $position, $period) {
    global $pdo;

    $stmt = $pdo->query("
        SELECT AVG(performance_rating) as avg_rating
        FROM match_player_performance
        WHERE player_id = $playerId
          AND position_played = '$position'
    ");

    $result = $stmt->fetch();
    $avgRating = round($result->avg_rating, 2);

    $pdo->exec("
        UPDATE player_stats
        SET average_rating = $avgRating
        WHERE player_id = $playerId
          AND position = '$position'
          AND period = '$period'
    ");
}
```

---

## 📊 3. Cálculo de Estatísticas Agregadas

### Atualização Pós-Partida

Após cada partida, atualizar:
1. **player_stats** (season e all_time)
2. **players** (contadores gerais)

#### Função Principal
```php
function updatePlayerStatsAfterMatch($playerId, $matchPerformance) {
    $positions = [$matchPerformance->position_played, 'overall'];
    $periods = ['season', 'all_time'];

    foreach ($positions as $position) {
        foreach ($periods as $period) {
            incrementStats($playerId, $position, $period, $matchPerformance);
        }
    }

    // Recalcular médias e percentuais
    recalculateAverages($playerId);
}
```

#### Incrementar Stats
```php
function incrementStats($playerId, $position, $period, $perf) {
    global $pdo;

    $won = $perf->won ? 1 : 0;
    $lost = $perf->won ? 0 : 1;

    $stmt = $pdo->prepare("
        UPDATE player_stats SET
            matches_played = matches_played + 1,
            matches_won = matches_won + ?,
            matches_lost = matches_lost + ?,
            total_goals = total_goals + ?,
            total_assists = total_assists + ?,
            total_dangerous_shots = total_dangerous_shots + ?,
            total_tackles = total_tackles + ?,
            total_interceptions = total_interceptions + ?,
            total_ball_recoveries = total_ball_recoveries + ?,
            total_saves = total_saves + ?,
            total_goals_conceded = total_goals_conceded + ?,
            clean_sheets = clean_sheets + ?,
            mvp_count = mvp_count + ?
        WHERE player_id = ? AND position = ? AND period = ?
    ");

    $stmt->execute([
        $won,
        $lost,
        $perf->goals,
        $perf->assists,
        $perf->dangerous_shots,
        $perf->tackles,
        $perf->interceptions,
        $perf->ball_recoveries,
        $perf->saves,
        $perf->goals_conceded,
        ($perf->goals_conceded == 0 ? 1 : 0),
        ($perf->is_mvp ? 1 : 0),
        $playerId,
        $position,
        $period
    ]);
}
```

#### Recalcular Médias
```php
function recalculateAverages($playerId) {
    global $pdo;

    $stmt = $pdo->query("SELECT * FROM player_stats WHERE player_id = $playerId");
    $allStats = $stmt->fetchAll();

    foreach ($allStats as $stat) {
        $matches = $stat->matches_played;

        if ($matches == 0) continue;

        $winrate = ($stat->matches_won / $matches) * 100;
        $goalsPerMatch = $stat->total_goals / $matches;
        $assistsPerMatch = $stat->total_assists / $matches;
        $tacklesPerMatch = $stat->total_tackles / $matches;
        $interceptionsPerMatch = $stat->total_interceptions / $matches;
        $savesPerMatch = $stat->total_saves / $matches;

        // Goal participation (exemplo: participou em 68% dos gols do time)
        // Assumindo média de 5 gols por partida vencida
        $teamGoalsEstimate = $stat->matches_won * 5;
        $playerGoalContribution = $stat->total_goals + $stat->total_assists;
        $goalParticipation = ($teamGoalsEstimate > 0)
            ? ($playerGoalContribution / $teamGoalsEstimate) * 100
            : 0;

        $pdo->exec("
            UPDATE player_stats SET
                winrate = " . round($winrate, 2) . ",
                goals_per_match = " . round($goalsPerMatch, 2) . ",
                assists_per_match = " . round($assistsPerMatch, 2) . ",
                tackles_per_match = " . round($tacklesPerMatch, 2) . ",
                interceptions_per_match = " . round($interceptionsPerMatch, 2) . ",
                saves_per_match = " . round($savesPerMatch, 2) . ",
                goal_participation_percent = " . round($goalParticipation, 2) . "
            WHERE id = {$stat->id}
        ");
    }
}
```

---

## 🎯 4. Atributos do Radar (0-100)

### Conceito
Os 7 atributos do gráfico radar são calculados com base nas estatísticas acumuladas do jogador.

### Fórmula de Cálculo

Cada atributo é calculado a partir de múltiplas estatísticas normalizadas (0-100).

#### 1. Finalização (Finishing)
```
finishing = normalize(
    (goals_per_match * 20) +
    (dangerous_shots_per_match * 8)
)

Onde normalize() limita entre 0-100
```

#### 2. Passe (Passing)
```
passing = normalize(
    (assists_per_match * 25) +
    (goal_participation_percent * 0.5)
)
```

#### 3. Defesa (Defense)
```
defense = normalize(
    (tackles_per_match * 15) +
    (interceptions_per_match * 20) +
    (ball_recoveries_per_match * 8)
)
```

#### 4. Físico (Physical)
```
physical = normalize(
    (tackles_per_match * 12) +
    (ball_recoveries_per_match * 10) +
    (matches_played * 0.05)  // experiência
)
```

#### 5. Visão de Jogo (Vision)
```
vision = normalize(
    (assists_per_match * 20) +
    (interceptions_per_match * 15) +
    (average_rating * 8)
)
```

#### 6. Posicionamento (Positioning)
```
positioning = normalize(
    (average_rating * 10) +
    (interceptions_per_match * 18) +
    (goal_participation_percent * 0.4)
)
```

#### 7. Velocidade (Speed)
```
speed = normalize(
    (dangerous_shots_per_match * 10) +
    (ball_recoveries_per_match * 12) +
    (winrate * 0.5)  // jogadores rápidos tendem a vencer mais
)
```

### Implementação
```php
function calculateRadarAttributes($stats) {
    return [
        'finishing' => normalize(
            ($stats->goals_per_match * 20) +
            ($stats->dangerous_shots_per_match * 8)
        ),
        'passing' => normalize(
            ($stats->assists_per_match * 25) +
            ($stats->goal_participation_percent * 0.5)
        ),
        'defense' => normalize(
            ($stats->tackles_per_match * 15) +
            ($stats->interceptions_per_match * 20) +
            ($stats->ball_recoveries_per_match * 8)
        ),
        'physical' => normalize(
            ($stats->tackles_per_match * 12) +
            ($stats->ball_recoveries_per_match * 10) +
            ($stats->matches_played * 0.05)
        ),
        'vision' => normalize(
            ($stats->assists_per_match * 20) +
            ($stats->interceptions_per_match * 15) +
            ($stats->average_rating * 8)
        ),
        'positioning' => normalize(
            ($stats->average_rating * 10) +
            ($stats->interceptions_per_match * 18) +
            ($stats->goal_participation_percent * 0.4)
        ),
        'speed' => normalize(
            ($stats->dangerous_shots_per_match * 10) +
            ($stats->ball_recoveries_per_match * 12) +
            ($stats->winrate * 0.5)
        )
    ];
}

function normalize($value, $min = 0, $max = 100) {
    return (int) max($min, min($max, $value));
}
```

### Atualização
Recalcular atributos após cada atualização de `player_stats`:

```php
function updateRadarAttributes($playerId, $position, $period) {
    global $pdo;

    $stats = getPlayerStats($playerId, $position, $period);
    $attributes = calculateRadarAttributes($stats);

    $pdo->exec("
        UPDATE player_stats SET
            attr_finishing = {$attributes['finishing']},
            attr_passing = {$attributes['passing']},
            attr_defense = {$attributes['defense']},
            attr_physical = {$attributes['physical']},
            attr_vision = {$attributes['vision']},
            attr_positioning = {$attributes['positioning']},
            attr_speed = {$attributes['speed']}
        WHERE player_id = $playerId
          AND position = '$position'
          AND period = '$period'
    ");
}
```

---

## 💬 5. Sistema de Reputação

### Cálculo do Reputation Score (0-100)

```php
function calculateReputationScore($playerId) {
    $rep = getPlayerReputation($playerId);

    $score = 50; // Base neutra

    // Feedbacks positivos
    $score += ($rep->feedback_good_communication * 0.5);
    $score += ($rep->feedback_played_serious * 0.5);
    $score += ($rep->feedback_team_player * 0.6);
    $score += ($rep->feedback_positive_attitude * 0.4);

    // Feedbacks negativos (penalização maior)
    $score -= ($rep->feedback_toxic * 3);
    $score -= ($rep->feedback_afk * 2.5);
    $score -= ($rep->feedback_troll * 2.5);

    // Clamp entre 0 e 100
    $score = max(0, min(100, $score));

    // Atualizar no banco
    updateReputationScore($playerId, round($score));

    return round($score);
}
```

### Processamento de Feedbacks

Quando um jogador recebe feedback:

```php
function processFeedback($matchId, $reviewerId, $reviewedId, $feedbackType) {
    global $pdo;

    // Validações
    if ($reviewerId == $reviewedId) {
        throw new Exception("Cannot give feedback to yourself");
    }

    // Inserir feedback
    $stmt = $pdo->prepare("
        INSERT INTO match_player_feedback (match_id, reviewer_player_id, reviewed_player_id, feedback_type)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE created_at = created_at
    ");
    $stmt->execute([$matchId, $reviewerId, $reviewedId, $feedbackType]);

    // Incrementar contador correspondente em player_reputation
    $field = "feedback_" . $feedbackType;

    $pdo->exec("
        UPDATE player_reputation
        SET $field = $field + 1
        WHERE player_id = $reviewedId
    ");

    // Recalcular score
    calculateReputationScore($reviewedId);
}
```

### Limites e Moderação

- **Feedbacks negativos**: Exigir confirmação no frontend
- **Spam prevention**: Máximo 10 feedbacks por partida por jogador
- **Review de admins**: Feedbacks com 3+ negativos na mesma partida disparam alerta para moderação

---

## 🔥 6. Winstreak (Sequência de Vitórias/Derrotas)

### Atualização Pós-Partida

```php
function updateWinstreak($playerId, $won) {
    global $pdo;

    $player = getPlayer($playerId);
    $currentStreak = $player->current_winstreak;

    if ($won) {
        // Vitória: aumenta streak positiva ou reseta negativa
        $newStreak = ($currentStreak >= 0) ? $currentStreak + 1 : 1;
    } else {
        // Derrota: aumenta streak negativa ou reseta positiva
        $newStreak = ($currentStreak <= 0) ? $currentStreak - 1 : -1;
    }

    // Atualizar best_winstreak se positivo e maior que o atual
    $bestWinstreak = $player->best_winstreak;
    if ($newStreak > $bestWinstreak) {
        $bestWinstreak = $newStreak;
    }

    $pdo->exec("
        UPDATE players SET
            current_winstreak = $newStreak,
            best_winstreak = $bestWinstreak
        WHERE id = $playerId
    ");
}
```

### Representação
- **Positivo**: 3 = 3 vitórias seguidas
- **Negativo**: -5 = 5 derrotas seguidas
- **Zero**: Streak resetada

---

## 🏅 7. Sistema de MVP

### Votação

#### Período de Votação
- Inicia quando a partida é marcada como `completed`
- Duração: **5 minutos** após conclusão
- Após o período, votos são contabilizados e MVP é definido

#### Regras de Votação
1. Apenas jogadores da partida podem votar
2. 1 voto por jogador
3. Não pode votar em si mesmo
4. Voto é irrevogável

#### Processamento
```php
function processMatchMVP($matchId) {
    global $pdo;

    // Contar votos
    $stmt = $pdo->query("
        SELECT voted_player_id, COUNT(*) as votes
        FROM match_mvp_votes
        WHERE match_id = $matchId
        GROUP BY voted_player_id
        ORDER BY votes DESC
        LIMIT 1
    ");

    $mvp = $stmt->fetch();

    if (!$mvp) {
        return; // Nenhum voto
    }

    // Atualizar partida
    $pdo->exec("
        UPDATE matches SET
            mvp_player_id = {$mvp->voted_player_id},
            mvp_vote_count = {$mvp->votes}
        WHERE id = $matchId
    ");

    // Atualizar performance do jogador
    $pdo->exec("
        UPDATE match_player_performance SET
            is_mvp = TRUE,
            received_mvp_votes = {$mvp->votes}
        WHERE match_id = $matchId
          AND player_id = {$mvp->voted_player_id}
    ");

    // Incrementar contador de MVP do jogador
    $pdo->exec("
        UPDATE players SET
            mvp_count = mvp_count + 1
        WHERE id = {$mvp->voted_player_id}
    ");

    // Verificar conquistas relacionadas a MVP
    checkAndUnlockAchievements($mvp->voted_player_id);
}
```

### Job Agendado
Executar a cada minuto para processar MVPs de partidas com votação encerrada:

```php
// cron job: * * * * * php process_mvp_votes.php

$completedMatches = $pdo->query("
    SELECT id, completed_at
    FROM matches
    WHERE match_status = 'completed'
      AND mvp_player_id IS NULL
      AND completed_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE)
");

foreach ($completedMatches as $match) {
    processMatchMVP($match->id);
}
```

---

## 📅 8. Reset de Season

### Conceito
Ao final de cada temporada (ex: trimestral), resetar `player_stats` com `period = 'season'`, mas manter `all_time`.

### Script de Reset
```php
<?php
// scripts/reset_season.php

require_once 'config.php';

// Arquivar season antiga (opcional)
$currentSeason = getSeason(); // ex: "2025-Q1"

$pdo->exec("
    CREATE TABLE player_stats_archive_$currentSeason AS
    SELECT * FROM player_stats WHERE period = 'season'
");

// Resetar stats de season
$pdo->exec("
    UPDATE player_stats SET
        matches_played = 0,
        matches_won = 0,
        matches_lost = 0,
        winrate = 0,
        total_goals = 0,
        total_assists = 0,
        total_dangerous_shots = 0,
        total_tackles = 0,
        total_interceptions = 0,
        total_ball_recoveries = 0,
        total_saves = 0,
        total_goals_conceded = 0,
        clean_sheets = 0,
        average_rating = 0,
        mvp_count = 0,
        goals_per_match = 0,
        assists_per_match = 0,
        tackles_per_match = 0,
        interceptions_per_match = 0,
        saves_per_match = 0,
        goal_participation_percent = 0,
        attr_finishing = 50,
        attr_passing = 50,
        attr_defense = 50,
        attr_physical = 50,
        attr_vision = 50,
        attr_positioning = 50,
        attr_speed = 50
    WHERE period = 'season'
");

// Resetar winstreak atual (mas manter best_winstreak)
$pdo->exec("
    UPDATE players SET
        current_winstreak = 0
");

echo "Season resetada com sucesso!\n";
```

### MMR Soft Reset (Opcional)
Se quiser fazer um "soft reset" do MMR ao início de cada season:

```php
// Mover jogadores X% em direção ao centro (1500)
$pdo->exec("
    UPDATE players SET
        mmr = ROUND(mmr * 0.8 + 1500 * 0.2)
");
```

Isso previne que jogadores fiquem permanentemente em ligas muito altas/baixas.

---

## 🔒 9. Privacidade do Perfil

### Níveis de Visibilidade

#### 1. Public (Público)
- Qualquer um pode ver o perfil completo

#### 2. League Only (Apenas Liga)
- Apenas jogadores que **já jogaram pelo menos 1 partida com o dono do perfil** podem ver
- Implementação:
  ```sql
  SELECT COUNT(*) as played_together
  FROM match_player_performance mpp1
  JOIN match_player_performance mpp2 ON mpp2.match_id = mpp1.match_id
  WHERE mpp1.player_id = {$viewer_id}
    AND mpp2.player_id = {$profile_owner_id}
  ```

  Se `played_together > 0`, permitir acesso.

#### 3. Private (Privado)
- Apenas o próprio jogador e admins podem ver

### Implementação no Backend
```php
function canViewProfile($viewerId, $profileOwnerId) {
    $owner = getPlayer($profileOwnerId);

    // Admin sempre pode ver
    if (isAdmin($viewerId)) {
        return true;
    }

    // Próprio perfil
    if ($viewerId == $profileOwnerId) {
        return true;
    }

    switch ($owner->profile_visibility) {
        case 'public':
            return true;

        case 'league_only':
            return hasPlayedTogether($viewerId, $profileOwnerId);

        case 'private':
            return false;

        default:
            return false;
    }
}

function hasPlayedTogether($player1, $player2) {
    global $pdo;

    $stmt = $pdo->query("
        SELECT COUNT(*) as count
        FROM match_player_performance mpp1
        JOIN match_player_performance mpp2 ON mpp2.match_id = mpp1.match_id
        WHERE mpp1.player_id = $player1
          AND mpp2.player_id = $player2
    ");

    $result = $stmt->fetch();
    return $result->count > 0;
}
```

---

## ⚙️ 10. Preferências de Posição e Fila

### Ordem de Prioridade

Quando o sistema de fila precisa escolher a posição de um jogador:

```php
function getPreferredPosition($playerId, $availablePositions) {
    global $pdo;

    $stmt = $pdo->query("
        SELECT position, priority
        FROM player_position_preferences
        WHERE player_id = $playerId
        ORDER BY priority ASC
    ");

    $preferences = $stmt->fetchAll();

    foreach ($preferences as $pref) {
        if (in_array($pref->position, $availablePositions)) {
            return $pref->position;
        }
    }

    // Fallback: qualquer posição disponível
    return $availablePositions[0] ?? null;
}
```

### Aceitar Capitania

Quando selecionar capitães para o draft:

```php
function selectCaptains($playersInQueue) {
    $eligibleCaptains = [];

    foreach ($playersInQueue as $player) {
        $prefs = getPlayerPositionPreferences($player->id);

        foreach ($prefs as $pref) {
            if ($pref->accept_captain) {
                $eligibleCaptains[] = $player;
                break;
            }
        }
    }

    // Se não houver capitães dispostos, escolher aleatoriamente
    if (count($eligibleCaptains) < 2) {
        $eligibleCaptains = $playersInQueue;
    }

    // Selecionar 2 aleatoriamente ou por MMR
    shuffle($eligibleCaptains);
    return [
        $eligibleCaptains[0],
        $eligibleCaptains[1]
    ];
}
```

---

## 📊 11. Comparação com Média da Liga

### Cálculo de Percentis

Para mostrar no perfil "Você está no top 15% de gols por partida da sua liga":

```php
function calculatePercentile($playerId, $stat, $league) {
    global $pdo;

    $player = getPlayer($playerId);
    $playerStats = getPlayerStats($playerId, 'overall', 'season');

    // Buscar todos os jogadores da mesma liga
    $stmt = $pdo->query("
        SELECT ps.$stat
        FROM player_stats ps
        JOIN players p ON p.id = ps.player_id
        WHERE p.league_tier = '{$league}'
          AND ps.position = 'overall'
          AND ps.period = 'season'
        ORDER BY ps.$stat DESC
    ");

    $allValues = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $totalPlayers = count($allValues);

    if ($totalPlayers == 0) {
        return 50; // Default
    }

    // Encontrar posição do jogador
    $playerValue = $playerStats->$stat;
    $position = 0;

    foreach ($allValues as $index => $value) {
        if ($value == $playerValue) {
            $position = $index + 1;
            break;
        }
    }

    // Calcular percentil (quanto menor a posição, maior o percentil)
    $percentile = (($totalPlayers - $position) / $totalPlayers) * 100;

    return round($percentile);
}
```

### Média da Liga
```php
function getLeagueAverage($league, $stat) {
    global $pdo;

    $stmt = $pdo->query("
        SELECT AVG(ps.$stat) as average
        FROM player_stats ps
        JOIN players p ON p.id = ps.player_id
        WHERE p.league_tier = '$league'
          AND ps.position = 'overall'
          AND ps.period = 'season'
    ");

    $result = $stmt->fetch();
    return round($result->average, 2);
}
```

---

## 🎯 12. Regras de Validação

### Equipar Conquistas
```php
function validateEquipAchievements($playerId, $slot1, $slot2, $slot3) {
    // 1. Verificar se todas as conquistas estão desbloqueadas
    $unlocked = getUnlockedAchievements($playerId);
    $unlockedIds = array_column($unlocked, 'achievement_id');

    if ($slot1 && !in_array($slot1, $unlockedIds)) {
        throw new Exception("Achievement $slot1 is not unlocked");
    }
    if ($slot2 && !in_array($slot2, $unlockedIds)) {
        throw new Exception("Achievement $slot2 is not unlocked");
    }
    if ($slot3 && !in_array($slot3, $unlockedIds)) {
        throw new Exception("Achievement $slot3 is not unlocked");
    }

    // 2. Permitir slots vazios (null)

    // 3. Não permitir duplicatas
    $slots = array_filter([$slot1, $slot2, $slot3]);
    if (count($slots) !== count(array_unique($slots))) {
        throw new Exception("Cannot equip the same achievement multiple times");
    }

    return true;
}
```

### Atualizar Configurações
```php
function validateSettings($settings) {
    // Posição: validar que todas as 4 estão presentes sem duplicatas
    if (isset($settings['preferences']['position_priority'])) {
        $positions = $settings['preferences']['position_priority'];

        if (count($positions) !== 4) {
            throw new Exception("Must set priority for all 4 positions");
        }

        $positionNames = array_column($positions, 'position');
        $expected = ['gk', 'fixo', 'ala', 'pivo'];

        if (array_diff($expected, $positionNames) || array_diff($positionNames, $expected)) {
            throw new Exception("Invalid position configuration");
        }

        $priorities = array_column($positions, 'priority');
        if ($priorities !== [1, 2, 3, 4]) {
            throw new Exception("Priorities must be 1, 2, 3, 4");
        }
    }

    // Threshold de fila: 0-10
    if (isset($settings['notifications']['discord']['queue_threshold'])) {
        $threshold = $settings['notifications']['discord']['queue_threshold'];
        if ($threshold < 0 || $threshold > 10) {
            throw new Exception("Queue threshold must be between 0 and 10");
        }
    }

    return true;
}
```

---

## ✅ Checklist de Implementação

- [ ] Implementar cálculo de MMR
- [ ] Implementar atualização de liga/divisão
- [ ] Implementar cálculo de performance rating
- [ ] Implementar atualização de stats agregadas
- [ ] Implementar cálculo de atributos do radar
- [ ] Implementar sistema de reputação
- [ ] Implementar winstreak
- [ ] Implementar sistema de votação MVP
- [ ] Criar job para processar MVPs
- [ ] Implementar validações de privacidade
- [ ] Implementar preferências de posição na fila
- [ ] Implementar cálculo de percentis
- [ ] Criar script de reset de season
- [ ] Testar todas as fórmulas com dados simulados
- [ ] Documentar (este arquivo ✅)

---

**Próximo documento**: Guia de Implementação Frontend
