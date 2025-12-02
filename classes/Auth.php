<?php

class Auth
{
    public static function login($user)
    {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nickname'] = $user['nickname'];
        $_SESSION['is_admin'] = $user['is_admin'];
        // Usa avatar salvo ou o do Discord como fallback
        $_SESSION['avatar'] = $user['avatar'] ?? ($user['discord_avatar'] ?? null);
        $_SESSION['logged_in'] = true;
    }

    public static function logout()
    {
        session_destroy();
        header("Location: index.php");
        exit;
    }

    public static function check()
    {
        if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
            header("Location: index.php?error=auth_required");
            exit;
        }
    }

    public static function id()
    {
        return $_SESSION['user_id'] ?? null;
    }

    public static function user()
    {
        return [
            'id' => $_SESSION['user_id'] ?? null,
            'nickname' => $_SESSION['nickname'] ?? null,
            'is_admin' => $_SESSION['is_admin'] ?? false
        ];
    }

    public static function isAdmin()
    {
        return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
    }
}
