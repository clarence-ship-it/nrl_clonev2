<?php
$servername = "localhost";
$username = "root"; // Your MySQL username
$password = ""; // Your MySQL password
$dbname = "nrl_clone"; // Your MySQL database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Connection failed: ' . $conn->connect_error]);
    exit;
}

// Get video_id from GET (URL) or POST (form submission)
// Note: Your JavaScript sends 'id', so we check for 'id' parameter
$video_id = isset($_GET['id']) ? $_GET['id'] : (isset($_POST['id']) ? $_POST['id'] : null);

if ($video_id === null) {
    echo json_encode(['success' => false, 'error' => 'No video ID provided']);
    exit;
}

// First, let's check if the video exists
$check_sql = "SELECT id FROM must_watch_videos WHERE id = ?";
$check_stmt = $conn->prepare($check_sql);

if ($check_stmt === false) {
    echo json_encode(['success' => false, 'error' => 'SQL error: ' . $conn->error]);
    exit;
}

$check_stmt->bind_param("i", $video_id);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'error' => 'Video not found']);
    $check_stmt->close();
    $conn->close();
    exit;
}

$check_stmt->close();

// Now delete the video - using 'id' not 'video_id' in the WHERE clause
$sql = "DELETE FROM must_watch_videos WHERE id = ?";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    echo json_encode(['success' => false, 'error' => 'SQL error: ' . $conn->error]);
    exit;
}

// Bind parameters (assuming video_id is an integer)
$stmt->bind_param("i", $video_id);

// Execute the query
if ($stmt->execute()) {
    // Check if any rows were actually affected
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Video deleted successfully!']);
    } else {
        echo json_encode(['success' => false, 'error' => 'No video was deleted. Video may not exist.']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Error deleting video: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>