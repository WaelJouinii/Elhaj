<!-- ══════════════════════════════════════
     PAGE: Backups
══════════════════════════════════════ -->
<div id="backup-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Database Backups</h2>
      <p>Secure your shop data by creating manual database backups</p>
    </div>
    <div class="page-header-right">
      <button class="btn btn-primary btn-lg" id="btn-create-backup" onclick="backup_create()">
        <span style="font-size:20px;">💾</span> Create New Backup
      </button>
    </div>
  </div>

  <div class="grid grid-3 mb-24">
    <div class="stat-card" style="grid-column: span 2;">
      <div class="stat-icon green">🛡️</div>
      <div class="stat-body">
        <div class="stat-label">System Status</div>
        <div class="stat-value" style="font-size:18px;">Your data is protected</div>
        <div class="stat-change text-muted" id="backup-last-time">Checking last backup...</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon blue">📁</div>
      <div class="stat-body">
        <div class="stat-label">Total Backups</div>
        <div class="stat-value" id="backup-count">—</div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title">Backup History</div>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Date & Time</th>
            <th>Filename</th>
            <th>Type</th>
            <th>Status</th>
            <th>Size</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="backup-tbody"></tbody>
      </table>
    </div>
  </div>
</div>
