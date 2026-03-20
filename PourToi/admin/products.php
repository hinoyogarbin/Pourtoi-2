<?php
/**
 * PourToi — Admin Products
 * admin/products.php
 */
require_once __DIR__ . '/../config/database.php';
requireAdmin('../dashboard/index.php');

$username = $_SESSION['username'];
$role     = $_SESSION['role'];

// Fetch all products
$products = db()->query('SELECT * FROM products ORDER BY created_at DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manage Products — PourToi Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <link rel="stylesheet" href="../assets/css/dashboard.css"/>
</head>
<body>
<button class="sidebar-toggle" onclick="document.querySelector('.sidebar').classList.toggle('open')">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
</button>

<div class="app-shell">
  <?php include __DIR__ . '/../dashboard/partials/sidebar.php'; ?>
  <div class="main-content">
    <header class="topbar">
      <div class="topbar__left">
        <span class="topbar__title">Manage Products</span>
      </div>
      <div class="topbar__right">
        <button class="btn btn--primary btn--sm" onclick="openModal('addProductModal')">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px">
            <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
          </svg>
          Add Product
        </button>
      </div>
    </header>

    <main class="content">
      <div class="page-header fade-up">
        <h1>Products</h1>
        <p><?= count($products) ?> items in catalog</p>
      </div>

      <!-- Products table -->
      <div class="table-wrap fade-up">
        <table id="productsTable">
          <thead>
            <tr>
              <th>Image</th><th>Name</th><th>Category</th><th>Size</th>
              <th>Price</th><th>Featured</th><th>Added</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($products as $p): ?>
            <tr>
              <td>
                <img src="<?= $p['image_path'] ? '../' . htmlspecialchars($p['image_path']) : '../assets/images/placeholder.svg' ?>"
                     alt="" style="width:44px;height:44px;border-radius:8px;object-fit:cover;"
                     onerror="this.src='../assets/images/placeholder.svg'"/>
              </td>
              <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
              <td><span class="badge badge--muted"><?= htmlspecialchars($p['category']) ?></span></td>
              <td><?= htmlspecialchars($p['size']) ?></td>
              <td>₱<?= number_format($p['price'], 2) ?></td>
              <td>
                <?php if ($p['is_featured']): ?>
                  <span class="badge badge--accent">Yes</span>
                <?php else: ?>
                  <span class="badge badge--muted">No</span>
                <?php endif; ?>
              </td>
              <td style="font-size:12px;color:var(--ink-muted);">
                <?= date('M j, Y', strtotime($p['created_at'])) ?>
              </td>
              <td>
                <div style="display:flex;gap:6px;">
                  <button class="btn btn--secondary btn--sm"
                          onclick="editProduct(<?= htmlspecialchars(json_encode($p)) ?>)">Edit</button>
                  <button class="btn btn--danger btn--sm"
                          onclick="deleteProduct(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['name'])) ?>')">Del</button>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</div>

<!-- Add / Edit Product Modal -->
<div class="modal-overlay" id="addProductModal" onclick="if(event.target===this)closeModal('addProductModal')">
  <div class="modal">
    <div class="modal__header">
      <h3 class="modal__title" id="modalFormTitle">Add Product</h3>
      <button class="modal__close" onclick="closeModal('addProductModal')">×</button>
    </div>

    <form id="productForm" enctype="multipart/form-data">
      <input type="hidden" name="action" id="formAction" value="create"/>
      <input type="hidden" name="id" id="formId"/>

      <div class="form-row">
        <div class="form-field">
          <label for="pName">Product Name</label>
          <input type="text" id="pName" name="name" required placeholder="e.g. Floral Dress"/>
        </div>
        <div class="form-field">
          <label for="pCategory">Category</label>
          <select id="pCategory" name="category">
            <option>Top</option><option>Dress</option>
            <option>Jacket</option><option>Bottom</option><option>Accessory</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-field">
          <label for="pSize">Size</label>
          <select id="pSize" name="size">
            <option>XS</option><option>S</option><option selected>M</option>
            <option>L</option><option>XL</option><option>XXL</option>
          </select>
        </div>
        <div class="form-field">
          <label for="pPrice">Price (₱)</label>
          <input type="number" id="pPrice" name="price" min="0" step="0.01" value="0"/>
        </div>
      </div>
      <div class="form-field">
        <label for="pDescription">Description</label>
        <textarea name="description" id="pDescription" rows="3" placeholder="Short description…"></textarea>
      </div>
      <div class="form-row">
        <div class="form-field">
          <label for="pImage">Product Image</label>
          <input type="file" id="pImage" name="image" accept="image/*" class="no-style"
                 style="padding:8px;border:1.5px solid var(--cream-dark);border-radius:var(--radius-sm);width:100%;background:var(--cream);font-size:13px;"/>
        </div>
        <div class="form-field">
          <label for="pModel">3D Model Path (.glb)</label>
          <input type="text" id="pModel" name="model_path" placeholder="assets/models/shirt.glb"/>
        </div>
      </div>
      <div class="form-field">
        <label class="checkbox-label">
          <input type="checkbox" name="is_featured" id="pFeatured" value="1"/>
          <span class="checkmark"></span>
          Mark as Featured
        </label>
      </div>

      <div style="display:flex;gap:10px;margin-top:8px;">
        <button type="button" onclick="closeModal('addProductModal')"
                class="btn btn--ghost" style="flex:1">Cancel</button>
        <button type="submit" class="btn btn--primary" style="flex:2" id="submitBtn">
          Save Product
        </button>
      </div>
    </form>
  </div>
</div>

<div id="toast"></div>
<script src="../assets/js/main.js"></script>
<script>
function openModal(id)  { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }

// ── Product form submit ────────────────────────────────────
document.getElementById('productForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn = document.getElementById('submitBtn');
  btn.disabled = true;
  btn.textContent = 'Saving…';

  const fd = new FormData(this);
  // Checkbox fix
  if (!this.querySelector('#pFeatured').checked) fd.set('is_featured', '0');

  try {
    const res  = await fetch('../api/products.php', { method:'POST', body:fd });
    const data = await res.json();
    if (data.success) {
      showToast('Product saved!', 'success');
      setTimeout(() => location.reload(), 900);
    } else {
      showToast(data.message || 'Error saving product.', 'error');
      btn.disabled = false; btn.textContent = 'Save Product';
    }
  } catch(err) {
    showToast('Network error.', 'error');
    btn.disabled = false; btn.textContent = 'Save Product';
  }
});

