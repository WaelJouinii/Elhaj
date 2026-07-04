'use strict';
/* ── Events JS ── */

async function init_events() {
  await events_load();
}

async function events_load() {
  const filter = document.getElementById('events-filter')?.value || 'upcoming';
  try {
    const { data } = await api.get(`api/events.php?filter=${filter}`);
    _renderEvents(data);
  } catch (e) { showToast(e.message, 'error'); }
}

function _renderEvents(events) {
  const grid = document.getElementById('events-grid');
  if (!grid) return;
  if (!events.length) { grid.innerHTML = '<div class="empty-state" style="grid-column:1/-1;"><div class="empty-icon">📅</div><h3>No events found</h3></div>'; return; }
  
  const statusColors = { upcoming: 'var(--info)', completed: 'var(--success)', cancelled: 'var(--danger)' };
  
  grid.innerHTML = events.map(e => `
    <div class="card" style="border-top:3px solid ${statusColors[e.status]}">
      <div class="flex-between mb-12">
        <div style="font-size:18px;font-weight:800;">${escHtml(e.name)}</div>
        <span class="badge" style="background:${statusColors[e.status]}22;color:${statusColors[e.status]};text-transform:capitalize;">${e.status}</span>
      </div>
      
      <div style="font-size:13px;color:var(--text-muted);margin-bottom:12px;display:grid;gap:6px;">
        <div>📅 <strong>${fmtDate(e.event_date)}</strong> ${e.event_time ? 'at '+e.event_time : ''}</div>
        <div>👥 ${e.participants} participants</div>
        ${e.customer_name ? `<div>👤 ${escHtml(e.customer_name)} ${e.customer_phone ? `(${escHtml(e.customer_phone)})` : ''}</div>` : ''}
        ${e.reserved_tables ? `<div>🪑 ${escHtml(e.reserved_tables)}</div>` : ''}
      </div>
      
      <div style="background:var(--surface);padding:10px;border-radius:var(--radius-sm);margin-bottom:16px;">
        <div class="flex-between" style="font-size:12px;margin-bottom:4px;"><span>Total:</span> <strong style="color:var(--text);">${fmtCurrency(e.total_amount)}</strong></div>
        <div class="flex-between" style="font-size:12px;margin-bottom:4px;"><span>Deposit:</span> <strong style="color:var(--success);">${fmtCurrency(e.deposit)}</strong></div>
        <div class="flex-between" style="font-size:12px;"><span>Remaining:</span> <strong style="color:var(--danger);">${fmtCurrency(e.remaining)}</strong></div>
      </div>
      
      <div style="display:flex;gap:8px;">
        <button class="btn btn-secondary btn-sm flex-1" onclick='events_edit(${JSON.stringify(e).replace(/'/g,"&apos;")})'>✏️ Edit</button>
        <button class="btn btn-ghost btn-sm text-danger" onclick="events_delete(${e.id})">🗑️</button>
      </div>
    </div>
  `).join('');
}

function events_openModal() {
  document.getElementById('event-id').value = '0';
  document.getElementById('modal-event-title').textContent = 'New Event';
  document.getElementById('event-name').value = '';
  document.getElementById('event-status').value = 'upcoming';
  document.getElementById('event-date').value = today();
  document.getElementById('event-time').value = '';
  document.getElementById('event-customer').value = '';
  document.getElementById('event-phone').value = '';
  document.getElementById('event-participants').value = '0';
  document.getElementById('event-tables').value = '';
  document.getElementById('event-total').value = '0';
  document.getElementById('event-deposit').value = '0';
  document.getElementById('event-desc').value = '';
  event_calcRemaining();
  openModal('modal-event');
}

function events_edit(e) {
  document.getElementById('event-id').value = e.id;
  document.getElementById('modal-event-title').textContent = 'Edit Event';
  document.getElementById('event-name').value = e.name;
  document.getElementById('event-status').value = e.status;
  document.getElementById('event-date').value = e.event_date;
  document.getElementById('event-time').value = e.event_time || '';
  document.getElementById('event-customer').value = e.customer_name || '';
  document.getElementById('event-phone').value = e.customer_phone || '';
  document.getElementById('event-participants').value = e.participants || 0;
  document.getElementById('event-tables').value = e.reserved_tables || '';
  document.getElementById('event-total').value = e.total_amount || 0;
  document.getElementById('event-deposit').value = e.deposit || 0;
  document.getElementById('event-desc').value = e.description || '';
  event_calcRemaining();
  openModal('modal-event');
}

function event_calcRemaining() {
  const tot = parseFloat(document.getElementById('event-total').value || 0);
  const dep = parseFloat(document.getElementById('event-deposit').value || 0);
  const rem = Math.max(0, tot - dep);
  const el  = document.getElementById('event-remaining');
  if (el) el.textContent = fmtCurrency(rem);
}

async function events_save() {
  const id = parseInt(document.getElementById('event-id').value || 0);
  const payload = {
    name:            document.getElementById('event-name').value,
    status:          document.getElementById('event-status').value,
    event_date:      document.getElementById('event-date').value,
    event_time:      document.getElementById('event-time').value || null,
    customer_name:   document.getElementById('event-customer').value,
    customer_phone:  document.getElementById('event-phone').value,
    participants:    document.getElementById('event-participants').value,
    reserved_tables: document.getElementById('event-tables').value,
    total_amount:    document.getElementById('event-total').value,
    deposit:         document.getElementById('event-deposit').value,
    description:     document.getElementById('event-desc').value
  };
  try {
    if (id) {
      payload.id = id;
      await api.put('api/events.php', payload);
    } else {
      await api.post('api/events.php', payload);
    }
    closeModal('modal-event');
    showToast('Event saved', 'success');
    events_load();
  } catch (e) { showToast(e.message, 'error'); }
}

async function events_delete(id) {
  if (!confirmDialog('Delete this event forever?')) return;
  try {
    await api.delete(`api/events.php?id=${id}`);
    showToast('Event deleted', 'success');
    events_load();
  } catch (e) { showToast(e.message, 'error'); }
}

