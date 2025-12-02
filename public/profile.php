<?php
// Garante UTF-8
header('Content-Type: text/html; charset=utf-8');

require_once '../config/autoload.php';
require_once '../classes/Rank.php'; 
Auth::check();

$matchService = new MatchService($pdo);
$userModel = new User($pdo);

// ID do perfil que estamos vendo (pode ser o meu ou de outro)
$targetId = $_GET['id'] ?? $_SESSION['user_id'];
$myId = $_SESSION['user_id'];
$isMyProfile = ($targetId == $myId);

// LÓGICA DE ATUALIZAÇÃO (Avatar e Posição)
$msg = '';
if ($isMyProfile && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // OBS: edição de avatar/posição agora é feita em edit_profile.php
    $msg = 'Use a página Editar Perfil para alterar avatar ou posição.';
}

// Busca dados do perfil
$userData = $matchService->getPlayerProfile($targetId);

if (!$userData) {
    echo "<div class='text-center p-10 text-white'>Jogador não encontrado.</div>";
    exit;
}

// Busca perfil completo (com redes sociais)
if (method_exists($userModel, 'getFullProfile')) {
    $fullProfile = $userModel->getFullProfile($targetId);
} else {
    // Busca manual
    $stmt = $pdo->prepare("
        SELECT id, nickname, email, avatar, position, bio,
               twitter_url, instagram_url, twitch_url, youtube_url, discord_tag,
               mmr, is_admin, created_at
        FROM users WHERE id = ?
    ");
    $stmt->execute([$targetId]);
    $fullProfile = $stmt->fetch(PDO::FETCH_ASSOC);
}

$history = $matchService->getUserHistory($targetId);

// Banner do perfil
$bannerPath = null;
$bannerDir = __DIR__ . '/uploads/banners/';
if (is_dir($bannerDir)) {
    $matches = glob($bannerDir . "banner_{$targetId}*");
    if (!empty($matches)) {
        $bannerPath = 'uploads/banners/' . basename($matches[0]);
    }
}

// Versus (se não for eu)
$versusData = null;
if (!$isMyProfile) {
    $versusData = $matchService->getVersusStats($myId, $targetId);
}

// Helper para Badge de Posição
function getPosBadge($pos) {
    if (!$pos) return '<span class="px-3 py-1 rounded-lg bg-zinc-800 text-zinc-400 text-xs font-bold border border-white/5 uppercase tracking-wider">FLEX</span>';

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
    return "<span class='px-3 py-1 rounded-lg text-xs font-bold uppercase border tracking-wider $cls'>$pos</span>";
}

include '../includes/header.php';
?>

<div class="max-w-[1600px] mx-auto px-4 py-8">
    
    <!-- 1. HERO SECTION (Header) -->
    <div class="relative bg-zinc-900 border border-white/5 rounded-3xl overflow-hidden mb-8 shadow-2xl">
        <!-- Banner Background -->
        <div class="absolute inset-0 bg-zinc-950">
            <?php if ($bannerPath): ?>
                <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('<?php echo htmlspecialchars($bannerPath); ?>');"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-zinc-900 via-zinc-900/80 to-transparent"></div>
                <div class="absolute inset-0 bg-gradient-to-r from-zinc-900 via-zinc-900/60 to-transparent"></div>
            <?php else: ?>
                <div class="absolute inset-0 bg-gradient-to-br from-indigo-900/20 via-zinc-900 to-zinc-950"></div>
                                    <div class="text-zinc-600 group-hover:text-white transition-colors">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
