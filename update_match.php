<?php
require 'db.php';
header('Content-Type: application/json');

// Validate input
$match_id = $_POST['match_id'] ?? null;
if (!$match_id) {
    echo json_encode(["success" => false, "error" => "No match ID provided"]);
    exit;
}

$team_a = $_POST['team_a'];
$team_b = $_POST['team_b'];
$schedule = $_POST['schedule'];
$match_link = $_POST['match_link'] ?? null;

$updateFields = [
    "team_a = ?",
    "team_b = ?",
    "schedule = ?",
    "match_link = ?"
];
$params = [$team_a, $team_b, $schedule, $match_link];

// Optional logos
function handleUpload($field, &$updateFields, &$params, $column) {
    if (isset($_FILES[$field]) && $_FILES[$field]['error'] === 0) {
        $filename = uniqid() . "_" . basename($_FILES[$field]['name']);
        $path = "uploads/" . $filename;
        if (move_uploaded_file($_FILES[$field]['tmp_name'], $path)) {
            $updateFields[] = "$column = ?";
            $params[] = $path;
        }
    }
}

handleUpload('team_a_logo', $updateFields, $params, 'team_a_logo');
handleUpload('team_b_logo', $updateFields, $params, 'team_b_logo');
handleUpload('division_logo', $updateFields, $params, 'division_logo');

// Build and run query
$params[] = $match_id;
$sql = "UPDATE matches SET " . implode(", ", $updateFields) . " WHERE id = ?";

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    echo json_encode(["success" => true, "updated_rows" => $stmt->rowCount()]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
?>
