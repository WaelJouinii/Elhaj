<!-- ══════════════════════════════════════
     PAGE: Suppliers
══════════════════════════════════════ -->
<div id="suppliers-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Suppliers</h2>
      <p>Manage your product suppliers and purchase partners</p>
    </div>
    <div class="page-header-right">
      <div class="search-bar">
        <span class="search-icon">🔍</span>
        <input type="text" id="sup-search" placeholder="Search suppliers..." oninput="sup_load()">
      </div>
      <button class="btn btn-primary" onclick="sup_openModal()">+ Add Supplier</button>
    </div>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Supplier</th>
            <th>Phone</th>
            <th>Address</th>
            <th>Products Supplied</th>
            <th>Purchases</th>
            <th>Total Spent</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="sup-tbody"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ── Supplier Modal ── -->
<div class="modal-overlay" id="modal-supplier">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="sup-modal-title">Add Supplier</div>
      <button class="modal-close" onclick="closeModal('modal-supplier')">✕</button>
    </div>
    <input type="hidden" id="sup-id">
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Name *</label>
        <input type="text" id="sup-name" class="form-control" placeholder="Supplier name">
      </div>
      <div class="form-group">
        <label class="form-label">Phone</label>
        <input type="text" id="sup-phone" class="form-control" placeholder="+216 ...">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Address</label>
      <input type="text" id="sup-address" class="form-control" placeholder="Street, city...">
    </div>
    <div class="form-group">
      <label class="form-label">Products Supplied</label>
      <input type="text" id="sup-products" class="form-control" placeholder="e.g. Coffee, Sugar, Milk...">
    </div>
    <div class="form-group">
      <label class="form-label">Notes</label>
      <textarea id="sup-notes" class="form-control" rows="2" placeholder="Additional notes..."></textarea>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-supplier')">Cancel</button>
      <button class="btn btn-primary" onclick="sup_save()">Save Supplier</button>
    </div>
  </div>
</div>
