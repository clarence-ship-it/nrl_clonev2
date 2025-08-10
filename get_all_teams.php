<?php
header('Content-Type: application/json');
$conn = new mysqli("localhost", "root", "", "nrl_clone");

if ($conn->connect_error) {
  echo json_encode(["error" => "DB connection failed"]);
  exit;
}

$teams = [];
$res = $conn->query("SELECT * FROM teams");

while ($row = $res->fetch_assoc()) {
  $teamId = $row['id'];
  
  // Fetch matches
  $matches = $conn->query("SELECT * FROM team_matches WHERE team_id = $teamId")->fetch_all(MYSQLI_ASSOC);

  // Fetch players
  $players = $conn->query("SELECT * FROM players WHERE team_id = $teamId")->fetch_all(MYSQLI_ASSOC);

  $row['matches'] = $matches;
  $row['players'] = $players;
  $teams[] = $row;
}

echo json_encode($teams);
$conn->close();
?>
