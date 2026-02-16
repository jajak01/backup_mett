<?php
require '../../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        $sku        = trim($_POST['sku']);
        $name_view  = trim($_POST['name_view']);
        $name_mybiz = trim($_POST['name_mybiz']);
        $cat_id     = $_POST['category_id'];
        $desc       = $_POST['description'];
        $price      = (float)$_POST['price'];
        $stock      = (int)$_POST['stock'];
        $active     = (int)$_POST['active'];

        // 1. Insert Product
        $stmt = $pdo->prepare("INSERT INTO products (sku, name_mybiz, name_view, description, price, stock, active, created_at, updated_at) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([$sku, $name_mybiz, $name_view, $desc, $price, $stock, $active]);
        $productId = $pdo->lastInsertId();

        // 2. Link Category
        $stmtCat = $pdo->prepare("INSERT INTO product_categories (sku, category_id) VALUES (?, ?)");
        $stmtCat->execute([$sku, $cat_id]);

        // 3. Handle Specifications
        $stmtSpec = $pdo->prepare("INSERT INTO product_specs (id_product, sku, specs_1, specs_2, specs_3) VALUES (?, ?, ?, ?, ?)");
        $stmtSpec->execute([$productId, $sku, trim($_POST['specs_1']), trim($_POST['specs_2']), trim($_POST['specs_3'])]);

        // 4. Handle Local File Uploads (Rename Logic)
        if (isset($_FILES['product_images'])) {
            $relativeDir = 'assets/products/';
            $absoluteDir = __DIR__ . '/../../../../' . $relativeDir;
            
            if (!is_dir($absoluteDir)) mkdir($absoluteDir, 0777, true);

            foreach ($_FILES['product_images']['tmp_name'] as $index => $tmpName) {
                if ($_FILES['product_images']['error'][$index] === UPLOAD_ERR_OK) {
                    
                    $originalName = $_FILES['product_images']['name'][$index];
                    $ext = pathinfo($originalName, PATHINFO_EXTENSION);
                    
                    // YOUR LOGIC: SKU_INDEX_TIMESTAMP.ext
                    $filename = $sku . "_" . $index . "_" . time() . "." . $ext;
                    $fullPath = $absoluteDir . $filename;
                    
                    if (move_uploaded_file($tmpName, $fullPath)) {
                        $dbPath = $relativeDir . $filename;
                        $stmtImg = $pdo->prepare("INSERT INTO product_images (product_id, url, sort_order) VALUES (?, ?, ?)");
                        $stmtImg->execute([$productId, $dbPath, $index]);
                    }
                }
            }
        }

        $pdo->commit();
        header("Location: index.php?status=success");
        exit();

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        die("❌ Error: " . $e->getMessage());
    }
}