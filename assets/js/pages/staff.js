'use strict';
/* ── Staff JS ── */

async function init_staff() {
  await staff_load();
}

async function staff_load() {
  try {
    const { data } = await api.get('api/staff.php');
    _renderStaff(data);
  } catch (e) { showToast(e.message, 'error'); }
}

function _renderStaff(staff) {
  const grid = document.getElementById('staff-grid');
  if (!grid) return;
  if (!staff.length) { grid.innerHTML = '<div class="empty-state" style="grid-column:1/-1;"><div class="empty-icon">👥</div><h3>No staff</h3></div>'; return; }
  
  grid.innerHTML = staff.map(s => `
    <div class="card" style="text-align:center;padding:24px;">
      <div style="width:60px;height:60px;background:var(--accent-glow);color:var(--accent);font-size:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">👤</div>
      <div style="font-size:16px;font-weight:800;margin-bottom:4px;">${escHtml(s.name)}</div>
      <div class="badge badge-muted mb-12">${escHtml(s.position || 'Staff')}</div>
      <div style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">
        ${s.phone ? `<div>📞 ${escHtml(s.phone)}</div>` : ''}
        <div style="margin-top:6px;">💰 ${fmtCurrency(s.daily_salary)} / day</div>
      </div>
      <div style="display:flex;gap:8px;justify-content:center;">
        <button class="btn btn-secondary btn-sm flex-1" onclick='staff_edit(${JSON.stringify(s).replace(/'/g,"&apos;")})'>✏️</button>
        <button class="btn btn-success btn-sm flex-1" onclick="staff_openPayroll(${s.id})">💵 Pay</button>
        <button class="btn btn-ghost btn-sm text-danger" onclick="staff_delete(${s.id})">✕</button>
      </div>
    </div>
  `).join('');
}

function staff_openModal() {
  document.getElementById('staff-id').value = '0';
  document.getElementById('modal-staff-title').textContent = 'Add Employee';
  document.getElementById('staff-name').value = '';
  document.getElementById('staff-pos').value = '';
  document.getElementById('staff-phone').value = '';
  document.getElementById('staff-salary').value = '0';
  openModal('modal-staff');
}

function staff_edit(s) {
  document.getElementById('staff-id').value = s.id;
  document.getElementById('modal-staff-title').textContent = 'Edit Employee';
  document.getElementById('staff-name').value = s.name;
  document.getElementById('staff-pos').value = s.position || '';
  document.getElementById('staff-phone').value = s.phone || '';
  document.getElementById('staff-salary').value = s.daily_salary;
  openModal('modal-staff');
}

async function staff_save() {
  const id = parseInt(document.getElementById('staff-id').value || 0);
  const payload = {
    name:         document.getElementById('staff-name').value,
    position:     document.getElementById('staff-pos').value,
    phone:        document.getElementById('staff-phone').value,
    daily_salary: document.getElementById('staff-salary').value,
  };
  try {
    if (id) { payload.id = id; await api.put('api/staff.php', payload); }
    else { await api.post('api/staff.php', payload); }
    closeModal('modal-staff');
    showToast('Saved', 'success');
    staff_load();
  } catch (e) { showToast(e.message, 'error'); }
}

async function staff_delete(id) {
  if (!confirmDialog('Remove this employee?')) return;
  try {
    await api.delete(`api/staff.php?id=${id}`);
    showToast('Removed', 'success');
    staff_load();
  } catch (e) { showToast(e.message, 'error'); }
}

// ── Attendance ──
async function staff_openAttendance() {
  openModal('modal-attendance');
  try {
    const { data } = await api.get('api/staff.php?action=attendance');
    const list = document.getElementById('attendance-list');
    if (!list) return;
    list.innerHTML = data.map(s => `
      <div class="flex-between" style="padding:12px 0;border-bottom:1px solid var(--border);">
        <div style="font-size:14px;font-weight:600;">${escHtml(s.name)}</div>
        <div style="display:flex;gap:8px;">
          <button class="btn btn-sm ${s.att_status==='present'?'btn-success':'btn-secondary'}" onclick="staff_setAttendance(${s.id},'present')">Present</button>
          <button class="btn btn-sm ${s.att_status==='half_day'?'btn-warning':'btn-secondary'}" onclick="staff_setAttendance(${s.id},'half_day')">1/2 Day</button>
          <button class="btn btn-sm ${s.att_status==='absent'?'btn-danger':'btn-secondary'}" onclick="staff_setAttendance(${s.id},'absent')">Absent</button>
        </div>
      </div>
    `).join('');
  } catch (e) { showToast(e.message, 'error'); }
}

async function staff_setAttendance(staffId, status) {
  try {
    await api.post('api/staff.php', { action: 'attendance', staff_id: staffId, status });
    staff_openAttendance(); // refresh UI
  } catch (e) { showToast(e.message, 'error'); }
}

// ── Payroll ──
async function staff_openPayroll(id) {
  document.getElementById('payroll-staff-id').value = id;
  document.getElementById('pay-amount').value = '0';
  document.getElementById('pay-notes').value = '';
  document.getElementById('payment-history').innerHTML = 'Loading history...';
  openModal('modal-payroll');
  
  try {
    // Summary
    const { data: sum } = await api.get(`api/staff.php?action=payroll&staff_id=${id}`);
    document.getElementById('modal-payroll-title').textContent = `Payroll: ${sum.staff.name}`;
    document.getElementById('payroll-summary').innerHTML = `
      <div style="background:var(--surface);padding:16px;border-radius:var(--radius-sm);display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div>
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;">This Month Earned</div>
          <div style="font-size:18px;font-weight:800;">${fmtCurrency(sum.earned)} <span style="font-size:12px;color:var(--text-muted);font-weight:400;">(${sum.days} days)</span></div>
        </div>
        <div>
          <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;">Unpaid Remaining</div>
          <div style="font-size:18px;font-weight:800;color:var(--danger);">${fmtCurrency(sum.remaining)}</div>
        </div>
      </div>`;
    document.getElementById('pay-amount').value = Math.max(0, sum.remaining);

    // History
    const { data: hist } = await api.get(`api/staff.php?action=payments&staff_id=${id}`);
    document.getElementById('payment-history').innerHTML = `
      <div style="font-size:11px;font-weight:700;color:var(--text-muted);letter-spacing:1px;margin-bottom:8px;text-transform:uppercase;">Recent Payments</div>
      ${hist.length ? hist.map(h => `
        <div class="flex-between" style="padding:8px 0;border-bottom:1px solid var(--border);font-size:13px;">
          <span style="color:var(--text-muted);">${fmtDate(h.paid_at)}</span>
          <span>${escHtml(h.notes || '—')}</span>
          <strong style="color:var(--success);">${fmtCurrency(h.amount)}</strong>
        </div>
      `).join('') : '<div class="text-muted" style="font-size:12px;">No payments yet</div>'}
    `;
  } catch (e) { showToast(e.message, 'error'); }
}

async function staff_pay() {
  try {
    await api.post('api/staff.php', {
      action:   'pay',
      staff_id: document.getElementById('payroll-staff-id').value,
      amount:   document.getElementById('pay-amount').value,
      notes:    document.getElementById('pay-notes').value
    });
    showToast('Payment recorded', 'success');
    staff_openPayroll(document.getElementById('payroll-staff-id').value); // refresh
  } catch (e) { showToast(e.message, 'error'); }
}
