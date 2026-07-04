'use strict';
/* ── Daily Sells JS ── */

let _dsProducts = [];

async function init_daily_sells() {
  document.getElementById('ds-date').value = today();
  await ds_fetchProducts();
  await ds_load();
}

async function ds_fetchProducts() {
  try {
    const { data } = await api.get('api/daily_sells.php?action=products');
    _dsProducts = data.products || [];
    
    // Fill select
    const sel = document.getElementById('ds-product');
    if (!sel) return;
    
    // Group by category for nicer UI
    const byCat = {};
    _dsProducts.forEach(p => {
      const cName = `${p.cat_icon || ''} ${p.cat_name}`.trim();
      if (!byCat[cName]) byCat[cName] = [];
      byCat[cName].push(p);
    });

    let html = '<option value="">— Select Product —</option>';
    for (const [cat, prods] of Object.entries(byCat)) {
      html += `<optgroup label="${escHtml(cat)}">`;
      prods.forEach(p => {
        html += `<option value="${p.id}" data-price="${p.selling_price}">${escHtml(p.name)} (${escHtml(p.unit||'')})</option>`;
      });
      html += `</optgroup>`;
    }
    sel.innerHTML = html;
  } catch (e) {
    showToast('Failed to load products', 'error');
  }
}

async function ds_load() {
  const date = document.getElementById('ds-date').value || today();
  
  // Update title
  const dObj = new Date(date);
  const isToday = date === today();
  document.getElementById('ds-table-title').textContent = isToday ? 'Sells for Today' : `Sells on ${dObj.toLocaleDateString()}`;

  try {
    const { data } = await api.get(`api/daily_sells.php?action=list&date=${date}`);
    const rows = data.sells || [];

    // Update KPI
    document.getElementById('ds-total-revenue').textContent = fmtCurrency(data.total_revenue);
    document.getElementById('ds-total-items').textContent   = parseFloat(data.total_items || 0);

    const tbody = document.getElementById('ds-tbody');
    if (!tbody) return;

    if (!rows.length) {
      tbody.innerHTML = `<tr><td colspan="6"><div class="empty-state" style="padding:40px 0;">
        <div class="empty-icon">💰</div><h3>No sells recorded for this date</h3>
        <p>Click <strong>+ Add Sell</strong> to get started</p></div></td></tr>`;
      return;
    }

    tbody.innerHTML = rows.map(r => `
      <tr>
        <td>
          <div style="font-weight:600;">${escHtml(r.category_icon||'')} ${escHtml(r.product_name)}</div>
          <div style="font-size:11px;color:var(--text-muted);">${escHtml(r.category_name)}</div>
        </td>
        <td style="font-weight:700;font-size:16px;">${parseFloat(r.qty)} <span style="font-size:12px;font-weight:400;color:var(--text-muted);">${escHtml(r.unit||'')}</span></td>
        <td style="color:var(--text-muted);">${fmtCurrency(r.unit_price)}</td>
        <td style="font-weight:700;color:var(--success);">${fmtCurrency(r.total_revenue)}</td>
        <td style="font-size:12px;color:var(--text-muted);">${escHtml(r.notes || '—')}</td>
        <td>
          <button class="btn btn-ghost btn-sm" onclick='ds_edit(${JSON.stringify(r).replace(/'/g,"&apos;")})'>✏️</button>
          <button class="btn btn-ghost btn-sm text-danger" onclick="ds_delete(${r.id})">🗑️</button>
        </td>
      </tr>
    `).join('');
  } catch (e) {
    showToast(e.message, 'error');
  }
}

function ds_onProductChange() {
  const sel = document.getElementById('ds-product');
  const opt = sel.options[sel.selectedIndex];
  if (opt && opt.value) {
    const price = opt.getAttribute('data-price');
    document.getElementById('ds-price').value = parseFloat(price).toFixed(2);
    ds_calcTotal();
  }
}

function ds_calcTotal() {
  const qty   = parseFloat(document.getElementById('ds-qty').value || 0);
  const price = parseFloat(document.getElementById('ds-price').value || 0);
  document.getElementById('ds-total-preview').textContent = (qty * price).toFixed(2) + ' TND';
}

function ds_openModal() {
  document.getElementById('ds-id').value = '0';
  document.getElementById('ds-modal-title').textContent = 'Record Sell';
  document.getElementById('ds-product').value = '';
  document.getElementById('ds-qty').value = '1';
  document.getElementById('ds-price').value = '0.00';
  document.getElementById('ds-notes').value = '';
  document.getElementById('ds-total-preview').textContent = '0.00 TND';
  openModal('modal-daily-sell');
}

function ds_edit(r) {
  document.getElementById('ds-id').value = r.id;
  document.getElementById('ds-modal-title').textContent = 'Edit Sell';
  document.getElementById('ds-product').value = r.product_id;
  document.getElementById('ds-qty').value = r.qty;
  document.getElementById('ds-price').value = parseFloat(r.unit_price).toFixed(2);
  document.getElementById('ds-notes').value = r.notes || '';
  ds_calcTotal();
  openModal('modal-daily-sell');
}

async function ds_save() {
  const id = parseInt(document.getElementById('ds-id').value || 0);
  const payload = {
    sell_date:  document.getElementById('ds-date').value || today(),
    product_id: document.getElementById('ds-product').value,
    qty:        document.getElementById('ds-qty').value,
    unit_price: document.getElementById('ds-price').value,
    notes:      document.getElementById('ds-notes').value
  };

  if (!payload.product_id) { showToast('Please select a product', 'warning'); return; }
  if (parseFloat(payload.qty) <= 0) { showToast('Quantity must be greater than 0', 'warning'); return; }

  try {
    if (id) {
      payload.id = id;
      await api.put('api/daily_sells.php', payload);
    } else {
      await api.post('api/daily_sells.php', payload);
    }
    closeModal('modal-daily-sell');
    showToast('Sell recorded successfully', 'success');
    ds_load();
  } catch (e) {
    showToast(e.message, 'error');
  }
}

async function ds_delete(id) {
  if (!confirmDialog('Delete this sell record?')) return;
  try {
    await api.delete(`api/daily_sells.php?id=${id}`);
    showToast('Record deleted', 'success');
    ds_load();
  } catch (e) {
    showToast(e.message, 'error');
  }
}
