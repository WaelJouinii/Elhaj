<!-- ══════════════════════════════════════
     PAGE: Weather Tracking
══════════════════════════════════════ -->
<div id="weather-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Weather Tracking</h2>
      <p>Log daily weather and analyze its impact on sales</p>
    </div>
    <div class="page-header-right">
      <input type="date" id="wx-from" class="form-control" style="width:150px;" onchange="wx_loadHistory()">
      <span style="align-self:center;color:var(--text-muted);">to</span>
      <input type="date" id="wx-to" class="form-control" style="width:150px;" onchange="wx_loadHistory()">
    </div>
  </div>

  <!-- Today's Weather Card -->
  <div class="grid grid-2 mb-24">
    <div class="card">
      <div class="card-header"><div class="card-title">☁️ Today's Weather</div></div>
      <div style="margin-bottom:16px;">
        <div class="form-label" style="margin-bottom:10px;">Select condition(s)</div>
        <div id="wx-chips" style="display:flex;flex-wrap:wrap;gap:8px;">
          <button class="btn btn-secondary btn-sm wx-chip" data-cond="☀️ Sunny"   onclick="wx_toggleChip(this)">☀️ Sunny</button>
          <button class="btn btn-secondary btn-sm wx-chip" data-cond="⛅ Cloudy"  onclick="wx_toggleChip(this)">⛅ Cloudy</button>
          <button class="btn btn-secondary btn-sm wx-chip" data-cond="🌧️ Rainy"   onclick="wx_toggleChip(this)">🌧️ Rainy</button>
          <button class="btn btn-secondary btn-sm wx-chip" data-cond="💨 Windy"   onclick="wx_toggleChip(this)">💨 Windy</button>
          <button class="btn btn-secondary btn-sm wx-chip" data-cond="🌡️ Hot"     onclick="wx_toggleChip(this)">🌡️ Hot</button>
          <button class="btn btn-secondary btn-sm wx-chip" data-cond="❄️ Cold"    onclick="wx_toggleChip(this)">❄️ Cold</button>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Additional Notes</label>
        <input type="text" id="wx-notes" class="form-control" placeholder="e.g. Sandstorm, heavy fog...">
      </div>
      <button class="btn btn-primary w-full" onclick="wx_saveToday()">💾 Save Today's Weather</button>
      <div id="wx-today-status" style="margin-top:12px;font-size:13px;color:var(--text-muted);text-align:center;"></div>
    </div>

    <div class="card">
      <div class="card-header"><div class="card-title">📊 Weather vs. Sales</div></div>
      <div id="wx-stats-body" style="font-size:13px;color:var(--text-muted);padding:20px 0;text-align:center;">
        Loading history data...
      </div>
    </div>
  </div>

  <!-- History Table -->
  <div class="card">
    <div class="card-header"><div class="card-title">📅 Weather History</div></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>Date</th><th>Conditions</th><th>Notes</th><th>Day Income</th><th>Orders</th><th>Actions</th></tr>
        </thead>
        <tbody id="wx-tbody"></tbody>
      </table>
    </div>
  </div>
</div>
