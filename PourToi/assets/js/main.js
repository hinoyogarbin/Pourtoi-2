/**
 * PourToi — main.js
 * Shared utilities used across all pages.
 */

'use strict';

/* ── Toast notification ──────────────────────────────────── */
function showToast(msg, type = '', duration = 3000) {
  let el = document.getElementById('toast');
  if (!el) {
    el = document.createElement('div');
    el.id = 'toast';
    document.body.appendChild(el);
  }
  el.textContent = msg;
  el.className   = 'toast show ' + type;
  clearTimeout(el._timer);
  el._timer = setTimeout(() => { el.className = 'toast'; }, duration);
}

/* ── Password toggle ─────────────────────────────────────── */
function togglePw(inputId, btn) {
  const el = document.getElementById(inputId);
  if (!el) return;
  const hidden = el.type === 'password';
  el.type = hidden ? 'text' : 'password';
  btn.style.color = hidden ? 'var(--accent)' : '';
}

/* ── Password strength meter ─────────────────────────────── */
function initPwStrength(inputId, fillId) {
  const el   = document.getElementById(inputId);
  const fill = document.getElementById(fillId);
  if (!el || !fill) return;
  el.addEventListener('input', () => {
    const v = el.value;
    let s = 0;
    if (v.length >= 8)           s++;
    if (/[A-Z]/.test(v))         s++;
    if (/[0-9]/.test(v))         s++;
    if (/[^A-Za-z0-9]/.test(v))  s++;
    const colors = ['','#c0392b','#e67e22','#f1c40f','#27ae60'];
    const pcts   = ['0%','25%','50%','75%','100%'];
    fill.style.width      = pcts[s];
    fill.style.background = colors[s];
  });
}

/* ── Simple API fetch helper ─────────────────────────────── */
async function api(url, opts = {}) {
  const defaults = {
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
  };
  const res  = await fetch(url, Object.assign(defaults, opts));
  const data = await res.json();
  return data;
}

async function apiPost(url, body = {}) {
  const fd = new FormData();
  Object.entries(body).forEach(([k, v]) => fd.append(k, v));
  return api(url, { method: 'POST', body: fd });
}

/* ── Sidebar toggle (mobile) ─────────────────────────────── */
function initSidebar() {
  const toggle  = document.querySelector('.sidebar-toggle');
  const sidebar = document.querySelector('.sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  if (!toggle || !sidebar) return;

  toggle.addEventListener('click', () => {
    sidebar.classList.toggle('open');
    if (overlay) overlay.classList.toggle('open');
  });
  if (overlay) {
    overlay.addEventListener('click', () => {
      sidebar.classList.remove('open');
      overlay.classList.remove('open');
    });
  }
}

/* ── Modal helpers ───────────────────────────────────────── */
function openModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.add('open');
}
function closeModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.remove('open');
}

/* ── Format date ─────────────────────────────────────────── */
function fmtDate(str) {
  if (!str) return '—';
  return new Date(str).toLocaleDateString('en-US', {
    year: 'numeric', month: 'short', day: 'numeric'
  });
}

/* ── Debounce ────────────────────────────────────────────── */
function debounce(fn, ms = 300) {
  let t;
  return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
}

/* ── Init on DOMContentLoaded ────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  initSidebar();
  initPwStrength('password', 'pwFill');
  initPwStrength('reg-password', 'pwFill');
});
