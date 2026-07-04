'use strict';
/* ── Tables JS ── */

let _tables = [], _allProducts = [], _allCategories = [];
let _activeLoc = 'all', _currentTableId = null, _currentOrderId = null;

async function init_tables() {
  await tables_refresh();
}

async function tables_refresh() {
  try {
    const { data } = await api.get('api/tables.php');
    _tables = data;
    tables_filterLoc(_activeLoc);
    // Pre-load products
    const p = await api.get('api/products.php');
    _allProducts = p.data;
    const c = await api.get('api/categories.php');
    _allCategories = c.data;
    // Populate category filter
    const sel = document.getElementById('pos-cat-filter');
    if (sel) {
      sel.innerHTML = '<option value="">All</option>' + _allCategories.map(c => `<option value="${c.id}">${c.icon} ${escHtml(c.name)}</option>`).join('');
    }
  } catch (e) { showToast(e.message, 'error'); }
}

function tables_filterLoc(loc) {
  _activeLoc = loc;
  document.querySelectorAll('#tables-tabs button').forEach(b => {
    b.className = b.dataset.loc === loc ? 'btn btn-primary btn-sm' : 'btn btn-secondary btn-sm';
  });
  const filtered = loc === 'all' ? _tables : _tables.filter(t => t.location === loc);
  tables_renderGrid(filtered);
}

function tables_renderGrid(tables) {
  const grid = document.getElementById('tables-grid');
  if (!grid) return;
  if (!tables.length) { grid.innerHTML = '<div class="empty-state"><div class="empty-icon">🪑</div><h3>No tables</h3></div>'; return; }
  grid.innerHTML = tables.map(t => {
    const statusMap = { empty: 'empty', occupied: 'danger', reserved: 'warning' };
    const colorMap  = { empty: 'var(--success)', occupied: 'var(--danger)', reserved: 'var(--warning)' };
    const labelMap  = { empty: 'Available', occupied: 'Occupied', reserved: 'Reserved' };
    return `
    <div class="table-card" onclick="tables_openDetail(${t.id})" style="
      background:var(--card);border:2px solid ${colorMap[t.status]};border-radius:var(--radius);
      padding:20px;cursor:pointer;transition:all 0.2s;text-align:center;position:relative;
      box-shadow: 0 0 16px ${colorMap[t.status]}22;">
      <div style="font-size:36px;margin-bottom:8px;">🪑</div>
      <div style="font-weight:800;font-size:16px;">${escHtml(t.name)}</div>
      <div style="font-size:11px;color:var(--text-muted);margin-top:2px;">${t.capacity} seats · ${t.location}</div>
      <div class="badge badge-${statusMap[t.status]}" style="margin-top:10px;">${labelMap[t.status]}</div>
      ${t.status === 'occupied' && t.opened_at ? `<div class="table-timer" data-time="${t.opened_at}" style="font-size:12px; font-weight:700; color:var(--text-muted); margin-top:6px;">⏱️ Calculating...</div>` : ''}
      ${t.order_total ? `<div style="margin-top:8px;font-size:14px;font-weight:700;color:var(--accent);">${fmtCurrency(t.order_total)}</div>` : ''}
    </div>`;
  }).join('');

  if (window._tablesTimerInterval) clearInterval(window._tablesTimerInterval);
  tables_updateTimers();
  window._tablesTimerInterval = setInterval(tables_updateTimers, 30000);
}

function tables_updateTimers() {
  document.querySelectorAll('.table-timer').forEach(el => {
    const opened = new Date(el.dataset.time.replace(' ', 'T'));
    const diffMs = Date.now() - opened.getTime();
    if (diffMs < 0 || isNaN(diffMs)) { el.textContent = '⏱️ Just now'; return; }
    
    const diffMins = Math.floor(diffMs / 60000);
    const h = Math.floor(diffMins / 60);
    const m = diffMins % 60;
    
    if (h > 0) {
      el.textContent = `⏱️ ${h}h ${m}m`;
    } else {
      el.textContent = `⏱️ ${m}m`;
    }
  });
}

