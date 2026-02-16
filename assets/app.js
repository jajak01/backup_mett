/* Format input as currency like 1.000.000 */
function formatCurrency(input) {
    let value = input.value.replace(/\D/g,'');
    input.value = value.replace(/\B(?=(\d{3})+(?!\d))/g,'.');
}

/* Save product stock or price (index.php) */
function saveProduct(id) {
    const stockEl = document.getElementById('stock-' + id);
    const priceEl = document.getElementById('price-' + id);
    const msgEl   = document.getElementById('msg-' + id);

    if (!msgEl) return;

    const stock = stockEl ? stockEl.value : '';
    const price = priceEl ? priceEl.value.replace(/\./g,'') : '';

    msgEl.innerText = "Saving...";

    fetch('quick_update.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}&stock=${stock}&price=${price}`
    })
    .then(r => r.text())
    .then(r => {
        if(r.trim() === "OK") {
            msgEl.innerText = "✅ Saved";
            showToast("Product updated successfully!", "success");
        } else {
            msgEl.innerText = "❌ Error";
            showToast("Update failed: " + r, "error");
        }
        setTimeout(()=>{ msgEl.innerText = ""; }, 2000);
    })
    .catch(()=>{ 
        msgEl.innerText="❌ Network error";
        showToast("Network error. Check your connection.", "error");
    });
}

/* Save sale item price (sale_dashboard.php) */
function saveProductOrSale(saleId, isSale=false){
    const priceInput = document.getElementById('sale-price-' + saleId);
    const msgEl = document.getElementById('msg-' + saleId);
    if(!priceInput || !msgEl) return;

    const salePrice = priceInput.value.replace(/\./g,'');
    msgEl.innerText = "Saving...";

    fetch('quick_update.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`action=update_sale_price&sale_id=${saleId}&sale_price=${encodeURIComponent(salePrice)}`
    }).then(r=>r.text()).then(r=>{
        if(r.trim()==="OK") {
            msgEl.innerText = "✅ Saved";
            showToast("Sale price updated!", "success");
        } else {
            msgEl.innerText = "❌ Error";
            showToast("Error: " + r, "error");
        }
        setTimeout(()=>{ msgEl.innerText = ""; },2000);
    }).catch(()=>{ 
        msgEl.innerText="❌ Network error";
        showToast("Network error", "error");
    });
}

/* Put product to sale */
function putToSale(productId){
    fetch('quick_update.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`action=put_to_sale&product_id=${productId}`
    }).then(r=>r.text()).then(r=>{
        if(r.trim()==="OK") {
            showToast("Product is now on sale!");
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(r, "error");
        }
    });
}

/* Delete sale or product */
function deleteItem(id, isSale=false){
    if(!confirm("Are you sure to delete?")) return;
    let body = isSale ? `action=delete_sale&id=${id}` : `id=${id}`;
    
    fetch('quick_update.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body: body
    }).then(r=>r.text()).then(r=>{
        if(r.trim()==="OK") {
            showToast("Item deleted");
            location.reload();
        } else {
            showToast("Error: " + r, "error");
        }
    });
}

/* Delete entire product */
function deleteProduct(productId){
    if(!confirm("Are you sure you want to delete this product and all its images?")) return;

    fetch('quick_update.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`action=delete_product&id=${productId}`
    })
    .then(r => r.text())
    .then(r => {
        if(r.trim() === "OK"){
            showToast("Product deleted permanently");
            location.reload();
        } else {
            showToast("Error: " + r, "error");
        }
    });
}

/* Change table limit */
function changeLimit(limit){
    const params = new URLSearchParams(window.location.search);
    params.set('limit', limit);
    params.set('page', 1);
    window.location.href = "?" + params.toString();
}

/* Toggle Preview Boxes */
function togglePreview(type) {
    const box = document.getElementById("preview-" + type);
    if (box) box.classList.toggle("active");
}

/**
 * Display a professional toast notification
 */
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.style.position = 'fixed';
    toast.style.top = '20px';
    toast.style.right = '20px';
    toast.style.padding = '12px 24px';
    toast.style.borderRadius = '8px';
    toast.style.color = '#fff';
    toast.style.zIndex = '9999';
    toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
    toast.style.fontWeight = '500';
    toast.style.display = 'flex';
    toast.style.alignItems = 'center';
    toast.style.gap = '10px';
    toast.style.transition = 'all 0.3s ease';
    
    toast.style.backgroundColor = type === 'success' ? '#10b981' : '#ef4444';
    
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    toast.innerHTML = `<i class="fa-solid ${icon}"></i> ${message}`;

    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-20px)';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}