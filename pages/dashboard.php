<!-- ══════════════════════════════════════
     PAGE: Dashboard
══════════════════════════════════════ -->
<div id="dashboard-page">

  <!-- Stat Cards -->
  <div class="page-header">
    <div class="page-header-left">
      <h2>Dashboard</h2>
      <p id="dash-session-label">Loading session status...</p>
    </div>
    <div class="page-header-right">
      <button class="btn btn-secondary btn-sm" onclick="dash_refresh()">🔄 Refresh</button>
      <button class="btn btn-primary" onclick="navigateTo('pos')">🛒 New Order</button>
    </div>
  </div>

  <!-- KPI Row -->
  <div class="grid grid-4 mb-24" id="dash-kpis">
    <div class="stat-card"><div class="stat-icon gold">💰</div><div class="stat-body"><div class="stat-label">Today's Income</div><div class="stat-value gold" id="kpi-today-income">—</div></div></div>
    <div class="stat-card"><div class="stat-icon green">📈</div><div class="stat-body"><div class="stat-label">Today's Profit</div><div class="stat-value" id="kpi-today-profit">—</div></div></div>
    <div class="stat-card"><div class="stat-icon red">💸</div><div class="stat-body"><div class="stat-label">Today's Expenses</div><div class="stat-value" id="kpi-today-expenses">—</div></div></div>
    <div class="stat-card"><div class="stat-icon blue">🛒</div><div class="stat-body"><div class="stat-label">Open Orders</div><div class="stat-value" id="kpi-open-orders">—</div></div></div>
  </div>

  <div class="grid grid-4 mb-24">
    <div class="stat-card"><div class="stat-icon gold">📅</div><div class="stat-body"><div class="stat-label">Weekly Income</div><div class="stat-value" id="kpi-week-income">—</div></div></div>
    <div class="stat-card"><div class="stat-icon gold">🗓️</div><div class="stat-body"><div class="stat-label">Monthly Income</div><div class="stat-value" id="kpi-month-income">—</div></div></div>
    <div class="stat-card"><div class="stat-icon green">🪑</div><div class="stat-body"><div class="stat-label">Tables Occupied</div><div class="stat-value" id="kpi-tables">—</div></div></div>
    <div class="stat-card"><div class="stat-icon blue">👥</div><div class="stat-body"><div class="stat-label">Clients Served</div><div class="stat-value" id="kpi-clients">—</div></div></div>
  </div>

  <!-- Smart Alerts row -->
  <div class="card mt-24">
    <div class="card-header">
      <div class="card-title">🔔 Smart Alerts</div>
    </div>
    <div id="dash-alerts-container" class="grid grid-3">
      <!-- Alerts injected here via JS -->
    </div>
  </div>

  <!-- Charts Row -->
  <div class="grid grid-2 mb-24">
    <div class="card">
      <div class="card-header">
        <div><div class="card-title">Daily Sales — Last 7 Days</div></div>
      </div>
      <div class="chart-container" style="height:220px">
        <canvas id="chart-daily"></canvas>
      </div>
    </div>
    <div class="card">
      <div class="card-header">
        <div><div class="card-title">Monthly Sales — Last 6 Months</div></div>
      </div>
      <div class="chart-container" style="height:220px">
        <canvas id="chart-monthly"></canvas>
      </div>
    </div>
  </div>

  <!-- Bottom Row -->
  <div class="grid grid-3">

    <!-- Top Products -->
    <div class="card">
      <div class="card-header"><div class="card-title">🏆 Top Products</div></div>
      <div id="dash-top-products"><div class="loading-overlay"><div class="spinner"></div></div></div>
    </div>

    <!-- Low Stock -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">⚠️ Low Stock Alerts</div>
        <button class="btn btn-ghost btn-sm" onclick="navigateTo('stock')">View All →</button>
      </div>
      <div id="dash-low-stock"><div class="loading-overlay"><div class="spinner"></div></div></div>
    </div>

    <!-- Today Events & Staff -->
    <div class="card">
      <div class="card-header"><div class="card-title">📅 Today</div></div>
      <div id="dash-today"><div class="loading-overlay"><div class="spinner"></div></div></div>
    </div>

  </div>
</div>
