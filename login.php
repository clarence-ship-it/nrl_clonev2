<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "nrl_clone";

$conn = new mysqli($host, $user, $pass, $dbname);
// In your login.php after successful authentication:
header("Location: admin.html");
exit();
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

session_start();

$username = $_POST['username'];
$password = $_POST['password'];

$sql = "SELECT * FROM users WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    if (password_verify($password, $user['password'])) {
        $_SESSION['user'] = $user['username'];
        header("Location: admin.html");
        exit();
    } else {
        echo "Invalid credentials.";
    }
} else {
    echo "User not found.";
}

$stmt->close();
$conn->close();
?>
