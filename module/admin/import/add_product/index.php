<?php 
require '../../db.php'; 
$stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add New Product | Admin</title>
    <link rel="stylesheet" href="../../sidebar.css">
    <link rel="stylesheet" href="../../style_ui.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .full-width { grid-column: span 2; }
        label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #475569; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #e2e8f0; border-radius: 6px; box-sizing: border-box; }
        
        /* Marketplace Style Grid */
        .image-upload-container { display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px; margin-top: 10px; }
        .image-slot { 
            position: relative; border: 2px dashed #cbd5e1; border-radius: 8px; 
            aspect-ratio: 1/1; display: flex; flex-direction: column; align-items: center; 
            justify-content: center; background: #f8fafc; cursor: pointer; overflow: hidden;
        }
        .image-slot:hover { border-color: #3b82f6; background: #f1f5f9; }
        .image-slot img { width: 100%; height: 100%; object-fit: cover; position: absolute; }
        .image-slot i { font-size: 1.5rem; color: #94a3b8; }
        .image-slot input[type="file"] { position: absolute; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 2; }
        .slot-label { font-size: 11px; color: #64748b; text-align: center; margin-top: 5px; font-weight: bold; }
    </style>
</head>
<body>

<?php include '../../sidebar.php'; ?>

<div id="main">
    <div class="toolbar">
        <div style="display: flex; align-items: center; gap: 8px;">
            <i class="fa-solid fa-plus-circle" style="color: #3b82f6; font-size: 1.2rem;"></i>
            <h2 style="margin:0;">Add Single Product</h2>
        </div>
    </div>

    <div class="card">
        <form action="process_add.php" method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="full-width">
                    <label>Judul (Name View)</label>
                    <input type="text" name="name_view" required>
                </div>

                <div>
                    <label>Kategori</label>
                    <select name="category_id" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>SKU</label>
                    <input type="text" name="sku" required>
                </div>

                <div class="full-width">
                    <label>Upload Images (Click boxes to choose from storage)</label>
                    <div class="image-upload-container">
                        <?php for($i=0; $i<6; $i++): ?>
                        <div>
                            <div class="image-slot" id="slot-<?= $i ?>">
                                <i class="fa-solid fa-plus"></i>
                                <input type="file" name="product_images[<?= $i ?>]" accept="image/*" onchange="previewFile(this, <?= $i ?>)">
                            </div>
                            <span class="slot-label"><?= $i == 0 ? 'Main' : 'Gallery '.$i ?></span>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <div>
                    <label>Nama MyBiz</label>
                    <input type="text" name="name_mybiz">
                </div>
                <div>
                    <label>Harga</label>
                    <input type="number" name="price" required>
                </div>

                <div class="full-width">
                    <label>Product Specifications</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px;">
                        <input type="text" name="specs_1" placeholder="Spec 1">
                        <input type="text" name="specs_2" placeholder="Spec 2">
                        <input type="text" name="specs_3" placeholder="Spec 3">
                    </div>
                </div>

                <div>
                    <label>Stok</label>
                    <input type="number" name="stock" value="0">
                </div>
                <div>
                    <label>Active Status</label>
                    <select name="active">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>

                <div class="full-width">
                    <label>Deskripsi</label>
                    <textarea name="description"></textarea>
                </div>

                <div class="full-width" style="text-align: right;">
                    <button type="submit" class="btn-save" style="background: #2563eb; color: white; padding: 12px 30px; border: none; border-radius: 6px; cursor: pointer;">
                        Save Product
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function previewFile(input, index) {
    const slot = document.getElementById('slot-' + index);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            // Remove icon
            const icon = slot.querySelector('i');
            if(icon) icon.style.display = 'none';
            
            // Check for existing img
            let img = slot.querySelector('img');
            if(!img) {
                img = document.createElement('img');
                slot.appendChild(img);
            }
            img.src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
</body>
</html>