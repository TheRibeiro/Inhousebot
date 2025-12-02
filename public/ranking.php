<?php
// Garante UTF-8 para corrigir caracteres estranhos
header('Content-Type: text/html; charset=utf-8');

require_once '../config/autoload.php';
require_once '../classes/Rank.php';
Auth::check();

// Filtros e Ordenacao
$search   = $_GET['search'] ?? '';
$position = $_GET['position'] ?? null;
$sort     = $_GET['sort'] ?? 'mmr';

$search   = trim($search);

$matchService = new MatchService($pdo);
// Passamos os filtros para o serviço
$ranking = $matchService->getDetailedRanking($search, $sort, $position);

// Identificar usuário logado no ranking
$myId = $_SESSION['user_id'];
$myRankData = null;
$myRankPosition = null;

if (!empty($ranking)) {
    foreach ($ranking as $index => $player) {
        if ($player['id'] == $myId) {
            $myRankData = $player;
            $myRankPosition = $index + 1;
            break;
        }
    }
}

// Badge de Posição
function getPosBadge($pos) {
    if (!$pos) return '';
    $colors = [
        'Goleiro' => 'text-yellow-400 bg-yellow-400/10 border-yellow-400/20',
        'Fixo' => 'text-blue-400 bg-blue-400/10 border-blue-400/20',
        'Zagueiro' => 'text-blue-400 bg-blue-400/10 border-blue-400/20',
        'Ala Def'  => 'text-cyan-400 bg-cyan-400/10 border-cyan-400/20',
        'Ala Of'   => 'text-indigo-400 bg-indigo-400/10 border-indigo-400/20',
        'Pivo' => 'text-red-400 bg-red-400/10 border-red-400/20',
        'Atacante' => 'text-red-400 bg-red-400/10 border-red-400/20',
    ];
    $cls = $colors[$pos] ?? 'text-zinc-400 bg-zinc-800 border-zinc-700';
    return "<span class='inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase border tracking-wide $cls'>$pos</span>";
}

include '../includes/header.php';
?>

