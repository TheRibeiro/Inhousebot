<?php
require_once '../config/autoload.php';
include '../includes/header.php';
?>

<div class="relative overflow-hidden">
    <!-- Hero Section -->
    <section class="relative min-h-screen flex items-center justify-center overflow-hidden pt-20">
        <!-- Background Effects -->
        <div
            class="absolute inset-0 bg-[radial-gradient(ellipse_at_center,_var(--tw-gradient-stops))] from-primary-900/20 via-[#050505] to-[#050505]">
        </div>
        <div class="absolute inset-0 bg-grid-white/[0.02] bg-[length:50px_50px]"></div>

        <!-- Content -->
        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center flex flex-col items-center">

            <!-- Badge -->
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-primary-500/10 border border-primary-500/20 mb-8 backdrop-blur-sm animate-fade-in-up"
                style="animation-delay: 0.1s;">
                <svg class="h-3.5 w-3.5 text-primary-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"></path>
                </svg>
                <span class="text-xs font-semibold text-primary-300 uppercase tracking-wider">Sistema de Inhouse para
                    Rematch</span>
            </div>

            <!-- Main Title -->
            <h1 class="text-5xl sm:text-7xl md:text-8xl font-display font-bold tracking-tight mb-8 leading-tight animate-fade-in-up"
                style="animation-delay: 0.2s;">
                <span class="text-white block mb-2">Jogue no</span>
                <span
                    class="text-transparent bg-clip-text bg-gradient-to-r from-white via-slate-200 to-slate-400">Próximo
                    Nível</span>
            </h1>

            <!-- Subtitle -->
            <p class="text-lg sm:text-xl text-slate-400 max-w-2xl mx-auto mb-12 leading-relaxed animate-fade-in-up"
                style="animation-delay: 0.3s;">
                Partidas competitivas organizadas de Rematch. Times equilibrados, jogadores comprometidos e zero
                toxicidade.
            </p>

            <!-- CTAs -->
            <div class="flex flex-col sm:flex-row items-center gap-4 animate-fade-in-up" style="animation-delay: 0.4s;">
                <a href="<?php echo isLoggedIn() ? 'queue.php' : 'register.php'; ?>"
                    class="group relative inline-flex items-center justify-center px-8 py-4 text-base font-bold text-white transition-all duration-200 bg-primary-600 rounded-xl hover:bg-primary-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-600 hover:shadow-lg hover:shadow-primary-600/30">
                    <?php echo isLoggedIn() ? 'Entrar na Fila' : 'Entrar na Fila'; ?>
                    <svg class="w-5 h-5 ml-2 -mr-1 transition-transform group-hover:translate-x-1"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </a>

                <a href="#como-funciona"
                    class="inline-flex items-center justify-center px-8 py-4 text-base font-bold text-slate-300 transition-all duration-200 bg-transparent border border-white/10 rounded-xl hover:bg-white/5 hover:text-white focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-white/10">
                    Como Funciona
                </a>
            </div>

            <!-- Stats Row -->
            <div class="mt-24 grid grid-cols-2 md:grid-cols-4 gap-12 md:gap-24 border-t border-white/5 pt-12 animate-fade-in-up"
                style="animation-delay: 0.5s;">
                <div class="text-center">
                    <p class="text-4xl md:text-5xl font-display font-bold text-primary-500 mb-2">5v5</p>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-widest">Formato</p>
                </div>
                <div class="text-center">
                    <p class="text-4xl md:text-5xl font-display font-bold text-white mb-2">10</p>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-widest">Jogadores</p>
                </div>
                <div class="text-center">
                    <p class="text-4xl md:text-5xl font-display font-bold text-primary-500 mb-2">2</p>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-widest">Goleiros</p>
                </div>
                <div class="text-center">
                    <p class="text-4xl md:text-5xl font-display font-bold text-primary-500 mb-2">∞</p>
                    <p class="text-sm font-medium text-slate-500 uppercase tracking-widest">Diversão</p>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .animate-fade-in-up {
        opacity: 0;
        animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
</style>

<?php include '../includes/footer.php'; ?>