<?php
require_once '../config/autoload.php';
Auth::check();

$draftService = new DraftService($pdo);
$userId = $_SESSION['user_id'];

// Get draft ID from URL
$draftId = (int)($_GET['id'] ?? 0);

if (!$draftId) {
    // No draft ID, check if user has active draft
    $activeDraft = $draftService->findUserActiveDraft($userId);
    if ($activeDraft) {
        header("Location: draft.php?id=" . $activeDraft['draft_id']);
        exit;
    } else {
        // No active draft, redirect to queue
        header("Location: queue.php");
        exit;
    }
}

// Get initial draft state
$draftState = $draftService->getDraftState($draftId, $userId);

if (!$draftState) {
    echo "<div class='text-center p-10 text-white'>Draft não encontrado.</div>";
    exit;
}

include '../includes/header.php';
?>

<style>
    /* ==========================================
       TEMA ESCURO PROFISSIONAL - E-SPORTS STYLE
       ========================================== */
    body {
        background-color: #0a0a0f !important;
        background-image:
            radial-gradient(circle at 10% 20%, rgba(110, 0, 179, 0.15) 0%, transparent 50%),
            radial-gradient(circle at 90% 80%, rgba(220, 38, 38, 0.12) 0%, transparent 50%),
            linear-gradient(180deg, #0a0a0f 0%, #1a1a2e 100%);
        background-attachment: fixed;
        min-height: 100vh;
        overflow-x: hidden;
    }

    /* ==========================================
       1) DESTAQUE DO TURNO ATUAL - CARD GRANDE
       ========================================== */
    .current-turn-card {
        background: linear-gradient(135deg, rgba(30, 27, 75, 0.95) 0%, rgba(13, 13, 18, 0.95) 100%);
        backdrop-filter: blur(30px);
        border-radius: 24px;
        padding: 24px 32px;
        border: 3px solid transparent;
        position: relative;
        overflow: hidden;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.6);
    }

    /* Borda animada com glow baseado no time */
    .current-turn-card.team-a-turn::before {
        content: '';
        position: absolute;
        inset: -3px;
        border-radius: 24px;
        padding: 3px;
        background: linear-gradient(135deg, #6E00B3, #9333EA, #6E00B3);
        -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
        -webkit-mask-composite: xor;
        mask-composite: exclude;
        animation: teamAGlow 2s ease-in-out infinite;
    }

    .current-turn-card.team-b-turn::before {
        content: '';
        position: absolute;
        inset: -3px;
        border-radius: 24px;
        padding: 3px;
        background: linear-gradient(135deg, #DC2626, #F97316, #DC2626);
        -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
        -webkit-mask-composite: xor;
        mask-composite: exclude;
        animation: teamBGlow 2s ease-in-out infinite;
    }

    @keyframes teamAGlow {
        0%, 100% {
            filter: brightness(1) drop-shadow(0 0 20px rgba(147, 51, 234, 0.6));
        }
        50% {
            filter: brightness(1.3) drop-shadow(0 0 40px rgba(147, 51, 234, 0.9));
        }
    }

    @keyframes teamBGlow {
        0%, 100% {
            filter: brightness(1) drop-shadow(0 0 20px rgba(239, 68, 68, 0.6));
        }
        50% {
            filter: brightness(1.3) drop-shadow(0 0 40px rgba(239, 68, 68, 0.9));
        }
    }

    .turn-player-name {
        font-size: 2rem;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        background: linear-gradient(135deg, #ffffff 0%, #a78bfa 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        animation: textShine 2s ease-in-out infinite;
    }

    .team-a-turn .turn-player-name {
        background: linear-gradient(135deg, #ffffff 0%, #a78bfa 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .team-b-turn .turn-player-name {
        background: linear-gradient(135deg, #ffffff 0%, #fb923c 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    @keyframes textShine {
        0%, 100% { filter: brightness(1); }
        50% { filter: brightness(1.2); }
    }

    /* ==========================================
       4) TIMER CIRCULAR DRAMÁTICO
       ========================================== */
    .timer-container {
        position: relative;
        width: 120px;
        height: 120px;
    }

    .timer-circle {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        background: linear-gradient(135deg, rgba(30, 27, 75, 0.8) 0%, rgba(13, 13, 18, 0.9) 100%);
        border: 4px solid rgba(255, 255, 255, 0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        box-shadow: 0 0 40px rgba(0, 0, 0, 0.5);
    }

    .timer-svg {
        position: absolute;
        top: -4px;
        left: -4px;
        width: 128px;
        height: 128px;
        transform: rotate(-90deg);
    }

    .timer-progress {
        fill: none;
        stroke-width: 4;
        stroke-linecap: round;
        transition: stroke 0.3s ease, stroke-dashoffset 0.1s linear;
    }

    .timer-progress.safe {
        stroke: url(#gradientSafe);
    }

    .timer-progress.warning {
        stroke: url(#gradientWarning);
        animation: timerPulse 0.5s ease-in-out infinite;
    }

    .timer-progress.danger {
        stroke: url(#gradientDanger);
        animation: timerShake 0.2s ease-in-out infinite;
    }

    @keyframes timerPulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.7; }
    }

    @keyframes timerShake {
        0%, 100% { transform: rotate(-90deg) translateX(0); }
        25% { transform: rotate(-90deg) translateX(-2px); }
        75% { transform: rotate(-90deg) translateX(2px); }
    }

    .timer-number {
        font-size: 2.5rem;
        font-weight: 900;
        font-family: 'Courier New', monospace;
        color: #fff;
        text-shadow: 0 0 20px rgba(147, 51, 234, 0.8);
        z-index: 1;
        transition: color 0.3s ease;
    }

    .timer-number.warning {
        color: #fb923c;
        text-shadow: 0 0 20px rgba(251, 146, 60, 0.8);
        animation: timerPulse 0.5s ease-in-out infinite;
    }

    .timer-number.danger {
        color: #ef4444;
        text-shadow: 0 0 20px rgba(239, 68, 68, 0.8);
        animation: timerShake 0.2s ease-in-out infinite;
    }

    /* ==========================================
       TIMELINE DE PICKS - SLOT ATUAL COM PULSO
       ========================================== */
    .pick-timeline {
        display: flex;
        gap: 8px;
        justify-content: center;
        flex-wrap: wrap;
        padding: 16px 0;
    }

    .pick-slot {
        position: relative;
        width: 56px;
        height: 56px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 16px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border: 3px solid rgba(255, 255, 255, 0.1);
        background: rgba(18, 18, 26, 0.6);
        backdrop-filter: blur(10px);
    }

    /* Slots completados */
    .pick-slot.completed {
        background: rgba(34, 197, 94, 0.1);
        border-color: rgba(34, 197, 94, 0.3);
        color: #4ade80;
    }

    .pick-slot.completed::after {
        content: '✓';
        position: absolute;
        top: -4px;
        right: -4px;
        width: 20px;
        height: 20px;
        background: #22c55e;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        color: white;
        box-shadow: 0 2px 8px rgba(34, 197, 94, 0.5);
    }

    .pick-slot.team-a {
        background: linear-gradient(135deg, rgba(110, 0, 179, 0.25) 0%, rgba(147, 51, 234, 0.15) 100%);
        border-color: rgba(147, 51, 234, 0.5);
        color: #c084fc;
        box-shadow: 0 4px 16px rgba(147, 51, 234, 0.3);
    }

    .pick-slot.team-b {
        background: linear-gradient(135deg, rgba(220, 38, 38, 0.25) 0%, rgba(239, 68, 68, 0.15) 100%);
        border-color: rgba(239, 68, 68, 0.5);
        color: #f87171;
        box-shadow: 0 4px 16px rgba(239, 68, 68, 0.3);
    }

    /* Slot ATUAL com animação de pulso intenso */
    .pick-slot.current {
        border-width: 4px;
        transform: scale(1.15);
        animation: slotPulseGlow 1.5s ease-in-out infinite;
        border-color: #10b981;
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.3) 0%, rgba(5, 150, 105, 0.2) 100%);
        box-shadow: 0 0 30px rgba(16, 185, 129, 0.6), 0 0 60px rgba(16, 185, 129, 0.4);
        z-index: 10;
    }

    @keyframes slotPulseGlow {
        0%, 100% {
            box-shadow: 0 0 30px rgba(16, 185, 129, 0.6), 0 0 60px rgba(16, 185, 129, 0.4);
            transform: scale(1.15);
        }
        50% {
            box-shadow: 0 0 50px rgba(16, 185, 129, 0.9), 0 0 100px rgba(16, 185, 129, 0.6);
            transform: scale(1.2);
        }
    }

    /* ==========================================
       2) ZONAS VISUAIS - TIME A (ROXO) vs TIME B (VERMELHO)
       ========================================== */
    .team-zone {
        background: rgba(13, 13, 18, 0.6);
        backdrop-filter: blur(12px);
        border-radius: 24px;
        padding: 20px;
        position: relative;
        overflow: hidden;
        max-height: calc(100vh - 280px);
        overflow-y: auto;
    }

    /* Glow de fundo do Time A - Roxo */
    .team-zone.team-a-zone::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(110, 0, 179, 0.15) 0%, transparent 70%);
        pointer-events: none;
        animation: zoneGlowA 6s ease-in-out infinite;
    }

    @keyframes zoneGlowA {
        0%, 100% { opacity: 0.5; transform: translate(0, 0); }
        50% { opacity: 0.8; transform: translate(10px, 10px); }
    }

    /* Glow de fundo do Time B - Vermelho */
    .team-zone.team-b-zone::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(220, 38, 38, 0.15) 0%, transparent 70%);
        pointer-events: none;
        animation: zoneGlowB 6s ease-in-out infinite;
    }

    @keyframes zoneGlowB {
        0%, 100% { opacity: 0.5; transform: translate(0, 0); }
        50% { opacity: 0.8; transform: translate(-10px, 10px); }
    }

    /* Scrollbar customizada */
    .team-zone::-webkit-scrollbar {
        width: 8px;
    }

    .team-zone::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.02);
        border-radius: 10px;
    }

    .team-zone.team-a-zone::-webkit-scrollbar-thumb {
        background: linear-gradient(180deg, #6E00B3, #9333EA);
        border-radius: 10px;
    }

    .team-zone.team-b-zone::-webkit-scrollbar-thumb {
        background: linear-gradient(180deg, #DC2626, #F97316);
        border-radius: 10px;
    }

    /* ==========================================
       CARDS DE CAPITÃES COM BADGE COLORIDA
       ========================================== */
    .captain-card {
        position: relative;
        background: linear-gradient(135deg, rgba(30, 27, 75, 0.4) 0%, rgba(18, 18, 26, 0.6) 100%);
        border: 2px solid rgba(255, 255, 255, 0.08);
        border-radius: 20px;
        padding: 16px;
        margin-bottom: 16px;
        overflow: hidden;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3);
    }

    .captain-card.active-picking {
        transform: translateY(-2px);
        box-shadow: 0 8px 32px rgba(16, 185, 129, 0.3);
        border-color: rgba(16, 185, 129, 0.5);
    }

    @keyframes captainPulse {
        0%, 100% {
            box-shadow: 0 8px 32px rgba(16, 185, 129, 0.3);
        }
        50% {
            box-shadow: 0 12px 40px rgba(16, 185, 129, 0.5);
        }
    }

    /* Badge Team A - Roxo Neon */
    .captain-badge.team-a-badge {
        background: linear-gradient(135deg, #6E00B3 0%, #9333EA 100%);
        color: white;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 4px 16px rgba(110, 0, 179, 0.5);
    }

    /* Badge Team B - Vermelho */
    .captain-badge.team-b-badge {
        background: linear-gradient(135deg, #DC2626 0%, #F97316 100%);
        color: white;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 4px 16px rgba(220, 38, 38, 0.5);
    }

    /* Indicador sutil de capitão - linha superior */
    .captain-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg,
            rgba(251, 191, 36, 0.6) 0%,
            rgba(245, 158, 11, 0.8) 50%,
            rgba(251, 191, 36, 0.6) 100%);
        border-radius: 20px 20px 0 0;
        opacity: 0.7;
    }

    .captain-card:hover {
        border-color: rgba(255, 255, 255, 0.15);
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
    }

    /* ==========================================
       5) MICRO INTERAÇÕES - CARDS DE JOGADORES
       ========================================== */
    .player-card {
        background: linear-gradient(135deg, rgba(30, 27, 75, 0.3) 0%, rgba(18, 18, 26, 0.7) 100%);
        border: 2px solid rgba(255, 255, 255, 0.05);
        border-radius: 14px;
        padding: 12px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
        position: relative;
        overflow: hidden;
    }

    /* Hover: Scale + Glow */
    .player-card:hover:not(.disabled) {
        transform: translateY(-4px) scale(1.03);
        border-color: rgba(147, 51, 234, 0.5);
        box-shadow: 0 12px 32px rgba(147, 51, 234, 0.3), 0 0 24px rgba(147, 51, 234, 0.2);
        cursor: pointer;
    }

    .player-card:hover:not(.disabled)::before {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, rgba(147, 51, 234, 0.15) 0%, transparent 100%);
        pointer-events: none;
    }

    .player-card.disabled {
        opacity: 0.3;
        cursor: not-allowed;
        filter: grayscale(0.8);
    }

    /* Indicador de time nos jogadores */
    .player-team-indicator {
        position: absolute;
        top: 8px;
        right: 8px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        box-shadow: 0 2px 8px currentColor;
    }

    .player-team-indicator.team-a {
        background: #9333EA;
    }

    .player-team-indicator.team-b {
        background: #EF4444;
    }

    /* Animação ao mover jogador para time */
    @keyframes slideToTeam {
        0% {
            transform: translateX(0) translateY(0) scale(1);
            opacity: 1;
        }
        50% {
            transform: translateX(var(--slide-x)) translateY(var(--slide-y)) scale(0.8);
            opacity: 0.5;
        }
        100% {
            transform: translateX(0) translateY(0) scale(1);
            opacity: 1;
        }
    }

    .player-card.moving {
        animation: slideToTeam 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* Grid 2 colunas */
    .players-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
        position: relative;
        z-index: 1;
    }

    @media (max-width: 1280px) {
        .players-grid {
            grid-template-columns: 1fr;
        }
    }

    /* ==========================================
       BARRA DE PROGRESSO ANIMADA
       ========================================== */
    .progress-bar-container {
        background: rgba(255, 255, 255, 0.05);
        height: 8px;
        border-radius: 999px;
        overflow: hidden;
        position: relative;
        margin-top: 12px;
    }

    .progress-bar-fill {
        height: 100%;
        background: linear-gradient(90deg, #6E00B3 0%, #9333EA 50%, #10b981 100%);
        transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 999px;
        position: relative;
        overflow: hidden;
    }

    /* Efeito shimmer na barra de progresso */
    .progress-bar-fill::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        bottom: 0;
        right: 0;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
        animation: shimmer 2s infinite;
    }

    @keyframes shimmer {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(100%); }
    }

    /* ==========================================
       BADGES E AVATARES
       ========================================== */
    .player-avatar {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        font-weight: 800;
        color: white;
        border: 2px solid rgba(255, 255, 255, 0.1);
        box-shadow: 0 4px 16px rgba(99, 102, 241, 0.3);
        flex-shrink: 0;
        transition: transform 0.3s ease;
    }

    .player-card:hover .player-avatar {
        transform: scale(1.1) rotate(5deg);
    }

    .position-badge {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        border: 1px solid;
    }

    .position-goleiro {
        background: rgba(251, 191, 36, 0.15);
        border-color: rgba(251, 191, 36, 0.4);
        color: #fbbf24;
    }

    .position-linha {
        background: rgba(59, 130, 246, 0.15);
        border-color: rgba(59, 130, 246, 0.4);
        color: #3b82f6;
    }

    /* ==========================================
       SEPARAÇÃO POR PAPÉIS
       ========================================== */
    .role-section {
        margin-bottom: 20px;
    }

    .role-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
        padding-bottom: 8px;
        border-bottom: 2px solid rgba(147, 51, 234, 0.3);
    }

    .role-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(147, 51, 234, 0.2);
        border: 1px solid rgba(147, 51, 234, 0.4);
    }

    /* ==========================================
       TOAST NOTIFICATIONS
       ========================================== */
    .toast {
        position: fixed;
        top: 100px;
        right: 24px;
        z-index: 50;
        background: rgba(13, 13, 18, 0.95);
        backdrop-filter: blur(20px);
        border-radius: 16px;
        padding: 16px 24px;
        border: 2px solid;
        box-shadow: 0 12px 40px rgba(0, 0, 0, 0.5);
        animation: slideInToast 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    @keyframes slideInToast {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    .toast.success {
        border-color: #10b981;
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.15) 0%, rgba(13, 13, 18, 0.95) 100%);
    }

    .toast.error {
        border-color: #ef4444;
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.15) 0%, rgba(13, 13, 18, 0.95) 100%);
    }

    /* ==========================================
       MOBILE RESPONSIVO
       ========================================== */
    @media (max-width: 768px) {
        .timer-container {
            width: 80px;
            height: 80px;
        }

        .timer-circle {
            width: 80px;
            height: 80px;
        }

        .timer-svg {
            width: 88px;
            height: 88px;
        }

        .timer-number {
            font-size: 1.8rem;
        }

        .pick-slot {
            width: 44px;
            height: 44px;
            font-size: 13px;
        }

        .turn-player-name {
            font-size: 1.5rem;
        }

        .team-zone {
            max-height: none;
        }
    }

    /* Botão Voltar ao Topo */
    .scroll-top-btn {
        position: fixed;
        bottom: 24px;
        right: 24px;
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s;
        box-shadow: 0 8px 24px rgba(99, 102, 241, 0.4);
        z-index: 40;
    }

    .scroll-top-btn.visible {
        opacity: 1;
        visibility: visible;
    }

    .scroll-top-btn:hover {
        transform: translateY(-4px) scale(1.1);
        box-shadow: 0 12px 32px rgba(99, 102, 241, 0.6);
    }
