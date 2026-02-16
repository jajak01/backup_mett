<?php
require '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'upload';

    // Handle Deletion
    if ($action === 'delete') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("SELECT url FROM banner_promo WHERE id = ?");
        $stmt->execute([$id]);
        $url = $stmt->fetchColumn();

        if ($url) {
            $filePath = realpath(__DIR__ . '/../../../') . '/' . ltrim($url, '/');
            if (file_exists($filePath)) unlink($filePath);
        }

        $stmt = $pdo->prepare("DELETE FROM banner_promo WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: index.php?status=success");
        exit();
    }

    // Handle Upload
    if (isset($_FILES['banner_image'])) {
        $title = $_POST['title'] ?? 'Untitled';
        $file = $_FILES['banner_image'];
        
        // Validate Image Type
        $allowed = ['image/jpeg', 'image/jpg', 'image/png'];
        $fileType = mime_content_type($file['tmp_name']);
        
        if (!in_array($fileType, $allowed)) {
            header("Location: index.php?status=error");
            exit();
        }

        // Setup Directory
        $relativeDir = 'assets/banners/';
        $absoluteDir = realpath(__DIR__ . '/../../../') . '/' . $relativeDir;
        if (!is_dir($absoluteDir)) mkdir($absoluteDir, 0777, true);

        // Rename for uniqueness
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = "banner_" . time() . "." . $ext;
        $dbPath = $relativeDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $absoluteDir . $filename)) {
            $stmt = $pdo->prepare("INSERT INTO banner_promo (title, url, is_active, created_at) VALUES (?, ?, 1, NOW())");
            $stmt->execute([$title, $dbPath]);
            header("Location: index.php?status=success");
        } else {
            header("Location: index.php?status=error");
        }
        exit();
    }
}