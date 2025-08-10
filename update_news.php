<?php
require 'db.php'; // PDO connection

$response = ['success' => false];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = $_POST['id'];
        $title = $_POST['title'];
        $link = $_POST['link'];
        $content = $_POST['content'];

        // If new image uploaded
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $imagePath = 'uploads/' . time() . '_' . basename($_FILES['image']['name']);
            move_uploaded_file($_FILES['image']['tmp_name'], $imagePath);

            $sql = "UPDATE news SET title = :title, link = :link, content = :content, image = :image WHERE id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                'title' => $title,
                'link' => $link,
                'content' => $content,
                'image' => $imagePath,
                'id' => $id
            ]);
        } else {
            $sql = "UPDATE news SET title = :title, link = :link, content = :content WHERE id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                'title' => $title,
                'link' => $link,
                'content' => $content,
                'id' => $id
            ]);
        }

        $response['success'] = true;
    }
} catch (PDOException $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
?>
