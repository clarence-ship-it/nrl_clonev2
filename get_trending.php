<?php
header('Content-Type: application/json');

// Database connection
$servername = "localhost";
$username = "root"; // Change to your DB username
$password = ""; // Change to your DB password
$dbname = "nrl_clone"; // Change to your DB name

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit();
}

// Check if we're getting a specific item by ID
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id = $_GET['id'];
    
    $stmt = $conn->prepare("SELECT * FROM trending_news WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode($row);
    } else {
        echo json_encode(['success' => false, 'error' => 'Trending news item not found']);
    }
    
    $stmt->close();
} else {
    // Get all trending news items
    $sql = "SELECT * FROM trending_news ORDER BY date_uploaded DESC";
    $result = $conn->query($sql);
    
    $trending = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $trending[] = $row;
        }
    }
    
    echo json_encode($trending);
}

$conn->close();
?>