async function tables_openDetail(tableId) {
  try {
    const { data } = await api.get(`api/tables.php?action=detail&id=${tableId}`);
    const { table, order, items } = data;
    _currentTableId = tableId;
    _currentOrderId = order ? order.id : null;

    document.getElementById('modal-table-title').textContent = `${table.name} — ${table.status.toUpperCase()}`;

    // If empty, open it
    if (table.status === 'empty') {
      const res = await api.post('api/tables.php', { action: 'open', id: tableId });
      _currentOrderId = res.data.order_id;
    }

    pos_filterProducts('');
    tables_renderOrderItems(items);
    openModal('modal-table');
  } catch (e) { showToast(e.message, 'error'); }
}

function pos_filterProducts(query) {
  const catId = parseInt(document.getElementById('pos-cat-filter')?.value || 0);
  const q = query.toLowerCase();
  const filtered = _allProducts.filter(p =>
    (!catId || p.category_id == catId) &&
    (!q || p.name.toLowerCase().includes(q))
  );
  const grid = document.getElementById('pos-products-grid');
  if (!grid) return;
  if (!filtered.length) { grid.innerHTML = '<div style="color:var(--text-muted);font-size:13px;padding:20px;">No products found</div>'; return; }
  grid.innerHTML = filtered.map(p => `
    <button onclick="tables_addItem(${p.id})" style="
      background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-sm);
      padding:12px 8px;cursor:pointer;transition:all 0.2s;text-align:center;
      color:var(--text);font-family:inherit;"
      onmouseover="this.style.borderColor='var(--accent)'" onmouseout="this.style.borderColor='var(--border)'">
      <div style="font-size:20px;margin-bottom:4px;">${p.category_icon || '☕'}</div>
      <div style="font-size:11px;font-weight:600;line-height:1.2;margin-bottom:4px;">${escHtml(p.name)}</div>
      <div style="font-size:12px;color:var(--accent);font-weight:700;">${fmtCurrency(p.selling_price)}</div>
      <div style="font-size:10px;color:var(--text-muted);">🧊 ${p.fridge_qty} ${p.unit||''}</div>
    </button>`).join('');
}

async function tables_addItem(productId) {
  if (!_currentOrderId) { showToast('Open the table first', 'warning'); return; }
  try {
    await api.post('api/tables.php', { action: 'add_item', order_id: _currentOrderId, product_id: productId, qty: 1 });
    await _refreshOrderItems();
    showToast('Item added', 'success', null, 1500);
  } catch (e) { showToast(e.message, 'error'); }
}

async function tables_removeItem(itemId) {
  try {
    await api.post('api/tables.php', { action: 'remove_item', item_id: itemId });
    await _refreshOrderItems();
  } catch (e) { showToast(e.message, 'error'); }
}

async function tables_updateQty(itemId, qty) {
  try {
    await api.post('api/tables.php', { action: 'update_qty', item_id: itemId, qty });
    await _refreshOrderItems();
  } catch (e) { showToast(e.message, 'error'); }
}

async function _refreshOrderItems() {
  const { data } = await api.get(`api/tables.php?action=detail&id=${_currentTableId}`);
  tables_renderOrderItems(data.items);
}

function tables_renderOrderItems(items) {
  const list  = document.getElementById('order-items-list');
  const empty = document.getElementById('order-empty');
  if (!list) return;
  if (!items || !items.length) {
    list.innerHTML = '';
    empty.style.display = '';
    document.getElementById('order-subtotal').textContent = '0.00 TND';
    updateOrderTotal();
    return;
  }
  empty.style.display = 'none';
  list.innerHTML = items.map(it => `
    <div style="display:flex;align-items:center;gap:8px;padding:8px 0;border-bottom:1px solid var(--border);">
      <div style="flex:1;font-size:13px;">${escHtml(it.name)}</div>
      <div style="display:flex;align-items:center;gap:4px;">
        <button onclick="tables_updateQty(${it.id}, ${Math.max(1, it.qty-1)})" style="background:var(--surface);border:1px solid var(--border);color:var(--text);width:24px;height:24px;border-radius:4px;cursor:pointer;font-size:14px;line-height:1;">−</button>
        <span style="min-width:24px;text-align:center;font-weight:700;">${it.qty}</span>
        <button onclick="tables_updateQty(${it.id}, ${parseFloat(it.qty)+1})" style="background:var(--surface);border:1px solid var(--border);color:var(--text);width:24px;height:24px;border-radius:4px;cursor:pointer;font-size:14px;line-height:1;">+</button>
      </div>
      <div style="min-width:70px;text-align:right;font-weight:700;color:var(--accent);">${fmtCurrency(it.subtotal)}</div>
      <button onclick="tables_removeItem(${it.id})" style="background:none;border:none;color:var(--danger);cursor:pointer;font-size:16px;padding:2px;">✕</button>
    </div>`).join('');
  const subtotal = items.reduce((s, i) => s + parseFloat(i.subtotal), 0);
  document.getElementById('order-subtotal').textContent = fmtCurrency(subtotal);
  document.getElementById('order-discount').value = '0';
  updateOrderTotal();
}

