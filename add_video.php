<?php
header("Content-Type: application/json");

// Database connection
$conn = new mysqli("localhost", "root", "", "nrl_clone");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

// Get POST inputs
$youtube_url = $_POST['youtube_url'] ?? '';
$date_uploaded = $_POST['date_uploaded'] ?? '';

// Validate
if (empty($youtube_url) || empty($date_uploaded)) {
    echo json_encode(["success" => false, "error" => "Missing required fields"]);
    exit;
}

// Extract YouTube Video ID
preg_match('/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|v\/))([\w-]{11})/', $youtube_url, $matches);
$video_id = $matches[1] ?? null;

if (!$video_id) {
    echo json_encode(["success" => false, "error" => "Invalid YouTube URL"]);
    exit;
}

// 🔑 Replace with your own YouTube Data API v3 key
$apiKey = "AIzaSyAzxAR8cPR-swLn7Xp1wYuaNPj-xgusWaE";
$apiUrl = "https://www.googleapis.com/youtube/v3/videos?part=snippet&id=$video_id&key=$apiKey";

// Fetch video data
$response = file_get_contents($apiUrl);
if (!$response) {
    echo json_encode(["success" => false, "error" => "Failed to connect to YouTube API"]);
    exit;
}

$data = json_decode($response, true);
if (empty($data['items'][0]['snippet'])) {
    echo json_encode(["success" => false, "error" => "Video not found or API error"]);
    exit;
}

$snippet = $data['items'][0]['snippet'];
$title = $snippet['title'];
$description = mb_strimwidth($snippet['description'], 0, 50, "...");


// Insert into database
$stmt = $conn->prepare("INSERT INTO must_watch_videos (youtube_url, title, video_id, created_at, description, date_uploaded) VALUES (?, ?, ?, NOW(), ?, ?)");
if (!$stmt) {
    echo json_encode(["success" => false, "error" => "SQL prepare failed: " . $conn->error]);
    exit;
}

$stmt->bind_param("sssss", $youtube_url, $title, $video_id, $description, $date_uploaded);

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "error" => $stmt->error]);
}

$stmt->close();
$conn->close();
?>
