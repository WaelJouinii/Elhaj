/* ============================================================
   Café Manager — Global Application Shell
   SPA router · Toast · Clock · Session status
   ============================================================ */

'use strict';

// ── Page metadata ──────────────────────────────────────────────
const PAGE_META = {
  dashboard:  { title: 'Dashboard',     breadcrumb: 'Overview' },
  tables:     { title: 'Tables',        breadcrumb: 'Table Management' },
  pos:        { title: 'POS / Orders',  breadcrumb: 'Point of Sale' },
  products:   { title: 'Products',      breadcrumb: 'Inventory › Products' },
  stock:      { title: 'Stock',         breadcrumb: 'Inventory › Stock Management' },
  purchases:  { title: 'Purchases',     breadcrumb: 'Inventory › Purchases' },
  waste:      { title: 'Waste',         breadcrumb: 'Inventory › Waste Management' },
  suppliers:  { title: 'Suppliers',     breadcrumb: 'Inventory › Suppliers' },
  events:     { title: 'Events',        breadcrumb: 'Operations › Events' },
  staff:      { title: 'Staff',         breadcrumb: 'Operations › Staff' },
  expenses:   { title: 'Expenses',      breadcrumb: 'Operations › Expenses' },
  daily_sells:{ title: 'Daily Sells',   breadcrumb: 'Operations › Daily Sells' },
  notes:      { title: 'Notes',         breadcrumb: 'Operations › Notes' },
  weather:    { title: 'Weather',       breadcrumb: 'Operations › Weather Tracking' },
  income:     { title: 'Income',        breadcrumb: 'Finance › Income' },
  history:    { title: 'History',       breadcrumb: 'Finance › History' },
  statistics: { title: 'Statistics',    breadcrumb: 'Finance › Statistics' },
  session:    { title: 'Daily Session', breadcrumb: 'System › Daily Session' },
  backup:     { title: 'Backups',       breadcrumb: 'System › Database Backups' },
  timeline:   { title: 'Timeline',      breadcrumb: 'System › Timeline' },
};

// ── Loaded scripts tracker ─────────────────────────────────────
const _loadedScripts = new Set();
let _currentPage = null;

// ── Navigation ─────────────────────────────────────────────────
async function navigateTo(page) {
  if (!PAGE_META[page]) page = 'dashboard';
  _currentPage = page;

  // Update URL without reload
  const url = new URL(window.location.href);
  url.searchParams.set('page', page);
  history.pushState({ page }, '', url);

  // Update sidebar active state
  document.querySelectorAll('.nav-item').forEach(el => {
    el.classList.toggle('active', el.dataset.page === page);
  });

  // Update topbar
  const meta = PAGE_META[page] || { title: page, breadcrumb: '' };
  document.getElementById('topbar-title').textContent = meta.title;
  document.getElementById('topbar-breadcrumb').textContent = meta.breadcrumb;

  // Show loading spinner
  const main = document.getElementById('main-content');
  main.innerHTML = '<div class="loading-overlay"><div class="spinner"></div></div>';

  try {
    const res = await fetch(`pages/${page}.php`);
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const html = await res.text();
    main.innerHTML = html;

    // Load page script
    await loadPageScript(page);

    // Init page
    const initFn = window[`init_${page}`];
    if (typeof initFn === 'function') initFn();
  } catch (err) {
    main.innerHTML = `
      <div class="empty-state">
        <div class="empty-icon">⚠️</div>
        <h3>Page Load Error</h3>
        <p>${err.message}</p>
      </div>`;
    console.error('navigateTo error:', err);
  }
}

async function loadPageScript(page) {
  const src = `assets/js/pages/${page}.js`;
  if (_loadedScripts.has(src)) return;
  return new Promise((resolve) => {
    const s = document.createElement('script');
    s.src = src;
    s.onload = () => { _loadedScripts.add(src); resolve(); };
    s.onerror = () => resolve(); // graceful degradation
    document.body.appendChild(s);
  });
}

// Browser back/forward
window.addEventListener('popstate', (e) => {
  const page = e.state?.page || new URLSearchParams(location.search).get('page') || 'dashboard';
  navigateTo(page);
});

// ── Sidebar toggle ─────────────────────────────────────────────
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
}

