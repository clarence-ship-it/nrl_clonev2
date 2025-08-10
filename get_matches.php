<?php
require 'db.php';
header('Content-Type: application/json');

$sql = "SELECT * FROM matches ORDER BY schedule DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();

$matches = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ✅ You should now see 'id' in each object like { id: 13, team_a: ..., ... }
echo json_encode($matches);
?>
