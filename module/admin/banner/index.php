<?php
require '../db.php';

// Fetch all banners from the banner_promo table
$stmt = $pdo->query("SELECT * FROM banner_promo ORDER BY created_at DESC");
$banners = $stmt->fetchAll(PDO::FETCH_ASSOC);

$projectRoot = realpath(__DIR__ . '/../../../');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Banners | Admin</title>

    <link rel="stylesheet" href="../sidebar.css">
    <link rel="stylesheet" href="../app.js">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        /* Compact UI Adjustments for Banners */
        #main { padding: 15px; }
        .banner-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); 
            gap: 15px; 
            margin-top: 20px;
        }
        .banner-card { padding: 15px; margin: 0; }
        .banner-preview { 
            width: 100%; 
            height: 160px; 
            object-fit: cover; 
            border-radius: 6px; 
            margin-top: 10px;
            border: 1px solid #e2e8f0;
        }
        .upload-zone { 
            background: #f8fafc; 
            border: 1px dashed #cbd5e1; 
            padding: 12px; 
            border-radius: 8px; 
        }
    </style>
</head>
<body>

<?php require '../sidebar.php'; ?>

<div id="main">
    <div class="toolbar">
        <div style="display: flex; align-items: center; gap: 8px;">
            <i class="fa-solid fa-images" style="color: #3b82f6;"></i>
            <h2 style="margin:0; font-size: 1.2rem;">Promotion Banners</h2>
        </div>
    </div>

    <div class="card" style="margin: 0 0 20px 0;">
        <h3 style="font-size: 1rem; margin-top: 0;">Add New Banner</h3>
        <div class="upload-zone">
            <form action="upload_banner.php" method="POST" enctype="multipart/form-data" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <input type="text" name="title" placeholder="Banner Title" class="input-number" style="width: 250px;" required>
                <input type="file" name="banner_image" accept=".jpg,.jpeg,.png" required style="font-size: 13px;">
                <button type="submit" class="btn-save">
                    <i class="fa-solid fa-plus"></i> Add Banner
                </button>
            </form>
        </div>
    </div>

    <div class="banner-grid">
        <?php foreach ($banners as $banner): 
            $imgPath = "../../../" . ltrim($banner['url'], '/');
            $fullPath = $projectRoot . "/" . ltrim($banner['url'], '/');
            $exists = file_exists($fullPath);
        ?>
            <div class="card banner-card">
                <div style="display:flex; justify-content: space-between; align-items: flex-start;">
                    <h3 style="font-size: 0.9rem; margin:0;"><?php echo htmlspecialchars($banner['title']); ?></h3>
                    <div class="action-buttons">
                        <form action="upload_banner.php" method="POST" onsubmit="return confirm('Delete this banner?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $banner['id']; ?>">
                            <button type="submit" class="btn-delete" style="padding: 4px 8px; font-size: 11px;">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <?php if ($exists): ?>
                    <img src="<?php echo $imgPath; ?>" class="banner-preview">
                <?php else: ?>
                    <div class="banner-preview" style="display:grid; place-items:center; background:#f1f5f9; color:#94a3b8;">
                        <i class="fa-solid fa-image-slash" style="font-size: 2rem;"></i>
                    </div>
                <?php endif; ?>
                
                <div style="margin-top: 8px; font-size: 0.75rem; color: #64748b;">
                    Added: <?php echo date('d M Y', strtotime($banner['created_at'])); ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script src="../../../assets/app.js"></script>
<?php if (isset($_GET['status'])): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const status = "<?php echo htmlspecialchars($_GET['status']); ?>";
        // Assuming showToast is added to your app.js
        if (typeof showToast === "function") {
            showToast(status === 'success' ? 'Banner updated!' : 'Error processing request', status);
        }
        window.history.replaceState({}, document.title, window.location.pathname);
    });
</script>
<?php endif; ?>
</body>
</html>