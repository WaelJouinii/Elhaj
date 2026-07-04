'use strict';
/* ── Products JS ── */

let _prodCategories = [];

async function init_products() {
  await products_loadCategories();
  await products_load();
}

async function products_loadCategories() {
  try {
    const { data } = await api.get('api/categories.php');
    _prodCategories = data;
    const sel1 = document.getElementById('prod-category');
    const sel2 = document.getElementById('prod-cat-filter');
    const opts = data.map(c => `<option value="${c.id}">${c.icon} ${escHtml(c.name)}</option>`).join('');
    if (sel1) sel1.innerHTML = opts;
    if (sel2) sel2.innerHTML = '<option value="">All Categories</option>' + opts;

    const pills = document.getElementById('prod-category-pills');
    if (pills) {
      pills.innerHTML = `
        <button class="btn btn-secondary btn-sm" onclick="products_manageCategories()">⚙️ Manage Categories</button>
        <span style="color:var(--border);margin:0 4px;">|</span>
        <button class="btn btn-primary btn-sm" onclick="document.getElementById('prod-cat-filter').value='';products_load()">All</button>
      ` + data.map(c => `
        <button class="btn btn-secondary btn-sm" onclick="document.getElementById('prod-cat-filter').value='${c.id}';products_load()">${c.icon} ${escHtml(c.name)}</button>
      `).join('');
    }
  } catch (e) { showToast(e.message, 'error'); }
}

async function products_load() {
  const search = document.getElementById('prod-search')?.value || '';
  const catId  = document.getElementById('prod-cat-filter')?.value || '';
  const tbody = document.getElementById('products-tbody');
  try {
    const { data } = await api.get(`api/products.php?search=${encodeURIComponent(search)}&category_id=${catId}&all=1`);
    if (!data.length) {
      tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;padding:40px;color:var(--text-muted);">No products found</td></tr>';
      return;
    }
    tbody.innerHTML = data.map(p => `
      <tr style="opacity:${p.is_active==1?1:0.5}">
        <td><div style="font-weight:600;font-size:14px;">${escHtml(p.name)}</div><div style="font-size:11px;color:var(--text-muted);">Unit: ${escHtml(p.unit||'—')}</div></td>
        <td><span class="badge badge-muted">${p.category_icon} ${escHtml(p.category_name)}</span></td>
        <td style="color:var(--accent);font-weight:700;">${fmtCurrency(p.selling_price)}</td>
        <td style="color:var(--text-muted);">${fmtCurrency(p.purchase_price)}</td>
        <td>${parseFloat(p.garage_qty)}</td>
        <td style="font-weight:700;">${parseFloat(p.fridge_qty)}</td>
        <td style="color:var(--danger);">${parseFloat(p.min_qty_alert)}</td>
        <td><span class="badge ${p.is_active==1?'badge-success':'badge-danger'}">${p.is_active==1?'Active':'Inactive'}</span></td>
        <td>
          <button class="btn btn-ghost btn-sm" onclick='products_edit(${JSON.stringify(p).replace(/'/g,"&apos;")})'>✏️</button>
          ${p.is_active==1 ? `<button class="btn btn-ghost btn-sm" onclick="products_delete(${p.id})">🗑️</button>` : ''}
        </td>
      </tr>
    `).join('');
  } catch (e) { showToast(e.message, 'error'); }
}

let _prodTimeout = null;
function products_search() {
  clearTimeout(_prodTimeout);
  _prodTimeout = setTimeout(products_load, 300);
}

function products_openModal() {
  document.getElementById('prod-id').value = '0';
  document.getElementById('modal-product-title').textContent = 'Add Product';
  document.getElementById('prod-name').value = '';
  document.getElementById('prod-sell-price').value = '0';
  document.getElementById('prod-buy-price').value = '0';
  document.getElementById('prod-garage').value = '0';
  document.getElementById('prod-fridge').value = '0';
  document.getElementById('prod-min').value = '5';
  document.getElementById('prod-unit').value = 'pcs';
  document.getElementById('prod-active-group').style.display = 'none';
  openModal('modal-product');
}

function products_edit(p) {
  document.getElementById('prod-id').value = p.id;
  document.getElementById('modal-product-title').textContent = 'Edit Product';
  document.getElementById('prod-name').value = p.name;
  document.getElementById('prod-category').value = p.category_id;
  document.getElementById('prod-sell-price').value = p.selling_price;
  document.getElementById('prod-buy-price').value = p.purchase_price;
  document.getElementById('prod-garage').value = p.garage_qty;
  document.getElementById('prod-fridge').value = p.fridge_qty;
  document.getElementById('prod-min').value = p.min_qty_alert;
  document.getElementById('prod-unit').value = p.unit;
  document.getElementById('prod-active-group').style.display = 'block';
  document.getElementById('prod-active').value = p.is_active;
  openModal('modal-product');
}

async function products_save() {
  const id = parseInt(document.getElementById('prod-id').value || 0);
  const payload = {
    category_id:    document.getElementById('prod-category').value,
    name:           document.getElementById('prod-name').value,
    selling_price:  document.getElementById('prod-sell-price').value,
    purchase_price: document.getElementById('prod-buy-price').value,
    garage_qty:     document.getElementById('prod-garage').value,
    fridge_qty:     document.getElementById('prod-fridge').value,
    min_qty_alert:  document.getElementById('prod-min').value,
    unit:           document.getElementById('prod-unit').value,
    is_active:      document.getElementById('prod-active').value,
  };
  try {
    if (id) {
      payload.id = id;
      await api.put('api/products.php', payload);
    } else {
      await api.post('api/products.php', payload);
    }
    closeModal('modal-product');
    showToast('Saved successfully', 'success');
    products_load();
  } catch (e) { showToast(e.message, 'error'); }
}

async function products_delete(id) {
  if (!confirmDialog('Are you sure you want to deactivate this product?')) return;
  try {
    await api.delete(`api/products.php?id=${id}`);
    showToast('Product deactivated', 'success');
    products_load();
  } catch (e) { showToast(e.message, 'error'); }
}

// ── Categories Management ──
function products_manageCategories() {
  _renderCatList();
  openModal('modal-categories');
}

function _renderCatList() {
  const list = document.getElementById('categories-list');
  if (!list) return;
  list.innerHTML = _prodCategories.map(c => `
    <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border);">
      <div>${c.icon} <strong>${escHtml(c.name)}</strong></div>
      <button class="btn btn-ghost btn-sm text-danger" onclick="products_delCategory(${c.id})">🗑️</button>
    </div>
  `).join('');
}

async function products_addCategory() {
  const name = document.getElementById('cat-name').value;
  const icon = document.getElementById('cat-icon').value;
  if (!name) { showToast('Name required', 'warning'); return; }
  try {
    await api.post('api/categories.php', { name, icon, sort_order: _prodCategories.length });
    document.getElementById('cat-name').value = '';
    await products_loadCategories();
    _renderCatList();
    showToast('Category added', 'success');
  } catch (e) { showToast(e.message, 'error'); }
}

async function products_delCategory(id) {
  if (!confirmDialog('Delete this category?')) return;
  try {
    await api.delete(`api/categories.php?id=${id}`);
    await products_loadCategories();
    _renderCatList();
    showToast('Category deleted', 'success');
  } catch (e) { showToast(e.message, 'error'); }
}
