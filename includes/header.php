<?php
require_once __DIR__ . '/../config/database.php';
// Determine active page for sidebar highlight
$page = $_GET['page'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="Café Manager — Complete Coffee Shop Management System" />
  <title>Café Manager</title>

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

  <!-- Styles -->
  <link rel="stylesheet" href="assets/css/main.css" />
</head>
<body>

<div id="app">

<!-- ══════════════════════════════════════
     SIDEBAR
══════════════════════════════════════ -->
<aside id="sidebar">

  <!-- Logo -->
  <div class="sidebar-logo">
    <div class="logo-icon">☕</div>
    <div class="logo-text">
      <h1>Café Manager</h1>
      <span>Management System</span>
    </div>
  </div>

  <!-- Navigation -->
  <nav class="sidebar-nav">

    <div class="nav-section-label">Main</div>

    <div class="nav-item <?= $page==='dashboard'?'active':'' ?>"
         data-page="dashboard" onclick="navigateTo('dashboard')">
      <span class="nav-icon">📊</span>
      <span>Dashboard</span>
    </div>

    <div class="nav-item <?= $page==='tables'?'active':'' ?>"
         data-page="tables" onclick="navigateTo('tables')">
      <span class="nav-icon">🪑</span>
      <span>Tables</span>
    </div>

    <div class="nav-item <?= $page==='pos'?'active':'' ?>"
         data-page="pos" onclick="navigateTo('pos')">
      <span class="nav-icon">🛒</span>
      <span>POS / Orders</span>
    </div>

    <div class="nav-section-label">Inventory</div>

    <div class="nav-item <?= $page==='products'?'active':'' ?>"
         data-page="products" onclick="navigateTo('products')">
      <span class="nav-icon">🍽️</span>
      <span>Products</span>
    </div>

    <div class="nav-item <?= $page==='stock'?'active':'' ?>"
         data-page="stock" onclick="navigateTo('stock')">
      <span class="nav-icon">📦</span>
      <span>Stock</span>
      <span class="nav-badge hidden" id="low-stock-badge">0</span>
    </div>

    <div class="nav-item <?= $page==='purchases'?'active':'' ?>"
         data-page="purchases" onclick="navigateTo('purchases')">
      <span class="nav-icon">🛍️</span>
      <span>Purchases</span>
    </div>

    <div class="nav-item <?= $page==='waste'?'active':'' ?>"
         data-page="waste" onclick="navigateTo('waste')">
      <span class="nav-icon">🗑️</span>
      <span>Waste</span>
    </div>

    <div class="nav-item <?= $page==='suppliers'?'active':'' ?>"
         data-page="suppliers" onclick="navigateTo('suppliers')">
      <span class="nav-icon">🏪</span>
      <span>Suppliers</span>
    </div>

    <div class="nav-section-label">Operations</div>

    <div class="nav-item <?= $page==='events'?'active':'' ?>"
         data-page="events" onclick="navigateTo('events')">
      <span class="nav-icon">🎉</span>
      <span>Events</span>
    </div>

    <div class="nav-item <?= $page==='staff'?'active':'' ?>"
         data-page="staff" onclick="navigateTo('staff')">
      <span class="nav-icon">👥</span>
      <span>Staff</span>
    </div>

    <div class="nav-item <?= $page==='expenses'?'active':'' ?>"
         data-page="expenses" onclick="navigateTo('expenses')">
      <span class="nav-icon">💸</span>
      <span>Expenses</span>
    </div>

    <div class="nav-item <?= $page==='daily_sells'?'active':'' ?>"
         data-page="daily_sells" onclick="navigateTo('daily_sells')">
      <span class="nav-icon">🛒</span>
      <span>Daily Sells</span>
    </div>

    <div class="nav-item <?= $page==='notes'?'active':'' ?>"
         data-page="notes" onclick="navigateTo('notes')">
      <span class="nav-icon">📝</span>
      <span>Notes</span>
    </div>

    <div class="nav-item <?= $page==='weather'?'active':'' ?>"
         data-page="weather" onclick="navigateTo('weather')">
      <span class="nav-icon">🌤️</span>
      <span>Weather</span>
    </div>

    <div class="nav-section-label">Finance</div>

    <div class="nav-item <?= $page==='income'?'active':'' ?>"
         data-page="income" onclick="navigateTo('income')">
      <span class="nav-icon">💰</span>
      <span>Income</span>
    </div>
    <div class="nav-item <?= $page==='history'?'active':'' ?>"
         data-page="history" onclick="navigateTo('history')">
      <span class="nav-icon">📅</span>
      <span>History</span>
    </div>
    <div class="nav-item <?= $page==='statistics'?'active':'' ?>"
         data-page="statistics" onclick="navigateTo('statistics')">
      <span class="nav-icon">📈</span>
      <span>Statistics</span>
    </div>

    <div class="nav-section-label">System</div>

    <div class="nav-item <?= $page==='session'?'active':'' ?>"
         data-page="session" onclick="navigateTo('session')">
      <span class="nav-icon">🔐</span>
      <span>Daily Session</span>
    </div>

    <div class="nav-item <?= $page==='backup'?'active':'' ?>"
         data-page="backup" onclick="navigateTo('backup')">
      <span class="nav-icon">💾</span>
      <span>Backups</span>
    </div>

    <div class="nav-item <?= $page==='timeline'?'active':'' ?>"
         data-page="timeline" onclick="navigateTo('timeline')">
      <span class="nav-icon">⏱️</span>
      <span>Timeline</span>
    </div>

  </nav>

  <!-- Session Status -->
  <div style="padding: 8px 8px 16px;">
    <div class="sidebar-session" id="sidebar-session-status">
      <div class="session-info">
        <span class="session-dot" id="session-dot"></span>
        <div>
          <strong id="session-status-text">Loading...</strong><br>
          <span id="session-date-text" style="font-size:10px;"></span>
        </div>
      </div>
    </div>
  </div>

</aside>

<!-- ══════════════════════════════════════
     PAGE WRAPPER
══════════════════════════════════════ -->
<div id="page-wrapper">

  <!-- Topbar -->
  <header id="topbar">
    <div class="topbar-left">
          <!-- Reset Data Button -->
          <button class="btn btn-sm" onclick="app_resetSystem()" style="background:var(--danger);color:#fff;border:none;margin-right:15px;display:flex;align-items:center;gap:6px;">
            <span style="font-size:16px;">⚠️</span> Reset Data
          </button>
          
          <button class="btn btn-icon" id="sidebar-toggle" onclick="toggleSidebar()">☰</button>
      <div>
        <div class="topbar-title" id="topbar-title">Dashboard</div>
        <div class="topbar-breadcrumb" id="topbar-breadcrumb">Café Manager</div>
      </div>
    </div>
    <div class="topbar-right">
      <div class="topbar-clock" id="topbar-clock">00:00:00</div>
      <div style="position:relative;margin-right:8px;cursor:pointer;" onclick="navigateTo('dashboard')" title="Smart Alerts">
        <span style="font-size:22px;">🔔</span>
        <span id="topbar-alert-badge" class="nav-badge" style="display:none;position:absolute;top:-4px;right:-8px;background:var(--danger);color:#fff;font-size:10px;font-weight:700;padding:2px 6px;border-radius:10px;border:2px solid var(--surface);">0</span>
      </div>
      <button class="btn btn-primary btn-sm" onclick="navigateTo('pos')" title="Quick Order">
        🛒 New Order
      </button>
    </div>
  </header>

  <!-- Main Content Area -->
  <main id="main-content">
    <div class="loading-overlay"><div class="spinner"></div></div>
  </main>

</div><!-- /page-wrapper -->

</div><!-- /app -->

<!-- Toast Container -->
<div id="toast-container"></div>

<!-- Global Scripts -->
<script src="assets/js/api.js"></script>
<script src="assets/js/app.js"></script>

</body>
</html>
