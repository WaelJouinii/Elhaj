'use strict';
/* ── Purchase History JS ── */

let _purProducts  = [];
let _purSuppliers = [];

async function init_purchases() {
  const d = new Date();
  document.getElementById('pur-from').value = `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-01`;
  document.getElementById('pur-to').value   = today();
  await pur_load();
}

async function pur_load() {
  const from = document.getElementById('pur-from').value;
  const to   = document.getElementById('pur-to').value;
  const sup  = document.getElementById('pur-supplier').value;
  const prod = document.getElementById('pur-product').value;
  try {
    const { data } = await api.get(`api/purchases.php?from=${from}&to=${to}&supplier_id=${sup}&product_id=${prod}`);
    _purProducts  = data.products  || [];
    _purSuppliers = data.suppliers || [];

    // Update KPIs
    document.getElementById('pur-total-spent').textContent = fmtCurrency(data.total_spent);
    document.getElementById('pur-total-qty').textContent   = parseFloat(data.total_qty||0).toLocaleString();
    document.getElementById('pur-count').textContent       = (data.purchases||[]).length;

    // Populate filter dropdowns
    const supFilter = document.getElementById('pur-supplier');
    const prodFilter = document.getElementById('pur-product');
    const curSup  = supFilter.value;
    const curProd = prodFilter.value;
    supFilter.innerHTML  = '<option value="">All Suppliers</option>'  + _purSuppliers.map(s => `<option value="${s.id}">${escHtml(s.name)}</option>`).join('');
    prodFilter.innerHTML = '<option value="">All Products</option>'   + _purProducts.map(p => `<option value="${p.id}">${escHtml(p.name)}</option>`).join('');
    supFilter.value  = curSup;
    prodFilter.value = curProd;

    // Render table
    const tbody = document.getElementById('pur-tbody');
    if (!tbody) return;
    const rows = data.purchases || [];
    if (!rows.length) {
      tbody.innerHTML = `<tr><td colspan="8"><div class="empty-state" style="padding:40px 0;">
        <div class="empty-icon">🛍️</div><h3>No purchases in this period</h3></div></td></tr>`;
      return;
    }
    tbody.innerHTML = rows.map(r => `
      <tr>
        <td style="font-size:13px;color:var(--text-muted);">${fmtDate(r.purchase_date)}</td>
        <td><div style="font-weight:600;">${escHtml(r.product_name)}</div><div style="font-size:11px;color:var(--text-muted);">${escHtml(r.unit||'')}</div></td>
        <td style="font-size:13px;">${escHtml(r.supplier_name || '—')}</td>
        <td style="font-weight:700;font-size:16px;">${parseFloat(r.qty)}</td>
        <td style="color:var(--text-muted);">${fmtCurrency(r.unit_price)}</td>
        <td style="font-weight:700;color:var(--accent);">${fmtCurrency(r.total_price)}</td>
        <td style="font-size:12px;color:var(--text-muted);">${escHtml(r.notes||'—')}</td>
        <td>
          <button class="btn btn-ghost btn-sm" onclick='pur_edit(${JSON.stringify(r).replace(/'/g,"&apos;")})'>✏️</button>
          <button class="btn btn-ghost btn-sm text-danger" onclick="pur_delete(${r.id})">🗑️</button>
        </td>
      </tr>`).join('');
  } catch (e) { showToast(e.message, 'error'); }
}

function pur_calcTotal() {
  const qty   = parseFloat(document.getElementById('pur-m-qty').value   || 0);
  const price = parseFloat(document.getElementById('pur-m-price').value || 0);
  const el = document.getElementById('pur-m-total');
  if (el) el.textContent = (qty * price).toFixed(2) + ' TND';
}

function pur_onProductChange() {
  const sel   = document.getElementById('pur-m-product');
  const pid   = parseInt(sel.value);
  const prod  = _purProducts.find(p => p.id == pid);
  if (prod) document.getElementById('pur-m-price').value = parseFloat(prod.purchase_price).toFixed(2);
  pur_calcTotal();
}

function _pur_fillModals() {
  const mSup  = document.getElementById('pur-m-supplier');
  const mProd = document.getElementById('pur-m-product');
  if (mSup)  mSup.innerHTML  = '<option value="">— No supplier —</option>' + _purSuppliers.map(s => `<option value="${s.id}">${escHtml(s.name)}</option>`).join('');
  if (mProd) mProd.innerHTML = '<option value="">— Select product —</option>' + _purProducts.map(p => `<option value="${p.id}">${escHtml(p.name)} (${escHtml(p.unit||'')})</option>`).join('');
}

function pur_openModal() {
  _pur_fillModals();
  document.getElementById('pur-entry-id').value         = '0';
  document.getElementById('pur-modal-title').textContent = 'Add Purchase';
  document.getElementById('pur-m-product').value        = '';
  document.getElementById('pur-m-supplier').value       = '';
  document.getElementById('pur-m-qty').value            = '1';
  document.getElementById('pur-m-price').value          = '0';
  document.getElementById('pur-m-date').value           = today();
  document.getElementById('pur-m-notes').value          = '';
  document.getElementById('pur-m-total').textContent    = '0.00 TND';
  openModal('modal-purchase-hist');
}

function pur_edit(r) {
  _pur_fillModals();
  document.getElementById('pur-entry-id').value          = r.id;
  document.getElementById('pur-modal-title').textContent = 'Edit Purchase';
  document.getElementById('pur-m-product').value         = r.product_id;
  document.getElementById('pur-m-supplier').value        = r.supplier_id || '';
  document.getElementById('pur-m-qty').value             = r.qty;
  document.getElementById('pur-m-price').value           = parseFloat(r.unit_price).toFixed(2);
  document.getElementById('pur-m-date').value            = r.purchase_date;
  document.getElementById('pur-m-notes').value           = r.notes || '';
  pur_calcTotal();
  openModal('modal-purchase-hist');
}

async function pur_save() {
  const id = parseInt(document.getElementById('pur-entry-id').value || 0);
  const payload = {
    product_id:   document.getElementById('pur-m-product').value,
    supplier_id:  document.getElementById('pur-m-supplier').value,
    qty:          document.getElementById('pur-m-qty').value,
    unit_price:   document.getElementById('pur-m-price').value,
    purchase_date:document.getElementById('pur-m-date').value,
    notes:        document.getElementById('pur-m-notes').value,
  };
  if (!payload.product_id) { showToast('Please select a product', 'warning'); return; }
  if (parseFloat(payload.qty) <= 0) { showToast('Quantity must be > 0', 'warning'); return; }
  try {
    if (id) { payload.id = id; await api.put('api/purchases.php', payload); }
    else    { await api.post('api/purchases.php', payload); }
    closeModal('modal-purchase-hist');
    showToast('Purchase saved ✓', 'success');
    pur_load();
  } catch (e) { showToast(e.message, 'error'); }
}

async function pur_delete(id) {
  if (!confirmDialog('Delete this purchase? Stock will be reversed.')) return;
  try {
    await api.delete(`api/purchases.php?id=${id}`);
    showToast('Deleted and stock reversed', 'success');
    pur_load();
  } catch (e) { showToast(e.message, 'error'); }
}
