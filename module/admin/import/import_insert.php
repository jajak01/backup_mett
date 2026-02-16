<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require '../db.php';

/**
 * Helper function to download external image, rename it, and save locally.
 * $suffix matches the sort_order to keep filenames unique.
 */
function downloadProductImage($url, $sku, $suffix = '0') {
    $relativeDir = 'assets/products/';
    $absoluteDir = __DIR__ . '/../../../' . $relativeDir;

    if (!is_dir($absoluteDir)) {
        mkdir($absoluteDir, 0777, true);
    }

    // FIX: Changed PATH_INFO_EXTENSION to PATHINFO_EXTENSION
    $ext = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION);
    $ext = in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'webp']) ? $ext : 'jpg';
    
    // Filename: SKU_SORTORDER_TIMESTAMP.EXT
    $filename = $sku . "_" . $suffix . "_" . time() . "." . $ext;
    $fullPath = $absoluteDir . $filename;

    $content = @file_get_contents($url);
    if ($content) {
        if (file_put_contents($fullPath, $content)) {
            return $relativeDir . $filename;
        }
    }
    return null;
}

if (!isset($_FILES['csv']) || $_FILES['csv']['error'] !== UPLOAD_ERR_OK) {
    die("❌ Upload failed. Please choose a valid CSV file.");
}

$handle = fopen($_FILES['csv']['tmp_name'], "r");
$header = fgetcsv($handle); 

$pdo->beginTransaction();

$inserted = 0;
$updated  = 0;
$imagesDownloaded = 0;

try {
    $findCategory   = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $findProduct    = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
    
    $insertProduct = $pdo->prepare("
        INSERT INTO products (sku, name_mybiz, name_view, description, price, stock, active, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
    ");

    $updateProduct = $pdo->prepare("
        UPDATE products SET 
            name_mybiz = ?, name_view = ?, description = ?, 
            price = ?, stock = ?, active = ?, updated_at = NOW() 
        WHERE sku = ?
    ");

    $upsertSpecs = $pdo->prepare("
        INSERT INTO product_specs (id_product, sku, specs_1, specs_2, specs_3)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
            specs_1 = VALUES(specs_1), specs_2 = VALUES(specs_2), specs_3 = VALUES(specs_3)
    ");

    $upsertCatMap = $pdo->prepare("
        INSERT INTO product_categories (sku, category_id) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE category_id = VALUES(category_id)
    ");

    $insertImage  = $pdo->prepare("INSERT INTO product_images (product_id, url, sort_order) VALUES (?, ?, ?)");
    $deleteOldImg = $pdo->prepare("DELETE FROM product_images WHERE product_id = ?");

    $rowNum = 1;

    while (($row = fgetcsv($handle)) !== false) {
        $rowNum++;
        if (empty($row[1])) continue; 

        $catName   = trim($row[0]);
        $sku       = trim($row[1]);
        $nameMyBiz = trim($row[2]);
        $nameView  = trim($row[3]);
        $desc      = trim($row[4]);
        $price     = (float)trim($row[5]);
        $stock     = (int)trim($row[6]);
        $active    = (int)trim($row[7]);

        if (!$sku || !$catName) continue;

        $findCategory->execute([$catName]);
        $cat = $findCategory->fetch();
        if (!$cat) continue; 
        $categoryId = $cat['id'];

        $findProduct->execute([$sku]);
        $existingProduct = $findProduct->fetch();

        if ($existingProduct) {
            $updateProduct->execute([$nameMyBiz, $nameView, $desc, $price, $stock, $active, $sku]);
            $productId = $existingProduct['id'];
            $updated++;
        } else {
            $insertProduct->execute([$sku, $nameMyBiz, $nameView, $desc, $price, $stock, $active]);
            $productId = $pdo->lastInsertId();
            $inserted++;
        }

        $spec1 = isset($row[14]) ? trim($row[14]) : null;
        $spec2 = isset($row[15]) ? trim($row[15]) : null;
        $spec3 = isset($row[16]) ? trim($row[16]) : null;
        $upsertSpecs->execute([$productId, $sku, $spec1, $spec2, $spec3]);

        $upsertCatMap->execute([$sku, $categoryId]);

        // Image Logic: Download, Rename by Order, and Save
        $primaryImgUrl = isset($row[8]) ? trim($row[8]) : '';

        if (!empty($primaryImgUrl) && strpos($primaryImgUrl, 'http') === 0) {
            $deleteOldImg->execute([$productId]); // Clear existing gallery

            for ($i = 0; $i <= 5; $i++) {
                $colIndex = 8 + $i; // Columns 8-13
                $url = isset($row[$colIndex]) ? trim($row[$colIndex]) : '';

                if (!empty($url) && strpos($url, 'http') === 0) {
                    // $i is used as the suffix and sort_order
                    $localPath = downloadProductImage($url, $sku, $i);
                    
                    if ($localPath) {
                        $insertImage->execute([$productId, $localPath, $i]);
                        $imagesDownloaded++;
                    }
                }
            }
        }
    }

    $pdo->commit();

    echo "<h2>✅ Import Complete</h2>";
    echo "Inserted: $inserted | Updated: $updated | Images Downloaded: $imagesDownloaded<br>";
    echo "<a href='index.php'>Back to Import Page</a>";

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "<h2 style='color:red'>❌ Import Failed</h2>";
    echo "Error: " . $e->getMessage() . " on line " . $e->getLine();
}

if ($handle) fclose($handle);