// ── Pre-fill edit form ─────────────────────────────────────
function editProduct(p) {
  document.getElementById('modalFormTitle').textContent = 'Edit Product';
  document.getElementById('formAction').value   = 'update';
  document.getElementById('formId').value       = p.id;
  document.getElementById('pName').value        = p.name;
  document.getElementById('pCategory').value    = p.category;
  document.getElementById('pSize').value        = p.size;
  document.getElementById('pPrice').value       = p.price;
  document.getElementById('pDescription').value = p.description || '';
  document.getElementById('pModel').value       = p.model_path  || '';
  document.getElementById('pFeatured').checked  = p.is_featured == 1;
  openModal('addProductModal');
}

// ── Delete product ─────────────────────────────────────────
async function deleteProduct(id, name) {
  if (!confirm(`Delete "${name}"? This cannot be undone.`)) return;
  const fd = new FormData();
  fd.append('action', 'delete');
  fd.append('id', id);
  const res  = await fetch('../api/products.php', { method:'POST', body:fd });
  const data = await res.json();
  if (data.success) {
    showToast('Product deleted.', '');
    setTimeout(() => location.reload(), 700);
  } else {
    showToast('Delete failed.', 'error');
  }
}

function showToast(msg, type='') {
  let el = document.getElementById('toast');
  el.textContent = msg; el.className = 'toast show '+type;
  clearTimeout(el._t); el._t = setTimeout(()=>{ el.className='toast'; },3000);
}
</script>
</body>
</html>