</style>

<!-- ==========================================
     1) CARD GRANDE DO TURNO ATUAL
     ========================================== -->
<div class="max-w-7xl mx-auto px-4 py-6">
    <div class="current-turn-card mb-6" id="current-turn-card">
        <div class="flex items-center justify-between flex-wrap gap-6">
            <!-- Informação do Turno -->
            <div class="flex-1">
                <p class="text-xs text-slate-400 uppercase tracking-[0.2em] font-bold mb-2">🎯 Turno Atual</p>
                <h2 class="turn-player-name mb-2" id="current-turn-text">Aguardando...</h2>
                <div class="flex items-center gap-3">
                    <span class="captain-badge" id="current-team-badge">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                        <span id="current-team-text">TIME</span>
                    </span>
                </div>
            </div>

            <!-- 4) TIMER CIRCULAR -->
            <div class="timer-container" id="pick-timer" style="display: none;">
                <svg class="timer-svg">
                    <defs>
                        <linearGradient id="gradientSafe" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" style="stop-color:#10b981;stop-opacity:1" />
                            <stop offset="100%" style="stop-color:#059669;stop-opacity:1" />
                        </linearGradient>
                        <linearGradient id="gradientWarning" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" style="stop-color:#fb923c;stop-opacity:1" />
                            <stop offset="100%" style="stop-color:#f59e0b;stop-opacity:1" />
                        </linearGradient>
                        <linearGradient id="gradientDanger" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" style="stop-color:#ef4444;stop-opacity:1" />
                            <stop offset="100%" style="stop-color:#dc2626;stop-opacity:1" />
                        </linearGradient>
                    </defs>
                    <circle class="timer-progress safe" id="timer-circle" cx="64" cy="64" r="58"
                            stroke-dasharray="364" stroke-dashoffset="0"></circle>
                </svg>
                <div class="timer-circle">
                    <div class="timer-number" id="timer-display">30</div>
                </div>
            </div>
        </div>

        <!-- Barra de Progresso -->
        <div class="mt-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm text-slate-400 font-bold uppercase tracking-wider">Progresso do Draft</span>
                <span class="text-sm text-white font-black"><span id="current-pick-num">0</span> / 8 PICKS</span>
            </div>
            <div class="progress-bar-container">
                <div class="progress-bar-fill" id="pick-progress-bar" style="width: 0%"></div>
            </div>
        </div>

        <!-- Timeline de Picks -->
        <div class="pick-timeline mt-4">
            <?php for ($i = 0; $i < 8; $i++): ?>
                <div id="pick-slot-<?= $i ?>" class="pick-slot">
                    <span id="pick-slot-initial-<?= $i ?>">-</span>
                </div>
            <?php endfor; ?>
        </div>
    </div>

    <!-- ==========================================
         2) ZONAS DE TIMES COM GLOW
         ========================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- TIME A - ZONA ROXA -->
        <div class="team-zone team-a-zone">
            <!-- Capitão A -->
            <div class="captain-card" id="captain-a-card">
                <div class="captain-badge team-a-badge mb-3">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                    </svg>
                    CAPITÃO TIME A
                </div>
                <div class="flex items-center gap-3 relative z-10">
                    <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-blue-600 to-blue-800 flex items-center justify-center text-xl font-black text-white border-3 border-blue-400/30 shadow-lg">
                        <span id="captain-a-initial">?</span>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-white" id="captain-a-name">-</h3>
                        <p class="text-sm text-blue-400 font-bold">TIME A</p>
                    </div>
                </div>
            </div>

            <h4 class="text-xs font-black text-blue-300 mb-3 uppercase tracking-[0.15em] flex items-center gap-2 relative z-10">
                <div class="w-3 h-3 rounded-full bg-blue-500 shadow-lg shadow-blue-500/50"></div>
                JOGADORES DO TIME A
            </h4>
            <div id="team-a-players" class="players-grid">
                <p class="text-sm text-slate-500 text-center py-6 col-span-2">Aguardando picks...</p>
            </div>
        </div>

        <!-- POOL DE JOGADORES -->
        <div class="team-zone">
            <h4 class="text-xs font-black text-white mb-3 uppercase tracking-[0.15em] flex items-center gap-2 relative z-10">
                <div class="w-3 h-3 rounded-full bg-cyan-500 shadow-lg shadow-cyan-500/50"></div>
                POOL DE JOGADORES
            </h4>

            <!-- Linhas -->
            <div class="role-section" id="pool-linhas-section">
                <div class="role-header">
                    <div class="role-icon">
                        <svg class="w-4 h-4 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                    <h5 class="text-sm font-black text-cyan-300 uppercase">Linha</h5>
                </div>
                <div id="pool-linhas" class="players-grid"></div>
            </div>

            <!-- Goleiros -->
            <div class="role-section" id="pool-goleiros-section">
                <div class="role-header">
                    <div class="role-icon">
                        <svg class="w-4 h-4 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <h5 class="text-sm font-black text-yellow-300 uppercase">Goleiros</h5>
                </div>
                <div id="pool-goleiros" class="players-grid"></div>
            </div>

            <div id="pool-empty" class="hidden">
                <p class="text-sm text-slate-500 text-center py-6 relative z-10">Todos foram escolhidos!</p>
            </div>
        </div>

        <!-- TIME B - ZONA VERMELHA -->
        <div class="team-zone team-b-zone">
            <!-- Capitão B -->
            <div class="captain-card" id="captain-b-card">
                <div class="captain-badge team-b-badge mb-3">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                    </svg>
                    CAPITÃO TIME B
                </div>
                <div class="flex items-center gap-3 relative z-10">
                    <div class="w-14 h-14 rounded-xl bg-gradient-to-br from-red-600 to-red-800 flex items-center justify-center text-xl font-black text-white border-3 border-red-400/30 shadow-lg">
                        <span id="captain-b-initial">?</span>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-white" id="captain-b-name">-</h3>
                        <p class="text-sm text-red-400 font-bold">TIME B</p>
                    </div>
                </div>
            </div>

            <h4 class="text-xs font-black text-red-300 mb-3 uppercase tracking-[0.15em] flex items-center gap-2 relative z-10">
                <div class="w-3 h-3 rounded-full bg-red-500 shadow-lg shadow-red-500/50"></div>
                JOGADORES DO TIME B
            </h4>
            <div id="team-b-players" class="players-grid">
                <p class="text-sm text-slate-500 text-center py-6 col-span-2">Aguardando picks...</p>
            </div>
        </div>
    </div>
