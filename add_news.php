<?php
header('Content-Type: application/json');

// DB connection
$conn = new mysqli("localhost", "root", "", "nrl_clone");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => "DB connection failed"]);
    exit;
}

// Input validation
$title = $_POST['title'] ?? '';
$link = $_POST['link'] ?? '';
$content = $_POST['content'] ?? '';
$date_uploaded = $_POST['date_uploaded'] ?? '';

if (!$title || !$link || !$content || !$date_uploaded || !isset($_FILES['image'])) {
    echo json_encode(["success" => false, "error" => "Missing required fields"]);
    exit;
}

// Handle image upload
$targetDir = "uploads/";
if (!file_exists($targetDir)) mkdir($targetDir, 0755, true);

$imageName = basename($_FILES["image"]["name"]);
$targetFile = $targetDir . time() . "_" . $imageName;

if (!move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile)) {
    echo json_encode(["success" => false, "error" => "Image upload failed"]);
    exit;
}

// Save to DB
$stmt = $conn->prepare("INSERT INTO news (title, link, image, content, date_uploaded, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
$stmt->bind_param("sssss", $title, $link, $targetFile, $content, $date_uploaded);


if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "error" => $stmt->error]);
}

$stmt->close();
$conn->close();
