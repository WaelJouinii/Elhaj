<!-- ══════════════════════════════════════
     PAGE: Products
══════════════════════════════════════ -->
<div id="products-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Products</h2>
      <p>Manage your menu and inventory items</p>
    </div>
    <div class="page-header-right">
      <div class="search-bar">
        <span class="search-icon">🔍</span>
        <input type="text" id="prod-search" placeholder="Search products..." oninput="products_search()">
      </div>
      <select id="prod-cat-filter" class="form-control" style="width:160px;" onchange="products_load()">
        <option value="">All Categories</option>
      </select>
      <button class="btn btn-primary" onclick="products_openModal()">+ Add Product</button>
    </div>
  </div>

  <!-- Category quick pills -->
  <div class="filters-bar" id="prod-category-pills"></div>

  <!-- Table -->
  <div class="card">
    <div class="table-wrap">
      <table class="data-table" id="products-table">
        <thead>
          <tr>
            <th>Product</th><th>Category</th><th>Sell Price</th><th>Buy Price</th>
            <th>Garage</th><th>Fridge</th><th>Alert At</th><th>Status</th><th>Actions</th>
          </tr>
        </thead>
        <tbody id="products-tbody">
          <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--text-muted);">Loading...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ── Product Modal ── -->
<div class="modal-overlay" id="modal-product">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="modal-product-title">Add Product</div>
      <button class="modal-close" onclick="closeModal('modal-product')">✕</button>
    </div>
    <input type="hidden" id="prod-id">
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Name *</label>
        <input type="text" id="prod-name" class="form-control" placeholder="Product name">
      </div>
      <div class="form-group">
        <label class="form-label">Category *</label>
        <select id="prod-category" class="form-control"></select>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Selling Price (TND)</label>
        <input type="number" id="prod-sell-price" class="form-control" value="0" step="0.5" min="0">
      </div>
      <div class="form-group">
        <label class="form-label">Purchase Price (TND)</label>
        <input type="number" id="prod-buy-price" class="form-control" value="0" step="0.5" min="0">
      </div>
    </div>
    <div class="form-row-3">
      <div class="form-group">
        <label class="form-label">Garage Qty</label>
        <input type="number" id="prod-garage" class="form-control" value="0" min="0" step="1">
      </div>
      <div class="form-group">
        <label class="form-label">Fridge Qty</label>
        <input type="number" id="prod-fridge" class="form-control" value="0" min="0" step="1">
      </div>
      <div class="form-group">
        <label class="form-label">Min Alert</label>
        <input type="number" id="prod-min" class="form-control" value="5" min="0" step="1">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Unit</label>
        <input type="text" id="prod-unit" class="form-control" placeholder="pcs, cup, bottle...">
      </div>
      <div class="form-group" id="prod-active-group" style="display:none;">
        <label class="form-label">Status</label>
        <select id="prod-active" class="form-control">
          <option value="1">Active</option>
          <option value="0">Inactive</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-product')">Cancel</button>
      <button class="btn btn-primary" onclick="products_save()">Save Product</button>
    </div>
  </div>
</div>

<!-- ── Categories Management Modal ── -->
<div class="modal-overlay" id="modal-categories">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title">Manage Categories</div>
      <button class="modal-close" onclick="closeModal('modal-categories')">✕</button>
    </div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">Name</label><input type="text" id="cat-name" class="form-control" placeholder="Category name"></div>
      <div class="form-group"><label class="form-label">Icon</label><input type="text" id="cat-icon" class="form-control" placeholder="☕" style="font-size:20px;"></div>
    </div>
    <button class="btn btn-primary btn-sm" onclick="products_addCategory()">+ Add Category</button>
    <div id="categories-list" class="mt-16"></div>
  </div>
</div>
