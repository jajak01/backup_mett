<?php 
require '../db.php'; 
$root = "../"; 
?>
<!DOCTYPE html>
<html>
<head>
    <title>Export & Update</title>
    <link rel="stylesheet" href="../sidebar.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../style_ui.css">
</head>
<body>

<?php include '../sidebar.php'; ?>

<div id="main">
    
    <div class="container">
        <a href="../index.php" class="back-link">← Back to Dashboard</a>
        <h2>Export & Update</h2>

        <form action="export_by_category.php" method="get">
            <h3>1. Download Category Template:</h3>
            <select name="category_id" required>
                <option value="">-- Choose category --</option>
                <option value="all" style="font-weight: bold; color: #007bff;">-- ALL CATEGORIES --</option>
                
                <?php
                foreach($pdo->query("SELECT id, name FROM categories ORDER BY name") as $c){
                    echo "<option value='{$c['id']}'>{$c['name']}</option>";
                }
                ?>
            </select>
            <button type="submit" class="btn btn-blue">DOWNLOAD CSV</button>
        </form>

        <hr>

        <form action="export_update_sql.php" method="post" enctype="multipart/form-data">
            <h3>2. Upload Updated CSV (17 Columns):</h3>
            <input type="file" name="csv" required>
            <button type="submit" class="btn btn-green">UPLOAD & UPDATE</button>
        </form>
        
        <div style="margin-top: 10px; font-size: 0.85em; color: #666;">
            <p><strong>Note:</strong> The CSV expects 17 columns including 6 image slots (0-5) and 3 specification columns.</p>
        </div>
    </div>
</div>

</body>
</html>