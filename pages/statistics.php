<!-- ══════════════════════════════════════
     PAGE: Statistics
══════════════════════════════════════ -->
<div id="statistics-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Statistics</h2>
      <p>Business intelligence and performance reports</p>
    </div>
    <div class="page-header-right">
      <div class="flex gap-8">
        <input type="date" id="stats-from" class="form-control" style="width:150px;">
        <span style="align-self:center;color:var(--text-muted);">to</span>
        <input type="date" id="stats-to"   class="form-control" style="width:150px;">
        <button class="btn btn-primary btn-sm" onclick="stats_load()">Generate</button>
      </div>
    </div>
  </div>

  <!-- Summary KPIs -->
  <div class="grid grid-4 mb-24">
    <div class="stat-card"><div class="stat-icon gold">💰</div><div class="stat-body"><div class="stat-label">Income</div><div class="stat-value gold" id="st-income">—</div></div></div>
    <div class="stat-card"><div class="stat-icon red">💸</div><div class="stat-body"><div class="stat-label">Expenses</div><div class="stat-value text-danger" id="st-expenses">—</div></div></div>
    <div class="stat-card"><div class="stat-icon green">📈</div><div class="stat-body"><div class="stat-label">Profit</div><div class="stat-value" id="st-profit">—</div></div></div>
    <div class="stat-card"><div class="stat-icon blue">🛒</div><div class="stat-body"><div class="stat-label">Orders / Clients</div><div class="stat-value" id="st-orders">—</div></div></div>
  </div>

  <!-- Trend Chart -->
  <div class="card mb-24">
    <div class="card-header"><div class="card-title">📊 Monthly Income vs Expenses (12 months)</div></div>
    <div class="chart-container" style="height:240px;"><canvas id="chart-trend"></canvas></div>
  </div>

  <!-- Products & Tables -->
  <div class="grid grid-2 mb-24">
    <div class="card">
      <div class="card-header"><div class="card-title">🏆 Top Selling Products</div></div>
      <div id="stats-top-products"></div>
    </div>
    <div class="card">
      <div class="card-header"><div class="card-title">📉 Least Sold Products</div></div>
      <div id="stats-bottom-products"></div>
    </div>
  </div>

  <div class="grid grid-2 mb-24">
    <div class="card">
      <div class="card-header"><div class="card-title">🪑 Most Profitable Tables</div></div>
      <div id="stats-tables"></div>
    </div>
    <div class="card">
      <div class="card-header"><div class="card-title">💸 Expenses by Category</div></div>
      <div class="chart-container" style="height:200px;"><canvas id="chart-expenses-cat"></canvas></div>
    </div>
  </div>

  <!-- Staff Attendance -->
  <div class="card mb-24">
    <div class="card-header"><div class="card-title">👥 Staff Attendance (This Month)</div></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Name</th><th>Position</th><th>Days Present</th><th>Days Absent</th><th>Daily Salary</th><th>Earned</th></tr></thead>
        <tbody id="stats-staff-tbody"></tbody>
      </table>
    </div>
  </div>
</div>
