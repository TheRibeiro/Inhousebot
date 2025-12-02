<?php
header('Content-Type: text/html; charset=utf-8');

require_once '../config/autoload.php';
Auth::check();

$userModel = new User($pdo);
$myId = $_SESSION['user_id'];

$msg = '';
$error = '';

// Busca perfil atual
$profile = $userModel->getFullProfile($myId);
$bannerPath = null;
$bannerDir = __DIR__ . '/uploads/banners/';
if (is_dir($bannerDir)) {
    // Busca qualquer arquivo que comece com banner_{id}
    $matches = glob($bannerDir . "banner_{$myId}*");
    if (!empty($matches)) {
        // Pega o último modificado ou o primeiro encontrado
        $bannerPath = 'uploads/banners/' . basename($matches[0]);
    }
}

// Mensagens de sucesso/erro do Discord (vem via GET)
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'discord_linked') {
        $msg = 'Discord vinculado com sucesso!';
    } elseif ($_GET['success'] === 'discord_unlinked') {
        $msg = 'Discord desvinculado com sucesso!';
    }
}

if (isset($_GET['error'])) {
    if ($_GET['error'] === 'discord_already_linked') {
        $error = 'Este Discord já está vinculado a outra conta.';
    } elseif ($_GET['error'] === 'cannot_unlink_discord') {
        $error = 'Não é possível desvincular o Discord. Configure um email e senha primeiro.';
    } elseif ($_GET['error'] === 'unlink_failed') {
        $error = 'Erro ao desvincular Discord.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Upload de avatar (opcional)
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'images/avatars/';
        if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);

        $file = $_FILES['avatar'];
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $fileName = 'avatar_' . $myId . '_' . time() . '.' . $ext;
            $targetPath = $uploadDir . $fileName;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $userModel->updateAvatar($myId, $targetPath);
                $_SESSION['avatar'] = $targetPath;
                $msg = 'Avatar atualizado!';
                // Recarrega perfil para refletir imediatamente
                $profile = $userModel->getFullProfile($myId);
            } else {
                $error = 'Erro ao salvar avatar.';
            }
        } else {
            $error = 'Formato de avatar inválido. Use jpg, png, gif ou webp.';
        }
    }

    // Upload de banner (opcional)
    if (isset($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/uploads/banners/';
        $webBase = 'uploads/banners/';
        if (!file_exists($uploadDir)) mkdir($uploadDir, 0777, true);

        $file = $_FILES['banner'];
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            // Remove banners antigos (incluindo timestampados)
            foreach (glob($uploadDir . "banner_{$myId}*") as $old) {
                @unlink($old);
            }
            
            $fileName = "banner_{$myId}_" . time() . '.' . $ext;
            $targetPath = $uploadDir . $fileName;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $bannerPath = $webBase . $fileName;
                $msg = 'Banner atualizado!';
            } else {
                $error = 'Erro ao salvar o banner.';
            }
        } else {
            $error = 'Formato de banner inválido. Use jpg, png, gif ou webp.';
        }
    }

    // Atualizar perfil
    $data = [
        'nickname' => trim($_POST['nickname'] ?? ''),
        'position' => $_POST['position'] ?? null,
        'bio' => trim($_POST['bio'] ?? ''),
        'twitter_url' => trim($_POST['twitter_url'] ?? ''),
        'instagram_url' => trim($_POST['instagram_url'] ?? ''),
        'twitch_url' => trim($_POST['twitch_url'] ?? ''),
        'youtube_url' => trim($_POST['youtube_url'] ?? ''),
        'discord_tag' => trim($_POST['discord_tag'] ?? ''),
    ];

    // Validação de nickname
    if (!empty($data['nickname'])) {
        if (strlen($data['nickname']) < 3 || strlen($data['nickname']) > 50) {
            $error = 'O nickname deve ter entre 3 e 50 caracteres.';
        } else {
            $stmtNick = $pdo->prepare("SELECT id FROM users WHERE nickname = ? AND id != ?");
            $stmtNick->execute([$data['nickname'], $myId]);
            if ($stmtNick->fetch()) {
                $error = 'Nickname já está em uso.';
            }
        }
    } else {
        unset($data['nickname']);
    }

    // Remove campos vazios
    $data = array_filter($data, function($value) {
        return $value !== null && $value !== '';
    });

    if (!$error) {
        if ($userModel->updateProfile($myId, $data)) {
            if (isset($data['nickname'])) {
                $_SESSION['nickname'] = $data['nickname'];
            }
            $msg = 'Perfil atualizado com sucesso!';
            // Recarrega o perfil
            $profile = $userModel->getFullProfile($myId);
        } else {
            $error = 'Erro ao atualizar perfil.';
        }
    }
}

