<?php
/**
 * TELA: REDEFINIR SENHA
 * Visual Moderno InHouse
 */
// Garante UTF-8
header('Content-Type: text/html; charset=utf-8');

if (function_exists('opcache_reset')) {
    opcache_reset();
}
// Configurações de erro para desenvolvimento
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/autoload.php';

// Instancia o Model
$usuarioModel = new User($pdo);

// Se já logado, redireciona
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$mensagem = '';
$tipo = '';
$token = $_GET['token'] ?? '';
$tokenValido = false;
$senhaRedefinida = false;

// 1. Validar Token (USANDO A CLASSE USER)
if (!empty($token)) {
    // Substituindo o SQL direto pelo método da classe
    $usuarioToken = $usuarioModel->findByResetToken($token);

    if ($usuarioToken) {
        // Verifica expiração
        if (strtotime($usuarioToken['reset_expira']) > time()) {
            $tokenValido = true;
        } else {
            $mensagem = 'Este link expirou. Solicite um novo.';
            $tipo = 'error';
        }
    } else {
        $mensagem = 'Link inv&aacute;lido. Verifique o endere&ccedil;o.';
        $tipo = 'error';
    }
} else {
    $mensagem = 'Token n&atilde;o fornecido.';
    $tipo = 'error';
}

// 2. Processar Nova Senha (USANDO A CLASSE USER)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValido) {
    $senha = $_POST['senha'] ?? '';
    $senhaConfirmar = $_POST['senha_confirmar'] ?? '';

    if (empty($senha) || empty($senhaConfirmar)) {
        $mensagem = 'Preencha todos os campos.';
        $tipo = 'error';
    } elseif (strlen($senha) < 6) {
        $mensagem = 'A senha deve ter no m&iacute;nimo 6 caracteres.';
        $tipo = 'error';
    } elseif ($senha !== $senhaConfirmar) {
        $mensagem = 'As senhas n&atilde;o coincidem.';
        $tipo = 'error';
    } else {
        // Atualização via Model
        // O método updatePasswordAfterReset já faz o hash e limpa o token
        if ($usuarioModel->updatePasswordAfterReset($usuarioToken['id'], $senha)) {
            $senhaRedefinida = true;
            $mensagem = 'Senha redefinida com sucesso! Agora fa&ccedil;a login.';
            $tipo = 'success';
        } else {
            $mensagem = 'Erro ao atualizar a senha no sistema.';
            $tipo = 'error';
        }
    }
}

include '../includes/header.php';
?>

<!-- Estilos (Reaproveitando do anterior para consistência) -->
<style>
    body {
        background-color: #050505 !important;
        background-image: radial-gradient(circle at 50% 0%, #1e1b4b 0%, #050505 45%);
        background-repeat: no-repeat;
        min-height: 100vh;
    }
    .auth-card {
        background-color: #09090b;
        border: 1px solid #27272a;
        border-radius: 24px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    }
    .auth-input {
        background-color: #18181b;
        border: 1px solid #27272a;
        color: white;
        transition: all 0.3s ease;
    }
    .auth-input:focus {
        border-color: #10b981; /* Verde para sucesso/segurança */
        background-color: #09090b;
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1);
        outline: none;
    }
    .btn-success {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        font-weight: 700;
    }
    .btn-success:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.4);
    }
</style>

<div class="flex items-center justify-center min-h-[80vh] px-4 py-12">
    <div class="w-full max-w-md auth-card p-8 md:p-10 relative z-10">

        <?php if ($senhaRedefinida): ?>
            <!-- SUCESSO FINAL -->
            <div class="text-center py-6">
                <div class="w-20 h-20 bg-green-500/10 rounded-full flex items-center justify-center mx-auto mb-6">
                    <svg class="w-10 h-10 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-white mb-2">Senha Atualizada!</h1>
                <p class="text-zinc-400 mb-8">Sua conta est&aacute; segura novamente.</p>
                
                <a href="login.php" class="btn-success w-full py-3.5 rounded-xl flex items-center justify-center gap-2 transition-all">
                    FAZER LOGIN AGORA
                </a>
            </div>

        <?php elseif (!$tokenValido): ?>
            <!-- ERRO DE TOKEN -->
            <div class="text-center py-6">
                <div class="w-20 h-20 bg-red-500/10 rounded-full flex items-center justify-center mx-auto mb-6">
                    <svg class="w-10 h-10 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-white mb-2">Link Inv&aacute;lido</h1>
                <p class="text-zinc-400 mb-8"><?php echo $mensagem; ?></p>
                
                <a href="esqueci_senha.php" class="inline-flex items-center justify-center px-6 py-3 bg-zinc-800 hover:bg-zinc-700 text-white rounded-xl font-bold transition-all">
                    Solicitar Novo Link
                </a>
            </div>

        <?php else: ?>
            <!-- FORMULÁRIO DE REDEFINIÇÃO -->
            <div class="text-center mb-8">
                <div class="w-16 h-16 bg-zinc-900/80 border border-zinc-800 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
                    <svg class="w-8 h-8 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-white">Nova Senha</h1>
                <p class="text-zinc-400 text-sm">Ol&aacute;, <strong class="text-white"><?php echo htmlspecialchars($usuarioToken['nickname']); ?></strong>. Defina sua nova senha.</p>
            </div>

            <?php if ($mensagem && $tipo === 'error'): ?>
                <div class="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/20 text-red-400 text-sm font-medium flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <div class="space-y-2">
                    <label for="senha" class="text-sm font-bold text-zinc-300 ml-1">Nova Senha</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-zinc-500 group-focus-within:text-green-500 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11.536 16l-.586-.586a2 2 0 010-2.828l2.828-2.828A2 2 0 0115 7zm-5 6a3 3 0 100-6 3 3 0 000 6z" />
                            </svg>
                        </div>
                        <input type="password" name="senha" id="senha" required minlength="6" placeholder="••••••••"
                               class="auth-input block w-full pl-12 pr-4 py-3.5 rounded-xl text-sm">
                    </div>
                </div>

                <div class="space-y-2">
                    <label for="senha_confirmar" class="text-sm font-bold text-zinc-300 ml-1">Confirmar Senha</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-zinc-500 group-focus-within:text-green-500 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <input type="password" name="senha_confirmar" id="senha_confirmar" required placeholder="••••••••"
                               class="auth-input block w-full pl-12 pr-4 py-3.5 rounded-xl text-sm">
                    </div>
                </div>

                <button type="submit" class="btn-success w-full py-3.5 rounded-xl shadow-lg shadow-green-500/20 transition-all">
                    REDEFINIR SENHA
                </button>
            </form>

        <?php endif; ?>
        
    </div>
</div>

<?php include '../includes/footer.php'; ?>