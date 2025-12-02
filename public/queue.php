<?php
require_once '../config/autoload.php';
Auth::check();

$userId = $_SESSION['user_id'];

// Permissao Leagues
$stmt = $pdo->prepare("SELECT can_league_queue FROM users WHERE id = ?");
$stmt->execute([$userId]);
$canLeagueQueue = (bool) ($stmt->fetchColumn());

include '../includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <!-- Page Header -->
    <div class="text-center mb-12">
        <h1 class="text-4xl md:text-5xl font-display font-bold text-white mb-4">
            Fila de <span class="text-primary-500">Partidas</span>
        </h1>
        <p class="text-slate-400 text-lg max-w-2xl mx-auto">
            Entre na fila e aguarde outros jogadores para formar uma partida 5x5.
        </p>
    </div>

    <!-- Stats Card -->
    <div class="bg-surface-100/50 backdrop-blur-sm border border-white/5 rounded-2xl p-6 md:p-8 mb-8 shadow-xl">
        <div class="flex flex-col md:flex-row items-center justify-between gap-6 mb-8">
            <div class="flex items-center gap-3 bg-surface-50 px-4 py-2 rounded-xl border border-white/5">
                <span class="text-xs text-slate-400 uppercase tracking-wider">Fila selecionada</span>
                <span id="queue-type-label" class="text-sm font-bold text-white px-3 py-1 rounded-lg bg-primary-500/10 border border-primary-500/30">
                    Escolha a fila
                </span>
                <button onclick="changeQueueType()" class="text-xs font-semibold text-primary-400 hover:text-white bg-primary-500/10 hover:bg-primary-500/20 border border-primary-500/30 px-3 py-1 rounded-lg transition">
                    Trocar fila
                </button>
            </div>
            <!-- Total Count -->
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-primary-500/10 flex items-center justify-center border border-primary-500/20">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
                <div>
                    <p class="text-slate-400 font-medium">Na Fila</p>
                    <div class="flex items-baseline gap-1">
                        <span id="queue-count" class="text-3xl font-bold text-white">0</span>
                        <span class="text-slate-500 font-medium">/ 10</span>
                    </div>
                </div>
            </div>

            <!-- Role Stats -->
            <div class="flex items-center gap-4 md:gap-8">
                <!-- Goleiros -->
                <div class="flex items-center gap-3 bg-surface-50 px-4 py-3 rounded-xl border border-white/5">
                    <div class="w-10 h-10 rounded-lg bg-yellow-500/10 flex items-center justify-center border border-yellow-500/20">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-yellow-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 font-medium uppercase tracking-wider">Goleiros</p>
                        <div class="flex items-center gap-2">
                            <span id="gk-count" class="text-xl font-bold text-white">0</span>
                            <span class="text-slate-600 text-sm">/ 2</span>
                            <span id="gk-needed" class="text-[10px] font-bold bg-yellow-500/20 text-yellow-500 px-2 py-0.5 rounded-full border border-yellow-500/20 hidden">Precisa +2</span>
                        </div>
                    </div>
                </div>

                <!-- Linha -->
                <div class="flex items-center gap-3 bg-surface-50 px-4 py-3 rounded-xl border border-white/5">
                    <div class="w-10 h-10 rounded-lg bg-primary-500/10 flex items-center justify-center border border-primary-500/20">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 font-medium uppercase tracking-wider">Linha</p>
                        <div class="flex items-center gap-2">
                            <span id="line-count" class="text-xl font-bold text-white">0</span>
                            <span class="text-slate-600 text-sm">/ 8</span>
                            <span id="line-needed" class="text-[10px] font-bold bg-primary-500/20 text-primary-500 px-2 py-0.5 rounded-full border border-primary-500/20 hidden">Precisa +8</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Progress Bar -->
        <div class="relative pt-1">
            <div class="flex mb-2 items-center justify-between">
                <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                    Progresso para pr&oacute;xima partida
                </div>
                <div class="text-right">
                    <span id="progress-text" class="text-xs font-bold inline-block text-primary-500">
                        0%
                    </span>
                </div>
            </div>
            <div class="overflow-hidden h-2 mb-4 text-xs flex rounded-full bg-surface-50 border border-white/5">
                <div id="progress-bar" style="width:0%" class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-primary-600 transition-all duration-500 ease-out"></div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Left Column: Join Actions -->
        <div class="lg:col-span-5">
            <div class="bg-surface-100/50 backdrop-blur-sm border border-white/5 rounded-2xl p-6 h-full shadow-xl">
                <h3 class="text-xl font-bold text-white mb-2">Escolha sua posi&ccedil;&atilde;o</h3>
                <p class="text-slate-400 text-sm mb-6">Selecione a posi&ccedil;&atilde;o que voc&ecirc; deseja jogar na pr&oacute;xima partida.</p>

                <div id="queue-controls" class="space-y-4">
                    <!-- Loading State -->
                    <div class="animate-pulse space-y-4">
                        <div class="h-24 bg-surface-50 rounded-xl"></div>
                        <div class="h-24 bg-surface-50 rounded-xl"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Player List -->
        <div class="lg:col-span-7">
            <div class="bg-surface-100/50 backdrop-blur-sm border border-white/5 rounded-2xl p-6 h-full shadow-xl flex flex-col">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold text-white">Jogadores na Fila</h3>
                    <button onclick="updateQueue()" class="text-slate-400 hover:text-white transition-colors p-2 rounded-lg hover:bg-white/5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </button>
                </div>

                <div class="flex-grow relative min-h-[300px]">
                    <div id="empty-state" class="absolute inset-0 flex flex-col items-center justify-center text-center hidden">
                        <div class="w-20 h-20 rounded-2xl bg-surface-50 flex items-center justify-center mb-4 border border-white/5">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                        <h4 class="text-lg font-medium text-slate-300">Nenhum jogador na fila ainda.</h4>
                        <p class="text-slate-500 text-sm mt-1">Seja o primeiro a entrar!</p>
                    </div>

                    <ul id="player-list" class="space-y-3"></ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Selecao de Tipo de Fila -->
