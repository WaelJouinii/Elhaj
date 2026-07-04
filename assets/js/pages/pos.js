'use strict';
/* ── POS JS ── */

let _posProducts = [], _posCategories = [], _posTables = [];
let _posOrderId = null;

async function init_pos() {
  try {
    const [prod, cat, tab] = await Promise.all([
      api.get('api/products.php'),
      api.get('api/categories.php'),
      api.get('api/tables.php')
    ]);
    _posProducts = prod.data;
    _posCategories = cat.data;
    _posTables = tab.data;

    _renderPosCategories();
    _renderPosTables();
    pos_mainFilter('');
  } catch (e) { showToast(e.message, 'error'); }
}

function _renderPosCategories() {
  const sel = document.getElementById('pos-main-cat');
  const pills = document.getElementById('pos-cat-pills');
  if (sel) {
    sel.innerHTML = '<option value="">All Categories</option>' + _posCategories.map(c => `<option value="${c.id}">${c.icon} ${escHtml(c.name)}</option>`).join('');
  }
  if (pills) {
    pills.innerHTML = `
      <button class="btn btn-primary btn-sm" onclick="document.getElementById('pos-main-cat').value='';pos_mainFilter(document.getElementById('pos-main-search').value)">All</button>
      ` + _posCategories.map(c => `
      <button class="btn btn-secondary btn-sm" onclick="document.getElementById('pos-main-cat').value='${c.id}';pos_mainFilter(document.getElementById('pos-main-search').value)">${c.icon} ${escHtml(c.name)}</button>
    `).join('');
  }
}

function _renderPosTables() {
  const sel = document.getElementById('pos-table-select');
  if (!sel) return;
  sel.innerHTML = '<option value="">— Takeaway / New Order —</option>' + _posTables.filter(t => t.status !== 'reserved').map(t => {
    return `<option value="${t.id}">${escHtml(t.name)} ${t.status === 'occupied' ? '(Open)' : ''}</option>`;
  }).join('');
}

function pos_mainFilter(query) {
  const catId = parseInt(document.getElementById('pos-main-cat')?.value || 0);
  const q = query.toLowerCase();
  const filtered = _posProducts.filter(p =>
    (!catId || p.category_id == catId) &&
    (!q || p.name.toLowerCase().includes(q))
  );
  const grid = document.getElementById('pos-main-grid');
  if (!grid) return;
  if (!filtered.length) { grid.innerHTML = '<div class="empty-state"><p>No products found</p></div>'; return; }
  grid.innerHTML = filtered.map(p => {
    const isExempt = p.category_name && /coffee|cafe|café|tea|thé|hookah|chicha/i.test(p.category_name);
    const stockDisplay = isExempt ? '✨ Always available' : `🧊 ${p.fridge_qty} left`;
    return `
    <button onclick="pos_addItem(${p.id})" style="
      background:var(--card);border:1px solid var(--border);border-radius:var(--radius-sm);
      padding:16px 12px;cursor:pointer;transition:all 0.2s;text-align:center;
      color:var(--text);font-family:inherit;box-shadow:var(--shadow);"
      onmouseover="this.style.borderColor='var(--accent)';this.style.transform='translateY(-2px)'"
      onmouseout="this.style.borderColor='var(--border)';this.style.transform='none'">
      <div style="font-size:32px;margin-bottom:8px;">${p.category_icon || '☕'}</div>
      <div style="font-size:13px;font-weight:700;line-height:1.2;margin-bottom:6px;">${escHtml(p.name)}</div>
      <div style="font-size:15px;color:var(--accent);font-weight:800;">${fmtCurrency(p.selling_price)}</div>
      <div style="font-size:11px;color:var(--text-muted);margin-top:6px;">${stockDisplay}</div>
    </button>`;
  }).join('');
}

async function pos_selectTable(tableId) {
  if (!tableId) {
    // Takeaway / clear
    _posOrderId = null;
    _renderPosOrderItems([]);
    return;
  }
  // Load table order
  try {
    const { data } = await api.get(`api/tables.php?action=detail&id=${tableId}`);
    if (data.order) {
      _posOrderId = data.order.id;
      _renderPosOrderItems(data.items);
    } else {
      // Open new table order
      const res = await api.post('api/tables.php', { action: 'open', id: tableId });
      _posOrderId = res.data.order_id;
      _renderPosOrderItems([]);
      _renderPosTables(); // refresh open status
      document.getElementById('pos-table-select').value = tableId;
    }
  } catch (e) { showToast(e.message, 'error'); }
}