include '../includes/header.php';
?>

<div class="max-w-5xl mx-auto px-4 py-12">
    
    <!-- Header -->
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-3xl font-black text-white tracking-tight">Editar Perfil</h1>
            <p class="text-slate-400 mt-1">Personalize sua identidade e conexões.</p>
        </div>
        <a href="profile.php" class="flex items-center gap-2 px-4 py-2 rounded-xl bg-zinc-900 text-slate-300 hover:text-white hover:bg-zinc-800 border border-white/5 transition-all text-sm font-bold">
            <i class="fas fa-arrow-left"></i>
            Voltar ao Perfil
        </a>
    </div>

    <!-- Feedback Messages -->
    <?php if ($msg): ?>
        <div class="mb-8 p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center gap-3 text-emerald-400 animate-fade-in">
            <i class="fas fa-check-circle text-xl"></i>
            <span class="font-medium"><?= htmlspecialchars($msg) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="mb-8 p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 flex items-center gap-3 text-rose-400 animate-fade-in">
            <i class="fas fa-exclamation-circle text-xl"></i>
            <span class="font-medium"><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Main Form (2/3) -->
        <div class="lg:col-span-2 space-y-8">
            <form method="POST" enctype="multipart/form-data" class="space-y-8">
                
                <!-- Visual Identity Card -->
                <div class="bg-zinc-900 border border-white/5 rounded-3xl p-8 shadow-xl relative overflow-hidden">
                    <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-blue-500 via-indigo-500 to-cyan-500"></div>
                    
                    <h2 class="text-xl font-bold text-white mb-6 flex items-center gap-2">
                        <i class="fas fa-palette text-indigo-400"></i> Identidade Visual
                    </h2>

                    <div class="space-y-8">
                        <!-- Banner Upload -->
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Banner do Perfil</label>
                            <div class="relative group rounded-2xl overflow-hidden bg-zinc-950 border-2 border-dashed border-zinc-800 hover:border-indigo-500/50 transition-all h-40">
                                <?php if ($bannerPath): ?>
                                    <img src="<?= htmlspecialchars($bannerPath); ?>" class="w-full h-full object-cover opacity-60 group-hover:opacity-40 transition-opacity">
                                <?php else: ?>
                                    <div class="absolute inset-0 flex items-center justify-center text-zinc-700">
                                        <i class="fas fa-image text-4xl"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="absolute inset-0 flex flex-col items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                                    <div class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-bold shadow-lg transform translate-y-2 group-hover:translate-y-0 transition-transform">
                                        <i class="fas fa-cloud-upload-alt mr-2"></i> Alterar Banner
                                    </div>
                                    <p class="text-xs text-slate-300 mt-2 font-medium">Recomendado: 1200x300px</p>
                                </div>
                                <input type="file" name="banner" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                            </div>
                        </div>

                        <!-- Avatar Upload -->
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Avatar</label>
                            <div class="flex items-center gap-6">
                                <div class="relative w-24 h-24 rounded-full p-1 bg-gradient-to-br from-blue-500 to-indigo-600 shadow-lg shrink-0">
                                    <?php if (!empty($profile['avatar'])): ?>
                                        <img src="<?= htmlspecialchars($profile['avatar']); ?>" class="w-full h-full rounded-full object-cover bg-zinc-950">
                                    <?php else: ?>
                                        <div class="w-full h-full rounded-full bg-zinc-950 flex items-center justify-center text-3xl font-bold text-indigo-500">
                                            <?= strtoupper(substr($profile['nickname'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="absolute bottom-0 right-0 bg-zinc-900 text-white p-1.5 rounded-full border border-white/10 shadow-lg">
                                        <i class="fas fa-camera text-xs"></i>
                                    </div>
                                </div>
                                
                                <div class="flex-1">
                                    <input type="file" name="avatar" accept="image/*" class="block w-full text-sm text-slate-400
                                        file:mr-4 file:py-2.5 file:px-4
                                        file:rounded-xl file:border-0
                                        file:text-sm file:font-bold
                                        file:bg-indigo-500/10 file:text-indigo-400
                                        hover:file:bg-indigo-500/20
                                        cursor-pointer transition-all
                                    "/>
                                    <p class="text-xs text-slate-500 mt-2">JPG, PNG ou GIF. Máx 2MB.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Basic Info Card -->
                <div class="bg-zinc-900 border border-white/5 rounded-3xl p-8 shadow-xl">
                    <h2 class="text-xl font-bold text-white mb-6 flex items-center gap-2">
                        <i class="fas fa-user-edit text-emerald-400"></i> Informações Básicas
                    </h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <!-- Nickname -->
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2" for="nickname">Nickname</label>
                            <div class="relative">
                                <span class="absolute left-4 top-3.5 text-zinc-500"><i class="fas fa-user"></i></span>
                                <input type="text" name="nickname" id="nickname" required minlength="3" maxlength="50"
                                       value="<?= htmlspecialchars($profile['nickname'] ?? '') ?>"
                                       class="w-full bg-zinc-950 border border-white/10 rounded-xl py-3 pl-10 pr-4 text-white placeholder-zinc-600 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all font-medium"
                                       placeholder="Seu nick no jogo">
                            </div>
                        </div>

                        <!-- Position -->
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2" for="position">Posição Principal</label>
                            <div class="relative">
                                <span class="absolute left-4 top-3.5 text-zinc-500"><i class="fas fa-crosshairs"></i></span>
                                <select name="position" id="position" class="w-full bg-zinc-950 border border-white/10 rounded-xl py-3 pl-10 pr-4 text-white focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all appearance-none cursor-pointer font-medium">
                                    <option value="" class="bg-zinc-900">Selecione...</option>
                                    <option value="Goleiro" <?= ($profile['position'] ?? '') === 'Goleiro' ? 'selected' : '' ?> class="bg-zinc-900">Goleiro</option>
                                    <option value="Fixo" <?= ($profile['position'] ?? '') === 'Fixo' ? 'selected' : '' ?> class="bg-zinc-900">Fixo</option>
                                    <option value="Ala Def" <?= ($profile['position'] ?? '') === 'Ala Def' ? 'selected' : '' ?> class="bg-zinc-900">Ala Defensivo</option>
                                    <option value="Ala Of" <?= ($profile['position'] ?? '') === 'Ala Of' ? 'selected' : '' ?> class="bg-zinc-900">Ala Ofensivo</option>
                                    <option value="Pivo" <?= ($profile['position'] ?? '') === 'Pivo' ? 'selected' : '' ?> class="bg-zinc-900">Pivo</option>
                                </select>
                                <span class="absolute right-4 top-4 text-zinc-500 pointer-events-none"><i class="fas fa-chevron-down text-xs"></i></span>
                            </div>
                        </div>
                    </div>

                    <!-- Bio -->
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2" for="bio">Biografia</label>
                        <textarea name="bio" id="bio" rows="4"
                                  class="w-full bg-zinc-950 border border-white/10 rounded-xl p-4 text-white placeholder-zinc-600 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all resize-none"
                                  placeholder="Conte um pouco sobre seu estilo de jogo..."><?= htmlspecialchars($profile['bio'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- Socials Card -->
                <div class="bg-zinc-900 border border-white/5 rounded-3xl p-8 shadow-xl">
                    <h2 class="text-xl font-bold text-white mb-6 flex items-center gap-2">
                        <i class="fas fa-share-alt text-blue-400"></i> Redes Sociais
                    </h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Twitter -->
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Twitter</label>
                            <div class="relative group">
                                <span class="absolute left-4 top-3.5 text-zinc-600 group-focus-within:text-[#1DA1F2] transition-colors"><i class="fab fa-twitter"></i></span>
                                <input type="url" name="twitter_url" value="<?= htmlspecialchars($profile['twitter_url'] ?? '') ?>"
                                       class="w-full bg-zinc-950 border border-white/10 rounded-xl py-3 pl-10 pr-4 text-white placeholder-zinc-700 focus:outline-none focus:border-[#1DA1F2] focus:ring-1 focus:ring-[#1DA1F2] transition-all"
                                       placeholder="https://twitter.com/...">
                            </div>
                        </div>

                        <!-- Instagram -->
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Instagram</label>
                            <div class="relative group">
                                <span class="absolute left-4 top-3.5 text-zinc-600 group-focus-within:text-[#E1306C] transition-colors"><i class="fab fa-instagram"></i></span>
                                <input type="url" name="instagram_url" value="<?= htmlspecialchars($profile['instagram_url'] ?? '') ?>"
                                       class="w-full bg-zinc-950 border border-white/10 rounded-xl py-3 pl-10 pr-4 text-white placeholder-zinc-700 focus:outline-none focus:border-[#E1306C] focus:ring-1 focus:ring-[#E1306C] transition-all"
                                       placeholder="https://instagram.com/...">
                            </div>
                        </div>

                        <!-- Twitch -->
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Twitch</label>
                            <div class="relative group">
                                <span class="absolute left-4 top-3.5 text-zinc-600 group-focus-within:text-[#9146FF] transition-colors"><i class="fab fa-twitch"></i></span>
                                <input type="url" name="twitch_url" value="<?= htmlspecialchars($profile['twitch_url'] ?? '') ?>"
                                       class="w-full bg-zinc-950 border border-white/10 rounded-xl py-3 pl-10 pr-4 text-white placeholder-zinc-700 focus:outline-none focus:border-[#9146FF] focus:ring-1 focus:ring-[#9146FF] transition-all"
                                       placeholder="https://twitch.tv/...">
                            </div>
                        </div>

                        <!-- YouTube -->
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">YouTube</label>
                            <div class="relative group">
                                <span class="absolute left-4 top-3.5 text-zinc-600 group-focus-within:text-[#FF0000] transition-colors"><i class="fab fa-youtube"></i></span>
                                <input type="url" name="youtube_url" value="<?= htmlspecialchars($profile['youtube_url'] ?? '') ?>"
                                       class="w-full bg-zinc-950 border border-white/10 rounded-xl py-3 pl-10 pr-4 text-white placeholder-zinc-700 focus:outline-none focus:border-[#FF0000] focus:ring-1 focus:ring-[#FF0000] transition-all"
                                       placeholder="https://youtube.com/...">
                            </div>
                        </div>

                        <!-- Discord Tag -->
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Discord Tag</label>
                            <div class="relative group">
                                <span class="absolute left-4 top-3.5 text-zinc-600 group-focus-within:text-[#5865F2] transition-colors"><i class="fab fa-discord"></i></span>
                                <input type="text" name="discord_tag" value="<?= htmlspecialchars($profile['discord_tag'] ?? '') ?>"
                                       class="w-full bg-zinc-950 border border-white/10 rounded-xl py-3 pl-10 pr-4 text-white placeholder-zinc-700 focus:outline-none focus:border-[#5865F2] focus:ring-1 focus:ring-[#5865F2] transition-all"
                                       placeholder="usuario#0000">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center gap-4 pt-4">
                    <button type="submit" class="flex-1 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold py-4 rounded-xl shadow-lg shadow-blue-500/20 transform hover:-translate-y-1 transition-all flex items-center justify-center gap-2">
                        <i class="fas fa-save"></i> Salvar Alterações
                    </button>
                    <a href="profile.php" class="px-8 py-4 rounded-xl bg-zinc-900 text-white font-bold border border-white/10 hover:bg-zinc-800 transition-all">
                        Cancelar
                    </a>
                </div>

            </form>
        </div>

        <!-- Sidebar (1/3) -->
        <div class="space-y-8">
            
            <!-- Discord Integration -->
            <div class="bg-zinc-900 border border-white/5 rounded-3xl p-8 shadow-xl">
                <h3 class="text-lg font-bold text-white mb-6 flex items-center gap-2">
                    <i class="fab fa-discord text-[#5865F2]"></i> Integração Discord
                </h3>

                <?php if (!empty($profile['discord_id'])): ?>
                    <div class="bg-[#5865F2]/10 border border-[#5865F2]/20 rounded-2xl p-6 text-center">
                        <div class="relative inline-block mb-4">
                            <?php if (!empty($profile['discord_avatar'])): ?>
                                <img src="<?= htmlspecialchars($profile['discord_avatar']) ?>" class="w-20 h-20 rounded-full border-4 border-[#5865F2]">
                            <?php else: ?>
                                <div class="w-20 h-20 rounded-full bg-[#5865F2] flex items-center justify-center text-white font-bold text-3xl border-4 border-[#5865F2]/50">
                                    <?= strtoupper(substr($profile['discord_username'] ?? 'D', 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <div class="absolute bottom-0 right-0 w-6 h-6 bg-green-500 border-4 border-zinc-900 rounded-full"></div>
                        </div>
                        
                        <h4 class="text-white font-bold text-lg mb-1"><?= htmlspecialchars($profile['discord_username'] ?? 'Usuário') ?></h4>
                        <p class="text-xs text-[#5865F2] font-bold uppercase tracking-wide mb-6">Conta Vinculada</p>

                        <?php if ($userModel->canUnlinkDiscord($myId)): ?>
                            <form method="POST" action="auth_discord.php?action=unlink" onsubmit="return confirm('Tem certeza?');">
                                <button type="submit" class="w-full py-2 rounded-lg bg-red-500/10 text-red-400 hover:bg-red-500/20 border border-red-500/20 text-sm font-bold transition-all">
                                    Desvincular
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="text-xs text-slate-500 bg-zinc-950 p-3 rounded-lg border border-white/5">
                                Configure email/senha para desvincular.
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center">
                        <div class="w-16 h-16 bg-[#5865F2]/10 rounded-2xl flex items-center justify-center mx-auto mb-4 text-[#5865F2]">
                            <i class="fab fa-discord text-3xl"></i>
                        </div>
                        <p class="text-slate-400 text-sm mb-6">Vincule sua conta para login rápido e sincronização de dados.</p>
                        <a href="auth_discord.php?action=link" class="block w-full py-3 rounded-xl bg-[#5865F2] hover:bg-[#4752C4] text-white font-bold shadow-lg shadow-[#5865F2]/20 transition-all">
                            Conectar Discord
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Tips Card -->
            <div class="bg-gradient-to-br from-blue-900/20 to-indigo-900/20 border border-blue-500/20 rounded-3xl p-6">
                <h4 class="text-indigo-300 font-bold mb-3 flex items-center gap-2">
                    <i class="fas fa-lightbulb"></i> Dica Pro
                </h4>
                <p class="text-slate-400 text-sm leading-relaxed">
                    Mantenha seu perfil atualizado! Jogadores com avatares personalizados e bios completas são 40% mais propensos a serem escolhidos como capitães.
                </p>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
