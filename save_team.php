<?php
header('Content-Type: application/json');

// 1. DB Connection
$conn = new mysqli("localhost", "root", "", "nrl_clone");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed: " . $conn->connect_error]);
    exit;
}

// 2. Handle file upload
$logoPath = null;
if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/logos/';
    
    // Create directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
    $fileType = $_FILES['logo']['type'];
    
    if (!in_array($fileType, $allowedTypes)) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid file type. Only PNG, JPG, and JPEG are allowed."]);
        exit;
    }
    
    // Validate file size (max 5MB)
    if ($_FILES['logo']['size'] > 5 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(["error" => "File too large. Maximum size is 5MB."]);
        exit;
    }
    
    // Generate unique filename
    $fileExtension = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
    $fileName = $_POST['teamKey'] . '_' . time() . '.' . $fileExtension;
    $logoPath = $uploadDir . $fileName;
    
    // Move uploaded file
    if (!move_uploaded_file($_FILES['logo']['tmp_name'], $logoPath)) {
        http_response_code(500);
        echo json_encode(["error" => "Failed to upload logo file."]);
        exit;
    }
}

// 3. Get form data
$teamKey = $_POST['teamKey'] ?? '';
$name = $_POST['name'] ?? '';
$wins = (int)($_POST['wins'] ?? 0);
$losses = (int)($_POST['losses'] ?? 0);
$draws = (int)($_POST['draws'] ?? 0);
$totalPoints = (int)($_POST['totalPoints'] ?? 0);
$matches = json_decode($_POST['matches'] ?? '[]', true);
$players = json_decode($_POST['players'] ?? '[]', true);

// Validate required fields
if (empty($teamKey) || empty($name)) {
    http_response_code(400);
    echo json_encode(["error" => "Team key and name are required."]);
    exit;
}

// 4. Insert or update team
if ($logoPath) {
    // Update with new logo
    $stmt = $conn->prepare("
        INSERT INTO teams (team_key, name, logo, wins, losses, draws, total_points)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            name = VALUES(name),
            logo = VALUES(logo),
            wins = VALUES(wins),
            losses = VALUES(losses),
            draws = VALUES(draws),
            total_points = VALUES(total_points)
    ");
    $stmt->bind_param("sssiiii", $teamKey, $name, $logoPath, $wins, $losses, $draws, $totalPoints);
} else {
    // Update without changing logo
    $stmt = $conn->prepare("
        INSERT INTO teams (team_key, name, wins, losses, draws, total_points)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            name = VALUES(name),
            wins = VALUES(wins),
            losses = VALUES(losses),
            draws = VALUES(draws),
            total_points = VALUES(total_points)
    ");
    $stmt->bind_param("ssiiii", $teamKey, $name, $wins, $losses, $draws, $totalPoints);
}

if (!$stmt) {
    http_response_code(500);
    echo json_encode(["error" => "Prepare failed: " . $conn->error]);
    exit;
}

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(["error" => "Execute failed: " . $stmt->error]);
    exit;
}
$stmt->close();

// 5. Get team ID
$res = $conn->query("SELECT id FROM teams WHERE team_key = '" . $conn->real_escape_string($teamKey) . "'");
if (!$res) {
    http_response_code(500);
    echo json_encode(["error" => "Failed to get team ID: " . $conn->error]);
    exit;
}

$team = $res->fetch_assoc();
$team_id = $team["id"] ?? 0;

if (!$team_id) {
    http_response_code(500);
    echo json_encode(["error" => "Team ID not found after insert/update."]);
    exit;
}

// 6. Replace matches
$conn->query("DELETE FROM team_matches WHERE team_id = $team_id");
if (!empty($matches)) {
    $matchStmt = $conn->prepare("INSERT INTO team_matches (team_id, match_date, opponent, result, score) VALUES (?, ?, ?, ?, ?)");
    
    if ($matchStmt) {
        foreach ($matches as $match) {
            $matchDate = $match["date"] ?? '';
            $opponent = $match["opponent"] ?? '';
            $result = $match["result"] ?? '';
            $score = $match["score"] ?? '';
            
            $matchStmt->bind_param("issss", $team_id, $matchDate, $opponent, $result, $score);
            $matchStmt->execute();
        }
        $matchStmt->close();
    }
}

// 7. Replace players
$conn->query("DELETE FROM players WHERE team_id = $team_id");
if (!empty($players)) {
    $playerStmt = $conn->prepare("INSERT INTO players (team_id, name, position, stats) VALUES (?, ?, ?, ?)");
    
    if ($playerStmt) {
        foreach ($players as $player) {
            $playerName = $player["name"] ?? '';
            $position = $player["position"] ?? '';
            $stats = $player["stats"] ?? '';
            
            $playerStmt->bind_param("isss", $team_id, $playerName, $position, $stats);
            $playerStmt->execute();
        }
        $playerStmt->close();
    }
}

echo json_encode([
    "success" => true, 
    "message" => "Team data saved successfully",
    "logo_path" => $logoPath
]);

$conn->close();
?>