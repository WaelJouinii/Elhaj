<!-- ══════════════════════════════════════
     PAGE: Expenses
══════════════════════════════════════ -->
<div id="expenses-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Expenses</h2>
      <p>Track and categorize all outgoing costs</p>
    </div>
    <div class="page-header-right">
      <div class="flex gap-8">
        <input type="date" id="exp-from" class="form-control" style="width:150px;" onchange="expenses_load()">
        <span style="align-self:center;color:var(--text-muted);">to</span>
        <input type="date" id="exp-to" class="form-control" style="width:150px;" onchange="expenses_load()">
      </div>
      <select id="exp-cat-filter" class="form-control" style="width:160px;" onchange="expenses_load()">
        <option value="">All Categories</option>
      </select>
      <button class="btn btn-primary" onclick="expenses_openModal()">+ Add Expense</button>
    </div>
  </div>

  <!-- Summary Cards -->
  <div class="grid grid-3 mb-24">
    <div class="stat-card"><div class="stat-icon red">💸</div><div class="stat-body"><div class="stat-label">Total in Period</div><div class="stat-value text-danger" id="exp-total">—</div></div></div>
    <div class="stat-card"><div class="stat-icon orange">📊</div><div class="stat-body"><div class="stat-label">Entries</div><div class="stat-value" id="exp-count">—</div></div></div>
    <div class="stat-card"><div class="stat-icon blue">📅</div><div class="stat-body"><div class="stat-label">Period</div><div class="stat-value" id="exp-period" style="font-size:14px;margin-top:4px;">—</div></div></div>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>Date</th><th>Category</th><th>Amount</th><th>Description</th><th>Actions</th></tr>
        </thead>
        <tbody id="expenses-tbody"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ── Expense Modal ── -->
<div class="modal-overlay" id="modal-expense">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="modal-expense-title">Add Expense</div>
      <button class="modal-close" onclick="closeModal('modal-expense')">✕</button>
    </div>
    <input type="hidden" id="expense-id">
    <div class="form-row">
      <div class="form-group"><label class="form-label">Category *</label><select id="expense-cat" class="form-control"></select></div>
      <div class="form-group"><label class="form-label">Amount (TND) *</label><input type="number" id="expense-amount" class="form-control" value="0" min="0" step="0.5"></div>
    </div>
    <div class="form-group"><label class="form-label">Date</label><input type="date" id="expense-date" class="form-control"></div>
    <div class="form-group"><label class="form-label">Description</label><textarea id="expense-desc" class="form-control" rows="3" placeholder="Details..."></textarea></div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-expense')">Cancel</button>
      <button class="btn btn-primary" onclick="expenses_save()">Save Expense</button>
    </div>
  </div>
</div>
