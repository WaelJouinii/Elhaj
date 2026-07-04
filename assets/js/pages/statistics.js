'use strict';
/* ── Statistics JS ── */

let _statCharts = {};

async function init_statistics() {
  const d = new Date();
  document.getElementById('stats-from').value = `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-01`;
  document.getElementById('stats-to').value = today();
  await stats_load();
}

async function stats_load() {
  const from = document.getElementById('stats-from').value;
  const to   = document.getElementById('stats-to').value;
  try {
    const { data } = await api.get(`api/statistics.php?from=${from}&to=${to}`);
    
    // KPIs
    document.getElementById('st-income').textContent = fmtCurrency(data.income);
    document.getElementById('st-expenses').textContent = fmtCurrency(data.expenses);
    document.getElementById('st-profit').textContent = fmtCurrency(data.profit);
    document.getElementById('st-orders').textContent = `${data.orders} ord / ${data.clients} pax`;
    
    // Color profit
    const profEl = document.getElementById('st-profit');
    if (profEl) profEl.style.color = data.profit >= 0 ? 'var(--success)' : 'var(--danger)';

    _renderStatsLists(data);
    _drawTrendChart(data.monthly_trend);
    _drawExpenseCatChart(data.exp_by_category);
  } catch (e) { showToast(e.message, 'error'); }
}

function _renderStatsLists(d) {
  // Top Products
  const topP = document.getElementById('stats-top-products');
  if (topP) {
    if (!d.top_products.length) topP.innerHTML = '<div class="empty-state" style="padding:10px;"><p>No data</p></div>';
    else {
      const max = Math.max(...d.top_products.map(x=>parseFloat(x.qty_sold)));
      topP.innerHTML = d.top_products.map((p,i) => `
        <div style="margin-bottom:12px;">
          <div class="flex-between mb-4" style="font-size:13px;">
            <span><strong style="color:var(--accent);">#${i+1}</strong> ${p.icon||'☕'} ${escHtml(p.name)}</span>
            <span style="color:var(--text-muted);">${parseFloat(p.qty_sold)} sold (${fmtCurrency(p.revenue)})</span>
          </div>
          <div class="progress-bar"><div class="progress-fill" style="width:${(parseFloat(p.qty_sold)/max*100).toFixed(1)}%"></div></div>
        </div>
      `).join('');
    }
  }

  // Bottom Products
  const botP = document.getElementById('stats-bottom-products');
  if (botP) {
    if (!d.bottom_products.length) botP.innerHTML = '<div class="empty-state" style="padding:10px;"><p>No data</p></div>';
    else {
      botP.innerHTML = d.bottom_products.map((p,i) => `
        <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);font-size:13px;">
          <span style="color:var(--text-muted);">${i+1}. ${p.icon||'☕'} ${escHtml(p.name)}</span>
          <span style="color:var(--danger);">${parseFloat(p.qty_sold)} sold</span>
        </div>
      `).join('');
    }
  }

  // Top Tables
  const tabs = document.getElementById('stats-tables');
  if (tabs) {
    if (!d.top_tables.length) tabs.innerHTML = '<div class="empty-state" style="padding:10px;"><p>No data</p></div>';
    else {
      const maxT = Math.max(...d.top_tables.map(x=>parseFloat(x.revenue)));
      tabs.innerHTML = d.top_tables.map((t,i) => `
        <div style="margin-bottom:12px;">
          <div class="flex-between mb-4" style="font-size:13px;">
            <span>🪑 ${escHtml(t.name||'Takeaway')}</span>
            <span style="color:var(--success);font-weight:700;">${fmtCurrency(t.revenue)} <span style="font-size:11px;color:var(--text-muted);font-weight:400;">(${t.orders} ord)</span></span>
          </div>
          <div class="progress-bar"><div class="progress-fill success" style="width:${(parseFloat(t.revenue)/maxT*100).toFixed(1)}%"></div></div>
        </div>
      `).join('');
    }
  }

  // Staff Table
  const tbody = document.getElementById('stats-staff-tbody');
  if (tbody) {
    if (!d.staff_attendance.length) tbody.innerHTML = '<tr><td colspan="6" class="text-center">No staff records</td></tr>';
    else {
      tbody.innerHTML = d.staff_attendance.map(s => `
        <tr>
          <td style="font-weight:600;">👤 ${escHtml(s.name)}</td>
          <td><span class="badge badge-muted">${escHtml(s.position||'Staff')}</span></td>
          <td style="color:var(--success);font-weight:700;">${s.days_present}</td>
          <td style="color:var(--danger);">${s.days_absent}</td>
          <td style="color:var(--text-muted);">${fmtCurrency(s.daily_salary)}</td>
          <td style="font-weight:800;color:var(--accent);">${fmtCurrency(parseFloat(s.daily_salary) * parseInt(s.days_present))}</td>
        </tr>
      `).join('');
    }
  }
}

function _drawTrendChart(trend) {
  const canvas = document.getElementById('chart-trend');
  if (!canvas) return;
  if (_statCharts.trend) _statCharts.trend.destroy();
  
  _statCharts.trend = new Chart(canvas.getContext('2d'), {
    type: 'bar',
    data: {
      labels: trend.map(t => {
        const [y,m] = t.month.split('-');
        return new Date(y, parseInt(m)-1).toLocaleDateString('en-GB', { month:'short', year:'2-digit' });
      }),
      datasets: [
        { label: 'Income',   data: trend.map(t => parseFloat(t.income)), backgroundColor: '#c9a84c', borderRadius: 4 },
        { label: 'Expenses', data: trend.map(t => parseFloat(t.expenses)), backgroundColor: '#e05252', borderRadius: 4 }
      ]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { labels: { color: '#8a7a6e' } } },
      scales: {
        x: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#8a7a6e' } },
        y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#8a7a6e', callback: v => v + ' TND' } }
      }
    }
  });
}

function _drawExpenseCatChart(cats) {
  const canvas = document.getElementById('chart-expenses-cat');
  if (!canvas) return;
  if (_statCharts.exp) _statCharts.exp.destroy();
  
  if (!cats.length) {
    // empty chart
    _statCharts.exp = new Chart(canvas.getContext('2d'), { type:'doughnut', data:{labels:[],datasets:[]} });
    return;
  }
  
  const colors = ['#e05252', '#f0a500', '#5ba3d9', '#4caf7c', '#9370db', '#e8c97a', '#8a7a6e', '#3a2e26'];
  _statCharts.exp = new Chart(canvas.getContext('2d'), {
    type: 'doughnut',
    data: {
      labels: cats.map(c => c.name),
      datasets: [{
        data: cats.map(c => parseFloat(c.total)),
        backgroundColor: colors,
        borderWidth: 0
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { position: 'right', labels: { color: '#8a7a6e', boxWidth: 12, padding: 10 } } },
      cutout: '70%'
    }
  });
}
