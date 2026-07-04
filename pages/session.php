<!-- ══════════════════════════════════════
     PAGE: Daily Session
══════════════════════════════════════ -->
<div id="session-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Daily Session</h2>
      <p id="session-today-date">—</p>
    </div>
  </div>

  <div style="max-width:700px;margin:0 auto;">

    <!-- Status Card -->
    <div class="card mb-24" id="session-status-card">
      <div style="text-align:center;padding:20px 0;">
        <div style="font-size:64px;margin-bottom:16px;" id="session-status-icon">⏳</div>
        <div style="font-size:22px;font-weight:800;" id="session-status-msg">Checking session...</div>
        <div style="color:var(--text-muted);margin-top:8px;font-size:14px;" id="session-meta"></div>
      </div>
    </div>

    <!-- Open Session -->
    <div class="card mb-24" id="session-open-panel">
      <div class="card-header"><div class="card-title">🌅 Open Today's Session</div></div>
      <div class="form-group">
        <label class="form-label">Starting Cash in Drawer (TND)</label>
        <input type="number" id="opening-cash" class="form-control" value="0" min="0" step="10" style="font-size:20px;padding:14px;">
      </div>
      <button class="btn btn-success btn-xl w-full" onclick="session_open()">🔓 Open Session</button>
    </div>

    <!-- Close Session -->
    <div class="card mb-24 hidden" id="session-close-panel">
      <div class="card-header"><div class="card-title">🌙 Close Today's Session</div></div>
      <!-- Live stats -->
      <div class="grid grid-3 mb-16">
        <div style="text-align:center;padding:16px;background:var(--surface);border-radius:var(--radius-sm);">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Today's Income</div>
          <div style="font-size:22px;font-weight:800;color:var(--accent);" id="ses-income">—</div>
        </div>
        <div style="text-align:center;padding:16px;background:var(--surface);border-radius:var(--radius-sm);">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Today's Expenses</div>
          <div style="font-size:22px;font-weight:800;color:var(--danger);" id="ses-expenses">—</div>
        </div>
        <div style="text-align:center;padding:16px;background:var(--surface);border-radius:var(--radius-sm);">
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Net Profit</div>
          <div style="font-size:22px;font-weight:800;color:var(--success);" id="ses-profit">—</div>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Actual Cash in Drawer (TND)</label>
        <input type="number" id="closing-cash" class="form-control" value="0" min="0" step="10" style="font-size:18px;padding:12px;">
      </div>
      <div class="form-group">
        <label class="form-label">Notes</label>
        <textarea id="closing-notes" class="form-control" rows="3" placeholder="End-of-day observations..."></textarea>
      </div>
      <button class="btn btn-danger btn-xl w-full" onclick="session_close()">🔒 Close Session</button>
    </div>

    <!-- End of Day Report (shown after close) -->
    <div class="card hidden" id="session-report-panel">
      <div class="card-header"><div class="card-title">📊 End-of-Day Report</div></div>
      <div id="session-report-body"></div>
    </div>

  </div>
</div>
