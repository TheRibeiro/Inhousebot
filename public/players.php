<?php
// Garante UTF-8
header('Content-Type: text/html; charset=utf-8');

require_once '../config/autoload.php';
require_once '../classes/Rank.php';
Auth::check();

// Filtros
$search = $_GET['search'] ?? '';
$search = trim($search);

$matchService = new MatchService($pdo);

// Busca jogadores (Ordenado por MMR)
$jogadores = $matchService->getDetailedRanking($search, 'mmr');

// Estatísticas Gerais
$totalJogadores = count($jogadores);
$totalGols = array_sum(array_column($jogadores, 'total_goals'));
$totalPartidas = array_sum(array_column($jogadores, 'matches'));

// Badge de Posição (Estilo Minimalista)
function getPosBadge($pos) {
    if (!$pos) return '<span class="inline-block px-2 py-1 rounded text-[10px] font-bold uppercase bg-zinc-800 text-zinc-500 border border-zinc-700">FLEX</span>';
    
    $colors = [
        'Goleiro' => 'text-yellow-500 bg-yellow-500/10 border-yellow-500/20',
        'Zagueiro' => 'text-blue-400 bg-blue-400/10 border-blue-400/20',
        'Ala Def'  => 'text-cyan-400 bg-cyan-400/10 border-cyan-400/20',
        'Ala Of'   => 'text-purple-400 bg-purple-400/10 border-purple-400/20',
        'Atacante' => 'text-red-400 bg-red-400/10 border-red-400/20',
    ];
    $cls = $colors[$pos] ?? 'text-zinc-400 bg-zinc-800 border-zinc-700';
    return "<span class='inline-block px-2 py-1 rounded text-[10px] font-bold uppercase border $cls'>$pos</span>";
}

include '../includes/header.php';
?>

<!-- Swiper CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

<style>
    /* RESET & THEME */
    body {
        background-color: #050505 !important;
        color: #e4e4e7;
    }

    /* CARD PRINCIPAL (STATS) */
    .stats-container {
        background-color: #0a0a0a;
        border: 1px solid #27272a;
        border-radius: 16px;
        padding: 2rem;
    }

    /* PLAYER CARD (Design Referência) */
    .player-card {
        background-color: #0a0a0a;
        border: 1px solid #27272a;
        border-radius: 20px;
        overflow: hidden;
        position: relative;
        transition: all 0.3s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .player-card:hover {
        border-color: #3f3f46;
        transform: translateY(-5px);
        box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.5);
    }

    /* RANK # TAG */
    .rank-number {
        position: absolute;
        top: 15px;
        right: 15px;
        background: #18181b;
        color: #71717a;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 8px;
        border: 1px solid #27272a;
    }

    /* AVATAR AREA */
    .card-content {
        padding: 40px 20px 20px;
        text-align: center;
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .avatar-wrapper {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        padding: 4px;
        background: #18181b;
        border: 1px solid #27272a;
        margin-bottom: 15px;
        transition: border-color 0.3s;
    }

    .player-card:hover .avatar-wrapper {
        border-color: #52525b;
    }

    .avatar-img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
        background-color: #27272a;
    }

    /* STATS FOOTER */
    .card-footer {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        background: #0f0f11;
        border-top: 1px solid #27272a;
        padding: 15px 0;
    }

    .stat-col {
        text-align: center;
        border-right: 1px solid #27272a;
    }
    .stat-col:last-child {
        border-right: none;
    }

    .stat-label {
        font-size: 0.65rem;
        text-transform: uppercase;
        color: #52525b; /* Zinc-600 */
        font-weight: 800;
        letter-spacing: 0.5px;
        margin-bottom: 2px;
    }

    .stat-value {
        font-size: 1.1rem;
        font-weight: 800;
        color: #f4f4f5;
        font-family: 'Outfit', sans-serif;
    }

    /* SEARCH INPUT */
    .search-input {
        background-color: #0f0f11;
        border: 1px solid #27272a;
        color: white;
        transition: border-color 0.2s;
    }
    .search-input:focus {
        border-color: #52525b;
        outline: none;
    }

    /* SWIPER FIXES */
    .swiper {
        padding-bottom: 50px !important;
        padding-top: 10px;
    }
    .swiper-pagination-bullet {
        background: #52525b;
        opacity: 0.5;
    }
    .swiper-pagination-bullet-active {
        background: #3b82f6;
        opacity: 1;
    }
</style>

