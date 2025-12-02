<?php
require_once '../config/autoload.php';

header('Content-Type: text/html; charset=utf-8');

$matchId = $_GET['id'] ?? 52; // Default to 52

echo "<h1>Debug Match Players - Match #$matchId</h1>";

try {
    $pdo = Database::getInstance();

    // 1. Get Match Details
    $stmt = $pdo->prepare("SELECT * FROM matches WHERE id = ?");
    $stmt->execute([$matchId]);
    $match = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$match) {
        die("Match not found!");
    }

    echo "<h2>Match Status: " . $match['status'] . "</h2>";

    // 2. Get Match Players
    $stmt = $pdo->prepare("
        SELECT mp.*, u.nickname, u.email
        FROM match_players mp
        JOIN users u ON mp.user_id = u.id
        WHERE mp.match_id = ?
        ORDER BY mp.team, mp.role
    ");
    $stmt->execute([$matchId]);
    $players = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<h3>Total Players: " . count($players) . "</h3>";

    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>User ID</th><th>Nickname</th><th>Email</th><th>Team</th><th>Role</th></tr>";
    foreach ($players as $p) {
        echo "<tr>";
        echo "<td>" . $p['id'] . "</td>";
        echo "<td>" . $p['user_id'] . "</td>";
        echo "<td>" . $p['nickname'] . "</td>";
        echo "<td>" . $p['email'] . "</td>";
        echo "<td>" . $p['team'] . "</td>";
        echo "<td>" . $p['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    // 3. Check for Draft
    $stmt = $pdo->prepare("SELECT * FROM match_drafts WHERE match_id = ?");
    $stmt->execute([$matchId]);
    $draft = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($draft) {
        echo "<h2>Draft Info</h2>";
        echo "<pre>";
        print_r($draft);
        echo "</pre>";
    } else {
        echo "<h2>No Draft Found for this Match</h2>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
