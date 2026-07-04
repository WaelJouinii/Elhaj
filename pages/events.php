<!-- ══════════════════════════════════════
     PAGE: Events
══════════════════════════════════════ -->
<div id="events-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Events</h2>
      <p>Manage bookings, parties, and reservations</p>
    </div>
    <div class="page-header-right">
      <select id="events-filter" class="form-control" style="width:150px;" onchange="events_load()">
        <option value="upcoming">Upcoming</option>
        <option value="all">All Events</option>
        <option value="past">Past</option>
      </select>
      <button class="btn btn-primary" onclick="events_openModal()">+ Add Event</button>
    </div>
  </div>

  <div id="events-grid" class="grid grid-3" style="gap:16px;"></div>
</div>

<!-- ── Event Modal ── -->
<div class="modal-overlay" id="modal-event">
  <div class="modal modal-lg">
    <div class="modal-header">
      <div class="modal-title" id="modal-event-title">New Event</div>
      <button class="modal-close" onclick="closeModal('modal-event')">✕</button>
    </div>
    <input type="hidden" id="event-id">
    <div class="form-row">
      <div class="form-group"><label class="form-label">Event Name *</label><input type="text" id="event-name" class="form-control"></div>
      <div class="form-group"><label class="form-label">Status</label>
        <select id="event-status" class="form-control">
          <option value="upcoming">Upcoming</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">Date *</label><input type="date" id="event-date" class="form-control"></div>
      <div class="form-group"><label class="form-label">Time</label><input type="time" id="event-time" class="form-control"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">Customer Name</label><input type="text" id="event-customer" class="form-control"></div>
      <div class="form-group"><label class="form-label">Customer Phone</label><input type="tel" id="event-phone" class="form-control"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">Participants</label><input type="number" id="event-participants" class="form-control" value="0" min="0"></div>
      <div class="form-group"><label class="form-label">Reserved Tables</label><input type="text" id="event-tables" class="form-control" placeholder="Table 5, Table 6..."></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">Total Amount (TND)</label><input type="number" id="event-total" class="form-control" value="0" min="0" step="10" oninput="event_calcRemaining()"></div>
      <div class="form-group"><label class="form-label">Deposit Paid (TND)</label><input type="number" id="event-deposit" class="form-control" value="0" min="0" step="10" oninput="event_calcRemaining()"></div>
    </div>
    <div class="flex-between mb-8" style="color:var(--text-muted);font-size:13px;">
      <span>Remaining:</span><span id="event-remaining" style="font-weight:700;color:var(--accent);">0.00 TND</span>
    </div>
    <div class="form-group"><label class="form-label">Description</label><textarea id="event-desc" class="form-control" rows="3"></textarea></div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-event')">Cancel</button>
      <button class="btn btn-primary" onclick="events_save()">Save Event</button>
    </div>
  </div>
</div>
