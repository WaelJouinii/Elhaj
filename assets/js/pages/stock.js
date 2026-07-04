'use strict';
/* ── Stock JS ── */

let _stockTimer = null;
let _stockProducts = [];

async function init_stock() {
  await stock_load();
}

async function stock_load() {
  const search = document.getElementById('stock-search')?.value || '';
  const filter = document.getElementById('stock-filter')?.value || 'all';
  try {
    const { data } = await api.get(`api/stock.php?search=${encodeURIComponent(search)}&filter=${filter}`);
    _stockProducts = data.products;
    _renderStockTable(data.products);
    _renderStockMovements(data.movements);

    // Populate purchase select
    const pSel = document.getElementById('purchase-product');
    if (pSel) pSel.innerHTML = data.products.map(p => `<option value="${p.id}">${escHtml(p.name)}</option>`).join('');
  } catch (e) { showToast(e.message, 'error'); }
}

function _renderStockTable(prods) {
  const tbody = document.getElementById('stock-tbody');
  if (!tbody) return;
  if (!prods.length) { tbody.innerHTML = '<tr><td colspan="8" class="text-center" style="padding:30px;">No products found</td></tr>'; return; }
  tbody.innerHTML = prods.map(p => {
    const t = parseFloat(p.total_qty), m = parseFloat(p.min_qty_alert);
    const isLow = t <= m;
    return `
    <tr>
      <td><div style="font-weight:600;">${escHtml(p.name)}</div><div style="font-size:11px;color:var(--text-muted);">Unit: ${p.unit||'—'}</div></td>
      <td><span class="badge badge-muted">${p.icon||'📦'} ${escHtml(p.category_name)}</span></td>
      <td>${parseFloat(p.garage_qty)}</td>
      <td style="font-weight:700;">${parseFloat(p.fridge_qty)}</td>
      <td style="font-weight:800;color:${isLow?'var(--danger)':'var(--success)'}">${t}</td>
      <td style="color:var(--danger);">${m}</td>
      <td>${isLow ? '<span class="badge badge-danger">Low Stock</span>' : '<span class="badge badge-success">OK</span>'}</td>
      <td>
        <button class="btn btn-warning btn-sm" onclick="stock_openFridgeModal(${p.id})">🧊 Move to Fridge</button>
        <button class="btn btn-ghost btn-sm" onclick='stock_openAdjust(${JSON.stringify(p).replace(/'/g,"&apos;")})'>⚙️</button>
      </td>
    </tr>`;
  }).join('');
}

function _renderStockMovements(movs) {
  const tbody = document.getElementById('movements-tbody');
  if (!tbody) return;
  if (!movs.length) { tbody.innerHTML = '<tr><td colspan="7" class="text-center">No recent movements</td></tr>'; return; }
  const typeMap = { purchase: 'Purchase', sale: 'Sale', garage_to_fridge: 'Garage → Fridge', adjustment: 'Adjustment', waste: 'Waste' };
  tbody.innerHTML = movs.map(m => `
    <tr>
      <td style="font-size:12px;color:var(--text-muted);">${fmtDateTime(m.created_at)}</td>
      <td style="font-weight:600;">${escHtml(m.product_name)}</td>
      <td><span class="badge badge-muted">${typeMap[m.movement_type]||m.movement_type}</span></td>
      <td>${m.from_location}</td>
      <td>${m.to_location}</td>
      <td style="font-weight:700;">${parseFloat(m.qty)}</td>
      <td style="font-size:12px;color:var(--text-muted);">${escHtml(m.notes||'')}</td>
    </tr>`).join('');
}

function stock_openPurchase() {
  document.getElementById('purchase-qty').value = '1';
  document.getElementById('purchase-cost').value = '0';
  document.getElementById('purchase-notes').value = '';
  openModal('modal-purchase');
}

async function stock_purchase() {
  try {
    await api.post('api/stock.php', {
      action: 'purchase',
      product_id: document.getElementById('purchase-product').value,
      qty:        document.getElementById('purchase-qty').value,
      unit_cost:  document.getElementById('purchase-cost').value,
      notes:      document.getElementById('purchase-notes').value
    });
    closeModal('modal-purchase');
    showToast('Stock purchased successfully', 'success');
    stock_load();
  } catch (e) { showToast(e.message, 'error'); }
}

function stock_openFridgeModal(id) {
  const p = _stockProducts.find(x => x.id == id);
  if (!p) return;
  document.getElementById('fridge-product-id').value = id;
  document.getElementById('modal-fridge-title').textContent = `Move to Fridge: ${p.name}`;
  document.getElementById('fridge-qty').value = '1';
  document.getElementById('fridge-qty').max = parseFloat(p.garage_qty);
  openModal('modal-to-fridge');
}

async function stock_toFridge() {
  try {
    await api.post('api/stock.php', {
      action: 'to_fridge',
      product_id: document.getElementById('fridge-product-id').value,
      qty:        document.getElementById('fridge-qty').value
    });
    closeModal('modal-to-fridge');
    showToast('Moved to fridge', 'success');
    stock_load();
  } catch (e) { showToast(e.message, 'error'); }
}

function stock_openAdjust(p) {
  document.getElementById('adjust-product-id').value = p.id;
  document.getElementById('modal-adjust-title').textContent = `Adjust Stock: ${p.name}`;
  document.getElementById('adjust-garage').value = p.garage_qty;
  document.getElementById('adjust-fridge').value = p.fridge_qty;
  document.getElementById('adjust-notes').value = '';
  openModal('modal-adjust');
}

async function stock_adjust() {
  if (!confirmDialog('Confirm stock adjustment? This will override current quantities.')) return;
  try {
    await api.post('api/stock.php', {
      action: 'adjustment',
      product_id: document.getElementById('adjust-product-id').value,
      garage_qty: document.getElementById('adjust-garage').value,
      fridge_qty: document.getElementById('adjust-fridge').value,
      notes:      document.getElementById('adjust-notes').value
    });
    closeModal('modal-adjust');
    showToast('Stock adjusted', 'success');
    stock_load();
  } catch (e) { showToast(e.message, 'error'); }
}
