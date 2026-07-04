'use strict';
/* ── Timeline JS ── */

const _timeCatIcons = {
  'order':    { icon: '🛒', color: 'blue' },
  'expense':  { icon: '💸', color: 'red' },
  'stock':    { icon: '📦', color: 'orange' },
  'purchase': { icon: '🛍️', color: 'gold' },
  'waste':    { icon: '🗑️', color: 'danger' },
  'supplier': { icon: '🏪', color: 'blue' },
  'event':    { icon: '🎉', color: 'accent' },
  'staff':    { icon: '👥', color: 'green' },
  'note':     { icon: '📝', color: 'accent' },
  'session':  { icon: '🔐', color: 'warning' },
  'system':   { icon: '⚙️', color: 'muted' },
};

async function init_timeline() {
  const d = new Date();
  const d7 = new Date(); d7.setDate(d.getDate()-7);
  document.getElementById('time-from').value = `${d7.getFullYear()}-${String(d7.getMonth()+1).padStart(2,'0')}-${String(d7.getDate()).padStart(2,'0')}`;
  document.getElementById('time-to').value   = today();
  await time_load();
}

async function time_load() {
  const from   = document.getElementById('time-from').value;
  const to     = document.getElementById('time-to').value;
  const cat    = document.getElementById('time-cat').value;
  const search = document.getElementById('time-search').value;

  try {
    const { data } = await api.get(`api/timeline.php?from=${from}&to=${to}&category=${cat}&search=${encodeURIComponent(search)}`);
    
    // Update categories filter
    const catSelect = document.getElementById('time-cat');
    const currCat = catSelect.value;
    catSelect.innerHTML = '<option value="">All Categories</option>' + 
      (data.categories||[]).map(c => `<option value="${c}">${c.charAt(0).toUpperCase() + c.slice(1)}</option>`).join('');
    catSelect.value = currCat;

    // Render events
    const container = document.getElementById('timeline-events');
    if (!container) return;
    
    const evs = data.events || [];
    if (!evs.length) {
      container.innerHTML = `<div class="empty-state" style="padding:40px 0;position:relative;z-index:2;background:var(--card);">
        <div class="empty-icon">⏱️</div><h3>No activity found</h3></div>`;
      return;
    }

    let lastDate = '';
    let html = '';

    evs.forEach(e => {
      const dt = new Date(e.created_at);
      const dateStr = dt.toLocaleDateString('en-GB', { weekday:'long', day:'numeric', month:'short' });
      const timeStr = dt.toLocaleTimeString('en-GB', { hour:'2-digit', minute:'2-digit' });
      
      if (dateStr !== lastDate) {
        html += `
          <div style="position:relative;z-index:2;margin:24px 0 16px;">
            <span class="badge badge-muted" style="background:var(--surface);border:1px solid var(--border);padding:6px 12px;font-size:12px;">${dateStr}</span>
          </div>`;
        lastDate = dateStr;
      }

      const conf = _timeCatIcons[e.category] || { icon: '📌', color: 'muted' };
      
      html += `
        <div style="display:flex;gap:16px;margin-bottom:20px;position:relative;z-index:2;">
          <div style="width:30px;height:30px;border-radius:50%;background:var(--surface);border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;z-index:2;margin-top:2px;">
            ${conf.icon}
          </div>
          <div class="card" style="flex:1;padding:12px 16px;margin:0;box-shadow:none;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:4px;">
              <div style="font-weight:700;font-size:14px;color:var(--text);">${escHtml(e.activity_type)}</div>
              <div style="font-size:11px;color:var(--text-muted);white-space:nowrap;margin-left:12px;">${timeStr}</div>
            </div>
            <div style="font-size:13px;color:var(--text-muted);line-height:1.5;">${escHtml(e.description)}</div>
          </div>
        </div>`;
    });

    container.innerHTML = html;
  } catch (e) { showToast(e.message, 'error'); }
}
