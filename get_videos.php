<?php
header("Content-Type: application/json");

// Connect to DB
$conn = new mysqli("localhost", "root", "", "nrl_clone"); // Update credentials if needed
$sql = "SELECT * FROM videos ORDER BY date_uploaded DESC";

if ($conn->connect_error) {
  echo json_encode(["success" => false, "message" => "Database connection failed"]);
  exit;
}

$sql = "SELECT * FROM must_watch_videos ORDER BY id DESC";
$result = $conn->query($sql);

$videos = [];

if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $videos[] = $row;
  }
}

echo json_encode($videos);

$conn->close();
?>
