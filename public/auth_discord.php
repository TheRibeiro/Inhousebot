<?php
/**
 * auth_discord.php - Endpoints de autenticação via Discord
 *
 * Endpoints disponíveis:
 * - /auth_discord.php?action=login         -> Redireciona para autorização Discord
 * - /auth_discord.php?action=callback      -> Callback OAuth (recebe code do Discord)
 * - /auth_discord.php?action=link          -> Vincula Discord a conta existente
 * - /auth_discord.php?action=unlink        -> Remove vinculação Discord
 */

require_once '../config/autoload.php';

// Verifica se as configurações do Discord estão definidas
if (!defined('DISCORD_CLIENT_ID') || !defined('DISCORD_CLIENT_SECRET') || !defined('DISCORD_REDIRECT_URI')) {
    die('Erro: Configurações do Discord não definidas. Configure as variáveis DISCORD_CLIENT_ID, DISCORD_CLIENT_SECRET e DISCORD_REDIRECT_URI no config.php');
}

$action = $_GET['action'] ?? '';
$userModel = new User($pdo);
$discord = new DiscordOAuth(DISCORD_CLIENT_ID, DISCORD_CLIENT_SECRET, DISCORD_REDIRECT_URI);

/**
 * ACTION: login
 * Inicia o fluxo OAuth do Discord para login
 */
if ($action === 'login') {
    // Marca que é um login (não vinculação)
    $_SESSION['discord_intent'] = 'login';

    // Redireciona para autorização Discord
    $authUrl = $discord->getAuthorizationUrl();
    header("Location: $authUrl");
    exit;
}

/**
 * ACTION: link
 * Inicia o fluxo OAuth do Discord para vincular a uma conta existente
 */
if ($action === 'link') {
    // Usuário precisa estar logado para vincular
    if (!isset($_SESSION['user_id'])) {
        redirect('login.php?error=not_logged_in');
    }

    // Marca que é uma vinculação (não login)
    $_SESSION['discord_intent'] = 'link';

    // Redireciona para autorização Discord
    $authUrl = $discord->getAuthorizationUrl();
    header("Location: $authUrl");
    exit;
}

/**
 * ACTION: callback
 * Recebe o callback do Discord após autorização
 */
if ($action === 'callback') {
    $code = $_GET['code'] ?? null;
    $state = $_GET['state'] ?? null;
    $error = $_GET['error'] ?? null;

    // Verifica se houve erro na autorização
    if ($error) {
        redirect('login.php?error=discord_' . urlencode($error));
    }

    // Valida o code
    if (!$code) {
        redirect('login.php?error=discord_no_code');
    }

    // Valida o state (proteção CSRF)
    if (!$discord->validateState($state)) {
        redirect('login.php?error=discord_invalid_state');
    }

    // Obtém dados do usuário Discord
    $discordUser = $discord->handleCallback($code);
    if (!$discordUser) {
        redirect('login.php?error=discord_fetch_failed');
    }

    $discordId = $discordUser['id'];
    $discordUsername = $discordUser['username'];
    $discordGlobalName = $discordUser['global_name'] ?? $discordUsername;
    $discordEmail = $discordUser['email'] ?? null;
    $discordAvatarUrl = DiscordOAuth::getAvatarUrl($discordId, $discordUser['avatar'] ?? '');

    // Verifica a intenção: login ou vinculação
    $intent = $_SESSION['discord_intent'] ?? 'login';
    unset($_SESSION['discord_intent']);

    /**
     * FLUXO 1: VINCULAÇÃO (usuário já está logado)
     */
    if ($intent === 'link') {
        if (!isset($_SESSION['user_id'])) {
            redirect('login.php?error=session_expired');
        }

        $currentUserId = $_SESSION['user_id'];

        // Tenta vincular
        $linked = $userModel->linkDiscord($currentUserId, $discordId, $discordUsername, $discordAvatarUrl);

        if ($linked) {
            // Sucesso
            $_SESSION['avatar'] = $discordAvatarUrl;
            redirect('profile.php?success=discord_linked');
        } else {
            // Discord já vinculado a outra conta
            redirect('profile.php?error=discord_already_linked');
        }
    }

    /**
     * FLUXO 2: LOGIN (usuário não está logado)
     */
    if ($intent === 'login') {
        // Verifica se já existe uma conta com este Discord ID
        $existingUser = $userModel->findByDiscordId($discordId);

        if ($existingUser) {
            // JÁ EXISTE - Faz login
            Auth::login($existingUser);

            // Verifica se precisa completar cadastro
            if ($userModel->needsToCompleteRegistration($existingUser['id'])) {
                redirect('complete_registration.php');
            } else {
                redirect('index.php');
            }
        } else {
            // NÃO EXISTE - Cria nova conta
            $userId = $userModel->createFromDiscord($discordId, $discordUsername, $discordAvatarUrl, $discordEmail);

            if (!$userId) {
                redirect('login.php?error=discord_create_failed');
            }

            // Faz login automático
            $newUser = $userModel->findById($userId);
            Auth::login($newUser);

            // Redireciona para completar cadastro
            redirect('complete_registration.php');
        }
    }
}

/**
 * ACTION: unlink
 * Remove vinculação do Discord (somente via POST por segurança)
 */
if ($action === 'unlink' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Usuário precisa estar logado
    if (!isset($_SESSION['user_id'])) {
        redirect('login.php?error=not_logged_in');
    }

    $userId = $_SESSION['user_id'];

    // Verifica se pode desvincular
    if (!$userModel->canUnlinkDiscord($userId)) {
        redirect('profile.php?error=cannot_unlink_discord');
    }

    // Desvincula
    $unlinked = $userModel->unlinkDiscord($userId);

    if ($unlinked) {
        redirect('profile.php?success=discord_unlinked');
    } else {
        redirect('profile.php?error=unlink_failed');
    }
}

// Se chegou aqui, ação inválida
redirect('login.php?error=invalid_action');
