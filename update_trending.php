<?php
header('Content-Type: application/json');

// Include your database configuration
require_once 'db.php'; // Ensure the correct path to db.php

// Directly use PDO to create a database connection
try {
    $conn = new PDO("mysql:host=" . $host . ";dbname=" . $dbname, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); // Enable error reporting
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Connection failed: ' . $e->getMessage()]);
    exit;
}

if (!isset($_POST['id'], $_POST['title'], $_POST['link'], $_POST['description'])) {
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

$id = intval($_POST['id']);
$title = trim($_POST['title']);
$link = trim($_POST['link']);
$description = trim($_POST['description']);
$imagePath = null;

// Handle image upload if provided
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $fileTmp = $_FILES['image']['tmp_name'];
    $fileName = basename($_FILES['image']['name']);
    $targetPath = $uploadDir . time() . '_' . $fileName;

    if (move_uploaded_file($fileTmp, $targetPath)) {
        $imagePath = $targetPath;
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to upload image']);
        exit;
    }
}

try {
    if ($imagePath) {
        $sql = "UPDATE trending_news SET title = ?, link = ?, description = ?, image = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$title, $link, $description, $imagePath, $id]);
    } else {
        $sql = "UPDATE trending_news SET title = ?, link = ?, description = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$title, $link, $description, $id]);
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
