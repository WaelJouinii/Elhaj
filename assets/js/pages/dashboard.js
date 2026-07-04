'use strict';
/* ── Dashboard JS ── */

let _dashCharts = {};

async function init_dashboard() {
  await dash_refresh();
}

async function dash_refresh() {
  try {
    const { data } = await api.get('api/dashboard.php');
    _renderKPIs(data);
    _renderCharts(data);
    _renderTopProducts(data.top_products);
    _renderLowStock(data.low_stock);
    _renderToday(data.today_events, data.staff_today);
    // Session label
    const sl = document.getElementById('dash-session-label');
    if (sl) sl.textContent = new Date().toLocaleDateString('en-GB', { weekday:'long', year:'numeric', month:'long', day:'numeric' });

    // Fetch and render Smart Alerts
    await _renderAlerts();
  } catch (e) { showToast(e.message, 'error'); }
}

async function _renderAlerts() {
  try {
    const { data } = await api.get('api/alerts.php');
    const alerts = data.alerts || [];
    
    // Update Topbar Bell Icon
    const bellBadge = document.getElementById('topbar-alert-badge');
    if (bellBadge) {
      if (alerts.length > 0) {
        bellBadge.textContent = alerts.length;
        bellBadge.style.display = 'block';
      } else {
        bellBadge.style.display = 'none';
      }
    }

    const container = document.getElementById('dash-alerts-container');
    if (!container) return;
    
    if (!alerts.length) {
      container.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:30px;color:var(--text-muted);">
        <div style="font-size:32px;margin-bottom:10px;">✅</div>
        <div>All clear! No pending alerts.</div>
      </div>`;
      return;
    }
    
    container.innerHTML = alerts.map(a => `
      <div class="card" style="padding:16px;display:flex;gap:16px;cursor:pointer;border-left:3px solid var(--${a.type});" onclick="navigate('${a.action}')">
        <div style="font-size:24px;line-height:1;">${a.icon}</div>
        <div>
          <div style="font-weight:700;font-size:14px;color:var(--text);margin-bottom:4px;">${escHtml(a.title)}</div>
          <div style="font-size:12px;color:var(--text-muted);">${escHtml(a.message)}</div>
        </div>
      </div>
    `).join('');
  } catch (e) { console.error('Alerts error', e); }
}

function _renderKPIs(d) {
  const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
  set('kpi-today-income',    fmtCurrency(d.today_income));
  set('kpi-today-profit',    fmtCurrency(d.today_profit));
  set('kpi-today-expenses',  fmtCurrency(d.today_expenses));
  set('kpi-open-orders',     d.open_orders);
  set('kpi-week-income',     fmtCurrency(d.week_income));
  set('kpi-month-income',    fmtCurrency(d.month_income));
  const t = d.tables;
  set('kpi-tables',   `${t.occupied}/${t.total}`);
  set('kpi-clients',  d.clients_today);
  // Color profit
  const profEl = document.getElementById('kpi-today-profit');
  if (profEl) profEl.style.color = d.today_profit >= 0 ? 'var(--success)' : 'var(--danger)';
}

function _renderCharts(d) {
  const gold = '#c9a84c', goldFade = 'rgba(201,168,76,0.15)';
  const chartOpts = {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      x: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#8a7a6e', font: { size: 11 } } },
      y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#8a7a6e', font: { size: 11 }, callback: v => v + ' TND' } },
    },
  };

  // Daily
  const daily = document.getElementById('chart-daily');
  if (daily) {
    if (_dashCharts.daily) _dashCharts.daily.destroy();
    _dashCharts.daily = new Chart(daily.getContext('2d'), {
      type: 'bar',
      data: {
        labels: d.daily_sales.map(r => new Date(r.day).toLocaleDateString('en-GB', { weekday:'short', day:'numeric' })),
        datasets: [{ data: d.daily_sales.map(r => parseFloat(r.total)), backgroundColor: gold, borderRadius: 6 }],
      },
      options: chartOpts,
    });
  }

  // Monthly
  const monthly = document.getElementById('chart-monthly');
  if (monthly) {
    if (_dashCharts.monthly) _dashCharts.monthly.destroy();
    _dashCharts.monthly = new Chart(monthly.getContext('2d'), {
      type: 'line',
      data: {
        labels: d.monthly_sales.map(r => r.month),
        datasets: [{ data: d.monthly_sales.map(r => parseFloat(r.total)), borderColor: gold, backgroundColor: goldFade, tension: 0.4, fill: true, pointBackgroundColor: gold, pointRadius: 4 }],
      },
      options: chartOpts,
    });
  }
}

function _renderTopProducts(products) {
  const el = document.getElementById('dash-top-products');
  if (!el) return;
  if (!products.length) { el.innerHTML = '<div class="empty-state"><p>No sales data yet</p></div>'; return; }
  const max = Math.max(...products.map(p => parseFloat(p.qty_sold)));
  el.innerHTML = products.map((p, i) => `
    <div style="margin-bottom:10px;">
      <div class="flex-between mb-4" style="font-size:13px;">
        <span><strong style="color:var(--accent);">#${i+1}</strong> ${escHtml(p.name)}</span>
        <span style="color:var(--text-muted);">${parseFloat(p.qty_sold)} sold</span>
      </div>
      <div class="progress-bar"><div class="progress-fill" style="width:${(parseFloat(p.qty_sold)/max*100).toFixed(1)}%"></div></div>
    </div>`).join('');
}

function _renderLowStock(items) {
  const el = document.getElementById('dash-low-stock');
  if (!el) return;
  if (!items.length) {
    el.innerHTML = '<div class="empty-state"><div class="empty-icon" style="font-size:32px;">✅</div><p>All stock levels OK</p></div>';
    return;
  }
  el.innerHTML = items.map(i => `
    <div class="flex-between" style="padding:8px 0;border-bottom:1px solid var(--border);">
      <div style="font-size:13px;">${i.icon || '📦'} ${escHtml(i.name)}</div>
      <div style="font-size:12px;">
        <span style="color:var(--danger);font-weight:700;">${parseFloat(i.fridge_qty)+parseFloat(i.garage_qty)} left</span>
        <span style="color:var(--text-muted);"> / min ${i.min_qty_alert}</span>
      </div>
    </div>`).join('');
}

function _renderToday(events, staff) {
  const el = document.getElementById('dash-today');
  if (!el) return;
  let html = '';
  if (events.length) {
    html += `<div style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:8px;">Events</div>`;
    html += events.map(e => `
      <div style="padding:8px;background:var(--surface);border-radius:var(--radius-sm);margin-bottom:6px;">
        <div style="font-size:13px;font-weight:600;">${escHtml(e.name)}</div>
        <div style="font-size:11px;color:var(--text-muted);">${e.event_time || ''} · ${e.participants} pax</div>
      </div>`).join('');
  }
  if (staff.length) {
    html += `<div style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;margin:12px 0 8px;">Staff Present</div>`;
    html += staff.map(s => `
      <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);">
        <span style="font-size:13px;">👤 ${escHtml(s.name)}</span>
        <span class="badge badge-success" style="font-size:10px;">${escHtml(s.position||'Staff')}</span>
      </div>`).join('');
  }
  if (!html) html = '<div class="empty-state"><p>No events or staff today</p></div>';
  el.innerHTML = html;
}