<div class="max-w-7xl mx-auto px-4 py-12">
    
    <!-- Header -->
    <div class="text-center mb-12">
        <h1 class="text-4xl md:text-5xl font-display font-bold text-white mb-2">
            Jogadores <span class="text-primary-500">Cadastrados</span>
        </h1>
        <p class="text-zinc-500">Explore o ranking, estatísticas e perfis da comunidade.</p>
    </div>

    <!-- Stats Bar -->
    <div class="stats-container mb-12">
        <div class="flex flex-col md:flex-row justify-around items-center gap-8 text-center">
            <div>
                <span class="block text-4xl font-display font-bold text-white mb-1"><?php echo $totalJogadores; ?></span>
                <span class="text-xs font-bold text-zinc-600 uppercase tracking-widest">Jogadores</span>
            </div>
            <div class="hidden md:block w-px h-12 bg-zinc-800"></div>
            <div>
                <span class="block text-4xl font-display font-bold text-primary-500 mb-1"><?php echo $totalPartidas; ?></span>
                <span class="text-xs font-bold text-zinc-600 uppercase tracking-widest">Partidas</span>
            </div>
            <div class="hidden md:block w-px h-12 bg-zinc-800"></div>
            <div>
                <span class="block text-4xl font-display font-bold text-green-500 mb-1"><?php echo $totalGols; ?></span>
                <span class="text-xs font-bold text-zinc-600 uppercase tracking-widest">Gols</span>
            </div>
        </div>
    </div>

    <!-- Busca -->
    <div class="max-w-xl mx-auto mb-16 relative">
        <form method="GET">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-zinc-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search ?? ''); ?>" 
                   placeholder="Buscar jogador por nome..." 
                   class="search-input w-full pl-12 pr-4 py-4 rounded-xl text-lg font-medium placeholder-zinc-700">
        </form>
    </div>

    <!-- Carrossel de Cards -->
    <?php if (empty($jogadores)): ?>
        <div class="stats-container text-center py-20 border-dashed border-zinc-800">
            <h3 class="text-xl font-bold text-zinc-400">Nenhum jogador encontrado</h3>
            <p class="text-zinc-600 mt-2">Tente buscar por outro nome.</p>
        </div>
    <?php else: ?>
        
        <div class="swiper mySwiper">
            <div class="swiper-wrapper">
                <?php foreach ($jogadores as $index => $player): ?>
                    <div class="swiper-slide">
                        <a href="profile.php?id=<?php echo $player['id']; ?>" class="block h-full">
                            <div class="player-card">
                                <!-- Rank # -->
                                <div class="rank-number">#<?php echo $index + 1; ?></div>

                                <div class="card-content">
                                    <!-- Avatar -->
                                    <div class="avatar-wrapper">
                                        <?php if (!empty($player['avatar'])): ?>
                                            <img src="<?php echo htmlspecialchars($player['avatar']); ?>" class="avatar-img">
                                        <?php else: ?>
                                            <div class="w-full h-full rounded-full bg-zinc-900 flex items-center justify-center text-3xl font-bold text-zinc-700">
                                                <?php echo strtoupper(substr($player['nickname'], 0, 1)); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Nome -->
                                    <h3 class="text-xl font-display font-bold text-white mb-3">
                                        <?php echo htmlspecialchars($player['nickname']); ?>
                                    </h3>

                                    <!-- Tags (Posição + Elo) -->
                                    <div class="flex flex-col gap-2 items-center w-full">
                                        <!-- Posição -->
                                        <?php echo getPosBadge($player['position']); ?>
                                        
                                        <!-- Elo (Usando a classe Rank para gerar a badge pequena) -->
                                        <div class="scale-90 opacity-90">
                                            <?php echo Rank::badge($player['mmr']); ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Footer Stats -->
                                <div class="card-footer">
                                    <div class="stat-col">
                                        <div class="stat-label">JOGOS</div>
                                        <div class="stat-value"><?php echo $player['matches']; ?></div>
                                    </div>
                                    <div class="stat-col">
                                        <div class="stat-label">GOLS</div>
                                        <div class="stat-value"><?php echo $player['total_goals']; ?></div>
                                    </div>
                                    <div class="stat-col">
                                        <div class="stat-label">WINRATE</div>
                                        <div class="stat-value text-primary-500"><?php echo $player['win_rate']; ?>%</div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="swiper-pagination"></div>
        </div>

    <?php endif; ?>
</div>

<!-- Swiper JS -->
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var swiper = new Swiper(".mySwiper", {
            slidesPerView: 1,
            spaceBetween: 20,
            grabCursor: true,
            pagination: {
                el: ".swiper-pagination",
                clickable: true,
                dynamicBullets: true,
            },
            breakpoints: {
                640: {
                    slidesPerView: 2,
                    spaceBetween: 20,
                },
                1024: {
                    slidesPerView: 3,
                    spaceBetween: 24,
                },
                1280: {
                    slidesPerView: 4,
                    spaceBetween: 24,
                }
            }
        });
    });
</script>

<?php include '../includes/footer.php'; ?>