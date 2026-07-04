<!-- ══════════════════════════════════════
     PAGE: Income
══════════════════════════════════════ -->
<div id="income-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Income</h2>
      <p>Complete sales history and revenue tracking</p>
    </div>
    <div class="page-header-right">
      <div class="flex gap-8">
        <button class="btn btn-secondary btn-sm" data-period="today"  onclick="income_setPeriod('today')">Today</button>
        <button class="btn btn-secondary btn-sm" data-period="week"   onclick="income_setPeriod('week')">Week</button>
        <button class="btn btn-secondary btn-sm" data-period="month"  onclick="income_setPeriod('month')">Month</button>
        <button class="btn btn-secondary btn-sm" data-period="year"   onclick="income_setPeriod('year')">Year</button>
      </div>
      <div class="flex gap-8">
        <input type="date" id="income-from" class="form-control" style="width:150px;">
        <span style="align-self:center;color:var(--text-muted);">to</span>
        <input type="date" id="income-to"   class="form-control" style="width:150px;">
        <button class="btn btn-primary btn-sm" onclick="income_load()">Apply</button>
      </div>
    </div>
  </div>

  <!-- KPIs -->
  <div class="grid grid-4 mb-24">
    <div class="stat-card"><div class="stat-icon gold">💰</div><div class="stat-body"><div class="stat-label">Total Income</div><div class="stat-value gold" id="inc-total">—</div></div></div>
    <div class="stat-card"><div class="stat-icon blue">🛒</div><div class="stat-body"><div class="stat-label">Orders</div><div class="stat-value" id="inc-orders">—</div></div></div>
    <div class="stat-card"><div class="stat-icon green">📊</div><div class="stat-body"><div class="stat-label">Avg Order Value</div><div class="stat-value" id="inc-avg">—</div></div></div>
    <div class="stat-card"><div class="stat-icon orange">🪑</div><div class="stat-body"><div class="stat-label">Top Table</div><div class="stat-value" id="inc-top-table" style="font-size:14px;margin-top:4px;">—</div></div></div>
  </div>

  <!-- Chart + Table breakdown -->
  <div class="grid grid-2 mb-24">
    <div class="card">
      <div class="card-header"><div class="card-title">Daily Income Trend</div></div>
      <div class="chart-container" style="height:200px;"><canvas id="chart-income-daily"></canvas></div>
    </div>
    <div class="card">
      <div class="card-header"><div class="card-title">🪑 Income by Table</div></div>
      <div id="income-by-table" style="max-height:220px;overflow-y:auto;"></div>
    </div>
  </div>

  <!-- Orders List -->
  <div class="card">
    <div class="card-header"><div class="card-title">Sales History</div></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>Date & Time</th><th>Table</th><th>Items</th><th>Payment</th><th>Discount</th><th>Total</th></tr>
        </thead>
        <tbody id="income-tbody"></tbody>
      </table>
    </div>
  </div>
</div>
