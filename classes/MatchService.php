<?php

class MatchService
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // --- FUNÇÕES ORIGINAIS (Mantidas) ---

    public function createMatch($players)
    {
        $goleiros = [];
        $linha = [];

        foreach ($players as $p) {
            if ($p['role'] === 'GOLEIRO') {
                $goleiros[] = $p;
            } else {
                $linha[] = $p;
            }
        }

        $timeA = [];
        $timeB = [];

        // Distribui goleiros
        if (count($goleiros) >= 2) {
            $timeA[] = array_shift($goleiros);
            $timeB[] = array_shift($goleiros);
        } elseif (count($goleiros) == 1) {
            $timeA[] = array_shift($goleiros);
        }

        foreach ($goleiros as $g) {
            $linha[] = $g;
        }

        // Distribui linha
        foreach ($linha as $l) {
            if (count($timeA) < 5) {
                $timeA[] = $l;
            } else {
                $timeB[] = $l;
            }
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("INSERT INTO matches (status) VALUES ('CRIADA')");
            $stmt->execute();
            $matchId = $this->pdo->lastInsertId();

            $stmtPlayer = $this->pdo->prepare("INSERT INTO match_players (match_id, user_id, team, role) VALUES (?, ?, ?, ?)");

            foreach ($timeA as $p) {
                $stmtPlayer->execute([$matchId, $p['user_id'], 'TIME_A', $p['role']]);
            }
            foreach ($timeB as $p) {
                $stmtPlayer->execute([$matchId, $p['user_id'], 'TIME_B', $p['role']]);
            }

            $this->pdo->commit();
            return $matchId;

        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function getMatch($matchId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM matches WHERE id = ?");
        $stmt->execute([$matchId]);
        $match = $stmt->fetch();

        if (!$match) return null;

        $stmtPlayers = $this->pdo->prepare("
            SELECT mp.*, u.nickname, u.position 
            FROM match_players mp 
            JOIN users u ON mp.user_id = u.id 
            WHERE mp.match_id = ?
            ORDER BY mp.team, mp.role
        ");
        $stmtPlayers->execute([$matchId]);
        $match['players'] = $stmtPlayers->fetchAll();

        return $match;
    }

    public function getUserHistory($userId)
    {
        $stmt = $this->pdo->prepare("
            SELECT m.id, m.created_at, m.status, m.winner_team, mp.team, mp.role
            FROM match_players mp
            JOIN matches m ON mp.match_id = m.id
            WHERE mp.user_id = ?
            ORDER BY m.created_at DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function getAllMatches()
    {
        $stmt = $this->pdo->query("SELECT * FROM matches ORDER BY created_at DESC LIMIT 50");
        return $stmt->fetchAll();
    }

    public function getLastMatchForUser($userId)
    {
        $stmt = $this->pdo->prepare("
            SELECT m.id 
            FROM match_players mp
            JOIN matches m ON mp.match_id = m.id
            WHERE mp.user_id = ? AND m.status = 'CRIADA'
            ORDER BY m.created_at DESC LIMIT 1
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchColumn();
    }

    public function getRanking()
    {
        $stmt = $this->pdo->query("
            SELECT 
                u.id, 
                u.nickname, 
                u.avatar,
                COUNT(mp.match_id) as matches_played,
                SUM(CASE WHEN m.winner_team = mp.team THEN 1 ELSE 0 END) as wins,
                SUM(CASE WHEN m.winner_team IS NOT NULL AND m.winner_team != mp.team THEN 1 ELSE 0 END) as losses
            FROM users u
            JOIN match_players mp ON u.id = mp.user_id
            JOIN matches m ON mp.match_id = m.id
            WHERE m.status = 'FINALIZADA'
            GROUP BY u.id, u.nickname, u.avatar
            ORDER BY wins DESC, matches_played ASC
        ");

        $ranking = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($ranking as &$player) {
            $player['win_rate'] = $player['matches_played'] > 0
                ? round(($player['wins'] / $player['matches_played']) * 100, 1)
                : 0;
        }

        usort($ranking, function ($a, $b) {
            if ($a['wins'] != $b['wins']) {
                return $b['wins'] - $a['wins'];
            }
            return $b['win_rate'] <=> $a['win_rate'];
        });

        return $ranking;
    }

    // --- NOVAS FUNÇÕES (Ranking Detalhado, Elo, Perfil) ---

    public function getDetailedRanking($searchPlayer = null, $orderBy = 'wins', $positionFilter = null)
    {
        $params = [];
        $whereClause = "WHERE m.status = 'FINALIZADA'";

        if ($searchPlayer) {
            $whereClause .= " AND u.nickname LIKE ?";
            $params[] = '%' . $searchPlayer . '%';
        }

        if ($positionFilter) {
            $whereClause .= " AND u.position = ?";
            $params[] = $positionFilter;
        }

        // CORREÇÃO: Query separada para evitar duplicação de contagem
        // A lógica agora é: conta partidas ÚNICAS em match_players (sem JOIN com player_stats)
        // e busca as stats agregadas em uma subquery separada
        $sql = "
            SELECT
                u.id,
                u.nickname,
                u.avatar,
                u.position,
                u.mmr,
                COUNT(DISTINCT mp.match_id) as matches,
                SUM(CASE WHEN m.winner_team = mp.team THEN 1 ELSE 0 END) as wins,
                SUM(CASE WHEN m.winner_team IS NOT NULL AND m.winner_team != mp.team THEN 1 ELSE 0 END) as losses,
                COALESCE(stats.total_goals, 0) as total_goals,
                COALESCE(stats.total_assists, 0) as total_assists,
                COALESCE(stats.total_passes, 0) as total_passes,
                COALESCE(stats.total_interceptions, 0) as total_interceptions,
                COALESCE(stats.total_saves, 0) as total_saves,
                COALESCE(stats.total_mvps, 0) as total_mvps,
                COALESCE(stats.total_score_points, 0) as total_score_points
            FROM users u
            JOIN match_players mp ON u.id = mp.user_id
            JOIN matches m ON mp.match_id = m.id AND m.status = 'FINALIZADA'
            LEFT JOIN (
                SELECT
                    user_id,
                    SUM(goals) as total_goals,
                    SUM(assists) as total_assists,
                    SUM(passes) as total_passes,
                    SUM(interceptions) as total_interceptions,
                    SUM(saves) as total_saves,
                    SUM(is_mvp) as total_mvps,
                    SUM(score) as total_score_points
                FROM player_stats
                GROUP BY user_id
            ) stats ON u.id = stats.user_id
            " . ($searchPlayer || $positionFilter ? $whereClause : "") . "
            GROUP BY u.id, u.nickname, u.avatar, u.position, u.mmr
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($data as &$player) {
            $matches = (int)$player['matches'];
            $wins = (int)$player['wins'];
            $losses = (int)$player['losses'];

            // Validação: total de partidas deve ser igual a vitórias + derrotas
            $totalGames = $wins + $losses;
            if ($totalGames > $matches) {
                // Se houver inconsistência, usa o menor valor para evitar win rate > 100%
                $matches = $totalGames;
                $player['matches'] = $matches;
            }

            // Cálculo correto do win rate: vitórias / total de partidas
            $player['win_rate'] = $matches > 0 ? round(($wins / $matches) * 100, 1) : 0;

            // Garante que nunca passe de 100%
            if ($player['win_rate'] > 100) {
                $player['win_rate'] = 100.0;
            }

            $player['avg_score'] = $matches > 0 ? round($player['total_score_points'] / $matches) : 0;

            if (empty($player['mmr'])) $player['mmr'] = 1000;
        }

        usort($data, function ($a, $b) use ($orderBy) {
            // Se for MMR ou WinRate, maior é melhor.
            // Para outros stats também.
            if ($a[$orderBy] == $b[$orderBy]) {
                // Desempate por MMR se empatar no critério principal
                return $b['mmr'] - $a['mmr'];
            }
            return $b[$orderBy] <=> $a[$orderBy];
        });

        return $data;
    }

    public function cancelMatch($matchId)
    {
        $stmt = $this->pdo->prepare("UPDATE matches SET status = 'CANCELADA', voting_status = 'closed' WHERE id = ?");
        $stmt->execute([$matchId]);

        // Notifica bot para limpar canais (se existirem)
        $this->notifyDiscordMatchFinished($matchId);
    }

    public function processElo($matchId, $winnerTeam)
    {
        $stmt = $this->pdo->prepare("
            SELECT mp.user_id, mp.team, u.mmr 
            FROM match_players mp 
            JOIN users u ON mp.user_id = u.id 
            WHERE mp.match_id = ?
        ");
        $stmt->execute([$matchId]);
        $players = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($players)) return;

        $mmrA = 0; $countA = 0;
        $mmrB = 0; $countB = 0;

        foreach ($players as $p) {
            $pMMR = $p['mmr'] ?? 1000;
            if ($p['team'] === 'TIME_A') {
                $mmrA += $pMMR; $countA++;
            } else {
                $mmrB += $pMMR; $countB++;
            }
        }

        $avgA = $countA > 0 ? $mmrA / $countA : 1000;
        $avgB = $countB > 0 ? $mmrB / $countB : 1000;

        $probA = 1 / (1 + pow(10, ($avgB - $avgA) / 400));
        $probB = 1 - $probA;

        $scoreA = ($winnerTeam === 'TIME_A') ? 1 : 0;
        $scoreB = ($winnerTeam === 'TIME_B') ? 1 : 0;

        $K = 32; 

        foreach ($players as $p) {
            $currentMMR = $p['mmr'] ?? 1000;
            $isTeamA = ($p['team'] === 'TIME_A');
            $actualScore = $isTeamA ? $scoreA : $scoreB;
            $expectedScore = $isTeamA ? $probA : $probB;

            $change = round($K * ($actualScore - $expectedScore));
            $newMMR = max(0, $currentMMR + $change);

            $upd = $this->pdo->prepare("UPDATE users SET mmr = ? WHERE id = ?");
            $upd->execute([$newMMR, $p['user_id']]);

            $updStats = $this->pdo->prepare("UPDATE player_stats SET mmr_change = ? WHERE match_id = ? AND user_id = ?");
            $updStats->execute([$change, $matchId, $p['user_id']]);
            
            if ($updStats->rowCount() == 0) {
                $insStats = $this->pdo->prepare("INSERT INTO player_stats (match_id, user_id, mmr_change) VALUES (?, ?, ?)");
                $insStats->execute([$matchId, $p['user_id'], $change]);
            }
        }

        // Ap��s finalizar e calcular elo, informa o bot para apagar canais
        $this->notifyDiscordMatchFinished($matchId);
    }

    /**
     * Busca dados agregados de um jogador específico para o PERFIL
     */
    public function getPlayerProfile($userId)
    {
        // CORREÇÃO: Query separada para evitar duplicação (mesmo problema do ranking)
        $sql = "
            SELECT
                u.id,
                u.nickname,
                u.avatar,
                u.position,
                u.mmr,
                COUNT(DISTINCT mp.match_id) as matches,
                SUM(CASE WHEN m.winner_team = mp.team THEN 1 ELSE 0 END) as wins,
                SUM(CASE WHEN m.winner_team IS NOT NULL AND m.winner_team != mp.team THEN 1 ELSE 0 END) as losses,
                COALESCE(stats.total_goals, 0) as total_goals,
                COALESCE(stats.total_assists, 0) as total_assists,
                COALESCE(stats.total_passes, 0) as total_passes,
                COALESCE(stats.total_interceptions, 0) as total_interceptions,
                COALESCE(stats.total_saves, 0) as total_saves,
                COALESCE(stats.total_mvps, 0) as total_mvps,
                COALESCE(stats.total_score_points, 0) as total_score_points
            FROM users u
            LEFT JOIN match_players mp ON u.id = mp.user_id
            LEFT JOIN matches m ON mp.match_id = m.id AND m.status = 'FINALIZADA'
            LEFT JOIN (
                SELECT
                    user_id,
                    SUM(goals) as total_goals,
                    SUM(assists) as total_assists,
                    SUM(passes) as total_passes,
                    SUM(interceptions) as total_interceptions,
                    SUM(saves) as total_saves,
                    SUM(is_mvp) as total_mvps,
                    SUM(score) as total_score_points
                FROM player_stats
                WHERE user_id = ?
                GROUP BY user_id
            ) stats ON u.id = stats.user_id
            WHERE u.id = ?
            GROUP BY u.id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId, $userId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($data) {
            $matches = (int)$data['matches'];
            $wins = (int)$data['wins'];
            $losses = (int)$data['losses'];

            // Validação: total de partidas deve ser igual a vitórias + derrotas
            $totalGames = $wins + $losses;
            if ($totalGames > $matches) {
                $matches = $totalGames;
                $data['matches'] = $matches;
            }

            // Cálculo correto do win rate
            $data['win_rate'] = $matches > 0 ? round(($wins / $matches) * 100, 1) : 0;

            // Garante que nunca passe de 100%
            if ($data['win_rate'] > 100) {
                $data['win_rate'] = 100.0;
            }

            $data['avg_score'] = $matches > 0 ? round($data['total_score_points'] / $matches) : 0;
            if (empty($data['mmr'])) $data['mmr'] = 1000;
        }

        return $data;
    }

    /**
     * Estatísticas de Confronto (Player vs Player)
     */
    public function getVersusStats($p1Id, $p2Id)
    {
        $sql = "
            SELECT 
                COUNT(DISTINCT m.id) as total_games,
                SUM(CASE WHEN m.winner_team = mp1.team THEN 1 ELSE 0 END) as wins_p1,
                SUM(CASE WHEN m.winner_team = mp2.team THEN 1 ELSE 0 END) as wins_p2,
                COALESCE(SUM(ps1.goals), 0) as goals_p1,
                COALESCE(SUM(ps2.goals), 0) as goals_p2
            FROM matches m
            JOIN match_players mp1 ON m.id = mp1.match_id AND mp1.user_id = ?
            JOIN match_players mp2 ON m.id = mp2.match_id AND mp2.user_id = ?
            LEFT JOIN player_stats ps1 ON m.id = ps1.match_id AND ps1.user_id = ?
            LEFT JOIN player_stats ps2 ON m.id = ps2.match_id AND ps2.user_id = ?
            WHERE m.status = 'FINALIZADA'
            AND mp1.team != mp2.team
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$p1Id, $p2Id, $p1Id, $p2Id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Notifica bot do Discord para remover canais quando a partida termina ou � cancelada.
     */
    private function notifyDiscordMatchFinished($matchId)
    {
        try {
            $discordBot = new DiscordBotIntegration($this->pdo);
            $discordBot->notifyMatchFinished($matchId);
        } catch (Exception $e) {
            error_log("[DISCORD] Falha ao notificar fim da partida #$matchId: " . $e->getMessage());
        }
    }
}
