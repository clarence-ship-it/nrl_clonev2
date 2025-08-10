<?php
header('Content-Type: application/json');
require 'db.php'; // make sure this defines $conn as a PDO object

try {
    if (isset($_GET['id'])) {
        $stmt = $conn->prepare("SELECT * FROM news WHERE id = :id");
        $stmt->execute(['id' => $_GET['id']]);
        $newsItem = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($newsItem);
    } else {
        $stmt = $conn->query("SELECT * FROM news ORDER BY date_uploaded DESC");
        $newsList = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($newsList);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
