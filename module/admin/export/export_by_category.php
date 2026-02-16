<?php
require '../db.php';

if (!isset($_GET['category_id'])) {
    die("Category not selected.");
}

$catId = $_GET['category_id'];

// SQL Query Adjustment for ALL or Specific
$sql = "
SELECT c.name AS category_name,
       p.sku, p.name_mybiz, p.name_view, p.description, p.price, p.stock, p.active,
       (SELECT url FROM product_images WHERE product_id = p.id AND sort_order = 0 LIMIT 1) as img0,
       (SELECT url FROM product_images WHERE product_id = p.id AND sort_order = 1 LIMIT 1) as img1,
       (SELECT url FROM product_images WHERE product_id = p.id AND sort_order = 2 LIMIT 1) as img2,
       (SELECT url FROM product_images WHERE product_id = p.id AND sort_order = 3 LIMIT 1) as img3,
       (SELECT url FROM product_images WHERE product_id = p.id AND sort_order = 4 LIMIT 1) as img4,
       (SELECT url FROM product_images WHERE product_id = p.id AND sort_order = 5 LIMIT 1) as img5,
       ps.specs_1, ps.specs_2, ps.specs_3
FROM products p
JOIN product_categories pc ON p.sku = pc.sku
JOIN categories c ON c.id = pc.category_id
LEFT JOIN product_specs ps ON p.sku = ps.sku
";

if ($catId !== 'all') {
    $sql .= " WHERE c.id = ? ";
}
$sql .= " ORDER BY c.name, p.sku ";

$stmt = $pdo->prepare($sql);
($catId === 'all') ? $stmt->execute() : $stmt->execute([(int)$catId]);

header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=update_products_" . $catId . ".csv");

$out = fopen("php://output","w");

fputcsv($out, [
    "category_name", "sku", "name_mybiz", "name_view", "description", "price", "stock", "active",
    "image_url_0", "image_url_1", "image_url_2", "image_url_3", "image_url_4", "image_url_5",
    "specs_1", "specs_2", "specs_3"
]);

while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($out, $r);
}
fclose($out);
exit;