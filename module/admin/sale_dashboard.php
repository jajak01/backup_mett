<?php
require 'db.php';

$search = $_GET['search'] ?? '';
$limit  = (int)($_GET['limit'] ?? 30);
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

/* Count sale products */
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM product_sales ps 
    JOIN products p ON p.id = ps.product_id 
    WHERE p.name_view LIKE ?
");
$stmt->execute(["%$search%"]);
$totalRows = $stmt->fetchColumn();
$totalPages = ceil($totalRows / $limit);

/* Fetch sale products */
$sql = "
SELECT 
    ps.id AS sale_id,
    p.id AS product_id,
    p.name_view,
    p.stock,
    p.price AS normal_price,
    ps.sale_price,
    (SELECT url FROM product_images WHERE product_id = p.id LIMIT 1) AS img_url
FROM product_sales ps
JOIN products p ON p.id = ps.product_id
WHERE p.name_view LIKE ?
ORDER BY ps.id DESC
LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute(["%$search%"]);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Sale Dashboard</title>
    <link rel="stylesheet" href="sidebar.css">
    <link rel="stylesheet" href="../../assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<div id="main">
<div class="card">

<div class="toolbar">
    <form class="search-box" method="get">
        <i class="fas fa-search search-icon"></i>
        <input type="text" name="search" placeholder="Search product..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit">Search</button>
    </form>

    <div>
        Show 
        <select onchange="changeLimit(this.value)">
            <?php foreach([10,30,50,100] as $l): ?>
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
<th>Normal Price</th>
<th>Sale Price</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php while($row=$stmt->fetch()): 
    $imgSrc = $row['img_url'] ? "../../".$row['img_url'] : "../../assets/no-image.png";
?>
<tr>
<td><div class="img-cell"><img src="<?= $imgSrc ?>" onerror="this.src='../../assets/no-image.png'"></div></td>
<td><?= htmlspecialchars($row['name_view']) ?></td>
<td><?= $row['stock'] ?></td>
<td><input class="input-price" value="<?= number_format($row['normal_price'],0,',','.') ?>" readonly></td>
<td><input id="sale-price-<?= $row['sale_id'] ?>" class="input-price" value="<?= number_format($row['sale_price'],0,',','.') ?>" oninput="formatCurrency(this)"></td>
<td>
    <div class="action-buttons">
        <button class="btn-save" onclick="saveProductOrSale(<?= $row['sale_id'] ?>, true)">Save</button>
        <button class="btn-delete" onclick="deleteItem(<?= $row['sale_id'] ?>, true)">Delete</button>
        <div class="save-msg" id="msg-<?= $row['sale_id'] ?>"></div>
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
