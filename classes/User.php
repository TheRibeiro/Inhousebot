<?php

class User
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // --- SEUS MÉTODOS ORIGINAIS (MANTIDOS) ---

    public function create($nickname, $email, $password)
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("INSERT INTO users (nickname, email, password_hash) VALUES (?, ?, ?)");
        try {
            $stmt->execute([$nickname, $email, $hash]);
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            return false; // Provavelmente email duplicado
        }
    }

    public function findByEmail($email)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function findById($id)
    {
        $stmt = $this->pdo->prepare("SELECT id, nickname, email, is_admin, avatar, position, bio, twitter_url, instagram_url, twitch_url, youtube_url, discord_tag, mmr, created_at FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function updateAvatar($userId, $avatarPath)
    {
        $stmt = $this->pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
        return $stmt->execute([$avatarPath, $userId]);
    }

    // --- NOVOS MÉTODOS ADICIONADOS PARA O RESET DE SENHA ---

    /**
     * 1. Salva o token no banco para o email informado
     */
    public function storeResetToken($email, $token)
    {
        // Define expiração para 1 hora a partir de agora
        $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $stmt = $this->pdo->prepare("UPDATE users SET reset_token = ?, reset_expira = ? WHERE email = ?");
        return $stmt->execute([$token, $expira, $email]);
    }

    /**
     * 2. Busca os dados do usuário usando o token
     */
    public function findByResetToken($token)
    {
        $stmt = $this->pdo->prepare("SELECT id, nickname, email, reset_expira FROM users WHERE reset_token = ?");
        $stmt->execute([$token]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * 3. Atualiza a senha final e remove o token usado
     */
    public function updatePasswordAfterReset($id, $newPassword)
    {
        // Cria o hash da nova senha
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);

        // Atualiza a senha e limpa os campos de token para segurança
        $stmt = $this->pdo->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_expira = NULL WHERE id = ?");
        return $stmt->execute([$hash, $id]);
    }

    // --- MÉTODOS PARA GERENCIAMENTO DE PERFIL COMPLETO ---

    /**
     * Atualiza informações do perfil do usuário
     */
    public function updateProfile($userId, $data)
    {
        $fields = [];
        $values = [];

        // Campos permitidos para atualização
        $allowedFields = ['nickname', 'position', 'bio', 'twitter_url', 'instagram_url', 'twitch_url', 'youtube_url', 'discord_tag'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $values[] = $userId;
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute($values);
    }

    /**
     * Atualiza apenas a posição do jogador
     */
    public function updatePosition($userId, $position)
    {
        $validPositions = ['Goleiro', 'Fixo', 'Ala Def', 'Ala Of', 'Pivo'];

        if (!in_array($position, $validPositions)) {
            return false;
        }

        $stmt = $this->pdo->prepare("UPDATE users SET position = ? WHERE id = ?");
        return $stmt->execute([$position, $userId]);
    }

    /**
     * Busca perfil completo do usuário
     */
    public function getFullProfile($userId)
    {
        $stmt = $this->pdo->prepare("
            SELECT
                id, nickname, email, avatar, position, bio,
                twitter_url, instagram_url, twitch_url, youtube_url, discord_tag,
                mmr, is_admin, created_at,
                discord_id, discord_username, discord_avatar, discord_linked_at
            FROM users
            WHERE id = ?
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // --- MÉTODOS PARA AUTENTICAÇÃO VIA DISCORD ---

    /**
     * Busca usuário pelo Discord ID
     *
     * @param string $discordId ID único do Discord
     * @return array|false Dados do usuário ou false se não encontrado
     */
    public function findByDiscordId($discordId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE discord_id = ?");
        $stmt->execute([$discordId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Cria um novo usuário via Discord
     *
     * Este usuário é criado com dados provisórios e precisa completar
     * o cadastro (definir nickname) antes de usar o sistema completamente.
     *
     * @param string $discordId ID do Discord
     * @param string $discordUsername Username do Discord
     * @param string $discordAvatar URL do avatar do Discord
     * @param string $email Email do Discord (pode ser null)
     * @return int|false ID do usuário criado ou false em caso de erro
     */
    public function createFromDiscord($discordId, $discordUsername, $discordAvatar = null, $email = null)
    {
        // Gera valores provisórios para campos obrigatórios
        $tempNickname = 'discord_' . substr($discordId, -8); // Provisório até completar cadastro
        $tempEmail = $email ?: "discord_{$discordId}@temp.local"; // Email temporário se não vier do Discord
        $tempPassword = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT); // Senha aleatória

        $stmt = $this->pdo->prepare("
            INSERT INTO users
            (nickname, email, password_hash, discord_id, discord_username, discord_avatar, discord_linked_at, avatar)
            VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)
        ");

        try {
            $stmt->execute([
                $tempNickname,
                $tempEmail,
                $tempPassword,
                $discordId,
                $discordUsername,
                $discordAvatar,
                $discordAvatar // Usa o avatar do Discord como avatar padrão
            ]);
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Erro ao criar usuário via Discord: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Vincula uma conta Discord a um usuário existente
     *
     * @param int $userId ID do usuário no sistema
     * @param string $discordId ID do Discord
     * @param string $discordUsername Username do Discord
     * @param string $discordAvatar URL do avatar do Discord
     * @return bool True se vinculou com sucesso, false caso contrário
     */
    public function linkDiscord($userId, $discordId, $discordUsername, $discordAvatar = null)
    {
        // Verifica se o Discord ID já está vinculado a outra conta
        $existing = $this->findByDiscordId($discordId);
        if ($existing && $existing['id'] != $userId) {
            return false; // Discord já vinculado a outra conta
        }

        $stmt = $this->pdo->prepare("
            UPDATE users
            SET discord_id = ?,
                discord_username = ?,
                discord_avatar = ?,
                avatar = COALESCE(?, avatar),
                discord_linked_at = NOW()
            WHERE id = ?
        ");

        return $stmt->execute([$discordId, $discordUsername, $discordAvatar, $discordAvatar, $userId]);
    }

    /**
     * Remove a vinculação do Discord de um usuário
     *
     * @param int $userId ID do usuário
     * @return bool True se desvinculou com sucesso
     */
    public function unlinkDiscord($userId)
    {
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET discord_id = NULL,
                discord_username = NULL,
                discord_avatar = NULL,
                discord_linked_at = NULL
            WHERE id = ?
        ");

        return $stmt->execute([$userId]);
    }

    /**
     * Completa o cadastro de um usuário criado via Discord
     *
     * @param int $userId ID do usuário
     * @param string $nickname Nickname escolhido pelo usuário
     * @param string $email Email válido (opcional, se quiser atualizar)
     * @return bool True se atualizou com sucesso
     */
    public function completeDiscordRegistration($userId, $nickname, $email = null, $position = null)
    {
        // Verifica se o nickname já está em uso
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE nickname = ? AND id != ?");
        $stmt->execute([$nickname, $userId]);
        if ($stmt->fetch()) {
            return false; // Nickname já em uso
        }

        // Atualiza nickname e demais campos informados
        $fields = ['nickname = ?'];
        $params = [$nickname];

        if ($email) {
            $fields[] = 'email = ?';
            $params[] = $email;
        }
        if ($position) {
            $fields[] = 'position = ?';
            $params[] = $position;
        }

        $params[] = $userId;
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Verifica se um usuário precisa completar o cadastro
     *
     * @param int $userId ID do usuário
     * @return bool True se precisa completar, false se já está completo
     */
    public function needsToCompleteRegistration($userId)
    {
        $user = $this->findById($userId);
        if (!$user) {
            return false;
        }

        // Se o nickname começa com 'discord_', é provisório
        return strpos($user['nickname'], 'discord_') === 0;
    }

    /**
     * Verifica se um usuário pode desvincular o Discord
     *
     * Só pode desvincular se tiver outra forma de login (senha válida)
     *
     * @param int $userId ID do usuário
     * @return bool True se pode desvincular
     */
    public function canUnlinkDiscord($userId)
    {
        $user = $this->findById($userId);
        if (!$user) {
            return false;
        }

        // Se foi criado via Discord e nunca definiu senha própria,
        // a senha será um hash aleatório. Verificamos se o email não é temporário.
        return !str_contains($user['email'], '@temp.local');
    }
}