</div>

<!-- Botão Voltar ao Topo -->
<button class="scroll-top-btn" id="scroll-top-btn" onclick="window.scrollTo({ top: 0, behavior: 'smooth' })">
    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
    </svg>
</button>

<script>
const draftId = <?= $draftId ?>;
const userId = <?= $userId ?>;
let isMyTurn = false;
let currentState = null;
let timerInterval = null;
let lastPickCount = 0;
let wasComplete = false;

// Audio Context
const audioCtx = new (window.AudioContext || window.webkitAudioContext)();

function playSound(type) {
    if (audioCtx.state === 'suspended') {
        audioCtx.resume();
    }

    const now = audioCtx.currentTime;

    if (type === 'timer_tick') {
        // Short high beep
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        
        osc.type = 'sine';
        osc.frequency.setValueAtTime(880, now); // A5
        osc.frequency.exponentialRampToValueAtTime(440, now + 0.1);
        
        gain.gain.setValueAtTime(0.1, now);
        gain.gain.exponentialRampToValueAtTime(0.01, now + 0.1);
        
        osc.start(now);
        osc.stop(now + 0.1);
    } else if (type === 'timer_alert') {
        // Urgent beep
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        
        osc.type = 'square';
        osc.frequency.setValueAtTime(880, now);
        
        gain.gain.setValueAtTime(0.1, now);
        gain.gain.exponentialRampToValueAtTime(0.01, now + 0.15);
        
        osc.start(now);
        osc.stop(now + 0.15);
    } else if (type === 'match_start') {
        // Victory fanfare
        const notes = [523.25, 659.25, 783.99, 1046.50, 1318.51, 1567.98]; // C major arpeggio extended
        notes.forEach((freq, i) => {
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            
            osc.type = 'triangle';
            osc.frequency.value = freq;
            
            gain.gain.setValueAtTime(0, now + i * 0.1);
            gain.gain.linearRampToValueAtTime(0.2, now + i * 0.1 + 0.05);
            gain.gain.exponentialRampToValueAtTime(0.01, now + i * 0.1 + 0.8);
            
            osc.start(now + i * 0.1);
            osc.stop(now + i * 0.1 + 0.8);
        });
    }
}

