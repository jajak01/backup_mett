<?php
require '../db.php';

/* Fetch price list data */
$stmt = $pdo->query("SELECT * FROM price_lists");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* Re-index by type */
$lists = [];
foreach ($rows as $row) {
    $lists[$row['type']] = $row;
}

$types = ['komponen', 'laptop'];

/* Resolve project root */
$projectRoot = realpath(__DIR__ . '/../../../');
if (!$projectRoot) die("Project root not found");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Price Lists</title>

    <!-- Your existing sidebar CSS -->
    <link rel="stylesheet" href="../sidebar.css">

    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        body { margin:0; font-family:sans-serif; background:#f4f4f4; }
        h2 { margin-top:0; }

        .container { display:flex; gap:20px; flex-wrap:wrap; }

        .section {
            background:#fff;
            padding:20px;
            border-radius:8px;
            width:500px;
            box-shadow:0 2px 5px rgba(0,0,0,.1);
        }

        .pdf-container {
            height:500px;
            background:#525659;
            margin-top:10px;
            border-radius:4px;
            overflow:hidden;
        }

        iframe { width:100%; height:100%; border:none; }

        .date-text { color:#d9534f; font-weight:bold; }

        .empty-msg {
            color:#fff;
            display:flex;
            align-items:center;
            justify-content:center;
            height:100%;
            text-align:center;
            padding:20px;
        }

        .upload-row {
            background:#f9f9f9;
            padding:10px;
            border-radius:5px;
            margin-bottom:10px;
        }
    </style>
</head>
<body>

<?php require '../sidebar.php'; ?>

<div id="main">

    <h2>📄 Manage PDF Price Lists</h2>
    <hr>

    <div class="container">

    <?php foreach ($types as $type):

        $current = $lists[$type] ?? null;
        $updateDate = $current['update_date'] ?? null;
        $dbPath = $current['url_pricelist'] ?? '';

        $displayPath = '';
        $fullPath = '';
        $fileExists = false;

        if ($dbPath) {
            $displayPath = "../../../" . ltrim($dbPath, '/');
            $fullPath = $projectRoot . "/" . ltrim($dbPath, '/');
            $fileExists = file_exists($fullPath);
        }
    ?>

        <div class="section">
            <h3>Price List <?php echo ucfirst($type); ?></h3>

            <p>
                Last Update:
                <span class="date-text">
                    <?php echo $updateDate ? date("d M Y - H:i", strtotime($updateDate)) : "Never"; ?>
                </span>
            </p>

            <div class="upload-row">
                <form action="upload_pricelist.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="type" value="<?php echo htmlspecialchars($type); ?>">
                    <input type="file" name="pdf_file" accept=".pdf" required>
                    <button type="submit">Upload & Update</button>
                </form>
            </div>

            <div class="pdf-container">
                <?php if ($fileExists): ?>
                    <iframe src="<?php echo htmlspecialchars($displayPath); ?>#toolbar=0"></iframe>
                <?php else: ?>
                    <div class="empty-msg">
                        <div>
                            ⚠️ No PDF Found<br>
                            <small><?php echo htmlspecialchars($dbPath ?: 'No path in DB'); ?></small>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        </div>

    <?php endforeach; ?>

    </div>

</div>

</body>
</html>
