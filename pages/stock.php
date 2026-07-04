<!-- ══════════════════════════════════════
     PAGE: Stock Management
══════════════════════════════════════ -->
<div id="stock-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Stock Management</h2>
      <p>Garage & Fridge inventory with movement history</p>
    </div>
    <div class="page-header-right">
      <div class="search-bar">
        <span class="search-icon">🔍</span>
        <input type="text" id="stock-search" placeholder="Search..." oninput="stock_load()">
      </div>
      <select id="stock-filter" class="form-control" style="width:140px" onchange="stock_load()">
        <option value="all">All Items</option>
        <option value="low">⚠️ Low Stock</option>
      </select>
      <button class="btn btn-primary" onclick="stock_openPurchase()">+ Purchase Stock</button>
    </div>
  </div>

  <!-- Stock Table -->
  <div class="card mb-24">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Product</th><th>Category</th><th>Garage</th><th>Fridge</th><th>Total</th><th>Min Alert</th><th>Status</th><th>Actions</th>
          </tr>
        </thead>
        <tbody id="stock-tbody"></tbody>
      </table>
    </div>
  </div>

  <!-- Movements -->
  <div class="card">
    <div class="card-header"><div class="card-title">📋 Recent Stock Movements</div></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>Date</th><th>Product</th><th>Type</th><th>From</th><th>To</th><th>Qty</th><th>Notes</th></tr>
        </thead>
        <tbody id="movements-tbody"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ── Purchase Modal ── -->
<div class="modal-overlay" id="modal-purchase">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Purchase Stock</div>
      <button class="modal-close" onclick="closeModal('modal-purchase')">✕</button>
    </div>
    <div class="form-group">
      <label class="form-label">Product</label>
      <select id="purchase-product" class="form-control"></select>
    </div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">Quantity</label><input type="number" id="purchase-qty" class="form-control" value="1" min="1"></div>
      <div class="form-group"><label class="form-label">Unit Cost (TND)</label><input type="number" id="purchase-cost" class="form-control" value="0" min="0" step="0.5"></div>
    </div>
    <div class="form-group"><label class="form-label">Notes</label><input type="text" id="purchase-notes" class="form-control" placeholder="Supplier, invoice #..."></div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-purchase')">Cancel</button>
      <button class="btn btn-primary" onclick="stock_purchase()">Add to Garage</button>
    </div>
  </div>
</div>

<!-- ── Move to Fridge Modal ── -->
<div class="modal-overlay" id="modal-to-fridge">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="modal-fridge-title">Move to Fridge</div>
      <button class="modal-close" onclick="closeModal('modal-to-fridge')">✕</button>
    </div>
    <input type="hidden" id="fridge-product-id">
    <div class="form-group">
      <label class="form-label">Quantity to move from Garage to Fridge</label>
      <input type="number" id="fridge-qty" class="form-control" value="1" min="1">
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-to-fridge')">Cancel</button>
      <button class="btn btn-warning" onclick="stock_toFridge()">Move to Fridge</button>
    </div>
  </div>
</div>

<!-- ── Adjust Stock Modal ── -->
<div class="modal-overlay" id="modal-adjust">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="modal-adjust-title">Adjust Stock</div>
      <button class="modal-close" onclick="closeModal('modal-adjust')">✕</button>
    </div>
    <input type="hidden" id="adjust-product-id">
    <div class="form-row">
      <div class="form-group"><label class="form-label">Garage Qty</label><input type="number" id="adjust-garage" class="form-control" value="0" min="0"></div>
      <div class="form-group"><label class="form-label">Fridge Qty</label><input type="number" id="adjust-fridge" class="form-control" value="0" min="0"></div>
    </div>
    <div class="form-group"><label class="form-label">Reason</label><input type="text" id="adjust-notes" class="form-control" placeholder="Why are you adjusting?"></div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-adjust')">Cancel</button>
      <button class="btn btn-danger" onclick="stock_adjust()">Apply Adjustment</button>
    </div>
  </div>
</div>
