<?php
require_once '../config/autoload.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userModel = new User($pdo);

    if ($action === 'login') {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        $user = $userModel->findByEmail($email);

        if ($user && password_verify($password, $user['password_hash'])) {
            Auth::login($user);
            redirect('queue.php');
        } else {
            redirect('login.php?error=invalid_credentials');
        }
    } elseif ($action === 'register') {
        $nickname = trim($_POST['nickname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $position = $_POST['position'] ?? '';
        $allowedPositions = ['Goleiro', 'Fixo', 'Ala Def', 'Ala Of', 'Pivo'];

        // Validação básica
        if (empty($nickname) || empty($email) || empty($password)) {
            redirect('register.php?error=missing_fields');
        }
        if (strlen($nickname) < 3 || strlen($nickname) > 50) {
            redirect('register.php?error=invalid_name');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            redirect('register.php?error=invalid_email');
        }
        if (!empty($position) && !in_array($position, $allowedPositions, true)) {
            $position = null;
        }

        // Tentar criar
        if ($userModel->create($nickname, $email, $password)) {
            // Login automático após registro
            $user = $userModel->findByEmail($email);
            Auth::login($user);
            if ($position) {
                $userModel->updatePosition($user['id'], $position);
            }
            redirect('queue.php');
        } else {
            redirect('register.php?error=registration_failed');
        }
    } elseif ($action === 'logout') {
        Auth::logout();
    }
}
