<?php
require_once '../config/autoload.php';

// Usuário precisa estar logado
if (!isset($_SESSION['user_id'])) {
    redirect('login.php');
}

$userModel = new User($pdo);
$userId = $_SESSION['user_id'];

// Verifica se realmente precisa completar cadastro
if (!$userModel->needsToCompleteRegistration($userId)) {
    // Já está completo, redireciona
    redirect('queue.php');
}

// Busca dados do usuário
$user = $userModel->findById($userId);

// Processa o formulário
$error = '';
$success = false;
$positions = ['Goleiro', 'Fixo', 'Ala Def', 'Ala Of', 'Pivo'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nickname = trim($_POST['nickname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $position = $_POST['position'] ?? '';

    // Validação
    if (empty($nickname)) {
        $error = 'O nickname é obrigatório';
    } elseif (strlen($nickname) < 3) {
        $error = 'O nickname deve ter pelo menos 3 caracteres';
    } elseif (strlen($nickname) > 50) {
        $error = 'O nickname deve ter no máximo 50 caracteres';
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email inválido';
    } elseif (empty($position) || !in_array($position, $positions, true)) {
        $error = 'Escolha sua posição preferida';
    } else {
        // Tenta completar o registro
        $completed = $userModel->completeDiscordRegistration($userId, $nickname, $email ?: null, $position);

        if ($completed) {
            // Atualiza a sessão
            $_SESSION['nickname'] = $nickname;
            $_SESSION['position'] = $position;
            $success = true;

            // Redireciona após 1 segundo
            header("Refresh: 1; url=queue.php");
        } else {
            $error = 'Este nickname já está em uso. Escolha outro.';
        }
    }
}

include '../includes/header.php';
?>

<div class="min-h-[calc(100vh-4rem)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 bg-dark-950 relative overflow-hidden">
    <!-- Background effects -->
    <div class="absolute inset-0 bg-grid-pattern opacity-20"></div>
    <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-primary-500/10 rounded-full blur-3xl"></div>
    <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-secondary-500/10 rounded-full blur-3xl"></div>

    <div class="max-w-md w-full space-y-8 relative z-10 bg-dark-900/50 p-8 rounded-2xl border border-dark-800 backdrop-blur-sm">
        <div>
            <div class="mx-auto w-20 h-20 bg-[#5865F2]/10 rounded-full flex items-center justify-center mb-4">
                <svg class="w-12 h-12 text-[#5865F2]" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M20.317 4.492c-1.53-.69-3.17-1.2-4.885-1.49a.075.075 0 0 0-.079.036c-.21.369-.444.85-.608 1.23a18.566 18.566 0 0 0-5.487 0 12.36 12.36 0 0 0-.617-1.23A.077.077 0 0 0 8.562 3c-1.714.29-3.354.8-4.885 1.491a.07.07 0 0 0-.032.027C.533 9.093-.32 13.555.099 17.961a.08.08 0 0 0 .031.055 20.03 20.03 0 0 0 5.993 2.98.078.078 0 0 0 .084-.026 13.83 13.83 0 0 0 1.226-1.963.074.074 0 0 0-.041-.104 13.201 13.201 0 0 1-1.872-.878.075.075 0 0 1-.008-.125c.126-.093.252-.19.372-.287a.075.075 0 0 1 .078-.01c3.927 1.764 8.18 1.764 12.061 0a.075.075 0 0 1 .079.009c.12.098.245.195.372.288a.075.075 0 0 1-.006.125c-.598.344-1.22.635-1.873.877a.075.075 0 0 0-.041.105c.36.687.772 1.341 1.225 1.962a.077.077 0 0 0 .084.028 19.963 19.963 0 0 0 6.002-2.981.076.076 0 0 0 .032-.054c.5-5.094-.838-9.52-3.549-13.442a.06.06 0 0 0-.031-.028zM8.02 15.278c-1.182 0-2.157-1.069-2.157-2.38 0-1.312.956-2.38 2.157-2.38 1.21 0 2.176 1.077 2.157 2.38 0 1.312-.956 2.38-2.157 2.38zm7.975 0c-1.183 0-2.157-1.069-2.157-2.38 0-1.312.955-2.38 2.157-2.38 1.21 0 2.176 1.077 2.157 2.38 0 1.312-.946 2.38-2.157 2.38z"/>
                </svg>
            </div>
            <h2 class="mt-2 text-center text-3xl font-display font-bold text-white">
                Complete seu cadastro
            </h2>
            <p class="mt-2 text-center text-sm text-dark-400">
                Você está quase lá! Escolha seu nickname no site
            </p>
        </div>

        <?php if ($success): ?>
            <div class="bg-green-500/10 border border-green-500/20 rounded-lg p-4 text-sm text-green-400 text-center">
                <div class="flex items-center justify-center gap-2 mb-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <strong>Cadastro completo!</strong>
                </div>
                Redirecionando...
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-500/10 border border-red-500/20 rounded-lg p-4 text-sm text-red-400 text-center">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form class="mt-8 space-y-6" method="POST">
            <div class="rounded-md shadow-sm space-y-4">
                <!-- Discord Info (Read-only) -->
                <div class="bg-dark-800/50 border border-dark-700 rounded-lg p-4">
                    <div class="flex items-center gap-3">
                        <?php if (!empty($user['discord_avatar'])): ?>
                            <img src="<?php echo htmlspecialchars($user['discord_avatar']); ?>"
                                 class="w-12 h-12 rounded-full"
                                 alt="Discord Avatar">
                        <?php else: ?>
                            <div class="w-12 h-12 rounded-full bg-[#5865F2] flex items-center justify-center text-white font-bold">
                                <?php echo strtoupper(substr($user['discord_username'] ?? 'D', 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        <div class="flex-1">
                            <p class="text-xs text-dark-500 uppercase tracking-wide">Discord conectado</p>
                            <p class="text-white font-medium"><?php echo htmlspecialchars($user['discord_username'] ?? 'Usuário Discord'); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Nickname (Obrigatório) -->
                <div>
                    <label for="nickname" class="block text-sm font-medium text-dark-300 mb-1">
                        Nickname no site <span class="text-red-400">*</span>
                    </label>
                    <input
                        id="nickname"
                        name="nickname"
                        type="text"
                        required
                        minlength="3"
                        maxlength="50"
                        class="appearance-none relative block w-full px-3 py-2 border border-dark-700 placeholder-dark-500 text-white bg-dark-800 rounded-lg focus:outline-none focus:ring-primary-500 focus:border-primary-500 focus:z-10 sm:text-sm"
                        placeholder="Escolha seu nickname"
                        value="<?php echo htmlspecialchars($_POST['nickname'] ?? $user['discord_username'] ?? ''); ?>">
                    <p class="mt-1 text-xs text-dark-500">Este será seu nome de exibição no site</p>
                </div>

                <!-- Email (Opcional) -->
                <div>
                    <label for="email" class="block text-sm font-medium text-dark-300 mb-1">
                        Email (opcional)
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        class="appearance-none relative block w-full px-3 py-2 border border-dark-700 placeholder-dark-500 text-white bg-dark-800 rounded-lg focus:outline-none focus:ring-primary-500 focus:border-primary-500 focus:z-10 sm:text-sm"
                        placeholder="seu@email.com"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ($user['email'] && !str_contains($user['email'], '@temp.local') ? $user['email'] : '')); ?>">
                    <p class="mt-1 text-xs text-dark-500">Para recuperação de senha e notificações</p>
                </div>

                <!-- Posição -->
                <div>
                    <label for="position" class="block text-sm font-medium text-dark-300 mb-1">
                        Posição preferida <span class="text-red-400">*</span>
                    </label>
                    <select
                        id="position"
                        name="position"
                        required
                        class="appearance-none relative block w-full px-3 py-2 border border-dark-700 text-white bg-dark-800 rounded-lg focus:outline-none focus:ring-primary-500 focus:border-primary-500 focus:z-10 sm:text-sm">
                        <option value="">Selecione...</option>
                        <?php foreach ($positions as $pos): ?>
                            <option value="<?= $pos ?>" <?= (($_POST['position'] ?? $user['position'] ?? '') === $pos) ? 'selected' : '' ?>>
                                <?= $pos ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="mt-1 text-xs text-dark-500">Usado para sugerir sua vaga na fila e no draft.</p>
                </div>
            </div>

            <div>
                <button
                    type="submit"
                    class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-lg text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 transition-colors duration-200 shadow-lg shadow-primary-600/30 hover:shadow-primary-600/50">
                    Completar Cadastro
                </button>
            </div>
        </form>

        <div class="text-center">
            <a href="auth.php?action=logout" class="text-sm text-dark-400 hover:text-dark-300 transition-colors">
                Sair e voltar ao login
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
