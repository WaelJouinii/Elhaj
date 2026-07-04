'use strict';
/* ── Daily Session JS ── */

async function init_session() {
  const d = new Date();
  document.getElementById('session-today-date').textContent = d.toLocaleDateString('en-GB', { weekday:'long', year:'numeric', month:'long', day:'numeric' });
  await _checkSessionState();
}

async function _checkSessionState() {
  const icon  = document.getElementById('session-status-icon');
  const msg   = document.getElementById('session-status-msg');
  const meta  = document.getElementById('session-meta');
  const pOpen = document.getElementById('session-open-panel');
  const pCls  = document.getElementById('session-close-panel');
  const pRep  = document.getElementById('session-report-panel');
  
  try {
    const { data } = await api.get('api/session.php?action=status');
    
    if (data.status === 'open') {
      // Is OPEN
      icon.textContent = '🟢';
      msg.textContent = 'Session is Open';
      msg.style.color = 'var(--success)';
      meta.innerHTML = `Opened at: ${fmtDateTime(data.opened_at)}<br>Starting Cash: ${fmtCurrency(data.opening_cash)}`;
      
      pOpen.classList.add('hidden');
      pCls.classList.remove('hidden');
      pRep.classList.add('hidden');
      
      // Load live stats for closing panel
      const r = await api.get(`api/session.php?action=report&date=${today()}`);
      document.getElementById('ses-income').textContent   = fmtCurrency(r.data.income);
      document.getElementById('ses-expenses').textContent = fmtCurrency(r.data.expenses);
      document.getElementById('ses-profit').textContent   = fmtCurrency(r.data.income - r.data.expenses);
      
      // Default closing cash suggestion = opening + income
      const sugg = parseFloat(data.opening_cash) + parseFloat(r.data.income);
      document.getElementById('closing-cash').value = sugg;
      
    } else if (data.status === 'closed') {
      // Was closed today
      icon.textContent = '🌙';
      msg.textContent = 'Session is Closed';
      msg.style.color = 'var(--text-muted)';
      meta.innerHTML = `Closed at: ${fmtDateTime(data.closed_at)}`;
      
      pOpen.classList.remove('hidden');
      pCls.classList.add('hidden');
      pRep.classList.remove('hidden');
      
      _renderReportBody(data);
      
    } else {
      // No session today
      icon.textContent = '🌅';
      msg.textContent = 'Ready to Start';
      msg.style.color = 'var(--accent)';
      meta.textContent = 'Open the session to start recording orders and expenses.';
      
      pOpen.classList.remove('hidden');
      pCls.classList.add('hidden');
      pRep.classList.add('hidden');
    }
    
    refreshSessionStatus(); // update sidebar
    
  } catch (e) { showToast(e.message, 'error'); }
}

async function session_open() {
  const cash = parseFloat(document.getElementById('opening-cash').value || 0);
  if (!confirmDialog(`Open session with ${fmtCurrency(cash)} in drawer?`)) return;
  try {
    await api.post('api/session.php', { action: 'open', opening_cash: cash });
    showToast('Session opened!', 'success');
    _checkSessionState();
  } catch (e) { showToast(e.message, 'error'); }
}

async function session_close() {
  const cash = parseFloat(document.getElementById('closing-cash').value || 0);
  const notes = document.getElementById('closing-notes').value;
  if (!confirmDialog(`Close session? Drawer cash counted: ${fmtCurrency(cash)}`)) return;
  try {
    const res = await api.post('api/session.php', { action: 'close', closing_cash: cash, notes: notes });
    showToast('Session closed successfully', 'success');
    _checkSessionState();
    
    // Check if we have low stock alerts from close response
    if (res.data.low_stock && res.data.low_stock.length > 0) {
      showToast(`${res.data.low_stock.length} products have low stock!`, 'warning', 'Stock Alert', 8000);
    }
  } catch (e) { showToast(e.message, 'error'); }
}

function _renderReportBody(s) {
  const diff = parseFloat(s.closing_cash) - (parseFloat(s.opening_cash) + parseFloat(s.total_income));
  const diffColor = Math.abs(diff) < 0.01 ? 'var(--text)' : (diff > 0 ? 'var(--success)' : 'var(--danger)');
  
  const html = `
    <div style="padding:20px;">
      <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:16px;">Financial Summary</div>
      <div class="grid grid-2" style="gap:20px;margin-bottom:24px;">
        <div style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-sm);padding:16px;">
          <div class="flex-between mb-8"><span class="text-muted">Opening Cash</span><strong>${fmtCurrency(s.opening_cash)}</strong></div>
          <div class="flex-between mb-8"><span class="text-muted">Total Income</span><strong style="color:var(--success);">+ ${fmtCurrency(s.total_income)}</strong></div>
          <div class="flex-between mb-8"><span class="text-muted">Total Expenses</span><strong style="color:var(--danger);">- ${fmtCurrency(s.total_expenses)}</strong></div>
          <div class="divider"></div>
          <div class="flex-between"><span class="text-muted">Net Profit</span><strong style="${parseFloat(s.profit)>=0?'color:var(--success)':'color:var(--danger)'}">${fmtCurrency(s.profit)}</strong></div>
        </div>
        <div style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-sm);padding:16px;">
          <div class="flex-between mb-8"><span class="text-muted">Expected Cash</span><strong>${fmtCurrency(parseFloat(s.opening_cash) + parseFloat(s.total_income))}</strong></div>
          <div class="flex-between mb-8"><span class="text-muted">Actual Counted</span><strong>${fmtCurrency(s.closing_cash)}</strong></div>
          <div class="divider"></div>
          <div class="flex-between"><span class="text-muted">Discrepancy</span><strong style="color:${diffColor}">${diff > 0 ? '+' : ''}${fmtCurrency(diff)}</strong></div>
        </div>
      </div>
      
      ${s.notes ? `
        <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:8px;">Closing Notes</div>
        <div style="background:var(--surface);padding:12px;border-radius:var(--radius-sm);font-size:14px;white-space:pre-wrap;">${escHtml(s.notes)}</div>
      ` : ''}
    </div>
  `;
  document.getElementById('session-report-body').innerHTML = html;
}
