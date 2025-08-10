<?php
header('Content-Type: application/json');

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "nrl_clone";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $youtube_url = $_POST['youtube_url'] ?? '';
    $date_uploaded = $_POST['date_uploaded'] ?? '';

    if (empty($id) || empty($youtube_url) || empty($date_uploaded)) {
        echo json_encode(['success' => false, 'error' => 'Missing required fields']);
        exit;
    }

    // Extract YouTube video ID
    preg_match('/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|v\/))([\w-]{11})/', $youtube_url, $matches);
    $video_id = $matches[1] ?? null;

    if (!$video_id) {
        echo json_encode(['success' => false, 'error' => 'Invalid YouTube URL']);
        exit;
    }

    // Fetch video details from YouTube oEmbed API
    $oembed_url = "https://www.youtube.com/oembed?url=" . urlencode($youtube_url) . "&format=json";
    $context = stream_context_create([
        "http" => [
            "timeout" => 10,
            "user_agent" => "Mozilla/5.0 (compatible; NRL-Clone/1.0)"
        ]
    ]);

    $oembed_data = @file_get_contents($oembed_url, false, $context);
    
    if ($oembed_data === false) {
        echo json_encode(['success' => false, 'error' => 'Failed to fetch YouTube video details']);
        exit;
    }

    $video_info = json_decode($oembed_data, true);
    
    if (!$video_info || !isset($video_info['title'])) {
        echo json_encode(['success' => false, 'error' => 'Invalid YouTube video or unable to fetch details']);
        exit;
    }

    $title = $conn->real_escape_string($video_info['title']);
    $description = $conn->real_escape_string($video_info['author_name'] . " - " . $video_info['title']);
    $youtube_url_escaped = $conn->real_escape_string($youtube_url);
    $date_uploaded_escaped = $conn->real_escape_string($date_uploaded);

    // Update the video record
    $sql = "UPDATE must_watch_videos SET 
            youtube_url = '$youtube_url_escaped',
            title = '$title',
            description = '$description',
            date_uploaded = '$date_uploaded_escaped'
            WHERE id = " . intval($id);

    if ($conn->query($sql) === TRUE) {
        if ($conn->affected_rows > 0) {
            echo json_encode([
                'success' => true, 
                'message' => 'Video updated successfully',
                'title' => $title,
                'description' => $description
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'No video found with that ID or no changes made']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $conn->error]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}

$conn->close();
?>