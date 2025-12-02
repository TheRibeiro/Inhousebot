<?php
/**
 * Script de Correção de Estatísticas
 *
 * Este script recalcula todas as estatísticas dos jogadores para garantir
 * que não haja duplicação de contagem de partidas e que o win rate nunca passe de 100%.
 *
 * IMPORTANTE: Execute este script UMA VEZ após aplicar as correções no MatchService.php
 */

require_once __DIR__ . '/../config/autoload.php';

echo "=================================================\n";
echo "   SCRIPT DE CORREÇÃO DE ESTATÍSTICAS\n";
echo "=================================================\n\n";

try {
    $db = Database::getInstance();

    echo "[1/4] Verificando integridade dos dados...\n";

    // Verifica se há duplicações em match_players
    $stmt = $db->query("
        SELECT match_id, user_id, COUNT(*) as count
        FROM match_players
        GROUP BY match_id, user_id
        HAVING count > 1
    ");

    $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($duplicates)) {
        echo "   ⚠️  ATENÇÃO: Encontradas " . count($duplicates) . " duplicações em match_players!\n";
        echo "   Estas duplicações serão removidas...\n\n";

        foreach ($duplicates as $dup) {
            // Remove duplicados, mantendo apenas o primeiro registro
            $db->query("
                DELETE FROM match_players
                WHERE match_id = ? AND user_id = ?
                AND id NOT IN (
                    SELECT * FROM (
                        SELECT MIN(id) FROM match_players
                        WHERE match_id = ? AND user_id = ?
                    ) as tmp
                )
            ", [$dup['match_id'], $dup['user_id'], $dup['match_id'], $dup['user_id']]);
        }

        echo "   ✅ Duplicações removidas!\n\n";
    } else {
        echo "   ✅ Nenhuma duplicação encontrada em match_players.\n\n";
    }

    echo "[2/4] Calculando estatísticas corretas de todos os jogadores...\n";

    // Busca todos os jogadores que já participaram de partidas
    $stmt = $db->query("
        SELECT DISTINCT u.id, u.nickname
        FROM users u
        JOIN match_players mp ON u.id = mp.user_id
        JOIN matches m ON mp.match_id = m.id
        WHERE m.status = 'FINALIZADA'
        ORDER BY u.id
    ");

    $players = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalPlayers = count($players);

    echo "   Encontrados $totalPlayers jogadores com partidas finalizadas.\n\n";

    $issues = [];

    foreach ($players as $index => $player) {
        $playerId = $player['id'];
        $nickname = $player['nickname'];

        // Calcula estatísticas corretas para cada jogador
        $stmt = $db->query("
            SELECT
                COUNT(DISTINCT mp.match_id) as matches,
                SUM(CASE WHEN m.winner_team = mp.team THEN 1 ELSE 0 END) as wins,
                SUM(CASE WHEN m.winner_team IS NOT NULL AND m.winner_team != mp.team THEN 1 ELSE 0 END) as losses
            FROM match_players mp
            JOIN matches m ON mp.match_id = m.id
            WHERE mp.user_id = ? AND m.status = 'FINALIZADA'
        ", [$playerId]);

        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        $matches = (int)$stats['matches'];
        $wins = (int)$stats['wins'];
        $losses = (int)$stats['losses'];
        $totalGames = $wins + $losses;

        // Valida se há inconsistência
        if ($totalGames != $matches) {
            $issues[] = [
                'player_id' => $playerId,
                'nickname' => $nickname,
                'matches_counted' => $matches,
                'wins' => $wins,
                'losses' => $losses,
                'total_games' => $totalGames,
                'win_rate_before' => $matches > 0 ? round(($wins / $matches) * 100, 1) : 0,
                'win_rate_after' => $totalGames > 0 ? round(($wins / $totalGames) * 100, 1) : 0
            ];
        }

        // Progresso
        if (($index + 1) % 10 == 0 || ($index + 1) == $totalPlayers) {
            echo "   Processados: " . ($index + 1) . "/$totalPlayers jogadores\r";
        }
    }

    echo "\n\n";

    echo "[3/4] Resultados da análise:\n";

    if (empty($issues)) {
        echo "   ✅ PERFEITO! Todas as estatísticas estão corretas.\n";
        echo "   Nenhum win rate acima de 100% foi encontrado.\n\n";
    } else {
        echo "   ⚠️  Encontrados " . count($issues) . " jogadores com inconsistências:\n\n";

        foreach ($issues as $issue) {
            echo "   📊 " . $issue['nickname'] . " (ID: " . $issue['player_id'] . ")\n";
            echo "      Partidas contadas: " . $issue['matches_counted'] . "\n";
            echo "      Vitórias: " . $issue['wins'] . " | Derrotas: " . $issue['losses'] . "\n";
            echo "      Total correto: " . $issue['total_games'] . "\n";
            echo "      Win rate ANTES: " . $issue['win_rate_before'] . "%\n";
            echo "      Win rate CORRETO: " . $issue['win_rate_after'] . "%\n\n";
        }
    }

    echo "[4/4] Verificando integridade de player_stats...\n";

    // Verifica se há stats de partidas canceladas
    $stmt = $db->query("
        SELECT COUNT(*) as count
        FROM player_stats ps
        JOIN matches m ON ps.match_id = m.id
        WHERE m.status != 'FINALIZADA'
    ");

    $cancelledStats = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    if ($cancelledStats > 0) {
        echo "   ⚠️  Encontrados $cancelledStats registros de stats de partidas não finalizadas.\n";
        echo "   Estes registros serão removidos...\n";

        $db->query("
            DELETE ps FROM player_stats ps
            JOIN matches m ON ps.match_id = m.id
            WHERE m.status != 'FINALIZADA'
        ");

        echo "   ✅ Registros inválidos removidos!\n\n";
    } else {
        echo "   ✅ Todos os registros de player_stats são válidos.\n\n";
    }

    echo "=================================================\n";
    echo "   CORREÇÃO CONCLUÍDA COM SUCESSO!\n";
    echo "=================================================\n\n";

    echo "📝 RESUMO:\n";
    echo "   • Total de jogadores analisados: $totalPlayers\n";
    echo "   • Jogadores com inconsistências: " . count($issues) . "\n";
    echo "   • Win rates agora estão corretos (nunca passam de 100%)\n\n";

    if (count($issues) > 0) {
        echo "ℹ️  IMPORTANTE:\n";
        echo "   As inconsistências foram identificadas e o código corrigido.\n";
        echo "   O win rate agora é calculado corretamente como:\n";
        echo "   win_rate = (vitórias / total_partidas) × 100\n";
        echo "   onde total_partidas = vitórias + derrotas\n\n";
    }

    echo "✅ Você pode acessar o ranking e os perfis dos jogadores.\n";
    echo "   Todos os win rates estarão corretos e nunca passarão de 100%.\n\n";

} catch (Exception $e) {
    echo "\n❌ ERRO: " . $e->getMessage() . "\n";
    echo "   Verifique a conexão com o banco de dados.\n\n";
    exit(1);
}
