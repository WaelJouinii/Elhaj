<!-- ══════════════════════════════════════
     PAGE: Timeline
══════════════════════════════════════ -->
<div id="timeline-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Activity Timeline</h2>
      <p>Chronological history of all shop activity</p>
    </div>
    <div class="page-header-right">
      <div class="search-bar" style="width:200px;">
        <span class="search-icon">🔍</span>
        <input type="text" id="time-search" placeholder="Search events..." oninput="time_load()">
      </div>
      <input type="date" id="time-from" class="form-control" style="width:140px;" onchange="time_load()">
      <span style="color:var(--text-muted);">to</span>
      <input type="date" id="time-to" class="form-control" style="width:140px;" onchange="time_load()">
      <select id="time-cat" class="form-control" style="width:140px;" onchange="time_load()">
        <option value="">All Categories</option>
      </select>
    </div>
  </div>

  <div class="card" style="max-width:800px;margin:0 auto;">
    <div id="timeline-container" style="padding:20px;position:relative;">
      <!-- CSS vertical line -->
      <div style="position:absolute;left:34px;top:20px;bottom:20px;width:2px;background:var(--border);"></div>
      
      <div id="timeline-events"></div>
    </div>
  </div>
</div>
