<?php
require '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['pdf_file'])) {
    $type = $_POST['type'] ?? ''; 
    $file = $_FILES['pdf_file'];

    // 1. Validation: Ensure it's actually a PDF
    $fileType = mime_content_type($file['tmp_name']);
    if ($fileType !== 'application/pdf') {
        die("❌ Error: Only PDF files are allowed.");
    }

    // 2. Setup Directories
    $relativeDir = 'assets/pricelists/';
    $absoluteDir = realpath(__DIR__ . '/../../../') . '/' . $relativeDir;
    
    if (!is_dir($absoluteDir)) {
        mkdir($absoluteDir, 0777, true);
    }

    try {
        // 3. Cleanup: Fetch and delete the old physical file
        $stmt = $pdo->prepare("SELECT url_pricelist FROM price_lists WHERE type = ?");
        $stmt->execute([$type]);
        $oldFile = $stmt->fetchColumn();

        if ($oldFile) {
            $oldFilePath = realpath(__DIR__ . '/../../../') . '/' . ltrim($oldFile, '/');
            if (file_exists($oldFilePath) && is_file($oldFilePath)) {
                unlink($oldFilePath); 
            }
        }

        // 4. Rename Logic
        $filename = $type . "_" . time() . ".pdf";
        $fullPath = $absoluteDir . $filename;
        $dbPath = $relativeDir . $filename;

        // 5. Move and Database Update
        if (move_uploaded_file($file['tmp_name'], $fullPath)) {
            $stmt = $pdo->prepare("
                UPDATE price_lists 
                SET url_pricelist = ?, update_date = NOW() 
                WHERE type = ?
            ");
            $stmt->execute([$dbPath, $type]);

            header("Location: index.php?status=success");
            exit();
        } else {
            throw new Exception("Failed to move uploaded file.");
        }

    } catch (Exception $e) {
        error_log($e->getMessage());
        echo "❌ System Error: " . $e->getMessage();
    }
}