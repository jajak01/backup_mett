<?php 
require '../db.php'; 
$root = "../"; // We go up one level to reach admin/ where sidebar.php and sidebar.css live
?>
<!DOCTYPE html>
<html>
<head>
    <title>Import Products</title>
    <link rel="stylesheet" href="../sidebar.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../style_ui.css">
</head>
<body>

<?php include '../sidebar.php'; ?>

<div id="main">

    <div class="container">
        <a href="../index.php" class="back-link">← Back to Dashboard</a>
        <h2>Import Products</h2>

        <div style="margin-bottom: 20px;">
            <h3>1. Blank CSV Template:</h3>
            <a href="download_template.php" class="btn btn-blue">DOWNLOAD BLANK TEMPLATE</a>
        </div>

        <hr>

        <form action="import_insert.php" method="post" enctype="multipart/form-data">
            <h3>2. Upload New Products CSV:</h3>
            <input type="file" name="csv" required>
            <button type="submit" class="btn btn-green">START IMPORT</button>
        </form>
    </div>
</div>

</body>
</html>