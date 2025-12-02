<?php
require_once '../config/autoload.php';
Auth::check();

$matchId = $_GET['id'] ?? null;
if (!$matchId) {
    header("Location: queue.php");
    exit;
}

$matchService = new MatchService($pdo);
$match = $matchService->getMatch($matchId);

if (!$match) {
    echo "Partida não encontrada.";
    exit;
}

$stmtStats = $pdo->prepare("SELECT COUNT(*) FROM player_stats WHERE match_id = ?");
$stmtStats->execute([$matchId]);
$hasStats = $stmtStats->fetchColumn() > 0;

include '../includes/header.php';
?>

<div class="max-w-[1600px] mx-auto px-4 py-8">
    <!-- Header da Partida -->
    <div class="relative bg-zinc-900/50 border border-white/5 rounded-3xl p-8 mb-8 overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-r from-blue-500/5 via-transparent to-red-500/5"></div>
        
        <div class="relative z-10 flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="flex items-center gap-6">
                <div class="w-16 h-16 rounded-2xl bg-zinc-800 flex items-center justify-center border border-white/5 shadow-lg">
                    <span class="text-2xl font-black text-white">#<?php echo $match['id']; ?></span>
                </div>
                <div>
                    <div class="flex items-center gap-3 mb-1">
                        <h1 class="text-3xl font-black text-white tracking-tight">PARTIDA RANQUEADA</h1>
                        <span class="px-3 py-1 rounded-lg bg-emerald-500/10 text-emerald-400 text-xs font-bold border border-emerald-500/20 uppercase tracking-wider">
                            <?php echo $match['status']; ?>
                        </span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-400 text-sm font-medium">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Iniciada em <?php echo date('H:i', strtotime($match['created_at'])); ?></span>
                    </div>
                </div>
            </div>

            <!-- Room Code -->
            <div class="flex items-center gap-4 bg-zinc-950/50 p-2 pr-4 rounded-xl border border-white/5">
                <div class="flex flex-col px-4 border-r border-white/5">
                    <span class="text-[10px] uppercase tracking-wider text-slate-500 font-bold">Código da Sala</span>
                    <div class="flex items-center gap-2">
                        <input type="text" id="room-code" 
                            value="<?php echo htmlspecialchars($match['room_code'] ?? 'INHOUSE-' . $match['id']); ?>"
                            class="bg-transparent text-lg font-mono font-bold text-yellow-400 w-40 focus:outline-none"
                            onblur="saveRoomCode()">
                        <button onclick="copyRoomCode()" class="text-slate-400 hover:text-white transition-colors">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Grid Principal -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
        
        <!-- Coluna Esquerda: Times e Ações (2/3) -->
        <div class="xl:col-span-2 space-y-8">
            
            <!-- Times -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Time A -->
                <div class="bg-zinc-900/80 border border-blue-500/20 rounded-3xl overflow-hidden shadow-lg shadow-blue-900/5">
                    <div class="p-6 bg-gradient-to-r from-blue-900/20 to-transparent border-b border-blue-500/10 flex justify-between items-center">
                        <h3 class="text-xl font-black text-blue-400 flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-blue-500 shadow-[0_0_10px_rgba(59,130,246,0.5)]"></span>
                            TIME A
                        </h3>
                        <button id="btn-call-a" onclick="openCall('A')" disabled 
                            class="text-xs font-bold px-3 py-1.5 rounded-lg bg-blue-500/10 text-blue-300 border border-blue-500/20 hover:bg-blue-500/20 disabled:opacity-50 disabled:cursor-not-allowed transition-all flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" />
                            </svg>
                            Voice
                        </button>
                    </div>
                    <div class="p-4 space-y-3">
                        <?php foreach ($match['players'] as $p): ?>
                            <?php if ($p['team'] === 'TIME_A'): ?>
                                <?php
                                $isGk = $p['role'] === 'GOLEIRO';
                                $roleColor = $isGk ? 'text-yellow-500 bg-yellow-500/10 border-yellow-500/20' : 'text-blue-400 bg-blue-500/10 border-blue-500/20';
                                ?>
                                <div class="flex items-center justify-between p-3 rounded-xl bg-zinc-950/50 border border-white/5 hover:border-blue-500/30 transition-all group">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 rounded-lg bg-zinc-800 flex items-center justify-center text-sm font-bold text-slate-300 border border-white/5 group-hover:scale-105 transition-transform">
                                            <?php echo strtoupper(substr($p['nickname'], 0, 2)); ?>
                                        </div>
                                        <div>
                                            <p class="text-white font-bold group-hover:text-blue-400 transition-colors"><?php echo htmlspecialchars($p['nickname']); ?></p>
                                            <p class="text-xs text-slate-500 font-medium"><?php echo $p['position'] ?? 'Flex'; ?></p>
                                        </div>
                                    </div>
                                    <span class="text-[10px] font-black px-2.5 py-1 rounded-md border uppercase tracking-wider <?php echo $roleColor; ?>">
                                        <?php echo $isGk ? 'GK' : ($p['position'] ? strtoupper($p['position']) : 'LINHA'); ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Time B -->
                <div class="bg-zinc-900/80 border border-red-500/20 rounded-3xl overflow-hidden shadow-lg shadow-red-900/5">
                    <div class="p-6 bg-gradient-to-r from-red-900/20 to-transparent border-b border-red-500/10 flex justify-between items-center">
                        <h3 class="text-xl font-black text-red-400 flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-red-500 shadow-[0_0_10px_rgba(239,68,68,0.5)]"></span>
                            TIME B
                        </h3>
                        <button id="btn-call-b" onclick="openCall('B')" disabled 
                            class="text-xs font-bold px-3 py-1.5 rounded-lg bg-red-500/10 text-red-300 border border-red-500/20 hover:bg-red-500/20 disabled:opacity-50 disabled:cursor-not-allowed transition-all flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" />
                            </svg>
                            Voice
                        </button>
                    </div>
                    <div class="p-4 space-y-3">
                        <?php foreach ($match['players'] as $p): ?>
                            <?php if ($p['team'] === 'TIME_B'): ?>
                                <?php
                                $isGk = $p['role'] === 'GOLEIRO';
                                $roleColor = $isGk ? 'text-yellow-500 bg-yellow-500/10 border-yellow-500/20' : 'text-red-400 bg-red-500/10 border-red-500/20';
                                ?>
                                <div class="flex items-center justify-between p-3 rounded-xl bg-zinc-950/50 border border-white/5 hover:border-red-500/30 transition-all group">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 rounded-lg bg-zinc-800 flex items-center justify-center text-sm font-bold text-slate-300 border border-white/5 group-hover:scale-105 transition-transform">
                                            <?php echo strtoupper(substr($p['nickname'], 0, 2)); ?>
                                        </div>
                                        <div>
                                            <p class="text-white font-bold group-hover:text-red-400 transition-colors"><?php echo htmlspecialchars($p['nickname']); ?></p>
                                            <p class="text-xs text-slate-500 font-medium"><?php echo $p['position'] ?? 'Flex'; ?></p>
                                        </div>
                                    </div>
                                    <span class="text-[10px] font-black px-2.5 py-1 rounded-md border uppercase tracking-wider <?php echo $roleColor; ?>">
                                        <?php echo $isGk ? 'GK' : ($p['position'] ? strtoupper($p['position']) : 'LINHA'); ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Votação -->
            <div id="voting-module" class="hidden bg-zinc-900 border border-white/5 rounded-3xl p-8 shadow-xl">
                <div class="text-center mb-8">
                    <h3 class="text-2xl font-black text-white mb-2">RESULTADO DA PARTIDA</h3>
                    <p class="text-slate-400 font-medium">Vote para confirmar quem venceu o jogo.</p>
                    <div class="mt-4 inline-flex items-center gap-2 px-4 py-1.5 bg-zinc-800 text-slate-300 rounded-full text-xs font-bold border border-white/5">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>6 votos necessários para confirmar</span>
                    </div>
                </div>

                <div class="grid md:grid-cols-3 gap-4">
                    <!-- Voto Time A -->
                    <button onclick="castVote('TIME_A')" id="vote-btn-TIME_A" 
                        class="group relative overflow-hidden bg-zinc-950 hover:bg-blue-900/20 border border-white/5 hover:border-blue-500/50 rounded-2xl p-6 transition-all duration-300 text-left">
                        <div class="relative z-10">
                            <span class="text-xs font-bold text-blue-500 uppercase tracking-wider mb-1 block">Vencedor</span>
                            <span class="text-xl font-black text-white group-hover:text-blue-400 transition-colors">TIME A</span>
                            <div class="w-full bg-zinc-800 rounded-full h-1.5 mt-4 overflow-hidden">
                                <div id="progress-TIME_A" class="bg-blue-500 h-full transition-all duration-500 shadow-[0_0_10px_rgba(59,130,246,0.5)]" style="width: 0%"></div>
                            </div>
                            <span id="count-TIME_A" class="text-[10px] text-slate-500 mt-2 block font-mono font-bold">0/6</span>
                        </div>
                    </button>

                    <!-- Voto Time B -->
                    <button onclick="castVote('TIME_B')" id="vote-btn-TIME_B" 
                        class="group relative overflow-hidden bg-zinc-950 hover:bg-red-900/20 border border-white/5 hover:border-red-500/50 rounded-2xl p-6 transition-all duration-300 text-left">
                        <div class="relative z-10">
                            <span class="text-xs font-bold text-red-500 uppercase tracking-wider mb-1 block">Vencedor</span>
                            <span class="text-xl font-black text-white group-hover:text-red-400 transition-colors">TIME B</span>
                            <div class="w-full bg-zinc-800 rounded-full h-1.5 mt-4 overflow-hidden">
                                <div id="progress-TIME_B" class="bg-red-500 h-full transition-all duration-500 shadow-[0_0_10px_rgba(239,68,68,0.5)]" style="width: 0%"></div>
                            </div>
                            <span id="count-TIME_B" class="text-[10px] text-slate-500 mt-2 block font-mono font-bold">0/6</span>
                        </div>
                    </button>

                    <!-- Cancelar -->
                    <button onclick="castVote('CANCEL')" id="vote-btn-CANCEL" 
                        class="group relative overflow-hidden bg-zinc-950 hover:bg-zinc-800 border border-white/5 hover:border-white/20 rounded-2xl p-6 transition-all duration-300 text-left">
                        <div class="relative z-10">
                            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1 block">Ação</span>
                            <span class="text-xl font-black text-slate-300 group-hover:text-white transition-colors">CANCELAR</span>
                            <div class="w-full bg-zinc-800 rounded-full h-1.5 mt-4 overflow-hidden">
                                <div id="progress-CANCEL" class="bg-slate-500 h-full transition-all duration-500" style="width: 0%"></div>
                            </div>
                            <span id="count-CANCEL" class="text-[10px] text-slate-500 mt-2 block font-mono font-bold">0/6</span>
                        </div>
                    </button>
                </div>
            </div>

            <!-- OCR / Upload -->
            <div class="bg-zinc-900/50 border border-white/5 rounded-3xl p-8 text-center">
                <h3 class="text-lg font-bold text-white mb-2">Estatísticas da Partida</h3>
                <p class="text-sm text-slate-400 mb-6 max-w-md mx-auto">Envie o print da tabela final para processarmos as estatísticas automaticamente.</p>
                
                <?php if ($hasStats): ?>
                    <button disabled class="bg-zinc-800 text-slate-500 cursor-not-allowed px-8 py-4 rounded-xl font-bold border border-white/5 flex items-center justify-center gap-3 mx-auto w-full max-w-sm">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Estatísticas Enviadas
                    </button>
                <?php else: ?>
                    <button id="ocr-btn" onclick="openOCRModal()" class="bg-emerald-600 hover:bg-emerald-500 text-white px-8 py-4 rounded-xl font-bold transition-all shadow-lg shadow-emerald-500/20 flex items-center justify-center gap-3 mx-auto w-full max-w-sm group">
                        <svg class="w-5 h-5 group-hover:scale-110 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        Enviar Print (OCR)
                    </button>
                <?php endif; ?>
            </div>

        </div>

        <!-- Coluna Direita: Chat (1/3) -->
        <div class="xl:col-span-1">
            <div class="bg-zinc-900 border border-white/5 rounded-3xl overflow-hidden flex flex-col h-[600px] sticky top-8 shadow-xl">
                <div class="p-4 border-b border-white/5 bg-zinc-950/30 flex justify-between items-center">
                    <h3 class="font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                        </svg>
                        Chat da Partida
                    </h3>
                    <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></div>
                </div>
                
                <div id="chat-messages" class="flex-1 overflow-y-auto p-4 space-y-4 scrollbar-thin scrollbar-thumb-zinc-700 scrollbar-track-transparent">
                    <div class="text-center text-slate-500 text-sm italic py-10">Carregando mensagens...</div>
                </div>

                <div class="p-4 bg-zinc-950/50 border-t border-white/5">
                    <form id="chat-form" onsubmit="sendChatMessage(event)" class="flex gap-2">
                        <input type="text" id="chat-input" 
                            class="flex-1 bg-zinc-800 border border-white/10 rounded-xl px-4 py-3 text-white text-sm focus:outline-none focus:border-primary-500/50 focus:ring-1 focus:ring-primary-500/50 transition-all placeholder-slate-500"
                            placeholder="Digite sua mensagem..." maxlength="500">
                        <button type="submit" class="bg-primary-600 hover:bg-primary-500 text-white p-3 rounded-xl transition-all shadow-lg shadow-primary-500/20">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>
    
    <!-- Footer / Admin -->
    <div class="mt-8 flex justify-center">
        <?php if (Auth::isAdmin()): ?>
            <div class="bg-zinc-900 border border-white/5 rounded-2xl p-4 flex gap-4 items-center">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Admin</span>
                <button onclick="adminFinishMatch('TIME_A')" class="text-xs font-bold text-blue-400 hover:text-blue-300 px-3 py-1.5 rounded-lg hover:bg-blue-500/10 transition-colors">Win A</button>
                <button onclick="adminFinishMatch('TIME_B')" class="text-xs font-bold text-red-400 hover:text-red-300 px-3 py-1.5 rounded-lg hover:bg-red-500/10 transition-colors">Win B</button>
                <div class="w-px h-4 bg-white/10"></div>
                <button onclick="adminCancelMatch()" class="text-xs font-bold text-slate-400 hover:text-white px-3 py-1.5 rounded-lg hover:bg-white/5 transition-colors">Cancelar</button>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="text-center mt-8">
        <a href="queue.php" class="text-slate-500 hover:text-white text-sm font-medium transition-colors">Voltar para a Fila</a>
    </div>

