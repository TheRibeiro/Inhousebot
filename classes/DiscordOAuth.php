<?php

/**
 * DiscordOAuth - Gerencia autenticação OAuth2 com Discord
 *
 * Esta classe implementa o fluxo completo de OAuth2 do Discord:
 * 1. Geração da URL de autorização
 * 2. Troca do código por access token
 * 3. Busca de dados do usuário Discord
 *
 * Documentação oficial: https://discord.com/developers/docs/topics/oauth2
 */
class DiscordOAuth
{
    private $clientId;
    private $clientSecret;
    private $redirectUri;

    // URLs da API do Discord
    const AUTHORIZE_URL = 'https://discord.com/api/oauth2/authorize';
    const TOKEN_URL = 'https://discord.com/api/oauth2/token';
    const USER_URL = 'https://discord.com/api/users/@me';

    public function __construct($clientId, $clientSecret, $redirectUri)
    {
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->redirectUri = $redirectUri;
    }

    /**
     * Gera a URL de autorização do Discord
     *
     * @param string $state Token CSRF para segurança
     * @return string URL para redirecionar o usuário
     */
    public function getAuthorizationUrl($state = null)
    {
        if ($state === null) {
            $state = bin2hex(random_bytes(16));
        }

        // Salva o state na sessão para validar depois
        $_SESSION['discord_oauth_state'] = $state;

        $params = [
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'response_type' => 'code',
            'scope' => 'identify email', // Permissões necessárias
            'state' => $state
        ];

        return self::AUTHORIZE_URL . '?' . http_build_query($params);
    }

    /**
     * Troca o código de autorização por um access token
     *
     * @param string $code Código recebido do Discord
     * @return array|false Token data ou false em caso de erro
     */
    public function getAccessToken($code)
    {
        $data = [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->redirectUri
        ];

        $ch = curl_init(self::TOKEN_URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            error_log("Discord OAuth Error: Failed to get access token. HTTP {$httpCode}");
            return false;
        }

        return json_decode($response, true);
    }

    /**
     * Busca informações do usuário Discord usando o access token
     *
     * @param string $accessToken Token de acesso
     * @return array|false Dados do usuário ou false em caso de erro
     */
    public function getUserInfo($accessToken)
    {
        $ch = curl_init(self::USER_URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            error_log("Discord OAuth Error: Failed to get user info. HTTP {$httpCode}");
            return false;
        }

        return json_decode($response, true);
    }

    /**
     * Fluxo completo: troca código por token e busca dados do usuário
     *
     * @param string $code Código de autorização do Discord
     * @return array|false Dados do usuário ou false em caso de erro
     */
    public function handleCallback($code)
    {
        // 1. Troca código por access token
        $tokenData = $this->getAccessToken($code);
        if (!$tokenData || !isset($tokenData['access_token'])) {
            return false;
        }

        // 2. Busca dados do usuário
        $userData = $this->getUserInfo($tokenData['access_token']);
        if (!$userData) {
            return false;
        }

        return $userData;
    }

    /**
     * Valida o state recebido do Discord (proteção CSRF)
     *
     * @param string $state State recebido na URL
     * @return bool True se válido, false caso contrário
     */
    public function validateState($state)
    {
        if (!isset($_SESSION['discord_oauth_state'])) {
            return false;
        }

        $valid = $_SESSION['discord_oauth_state'] === $state;

        // Remove o state da sessão após validação
        unset($_SESSION['discord_oauth_state']);

        return $valid;
    }

    /**
     * Gera a URL do avatar do Discord
     *
     * @param string $userId ID do usuário Discord
     * @param string $avatarHash Hash do avatar
     * @return string|null URL do avatar ou null
     */
    public static function getAvatarUrl($userId, $avatarHash)
    {
        if (empty($avatarHash)) {
            return null;
        }

        $extension = (strpos($avatarHash, 'a_') === 0) ? 'gif' : 'png';
        return "https://cdn.discordapp.com/avatars/{$userId}/{$avatarHash}.{$extension}?size=256";
    }
}