function updateOrderTotal() {
  const sub  = parseFloat(document.getElementById('order-subtotal')?.textContent) || 0;
  const disc = parseFloat(document.getElementById('order-discount')?.value)        || 0;
  const total = Math.max(0, sub - disc);
  const el = document.getElementById('order-total');
  if (el) el.textContent = fmtCurrency(total);
}

async function tables_closeOrder() {
  if (!_currentOrderId) { showToast('No open order', 'warning'); return; }
  const discount = parseFloat(document.getElementById('order-discount')?.value || 0);
  const method   = document.getElementById('payment-method')?.value || 'cash';
  try {
    const res = await api.post('api/tables.php', { action: 'close', order_id: _currentOrderId, discount, payment_method: method });
    showToast(`Payment: ${fmtCurrency(res.data.total)} received!`, 'success', 'Order Closed');
    closeModal('modal-table');
    await tables_refresh();
    refreshSessionStatus();
    refreshLowStockBadge();
  } catch (e) { showToast(e.message, 'error'); }
}

async function tables_setReserved() {
  if (!_currentTableId) return;
  try {
    await api.post('api/tables.php', { action: 'set_status', id: _currentTableId, status: 'reserved' });
    closeModal('modal-table');
    await tables_refresh();
    showToast('Table marked as reserved', 'info');
  } catch (e) { showToast(e.message, 'error'); }
}

function tables_addModal() {
  document.getElementById('new-table-id').value = '0';
  document.getElementById('new-table-name').value = '';
  document.getElementById('new-table-cap').value = '4';
  document.getElementById('new-table-loc').value = 'main';
  document.querySelector('#modal-add-table .modal-title').textContent = 'Add Table';
  openModal('modal-add-table');
}

function tables_editOpen() {
  const t = _tables.find(t => t.id == _currentTableId);
  if (!t) return;
  document.getElementById('new-table-id').value = t.id;
  document.getElementById('new-table-name').value = t.name;
  document.getElementById('new-table-cap').value = t.capacity;
  document.getElementById('new-table-loc').value = t.location;
  document.querySelector('#modal-add-table .modal-title').textContent = 'Edit Table';
  closeModal('modal-table');
  openModal('modal-add-table');
}

async function tables_delete() {
  const t = _tables.find(t => t.id == _currentTableId);
  if (!t) return;
  if (t.status !== 'empty') {
      showToast('Cannot delete an occupied or reserved table.', 'warning');
      return;
  }
  if (!confirmDialog(`Delete table "${t.name}" forever?`)) return;
  
  try {
      await api.delete(`api/tables.php?id=${t.id}`);
      showToast('Table deleted', 'success');
      closeModal('modal-table');
      tables_refresh();
  } catch(e) {
      showToast(e.message, 'error');
  }
}

async function tables_addSave() {
  const id = parseInt(document.getElementById('new-table-id').value || 0);
  const name = document.getElementById('new-table-name').value.trim();
  if (!name) { showToast('Enter a table name', 'warning'); return; }
  
  const payload = {
      id: id,
      name: name,
      capacity: parseInt(document.getElementById('new-table-cap').value),
      location: document.getElementById('new-table-loc').value
  };

  try {
      if (id > 0) {
          await api.put('api/tables.php', payload);
          showToast('Table updated', 'success');
      } else {
          await api._request('POST', 'api/tables.php?action=add_table', payload);
          showToast('Table added', 'success');
      }
      closeModal('modal-add-table');
      tables_refresh();
  } catch (e) {
      showToast(e.message, 'error');
  }
}
