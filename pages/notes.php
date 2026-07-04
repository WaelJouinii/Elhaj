<!-- ══════════════════════════════════════
     PAGE: Notes
══════════════════════════════════════ -->
<div id="notes-page">
  <div class="page-header">
    <div class="page-header-left">
      <h2>Notes</h2>
      <p>Personal reminders and coffee shop notes</p>
    </div>
    <div class="page-header-right">
      <div class="search-bar">
        <span class="search-icon">🔍</span>
        <input type="text" id="notes-search" placeholder="Search notes..." oninput="notes_load()">
      </div>
      <button class="btn btn-primary" onclick="notes_openModal()">+ New Note</button>
    </div>
  </div>

  <!-- Pinned Notes -->
  <div id="notes-pinned-section" class="mb-24" style="display:none;">
    <div style="font-size:11px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:var(--accent);margin-bottom:12px;">📌 Pinned Notes</div>
    <div class="grid grid-3" id="notes-pinned-grid"></div>
  </div>

  <!-- All Notes -->
  <div>
    <div style="font-size:11px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:var(--text-muted);margin-bottom:12px;">All Notes</div>
    <div id="notes-all-grid" class="grid grid-3"></div>
  </div>
</div>

<!-- ── Note Modal ── -->
<div class="modal-overlay" id="modal-note">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-title" id="note-modal-title">New Note</div>
      <button class="modal-close" onclick="closeModal('modal-note')">✕</button>
    </div>
    <input type="hidden" id="note-id">
    <div class="form-group">
      <label class="form-label">Title *</label>
      <input type="text" id="note-title" class="form-control" placeholder="Note title...">
    </div>
    <div class="form-group">
      <label class="form-label">Content</label>
      <textarea id="note-content" class="form-control" rows="6" placeholder="Write your note here..."></textarea>
    </div>
    <div class="form-group" style="display:flex;align-items:center;gap:10px;">
      <input type="checkbox" id="note-pinned" style="width:16px;height:16px;accent-color:var(--accent);">
      <label for="note-pinned" class="form-label" style="margin:0;">📌 Pin this note</label>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-note')">Cancel</button>
      <button class="btn btn-primary" onclick="notes_save()">Save Note</button>
    </div>
  </div>
</div>
