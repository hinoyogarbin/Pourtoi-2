/**
 * PourToi — dashboard.js
 * Product catalog, filters, search, and product detail modal.
 */
'use strict';

// ── State ─────────────────────────────────────────────────
let allProducts = [];
let activeCategory = 'all';

// ── On load ───────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  loadProducts();
  initSearch();
  initFilterChips();
});

// ── Fetch products from API ───────────────────────────────
async function loadProducts(params = {}) {
  const grid = document.getElementById('productsGrid');
  if (!grid) return;

  // Show skeletons
  grid.innerHTML = Array(8).fill(0).map(() => `
    <div class="product-card">
      <div class="product-card__img skeleton" style="aspect-ratio:3/4"></div>
      <div class="product-card__body">
        <div class="skeleton" style="height:18px;width:70%;margin-bottom:8px;border-radius:4px"></div>
        <div class="skeleton" style="height:13px;width:40%;border-radius:4px"></div>
      </div>
    </div>`).join('');

  const qs = new URLSearchParams({ action: 'list', ...params });
  try {
    const res = await fetch(`../api/products.php?${qs}`, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    const data = await res.json();
    allProducts = data.data || [];
    renderProducts(allProducts);
  } catch (err) {
    grid.innerHTML = `<div class="empty-state" style="grid-column:1/-1">
      <div class="empty-state__icon">⚠️</div>
      <h3>Failed to load products</h3>
      <p>Please refresh the page.</p>
    </div>`;
  }
}

// ── Render product cards ──────────────────────────────────
function renderProducts(products) {
  const grid = document.getElementById('productsGrid');
  if (!grid) return;

  if (!products.length) {
    grid.innerHTML = `<div class="empty-state" style="grid-column:1/-1">
      <div class="empty-state__icon">👗</div>
      <h3>No items found</h3>
      <p>Try adjusting your search or filter.</p>
    </div>`;
    return;
  }

  grid.innerHTML = products.map(p => `
    <div class="product-card fade-up" data-id="${p.id}">
      <div class="product-card__img">
        <img src="${p.image_path ? '../' + p.image_path : '../assets/images/placeholder.svg'}"
             alt="${escHtml(p.name)}"
             onerror="this.src='../assets/images/placeholder.svg'"/>
        ${p.is_featured == 1 ? '<span class="badge badge--accent card-badge">Featured</span>' : ''}
      </div>
      <div class="product-card__body">
        <div class="product-card__name">${escHtml(p.name)}</div>
        <div class="product-card__meta">${escHtml(p.category)} · Size ${escHtml(p.size)}</div>
        <div class="product-card__price">₱${parseFloat(p.price).toLocaleString('en-PH',{minimumFractionDigits:2})}</div>
        <div class="product-card__actions">
          <button class="btn btn--secondary btn--sm" style="flex:1"
                  onclick="openProductModal(${p.id})">Details</button>
          <button class="btn btn--primary btn--sm" style="flex:1"
                  onclick="goToTryOn(${p.id})">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="3"/><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/>
            </svg>
            Try On
          </button>
        </div>
      </div>
    </div>`).join('');
}

// ── Product detail modal ──────────────────────────────────
async function openProductModal(id) {
  try {
    const res  = await fetch(`../api/products.php?action=get&id=${id}`, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    const data = await res.json();
    if (!data.success) return;
    const p = data.data;

    document.getElementById('modalImg').src =
      p.image_path ? '../' + p.image_path : '../assets/images/placeholder.svg';
    document.getElementById('modalName').textContent        = p.name;
    document.getElementById('modalCategory').textContent    = p.category;
    document.getElementById('modalSize').textContent        = p.size;
    document.getElementById('modalPrice').textContent       =
      '₱' + parseFloat(p.price).toLocaleString('en-PH', { minimumFractionDigits: 2 });
    document.getElementById('modalDescription').textContent = p.description || '—';
    document.getElementById('modalTryOnBtn').onclick        = () => goToTryOn(p.id);

    openModal('productModal');
  } catch (err) {
    showToast('Could not load product details.', 'error');
  }
}

// ── Navigate to AR try-on ─────────────────────────────────
function goToTryOn(productId) {
  closeModal('productModal');
  window.location.href = `../ar/tryon.html?product_id=${productId}`;
}

// ── Search ────────────────────────────────────────────────
function initSearch() {
  const inp = document.getElementById('searchInput');
  if (!inp) return;

  const run = debounce(() => {
    const q = inp.value.trim();
    loadProducts(buildQueryParams(q, activeCategory));
  }, 350);

  inp.addEventListener('input', run);
}

// ── Filter chips ──────────────────────────────────────────
function initFilterChips() {
  document.querySelectorAll('.filter-chip').forEach(chip => {
    chip.addEventListener('click', () => {
      document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active'));
      chip.classList.add('active');
      activeCategory = chip.dataset.category || 'all';
      const q = document.getElementById('searchInput')?.value.trim() || '';
      loadProducts(buildQueryParams(q, activeCategory));
    });
  });
}

function buildQueryParams(search, category) {
  const p = {};
  if (search)                     p.search = search;
  if (category && category !== 'all') p.category = category;
  return p;
}

// ── Utilities ─────────────────────────────────────────────
function escHtml(str) {
  return String(str ?? '')
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function debounce(fn, ms) {
  let t;
  return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); };
}
function showToast(msg, type = '') {
  let el = document.getElementById('toast');
  if (!el) { el = document.createElement('div'); el.id = 'toast'; document.body.appendChild(el); }
  el.textContent = msg;
  el.className   = 'toast show ' + type;
  clearTimeout(el._t);
  el._t = setTimeout(() => { el.className = 'toast'; }, 3200);
}
function openModal(id)  { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }
