<?php
// Database config — CHANGE THESE to your actual DB details
$host = 'localhost';
$db   = 'nrl_clone';         // your actual database name
$user = 'root';              // XAMPP default MySQL username is usually 'root'
$pass = '';                  // XAMPP default MySQL password is empty
$charset = 'utf8mb4';

// Setup PDO
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    echo "Database connection failed: " . $e->getMessage();
    exit();
}

// Helper function to handle image uploads
function uploadImage($inputName, $uploadDir = 'uploads/') {
    if (!isset($_FILES[$inputName]) || $_FILES[$inputName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $fileTmpPath = $_FILES[$inputName]['tmp_name'];
    $fileName = basename($_FILES[$inputName]['name']);
    $targetPath = $uploadDir . time() . '_' . $fileName;

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    if (move_uploaded_file($fileTmpPath, $targetPath)) {
        return $targetPath;
    }

    return null;
}

// Retrieve form inputs
$teamA = $_POST['team_a'] ?? '';
$teamB = $_POST['team_b'] ?? '';
$schedule = $_POST['schedule'] ?? '';
$matchLink = $_POST['match_link'] ?? null;
$division_name = $_POST['division_name'];

// Upload logos
$teamALogoPath = uploadImage('team_a_logo');
$teamBLogoPath = uploadImage('team_b_logo');
$divisionLogoPath = uploadImage('division_logo');

// Validate required fields
if (!$teamA || !$teamB || !$schedule || !$teamALogoPath || !$teamBLogoPath || !$divisionLogoPath) {
    echo "Missing required fields or upload failed.";
    exit();
}

// Insert into DB
try {
    $stmt = $pdo->prepare("INSERT INTO matches (team_a, team_b, team_a_logo, team_b_logo, division_logo, division_name,  schedule, match_link)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$teamA, $teamB, $teamALogoPath, $teamBLogoPath, $divisionLogoPath, $division_name, $schedule, $matchLink]);

    echo "Match successfully added.";
} catch (PDOException $e) {
    echo "Database insert failed: " . $e->getMessage();
}