<div id="queue-type-modal" class="fixed inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center z-50">
    <div class="bg-zinc-900 rounded-2xl border border-white/10 w-full max-w-2xl mx-4 shadow-2xl">
        <div class="flex items-center justify-between px-6 py-4 border-b border-white/10">
            <div>
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Escolha o tipo de fila</p>
                <h3 class="text-xl font-bold text-white">Como voce quer jogar?</h3>
            </div>
            <div class="text-slate-500 text-xs">Selecione para continuar</div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-6">
            <button onclick="chooseQueueType('RANQUEADA')" class="group relative overflow-hidden rounded-xl border border-white/10 bg-gradient-to-br from-primary-500/10 to-primary-500/0 hover:border-primary-400/60 transition-all p-5 text-left">
                <div class="absolute inset-0 bg-gradient-to-br from-primary-500/0 via-primary-500/5 to-primary-500/0 opacity-0 group-hover:opacity-100 transition-all"></div>
                <div class="flex items-center justify-between relative">
                    <div>
                        <p class="text-xs uppercase tracking-[0.2em] text-primary-400">Fila Ranqueada</p>
                        <p class="text-white text-lg font-bold mt-1">Jogue normalmente</p>
                        <p class="text-slate-400 text-sm mt-2">Aberta para todos os jogadores.</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-primary-500/20 border border-primary-500/30 flex items-center justify-center text-primary-300 font-black">
                        R
                    </div>
                </div>
            </button>

            <button id="queue-card-league" onclick="chooseQueueType('LEAGUE')" class="group relative overflow-hidden rounded-xl border border-white/10 bg-zinc-900 hover:border-green-400/50 transition-all p-5 text-left">
                <div class="absolute inset-0 bg-gradient-to-br from-green-500/0 via-green-500/5 to-green-500/0 opacity-0 group-hover:opacity-100 transition-all"></div>
                <div class="flex items-center justify-between relative">
                    <div>
                        <p class="text-xs uppercase tracking-[0.2em] text-green-400">Fila Leagues</p>
                        <p class="text-white text-lg font-bold mt-1 flex items-center gap-2">
                            Competitiva
                            <span id="league-locked-badge" class="text-xs font-semibold px-2 py-0.5 rounded-lg bg-zinc-800 border border-zinc-700 text-zinc-300 hidden">
                                Bloqueada
                            </span>
                        </p>
                        <p class="text-slate-400 text-sm mt-2">Disponivel apenas para quem tem permissao.</p>
                        <p id="league-permission-hint" class="text-xs text-yellow-400 mt-2 hidden">Voce ainda nao tem permissao para Leagues.</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-green-500/20 border border-green-500/30 flex items-center justify-center text-green-300 font-black">
                        L
                    </div>
                </div>
            </button>
        </div>
        <div class="px-6 py-4 border-t border-white/10 text-sm text-slate-400">
            A escolha vale apenas para a proxima entrada na fila.
        </div>
    </div>
