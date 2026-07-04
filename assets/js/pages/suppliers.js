'use strict';
/* ── Suppliers JS ── */

async function init_suppliers() {
  await sup_load();
}

async function sup_load() {
  const search = document.getElementById('sup-search')?.value || '';
  try {
    const { data } = await api.get(`api/suppliers.php?search=${encodeURIComponent(search)}`);
    const tbody = document.getElementById('sup-tbody');
    if (!tbody) return;
    const rows = data.suppliers || [];
    if (!rows.length) {
      tbody.innerHTML = `<tr><td colspan="7"><div class="empty-state" style="padding:40px 0;">
        <div class="empty-icon">🏪</div><h3>No suppliers yet</h3>
        <p>Click <strong>+ Add Supplier</strong> to get started</p></div></td></tr>`;
      return;
    }
    tbody.innerHTML = rows.map(s => `
      <tr>
        <td><div style="font-weight:600;">${escHtml(s.name)}</div></td>
        <td style="color:var(--text-muted);">${escHtml(s.phone || '—')}</td>
        <td style="font-size:13px;color:var(--text-muted);">${escHtml(s.address || '—')}</td>
        <td style="font-size:13px;">${escHtml(s.products_supplied || '—')}</td>
        <td><span class="badge badge-info">${s.total_purchases} orders</span></td>
        <td style="font-weight:700;color:var(--accent);">${fmtCurrency(s.total_spent)}</td>
        <td>
          <button class="btn btn-ghost btn-sm" onclick='sup_edit(${JSON.stringify(s).replace(/'/g,"&apos;")})'>✏️</button>
          <button class="btn btn-ghost btn-sm text-danger" onclick="sup_delete(${s.id})">🗑️</button>
        </td>
      </tr>`).join('');
  } catch (e) { showToast(e.message, 'error'); }
}

function sup_openModal() {
  document.getElementById('sup-id').value = '0';
  document.getElementById('sup-modal-title').textContent = 'Add Supplier';
  ['sup-name','sup-phone','sup-address','sup-products','sup-notes'].forEach(id => {
    const el = document.getElementById(id); if (el) el.value = '';
  });
  openModal('modal-supplier');
}

function sup_edit(s) {
  document.getElementById('sup-id').value           = s.id;
  document.getElementById('sup-modal-title').textContent = 'Edit Supplier';
  document.getElementById('sup-name').value         = s.name || '';
  document.getElementById('sup-phone').value        = s.phone || '';
  document.getElementById('sup-address').value      = s.address || '';
  document.getElementById('sup-products').value     = s.products_supplied || '';
  document.getElementById('sup-notes').value        = s.notes || '';
  openModal('modal-supplier');
}

async function sup_save() {
  const id = parseInt(document.getElementById('sup-id').value || 0);
  const payload = {
    name:               document.getElementById('sup-name').value.trim(),
    phone:              document.getElementById('sup-phone').value.trim(),
    address:            document.getElementById('sup-address').value.trim(),
    products_supplied:  document.getElementById('sup-products').value.trim(),
    notes:              document.getElementById('sup-notes').value.trim(),
  };
  if (!payload.name) { showToast('Supplier name is required', 'warning'); return; }
  try {
    if (id) { payload.id = id; await api.put('api/suppliers.php', payload); }
    else    { await api.post('api/suppliers.php', payload); }
    closeModal('modal-supplier');
    showToast('Supplier saved ✓', 'success');
    sup_load();
  } catch (e) { showToast(e.message, 'error'); }
}

async function sup_delete(id) {
  if (!confirmDialog('Delete this supplier?')) return;
  try {
    await api.delete(`api/suppliers.php?id=${id}`);
    showToast('Supplier deleted', 'success');
    sup_load();
  } catch (e) { showToast(e.message, 'error'); }
}
