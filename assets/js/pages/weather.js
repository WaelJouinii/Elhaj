'use strict';
/* ── Weather JS ── */

let _wxSelectedConditions = [];

async function init_weather() {
  const d = new Date();
  document.getElementById('wx-from').value = `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-01`;
  document.getElementById('wx-to').value   = today();
  
  await wx_loadToday();
  await wx_loadHistory();
}

function wx_toggleChip(btn) {
  const cond = btn.getAttribute('data-cond');
  if (_wxSelectedConditions.includes(cond)) {
    _wxSelectedConditions = _wxSelectedConditions.filter(c => c !== cond);
    btn.classList.remove('btn-primary');
    btn.classList.add('btn-secondary');
  } else {
    _wxSelectedConditions.push(cond);
    btn.classList.remove('btn-secondary');
    btn.classList.add('btn-primary');
  }
}

async function wx_loadToday() {
  try {
    const { data } = await api.get('api/weather.php?action=today');
    const todayRec = data.today;
    
    // reset chips
    _wxSelectedConditions = [];
    document.querySelectorAll('.wx-chip').forEach(btn => {
      btn.classList.remove('btn-primary');
      btn.classList.add('btn-secondary');
    });
    document.getElementById('wx-notes').value = '';
    
    if (todayRec) {
      document.getElementById('wx-today-status').innerHTML = `✅ Weather logged for today at ${todayRec.created_at.substring(11,16)}`;
      const conds = todayRec.conditions.split(',').map(c => c.trim());
      document.querySelectorAll('.wx-chip').forEach(btn => {
        if (conds.includes(btn.getAttribute('data-cond'))) {
          wx_toggleChip(btn);
        }
      });
      document.getElementById('wx-notes').value = todayRec.notes || '';
    } else {
      document.getElementById('wx-today-status').innerHTML = '⚠️ Weather not logged yet today';
    }
  } catch(e) {}
}

async function wx_saveToday() {
  if (!_wxSelectedConditions.length) {
    showToast('Please select at least one weather condition', 'warning');
    return;
  }
  const payload = {
    conditions: _wxSelectedConditions.join(', '),
    notes: document.getElementById('wx-notes').value,
    weather_date: today()
  };
  try {
    await api.post('api/weather.php', payload);
    showToast('Today\'s weather saved', 'success');
    wx_loadToday();
    wx_loadHistory();
  } catch (e) { showToast(e.message, 'error'); }
}

async function wx_loadHistory() {
  const from = document.getElementById('wx-from').value;
  const to   = document.getElementById('wx-to').value;
  try {
    const { data } = await api.get(`api/weather.php?action=history&from=${from}&to=${to}`);
    const rows = data.history || [];
    
    // Render Stats Card
    const statsBody = document.getElementById('wx-stats-body');
    if (rows.length) {
      let condStats = {};
      rows.forEach(r => {
        const conds = r.conditions.split(',').map(c => c.trim());
        conds.forEach(c => {
          if (!condStats[c]) condStats[c] = { count: 0, income: 0 };
          condStats[c].count++;
          condStats[c].income += parseFloat(r.day_income || 0);
        });
      });
      let html = '<div style="display:flex;flex-direction:column;gap:12px;">';
      for (const [c, stats] of Object.entries(condStats)) {
        const avg = stats.income / stats.count;
        html += `<div style="display:flex;justify-content:space-between;align-items:center;padding:8px 12px;background:var(--surface);border-radius:var(--radius-sm);border:1px solid var(--border);">
          <div style="font-weight:600;color:var(--text);">${escHtml(c)} <span style="font-size:11px;color:var(--text-muted);font-weight:400;">(${stats.count} days)</span></div>
          <div style="font-weight:700;color:var(--accent);">${fmtCurrency(avg)} <span style="font-size:10px;color:var(--text-muted);font-weight:400;">avg/day</span></div>
        </div>`;
      }
      html += '</div>';
      statsBody.innerHTML = html;
    } else {
      statsBody.innerHTML = 'No data for this period';
    }

    // Render Table
    const tbody = document.getElementById('wx-tbody');
    if (!tbody) return;
    if (!rows.length) {
      tbody.innerHTML = `<tr><td colspan="6"><div class="empty-state" style="padding:40px 0;">
        <div class="empty-icon">🌤️</div><h3>No weather data</h3></div></td></tr>`;
      return;
    }
    tbody.innerHTML = rows.map(r => `
      <tr>
        <td style="font-weight:600;">${fmtDate(r.weather_date)}</td>
        <td>
          <div style="display:flex;gap:4px;flex-wrap:wrap;">
            ${r.conditions.split(',').map(c => `<span class="badge badge-info">${escHtml(c.trim())}</span>`).join('')}
          </div>
        </td>
        <td style="font-size:13px;color:var(--text-muted);">${escHtml(r.notes||'—')}</td>
        <td style="font-weight:700;color:var(--accent);">${fmtCurrency(r.day_income)}</td>
        <td><span class="badge badge-muted">${r.orders_count}</span></td>
        <td>
          <button class="btn btn-ghost btn-sm text-danger" onclick="wx_delete(${r.id})">🗑️</button>
        </td>
      </tr>
    `).join('');
  } catch (e) { showToast(e.message, 'error'); }
}

async function wx_delete(id) {
  if (!confirmDialog('Delete this weather record?')) return;
  try {
    await api.delete(`api/weather.php?id=${id}`);
    showToast('Record deleted', 'success');
    wx_loadToday();
    wx_loadHistory();
  } catch (e) { showToast(e.message, 'error'); }
}