</div>

<!-- OCR Modal -->
<div id="ocr-modal" class="fixed inset-0 bg-black/90 hidden items-center justify-center z-50 backdrop-blur-md p-4 animate-fade-in">
    <div class="bg-zinc-900 border border-white/10 rounded-3xl p-8 max-w-md w-full shadow-2xl relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-emerald-500 to-primary-500"></div>
        
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-2xl font-black text-white">ENVIAR RESULTADO</h3>
            <button onclick="closeOCRModal()" class="text-slate-400 hover:text-white transition-colors p-2 hover:bg-white/5 rounded-lg">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div id="step-upload">
            <div class="mb-6">
                <div class="relative group cursor-pointer" onclick="document.getElementById('ocr-file').click()">
                    <div class="absolute -inset-0.5 bg-gradient-to-r from-emerald-500 to-primary-500 rounded-2xl opacity-20 group-hover:opacity-40 transition duration-500"></div>
                    <div class="relative flex flex-col items-center justify-center w-full h-56 border-2 border-dashed border-zinc-700 rounded-2xl bg-zinc-950 hover:bg-zinc-900 transition-all group-hover:border-emerald-500/50">
                        <input type="file" id="ocr-file" class="hidden" accept="image/*" onchange="handleFileSelect(this)">

                        <div id="upload-preview" class="hidden w-full h-full p-2">
                            <img id="preview-img" src="" class="w-full h-full object-contain rounded-xl">
                        </div>

                        <div id="upload-placeholder" class="flex flex-col items-center justify-center pt-5 pb-6">
                            <div class="w-16 h-16 rounded-full bg-zinc-900 flex items-center justify-center mb-4 group-hover:scale-110 transition-transform border border-white/5">
                                <svg class="w-8 h-8 text-slate-400 group-hover:text-emerald-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                                </svg>
                            </div>
                            <p class="mb-2 text-sm text-slate-400 font-medium">Clique para selecionar o print</p>
                            <p class="text-xs text-slate-600">PNG, JPG (Tabela de Score)</p>
                        </div>
                    </div>
                </div>
            </div>

            <button onclick="processOCRAndSave()" id="btn-process-ocr" class="w-full bg-emerald-600 hover:bg-emerald-500 text-white font-bold py-4 px-4 rounded-xl transition-all shadow-lg shadow-emerald-500/20 flex justify-center items-center gap-2 transform hover:translate-y-[-2px]">
                Enviar e Processar
            </button>
        </div>

        <div id="step-loading" class="hidden text-center py-12">
            <div class="w-16 h-16 border-4 border-emerald-500 border-t-transparent rounded-full animate-spin mx-auto mb-6"></div>
            <h4 class="text-white font-bold text-lg mb-2">Processando Imagem...</h4>
            <p class="text-slate-400 text-sm">Estamos lendo as estatísticas do print.</p>
        </div>
    </div>