// Close sidebar on overlay click (mobile)
document.addEventListener('click', (e) => {
  const sidebar = document.getElementById('sidebar');
  const toggle  = document.getElementById('sidebar-toggle');
  if (window.innerWidth <= 900 && sidebar.classList.contains('open')) {
    if (!sidebar.contains(e.target) && e.target !== toggle) {
      sidebar.classList.remove('open');
    }
  }
});

// ── Live Clock ─────────────────────────────────────────────────
function updateClock() {
  const el = document.getElementById('topbar-clock');
  if (!el) return;
  const now = new Date();
  el.textContent = now.toLocaleTimeString('en-GB');
}
setInterval(updateClock, 1000);
updateClock();

// ── Toast Notifications ────────────────────────────────────────
/**
 * showToast(message, type, title, duration)
 * type: 'success' | 'error' | 'warning' | 'info'
 */
function showToast(message, type = 'info', title = null, duration = 4000) {
  const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };
  const titles = { success: 'Success', error: 'Error', warning: 'Warning', info: 'Info' };
  const container = document.getElementById('toast-container');

  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.innerHTML = `
    <span class="toast-icon">${icons[type] || icons.info}</span>
    <div class="toast-body">
      <div class="toast-title">${title || titles[type]}</div>
      <div class="toast-msg">${message}</div>
    </div>`;
  container.appendChild(toast);

  setTimeout(() => {
    toast.classList.add('removing');
    toast.addEventListener('animationend', () => toast.remove());
  }, duration);
}

// ── Session Status ─────────────────────────────────────────────
async function refreshSessionStatus() {
  try {
    const data = await api.get('api/session.php?action=status');
    const dot  = document.getElementById('session-dot');
    const text = document.getElementById('session-status-text');
    const date = document.getElementById('session-date-text');
    if (!dot) return;
    if (data.data?.status === 'open') {
      dot.className = 'session-dot';
      text.textContent = 'Session Open';
      date.textContent = data.data.session_date || '';
    } else {
      dot.className = 'session-dot closed';
      text.textContent = 'Session Closed';
      date.textContent = 'Open session to start';
    }
  } catch { /* silent */ }
}

// ── Low-stock badge ────────────────────────────────────────────
async function refreshLowStockBadge() {
  try {
    const data = await api.get('api/stock.php?action=low_count');
    const badge = document.getElementById('low-stock-badge');
    if (!badge) return;
    const count = data.data?.count || 0;
    badge.textContent = count;
    badge.classList.toggle('hidden', count === 0);
  } catch { /* silent */ }
}

// ── Confirm Dialog (simple native) ────────────────────────────
function confirmDialog(message) {
  return window.confirm(message);
}

// ── Format helpers ─────────────────────────────────────────────
function fmtCurrency(n) {
  return parseFloat(n || 0).toFixed(2) + ' TND';
}
function fmtDate(d) {
  if (!d) return '—';
  return new Date(d).toLocaleDateString('en-GB');
}
function fmtDateTime(d) {
  if (!d) return '—';
  return new Date(d).toLocaleString('en-GB');
}
function escHtml(s) {
  const d = document.createElement('div');
  d.textContent = s ?? '';
  return d.innerHTML;
}

// ── Bootstrap ─────────────────────────────────────────────────
(async () => {
  const page = new URLSearchParams(location.search).get('page') || 'dashboard';
  await navigateTo(page);
  await refreshSessionStatus();
  await refreshLowStockBadge();
  setInterval(refreshSessionStatus,    60_000);
  setInterval(refreshLowStockBadge,   120_000);
})();

// ── Utilities ──────────────────────────────────────────────────
function today() {
  const d = new Date();
  const y = d.getFullYear(), m = ('0'+(d.getMonth()+1)).slice(-2), day = ('0'+d.getDate()).slice(-2);
  return `${y}-${m}-${day}`;
}

// ── Modals ─────────────────────────────────────────────────────
function openModal(id)  { document.getElementById(id)?.classList.add('active'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('active'); }

// ── System Reset ───────────────────────────────────────────────
async function app_resetSystem() {
  if (!confirm('WARNING: This will permanently delete ALL orders, expenses, sessions, events, stock movements, and staff records. Stock quantities will be reset to 0. Categories, products, and tables will be kept.\n\nAre you absolutely sure you want to reset the system?')) return;
  if (!confirm('Are you REALLY sure? This cannot be undone.')) return;
  
  try {
    await api.post('api/reset.php', {});
    showToast('System reset successfully', 'success');
    setTimeout(() => location.reload(), 1500);
  } catch (e) {
    showToast(e.message, 'error');
  }
}
