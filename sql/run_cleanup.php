<?php
require_once __DIR__ . '/../classes/Database.php';

try {
    $db = Database::getInstance();
    
    echo "Cleaning up queue_entries...\n";
    $stmt = $db->prepare("DELETE FROM queue_entries WHERE status != 'EM_FILA'");
    $stmt->execute();
    $count = $stmt->rowCount();
    echo "Deleted $count rows that were not 'EM_FILA'.\n";

    echo "Cleanup complete.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
