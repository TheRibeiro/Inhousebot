# 🏆 Sistema de Conquistas e Badges

## 📋 Visão Geral

Sistema completo de conquistas/badges para recompensar e reconhecer marcos e comportamentos dos jogadores, **sem sistema de XP/levels**.

---

## 🎯 Categorias de Conquistas

### 1. **Partidas Jogadas** 🎮
Reconhecimento pela dedicação e número de partidas.

| Key | Nome | Descrição | Threshold | Rarity | Icon |
|-----|------|-----------|-----------|--------|------|
| `matches_10` | Iniciante | Jogou 10 partidas ranqueadas | 10 | Common | 🎮 |
| `matches_50` | Veterano | Jogou 50 partidas ranqueadas | 50 | Common | ⚔️ |
| `matches_100` | Centurião | Jogou 100 partidas ranqueadas | 100 | Rare | 💯 |
| `matches_250` | Maratonista | Jogou 250 partidas ranqueadas | 250 | Rare | 🏃 |
| `matches_500` | Lenda Viva | Jogou 500 partidas ranqueadas | 500 | Epic | 👑 |
| `matches_1000` | Imortal | Jogou 1000 partidas ranqueadas | 1000 | Legendary | ♾️ |

---

### 2. **Vitórias** 🏆
Recompensas por vitórias acumuladas.

| Key | Nome | Descrição | Threshold | Rarity | Icon |
|-----|------|-----------|-----------|--------|------|
| `first_win` | Primeira Vitória | Venceu sua primeira partida | 1 | Common | 🏅 |
| `wins_10` | Vencedor | 10 vitórias | 10 | Common | 🥉 |
| `wins_50` | Campeão | 50 vitórias | 50 | Rare | 🥈 |
| `wins_100` | Grande Campeão | 100 vitórias | 100 | Epic | 🥇 |
| `wins_250` | Conquistador | 250 vitórias | 250 | Epic | 🏆 |
| `wins_500` | Dominador | 500 vitórias | 500 | Legendary | 👑 |

---

### 3. **MVP (Most Valuable Player)** ⭐
Reconhecimento por performances excepcionais.

| Key | Nome | Descrição | Threshold | Rarity | Icon |
|-----|------|-----------|-----------|--------|------|
| `mvp_1` | Primeira Estrela | Foi MVP pela primeira vez | 1 | Common | ⭐ |
| `mvp_5` | Em Destaque | Foi MVP 5 vezes | 5 | Common | 🌟 |
| `mvp_10` | MVP Frequente | Foi MVP 10 vezes | 10 | Rare | 💫 |
| `mvp_25` | Superstar | Foi MVP 25 vezes | 25 | Epic | ✨ |
| `mvp_50` | Fenômeno | Foi MVP 50 vezes | 50 | Epic | 🌠 |
| `mvp_100` | GOAT | Foi MVP 100 vezes | 100 | Legendary | 🐐 |

---

### 4. **Sequências de Vitória (Winstreaks)** 🔥
Conquistas por vitórias consecutivas.

| Key | Nome | Descrição | Threshold | Rarity | Icon |
|-----|------|-----------|-----------|--------|------|
| `winstreak_3` | Aquecendo | 3 vitórias seguidas | 3 | Common | 🔥 |
| `winstreak_5` | Sequência de Ouro | 5 vitórias seguidas | 5 | Rare | 🌟 |
| `winstreak_10` | Imparável | 10 vitórias seguidas | 10 | Epic | 💥 |
| `winstreak_15` | Invencível | 15 vitórias seguidas | 15 | Epic | ⚡ |
| `winstreak_20` | Lendário | 20 vitórias seguidas | 20 | Legendary | 🌈 |

---

### 5. **Multi-Posição** 🎯
Versatilidade jogando em diferentes posições.

