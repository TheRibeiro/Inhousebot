<?php
/**
 * TELA: ESQUECI A SENHA
 * Visual Moderno InHouse
 */
// Garante UTF-8
header('Content-Type: text/html; charset=utf-8');

// Configurações de erro para desenvolvimento
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../config/autoload.php';

// Instancia o Model
$usuarioModel = new User($pdo);

$mensagem = '';
$tipo = '';
$mostrarFormulario = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $mensagem = 'Por favor, informe seu email.';
        $tipo = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem = 'Email inválido.';
        $tipo = 'error';
    } else {
        try {
            // 1. Verifica se o usuário existe
            $user = $usuarioModel->findByEmail($email);
            
            if ($user) {
                // 2. Gera token seguro
                $token = bin2hex(random_bytes(32));
                
                // 3. Salva o token usando o MÉTODO DA CLASSE
                $usuarioModel->storeResetToken($email, $token);
                
                // 4. Gera o link para enviar por email
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
                $path = dirname($_SERVER['PHP_SELF']);
                $path = rtrim($path, '/'); // Remove barra final se existir
                
                $link = "$protocol://" . $_SERVER['HTTP_HOST'] . $path . "/redefinir_senha.php?token=" . $token;
                
                // 5. ENVIA O EMAIL (Função mail nativa do PHP)
                $para = $email;
                $assunto = "Redefinir Senha - Seu Site";
                
                $corpoEmail  = "Olá, " . $user['nickname'] . ".\n\n";
                $corpoEmail .= "Recebemos uma solicitação para redefinir sua senha.\n";
                $corpoEmail .= "Clique no link abaixo para criar uma nova senha:\n";
                $corpoEmail .= $link . "\n\n";
                $corpoEmail .= "Este link expira em 1 hora.\n";
                $corpoEmail .= "Se não foi você, ignore este e-mail.";
                
                $headers = "From: no-reply@seusite.com" . "\r\n" .
                           "Reply-To: suporte@seusite.com" . "\r\n" .
                           "X-Mailer: PHP/" . phpversion();

                // Tenta enviar o email
                // OBS: Em localhost puro, isso pode não enviar nada sem configuração de SMTP.
                // Para produção profissional, recomenda-se usar a biblioteca PHPMailer.
                @mail($para, $assunto, $corpoEmail, $headers);

                // Mensagem para o usuário (sem mostrar o link)
                $mostrarFormulario = false;
                $mensagem = 'Verifique seu e-mail! Enviamos as instruções de recuperação.';
                $tipo = 'success';
                
            } else {
                // Segurança: Mesma mensagem para não revelar se email existe
                $mostrarFormulario = false;
                $mensagem = 'Verifique seu e-mail! Se o cadastro existir, enviamos as instruções.';
                $tipo = 'success';
            }
        } catch (Exception $e) {
            $mensagem = 'Erro ao processar: ' . $e->getMessage();
            $tipo = 'error';
        }
    }
}

include '../includes/header.php';
?>

<!-- Estilos Customizados para Auth -->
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
        overflow: hidden;
        position: relative;
    }

    /* Input Moderno */
    .auth-input {
        background-color: #18181b;
        border: 1px solid #27272a;
        color: white;
        transition: all 0.3s ease;
    }
    .auth-input:focus {
        border-color: #6366f1; /* Indigo 500 */
        background-color: #09090b;
        box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        outline: none;
    }

    /* Botão Gradiente */
    .btn-gradient {
        background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
        color: white;
        font-weight: 700;
        letter-spacing: 0.5px;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    .btn-gradient:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px -5px rgba(99, 102, 241, 0.4);
    }

    /* Ícone Animado */
    .icon-float {
        animation: floatIcon 6s ease-in-out infinite;
    }
    @keyframes floatIcon {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }
</style>

<div class="flex items-center justify-center min-h-[80vh] px-4 py-12 relative">
    
    <!-- Partículas de Fundo (Decorativo) -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-1/4 left-1/4 w-64 h-64 bg-indigo-600/10 rounded-full blur-3xl"></div>
        <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-purple-600/10 rounded-full blur-3xl"></div>
    </div>

    <div class="w-full max-w-md auth-card p-8 md:p-10 relative z-10">
        
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="w-20 h-20 bg-zinc-900/80 border border-zinc-800 rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-lg icon-float">
                <svg class="w-10 h-10 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11.536 16l-.586-.586a2 2 0 010-2.828l2.828-2.828A2 2 0 0115 7zm-5 6a3 3 0 100-6 3 3 0 000 6z" />
                </svg>
            </div>
            
            <h1 class="text-2xl md:text-3xl font-display font-bold text-white mb-2">Esqueceu a senha?</h1>
            <p class="text-zinc-400 text-sm">Digite seu e-mail para receber as instruções de redefinição.</p>
        </div>

        <!-- Mensagens de Feedback -->
        <?php if ($mensagem): ?>
            <div class="mb-6 p-4 rounded-xl border flex flex-col items-center gap-3 text-center
                <?php echo $tipo === 'success' ? 'bg-green-500/10 border-green-500/20 text-green-400' : 'bg-red-500/10 border-red-500/20 text-red-400'; ?>">
                <svg class="w-8 h-8 mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <?php if ($tipo === 'success'): ?>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    <?php else: ?>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    <?php endif; ?>
                </svg>
                <div class="text-sm font-medium"><?php echo $mensagem; ?></div>
            </div>
        <?php endif; ?>

        <?php if ($mostrarFormulario): ?>
            <form method="POST" class="space-y-5">
                <div class="space-y-2">
                    <label for="email" class="text-sm font-bold text-zinc-300 ml-1">E-mail Cadastrado</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-zinc-500 group-focus-within:text-indigo-500 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                            </svg>
                        </div>
                        <input type="email" name="email" id="email" required autofocus placeholder="exemplo@email.com"
                               class="auth-input block w-full pl-12 pr-4 py-3.5 rounded-xl text-sm">
                    </div>
                </div>

                <button type="submit" class="btn-gradient w-full py-3.5 rounded-xl shadow-lg shadow-indigo-500/20 flex items-center justify-center gap-2 group">
                    <span>ENVIAR LINK</span>
                    <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>
            </form>
        <?php else: ?>
            <div class="text-center mt-6">
                <a href="login.php" class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-zinc-800 hover:bg-zinc-700 text-white rounded-xl font-bold transition-all border border-zinc-700">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Voltar para o Login
                </a>
            </div>
        <?php endif; ?>

        <div class="mt-8 pt-6 border-t border-zinc-800/50 text-center">
            <p class="text-sm text-zinc-500">
                Lembrou sua senha? 
                <a href="login.php" class="text-indigo-400 hover:text-indigo-300 font-bold transition-colors">Entrar</a>
            </p>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>