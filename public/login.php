<?php
require_once '../config/autoload.php';
include '../includes/header.php';

// Lógica de redirecionamento se já estiver logado
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
?>
<div
    class="min-h-[calc(100vh-4rem)] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 bg-dark-950 relative overflow-hidden">
    <!-- Background effects -->
    <div class="absolute inset-0 bg-grid-pattern opacity-20"></div>
    <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-primary-500/10 rounded-full blur-3xl"></div>
    <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-secondary-500/10 rounded-full blur-3xl"></div>

    <div
        class="max-w-md w-full space-y-8 relative z-10 bg-dark-900/50 p-8 rounded-2xl border border-dark-800 backdrop-blur-sm">
        <div>
            <h2 class="mt-6 text-center text-3xl font-display font-bold text-white">
                Bem-vindo de volta
            </h2>
            <p class="mt-2 text-center text-sm text-dark-400">
                Entre na sua conta para jogar
            </p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="bg-red-500/10 border border-red-500/20 rounded-lg p-4 text-sm text-red-400 text-center">
                <?php
                if ($_GET['error'] === 'invalid_credentials')
                    echo 'Email ou senha incorretos.';
                else
                    echo 'Ocorreu um erro. Tente novamente.';
                ?>
            </div>
        <?php endif; ?>

        <form class="mt-8 space-y-6" action="auth.php" method="POST">
            <input type="hidden" name="action" value="login">
            <div class="rounded-md shadow-sm -space-y-px">
                <div class="mb-4">
                    <label for="email-address" class="block text-sm font-medium text-dark-300 mb-1">Email</label>
                    <input id="email-address" name="email" type="email" autocomplete="email" required
                        class="appearance-none relative block w-full px-3 py-2 border border-dark-700 placeholder-dark-500 text-white bg-dark-800 rounded-lg focus:outline-none focus:ring-primary-500 focus:border-primary-500 focus:z-10 sm:text-sm"
                        placeholder="seu@email.com">
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-dark-300 mb-1">Senha</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required
                        class="appearance-none relative block w-full px-3 py-2 border border-dark-700 placeholder-dark-500 text-white bg-dark-800 rounded-lg focus:outline-none focus:ring-primary-500 focus:border-primary-500 focus:z-10 sm:text-sm"
                        placeholder="••••••••">
                </div>
            </div>

            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <input id="remember-me" name="remember-me" type="checkbox"
                        class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-dark-700 rounded bg-dark-800">
                    <label for="remember-me" class="ml-2 block text-sm text-dark-300">
                        Lembrar de mim
                    </label>
                </div>

                <div class="text-sm">
                    <!-- Link atualizado para esqueci_senha.php -->
                    <a href="esqueci_senha.php" class="font-medium text-primary-400 hover:text-primary-300 transition-colors duration-200">
                        Esqueceu a senha?
                    </a>
                </div>
            </div>

            <div>
                <button type="submit"
                    class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-lg text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 transition-colors duration-200 shadow-lg shadow-primary-600/30 hover:shadow-primary-600/50">
                    Entrar
                </button>
            </div>
        </form>

        <!-- Divider -->
        <div class="relative my-6">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-dark-700"></div>
            </div>
            <div class="relative flex justify-center text-xs uppercase">
                <span class="bg-dark-900 px-2 text-dark-500">Ou continue com</span>
            </div>
        </div>

        <!-- Discord Login Button -->
        <div>
            <a href="auth_discord.php?action=login"
                class="group relative w-full flex justify-center items-center gap-3 py-2.5 px-4 border border-[#5865F2]/30 text-sm font-medium rounded-lg text-white bg-[#5865F2] hover:bg-[#4752C4] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#5865F2] transition-all duration-200 shadow-lg shadow-[#5865F2]/20 hover:shadow-[#5865F2]/40">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M20.317 4.492c-1.53-.69-3.17-1.2-4.885-1.49a.075.075 0 0 0-.079.036c-.21.369-.444.85-.608 1.23a18.566 18.566 0 0 0-5.487 0 12.36 12.36 0 0 0-.617-1.23A.077.077 0 0 0 8.562 3c-1.714.29-3.354.8-4.885 1.491a.07.07 0 0 0-.032.027C.533 9.093-.32 13.555.099 17.961a.08.08 0 0 0 .031.055 20.03 20.03 0 0 0 5.993 2.98.078.078 0 0 0 .084-.026 13.83 13.83 0 0 0 1.226-1.963.074.074 0 0 0-.041-.104 13.201 13.201 0 0 1-1.872-.878.075.075 0 0 1-.008-.125c.126-.093.252-.19.372-.287a.075.075 0 0 1 .078-.01c3.927 1.764 8.18 1.764 12.061 0a.075.075 0 0 1 .079.009c.12.098.245.195.372.288a.075.075 0 0 1-.006.125c-.598.344-1.22.635-1.873.877a.075.075 0 0 0-.041.105c.36.687.772 1.341 1.225 1.962a.077.077 0 0 0 .084.028 19.963 19.963 0 0 0 6.002-2.981.076.076 0 0 0 .032-.054c.5-5.094-.838-9.52-3.549-13.442a.06.06 0 0 0-.031-.028zM8.02 15.278c-1.182 0-2.157-1.069-2.157-2.38 0-1.312.956-2.38 2.157-2.38 1.21 0 2.176 1.077 2.157 2.38 0 1.312-.956 2.38-2.157 2.38zm7.975 0c-1.183 0-2.157-1.069-2.157-2.38 0-1.312.955-2.38 2.157-2.38 1.21 0 2.176 1.077 2.157 2.38 0 1.312-.946 2.38-2.157 2.38z"/>
                </svg>
                Entrar com Discord
            </a>
        </div>

        <div class="text-center mt-4">
            <p class="text-sm text-dark-400">
                Não tem uma conta?
                <a href="register.php" class="font-medium text-primary-400 hover:text-primary-300 transition-colors duration-200">
                    Criar conta
                </a>
            </p>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>