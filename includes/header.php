<!DOCTYPE html>
<html lang="pt-BR" class="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo defined('PAGE_TITLE') ? PAGE_TITLE . ' - ' . APP_NAME : APP_NAME; ?></title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        // === ROXO NEON - COR PRINCIPAL === //
                        primary: {
                            50:  '#f5e6ff',
                            100: '#e6ccff',
                            200: '#d1a3ff',
                            300: '#b876ff',
                            400: '#9f4dff',
                            500: '#8533ff',
                            600: '#6E00B3', // COR PRINCIPAL BASE
                            700: '#5a0090',
                            800: '#47006d',
                            900: '#33004a',
                            950: '#1f002b',
                        },
                        // === MAGENTA/ROSA - COR SECUNDÁRIA === //
                        secondary: {
                            50:  '#fdf2f8',
                            100: '#fce7f3',
                            200: '#fbcfe8',
                            300: '#f9a8d4',
                            400: '#f472b6',
                            500: '#ec4899',
                            600: '#db2777',
                            700: '#be185d',
                            800: '#9d174d',
                            900: '#831843',
                        },
                        // === BACKGROUNDS (Camadas escuras) === //
                        dark: {
                            50:  '#f8fafc',
                            100: '#f1f5f9',
                            200: '#e2e8f0',
                            300: '#cbd5e1',
                            400: '#94a3b8',
                            500: '#64748b',
                            600: '#475569',
                            700: '#334155',
                            800: '#1e293b',
                            900: '#0f172a',
                            950: '#020617',
                        },
                        surface: {
                            50:  '#1f1f1f', // Overlay
                            100: '#1a1a1a', // Elevated
                            200: '#121212', // Surface
                            300: '#0a0a0a', // Deep
                            400: '#050505', // Deepest
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        display: ['Outfit', 'sans-serif'],
                    },
                    backgroundImage: {
                        'gradient-radial': 'radial-gradient(var(--tw-gradient-stops))',
                    },
                    boxShadow: {
                        'primary': '0 10px 40px rgba(110, 0, 179, 0.3)',
                        'secondary': '0 10px 40px rgba(236, 72, 153, 0.3)',
                        'glow-primary': '0 0 40px rgba(147, 51, 234, 0.4)',
                        'glow-secondary': '0 0 40px rgba(236, 72, 153, 0.4)',
                    }
                }
            }
        }
    </script>

    <!-- Custom Theme CSS -->
    <link rel="stylesheet" href="/assets/css/theme.css">

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Alpine.js for interactivity -->
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
</head>