</div>

<!-- Modal: Fila Cheia -->
<div id="queue-full-modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center z-50 hidden">
    <div class="bg-zinc-900 rounded-2xl border border-white/10 w-full max-w-md mx-4 shadow-2xl p-6 text-center">
        <div class="w-16 h-16 rounded-full bg-red-500/10 flex items-center justify-center mx-auto mb-4 border border-red-500/20">
            <svg class="w-8 h-8 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>
        <h3 class="text-xl font-bold text-white mb-2">Fila Cheia!</h3>
        <p id="queue-full-message" class="text-slate-400 mb-6">A fila para esta posição já atingiu o limite.</p>
        <button onclick="closeQueueFullModal()" class="w-full py-3 rounded-xl bg-white text-black font-bold hover:bg-slate-200 transition-colors">
            Entendi
        </button>
    </div>
</div>

<!-- Toast -->
<div id="toast" class="fixed top-4 right-4 z-50 hidden">
    <div id="toast-content" class="px-4 py-3 rounded-lg border text-sm font-semibold shadow-xl"></div>
</div>

<script>
    const userId = <?php echo $userId; ?>;
    const userCanLeague = <?php echo $canLeagueQueue ? 'true' : 'false'; ?>;
    let selectedQueueType = null;
    let pendingRole = null;
    let canLeagueQueue = userCanLeague;
    let queueInterval = null;
    let matchNotified = false;
    const matchFoundAudio = new Audio('data:audio/wav;base64,UklGRpQAAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQAAAAA=');

    function updateQueue() {
        if (!selectedQueueType) return;
        fetch(`ajax.php?action=get_queue&queue_type=${selectedQueueType}`)
            .then(response => response.json())
            .then(data => {
                const total = data.total || 0;
                const gk = data.goleiros || 0;
                const line = data.linha || 0;

                document.getElementById('queue-count').innerText = total;
                document.getElementById('gk-count').innerText = gk;
                document.getElementById('line-count').innerText = line;

                const gkNeeded = 2 - gk;
                const lineNeeded = 8 - line;

                const gkBadge = document.getElementById('gk-needed');
                if (gkNeeded > 0) {
                    gkBadge.innerText = `Precisa +${gkNeeded}`;
                    gkBadge.classList.remove('hidden');
                } else {
                    gkBadge.classList.add('hidden');
                }

                const lineBadge = document.getElementById('line-needed');
                if (lineNeeded > 0) {
                    lineBadge.innerText = `Precisa +${lineNeeded}`;
                    lineBadge.classList.remove('hidden');
                } else {
                    lineBadge.classList.add('hidden');
                }

                const progress = Math.min(100, Math.round((total / 10) * 100));
                document.getElementById('progress-text').innerText = `${progress}%`;
                document.getElementById('progress-bar').style.width = `${progress}%`;

                const playerList = document.getElementById('player-list');
                const emptyState = document.getElementById('empty-state');

                if (!data.players || data.players.length === 0) {
                    playerList.innerHTML = '';
                    emptyState.classList.remove('hidden');
                } else {
                    emptyState.classList.add('hidden');
                    playerList.innerHTML = '';
                    data.players.forEach(p => {
                        const isGk = p.role === 'GOLEIRO';
                        const roleColor = isGk ? 'text-yellow-400 border-yellow-400/20 bg-yellow-400/5' : 'text-primary-400 border-primary-400/20 bg-primary-400/5';
                        const roleIcon = isGk
                            ? '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>'
                            : '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>';
                        const posBadge = p.position ? `<span class="text-[10px] font-bold px-2 py-0.5 rounded bg-white/5 border border-white/10 text-slate-300">${p.position}</span>` : '';

                        playerList.innerHTML += `
                            <li class="flex items-center justify-between bg-surface-50 border border-white/5 rounded-xl p-3 hover:border-primary-500/30 transition-all group">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-surface-200 flex items-center justify-center text-sm font-bold text-white/80 border border-white/5">
                                        ${p.nickname.substring(0, 2).toUpperCase()}
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <p class="text-sm font-semibold text-white group-hover:text-primary-400 transition-colors">${p.nickname}</p>
                                            ${posBadge}
                                        </div>
                                        <p class="text-xs text-slate-500">Entrou as ${p.created_at.split(' ')[1]}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold border ${roleColor}">
                                        ${roleIcon}
                                        ${isGk ? 'Goleiro' : 'Linha'}
                                    </span>
                                </div>
                            </li>
                        `;
                    });
                }

                const controls = document.getElementById('queue-controls');
                const myEntry = data.players.find(p => p.user_id == userId);
                document.getElementById('queue-type-label').innerText = (selectedQueueType === 'LEAGUE' ? 'Fila Leagues' : 'Fila Ranqueada');
                refreshModalState();

                if (data.draft_pending && data.draft_id) {
                    window.location.href = 'draft.php?id=' + data.draft_id;
                    return;
                }

                if (data.match_ready) {
                    triggerMatchFound();
                    window.location.href = 'match.php?id=' + data.match_id;
                    return;
                }

                if (myEntry) {
                    controls.innerHTML = `
                        <div class="p-4 rounded-xl bg-green-500/10 border border-green-500/20 mb-4">
                            <div class="flex items-center gap-3 text-green-400 mb-1">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span class="font-bold">Voce esta na fila!</span>
                            </div>
                            <p class="text-sm text-green-500/80 pl-8">Aguardando outros jogadores...</p>
                        </div>
                        <button onclick="leaveQueue()" class="w-full py-4 rounded-xl bg-red-500/10 hover:bg-red-500/20 text-red-500 font-bold border border-red-500/20 transition-all flex items-center justify-center gap-2 group">
                            <svg class="w-5 h-5 group-hover:scale-110 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            Sair da Fila
                        </button>
                    `;
                } else {
                    controls.innerHTML = `
                        <div class="grid grid-cols-2 gap-4">
                            <button onclick="handleRoleClick('GOLEIRO')" class="relative group overflow-hidden p-4 rounded-xl bg-surface-50 border border-white/10 hover:border-yellow-500/50 transition-all text-left">
                                <div class="absolute inset-0 bg-gradient-to-br from-yellow-500/0 to-yellow-500/0 group-hover:to-yellow-500/10 transition-all duration-500"></div>
                                <div class="w-10 h-10 rounded-lg bg-yellow-500/10 flex items-center justify-center border border-yellow-500/20 mb-3 group-hover:scale-110 transition-transform duration-300">
                                    <svg class="w-6 h-6 text-yellow-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                </div>
                                <h4 class="font-bold text-white mb-1">Goleiro</h4>
                                <p class="text-xs text-slate-500">Defenda o gol e lidere a defesa.</p>
                            </button>

                            <button onclick="handleRoleClick('LINHA')" class="relative group overflow-hidden p-4 rounded-xl bg-surface-50 border border-white/10 hover:border-primary-500/50 transition-all text-left">
                                <div class="absolute inset-0 bg-gradient-to-br from-primary-500/0 to-primary-500/0 group-hover:to-primary-500/10 transition-all duration-500"></div>
                                <div class="w-10 h-10 rounded-lg bg-primary-500/10 flex items-center justify-center border border-primary-500/20 mb-3 group-hover:scale-110 transition-transform duration-300">
                                    <svg class="w-6 h-6 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                </div>
                                <h4 class="font-bold text-white mb-1">Linha</h4>
                                <p class="text-xs text-slate-500">Ataque, defenda e faca gols.</p>
                            </button>
                        </div>
                    `;
                }
            });
    }

    function handleRoleClick(role) {
        if (!selectedQueueType) {
            pendingRole = role;
            refreshModalState();
            document.getElementById('queue-type-modal').classList.remove('hidden');
            return;
        }
        joinQueue(role);
    }

    function openQueueTypeModal(role) {
        pendingRole = role || null;
        refreshModalState();
        document.getElementById('queue-type-modal').classList.remove('hidden');
    }

    function changeQueueType() {
        // Reseta seleção atual e força nova escolha
        selectedQueueType = null;
        pendingRole = null;
        document.getElementById('queue-type-label').innerText = 'Escolha a fila';
        if (queueInterval) {
            clearInterval(queueInterval);
            queueInterval = null;
        }
        openQueueTypeModal();
    }

    function closeQueueTypeModal() {
        document.getElementById('queue-type-modal').classList.add('hidden');
        pendingRole = null;
    }

    function refreshModalState() {
        const leagueCard = document.getElementById('queue-card-league');
        const locked = document.getElementById('league-locked-badge');
        const hint = document.getElementById('league-permission-hint');
        if (!leagueCard) return;
        if (canLeagueQueue) {
            leagueCard.disabled = false;
            locked.classList.add('hidden');
            hint.classList.add('hidden');
        } else {
            leagueCard.disabled = true;
            locked.classList.remove('hidden');
            hint.classList.remove('hidden');
        }
    }

    function chooseQueueType(type) {
        if (type === 'LEAGUE' && !canLeagueQueue) {
            showToast('Voce ainda nao tem permissao para a fila Leagues.', 'error');
            return;
        }
        selectedQueueType = type;
        document.getElementById('queue-type-label').innerText = (selectedQueueType === 'LEAGUE' ? 'Fila Leagues' : 'Fila Ranqueada');
        closeQueueTypeModal();
        if (pendingRole) {
            joinQueue(pendingRole);
        }
        if (!queueInterval) {
            queueInterval = setInterval(updateQueue, 3000);
        }
        updateQueue();
    }

    function joinQueue(role) {
        if (!selectedQueueType) {
            showToast('Escolha o tipo de fila primeiro.', 'error');
            openQueueTypeModal(role);
            return;
        }

        fetch('ajax.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=join_queue&role=${role}&queue_type=${selectedQueueType}`
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                if (data.error && data.error.toLowerCase().includes('cheia')) {
                    showQueueFullModal(data.error);
                } else {
                    showToast(data.error || 'Nao foi possivel entrar na fila.', 'error');
                }
            } else {
                showToast('Voce entrou na fila!', 'success');
            }
            updateQueue();
        })
        .catch(() => showToast('Erro ao entrar na fila.', 'error'));
    }

    function leaveQueue() {
        fetch('ajax.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=leave_queue&queue_type=${selectedQueueType || ''}`
        }).then(() => {
            showToast('Voce saiu da fila.', 'success');
            updateQueue();
        });
    }

    function showQueueFullModal(message) {
        document.getElementById('queue-full-message').innerText = message;
        document.getElementById('queue-full-modal').classList.remove('hidden');
    }

    function closeQueueFullModal() {
        document.getElementById('queue-full-modal').classList.add('hidden');
    }

    function showToast(message, type = 'info') {
        const toast = document.getElementById('toast');
        const content = document.getElementById('toast-content');
        const colors = {
            success: 'bg-green-500/10 border-green-500/30 text-green-200',
            error: 'bg-red-500/10 border-red-500/30 text-red-200',
            info: 'bg-slate-500/10 border-slate-500/30 text-slate-100'
        };
        content.className = `px-4 py-3 rounded-lg border text-sm font-semibold shadow-xl ${colors[type] || colors.info}`;
        content.textContent = message;
        toast.classList.remove('hidden');
        setTimeout(() => toast.classList.add('hidden'), 3000);
    }

    // Audio Context for generating sounds
    const audioCtx = new (window.AudioContext || window.webkitAudioContext)();

    function playSound(type) {
        if (audioCtx.state === 'suspended') {
            audioCtx.resume();
        }

        const oscillator = audioCtx.createOscillator();
        const gainNode = audioCtx.createGain();

        oscillator.connect(gainNode);
        gainNode.connect(audioCtx.destination);

        const now = audioCtx.currentTime;

        if (type === 'match_found') {
            // Success chord (C major arpeggio)
            const notes = [523.25, 659.25, 783.99, 1046.50]; // C5, E5, G5, C6
            notes.forEach((freq, i) => {
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                
                osc.type = 'sine';
                osc.frequency.value = freq;
                
                gain.gain.setValueAtTime(0, now + i * 0.1);
                gain.gain.linearRampToValueAtTime(0.3, now + i * 0.1 + 0.05);
                gain.gain.exponentialRampToValueAtTime(0.01, now + i * 0.1 + 0.5);
                
                osc.start(now + i * 0.1);
                osc.stop(now + i * 0.1 + 0.5);
            });
        }
    }

    function triggerMatchFound() {
        if (matchNotified) return;
        matchNotified = true;
        
        playSound('match_found');

        if (window.Notification && Notification.permission === 'granted') {
            new Notification('Partida encontrada!', {
                body: 'Sua partida está pronta. Indo para a sala...',
                icon: '/images/icons/match.png'
            });
        }
    }

    // Inicial: forcar escolha do tipo de fila
    document.addEventListener('DOMContentLoaded', () => {
        refreshModalState();
        // Exibe modal inicial para forcar escolha de fila
        document.getElementById('queue-type-modal').classList.remove('hidden');
        if (window.Notification && Notification.permission === 'default') {
            Notification.requestPermission();
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
