<?php
require_once 'config/autoload.php';

try {
    echo "Setting up Match tables...\n";

    // 1. Add columns to matches table if they don't exist
    $columns = $pdo->query("SHOW COLUMNS FROM matches")->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('room_code', $columns)) {
        $pdo->exec("ALTER TABLE matches ADD COLUMN room_code VARCHAR(20) DEFAULT NULL");
        echo "Added room_code to matches.\n";
    }

    if (!in_array('voting_status', $columns)) {
        $pdo->exec("ALTER TABLE matches ADD COLUMN voting_status ENUM('open', 'closed') DEFAULT 'open'");
        echo "Added voting_status to matches.\n";
    }

    // 2. Create match_chat table
    $pdo->exec("CREATE TABLE IF NOT EXISTS match_chat (
        id INT AUTO_INCREMENT PRIMARY KEY,
        match_id INT NOT NULL,
        user_id INT NULL, -- NULL for system messages
        message TEXT NOT NULL,
        type ENUM('user', 'system') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE
    )");
    echo "Created match_chat table.\n";

    // 3. Create match_votes table
    $pdo->exec("CREATE TABLE IF NOT EXISTS match_votes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        match_id INT NOT NULL,
        user_id INT NOT NULL,
        vote ENUM('TIME_A', 'TIME_B', 'CANCEL') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_vote (match_id, user_id),
        FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    echo "Created match_votes table.\n";

    echo "Database setup completed successfully.\n";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage() . "\n");
}
