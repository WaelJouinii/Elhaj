<!-- ══════════════════════════════════════
     PAGE: Tables Management
══════════════════════════════════════ -->
<div id="tables-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Tables</h2>
      <p>Click a table to open, order, or manage</p>
    </div>
    <div class="page-header-right">
      <div class="flex gap-8">
        <span class="badge badge-success">🟢 Empty</span>
        <span class="badge badge-danger">🔴 Occupied</span>
        <span class="badge badge-warning">🟡 Reserved</span>
      </div>
      <button class="btn btn-secondary btn-sm" onclick="tables_refresh()">🔄 Refresh</button>
      <button class="btn btn-primary" onclick="tables_addModal()">+ Add Table</button>
    </div>
  </div>

  <!-- Location Tabs -->
  <div class="filters-bar mb-16" id="tables-tabs">
    <button class="btn btn-primary btn-sm" data-loc="all" onclick="tables_filterLoc('all')">All</button>
    <button class="btn btn-secondary btn-sm" data-loc="main" onclick="tables_filterLoc('main')">Main Hall</button>
    <button class="btn btn-secondary btn-sm" data-loc="terrace" onclick="tables_filterLoc('terrace')">Terrace</button>
    <button class="btn btn-secondary btn-sm" data-loc="vip" onclick="tables_filterLoc('vip')">VIP</button>
    <button class="btn btn-secondary btn-sm" data-loc="private" onclick="tables_filterLoc('private')">Private</button>
  </div>

  <!-- Tables Grid -->
  <div id="tables-grid" class="grid grid-auto" style="gap:16px;"></div>
</div>

<!-- ── Table Detail Modal ── -->
<div class="modal-overlay" id="modal-table">
  <div class="modal modal-xl">
    <div class="modal-header">
      <div style="display:flex; align-items:center; gap:12px;"><div class="modal-title" id="modal-table-title" style="min-width: 150px;">Table</div><button class="btn btn-secondary btn-sm" onclick="tables_editOpen()">Edit</button><button class="btn btn-ghost btn-sm text-danger" onclick="tables_delete()">Delete</button></div>
      <button class="modal-close" onclick="closeModal('modal-table')">✕</button>
    </div>
    <div style="display:grid;grid-template-columns:1fr 340px;gap:20px;">
      <!-- Products panel -->
      <div>
        <div class="mb-12" style="display:flex;gap:8px;align-items:center;">
          <div class="search-bar flex-1">
            <span class="search-icon">🔍</span>
            <input type="text" id="pos-search" placeholder="Search products..." oninput="pos_filterProducts(this.value)">
          </div>
          <select id="pos-cat-filter" class="form-control" style="width:160px;" onchange="pos_filterProducts(document.getElementById('pos-search').value)">
            <option value="">All Categories</option>
          </select>
        </div>
        <div id="pos-products-grid" class="grid grid-auto-sm" style="gap:10px;max-height:420px;overflow-y:auto;"></div>
      </div>
      <!-- Order panel -->
      <div style="display:flex;flex-direction:column;gap:12px;">
        <div class="card" style="flex:1;min-height:300px;max-height:420px;overflow-y:auto;">
          <div style="font-size:13px;font-weight:700;color:var(--text-muted);margin-bottom:12px;">CURRENT ORDER</div>
          <div id="order-items-list"></div>
          <div class="empty-state" id="order-empty" style="padding:30px 0;">
            <div class="empty-icon" style="font-size:32px;">🛒</div>
            <p>No items yet</p>
          </div>
        </div>
        <!-- Totals -->
        <div class="card" style="padding:14px;">
          <div class="flex-between mb-8"><span class="text-muted" style="font-size:13px;">Subtotal</span><span id="order-subtotal" style="font-weight:700;">0.00 TND</span></div>
          <div class="flex-between mb-8">
            <span class="text-muted" style="font-size:13px;">Discount</span>
            <input type="number" id="order-discount" value="0" min="0" step="0.5" style="width:80px;text-align:right;background:var(--surface);border:1px solid var(--border);border-radius:6px;color:var(--text);padding:4px 8px;font-size:13px;" oninput="updateOrderTotal()">
          </div>
          <div class="divider"></div>
          <div class="flex-between"><span style="font-weight:700;">TOTAL</span><span id="order-total" style="font-size:20px;font-weight:800;color:var(--accent);">0.00 TND</span></div>
        </div>
        <!-- Payment -->
        <div style="display:flex;flex-direction:column;gap:8px;">
          <select id="payment-method" class="form-control">
            <option value="cash">💵 Cash</option>
            <option value="card">💳 Card</option>
            <option value="other">Other</option>
          </select>
          <button class="btn btn-success btn-lg w-full" id="btn-close-order" onclick="tables_closeOrder()">✅ Close & Pay</button>
          <button class="btn btn-warning btn-sm w-full" id="btn-reserve" onclick="tables_setReserved()">🟡 Mark Reserved</button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ── Add Table Modal ── -->
<div class="modal-overlay" id="modal-add-table">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Add Table</div>
      <button class="modal-close" onclick="closeModal('modal-add-table')">✕</button>
    </div>
    <input type="hidden" id="new-table-id" value="0" /><div class="form-group"><label class="form-label">Table Name</label>
      <input type="text" id="new-table-name" class="form-control" placeholder="e.g. Table 21">
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Capacity</label>
        <input type="number" id="new-table-cap" class="form-control" value="4" min="1">
      </div>
      <div class="form-group">
        <label class="form-label">Location</label>
        <select id="new-table-loc" class="form-control">
          <option value="main">Main Hall</option>
          <option value="terrace">Terrace</option>
          <option value="vip">VIP</option>
          <option value="private">Private</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-add-table')">Cancel</button>
      <button class="btn btn-primary" onclick="tables_addSave()">Add Table</button>
    </div>
  </div>
</div>

