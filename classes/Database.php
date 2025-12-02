<?php

class Database
{
    private static $instance = null;
    private $pdo;

    private function __construct()
    {
        global $pdo;
        if ($pdo) {
            $this->pdo = $pdo;
        } else {
            // Fallback if global $pdo is not available (shouldn't happen with autoload)
            require_once __DIR__ . '/../config/database.php';
            global $pdo;
            $this->pdo = $pdo;
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function query($sql, $params = [])
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function prepare($sql)
    {
        return $this->pdo->prepare($sql);
    }

    public function lastInsertId()
    {
        return $this->pdo->lastInsertId();
    }

    public function beginTransaction()
    {
        return $this->pdo->beginTransaction();
    }

    public function commit()
    {
        return $this->pdo->commit();
    }

    public function rollBack()
    {
        return $this->pdo->rollBack();
    }
}