<body class="bg-surface-400 text-slate-300 min-h-screen flex flex-col selection:bg-primary-600/30 selection:text-primary-100">

    <!--
    ============================================
    NAVBAR COM GLASSMORPHISM (Estilo GamersClub)
    ============================================
    -->
    <nav class="glass-nav">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">

                <!-- Logo + Navigation -->
                <div class="flex items-center gap-12">
                    <!-- Logo -->
                    <a href="index.php" class="flex items-center gap-3 group">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-primary-600 to-primary-700 flex items-center justify-center shadow-lg shadow-primary-600/30 group-hover:shadow-primary-600/50 transition-all duration-300 group-hover:scale-105">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </div>
                        <div class="flex flex-col">
                            <span class="font-display font-bold text-xl text-white tracking-tight leading-none group-hover:text-primary-300 transition-colors">REMATCH</span>
                            <span class="text-[10px] font-bold text-primary-400 tracking-widest uppercase leading-none">INHOUSE</span>
                        </div>
                    </a>

                    <!-- Desktop Navigation -->
                    <div class="hidden md:flex items-center space-x-1">
                        <?php $current_page = basename($_SERVER['PHP_SELF']); ?>

                        <a href="index.php" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all duration-200 <?php echo $current_page == 'index.php' ? 'text-white bg-white/5 shadow-sm' : 'text-slate-400 hover:text-white hover:bg-white/5'; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                            Início
                        </a>

                        <?php if (isLoggedIn()): ?>
                            <a href="queue.php" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all duration-200 <?php echo $current_page == 'queue.php' ? 'bg-gradient-to-r from-primary-600 to-primary-500 text-white shadow-lg shadow-primary-600/30' : 'text-slate-400 hover:text-white hover:bg-white/5'; ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                Fila
                            </a>

                            <a href="players.php" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all duration-200 <?php echo $current_page == 'players.php' ? 'text-white bg-white/5 shadow-sm' : 'text-slate-400 hover:text-white hover:bg-white/5'; ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                Jogadores
                            </a>

                            <a href="ranking.php" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all duration-200 <?php echo $current_page == 'ranking.php' ? 'text-white bg-white/5 shadow-sm' : 'text-slate-400 hover:text-white hover:bg-white/5'; ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                                Ranking
                            </a>

                            <a href="profile.php" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all duration-200 <?php echo $current_page == 'profile.php' ? 'text-white bg-white/5 shadow-sm' : 'text-slate-400 hover:text-white hover:bg-white/5'; ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                Perfil
                            </a>

                            <a href="reports.php" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all duration-200 <?php echo $current_page == 'reports.php' ? 'text-white bg-white/5 shadow-sm' : 'text-slate-400 hover:text-white hover:bg-white/5'; ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                Denunciar
                            </a>

                            <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
                                <a href="admin.php" class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all duration-200 <?php echo $current_page == 'admin.php' ? 'text-white bg-white/5 shadow-sm' : 'text-slate-400 hover:text-white hover:bg-white/5'; ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                    Admin
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- User Menu / Auth Actions -->
                <div class="hidden md:block">
                    <?php if (isLoggedIn()): ?>
                        <div class="flex items-center gap-6" x-data="{ open: false }">
                            <div class="relative">
                                <button @click="open = !open" @click.outside="open = false" class="flex items-center gap-3 group focus:outline-none focus:ring-2 focus:ring-primary-500/50 rounded-lg px-2 py-1 -ml-2">
                                    <!-- Avatar -->
                                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-primary-600/20 to-primary-800/20 border border-primary-500/30 flex items-center justify-center overflow-hidden group-hover:border-primary-400/50 transition-all duration-300 group-hover:shadow-glow-primary">
                                        <?php if (!empty($_SESSION['avatar'])): ?>
                                            <img src="<?php echo htmlspecialchars($_SESSION['avatar']); ?>" class="w-full h-full object-cover" alt="Avatar">
                                        <?php else: ?>
                                            <span class="text-sm font-bold text-primary-300"><?php echo strtoupper(substr($_SESSION['nickname'], 0, 1)); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <!-- Name + Dropdown Icon -->
                                    <div class="flex items-center gap-2">
                                        <div class="flex flex-col items-start">
                                            <span class="text-sm font-semibold text-white group-hover:text-primary-300 transition-colors"><?php echo htmlspecialchars($_SESSION['nickname']); ?></span>
                                            <span class="text-xs text-slate-500">Ver perfil</span>
                                        </div>
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-slate-500 group-hover:text-white transition-colors" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="transition: transform 0.2s;">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </button>

                                <!-- Dropdown Menu -->
                                <div x-show="open"
                                     x-transition:enter="transition ease-out duration-100"
                                     x-transition:enter-start="transform opacity-0 scale-95"
                                     x-transition:enter-end="transform opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-75"
                                     x-transition:leave-start="transform opacity-100 scale-100"
                                     x-transition:leave-end="transform opacity-0 scale-95"
                                     class="dropdown"
                                     style="display: none;">
                                    <div class="py-1">
                                        <a href="profile.php" class="dropdown-item">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                            </svg>
                                            Meu Perfil
                                        </a>
                                        <div class="dropdown-divider"></div>
                                        <a href="logout.php" class="dropdown-item text-red-400 hover:bg-red-500/10 hover:text-red-300">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                            </svg>
                                            Sair
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Auth Buttons -->
                        <div class="flex items-center gap-4">
                            <a href="login.php" class="btn btn-ghost btn-sm">
                                Entrar
                            </a>
                            <a href="register.php" class="btn btn-primary btn-md">
                                Criar Conta
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="flex-grow pt-24 pb-12">
