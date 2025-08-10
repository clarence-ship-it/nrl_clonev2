<?php
// signup.php
// Database configuration (update with your database details)
$servername = "localhost";
$db_username = "root";
$db_password = "";
$dbname = "nrl_clone";

// Check if this is an AJAX request
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// Function to send JSON response for AJAX
function sendJsonResponse($success, $message = '', $redirect = '') {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success, 
        'message' => $message,
        'redirect' => $redirect
    ]);
    exit;
}

// Function to handle regular form submission
function handleRegularSubmission($success, $message = '') {
    if ($success) {
        header('Location: login.html?status=success&message=' . urlencode('Account created successfully! Please login.'));
    } else {
        header('Location: signup.html?status=error&message=' . urlencode($message));
    }
    exit;
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        sendJsonResponse(false, 'Invalid request method');
    } else {
        handleRegularSubmission(false, 'Invalid request method');
    }
}

// Get form data
$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Basic validation
if (empty($username) || empty($email) || empty($password)) {
    $message = 'All fields are required';
    if ($isAjax) {
        sendJsonResponse(false, $message);
    } else {
        handleRegularSubmission(false, $message);
    }
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $message = 'Please enter a valid email address';
    if ($isAjax) {
        sendJsonResponse(false, $message);
    } else {
        handleRegularSubmission(false, $message);
    }
}

if (strlen($password) < 6) {
    $message = 'Password must be at least 6 characters long';
    if ($isAjax) {
        sendJsonResponse(false, $message);
    } else {
        handleRegularSubmission(false, $message);
    }
}

try {
    // Create database connection
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $db_username, $db_password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Check if username or email already exists
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
    $checkStmt->execute([$username, $email]);
    
    if ($checkStmt->fetchColumn() > 0) {
        $message = 'Username or email already exists';
        if ($isAjax) {
            sendJsonResponse(false, $message);
        } else {
            handleRegularSubmission(false, $message);
        }
    }

    // Hash the password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user
    $insertStmt = $pdo->prepare("INSERT INTO users (username, email, password, created_at) VALUES (?, ?, ?, NOW())");
    $insertStmt->execute([$username, $email, $hashedPassword]);

    // Success - redirect to login page
    $successMessage = 'Account created successfully! Redirecting to login...';
    if ($isAjax) {
        sendJsonResponse(true, $successMessage, 'login.html');
    } else {
        handleRegularSubmission(true, $successMessage);
    }

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $message = 'Database error occurred. Please try again.';
    if ($isAjax) {
        sendJsonResponse(false, $message);
    } else {
        handleRegularSubmission(false, $message);
    }
} catch (Exception $e) {
    error_log("General error: " . $e->getMessage());
    $message = 'An error occurred. Please try again.';
    if ($isAjax) {
        sendJsonResponse(false, $message);
    } else {
        handleRegularSubmission(false, $message);
    }
}
?>