</div>

<script>
    let selectedWinner = null;
    let ocrData = null;
    const MATCH_ID = <?php echo (int)$matchId; ?>;
    let canVote = true;
    let currentUserId = null;
    let voiceChannelA = null;
    let voiceChannelB = null;
    let statsLocked = <?php echo $hasStats ? 'true' : 'false'; ?>;
    
    // Variáveis de Cooldown
    let lastCodeUpdate = null;
    let cooldownInterval = null;
    const COOLDOWN_DURATION = 30; // segundos

    // --- OCR Functions ---
    function openOCRModal() {
        const btn = document.getElementById('ocr-btn');
        if (btn && btn.disabled) return;

        document.getElementById('ocr-modal').classList.remove('hidden');
        document.getElementById('ocr-modal').classList.add('flex');
    }

    function closeOCRModal() {
        document.getElementById('ocr-modal').classList.add('hidden');
        document.getElementById('ocr-modal').classList.remove('flex');
        resetModal();
    }

    function handleFileSelect(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function (e) {
                document.getElementById('preview-img').src = e.target.result;
                document.getElementById('upload-preview').classList.remove('hidden');
                document.getElementById('upload-placeholder').classList.add('hidden');
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function processOCRAndSave() {
        const fileInput = document.getElementById('ocr-file');
        if (!fileInput.files || !fileInput.files[0]) {
            alert('Selecione uma imagem primeiro.');
            return;
        }

        showLoading();

        const formData = new FormData();
        formData.append('imagem', fileInput.files[0]);
        formData.append('partida_id', MATCH_ID);

        fetch('api/ocr_upload.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.erro) {
                    throw new Error(data.erro);
                }

                return fetch('api/save_stats.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        partida_id: MATCH_ID,
                        resultado: data.resultado
                    })
                });
            })
            .then(res => res.json())
            .then(saveData => {
                if (saveData.sucesso) {
                    alert(`Sucesso! ${saveData.inseridos} estatísticas atualizadas.`);
                    closeOCRModal();
                    lockOCRButton();
                    pollMatchData();
                } else {
                    throw new Error(saveData.erro || 'Erro ao salvar estatísticas.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Erro: ' + error.message);
                showUpload();
            });
    }

    function lockOCRButton() {
        const btn = document.getElementById('ocr-btn');
        if (btn) {
            btn.disabled = true;
            btn.onclick = null;
            btn.className = 'bg-zinc-800 text-slate-500 cursor-not-allowed px-8 py-4 rounded-xl font-bold border border-white/5 flex items-center justify-center gap-3 mx-auto w-full max-w-sm';
            btn.innerHTML = `
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                Estatísticas Enviadas
            `;
        }
    }

    function showLoading() {
        document.getElementById('step-upload').classList.add('hidden');
        document.getElementById('step-loading').classList.remove('hidden');
    }

    function showUpload() {
        document.getElementById('step-loading').classList.add('hidden');
        document.getElementById('step-upload').classList.remove('hidden');
    }

    function resetModal() {
        document.getElementById('ocr-file').value = '';
        document.getElementById('preview-img').src = '';
        document.getElementById('upload-preview').classList.add('hidden');
        document.getElementById('upload-placeholder').classList.remove('hidden');
        showUpload();
    }

    // --- Polling & Realtime Features ---

    function initMatchFeatures() {
        pollMatchData();
        setInterval(pollMatchData, 3000);
    }

    function pollMatchData() {
        fetch(`api/match_api.php?action=get_data&match_id=${MATCH_ID}`)
            .then(async res => {
                let payload;
                try {
                    payload = await res.json();
                } catch (parseError) {
                    throw new Error(`Resposta inválida do chat (status ${res.status}): ${parseError.message}`);
                }

                if (!res.ok) {
                    const apiMessage = payload && payload.error ? payload.error : `HTTP ${res.status}`;
                    throw new Error(apiMessage);
                }

                if (payload && payload.error) {
                    throw new Error(payload.error);
                }

                return payload;
            })
            .then(data => {
                // REDIRECIONAMENTO SE A PARTIDA ACABOU
                if (data.match_status === 'FINISHED' || data.match_status === 'CANCELED') {
                    window.location.href = 'queue.php';
                    return;
                }

                currentUserId = data.current_user_id;

                // ATUALIZAÇÃO DO CÓDIGO E COOLDOWN
                updateCodeInput(data.room_code, data.last_code_update);

                // Calls do Discord
                if (data.discord_channels) {
                    voiceChannelA = data.discord_channels.voice_a || null;
                    voiceChannelB = data.discord_channels.voice_b || null;
                    renderCalls();
                }

                // CHAT
                if (data.messages !== undefined && data.messages !== null) {
                    renderChat(data.messages);
                } else {
                    renderChat([]);
                }

                renderVoting(data.votes, data.vote_counts, data.voting_status, data.match_status);

                // Travar OCR se já houve upload
                if (data.has_stats && !statsLocked) {
                    lockOCRButton();
                    statsLocked = true;
                }
            })
            .catch(err => {
                console.error('❌ Polling error:', err);
            });
    }

    function updateCodeInput(newCode, lastUpdateFromServer) {
        const codeInput = document.getElementById('room-code');
        
        // Só atualiza o texto se o usuário não estiver digitando
        if (document.activeElement !== codeInput) {
            if (newCode && newCode !== codeInput.value) {
                codeInput.value = newCode;
            }
        }
    }

    function saveRoomCode() {
        const codeInput = document.getElementById('room-code');
        const code = codeInput.value;
        const formData = new FormData();
        formData.append('action', 'update_code');
        formData.append('match_id', MATCH_ID);
        formData.append('code', code);

        fetch('api/match_api.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                     alert(data.error);
                     pollMatchData();
                } else {
                    pollMatchData();
                }
            });
    }

    function copyRoomCode() {
        const code = document.getElementById('room-code').value;
        if(!code) return;
        
        navigator.clipboard.writeText(code).then(() => {
            // Feedback visual opcional
        }).catch(err => {
            console.error('Erro ao copiar', err);
        });
    }

    function copyPassword() {
        navigator.clipboard.writeText('123');
    }

    function sendChatMessage(e) {
        e.preventDefault();
        const input = document.getElementById('chat-input');
        const msg = input.value.trim();
        if (!msg) return;

        const formData = new FormData();
        formData.append('action', 'send_message');
        formData.append('match_id', MATCH_ID);
        formData.append('message', msg);

        fetch('api/match_api.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    input.value = '';
                    pollMatchData();
                }
            })
            .catch(() => {});
    }

    function renderChat(messages) {
        const container = document.getElementById('chat-messages');

        if (!container) return;

        const wasScrolledToBottom = container.scrollHeight - container.scrollTop === container.clientHeight;

        if (!messages || messages.length === 0) {
            container.innerHTML = '<div class="text-center text-slate-500 text-sm italic py-10">Nenhuma mensagem ainda.</div>';
            return;
        }

        container.innerHTML = messages.map(msg => {
            if (msg.type === 'system') {
                return `
                <div class="flex justify-center my-2">
                    <span class="bg-zinc-800 text-slate-400 text-[10px] px-3 py-1 rounded-full border border-white/5 uppercase tracking-wider font-bold">
                        ${msg.message || ''}
                    </span>
                </div>
            `;
            } else {
                const isMe = msg.user_id == currentUserId;
                const alignClass = isMe ? 'items-end' : 'items-start';
                const bubbleClass = isMe ? 'bg-primary-600/20 border-primary-500/30 text-right' : 'bg-zinc-800 border-white/5';
                const nameClass = isMe ? 'text-primary-400' : 'text-slate-400';

                return `
                <div class="flex flex-col ${alignClass} mb-3 animate-fade-in">
                    <span class="text-[10px] ${nameClass} font-bold mb-1 px-1">${msg.nickname || 'Anônimo'}</span>
                    <div class="max-w-[85%] px-4 py-2.5 rounded-2xl border ${bubbleClass} text-sm text-slate-200 break-words shadow-sm">
                        ${msg.message || ''}
                    </div>
                </div>
            `;
            }
        }).join('');

        if (wasScrolledToBottom) {
            container.scrollTop = container.scrollHeight;
        }
    }

    function renderVoting(votes, counts, votingStatus, matchStatus) {
        const votingModule = document.getElementById('voting-module');

        if (votingStatus === 'open' || (votes && votes.length > 0)) {
            votingModule.classList.remove('hidden');
        } else {
            votingModule.classList.add('hidden');
        }

        updateVoteBtn('TIME_A', counts.TIME_A);
        updateVoteBtn('TIME_B', counts.TIME_B);
        updateVoteBtn('CANCEL', counts.CANCEL);

        const myVote = votes.find(v => v.user_id == currentUserId);
        if (myVote) {
            highlightVote(myVote.vote);
        } else {
            clearHighlights();
        }
    }

    function updateVoteBtn(type, count) {
        const total = 6;
        const pct = Math.min((count / total) * 100, 100);
        const progressEl = document.getElementById(`progress-${type}`);
        const countEl = document.getElementById(`count-${type}`);

        if (progressEl) progressEl.style.width = `${pct}%`;
        if (countEl) countEl.innerText = `${count}/${total}`;
    }

    function highlightVote(type) {
        ['TIME_A', 'TIME_B', 'CANCEL'].forEach(t => {
            const btn = document.getElementById(`vote-btn-${t}`);
            if (!btn) return;

            if (t === type) {
                btn.classList.add('ring-2', 'ring-white/50', 'ring-offset-2', 'ring-offset-zinc-900');
            } else {
                btn.classList.remove('ring-2', 'ring-white/50', 'ring-offset-2', 'ring-offset-zinc-900');
            }
        });
    }

    function clearHighlights() {
        ['TIME_A', 'TIME_B', 'CANCEL'].forEach(t => {
            const btn = document.getElementById(`vote-btn-${t}`);
            if (btn) btn.classList.remove('ring-2', 'ring-white/50', 'ring-offset-2', 'ring-offset-zinc-900');
        });
    }

    function castVote(vote) {
        if (!canVote) {
            alert('Aguarde 5 segundos para mudar seu voto.');
            return;
        }

        const formData = new FormData();
        formData.append('action', 'vote');
        formData.append('match_id', MATCH_ID);
        formData.append('vote', vote);

        fetch('api/match_api.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    pollMatchData();
                    startVoteCooldown();
                } else {
                    alert('Erro ao votar: ' + (data.error || 'tente novamente'));
                }
            })
            .catch(() => {});
    }

    function startVoteCooldown() {
        canVote = false;
        setTimeout(() => {
            canVote = true;
        }, 5000);
    }

    function adminCancelMatch() {
        if (!confirm('Tem certeza que deseja cancelar a partida imediatamente?')) return;

        const formData = new FormData();
        formData.append('action', 'admin_cancel');
        formData.append('match_id', MATCH_ID);

        fetch('api/match_api.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('Partida cancelada.');
                    window.location.reload();
                } else {
                    alert('Erro: ' + data.error);
                }
            });
    }

    function adminFinishMatch(winner) {
        if (!confirm(`Tem certeza que deseja forçar a vitória do ${winner}?`)) return;

        const formData = new FormData();
        formData.append('action', 'admin_finish');
        formData.append('match_id', MATCH_ID);
        formData.append('winner', winner);

        fetch('api/match_api.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('Partida finalizada manualmente pelo Admin.');
                    pollMatchData();
                } else {
                    alert('Erro: ' + data.error);
                }
            });
    }

    function renderCalls() {
        const btnA = document.getElementById('btn-call-a');
        const btnB = document.getElementById('btn-call-b');

        if (btnA) btnA.disabled = !voiceChannelA;
        if (btnB) btnB.disabled = !voiceChannelB;
    }

    function openCall(team) {
        const channelId = team === 'A' ? voiceChannelA : voiceChannelB;
        if (!channelId) {
            alert('Canal ainda não disponível.');
            return;
        }
        const url = /^https?:\/\//i.test(channelId) ? channelId : `https://discord.com/channels/@me/${channelId}`;
        window.open(url, '_blank');
    }

    document.addEventListener('DOMContentLoaded', () => {
        initMatchFeatures();
    });
</script>

<?php include '../includes/footer.php'; ?>