<div class="max-w-[1400px] mx-auto px-4 py-8 pb-24">
    
    <!-- HEADER -->
    <div class="flex flex-col md:flex-row justify-between items-end mb-12 gap-6">
        <div>
            <h1 class="text-4xl md:text-5xl font-black text-white tracking-tight mb-2">
                Leaderboard <span class="text-indigo-500">Season 1</span>
            </h1>
            <p class="text-slate-400 font-medium">Os melhores jogadores da temporada classificados por performance.</p>
        </div>

        <!-- FILTERS -->
        <form method="GET" class="w-full md:w-auto flex flex-col sm:flex-row gap-3 bg-zinc-900 p-2 rounded-2xl border border-white/5">
            <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
            
            <!-- Search -->
            <div class="relative group flex-1 sm:w-64">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-zinc-500 group-focus-within:text-indigo-500 transition-colors"></i>
                </div>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search ?? ''); ?>" 
                       placeholder="Buscar jogador..." 
                       class="block w-full pl-10 pr-3 py-2.5 bg-zinc-950 border border-white/10 rounded-xl text-white placeholder-zinc-600 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all text-sm font-medium">
            </div>

            <!-- Position Filter -->
            <div class="relative sm:w-48">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-filter text-zinc-500"></i>
                </div>
                <select name="position" onchange="this.form.submit()" 
                        class="block w-full pl-10 pr-8 py-2.5 bg-zinc-950 border border-white/10 rounded-xl text-white focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all appearance-none cursor-pointer text-sm font-medium">
                    <option value="">Todas Posições</option>
                    <?php 
                    $positions = ['Goleiro', 'Fixo', 'Ala Def', 'Ala Of', 'Pivo'];
                    foreach ($positions as $p) {
                        $selected = ($position === $p) ? 'selected' : '';
                        echo "<option value='$p' $selected>$p</option>";
                    }
                    ?>
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center px-3 pointer-events-none text-zinc-500">
                    <i class="fas fa-chevron-down text-xs"></i>
                </div>
            </div>

            <!-- Sort Filter (Mobile Only) -->
            <div class="relative sm:w-40 md:hidden">
                <select name="sort" onchange="this.form.submit()" 
                        class="block w-full pl-3 pr-8 py-2.5 bg-zinc-950 border border-white/10 rounded-xl text-white focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all appearance-none cursor-pointer text-sm font-medium">
                    <option value="mmr" <?php echo $sort == 'mmr' ? 'selected' : ''; ?>>Por MMR</option>
                    <option value="win_rate" <?php echo $sort == 'win_rate' ? 'selected' : ''; ?>>Por Winrate</option>
                    <option value="total_goals" <?php echo $sort == 'total_goals' ? 'selected' : ''; ?>>Por Gols</option>
                    <option value="total_assists" <?php echo $sort == 'total_assists' ? 'selected' : ''; ?>>Por Assists</option>
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center px-3 pointer-events-none text-zinc-500">
                    <i class="fas fa-chevron-down text-xs"></i>
                </div>
            </div>

            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl transition-all shadow-lg shadow-indigo-500/20">
                <i class="fas fa-arrow-right"></i>
            </button>
        </form>
    </div>

    <!-- PODIUM SECTION (Top 3) -->
    <?php if (empty($search) && empty($position) && $sort == 'mmr' && count($ranking) >= 3): ?>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-end mb-16 max-w-5xl mx-auto">
            
            <!-- 2nd Place -->
            <div class="order-2 md:order-1 flex flex-col items-center">
                <div class="relative group">
                    <div class="w-24 h-24 md:w-32 md:h-32 rounded-full p-1 bg-gradient-to-br from-slate-300 to-slate-500 shadow-[0_0_30px_rgba(148,163,184,0.3)] mb-4 relative z-10">
                        <?php if (!empty($ranking[1]['avatar'])): ?>
                            <img src="<?php echo htmlspecialchars($ranking[1]['avatar']); ?>" class="w-full h-full rounded-full object-cover bg-zinc-900 border-4 border-zinc-950">
                        <?php else: ?>
                            <div class="w-full h-full rounded-full bg-zinc-900 border-4 border-zinc-950 flex items-center justify-center text-3xl font-bold text-slate-400">
                                <?php echo strtoupper(substr($ranking[1]['nickname'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        <div class="absolute -bottom-3 left-1/2 transform -translate-x-1/2 bg-slate-700 text-white px-3 py-1 rounded-full text-xs font-bold border border-slate-500 shadow-lg">
                            #2
                        </div>
                    </div>
                </div>
                <div class="text-center">
                    <h3 class="text-xl font-black text-white mb-1"><?php echo htmlspecialchars($ranking[1]['nickname']); ?></h3>
                    <div class="flex items-center justify-center gap-2 mb-2">
                        <?php echo Rank::badge($ranking[1]['mmr']); ?>
                        <span class="text-slate-400 font-mono font-bold"><?php echo number_format($ranking[1]['mmr'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="text-sm font-bold text-slate-500"><?php echo $ranking[1]['wins']; ?>V - <?php echo $ranking[1]['losses']; ?>D</div>
                </div>
            </div>

            <!-- 1st Place -->
            <div class="order-1 md:order-2 flex flex-col items-center transform md:-translate-y-8">
                <div class="relative group">
                    <div class="absolute -top-12 left-1/2 transform -translate-x-1/2 text-5xl text-yellow-400 drop-shadow-[0_0_15px_rgba(250,204,21,0.5)] animate-bounce-slow">
                        <i class="fas fa-crown"></i>
                    </div>
                    <div class="w-32 h-32 md:w-40 md:h-40 rounded-full p-1.5 bg-gradient-to-br from-yellow-300 via-yellow-500 to-yellow-700 shadow-[0_0_50px_rgba(234,179,8,0.4)] mb-4 relative z-10">
                        <?php if (!empty($ranking[0]['avatar'])): ?>
                            <img src="<?php echo htmlspecialchars($ranking[0]['avatar']); ?>" class="w-full h-full rounded-full object-cover bg-zinc-900 border-4 border-zinc-950">
                        <?php else: ?>
                            <div class="w-full h-full rounded-full bg-zinc-900 border-4 border-zinc-950 flex items-center justify-center text-4xl font-bold text-yellow-500">
                                <?php echo strtoupper(substr($ranking[0]['nickname'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        <div class="absolute -bottom-4 left-1/2 transform -translate-x-1/2 bg-yellow-500 text-black px-4 py-1 rounded-full text-sm font-black border border-yellow-400 shadow-lg">
                            #1
                        </div>
                    </div>
                </div>
                <div class="text-center">
                    <h3 class="text-2xl font-black text-white mb-1"><?php echo htmlspecialchars($ranking[0]['nickname']); ?></h3>
                    <div class="flex items-center justify-center gap-2 mb-2">
                        <?php echo Rank::badge($ranking[0]['mmr']); ?>
                        <span class="text-yellow-400 font-mono font-bold text-lg"><?php echo number_format($ranking[0]['mmr'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="inline-block px-3 py-1 rounded bg-zinc-900 border border-white/10 text-sm font-bold text-slate-400">
                        <?php echo $ranking[0]['win_rate']; ?>% Winrate
                    </div>
                </div>
            </div>

            <!-- 3rd Place -->
            <div class="order-3 flex flex-col items-center">
                <div class="relative group">
                    <div class="w-24 h-24 md:w-32 md:h-32 rounded-full p-1 bg-gradient-to-br from-orange-400 to-orange-700 shadow-[0_0_30px_rgba(249,115,22,0.3)] mb-4 relative z-10">
                        <?php if (!empty($ranking[2]['avatar'])): ?>
                            <img src="<?php echo htmlspecialchars($ranking[2]['avatar']); ?>" class="w-full h-full rounded-full object-cover bg-zinc-900 border-4 border-zinc-950">
                        <?php else: ?>
                            <div class="w-full h-full rounded-full bg-zinc-900 border-4 border-zinc-950 flex items-center justify-center text-3xl font-bold text-orange-500">
                                <?php echo strtoupper(substr($ranking[2]['nickname'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        <div class="absolute -bottom-3 left-1/2 transform -translate-x-1/2 bg-orange-700 text-white px-3 py-1 rounded-full text-xs font-bold border border-orange-500 shadow-lg">
                            #3
                        </div>
                    </div>
                </div>
                <div class="text-center">
                    <h3 class="text-xl font-black text-white mb-1"><?php echo htmlspecialchars($ranking[2]['nickname']); ?></h3>
                    <div class="flex items-center justify-center gap-2 mb-2">
                        <?php echo Rank::badge($ranking[2]['mmr']); ?>
                        <span class="text-slate-400 font-mono font-bold"><?php echo number_format($ranking[2]['mmr'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="text-sm font-bold text-slate-500"><?php echo $ranking[2]['wins']; ?>V - <?php echo $ranking[2]['losses']; ?>D</div>
                </div>
            </div>

        </div>
    <?php endif; ?>

    <!-- RANKING LIST -->
    <div class="bg-zinc-900 border border-white/5 rounded-3xl overflow-hidden shadow-2xl">
        <!-- Table Header (Desktop) -->
        <div class="hidden md:grid grid-cols-12 gap-4 p-4 bg-zinc-950/50 border-b border-white/5 text-xs font-bold text-slate-500 uppercase tracking-wider">
            <div class="col-span-1 text-center">#</div>
            <div class="col-span-3">Jogador</div>
            <div class="col-span-1 text-center cursor-pointer hover:text-white transition-colors" onclick="window.location='?sort=mmr'">MMR</div>
            <div class="col-span-1 text-center cursor-pointer hover:text-white transition-colors" onclick="window.location='?sort=win_rate'">Winrate</div>
            <div class="col-span-6 grid grid-cols-6 text-center">
                <span class="cursor-pointer hover:text-white transition-colors" onclick="window.location='?sort=total_goals'" title="Gols">Gols</span>
                <span class="cursor-pointer hover:text-white transition-colors" onclick="window.location='?sort=total_assists'" title="Assistências">Assis</span>
                <span class="cursor-pointer hover:text-white transition-colors" onclick="window.location='?sort=total_passes'" title="Passes">Pass</span>
                <span class="cursor-pointer hover:text-white transition-colors" onclick="window.location='?sort=total_interceptions'" title="Interceptações">Inter</span>
                <span class="cursor-pointer hover:text-white transition-colors" onclick="window.location='?sort=total_saves'" title="Defesas">Def</span>
                <span class="cursor-pointer hover:text-white transition-colors" onclick="window.location='?sort=total_mvps'" title="MVPs">MVP</span>
            </div>
        </div>

        <!-- List Items -->
        <div class="divide-y divide-white/5">
            <?php if (empty($ranking)): ?>
                <div class="p-12 text-center">
                    <div class="w-16 h-16 bg-zinc-800 rounded-full flex items-center justify-center mx-auto mb-4 text-zinc-600">
                        <i class="fas fa-search text-2xl"></i>
                    </div>
                    <p class="text-zinc-500 font-medium">Nenhum jogador encontrado com os filtros atuais.</p>
                </div>
            <?php else: ?>
                <?php foreach ($ranking as $index => $player): ?>
                    <?php 
                        $rank = $index + 1;
                        $isMe = ($player['id'] == $myId);
                        $rowClass = $isMe ? 'bg-indigo-500/5 hover:bg-indigo-500/10 border-l-2 border-l-indigo-500' : 'hover:bg-white/5 border-l-2 border-l-transparent';
                        
                        // Rank Style
                        $rankStyle = 'text-slate-500';
                        if ($rank == 1) $rankStyle = 'text-yellow-500 text-xl';
                        elseif ($rank == 2) $rankStyle = 'text-slate-300 text-xl';
                        elseif ($rank == 3) $rankStyle = 'text-orange-500 text-xl';
                        elseif ($rank <= 10) $rankStyle = 'text-white';
                    ?>
                    
                    <div class="grid grid-cols-12 gap-4 p-4 items-center transition-all group <?php echo $rowClass; ?>">
                        
                        <!-- Rank -->
                        <div class="col-span-2 md:col-span-1 text-center font-black font-mono <?php echo $rankStyle; ?>">
                            <?php echo $rank; ?>
                        </div>

                        <!-- Player Info -->
                        <div class="col-span-7 md:col-span-3 flex items-center gap-3 overflow-hidden">
                            <a href="profile.php?id=<?php echo $player['id']; ?>" class="shrink-0 relative">
                                <?php if (!empty($player['avatar'])): ?>
                                    <img src="<?php echo htmlspecialchars($player['avatar']); ?>" class="w-10 h-10 rounded-full object-cover bg-zinc-950 border border-white/10 group-hover:border-indigo-500/50 transition-colors">
                                <?php else: ?>
                                    <div class="w-10 h-10 rounded-full bg-zinc-800 flex items-center justify-center text-xs font-bold text-white border border-white/10 group-hover:border-indigo-500/50 transition-colors">
                                        <?php echo strtoupper(substr($player['nickname'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                            </a>
                            <div class="min-w-0">
                                <a href="profile.php?id=<?php echo $player['id']; ?>" class="block font-bold text-white truncate hover:text-indigo-400 transition-colors">
                                    <?php echo htmlspecialchars($player['nickname']); ?>
                                </a>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <?php echo getPosBadge($player['position']); ?>
                                </div>
                            </div>
                        </div>

                        <!-- MMR (Mobile: Col-span-3, Desktop: Col-span-1) -->
                        <div class="col-span-3 md:col-span-1 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <span class="text-white font-black font-mono text-lg tracking-tight"><?php echo number_format($player['mmr'], 0, ',', '.'); ?></span>
                                <div class="transform scale-75 origin-center opacity-70 group-hover:opacity-100 transition-opacity">
                                    <?php echo Rank::badge($player['mmr']); ?>
                                </div>
                            </div>
                        </div>

                        <!-- Winrate (Hidden on Mobile) -->
                        <div class="hidden md:block col-span-1 text-center">
                            <div class="inline-flex flex-col items-center">
                                <span class="text-sm font-bold <?php echo $player['win_rate'] >= 50 ? 'text-emerald-400' : 'text-rose-400'; ?>">
                                    <?php echo $player['win_rate']; ?>%
                                </span>
                                <span class="text-[10px] text-slate-500 font-medium">
                                    <?php echo $player['wins']; ?>V - <?php echo $player['losses']; ?>D
                                </span>
                            </div>
                        </div>

                        <!-- Detailed Stats (Hidden on Mobile) -->
                        <div class="hidden md:grid col-span-6 grid-cols-6 gap-2 text-center text-sm font-mono text-slate-400">
                            <div class="flex items-center justify-center gap-1" title="Gols">
                                <span class="text-white"><?php echo $player['total_goals']; ?></span>
                            </div>
                            <div class="flex items-center justify-center gap-1" title="Assistências">
                                <span class="text-white"><?php echo $player['total_assists']; ?></span>
                            </div>
                            <div class="flex items-center justify-center gap-1" title="Passes">
                                <span class="text-slate-400"><?php echo $player['total_passes']; ?></span>
                            </div>
                            <div class="flex items-center justify-center gap-1" title="Interceptações">
                                <span class="text-slate-400"><?php echo $player['total_interceptions']; ?></span>
                            </div>
                            <div class="flex items-center justify-center gap-1" title="Defesas">
                                <span class="text-slate-400"><?php echo $player['total_saves']; ?></span>
                            </div>
                            <div class="flex items-center justify-center gap-1" title="MVPs">
                                <?php if ($player['total_mvps'] > 0): ?>
                                    <span class="text-yellow-500 font-bold"><?php echo $player['total_mvps']; ?></span>
                                <?php else: ?>
                                    <span class="text-zinc-700">-</span>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- STICKY MY POSITION BAR -->
    <?php if ($myRankData): ?>
        <div class="fixed bottom-6 left-1/2 transform -translate-x-1/2 w-[95%] max-w-4xl z-50 animate-slide-up">
            <div class="bg-zinc-900/90 backdrop-blur-md border border-indigo-500/30 rounded-2xl p-4 shadow-2xl shadow-indigo-500/20 flex items-center justify-between gap-4 ring-1 ring-indigo-500/50">
                
                <div class="flex items-center gap-4">
                    <div class="bg-indigo-600 text-white px-3 py-1 rounded-lg font-black font-mono text-sm shadow-lg">
                        #<?php echo $myRankPosition; ?>
                    </div>
                    <div class="flex items-center gap-3">
                        <?php if (!empty($myRankData['avatar'])): ?>
                            <img src="<?php echo htmlspecialchars($myRankData['avatar']); ?>" class="w-10 h-10 rounded-full border border-white/10 hidden sm:block">
                        <?php endif; ?>
                        <div>
                            <p class="text-white font-bold text-sm">Sua Posição</p>
                            <p class="text-indigo-400 text-xs font-medium"><?php echo number_format($myRankData['mmr'], 0, ',', '.'); ?> MMR</p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-6 text-sm">
                    <div class="hidden sm:block text-center">
                        <p class="text-slate-400 text-[10px] uppercase font-bold">Winrate</p>
                        <p class="text-white font-bold"><?php echo $myRankData['win_rate']; ?>%</p>
                    </div>
                    <div class="hidden sm:block text-center">
                        <p class="text-slate-400 text-[10px] uppercase font-bold">MVPs</p>
                        <p class="text-yellow-500 font-bold"><?php echo $myRankData['total_mvps']; ?></p>
                    </div>
                    <a href="profile.php" class="px-4 py-2 bg-white/5 hover:bg-white/10 text-white rounded-lg text-xs font-bold transition-all border border-white/10">
                        Ver Perfil
                    </a>
                </div>

            </div>
        </div>
    <?php endif; ?>

</div>

<style>
    @keyframes slide-up {
        from { transform: translate(-50%, 100%); opacity: 0; }
        to { transform: translate(-50%, 0); opacity: 1; }
    }
    .animate-slide-up {
        animation: slide-up 0.5s ease-out forwards;
    }
    .animate-bounce-slow {
        animation: bounce 3s infinite;
    }
</style>

<?php include '../includes/footer.php'; ?>