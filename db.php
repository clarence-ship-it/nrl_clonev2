<?php
// db.php — Database connection using PDO

$host = 'localhost';
$dbname = 'nrl_clone';         // Replace with your actual database name
$username = 'root';      // Replace if using a different DB user
$password = '';          // Replace with your DB password if any

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    // Safely terminate script with a JSON error message if connection fails
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error"   => "Database connection failed: " . $e->getMessage()
    ]);
    exit;
}
?>
