<?php
// Configurações Globais
define('APP_NAME', 'Inhouse Rematch');
define('APP_URL', 'https://inhouse.blaidds.com'); // Ajuste conforme a hospedagem
define('GEMINI_API_KEY', 'AIzaSyAFywIPcwRmg0WujHakGoS2XnQvgbPPhRo'); // Chave do OCR

// Configurações de Banco de Dados
define('DB_HOST', 'localhost');
define('DB_NAME', 'blaiddsc_inhouse');
define('DB_USER', 'blaiddsc_Maneiro');
define('DB_PASS', 'Blaidds@4321');
define('DB_CHARSET', 'utf8mb4');

// ============================================================
// CONFIGURAÇÕES DO DISCORD
// ============================================================

// Discord Bot (Webhook - suas configurações originais)
putenv('DISCORD_WEBHOOK_URL=https://dsbot-production-0456.up.railway.app');
putenv('DISCORD_WEBHOOK_SECRET=uma_chave_bem_forte');
putenv('DISCORD_BOT_ENABLED=true'); // ou false para desligar

// Discord OAuth2 (Login com Discord - NOVAS configurações)
// IMPORTANTE: Estas são para OAuth2 (login no site), diferentes do bot!
// Você precisa criar uma aplicação OAuth2 no Discord Developer Portal
// e preencher com suas credenciais reais:
putenv('DISCORD_OAUTH_CLIENT_ID=seu_client_id_oauth_aqui');
putenv('DISCORD_OAUTH_CLIENT_SECRET=seu_client_secret_oauth_aqui');

// Define as constantes para uso no código
define('DISCORD_CLIENT_ID', getenv('DISCORD_OAUTH_CLIENT_ID') ?: '');
define('DISCORD_CLIENT_SECRET', getenv('DISCORD_OAUTH_CLIENT_SECRET') ?: '');
define('DISCORD_REDIRECT_URI', APP_URL . '/auth_discord.php?action=callback');

// ============================================================
// NOTA: Discord Bot vs Discord OAuth2
// ============================================================
// São coisas DIFERENTES:
//
// 1. DISCORD BOT (webhook) - suas configs originais mantidas:
//    - DISCORD_WEBHOOK_URL
//    - DISCORD_WEBHOOK_SECRET
//    - DISCORD_BOT_ENABLED
//    - Usado pelo seu bot Discord que já existe
//
// 2. DISCORD OAUTH2 (novo) - configs que você precisa adicionar:
//    - DISCORD_OAUTH_CLIENT_ID (Client ID da aplicação OAuth2)
//    - DISCORD_OAUTH_CLIENT_SECRET (Client Secret da aplicação OAuth2)
//    - Usado para login com Discord no site
//
// Ambos funcionam juntos sem conflito!
// ============================================================

// Timezone
date_default_timezone_set('America/Sao_Paulo');

// Error Reporting (Desativar em produção)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Session handling moved to autoload.php

// Helper Functions
function isLoggedIn()
{
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

function getCurrentUser()
{
    if (!isLoggedIn())
        return null;
    return [
        'id' => $_SESSION['user_id'],
        'nickname' => $_SESSION['nickname'],
        'is_admin' => $_SESSION['is_admin'] ?? false
    ];
}

function redirect($path)
{
    // Se o path não começar com http, assume relativo ao APP_URL ou raiz
    if (!preg_match('/^http/', $path)) {
        // Remove leading slash to avoid double slash if APP_URL has trailing slash
        $path = ltrim($path, '/');
        header("Location: " . APP_URL . '/' . $path);
    } else {
        header("Location: " . $path);
    }
    exit;
}

function jsonResponse($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
