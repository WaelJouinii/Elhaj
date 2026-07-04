<!-- ══════════════════════════════════════
     PAGE: POS (Standalone Quick Order)
══════════════════════════════════════ -->
<div id="pos-page" style="display:grid;grid-template-columns:1fr 360px;gap:20px;height:calc(100vh - 112px);">

  <!-- Left: Products -->
  <div style="display:flex;flex-direction:column;gap:12px;overflow:hidden;">
    <div style="display:flex;gap:10px;align-items:center;">
      <div class="search-bar flex-1">
        <span class="search-icon">🔍</span>
        <input type="text" id="pos-main-search" placeholder="Quick search product..." oninput="pos_mainFilter(this.value)" autofocus>
      </div>
      <select id="pos-main-cat" class="form-control" style="width:170px;" onchange="pos_mainFilter(document.getElementById('pos-main-search').value)">
        <option value="">All Categories</option>
      </select>
    </div>
    <!-- Category pills -->
    <div id="pos-cat-pills" class="filters-bar" style="margin-bottom:0;"></div>
    <!-- Products scrollable grid -->
    <div id="pos-main-grid" class="grid grid-auto-sm" style="gap:10px;overflow-y:auto;align-content:start;flex:1;padding-bottom:8px;"></div>
  </div>

  <!-- Right: Order panel -->
  <div style="display:flex;flex-direction:column;gap:12px;">
    <!-- Table selector -->
    <div style="display:flex;gap:8px;align-items:center;">
      <select id="pos-table-select" class="form-control flex-1" onchange="pos_selectTable(this.value)">
        <option value="">— Takeaway —</option>
      </select>
      <button class="btn btn-ghost btn-sm" onclick="pos_clearOrder()" title="Clear order">🗑️</button>
    </div>

    <!-- Items list -->
    <div class="card flex-1" style="overflow-y:auto;max-height:calc(100vh - 340px);padding:14px;">
      <div style="font-size:11px;font-weight:700;color:var(--text-muted);letter-spacing:1px;margin-bottom:10px;">ORDER ITEMS</div>
      <div id="pos-order-items"></div>
      <div class="empty-state hidden" id="pos-order-empty" style="padding:20px 0;">
        <div class="empty-icon" style="font-size:28px;">🛒</div>
        <p>Add products to begin</p>
      </div>
    </div>

    <!-- Totals & Pay -->
    <div class="card" style="padding:14px;">
      <div class="flex-between mb-8"><span class="text-muted" style="font-size:13px;">Subtotal</span><span id="pos-subtotal" style="font-weight:700;">0.00 TND</span></div>
      <div class="flex-between mb-8">
        <span class="text-muted" style="font-size:13px;">Discount</span>
        <input type="number" id="pos-discount" value="0" min="0" step="0.5" style="width:80px;text-align:right;background:var(--surface);border:1px solid var(--border);border-radius:6px;color:var(--text);padding:4px 8px;font-size:13px;" oninput="pos_updateTotals()">
      </div>
      <div class="divider"></div>
      <div class="flex-between mb-12"><strong>TOTAL</strong><span id="pos-total" style="font-size:22px;font-weight:800;color:var(--accent);">0.00 TND</span></div>
      <select id="pos-payment" class="form-control mb-8">
        <option value="cash">💵 Cash</option>
        <option value="card">💳 Card</option>
        <option value="other">Other</option>
      </select>
      <button class="btn btn-success btn-xl w-full" onclick="pos_checkout()">✅ Complete Order</button>
    </div>
  </div>
</div>