| Key | Nome | Descrição | Threshold | Rarity | Icon |
|-----|------|-----------|-----------|--------|------|
| `played_all_positions` | Polivalente | Jogou pelo menos 1 partida em cada posição | 1 cada | Common | 🔄 |
| `multi_position_5` | Curinga | Jogou 5+ partidas em cada posição | 5 cada | Rare | 🃏 |
| `multi_position_10` | Multi-Função | Jogou 10+ partidas em cada posição | 10 cada | Epic | 🎯 |
| `multi_position_25` | Mestre Versátil | Jogou 25+ partidas em cada posição | 25 cada | Epic | 🌀 |
| `multi_position_50` | Especialista Total | Jogou 50+ partidas em cada posição | 50 cada | Legendary | 🔮 |

---

### 6. **Comportamento e Reputação** 🛡️
Conquistas por conduta exemplar.

| Key | Nome | Descrição | Threshold | Rarity | Icon |
|-----|------|-----------|-----------|--------|------|
| `clean_record_10` | Jogador Limpo | 10 partidas sem denúncia | 10 | Common | 🛡️ |
| `clean_record_30` | Jogador Exemplar | 30 partidas sem denúncia | 30 | Rare | ⚜️ |
| `clean_record_100` | Honra Perfeita | 100 partidas sem denúncia | 100 | Epic | 🏛️ |
| `good_communicator` | Comunicador | 50+ feedbacks "Boa Comunicação" | 50 | Rare | 📣 |
| `team_player` | Espírito de Equipe | 50+ feedbacks "Espírito de Equipe" | 50 | Rare | 🤝 |
| `positive_vibes` | Energia Positiva | 100+ feedbacks positivos totais | 100 | Epic | ☀️ |
| `reputation_elite` | Reputação Elite | Alcançar 90+ de reputação | 90 | Epic | 💎 |

---

### 7. **Ligas e Rankings** 👑
Conquistas por alcançar ligas específicas.

| Key | Nome | Descrição | Threshold | Rarity | Icon |
|-----|------|-----------|-----------|--------|------|
| `bronze_tier` | Bronze Alcançado | Chegou à liga Bronze | - | Common | 🥉 |
| `silver_tier` | Prata Alcançada | Chegou à liga Prata | - | Common | 🥈 |
| `gold_tier` | Ouro Alcançado | Chegou à liga Ouro | - | Rare | 🥇 |
| `platinum_tier` | Platina Alcançada | Chegou à liga Platina | - | Rare | 💿 |
| `diamond_tier` | Diamante Alcançado | Chegou à liga Diamante | - | Epic | 💎 |
| `elite_tier` | Elite Alcançada | Chegou à liga Elite | - | Epic | 🔷 |
| `master_tier` | Master Alcançado | Chegou à liga Master | - | Legendary | 🔥 |
| `challenger_tier` | Challenger | Chegou à liga Challenger | - | Legendary | 🌠 |

---

### 8. **Performance Específica por Posição** ⚽

#### Goleiro 🧤
| Key | Nome | Descrição | Threshold | Rarity | Icon |
|-----|------|-----------|-----------|--------|------|
| `gk_clean_sheets_10` | Muralha | 10 clean sheets como goleiro | 10 | Rare | 🧱 |
| `gk_saves_100` | Defesas Espetaculares | 100+ defesas acumuladas | 100 | Epic | 🧤 |

#### Pivô ⚽
| Key | Nome | Descrição | Threshold | Rarity | Icon |
|-----|------|-----------|-----------|--------|------|
| `pivo_goals_50` | Artilheiro | 50+ gols como pivô | 50 | Rare | ⚽ |
| `pivo_hat_trick` | Hat-Trick | 3+ gols em uma partida como pivô | 1 | Rare | 🎩 |

#### Fixo/Ala 🛡️
| Key | Nome | Descrição | Threshold | Rarity | Icon |
|-----|------|-----------|-----------|--------|------|
| `defender_tackles_100` | Desarmador | 100+ desarmes acumulados | 100 | Rare | 🦵 |
| `assists_50` | Garçom | 50+ assistências | 50 | Rare | 🍽️ |

