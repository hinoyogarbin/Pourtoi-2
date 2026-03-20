/**
 * PourToi — ar.js
 * AR Virtual Try-On module using Three.js + MindAR.
 *
 * Architecture:
 *   • MindAR handles face/body anchor tracking via the webcam.
 *   • Three.js renders the 3D clothing model on top of the camera feed.
 *   • Controls: scale, rotate X/Y, position offset.
 *   • Screenshot: canvas composite of video + Three.js canvas.
 *   • Saving: POST to api/save_tryon.php.
 */

'use strict';

// ── AR state ──────────────────────────────────────────────
const ARState = {
  mindarThree:   null,
  renderer:      null,
  scene:         null,
  camera:        null,
  anchor:        null,
  clothingGroup: null,   // Three.Group holding current model
  loader:        null,
  isRunning:     false,
  currentModel:  null,
  productId:     null,
  products:      [],     // all available products for switching

  // transform controls
  scale:    1.0,
  rotY:     0,
  posX:     0,
  posY:     -0.3,        // default: slightly below face anchor
};

// ── DOM refs ──────────────────────────────────────────────
const $ = id => document.getElementById(id);
const statusEl   = () => $('arStatus');
const loadingEl  = () => $('arLoading');

// ── Bootstrap ─────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', async () => {
  // Read product_id from URL
  const params  = new URLSearchParams(location.search);
  ARState.productId = parseInt(params.get('product_id')) || null;

  // Fetch product list for the switcher
  await fetchProducts();

  // Init controls
  initSliders();
  initProductSwitcher();
  initButtons();

  // Start AR
  await startAR();
});

