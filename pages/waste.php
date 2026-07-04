<!-- ══════════════════════════════════════
     PAGE: Waste Management
══════════════════════════════════════ -->
<div id="waste-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Waste Management</h2>
      <p>Track broken, expired, damaged or lost stock</p>
    </div>
    <div class="page-header-right">
      <input type="date" id="waste-from" class="form-control" style="width:150px;" onchange="waste_load()">
      <span style="align-self:center;color:var(--text-muted);">to</span>
      <input type="date" id="waste-to" class="form-control" style="width:150px;" onchange="waste_load()">
      <select id="waste-reason-filter" class="form-control" style="width:180px;" onchange="waste_load()">
        <option value="">All Reasons</option>
        <option>Broken</option><option>Expired</option><option>Damaged</option>
        <option>Lost</option><option>Employee consumption</option><option>Other</option>
      </select>
      <button class="btn btn-primary" onclick="waste_openModal()">+ Record Waste</button>
    </div>
  </div>

  <!-- KPI Cards -->
  <div class="grid grid-3 mb-24">
    <div class="stat-card">
      <div class="stat-icon red">🗑️</div>
      <div class="stat-body"><div class="stat-label">Total Wasted Qty</div><div class="stat-value text-danger" id="waste-total-qty">—</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon orange">📋</div>
      <div class="stat-body"><div class="stat-label">Waste Entries</div><div class="stat-value" id="waste-count">—</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon blue">📅</div>
      <div class="stat-body"><div class="stat-label">Period</div><div class="stat-value" id="waste-period" style="font-size:14px;margin-top:4px;">—</div></div>
    </div>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>Date</th><th>Product</th><th>Qty</th><th>Reason</th><th>Notes</th><th>Actions</th></tr>
        </thead>
        <tbody id="waste-tbody"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ── Waste Modal ── -->
<div class="modal-overlay" id="modal-waste">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="waste-modal-title">Record Waste</div>
      <button class="modal-close" onclick="closeModal('modal-waste')">✕</button>
    </div>
    <input type="hidden" id="waste-entry-id">
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Product *</label>
        <select id="waste-m-product" class="form-control"><option value="">— Select —</option></select>
      </div>
      <div class="form-group">
        <label class="form-label">Quantity *</label>
        <input type="number" id="waste-m-qty" class="form-control" value="1" min="0.1" step="0.5">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Reason *</label>
        <select id="waste-m-reason" class="form-control">
          <option>Broken</option><option>Expired</option><option>Damaged</option>
          <option>Lost</option><option>Employee consumption</option><option>Other</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Date</label>
        <input type="date" id="waste-m-date" class="form-control">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Notes</label>
      <textarea id="waste-m-notes" class="form-control" rows="2" placeholder="Details..."></textarea>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-waste')">Cancel</button>
      <button class="btn btn-danger" onclick="waste_save()">Record Waste</button>
    </div>
  </div>
</div>