---

### 9. **Conquistas Especiais e Easter Eggs** 🎉
Conquistas raras e divertidas.

| Key | Nome | Descrição | Threshold | Rarity | Icon |
|-----|------|-----------|-----------|--------|------|
| `first_day_player` | Pioneiro | Jogou no primeiro dia da plataforma | - | Legendary | 🚀 |
| `night_owl` | Coruja Noturna | Jogou 10 partidas após 2h da manhã | 10 | Rare | 🦉 |
| `early_bird` | Madrugador | Jogou 10 partidas antes das 7h | 10 | Rare | 🐦 |
| `weekend_warrior` | Guerreiro de Fim de Semana | Jogou 50 partidas no sábado/domingo | 50 | Rare | 📅 |
| `comeback_king` | Rei do Comeback | Venceu 5 partidas perdendo por 3+ gols | 5 | Epic | 🔙 |
| `perfect_season` | Temporada Perfeita | Terminou uma season com 80%+ winrate (min 50 partidas) | - | Legendary | 🏆 |

---

## 🔧 Lógica de Desbloqueio

### Triggers de Verificação

As conquistas são verificadas nos seguintes momentos:

1. **Pós-Partida** (principal):
   - Após inserir `match_player_performance`
   - Após atualizar `player_stats`
   - Após processar votos de MVP
   - Após processar feedbacks

2. **Mudança de Liga**:
   - Quando `players.league_tier` muda

3. **Processamento em Batch** (diário):
   - Conquistas de comportamento
   - Conquistas especiais (horário, weekend warrior)

### Função Principal: `checkAndUnlockAchievements()`

```php
<?php

function checkAndUnlockAchievements($playerId) {
    $player = getPlayer($playerId);
    $achievements = getAllAchievementsDefinitions();

    foreach ($achievements as $achievement) {
        // Pula se já desbloqueada
        if (playerHasAchievement($playerId, $achievement->id)) {
            continue;
        }

        $unlocked = false;

        switch ($achievement->unlock_type) {
            case 'matches_played':
                $unlocked = $player->total_matches_played >= $achievement->unlock_threshold;
                break;

            case 'wins':
                $unlocked = $player->total_wins >= $achievement->unlock_threshold;
                break;

            case 'mvp_count':
                $unlocked = $player->mvp_count >= $achievement->unlock_threshold;
                break;

            case 'winstreak':
                $unlocked = $player->best_winstreak >= $achievement->unlock_threshold;
                break;

            case 'multi_position':
                $unlocked = checkMultiPositionRequirement($playerId, $achievement->unlock_threshold);
                break;

            case 'clean_record':
                $unlocked = checkCleanRecordStreak($playerId, $achievement->unlock_threshold);
                break;

            case 'custom':
                $unlocked = checkCustomAchievement($playerId, $achievement->achievement_key);
                break;
        }

        if ($unlocked) {
            unlockAchievement($playerId, $achievement->id);
            notifyPlayer($playerId, "Conquista desbloqueada: {$achievement->name}");
        } else {
            // Atualizar progresso
            updateAchievementProgress($playerId, $achievement->id, $achievement->unlock_type);
        }
    }
}
```

### Funções Auxiliares

#### Multi-Posição
```php
function checkMultiPositionRequirement($playerId, $minMatchesPerPosition) {
    $positions = ['gk', 'fixo', 'ala', 'pivo'];

    foreach ($positions as $position) {
        $stats = getPlayerStats($playerId, $position, 'all_time');
        if ($stats->matches_played < $minMatchesPerPosition) {
            return false;
        }
    }

    return true;
}
```

