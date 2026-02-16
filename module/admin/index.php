<?php
require 'db.php';

$search = $_GET['search'] ?? '';
$limit  = (int)($_GET['limit'] ?? 30);
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

/* Count total products */
$stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE name_view LIKE ?");
$stmt->execute(["%$search%"]);
$totalRows = $stmt->fetchColumn();
$totalPages = ceil($totalRows / $limit);

/* Fetch products with optional sale info */
$sql = "
SELECT 
    p.*,
    ps.id AS sale_id,
    (SELECT url FROM product_images WHERE product_id = p.id LIMIT 1) AS img_url
FROM products p
LEFT JOIN product_sales ps ON ps.product_id = p.id
WHERE p.name_view LIKE ?
ORDER BY p.id DESC
LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute(["%$search%"]);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <link rel="stylesheet" href="sidebar.css">
    <link rel="stylesheet" href="../../assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<div id="main">
<div class="card">

<!-- Toolbar: Search + Limit -->
<div class="toolbar">
    <form class="search-box" method="get">
        <i class="fas fa-search search-icon"></i>
        <input type="text" name="search" placeholder="Search product..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit">Search</button>
    </form>

    <div>
        Show 
        <select onchange="changeLimit(this.value)">
            <?php foreach ([10,30,50,100] as $l): ?>
                <option value="<?= $l ?>" <?= $l==$limit?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
        </select>
        entries
    </div>
</div>

<table>
<thead>
<tr>
<th>Img</th>
<th>Name</th>
<th>Stock</th>
<th>Price</th>
<th>Sale</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php while ($row = $stmt->fetch()): 
    $isOnSale = !empty($row['sale_id']);
    $imgSrc = $row['img_url'] ? "../../".$row['img_url'] : "../../assets/no-image.png";
?>
<tr>
<td><div class="img-cell"><img src="<?= $imgSrc ?>" onerror="this.src='../../assets/no-image.png'"></div></td>
<td><?= htmlspecialchars($row['name_view']) ?></td>
<td><input type="number" id="stock-<?= $row['id'] ?>" class="input-number" value="<?= $row['stock'] ?>"></td>
<td><input type="text" id="price-<?= $row['id'] ?>" class="input-price" value="<?= number_format($row['price'],0,',','.') ?>" oninput="formatCurrency(this)"></td>
<td>
<?php if($isOnSale): ?>
    <span class="badge-sale">ON SALE</span>
<?php else: ?>
    <button class="btn-sale" onclick="putToSale(<?= $row['id'] ?>)">Put to Sale</button>
<?php endif; ?>
</td>
<td>
    <div class="action-buttons">
        <!-- Save stock & price -->
        <button class="btn-save" onclick="saveProduct(<?= $row['id'] ?>)">Save</button>
        <div class="save-msg" id="msg-<?= $row['id'] ?>"></div>

        <!-- Delete entire product -->
        <button class="btn-delete" onclick="deleteProduct(<?= $row['id'] ?>)">Del Product</button>
    </div>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

<!-- Pagination -->
<div class="page-nav">
<?php for($i=1;$i<=$totalPages;$i++): ?>
    <a class="page-link <?= $i==$page?'active':'' ?>" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&limit=<?= $limit ?>"><?= $i ?></a>
<?php endfor; ?>
</div>

</div>
</div>

<script src="../../assets/app.js"></script>
</body>
</html>