async function pos_addItem(productId) {
  if (!_posOrderId) {
    // Create quick takeaway order first
    try {
      const res = await api.post('api/tables.php', { action: 'open', id: 0 });
      _posOrderId = res.data.order_id;
    } catch (e) {
      showToast(e.message, 'error');
      return;
    }
  }
  try {
    await api.post('api/tables.php', { action: 'add_item', order_id: _posOrderId, product_id: productId, qty: 1 });
    await _refreshPosOrderItems();
    showToast('Added', 'success', null, 1000);
  } catch (e) { showToast(e.message, 'error'); }
}

async function pos_removeItem(itemId) {
  try {
    await api.post('api/tables.php', { action: 'remove_item', item_id: itemId });
    await _refreshPosOrderItems();
  } catch (e) { showToast(e.message, 'error'); }
}

async function pos_updateQty(itemId, qty) {
  try {
    await api.post('api/tables.php', { action: 'update_qty', item_id: itemId, qty });
    await _refreshPosOrderItems();
  } catch (e) { showToast(e.message, 'error'); }
}

async function _refreshPosOrderItems() {
  if (!_posOrderId) return;
  try {
    const { data } = await api.get(`api/tables.php?action=order_detail&order_id=${_posOrderId}`);
    _renderPosOrderItems(data.items);
  } catch (e) {
    showToast(e.message, 'error');
  }
}

function _renderPosOrderItems(items) {
  const list = document.getElementById('pos-order-items');
  const empty = document.getElementById('pos-order-empty');
  if (!list) return;
  if (!items || !items.length) {
    list.innerHTML = '';
    empty.classList.remove('hidden');
    document.getElementById('pos-subtotal').textContent = '0.00 TND';
    pos_updateTotals();
    return;
  }
  empty.classList.add('hidden');
  list.innerHTML = items.map(it => `
    <div style="display:flex;align-items:center;gap:10px;padding:12px 0;border-bottom:1px solid var(--border);">
      <div style="flex:1;">
        <div style="font-size:14px;font-weight:600;">${escHtml(it.name)}</div>
        <div style="font-size:11px;color:var(--text-muted);">${fmtCurrency(it.unit_price)}</div>
      </div>
      <div style="display:flex;align-items:center;gap:6px;">
        <button onclick="pos_updateQty(${it.id}, ${Math.max(1, it.qty-1)})" style="background:var(--surface);border:1px solid var(--border);color:var(--text);width:28px;height:28px;border-radius:4px;cursor:pointer;font-weight:800;">−</button>
        <span style="min-width:24px;text-align:center;font-weight:700;">${it.qty}</span>
        <button onclick="pos_updateQty(${it.id}, ${parseFloat(it.qty)+1})" style="background:var(--surface);border:1px solid var(--border);color:var(--text);width:28px;height:28px;border-radius:4px;cursor:pointer;font-weight:800;">+</button>
      </div>
      <div style="min-width:70px;text-align:right;font-weight:700;color:var(--accent);font-size:15px;">${fmtCurrency(it.subtotal)}</div>
      <button onclick="pos_removeItem(${it.id})" style="background:none;border:none;color:var(--danger);cursor:pointer;font-size:18px;padding:4px;">✕</button>
    </div>`).join('');

  const subtotal = items.reduce((s, i) => s + parseFloat(i.subtotal), 0);
  document.getElementById('pos-subtotal').textContent = fmtCurrency(subtotal);
  document.getElementById('pos-discount').value = '0';
  pos_updateTotals();
}

function pos_updateTotals() {
  const sub  = parseFloat(document.getElementById('pos-subtotal')?.textContent) || 0;
  const disc = parseFloat(document.getElementById('pos-discount')?.value) || 0;
  const el = document.getElementById('pos-total');
  if (el) el.textContent = fmtCurrency(Math.max(0, sub - disc));
}

function pos_clearOrder() {
  document.getElementById('pos-table-select').value = '';
  pos_selectTable('');
}

async function pos_checkout() {
  if (!_posOrderId) { showToast('No order to checkout', 'warning'); return; }
  const discount = parseFloat(document.getElementById('pos-discount')?.value || 0);
  const method   = document.getElementById('pos-payment')?.value || 'cash';
  try {
    const res = await api.post('api/tables.php', { action: 'close', order_id: _posOrderId, discount, payment_method: method });
    showToast(`Payment: ${fmtCurrency(res.data.total)} received!`, 'success', 'Order Completed');
    pos_clearOrder();
    _renderPosTables(); // refresh table open/closed status
    refreshSessionStatus();
    refreshLowStockBadge();
  } catch (e) { showToast(e.message, 'error'); }
}
