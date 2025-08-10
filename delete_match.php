<?php
require 'db.php';
header('Content-Type: application/json');

$match_id = $_POST['match_id'] ?? null;
if (!$match_id) {
    echo json_encode(["success" => false, "error" => "No match ID provided"]);
    exit;
}

try {
    $stmt = $conn->prepare("DELETE FROM matches WHERE id = ?");
    $stmt->execute([$match_id]);
    $rows = $stmt->rowCount();
    echo json_encode([
        "success" => $rows > 0,
        "deleted_rows" => $rows,
        "match_id" => $match_id
    ]);
} catch (PDOException $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
?>