#### Clean Record (partidas seguidas sem denúncia)
```php
function checkCleanRecordStreak($playerId, $requiredStreak) {
    // Buscar últimas N partidas em ordem cronológica
    $recentMatches = getPlayerRecentMatches($playerId, $requiredStreak);

    if (count($recentMatches) < $requiredStreak) {
        return false;
    }

    // Verificar se alguma teve feedback negativo
    foreach ($recentMatches as $match) {
        $negativeFeedback = getNegativeFeedbackForMatch($playerId, $match->id);
        if (count($negativeFeedback) > 0) {
            return false;
        }
    }

    return true;
}
```

#### Conquistas Customizadas
```php
function checkCustomAchievement($playerId, $achievementKey) {
    $player = getPlayer($playerId);

    switch ($achievementKey) {
        case 'elite_tier':
            return in_array($player->league_tier, ['elite', 'master', 'challenger']);

        case 'master_tier':
            return in_array($player->league_tier, ['master', 'challenger']);

        case 'challenger_tier':
            return $player->league_tier === 'challenger';

        case 'reputation_elite':
            $reputation = getPlayerReputation($playerId);
            return $reputation->reputation_score >= 90;

        case 'good_communicator':
            $reputation = getPlayerReputation($playerId);
            return $reputation->feedback_good_communication >= 50;

        case 'team_player':
            $reputation = getPlayerReputation($playerId);
            return $reputation->feedback_team_player >= 50;

        case 'positive_vibes':
            $reputation = getPlayerReputation($playerId);
            $total = $reputation->feedback_good_communication
                   + $reputation->feedback_played_serious
                   + $reputation->feedback_team_player
                   + $reputation->feedback_positive_attitude;
            return $total >= 100;

        case 'gk_clean_sheets_10':
            $stats = getPlayerStats($playerId, 'gk', 'all_time');
            return $stats->clean_sheets >= 10;

        case 'gk_saves_100':
            $stats = getPlayerStats($playerId, 'gk', 'all_time');
            return $stats->total_saves >= 100;

        case 'pivo_goals_50':
            $stats = getPlayerStats($playerId, 'pivo', 'all_time');
            return $stats->total_goals >= 50;

        case 'pivo_hat_trick':
            return playerHasHatTrick($playerId, 'pivo');

        case 'defender_tackles_100':
            $statsFixo = getPlayerStats($playerId, 'fixo', 'all_time');
            $statsAla = getPlayerStats($playerId, 'ala', 'all_time');
            return ($statsFixo->total_tackles + $statsAla->total_tackles) >= 100;

        case 'assists_50':
            $stats = getPlayerStats($playerId, 'overall', 'all_time');
            return $stats->total_assists >= 50;

        case 'night_owl':
            return countMatchesByTimeRange($playerId, '02:00', '06:59') >= 10;

        case 'early_bird':
            return countMatchesByTimeRange($playerId, '05:00', '06:59') >= 10;

        case 'weekend_warrior':
            return countWeekendMatches($playerId) >= 50;

        case 'comeback_king':
            return countComebackWins($playerId, 3) >= 5;

        case 'perfect_season':
            return hasPerf ectSeason($playerId);

        default:
            return false;
    }
}
```

### Desbloquear Conquista
```php
function unlockAchievement($playerId, $achievementId) {
    global $pdo;

    // Inserir na tabela player_achievements
    $stmt = $pdo->prepare("
        INSERT INTO player_achievements (player_id, achievement_id, progress_current, progress_required)
        VALUES (?, ?, 0, 0)
        ON DUPLICATE KEY UPDATE unlocked_at = unlocked_at
    ");
    $stmt->execute([$playerId, $achievementId]);

    // Log do evento
    logAchievementUnlock($playerId, $achievementId);

    // Notificar jogador (Discord webhook, email, etc.)
    sendAchievementNotification($playerId, $achievementId);
}
```

