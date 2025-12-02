<?php

class Rank
{
    /**
     * Retorna os dados completos do Rank (Nome, Numeral Romano, Estilo CSS)
     */
    public static function get($mmr)
    {
        // 1. BRONZE (0 - 799)
        // Faixa de 800 pontos. Sub-elos a cada ~266 pontos.
        if ($mmr < 800) {
            return self::calculateSubRank($mmr, 0, 800, 'Bronze', 'text-amber-600 bg-amber-600/10 border-amber-600/20');
        }

        // 2. PRATA (800 - 999)
        // Faixa de 200 pontos. Sub-elos a cada ~66 pontos.
        if ($mmr < 1000) {
            return self::calculateSubRank($mmr, 800, 200, 'Prata', 'text-slate-400 bg-slate-400/10 border-slate-400/20');
        }

        // 3. OURO (1000 - 1299) -> PONTO DE PARTIDA
        // Faixa de 300 pontos. Sub-elos a cada 100 pontos.
        if ($mmr < 1300) {
            return self::calculateSubRank($mmr, 1000, 300, 'Ouro', 'text-yellow-400 bg-yellow-400/10 border-yellow-400/20');
        }

        // 4. PLATINA (1300 - 1599)
        // Faixa de 300 pontos.
        if ($mmr < 1600) {
            return self::calculateSubRank($mmr, 1300, 300, 'Platina', 'text-cyan-400 bg-cyan-400/10 border-cyan-400/20');
        }

        // 5. DIAMANTE (1600 - 1899)
        // Faixa de 300 pontos.
        if ($mmr < 1900) {
            return self::calculateSubRank($mmr, 1600, 300, 'Diamante', 'text-blue-400 bg-blue-400/10 border-blue-400/20');
        }

        // 6. MESTRE (1900 - 2199)
        // Faixa de 300 pontos. A cor roxa traz a sensação de "Épico".
        if ($mmr < 2200) {
            return self::calculateSubRank($mmr, 1900, 300, 'Mestre', 'text-purple-400 bg-purple-400/10 border-purple-400/20 shadow-[0_0_15px_rgba(168,85,247,0.15)]');
        }

        // 7. ELITE (2200+)
        // O topo máximo. Vermelho pulsante para impor respeito.
        return self::format('Elite', 'Global', 'text-red-500 bg-red-500/10 border-red-500/20 animate-pulse shadow-[0_0_20px_rgba(239,68,68,0.4)]');
    }

    /**
     * Calcula se é I, II ou III baseado no progresso dentro da patente
     */
    private static function calculateSubRank($mmr, $baseMmrr, $rangeTotal, $name, $style)
    {
        $progress = $mmr - $baseMmrr; // Quanto o jogador tem acima da base da patente
        $step = $rangeTotal / 3;      // Tamanho de cada sub-elo

        // Define o numeral romano (I é o mais baixo, III é o mais alto perto de subir)
        if ($progress < $step) {
            $roman = 'I';
        } elseif ($progress < ($step * 2)) {
            $roman = 'II';
        } else {
            $roman = 'III';
        }

        return self::format($name, $roman, $style);
    }

    private static function format($name, $roman, $style)
    {
        return [
            'name' => $name,
            'roman' => $roman,
            'style' => $style
        ];
    }
    
    /**
     * Gera o HTML da badge (pequena) para usar em tabelas/listas
     */
    public static function badge($mmr)
    {
        $rank = self::get($mmr);
        return "<span class='inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold uppercase border {$rank['style']} whitespace-nowrap'>
                    {$rank['name']} <span class='opacity-75'>{$rank['roman']}</span>
                </span>";
    }

    /**
     * Gera o HTML do Card Grande (para usar no Perfil)
     */
    public static function card($mmr)
    {
        $rank = self::get($mmr);
        return "<div class='flex flex-col items-center justify-center p-4 rounded-xl border {$rank['style']}'>
                    <span class='text-xs font-bold opacity-75 uppercase tracking-widest'>Patente Atual</span>
                    <span class='text-2xl font-display font-bold mt-1'>{$rank['name']} {$rank['roman']}</span>
                    <span class='text-sm font-mono mt-1 opacity-90'>$mmr MMR</span>
                </div>";
    }
}