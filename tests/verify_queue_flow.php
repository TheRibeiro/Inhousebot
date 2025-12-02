<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/QueueService.php';
require_once __DIR__ . '/../classes/DraftService.php';

// Mock user IDs
$userIds = range(1001, 1010); // 10 players
$db = Database::getInstance();
$queueService = new QueueService($db);
$draftService = new DraftService($db);

echo "--- Starting Verification ---\n";

// 1. Clear test data
echo "Cleaning up test data...\n";
$db->query("DELETE FROM queue_entries WHERE user_id BETWEEN 1001 AND 1010");
$db->query("DELETE FROM match_drafts WHERE captain_a_id = 1001 OR captain_b_id = 1001"); // Simple cleanup attempt
// Also ensure users exist in users table (mock them if needed, but assuming they might not exist, we might need to insert them)
// For simplicity, let's assume we need to insert them to avoid FK errors
foreach ($userIds as $id) {
    $stmt = $db->prepare("INSERT IGNORE INTO users (id, nickname, email, password_hash) VALUES (?, ?, ?, 'hash')");
    $stmt->execute([$id, "User$id", "user$id@test.com"]);
}

// 2. Add users to queue
echo "Adding users to queue...\n";
foreach ($userIds as $i => $id) {
    $role = ($i < 2) ? 'GOLEIRO' : 'LINHA'; // 2 GK, 8 Line
    $queueService->joinQueue($id, $role);
}

// 3. Verify they are in queue
echo "Verifying queue status...\n";
$allInQueue = true;
foreach ($userIds as $id) {
    if (!$queueService->isUserInQueue($id)) {
        echo "Error: User $id should be in queue!\n";
        $allInQueue = false;
    }
}
if ($allInQueue) echo "All users successfully joined queue.\n";

// 4. Create Draft
echo "Creating Draft...\n";
$queuePlayers = $queueService->getEligiblePlayers();
$draft = $draftService->createDraft($queuePlayers);

if (!$draft) {
    echo "Error: Draft creation failed!\n";
    exit(1);
}
echo "Draft created: ID " . $draft['draft_id'] . "\n";

// 5. Verify queue_entries is EMPTY for these users
echo "Verifying queue_entries is empty...\n";
$stmt = $db->query("SELECT count(*) FROM queue_entries WHERE user_id BETWEEN 1001 AND 1010");
$count = $stmt->fetchColumn();
if ($count == 0) {
    echo "Success: queue_entries is empty for test users.\n";
} else {
    echo "Error: Found $count entries in queue_entries (should be 0)!\n";
}

// 6. Verify isUserInQueue is TRUE (finding them in draft)
echo "Verifying isUserInQueue finds them in draft...\n";
$allFound = true;
foreach ($userIds as $id) {
    if (!$queueService->isUserInQueue($id)) {
        echo "Error: User $id not found in queue (should be found in draft)!\n";
        $allFound = false;
    }
}
if ($allFound) echo "Success: All users correctly identified as busy (in draft).\n";

echo "--- Verification Complete ---\n";
