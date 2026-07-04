<!-- ══════════════════════════════════════
     PAGE: Staff
══════════════════════════════════════ -->
<div id="staff-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Staff</h2>
      <p>Employees, attendance & salary management</p>
    </div>
    <div class="page-header-right">
      <button class="btn btn-secondary" onclick="staff_openAttendance()">📋 Today's Attendance</button>
      <button class="btn btn-primary" onclick="staff_openModal()">+ Add Employee</button>
    </div>
  </div>

  <div id="staff-grid" class="grid grid-3" style="gap:16px;"></div>
</div>

<!-- ── Add/Edit Staff Modal ── -->
<div class="modal-overlay" id="modal-staff">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="modal-staff-title">Add Employee</div>
      <button class="modal-close" onclick="closeModal('modal-staff')">✕</button>
    </div>
    <input type="hidden" id="staff-id">
    <div class="form-row">
      <div class="form-group"><label class="form-label">Full Name *</label><input type="text" id="staff-name" class="form-control"></div>
      <div class="form-group"><label class="form-label">Position</label><input type="text" id="staff-pos" class="form-control" placeholder="Barista, Waiter..."></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">Phone</label><input type="tel" id="staff-phone" class="form-control"></div>
      <div class="form-group"><label class="form-label">Daily Salary (TND)</label><input type="number" id="staff-salary" class="form-control" value="0" min="0" step="10"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-staff')">Cancel</button>
      <button class="btn btn-primary" onclick="staff_save()">Save</button>
    </div>
  </div>
</div>

<!-- ── Attendance Modal ── -->
<div class="modal-overlay" id="modal-attendance">
  <div class="modal modal-lg">
    <div class="modal-header">
      <div class="modal-title">📋 Today's Attendance</div>
      <button class="modal-close" onclick="closeModal('modal-attendance')">✕</button>
    </div>
    <div id="attendance-list"></div>
  </div>
</div>

<!-- ── Payroll Modal ── -->
<div class="modal-overlay" id="modal-payroll">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="modal-payroll-title">Payroll</div>
      <button class="modal-close" onclick="closeModal('modal-payroll')">✕</button>
    </div>
    <input type="hidden" id="payroll-staff-id">
    <div id="payroll-summary" class="mb-16"></div>
    <div class="form-row">
      <div class="form-group"><label class="form-label">Payment Amount (TND)</label><input type="number" id="pay-amount" class="form-control" value="0" min="0" step="50"></div>
      <div class="form-group"><label class="form-label">Notes</label><input type="text" id="pay-notes" class="form-control" placeholder="Period, reason..."></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-payroll')">Cancel</button>
      <button class="btn btn-success" onclick="staff_pay()">Record Payment</button>
    </div>
    <div id="payment-history" class="mt-16"></div>
  </div>
</div>
