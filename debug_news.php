<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
require_once 'db.php'; // Make sure this file exists and works

try {
    // Debug: Log all received data
    error_log("POST data: " . print_r($_POST, true));
    error_log("FILES data: " . print_r($_FILES, true));
    
    // Validate required fields with detailed error messages
    $errors = [];
    
    if (empty($_POST['title'])) {
        $errors[] = 'Title is required';
    }
    if (empty($_POST['link'])) {
        $errors[] = 'Link is required';
    }
    if (empty($_POST['content'])) {
        $errors[] = 'Content is required';
    }
    if (empty($_POST['date_uploaded'])) {
        $errors[] = 'Date uploaded is required';
    }
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Image upload failed or no image provided. Error code: ' . ($_FILES['image']['error'] ?? 'No file');
    }
    
    if (!empty($errors)) {
        echo json_encode(['success' => false, 'error' => 'Validation errors: ' . implode(', ', $errors)]);
        exit;
    }

    $title = trim($_POST['title']);
    $link = trim($_POST['link']);
    $content = trim($_POST['content']);
    $date_uploaded = $_POST['date_uploaded'];

    // Validate URL format
    if (!filter_var($link, FILTER_VALIDATE_URL)) {
        echo json_encode(['success' => false, 'error' => 'Invalid URL format']);
        exit;
    }

    // Handle image upload with better error handling
    $imagePath = 'uploads/';
    
    // Create uploads directory if it doesn't exist
    if (!is_dir($imagePath)) {
        if (!mkdir($imagePath, 0755, true)) {
            echo json_encode(['success' => false, 'error' => 'Failed to create uploads directory']);
            exit;
        }
    }
    
    // Check if uploads directory is writable
    if (!is_writable($imagePath)) {
        echo json_encode(['success' => false, 'error' => 'Uploads directory is not writable']);
        exit;
    }

    $imageName = basename($_FILES["image"]["name"]);
    $imageExtension = strtolower(pathinfo($imageName, PATHINFO_EXTENSION));
    
    // Validate image file type
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($imageExtension, $allowedExtensions)) {
        echo json_encode(['success' => false, 'error' => 'Invalid image format. Allowed: ' . implode(', ', $allowedExtensions)]);
        exit;
    }
    
    // Validate file size (5MB max)
    if ($_FILES["image"]["size"] > 5 * 1024 * 1024) {
        echo json_encode(['success' => false, 'error' => 'Image file too large. Maximum 5MB allowed.']);
        exit;
    }
    
    $targetFile = $imagePath . uniqid() . "_" . $imageName;

    if (!move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile)) {
        $uploadError = error_get_last();
        echo json_encode(['success' => false, 'error' => 'Failed to upload image. Error: ' . ($uploadError['message'] ?? 'Unknown error')]);
        exit;
    }

    // Validate date format
    $dateTime = DateTime::createFromFormat('Y-m-d\TH:i', $date_uploaded);
    if (!$dateTime) {
        echo json_encode(['success' => false, 'error' => 'Invalid date format']);
        exit;
    }
    
    // Convert to MySQL datetime format
    $mysqlDateTime = $dateTime->format('Y-m-d H:i:s');

    // Test database connection
    if (!isset($pdo)) {
        echo json_encode(['success' => false, 'error' => 'Database connection not available']);
        exit;
    }

    // Insert into DB with better error handling
    $sql = "INSERT INTO news (title, link, image, content, date_uploaded) VALUES (?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    
    if (!$stmt) {
        echo json_encode(['success' => false, 'error' => 'Failed to prepare SQL statement: ' . implode(', ', $pdo->errorInfo())]);
        exit;
    }
    
    $success = $stmt->execute([$title, $link, $targetFile, $content, $mysqlDateTime]);

    if ($success) {
        echo json_encode([
            'success' => true, 
            'message' => 'News added successfully',
            'id' => $pdo->lastInsertId()
        ]);
    } else {
        // If file was uploaded but DB insert failed, clean up the file
        if (file_exists($targetFile)) {
            unlink($targetFile);
        }
        echo json_encode(['success' => false, 'error' => 'Database insert failed: ' . implode(', ', $stmt->errorInfo())]);
    }
    
} catch (Exception $e) {
    // Clean up uploaded file if it exists
    if (isset($targetFile) && file_exists($targetFile)) {
        unlink($targetFile);
    }
    
    echo json_encode(['success' => false, 'error' => 'Exception: ' . $e->getMessage()]);
}
?>