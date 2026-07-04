<!-- ══════════════════════════════════════
     PAGE: Purchase History
══════════════════════════════════════ -->
<div id="purchases-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Purchase History</h2>
      <p>Track all inventory purchases from suppliers</p>
    </div>
    <div class="page-header-right">
      <input type="date" id="pur-from" class="form-control" style="width:150px;" onchange="pur_load()">
      <span style="align-self:center;color:var(--text-muted);">to</span>
      <input type="date" id="pur-to" class="form-control" style="width:150px;" onchange="pur_load()">
      <select id="pur-supplier" class="form-control" style="width:160px;" onchange="pur_load()">
        <option value="">All Suppliers</option>
      </select>
      <select id="pur-product" class="form-control" style="width:160px;" onchange="pur_load()">
        <option value="">All Products</option>
      </select>
      <button class="btn btn-primary" onclick="pur_openModal()">+ Add Purchase</button>
    </div>
  </div>

  <!-- KPI Cards -->
  <div class="grid grid-3 mb-24">
    <div class="stat-card">
      <div class="stat-icon gold">🛍️</div>
      <div class="stat-body"><div class="stat-label">Total Spent</div><div class="stat-value gold" id="pur-total-spent">—</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon blue">📦</div>
      <div class="stat-body"><div class="stat-label">Total Quantity</div><div class="stat-value" id="pur-total-qty">—</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon orange">📋</div>
      <div class="stat-body"><div class="stat-label">Purchase Orders</div><div class="stat-value" id="pur-count">—</div></div>
    </div>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Date</th><th>Product</th><th>Supplier</th>
            <th>Qty</th><th>Unit Price</th><th>Total</th>
            <th>Notes</th><th>Actions</th>
          </tr>
        </thead>
        <tbody id="pur-tbody"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ── Purchase Modal ── -->
<div class="modal-overlay" id="modal-purchase-hist">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="pur-modal-title">Add Purchase</div>
      <button class="modal-close" onclick="closeModal('modal-purchase-hist')">✕</button>
    </div>
    <input type="hidden" id="pur-entry-id">
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Product *</label>
        <select id="pur-m-product" class="form-control" onchange="pur_onProductChange()">
          <option value="">— Select —</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Supplier</label>
        <select id="pur-m-supplier" class="form-control">
          <option value="">— No supplier —</option>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Quantity *</label>
        <input type="number" id="pur-m-qty" class="form-control" value="1" min="0.1" step="0.5" oninput="pur_calcTotal()">
      </div>
      <div class="form-group">
        <label class="form-label">Unit Price (TND) *</label>
        <input type="number" id="pur-m-price" class="form-control" value="0" min="0" step="0.1" oninput="pur_calcTotal()">
      </div>
    </div>
    <div style="background:var(--bg-secondary,var(--surface));border-radius:var(--radius-sm);padding:12px 16px;margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;">
      <span style="color:var(--text-muted);font-size:13px;">Total Cost</span>
      <span id="pur-m-total" style="font-weight:800;font-size:20px;color:var(--accent);">0.00 TND</span>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Purchase Date</label>
        <input type="date" id="pur-m-date" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label">Notes</label>
        <input type="text" id="pur-m-notes" class="form-control" placeholder="Invoice #, batch...">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-purchase-hist')">Cancel</button>
      <button class="btn btn-primary" onclick="pur_save()">Save Purchase</button>
    </div>
  </div>
</div>
