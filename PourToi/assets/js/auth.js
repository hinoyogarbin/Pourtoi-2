/**
 * PourToi — auth.js
 * Client-side form validation for login/register pages.
 * Server handles actual authentication; this is UX-only.
 */
'use strict';

/* ── Password toggle ─────────────────────────────────────── */
function togglePw(inputId, btn) {
  const el = document.getElementById(inputId);
  if (!el) return;
  const hidden = el.type === 'password';
  el.type = hidden ? 'text' : 'password';
  btn.style.color = hidden ? 'var(--accent)' : '';
}

/* ── Password strength ────────────────────────────────────── */
(function initStrength() {
  const pw   = document.getElementById('password');
  const fill = document.getElementById('pwFill');
  if (!pw || !fill) return;
  pw.addEventListener('input', () => {
    const v = pw.value;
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
})();

/* ── Client-side validation on register ─────────────────── */
(function initRegisterValidation() {
  const form = document.getElementById('registerForm');
  if (!form) return;
  form.addEventListener('submit', function(e) {
    const pw  = document.getElementById('password');
    const cf  = document.getElementById('confirm');
    if (!pw || !cf) return;
    if (pw.value !== cf.value) {
      e.preventDefault();
      cf.style.borderColor = 'var(--error)';
      cf.setCustomValidity('Passwords do not match');
      cf.reportValidity();
    } else {
      cf.setCustomValidity('');
      cf.style.borderColor = '';
    }
  });
})();
