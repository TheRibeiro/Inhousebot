<?php
require_once 'config.php';

try {
    // Garanta que no seu config.php a constante DB_CHARSET seja 'utf8mb4'
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        // ADICIONE ESTA LINHA ABAIXO:
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4" 
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    $pdo->exec("SET time_zone = '-03:00'");
} catch (\PDOException $e) {
    die("Erro de conexão com o banco de dados: " . $e->getMessage());
}
