<?php
header("Content-Type: application/json");

// Database connection
$conn = new mysqli("localhost", "root", "", "nrl_clone");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Connection failed"]);
    exit;
}

$title = $_POST['title'] ?? '';
$link = $_POST['link'] ?? '';
$date = $_POST['date_uploaded'] ?? '';
$description = $_POST['description'] ?? '';

// Check if the link is a YouTube URL
function isYouTubeURL($url) {
    return preg_match('/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|v\/))/', $url);
}

function extractYouTubeID($url) {
    preg_match('/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|v\/))([\w-]{11})/', $url, $matches);
    return $matches[1] ?? null;
}

// Handle image upload
$imagePath = '';
if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
    $targetDir = "uploads/";
    $imagePath = $targetDir . basename($_FILES["image"]["name"]);
    move_uploaded_file($_FILES["image"]["tmp_name"], $imagePath);
}

$isYouTube = isYouTubeURL($link);

// If it's a YouTube URL, auto-fetch data
if ($isYouTube) {
    $video_id = extractYouTubeID($link);
    
    if ($video_id) {
        // Replace with your YouTube Data API v3 key
        $apiKey = "AIzaSyAzxAR8cPR-swLn7Xp1wYuaNPj-xgusWaE";
        $apiUrl = "https://www.googleapis.com/youtube/v3/videos?part=snippet&id=$video_id&key=$apiKey";
        
        $response = file_get_contents($apiUrl);
        if ($response) {
            $data = json_decode($response, true);
            if (!empty($data['items'][0]['snippet'])) {
                $snippet = $data['items'][0]['snippet'];
                
                // For YouTube: Auto-fill ALL fields regardless of manual input
                $title = $snippet['title'];
                $description = mb_strimwidth($snippet['description'], 0, 200, "...");
                
                // Use YouTube thumbnail (prioritize over uploaded image)
                $imagePath = $snippet['thumbnails']['high']['url'] ?? $snippet['thumbnails']['default']['url'];
            }
        }
    }
    
    // For YouTube URLs, only require link and date
    if (empty($link) || empty($date)) {
        echo json_encode(["success" => false, "error" => "For YouTube videos, only URL and date are required"]);
        exit;
    }
    
} else {
    // For non-YouTube URLs, require ALL fields manually
    if (empty($title) || empty($link) || empty($date) || empty($description) || empty($imagePath)) {
        echo json_encode([
            "success" => false, 
            "error" => "For non-YouTube URLs, all fields (title, link, image, date, description) are required"
        ]);
        exit;
    }
}

// Final validation - ensure we have the essential data
if (empty($title) || empty($link) || empty($date) || empty($imagePath)) {
    echo json_encode(["success" => false, "error" => "Unable to process - missing essential data"]);
    exit;
}

// Insert into database
$stmt = $conn->prepare("INSERT INTO trending_news (title, link, image, date_uploaded, description) VALUES (?, ?, ?, ?, ?)");
if (!$stmt) {
    echo json_encode(["success" => false, "error" => "SQL prepare failed: " . $conn->error]);
    exit;
}

$stmt->bind_param("sssss", $title, $link, $imagePath, $date, $description);

if ($stmt->execute()) {
    $message = $isYouTube ? "YouTube video posted successfully with auto-generated content!" : "News article posted successfully!";
    echo json_encode(["success" => true, "message" => $message]);
} else {
    echo json_encode(["success" => false, "error" => $stmt->error]);
}

$stmt->close();
$conn->close();
?>