// Scroll to top button
window.addEventListener('scroll', () => {
    const btn = document.getElementById('scroll-top-btn');
    if (window.scrollY > 300) {
        btn.classList.add('visible');
    } else {
        btn.classList.remove('visible');
    }
});

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <div class="flex items-center gap-3">
            ${type === 'success'
                ? '<svg class="w-6 h-6 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
                : '<svg class="w-6 h-6 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
            }
            <p class="font-bold text-base ${type === 'success' ? 'text-green-300' : 'text-red-300'}">${message}</p>
        </div>
    `;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 4000);
}

function updateDraftUI() {
    fetch(`ajax.php?action=get_draft_state&draft_id=${draftId}`)
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                console.error('Draft error:', data.error);
                return;
            }

            currentState = data;
            isMyTurn = data.is_user_turn;

            // Detectar novo pick e mostrar toast
            if (data.current_pick > lastPickCount && lastPickCount > 0) {
                const lastPick = [...data.team_a, ...data.team_b][data.current_pick - 1];
                if (lastPick) {
                    const team = data.team_a.includes(lastPick) ? 'A' : 'B';
                    const teamColor = team === 'A' ? '🟣' : '🔴';
                    showToast(`${teamColor} ${lastPick.nickname} entrou no Time ${team}!`, 'success');
                }
            }
            lastPickCount = data.current_pick;

            // Update timer
            updateTimer(data.time_remaining, data.is_complete);

            // Update captains
            document.getElementById('captain-a-name').textContent = data.captain_a.nickname;
            document.getElementById('captain-b-name').textContent = data.captain_b.nickname;
            document.getElementById('captain-a-initial').textContent = data.captain_a.nickname.substring(0, 2).toUpperCase();
            document.getElementById('captain-b-initial').textContent = data.captain_b.nickname.substring(0, 2).toUpperCase();

            // Update turn header com classe do time
            const turnCard = document.getElementById('current-turn-card');
            const teamBadge = document.getElementById('current-team-badge');
            const teamText = document.getElementById('current-team-text');

            turnCard.classList.remove('team-a-turn', 'team-b-turn');
            teamBadge.classList.remove('team-a-badge', 'team-b-badge');

            if (data.is_complete) {
                if (!wasComplete) {
                    wasComplete = true;
                    playSound('match_start');
                    document.getElementById('current-turn-text').textContent = '✅ DRAFT COMPLETO!';
                    teamText.textContent = 'CONCLUÍDO';
                    setTimeout(() => {
                        window.location.href = `match.php?id=${data.match_id}`;
                    }, 2000);
                }
            } else {
                const pickerName = (data.current_team === 'A') ? data.captain_a.nickname : data.captain_b.nickname;
                document.getElementById('current-turn-text').textContent = pickerName;

                if (data.current_team === 'A') {
                    turnCard.classList.add('team-a-turn');
                    teamBadge.classList.add('team-a-badge');
                    teamText.textContent = 'TIME A';
                } else {
                    turnCard.classList.add('team-b-turn');
                    teamBadge.classList.add('team-b-badge');
                    teamText.textContent = 'TIME B';
                }
            }

            // Update progress
            document.getElementById('current-pick-num').textContent = data.current_pick;
            const progress = (data.current_pick / data.total_picks) * 100;
            document.getElementById('pick-progress-bar').style.width = `${progress}%`;

            // Update pick timeline
            for (let i = 0; i < 8; i++) {
                const slot = document.getElementById(`pick-slot-${i}`);
                const initial = document.getElementById(`pick-slot-initial-${i}`);
                const team = data.pick_order[i];

                slot.className = 'pick-slot';

                if (i < data.current_pick) {
                    // Completed pick
                    slot.classList.add('completed');

                    if (team === 'A') {
                        slot.classList.add('team-a');
                    } else {
                        slot.classList.add('team-b');
                    }

                    const pickedPlayer = [...data.team_a, ...data.team_b][i];
                    if (pickedPlayer) {
                        initial.textContent = pickedPlayer.nickname.substring(0, 2).toUpperCase();
                    }
                } else if (i === data.current_pick) {
                    // Current pick - PULSO INTENSO
                    slot.classList.add('current');
                    initial.textContent = team;
                } else {
                    // Future pick
                    initial.textContent = team;
                }
            }

            // Update pool and teams
            renderPool(data.pool);
            renderTeam('team-a-players', data.team_a);
            renderTeam('team-b-players', data.team_b);

            // Highlight active captain
            const captainACard = document.getElementById('captain-a-card');
            const captainBCard = document.getElementById('captain-b-card');

            captainACard.classList.remove('active-picking');
            captainBCard.classList.remove('active-picking');

            if (!data.is_complete && data.current_team === 'A') {
                captainACard.classList.add('active-picking');
            } else if (!data.is_complete && data.current_team === 'B') {
                captainBCard.classList.add('active-picking');
            }
        })
        .catch(err => console.error('Error fetching draft:', err));
}

function renderPool(players) {
    const linhasContainer = document.getElementById('pool-linhas');
    const goleirosContainer = document.getElementById('pool-goleiros');
    const emptyEl = document.getElementById('pool-empty');
    const linhasSection = document.getElementById('pool-linhas-section');
    const goleirosSection = document.getElementById('pool-goleiros-section');

    if (!players || players.length === 0) {
        linhasSection.classList.add('hidden');
        goleirosSection.classList.add('hidden');
        emptyEl.classList.remove('hidden');
        return;
    }

    emptyEl.classList.add('hidden');

    const linhas = players.filter(p => p.position !== 'Goleiro');
    const goleiros = players.filter(p => p.position === 'Goleiro');

    if (linhas.length > 0) {
        linhasSection.classList.remove('hidden');
        linhasContainer.innerHTML = '';
        linhas.forEach(player => {
            const card = createPlayerCard(player, true);
            linhasContainer.appendChild(card);
        });
    } else {
        linhasSection.classList.add('hidden');
    }

    if (goleiros.length > 0) {
        goleirosSection.classList.remove('hidden');
        goleirosContainer.innerHTML = '';
        goleiros.forEach(player => {
            const card = createPlayerCard(player, true);
            goleirosContainer.appendChild(card);
        });
    } else {
        goleirosSection.classList.add('hidden');
    }
}

function renderTeam(containerId, players) {
    const container = document.getElementById(containerId);

    if (players.length === 0) {
        container.innerHTML = '<p class="text-sm text-slate-500 text-center py-6 col-span-2">Aguardando picks...</p>';
        container.className = 'players-grid';
        return;
    }

    container.innerHTML = '';
    container.className = 'players-grid';

    players.forEach(player => {
        const card = createPlayerCard(player, false);
        container.appendChild(card);
    });
}

function createPlayerCard(player, isSelectable) {
    const div = document.createElement('div');
    div.className = `player-card ${!isSelectable || !isMyTurn ? 'disabled' : ''}`;

    const isGoalkeeper = player.position === 'Goleiro';
    const positionClass = isGoalkeeper ? 'position-goleiro' : 'position-linha';
    const positionText = player.position || 'Flex';

    div.innerHTML = `
        <div class="flex items-center gap-3">
            <div class="player-avatar">
                ${player.nickname.substring(0, 2).toUpperCase()}
            </div>
            <div class="flex-1 min-w-0">
                <h4 class="text-base font-black text-white truncate mb-1">${player.nickname}</h4>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="position-badge ${positionClass}">
                        ${isGoalkeeper ? '🧤' : '⚽'} ${positionText}
                    </span>
                </div>
            </div>
        </div>
    `;

    if (isSelectable && isMyTurn) {
        div.style.cursor = 'pointer';
        div.onclick = () => {
            // Adiciona animação de movimento
            div.classList.add('moving');
            setTimeout(() => div.classList.remove('moving'), 600);
            pickPlayer(player.id, player);
        };
    }

    return div;
}

function pickPlayer(playerId, player) {
    if (!isMyTurn) {
        showToast('❌ Não é sua vez de escolher!', 'error');
        return;
    }

    showPickModal(playerId, player);
}

function showPickModal(playerId, player) {
    const team = currentState.current_team;
    const teamName = team === 'A' ? 'Time A (Roxo)' : 'Time B (Vermelho)';
    const teamColor = team === 'A' ? 'blue' : 'red';
    const teamGradient = team === 'A'
        ? 'linear-gradient(135deg, #6E00B3, #9333EA)'
        : 'linear-gradient(135deg, #DC2626, #F97316)';

    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black/90 backdrop-blur-md flex items-center justify-center z-50 p-4';
    modal.style.animation = 'fadeIn 0.2s ease-out';

    modal.innerHTML = `
        <div class="bg-gradient-to-br from-zinc-900 to-zinc-950 rounded-3xl border-3 w-full max-w-md shadow-2xl overflow-hidden"
             style="border-image: ${teamGradient} 1; animation: modalSlideIn 0.3s cubic-bezier(0.4, 0, 0.2, 1);">
            <div class="p-6 border-b border-white/10 relative overflow-hidden">
                <div class="absolute inset-0" style="background: ${teamGradient}; opacity: 0.15;"></div>
                <div class="relative z-10">
                    <h3 class="text-2xl font-black text-white mb-1">⚡ CONFIRMAR PICK</h3>
                    <p class="text-sm text-slate-300 font-bold">Escolher para ${teamName}</p>
                </div>
            </div>
            <div class="p-6">
                <div class="flex items-center gap-4 p-5 rounded-2xl mb-6 relative overflow-hidden" style="border: 2px solid ${team === 'A' ? '#9333EA' : '#EF4444'};">
                    <div class="absolute inset-0" style="background: ${teamGradient}; opacity: 0.15;"></div>
                    <div class="w-20 h-20 rounded-2xl flex items-center justify-center text-3xl font-black text-white shadow-2xl relative z-10"
                         style="background: ${teamGradient};">
                        ${(player?.nickname || '?').substring(0, 2).toUpperCase()}
                    </div>
                    <div class="flex-1 relative z-10">
                        <h4 class="text-xl font-black text-white mb-1">${player?.nickname || 'Jogador'}</h4>
                        <p class="font-bold text-base" style="color: ${team === 'A' ? '#c084fc' : '#fb923c'};">${player?.position || 'Flex'}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <button id="pick-modal-cancel" class="flex-1 px-6 py-3 rounded-xl border-2 border-slate-600 text-slate-300 hover:bg-slate-800 transition font-bold text-base">
                        CANCELAR
                    </button>
                    <button id="pick-modal-confirm" class="flex-1 px-6 py-3 rounded-xl text-white font-black transition shadow-xl hover:shadow-2xl text-base transform hover:scale-105"
                            style="background: ${teamGradient};">
                        ✓ CONFIRMAR
                    </button>
                </div>
            </div>
        </div>
    `;

    document.body.appendChild(modal);

    const close = () => modal.remove();
    modal.querySelector('#pick-modal-cancel').onclick = close;
    modal.onclick = (e) => { if (e.target === modal) close(); };

    modal.querySelector('#pick-modal-confirm').onclick = () => {
        fetch('ajax.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=make_pick&draft_id=${draftId}&player_id=${playerId}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                close();
                updateDraftUI();
            } else {
                close();
                showToast('❌ Erro: ' + (data.error || 'Erro desconhecido'), 'error');
            }
        })
        .catch(err => {
            console.error('Pick error:', err);
            close();
            showToast('❌ Erro ao fazer pick. Tente novamente.', 'error');
        });
    };
}


// 4) TIMER CIRCULAR COM ANIMAÇÃO
function updateTimer(timeRemaining, isComplete) {
    const timerElement = document.getElementById('pick-timer');
    const timerDisplay = document.getElementById('timer-display');
    const timerCircle = document.getElementById('timer-circle');

    if (timerInterval) {
        clearInterval(timerInterval);
        timerInterval = null;
    }

    if (isComplete || timeRemaining === null || timeRemaining === undefined) {
        timerElement.style.display = 'none';
        return;
    }

    timerElement.style.display = 'block';

    let remaining = Math.ceil(timeRemaining);
    const totalTime = 30;
    const circumference = 2 * Math.PI * 58; // raio 58

    timerCircle.style.strokeDasharray = circumference;

    const updateDisplay = () => {
        if (remaining <= 0) {
            timerDisplay.textContent = '0';
            timerDisplay.classList.add('danger');
            timerCircle.classList.remove('safe', 'warning');
            timerCircle.classList.add('danger');
            timerCircle.style.strokeDashoffset = circumference;
            clearInterval(timerInterval);
            setTimeout(updateDraftUI, 500);
            return;
        }

        timerDisplay.textContent = remaining;

        // Audio ticks
        if (remaining <= 10 && remaining > 5) {
            playSound('timer_tick');
        } else if (remaining <= 5) {
            playSound('timer_alert');
        }

        // Calcula o progresso do círculo
        const progress = remaining / totalTime;
        const offset = circumference - (progress * circumference);
        timerCircle.style.strokeDashoffset = offset;

        // Muda cor baseado no tempo
        timerDisplay.classList.remove('warning', 'danger');
        timerCircle.classList.remove('safe', 'warning', 'danger');

        if (remaining <= 5) {
            timerDisplay.classList.add('danger');
            timerCircle.classList.add('danger');
        } else if (remaining <= 10) {
            timerDisplay.classList.add('warning');
            timerCircle.classList.add('warning');
        } else {
            timerCircle.classList.add('safe');
        }

        remaining--;
    };

    updateDisplay();
    timerInterval = setInterval(updateDisplay, 1000);
}

// CSS para animações adicionais
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    @keyframes modalSlideIn {
        from { transform: scale(0.9) translateY(-20px); opacity: 0; }
        to { transform: scale(1) translateY(0); opacity: 1; }
    }
`;
document.head.appendChild(style);

// Poll every 2 seconds
setInterval(updateDraftUI, 2000);
updateDraftUI();
</script>

<?php include '../includes/footer.php'; ?>
