'use strict';
/* ── Expenses JS ── */

async function init_expenses() {
  const d = new Date();
  document.getElementById('exp-from').value = `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-01`;
  document.getElementById('exp-to').value = today();
  await expenses_load();
}

async function expenses_load() {
  const from = document.getElementById('exp-from').value;
  const to   = document.getElementById('exp-to').value;
  const cat  = document.getElementById('exp-cat-filter').value;
  try {
    const { data } = await api.get(`api/expenses.php?from=${from}&to=${to}&category_id=${cat}`);
    
    // Update KPI cards
    document.getElementById('exp-total').textContent = fmtCurrency(data.total);
    document.getElementById('exp-count').textContent = data.expenses.length;
    document.getElementById('exp-period').textContent = `${fmtDate(from)} - ${fmtDate(to)}`;
    
    // Update filters / modal dropdown
    const filter = document.getElementById('exp-cat-filter');
    const modalSel = document.getElementById('expense-cat');
    const opts = data.categories.map(c => `<option value="${c.id}">${c.icon||'💰'} ${escHtml(c.name)}</option>`).join('');
    
    // Keep filter selection if possible
    const currentFilter = filter.value;
    filter.innerHTML = '<option value="">All Categories</option>' + opts;
    filter.value = currentFilter;
    
    if (modalSel) modalSel.innerHTML = opts;

    // Render table
    const tbody = document.getElementById('expenses-tbody');
    if (!tbody) return;
    if (!data.expenses.length) { tbody.innerHTML = '<tr><td colspan="5" class="text-center">No expenses in this period</td></tr>'; return; }
    
    tbody.innerHTML = data.expenses.map(e => `
      <tr>
        <td style="font-size:13px;color:var(--text-muted);">${fmtDate(e.expense_date)}</td>
        <td><span class="badge badge-muted">${e.icon||'💰'} ${escHtml(e.cat_name)}</span></td>
        <td style="font-weight:700;color:var(--danger);">${fmtCurrency(e.amount)}</td>
        <td style="font-size:13px;">${escHtml(e.description || '—')}</td>
        <td>
          <button class="btn btn-ghost btn-sm" onclick='expenses_edit(${JSON.stringify(e).replace(/'/g,"&apos;")})'>✏️</button>
          <button class="btn btn-ghost btn-sm text-danger" onclick="expenses_delete(${e.id})">🗑️</button>
        </td>
      </tr>
    `).join('');
  } catch (e) { showToast(e.message, 'error'); }
}

function expenses_openModal() {
  document.getElementById('expense-id').value = '0';
  document.getElementById('modal-expense-title').textContent = 'Add Expense';
  document.getElementById('expense-amount').value = '0';
  document.getElementById('expense-date').value = today();
  document.getElementById('expense-desc').value = '';
  openModal('modal-expense');
}

function expenses_edit(e) {
  document.getElementById('expense-id').value = e.id;
  document.getElementById('modal-expense-title').textContent = 'Edit Expense';
  document.getElementById('expense-cat').value = e.category_id;
  document.getElementById('expense-amount').value = e.amount;
  document.getElementById('expense-date').value = e.expense_date;
  document.getElementById('expense-desc').value = e.description || '';
  openModal('modal-expense');
}

async function expenses_save() {
  const id = parseInt(document.getElementById('expense-id').value || 0);
  const payload = {
    category_id:  document.getElementById('expense-cat').value,
    amount:       document.getElementById('expense-amount').value,
    expense_date: document.getElementById('expense-date').value,
    description:  document.getElementById('expense-desc').value
  };
  try {
    if (id) { payload.id = id; await api.put('api/expenses.php', payload); }
    else    { await api.post('api/expenses.php', payload); }
    closeModal('modal-expense');
    showToast('Expense saved', 'success');
    expenses_load();
  } catch (e) { showToast(e.message, 'error'); }
}

async function expenses_delete(id) {
  if (!confirmDialog('Delete this expense?')) return;
  try {
    await api.delete(`api/expenses.php?id=${id}`);
    showToast('Deleted', 'success');
    expenses_load();
  } catch (e) { showToast(e.message, 'error'); }
}
