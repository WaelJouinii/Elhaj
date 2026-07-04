'use strict';
/* ── Income JS ── */

let _incomeChart = null;

async function init_income() {
  income_setPeriod('today'); // Auto-loads
}

function income_setPeriod(p) {
  // UI buttons
  document.querySelectorAll('[data-period]').forEach(btn => {
    btn.className = btn.dataset.period === p ? 'btn btn-primary btn-sm' : 'btn btn-secondary btn-sm';
  });
  const from = document.getElementById('income-from');
  const to   = document.getElementById('income-to');
  const d = new Date();
  const y = d.getFullYear(), m = String(d.getMonth()+1).padStart(2,'0'), day = String(d.getDate()).padStart(2,'0');
  
  if (p === 'today') {
    from.value = to.value = `${y}-${m}-${day}`;
  } else if (p === 'week') {
    // simplify: let backend handle exact week bounds, but we can set UI approx.
    const f = new Date(); f.setDate(d.getDate() - d.getDay() + 1);
    from.value = `${f.getFullYear()}-${String(f.getMonth()+1).padStart(2,'0')}-${String(f.getDate()).padStart(2,'0')}`;
    to.value   = `${y}-${m}-${day}`;
  } else if (p === 'month') {
    from.value = `${y}-${m}-01`;
    to.value   = `${y}-${m}-${day}`;
  } else if (p === 'year') {
    from.value = `${y}-01-01`;
    to.value   = `${y}-${m}-${day}`;
  }
  
  income_load(p);
}

async function income_load(period = 'custom') {
  const from = document.getElementById('income-from').value;
  const to   = document.getElementById('income-to').value;
  try {
    const { data } = await api.get(`api/income.php?from=${from}&to=${to}&period=${period}`);
    
    // Update KPIs
    document.getElementById('inc-total').textContent = fmtCurrency(data.income);
    document.getElementById('inc-orders').textContent = data.count;
    document.getElementById('inc-avg').textContent = fmtCurrency(data.avg_order);
    document.getElementById('inc-top-table').textContent = data.by_table[0] ? `${escHtml(data.by_table[0].name)} (${fmtCurrency(data.by_table[0].total)})` : '—';
    
    // Draw chart
    _drawIncomeChart(data.daily);
    
    // Render by table
    const tabEl = document.getElementById('income-by-table');
    if (tabEl) {
      if (!data.by_table.length) tabEl.innerHTML = '<div class="empty-state" style="padding:10px;"><p>No sales</p></div>';
      else {
        tabEl.innerHTML = data.by_table.map(t => `
          <div class="flex-between" style="padding:8px 0;border-bottom:1px solid var(--border);">
            <div style="font-size:13px;font-weight:600;">🪑 ${escHtml(t.name||'Takeaway')} <span class="text-muted">(${t.count} orders)</span></div>
            <div style="color:var(--accent);font-weight:700;">${fmtCurrency(t.total)}</div>
          </div>
        `).join('');
      }
    }
    
    // Render orders table
    const tbody = document.getElementById('income-tbody');
    if (tbody) {
      if (!data.orders.length) tbody.innerHTML = '<tr><td colspan="6" class="text-center">No orders in this period</td></tr>';
      else {
        tbody.innerHTML = data.orders.map(o => `
          <tr>
            <td style="font-size:12px;">${fmtDateTime(o.closed_at)}</td>
            <td><span class="badge badge-muted">${escHtml(o.table_name||'Takeaway')}</span></td>
            <td>${o.item_count}</td>
            <td style="text-transform:capitalize;">${o.payment_method}</td>
            <td style="color:var(--text-muted);">${o.discount > 0 ? fmtCurrency(o.discount) : '-'}</td>
            <td style="font-weight:800;color:var(--accent);">${fmtCurrency(o.total)}</td>
          </tr>
        `).join('');
      }
    }
  } catch (e) { showToast(e.message, 'error'); }
}

function _drawIncomeChart(dailyData) {
  const canvas = document.getElementById('chart-income-daily');
  if (!canvas) return;
  if (_incomeChart) _incomeChart.destroy();
  
  _incomeChart = new Chart(canvas.getContext('2d'), {
    type: 'line',
    data: {
      labels: dailyData.map(d => new Date(d.day).toLocaleDateString('en-GB', { day:'numeric', month:'short' })),
      datasets: [{
        data: dailyData.map(d => parseFloat(d.total)),
        borderColor: '#c9a84c',
        backgroundColor: 'rgba(201,168,76,0.15)',
        fill: true, tension: 0.4, pointRadius: 4, pointBackgroundColor: '#c9a84c'
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#8a7a6e' } },
        y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#8a7a6e', callback: v => v + ' TND' } }
      }
    }
  });
}
