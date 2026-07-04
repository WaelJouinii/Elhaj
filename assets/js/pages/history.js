'use strict';
/* â”€â”€ History JS â”€â”€ */

let _currentHistoryMonth = new Date();

async function init_history() {
  _currentHistoryMonth = new Date(); // Start at current month
  // If 'today' or 'date' passed in URL, but let's just go with current date by default
  await history_loadMonth();
}

function history_prevMonth() {
  _currentHistoryMonth.setMonth(_currentHistoryMonth.getMonth() - 1);
  history_loadMonth();
}

function history_nextMonth() {
  _currentHistoryMonth.setMonth(_currentHistoryMonth.getMonth() + 1);
  history_loadMonth();
}

async function history_loadMonth() {
  const y = _currentHistoryMonth.getFullYear();
  const m = String(_currentHistoryMonth.getMonth() + 1).padStart(2, '0');
  const monthStr = `${y}-${m}`;
  
  // Format Month Year display
  document.getElementById('history-month-display').textContent = _currentHistoryMonth.toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
  
  const grid = document.getElementById('history-calendar-grid');
  grid.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:40px;"><div class="spinner"></div></div>';
  
  try {
    const { data } = await api.get(`api/history.php?action=list&month=${monthStr}`);
    _renderCalendar(y, m, data);
  } catch (e) {
    grid.innerHTML = `<div style="grid-column:1/-1;color:var(--danger);text-align:center;">Failed to load data: ${e.message}</div>`;
    showToast(e.message, 'error'); 
  }
}

function _renderCalendar(year, monthStr, sessionsData) {
  // Convert sessions data into a fast lookup map
  const sessionsMap = {};
  sessionsData.forEach(s => {
    sessionsMap[s.session_date] = s;
  });

  const grid = document.getElementById('history-calendar-grid');
  grid.innerHTML = '';
  
  // Need to figure out empty cells before the 1st of the month
  const monthIdx = parseInt(monthStr, 10) - 1;
  const firstDay = new Date(year, monthIdx, 1);
  const lastDay = new Date(year, monthIdx + 1, 0); 
  
  // JS getDay(): 0 = Sun, 1 = Mon ... 6 = Sat
  // We want Mon=0, Sun=6
  let startDayPos = firstDay.getDay() - 1;
  if (startDayPos === -1) startDayPos = 6; // Sunday
  
  // Add empty placeholders
  for (let i = 0; i < startDayPos; i++) {
    grid.innerHTML += `<div style="padding:10px; border:1px solid transparent;"></div>`;
  }
  
  const todayStr = today(); // from app.js utilities
  
  // Days of the month
  for (let d = 1; d <= lastDay.getDate(); d++) {
    const dateStr = `${year}-${monthStr}-${String(d).padStart(2, '0')}`;
    const session = sessionsMap[dateStr];
    
    const isToday = dateStr === todayStr;
    const todayStyle = isToday ? `box-shadow: 0 0 0 2px var(--accent); border-color:var(--accent);` : '';
    
    let contentHtml = '';
    let cardHover = 'cursor:pointer; transition:all 0.2s;';
    let clickAttr = `onclick="history_openReport('${dateStr}')"`;
    
    if (session) {
      // Has session
      const profit = parseFloat(session.profit);
      const isClosed = session.status === 'closed';
      
      contentHtml = `
        <div style="font-size:11px; margin-top:8px;">
          ${isClosed 
            ? `<div style="margin-bottom:4px;color:${profit >= 0 ? 'var(--success)' : 'var(--danger)'}">
                 <strong>${fmtCurrency(profit)}</strong> <span style="color:var(--text-muted)">profit</span>
               </div>
               <div class="badge" style="background:var(--success)22;color:var(--success);font-size:10px;">CLOSED</div>`
            : `<div class="badge" style="background:var(--info)22;color:var(--info);font-size:10px;">OPEN</div>`
          }
        </div>
      `;
    } else {
      // No session
      contentHtml = `<div style="font-size:11px; color:var(--text-muted); margin-top:8px; display:inline-block; background:var(--surface); padding:2px 6px; border-radius:4px;">No session</div>`;
      cardHover = ''; // Not clickable
      // If it's a date in the past, maybe they forgot. But if it's future, definitely no session
      if (dateStr > todayStr) {
          contentHtml = ''; // Just empty for future
      } else {
         clickAttr = `onclick="showToast('No session data available for this date', 'warning')"`;
         cardHover = 'cursor:pointer;';
      }
    }
    
    const dayHtml = `
      <div class="card" style="padding:12px; min-height:100px; display:flex; flex-direction:column; justify-content:space-between; ${todayStyle} ${cardHover}" ${clickAttr} title="${dateStr}">
        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
          <div style="font-size:16px; font-weight:700; ${isToday ? 'color:var(--accent);' : ''}">${d}</div>
          ${session ? `<div style="font-size:12px;">${session.status === 'open' ? 'ðŸŸ¢' : 'ðŸŒ™'}</div>` : ''}
        </div>
        ${contentHtml}
      </div>
    `;
    
    grid.innerHTML += dayHtml;
  }
}

async function history_openReport(dateStr) {
  document.getElementById('modal-history-date-title').textContent = fmtDate(dateStr);
  document.getElementById('history-report-body').innerHTML = '<div style="padding:40px;text-align:center;"><div class="spinner"></div></div>';
  openModal('modal-history-report');
  
  try {
    const { data } = await api.get(`api/history.php?action=report&date=${dateStr}`);
    
    const s = data.session;
    if (s.status === 'open') {
        document.getElementById('history-report-body').innerHTML = `
            <div style="padding:40px; text-align:center;">
                <div style="font-size:40px; margin-bottom:10px;">ðŸŸ¢</div>
                <h3>Session is currently OPEN</h3>
                <p style="color:var(--text-muted)">The session for this date is still open.<br>Close the session in the System tab to generate the final report.</p>
                <div style="margin-top:20px;">
                     <button class="btn btn-primary" onclick="closeModal('modal-history-report'); navigateTo('session')">Go to Session Page</button>
                </div>
            </div>
        `;
        return;
    }
    
    // Copy the report body logic from session JS
    const diff = parseFloat(s.closing_cash) - (parseFloat(s.opening_cash) + parseFloat(s.total_income));
    const diffColor = Math.abs(diff) < 0.01 ? 'var(--text)' : (diff > 0 ? 'var(--success)' : 'var(--danger)');
    
    const html = `
      <div style="padding:20px;">
        <div style="font-size:13px; margin-bottom:20px; color:var(--text-muted);">
            <div>Opened: ${fmtDateTime(s.opened_at)}</div>
            <div>Closed: ${fmtDateTime(s.closed_at)}</div>
        </div>
        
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
    
    document.getElementById('history-report-body').innerHTML = html;
    
  } catch (e) {
    document.getElementById('history-report-body').innerHTML = `<div style="padding:40px;color:var(--danger);text-align:center;">Failed to load report: ${e.message}</div>`;
  }
}
