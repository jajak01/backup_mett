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
    if (!is_dir($absoluteDir)) mkdir($absoluteDir, 0777, true);

    // Corrected constant to PATHINFO_EXTENSION
    $ext = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION);
    $ext = in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'webp']) ? $ext : 'jpg';
    
    // Filename: SKU_SORTORDER_TIMESTAMP.EXT
    $filename = $sku . "_" . $suffix . "_" . time() . "." . $ext;
    $fullPath = $absoluteDir . $filename;

    $content = @file_get_contents($url);
    if ($content && file_put_contents($fullPath, $content)) {
        return $relativeDir . $filename;
    }
    return null;
}

if (!isset($_FILES['csv']) || $_FILES['csv']['error'] !== UPLOAD_ERR_OK) die("❌ Upload failed.");

$handle = fopen($_FILES['csv']['tmp_name'], "r");
$header = fgetcsv($handle); 

$pdo->beginTransaction();
$updatedCount = 0;
$imagesProcessed = 0;

try {
    $findCategory   = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $findProduct    = $pdo->prepare("SELECT id FROM products WHERE sku = ?");
    $updateProduct  = $pdo->prepare("UPDATE products SET name_mybiz=?, name_view=?, description=?, price=?, stock=?, active=?, updated_at=NOW() WHERE sku=?");
    $upsertSpecs    = $pdo->prepare("INSERT INTO product_specs (id_product, sku, specs_1, specs_2, specs_3) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE specs_1=VALUES(specs_1), specs_2=VALUES(specs_2), specs_3=VALUES(specs_3)");
    $upsertCategory = $pdo->prepare("INSERT INTO product_categories (sku, category_id) VALUES (?,?) ON DUPLICATE KEY UPDATE category_id=VALUES(category_id)");
    $insertImage    = $pdo->prepare("INSERT INTO product_images (product_id, url, sort_order) VALUES (?, ?, ?)");
    $deleteImage    = $pdo->prepare("DELETE FROM product_images WHERE product_id = ?");

    while (($row = fgetcsv($handle)) !== false) {
        if (count($row) < 17) continue; 

        $sku = trim($row[1]);
        if (empty($sku)) continue;

        $findProduct->execute([$sku]);
        $prod = $findProduct->fetch(PDO::FETCH_ASSOC);

        if ($prod) {
            $productId = $prod['id'];
            
            // 1. Core Data Update
            $updateProduct->execute([trim($row[2]), trim($row[3]), trim($row[4]), (float)$row[5], (int)$row[6], (int)$row[7], $sku]);
            
            // 2. Category Update
            $findCategory->execute([trim($row[0])]);
            if ($cat = $findCategory->fetch()) {
                $upsertCategory->execute([$sku, $cat['id']]);
            }

            // 3. Specs Update (Indices 14, 15, 16)
            $upsertSpecs->execute([$productId, $sku, trim($row[14]), trim($row[15]), trim($row[16])]);

            // 4. Multiple Images (Indices 8 to 13)
            $primaryImgInput = trim($row[8]);
            
            // Only refresh gallery if the primary image column is not empty
            if (!empty($primaryImgInput)) {
                $deleteImage->execute([$productId]); // Clear existing gallery entries

                for ($i = 0; $i <= 5; $i++) {
                    $urlInput = trim($row[8 + $i]);
                    if (empty($urlInput)) continue;

                    if (strpos($urlInput, 'http') === 0) {
                        // NEW EXTERNAL URL: Download, rename by order, and save
                        $local = downloadProductImage($urlInput, $sku, $i);
                        if ($local) {
                            $insertImage->execute([$productId, $local, $i]);
                            $imagesProcessed++;
                        }
                    } else {
                        // EXISTING LOCAL PATH: Re-insert into database with proper sort order
                        // This handles the local paths exported in your CSV
                        $insertImage->execute([$productId, $urlInput, $i]);
                        $imagesProcessed++;
                    }
                }
            }
            $updatedCount++;
        }
    }
    $pdo->commit();
    echo "<h2>✅ Success</h2>";
    echo "Updated $updatedCount products and their specifications.<br>";
    echo "Total $imagesProcessed image entries synced (new downloads and existing paths).<br>";
    echo "<a href='index.php'>Back to Export Page</a>";

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "❌ ERROR: " . $e->getMessage() . " on line " . $e->getLine();
}

if ($handle) fclose($handle);