// ── Fetch products ─────────────────────────────────────────
async function fetchProducts() {
  try {
    const res  = await fetch('../api/products.php?action=list', {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    const data = await res.json();
    ARState.products = data.data || [];
  } catch { /* silent */ }
}

// ── Start AR session ──────────────────────────────────────
async function startAR() {
  setStatus('Initialising camera…');
  showLoading(true);

  try {
    // MindAR.js is loaded via CDN in tryon.html
    const { MindARThree } = window.MINDAR.FACE;

    ARState.mindarThree = new MindARThree({
      container: document.getElementById('arContainer'),
      uiLoading: 'no',
      uiScanning: 'no',
      uiError: 'no',
    });

    const { renderer, scene, camera } = ARState.mindarThree;
    ARState.renderer = renderer;
    ARState.scene    = scene;
    ARState.camera   = camera;

    // Lighting
    const ambient = new THREE.AmbientLight(0xffffff, 0.8);
    const dirLight = new THREE.DirectionalLight(0xffffff, 0.6);
    dirLight.position.set(2, 4, 3);
    scene.add(ambient, dirLight);

    // Face anchor #0 = forehead/nose area
    ARState.anchor = ARState.mindarThree.addAnchor(1);

    // Clothing group attached to anchor
    ARState.clothingGroup = new THREE.Group();
    ARState.anchor.group.add(ARState.clothingGroup);

    // Load initial model
    ARState.loader = new THREE.GLTFLoader();
    if (ARState.productId) {
      await loadClothingModel(ARState.productId);
    } else if (ARState.products.length) {
      await loadClothingModel(ARState.products[0].id);
    }

    await ARState.mindarThree.start();
    ARState.isRunning = true;

    renderer.setAnimationLoop(() => {
      renderer.render(scene, camera);
    });

    setStatus('AR active — move to see overlay');
    showLoading(false);
    $('arControls')?.classList.remove('hidden');
    $('arCapture')?.classList.remove('hidden');

  } catch (err) {
    console.error('[AR] Start failed:', err);
    setStatus('Camera access denied or unsupported browser.');
    showLoading(false);
    showFallback(err.message);
  }
}

// ── Load / swap clothing model ─────────────────────────────
async function loadClothingModel(productId) {
  const product = ARState.products.find(p => p.id == productId);
  if (!product) return;

  ARState.productId = productId;

  // Clear existing model
  while (ARState.clothingGroup.children.length) {
    ARState.clothingGroup.remove(ARState.clothingGroup.children[0]);
  }

  // Update UI
  const nameEl = $('currentItemName');
  if (nameEl) nameEl.textContent = product.name;

  if (!product.model_path) {
    // Fallback: coloured box placeholder
    const geo = new THREE.BoxGeometry(0.35, 0.45, 0.05);
    const mat = new THREE.MeshStandardMaterial({ color: 0xc8956c, transparent: true, opacity: 0.85 });
    const mesh = new THREE.Mesh(geo, mat);
    ARState.clothingGroup.add(mesh);
    applyTransform();
    return;
  }

  return new Promise((resolve, reject) => {
    ARState.loader.load(
      '../' + product.model_path,
      (gltf) => {
        ARState.clothingGroup.add(gltf.scene);
        applyTransform();
        resolve();
      },
      undefined,
      (err) => {
        console.warn('[AR] Model load failed, using placeholder.', err);
        // Fallback box
        const geo  = new THREE.BoxGeometry(0.35, 0.45, 0.05);
        const mat  = new THREE.MeshStandardMaterial({ color: 0xc8956c, transparent: true, opacity: 0.85 });
        const mesh = new THREE.Mesh(geo, mat);
        ARState.clothingGroup.add(mesh);
        applyTransform();
        resolve();
      }
    );
  });
}

// ── Apply current transform ────────────────────────────────
function applyTransform() {
  const g = ARState.clothingGroup;
  if (!g) return;
  g.scale.setScalar(ARState.scale);
  g.rotation.y = ARState.rotY;
  g.position.set(ARState.posX, ARState.posY, 0);
}

// ── Control sliders ────────────────────────────────────────
function initSliders() {
  const bind = (id, key, factor = 1) => {
    const el = $(id);
    if (!el) return;
    el.addEventListener('input', () => {
      ARState[key] = parseFloat(el.value) * factor;
      applyTransform();
    });
  };
  bind('scaleSlider', 'scale', 1);
  bind('rotateSlider', 'rotY', Math.PI / 180);  // degrees → radians
  bind('posXSlider',  'posX', 0.01);
  bind('posYSlider',  'posY', 0.01);
}

// ── Product switcher ───────────────────────────────────────
function initProductSwitcher() {
  const container = $('productSwitcher');
  if (!container || !ARState.products.length) return;

  container.innerHTML = ARState.products.map(p => `
    <div class="switcher-item ${p.id == ARState.productId ? 'active' : ''}"
         data-id="${p.id}"
         onclick="switchProduct(${p.id})">
      <img src="${p.image_path ? '../' + p.image_path : '../assets/images/placeholder.svg'}"
           alt="${p.name}"
           onerror="this.src='../assets/images/placeholder.svg'"/>
      <span>${p.name}</span>
    </div>`).join('');
}

async function switchProduct(productId) {
  document.querySelectorAll('.switcher-item').forEach(el => {
    el.classList.toggle('active', el.dataset.id == productId);
  });
  setStatus('Loading outfit…');
  await loadClothingModel(productId);
  setStatus('AR active');
}

// ── Buttons ────────────────────────────────────────────────
function initButtons() {
  $('btnScreenshot')?.addEventListener('click', captureScreenshot);
  $('btnSave')?.addEventListener('click',       saveToCollection);
  $('btnStop')?.addEventListener('click',       stopAR);
  $('btnRestart')?.addEventListener('click',    () => { stopAR(); startAR(); });
}

// ── Screenshot capture ─────────────────────────────────────
function captureScreenshot() {
  if (!ARState.renderer) {
    showToast('AR not running.', 'error'); return;
  }

  // Composite: video frame + three.js canvas
  const arCanvas  = ARState.renderer.domElement;
  const video     = document.querySelector('#arContainer video');
  const composite = document.createElement('canvas');
  composite.width  = arCanvas.width;
  composite.height = arCanvas.height;
  const ctx = composite.getContext('2d');

  if (video) {
    ctx.drawImage(video, 0, 0, composite.width, composite.height);
  }
  ctx.drawImage(arCanvas, 0, 0);

  const dataUrl = composite.toDataURL('image/jpeg', 0.9);

  // Preview
  const preview = $('screenshotPreview');
  if (preview) {
    preview.src = dataUrl;
    preview.style.display = 'block';
  }

  // Store for saving
  window._lastScreenshot = dataUrl;
  showToast('Screenshot taken! Hit "Save" to keep it.', 'success');
}

// ── Save to collection ─────────────────────────────────────
async function saveToCollection() {
  if (!window._lastScreenshot) {
    showToast('Take a screenshot first.', ''); return;
  }

  const btn = $('btnSave');
  if (btn) btn.disabled = true;

  try {
    const fd = new FormData();
    fd.append('product_id',          ARState.productId);
    fd.append('screenshot',          window._lastScreenshot);
    fd.append('save_to_collection',  '1');

    const res  = await fetch('../api/save_tryon.php', {
      method:  'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body:    fd,
    });
    const data = await res.json();

    if (data.success) {
      showToast('Saved to your collection! 🎉', 'success');
      window._lastScreenshot = null;
    } else {
      showToast(data.message || 'Save failed.', 'error');
    }
  } catch (err) {
    showToast('Network error. Please try again.', 'error');
  } finally {
    if (btn) btn.disabled = false;
  }
}

// ── Stop AR ────────────────────────────────────────────────
function stopAR() {
  if (ARState.mindarThree && ARState.isRunning) {
    ARState.mindarThree.stop();
    ARState.isRunning = false;
  }
}

// ── Helpers ───────────────────────────────────────────────
function setStatus(msg) {
  const el = statusEl();
  if (el) el.textContent = msg;
}
function showLoading(show) {
  const el = loadingEl();
  if (el) el.style.display = show ? 'flex' : 'none';
}
function showFallback(errMsg = '') {
  const fb = $('arFallback');
  if (fb) {
    fb.classList.remove('hidden');
    if (errMsg) fb.querySelector('.fallback-error').textContent = errMsg;
  }
}
function showToast(msg, type = '') {
  let el = document.getElementById('toast');
  if (!el) { el = document.createElement('div'); el.id = 'toast'; document.body.appendChild(el); }
  el.textContent = msg;
  el.className   = 'toast show ' + type;
  clearTimeout(el._t);
  el._t = setTimeout(() => { el.className = 'toast'; }, 3500);
}
