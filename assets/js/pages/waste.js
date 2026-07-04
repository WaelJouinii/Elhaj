'use strict';
/* ── Waste Management JS ── */

const _wasteReasonIcons = {
  'Broken': '💔', 'Expired': '⏰', 'Damaged': '⚠️',
  'Lost': '❓', 'Employee consumption': '🧑‍🍳', 'Other': '📌'
};

let _wasteProducts = [];

async function init_waste() {
  const d = new Date();
  document.getElementById('waste-from').value = `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-01`;
  document.getElementById('waste-to').value   = today();
  await waste_load();
}

async function waste_load() {
  const from   = document.getElementById('waste-from').value;
  const to     = document.getElementById('waste-to').value;
  const reason = document.getElementById('waste-reason-filter').value;
  try {
    const { data } = await api.get(`api/waste.php?from=${from}&to=${to}&reason=${encodeURIComponent(reason)}`);
    _wasteProducts = data.products || [];

    // KPIs
    document.getElementById('waste-total-qty').textContent = parseFloat(data.total_qty||0).toLocaleString();
    document.getElementById('waste-count').textContent     = (data.records||[]).length;
    document.getElementById('waste-period').textContent    = `${fmtDate(from)} – ${fmtDate(to)}`;

    // Table
    const tbody = document.getElementById('waste-tbody');
    if (!tbody) return;
    const rows = data.records || [];
    if (!rows.length) {
      tbody.innerHTML = `<tr><td colspan="6"><div class="empty-state" style="padding:40px 0;">
        <div class="empty-icon">✅</div><h3>No waste recorded</h3>
        <p>Great! No waste in this period</p></div></td></tr>`;
      return;
    }
    tbody.innerHTML = rows.map(r => `
      <tr>
        <td style="font-size:13px;color:var(--text-muted);">${fmtDate(r.waste_date)}</td>
        <td><div style="font-weight:600;">${escHtml(r.product_name)}</div><div style="font-size:11px;color:var(--text-muted);">${escHtml(r.unit||'')}</div></td>
        <td style="font-weight:700;font-size:16px;color:var(--danger);">${parseFloat(r.qty)}</td>
        <td><span class="badge badge-warning">${_wasteReasonIcons[r.reason]||'📌'} ${escHtml(r.reason)}</span></td>
        <td style="font-size:12px;color:var(--text-muted);">${escHtml(r.notes||'—')}</td>
        <td>
          <button class="btn btn-ghost btn-sm" onclick='waste_edit(${JSON.stringify(r).replace(/'/g,"&apos;")})'>✏️</button>
          <button class="btn btn-ghost btn-sm text-danger" onclick="waste_delete(${r.id})">🗑️</button>
        </td>
      </tr>`).join('');
  } catch (e) { showToast(e.message, 'error'); }
}

function _waste_fillModal() {
  const sel = document.getElementById('waste-m-product');
  if (sel) sel.innerHTML = '<option value="">— Select product —</option>' +
    _wasteProducts.map(p => `<option value="${p.id}">${escHtml(p.name)} (${escHtml(p.unit||'')})</option>`).join('');
}

function waste_openModal() {
  _waste_fillModal();
  document.getElementById('waste-entry-id').value          = '0';
  document.getElementById('waste-modal-title').textContent = 'Record Waste';
  document.getElementById('waste-m-product').value         = '';
  document.getElementById('waste-m-qty').value             = '1';
  document.getElementById('waste-m-reason').value          = 'Other';
  document.getElementById('waste-m-date').value            = today();
  document.getElementById('waste-m-notes').value           = '';
  openModal('modal-waste');
}

function waste_edit(r) {
  _waste_fillModal();
  document.getElementById('waste-entry-id').value          = r.id;
  document.getElementById('waste-modal-title').textContent = 'Edit Waste Record';
  document.getElementById('waste-m-product').value         = r.product_id;
  document.getElementById('waste-m-qty').value             = r.qty;
  document.getElementById('waste-m-reason').value          = r.reason;
  document.getElementById('waste-m-date').value            = r.waste_date;
  document.getElementById('waste-m-notes').value           = r.notes || '';
  openModal('modal-waste');
}

async function waste_save() {
  const id = parseInt(document.getElementById('waste-entry-id').value || 0);
  const payload = {
    product_id: document.getElementById('waste-m-product').value,
    qty:        document.getElementById('waste-m-qty').value,
    reason:     document.getElementById('waste-m-reason').value,
    waste_date: document.getElementById('waste-m-date').value,
    notes:      document.getElementById('waste-m-notes').value,
  };
  if (!payload.product_id) { showToast('Please select a product', 'warning'); return; }
  if (parseFloat(payload.qty) <= 0) { showToast('Quantity must be > 0', 'warning'); return; }
  try {
    if (id) { payload.id = id; await api.put('api/waste.php', payload); }
    else    { await api.post('api/waste.php', payload); }
    closeModal('modal-waste');
    showToast('Waste recorded ✓', 'success');
    waste_load();
  } catch (e) { showToast(e.message, 'error'); }
}

async function waste_delete(id) {
  if (!confirmDialog('Delete this waste record? Stock will be restored.')) return;
  try {
    await api.delete(`api/waste.php?id=${id}`);
    showToast('Deleted and stock restored', 'success');
    waste_load();
  } catch (e) { showToast(e.message, 'error'); }
}
