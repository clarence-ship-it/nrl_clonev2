<?php
header('Content-Type: application/json');

// DB Connection (matching save_team.php)
$conn = new mysqli("localhost", "root", "", "nrl_clone");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed: " . $conn->connect_error]);
    exit;
}

$teamKey = $_GET['teamKey'] ?? '';

if (!$teamKey) {
    echo json_encode(['error' => 'Missing team key']);
    exit;
}

try {
    // Fetch team info
    $stmt = $conn->prepare("SELECT * FROM teams WHERE team_key = ?");
    $stmt->bind_param("s", $teamKey);
    $stmt->execute();
    $result = $stmt->get_result();
    $team = $result->fetch_assoc();
    $stmt->close();

    if (!$team) {
        echo json_encode(['error' => 'Team not found']);
        exit;
    }

    // Fetch recent matches
    $stmt = $conn->prepare("SELECT match_date, opponent, result, score FROM team_matches WHERE team_id = ? ORDER BY match_date DESC LIMIT 8");
    $stmt->bind_param("i", $team['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $matches = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Fetch key players
    $stmt = $conn->prepare("SELECT name, position, stats FROM players WHERE team_id = ?");
    $stmt->bind_param("i", $team['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $players = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Append to team info
    $team['matches'] = $matches;
    $team['players'] = $players;

    echo json_encode($team);

} catch (Exception $e) {
    echo json_encode([
        'error' => 'Server error',
        'details' => $e->getMessage()
    ]);
}

$conn->close();
?>