### Atualizar Progresso
```php
function updateAchievementProgress($playerId, $achievementId, $unlockType) {
    global $pdo;

    $player = getPlayer($playerId);
    $achievement = getAchievement($achievementId);

    $current = 0;
    $required = $achievement->unlock_threshold;

    switch ($unlockType) {
        case 'matches_played':
            $current = $player->total_matches_played;
            break;
        case 'wins':
            $current = $player->total_wins;
            break;
        case 'mvp_count':
            $current = $player->mvp_count;
            break;
        case 'winstreak':
            $current = $player->best_winstreak;
            break;
        // ... outros tipos
    }

    // Atualizar ou inserir progresso
    $stmt = $pdo->prepare("
        INSERT INTO player_achievements (player_id, achievement_id, progress_current, progress_required, unlocked_at)
        VALUES (?, ?, ?, ?, NULL)
        ON DUPLICATE KEY UPDATE progress_current = ?, progress_required = ?
    ");
    $stmt->execute([$playerId, $achievementId, $current, $required, $current, $required]);
}
```

---

## 🎨 Sistema de Raridade

### Definição
- **Common (Comum)**: 🟢 Fácil de conseguir, marcos básicos
- **Rare (Rara)**: 🔵 Requer dedicação moderada
- **Epic (Épica)**: 🟣 Difícil, para jogadores comprometidos
- **Legendary (Lendária)**: 🟠 Extremamente rara, top 1-5% dos jogadores

### Cores no Frontend
```css
.rarity-common {
    border-color: #10b981;  /* Verde */
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(16, 185, 129, 0.05));
}

.rarity-rare {
    border-color: #3b82f6;  /* Azul */
    background: linear-gradient(135deg, rgba(59, 130, 246, 0.1), rgba(59, 130, 246, 0.05));
}

.rarity-epic {
    border-color: #8b5cf6;  /* Roxo */
    background: linear-gradient(135deg, rgba(139, 92, 246, 0.1), rgba(139, 92, 246, 0.05));
}

.rarity-legendary {
    border-color: #f59e0b;  /* Laranja/Dourado */
    background: linear-gradient(135deg, rgba(245, 158, 11, 0.1), rgba(245, 158, 11, 0.05));
    box-shadow: 0 0 20px rgba(245, 158, 11, 0.3);
}
```

---

## 🎁 Recompensas (Futuras)

Embora inicialmente as conquistas sejam apenas reconhecimento visual, você pode expandir o sistema no futuro:

### Ideias de Recompensas Futuras
1. **Bordas de Avatar Especiais**: Bordas animadas para conquistas lendárias
2. **Títulos Personalizados**: Ex: "ProPlayer, o Imparável" (usando conquista winstreak_10)
3. **Prioridade na Fila**: Jogadores com X conquistas épicas têm prioridade leve
4. **Badges Animados**: Conquistas lendárias com animação no perfil
5. **Cores de Nome Customizadas**: No Discord/lobby

**Importante**: Não implementar recompensas que deem vantagem competitiva direta (como boost de MMR).

---

## 🔔 Notificações de Desbloqueio

### No Frontend (Toast/Modal)
Quando uma conquista é desbloqueada:

```javascript
function showAchievementUnlocked(achievement) {
    const toast = document.createElement('div');
    toast.className = 'achievement-toast';
    toast.innerHTML = `
        <div class="achievement-toast-content">
            <div class="achievement-icon ${achievement.rarity}">
                ${achievement.icon}
            </div>
            <div class="achievement-info">
                <div class="achievement-label">Conquista Desbloqueada!</div>
                <div class="achievement-name">${achievement.name}</div>
                <div class="achievement-description">${achievement.description}</div>
            </div>
        </div>
    `;

    document.body.appendChild(toast);

    // Animação de entrada
    setTimeout(() => toast.classList.add('show'), 100);

    // Auto-dismiss após 5s
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}
```

