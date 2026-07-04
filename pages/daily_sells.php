<!-- ══════════════════════════════════════
     PAGE: Daily Sells
══════════════════════════════════════ -->
<div id="daily-sells-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Daily Sells</h2>
      <p>Log independent daily sales of items (e.g. 5 espresso, 3 water)</p>
    </div>
    <div class="page-header-right">
      <input type="date" id="ds-date" class="form-control" style="width: 160px;" onchange="ds_load()">
      <button class="btn btn-primary" onclick="ds_openModal()">+ Add Sell</button>
    </div>
  </div>

  <div class="grid grid-2 mb-24">
    <div class="stat-card">
      <div class="stat-icon green">💰</div>
      <div class="stat-body">
        <div class="stat-label">Total Revenue (Selected Day)</div>
        <div class="stat-value text-success" id="ds-total-revenue">0.00 TND</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon blue">📦</div>
      <div class="stat-body">
        <div class="stat-label">Items Sold</div>
        <div class="stat-value" id="ds-total-items">0</div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title" id="ds-table-title">Sells for Today</div>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Product</th>
            <th>Quantity</th>
            <th>Unit Price</th>
            <th>Total Revenue</th>
            <th>Notes</th>
            <th width="100">Actions</th>
          </tr>
        </thead>
        <tbody id="ds-tbody"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ── Daily Sells Modal ── -->
<div class="modal-overlay" id="modal-daily-sell">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="ds-modal-title">Record Sell</div>
      <button class="modal-close" onclick="closeModal('modal-daily-sell')">✕</button>
    </div>
    <input type="hidden" id="ds-id">
    
    <div class="form-group">
      <label class="form-label">Product *</label>
      <select id="ds-product" class="form-control" onchange="ds_onProductChange()">
        <option value="">— Select Product —</option>
      </select>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Quantity *</label>
        <input type="number" id="ds-qty" class="form-control" value="1" min="0.1" step="0.5" oninput="ds_calcTotal()">
      </div>
      <div class="form-group">
        <label class="form-label">Selling Price (TND) *</label>
        <input type="number" id="ds-price" class="form-control" value="0.00" min="0" step="0.1" oninput="ds_calcTotal()">
      </div>
    </div>

    <div style="background:var(--bg-secondary,var(--surface)); border-radius:var(--radius-sm); padding:12px 16px; margin-bottom:16px; display:flex; justify-content:space-between; align-items:center;">
      <span style="color:var(--text-muted); font-size:13px;">Total Revenue</span>
      <span id="ds-total-preview" style="font-weight:800; font-size:20px; color:var(--success);">0.00 TND</span>
    </div>

    <div class="form-group">
      <label class="form-label">Notes</label>
      <input type="text" id="ds-notes" class="form-control" placeholder="Optional notes...">
    </div>

    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-daily-sell')">Cancel</button>
      <button class="btn btn-primary" onclick="ds_save()">Save Sell</button>
    </div>
  </div>
</div>
