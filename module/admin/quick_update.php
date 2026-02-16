<?php
require 'db.php';

/* ================================
   Update product (base product)
   ================================ */
if (!empty($_POST['id']) && isset($_POST['stock'])) {
    $id = (int)$_POST['id'];
    $stock = (int)$_POST['stock'];
    $price = (int)str_replace('.','',$_POST['price']);

    $stmt = $pdo->prepare("UPDATE products SET stock=?, price=? WHERE id=?");
    $stmt->execute([$stock,$price,$id]);
    exit("OK");
}

/* ================================
   Put product to sale
   ================================ */
if (isset($_POST['action']) && $_POST['action'] === 'put_to_sale') {
    $pid = (int)$_POST['product_id'];

    $stmt = $pdo->prepare("SELECT id FROM product_sales WHERE product_id=?");
    $stmt->execute([$pid]);
    if ($stmt->fetch()) exit("Already on sale");

    $sql = "
    INSERT INTO product_sales (product_id, sale_price, start_at)
    SELECT id, price, NOW() FROM products WHERE id=?
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$pid]);

    exit("OK");
}

/* ================================
   Update sale (generic field)
   ================================ */
if (isset($_POST['action']) && $_POST['action'] === 'update_sale') {
    $id = (int)$_POST['id'];
    $field = $_POST['field'];
    $value = $_POST['value'];

    if (!in_array($field,['sale_price','start_at','end_at'])) exit("Invalid");

    if ($field === 'sale_price') {
        $value = (int)str_replace(['.',''], '', $value);
    }

    $stmt = $pdo->prepare("UPDATE product_sales SET $field=? WHERE id=?");
    $stmt->execute([$value ?: null, $id]);
    exit("OK");
}

/* ================================
   Update sale price (for new dashboard)
   ================================ */
if (isset($_POST['action']) && $_POST['action'] === 'update_sale_price') {
    $saleId = (int)$_POST['sale_id'];
    $price = (int)str_replace(['.',''], '', $_POST['sale_price']);

    if ($price <= 0) exit("Invalid price");

    $stmt = $pdo->prepare("UPDATE product_sales SET sale_price=? WHERE id=?");
    $stmt->execute([$price, $saleId]);

    exit("OK");
}

/* ================================
   Delete sale
   ================================ */
if (isset($_POST['action']) && $_POST['action'] === 'delete_sale') {
    $id = (int)$_POST['id'];
    $pdo->prepare("DELETE FROM product_sales WHERE id=?")->execute([$id]);
    exit("OK");
}

/* ================================
   Delete product and images
   ================================ */
if (isset($_POST['action']) && $_POST['action'] === 'delete_product') { // Added isset() check for safety
    $id = (int)$_POST['id'];

    try {
        $pdo->beginTransaction();

        $stmtSpec = $pdo->prepare("DELETE FROM product_specs WHERE id_product = ?");
        $stmtSpec->execute([$id]);

        $stmtCat = $pdo->prepare("DELETE FROM product_categories WHERE sku = (SELECT sku FROM products WHERE id = ?)");
        $stmtCat->execute([$id]);

        $stmtImg = $pdo->prepare("DELETE FROM product_images WHERE product_id = ?");
        $stmtImg->execute([$id]);

        $stmtProd = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmtProd->execute([$id]);

        $pdo->commit();
        exit("OK"); // Change echo to exit here to stop the script immediately
    } catch (Exception $e) {
        $pdo->rollBack();
        exit("Error: " . $e->getMessage()); // Use exit here too
    }
}

exit("Invalid request");
