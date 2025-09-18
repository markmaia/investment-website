<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['screenshot'])) {
    $user_id = $_SESSION['user_id'];
    $targetDir = "uploads/screenshots/";
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
    $fileName = time() . "_" . basename($_FILES["screenshot"]["name"]);
    $targetFile = $targetDir . $fileName;
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxFileSize = 5 * 1024 * 1024; // 5MB

    if (!in_array($_FILES['screenshot']['type'], $allowedTypes)) {
        $_SESSION['error'] = "Invalid file type.";
    } elseif ($_FILES['screenshot']['size'] > $maxFileSize) {
        $_SESSION['error'] = "File too large.";
    } elseif (move_uploaded_file($_FILES["screenshot"]["tmp_name"], $targetFile)) {
        // Optionally save to DB
        $stmt = $conn->prepare("INSERT INTO task_screenshots (user_id, image_path, uploaded_at) VALUES (?, ?, NOW())");
        $stmt->bind_param("is", $user_id, $targetFile);
        $stmt->execute();
        $stmt->close();
        $_SESSION['success'] = "Screenshot uploaded successfully!";
    } else {
        $_SESSION['error'] = "Failed to upload screenshot.";
    }
    header("Location: tasks.php");
    exit;
}
?>