### No Discord (Webhook)
```php
function sendDiscordAchievementNotification($playerId, $achievementId) {
    $player = getPlayer($playerId);
    $achievement = getAchievement($achievementId);

    $webhookUrl = getenv('DISCORD_ACHIEVEMENTS_WEBHOOK');

    $rarityColors = [
        'common' => 0x10b981,
        'rare' => 0x3b82f6,
        'epic' => 0x8b5cf6,
        'legendary' => 0xf59e0b
    ];

    $embed = [
        'embeds' => [[
            'title' => '🏆 Conquista Desbloqueada!',
            'description' => "**{$player->discord_username}** desbloqueou **{$achievement->name}**!",
            'color' => $rarityColors[$achievement->rarity] ?? 0x8b5cf6,
            'fields' => [
                [
                    'name' => 'Descrição',
                    'value' => $achievement->description,
                    'inline' => false
                ],
                [
                    'name' => 'Raridade',
                    'value' => ucfirst($achievement->rarity),
                    'inline' => true
                ]
            ],
            'thumbnail' => [
                'url' => $player->discord_avatar
            ],
            'timestamp' => date('c')
        ]]
    ];

    sendWebhook($webhookUrl, $embed);
}
```

---

## 📊 Estatísticas de Conquistas (Dashboard Admin)

### Conquistas Mais Raras
```sql
SELECT
    ad.name,
    ad.rarity,
    COUNT(pa.id) as unlock_count,
    (COUNT(pa.id) / (SELECT COUNT(*) FROM players)) * 100 as unlock_percentage
FROM achievements_definitions ad
LEFT JOIN player_achievements pa ON pa.achievement_id = ad.id
GROUP BY ad.id
ORDER BY unlock_percentage ASC
LIMIT 10;
```

### Jogador com Mais Conquistas
```sql
SELECT
    p.discord_username,
    COUNT(pa.id) as total_achievements,
    SUM(CASE WHEN ad.rarity = 'legendary' THEN 1 ELSE 0 END) as legendary_count
FROM players p
JOIN player_achievements pa ON pa.player_id = p.id
JOIN achievements_definitions ad ON ad.id = pa.achievement_id
GROUP BY p.id
ORDER BY total_achievements DESC
LIMIT 10;
```

---

## 🔄 Manutenção e Expansão

### Adicionar Nova Conquista
1. Inserir em `achievements_definitions`
2. Implementar lógica em `checkCustomAchievement()` se for custom
3. Adicionar ícone/assets no frontend
4. Rodar verificação em batch para jogadores existentes (se aplicável)

### Exemplo de Script de Verificação em Batch
```php
<?php
// scripts/check_new_achievement.php

require_once 'config.php';

$achievementKey = 'new_achievement';
$players = getAllPlayers();

foreach ($players as $player) {
    checkAndUnlockAchievements($player->id);
}

echo "Verificação concluída para " . count($players) . " jogadores.\n";
```

---

## ✅ Checklist de Implementação

- [ ] Criar tabela `achievements_definitions`
- [ ] Popular com conquistas iniciais (pelo menos 20-30)
- [ ] Criar tabela `player_achievements`
- [ ] Criar tabela `player_equipped_achievements`
- [ ] Implementar `checkAndUnlockAchievements()`
- [ ] Implementar funções auxiliares (multi-posição, clean record, etc.)
- [ ] Integrar verificação pós-partida
- [ ] Implementar endpoint `GET /api/achievements`
- [ ] Implementar endpoint `GET /api/profile/{id}/achievements`
- [ ] Implementar endpoint `POST /api/profile/{id}/achievements/equip`
- [ ] Criar componentes de UI (grade de conquistas, modal de detalhes)
- [ ] Implementar notificação de desbloqueio (toast frontend)
- [ ] Configurar webhook Discord para notificações
- [ ] Criar dashboard admin de estatísticas de conquistas
- [ ] Documentar para time (este arquivo ✅)

---

**Próximo documento**: Regras de Negócio e Cálculos
