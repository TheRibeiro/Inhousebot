<?php
// config/autoload.php

// 1. Carregar Configurações Básicas
require_once __DIR__ . '/config.php';

// 2. Configurar Logs de Erro
$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}
ini_set('display_errors', 0); // Não mostrar erros na tela em produção (ajuste conforme necessidade)
ini_set('log_errors', 1);
ini_set('error_log', $logDir . '/error.log');
error_reporting(E_ALL);

// 3. Configurar Sessão (24 horas)
$sessionDir = __DIR__ . '/../sessions';
if (!is_dir($sessionDir)) {
    mkdir($sessionDir, 0755, true);
}

// Definir tempo de vida da sessão (24 horas = 86400 segundos)
ini_set('session.gc_maxlifetime', 86400);
ini_set('session.cookie_lifetime', 86400);
session_save_path($sessionDir);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 4. Autoloader de Classes
spl_autoload_register(function ($class) {
    // Proteção contra Directory Traversal
    $class = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $class);
    $file = __DIR__ . '/../classes/' . $class . '.php';

    if (file_exists($file)) {
        require_once $file;
    } else {
        $msg = "Erro Fatal: Classe '$class' não encontrada em $file";
        error_log($msg);
        // Opcional: die($msg);
    }
});

// 5. Carregar Banco de Dados (Disponibiliza $pdo globalmente)
require_once __DIR__ . '/database.php';
