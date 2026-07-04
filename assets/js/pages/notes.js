'use strict';
/* ── Notes JS ── */

async function init_notes() {
  await notes_load();
}

async function notes_load() {
  const search = document.getElementById('notes-search')?.value || '';
  try {
    const { data } = await api.get(`api/notes.php?search=${encodeURIComponent(search)}`);
    const notes  = data.notes || [];
    const pinned = notes.filter(n => n.is_pinned == 1);
    const rest   = notes.filter(n => n.is_pinned == 0);

    // Pinned section
    const pinnedSection = document.getElementById('notes-pinned-section');
    const pinnedGrid    = document.getElementById('notes-pinned-grid');
    if (pinnedSection && pinnedGrid) {
      pinnedSection.style.display = pinned.length ? '' : 'none';
      pinnedGrid.innerHTML = pinned.map(n => _noteCard(n)).join('');
    }

    // All notes
    const allGrid = document.getElementById('notes-all-grid');
    if (!allGrid) return;
    if (!rest.length && !pinned.length) {
      allGrid.innerHTML = `<div class="card" style="grid-column:1/-1;text-align:center;padding:60px;">
        <div style="font-size:52px;margin-bottom:16px;">📝</div>
        <h3 style="color:var(--text);margin-bottom:8px;">No notes yet</h3>
        <p style="color:var(--text-muted);">Click <strong>+ New Note</strong> to create your first note</p>
      </div>`;
      return;
    }
    allGrid.innerHTML = rest.length
      ? rest.map(n => _noteCard(n)).join('')
      : '<div style="color:var(--text-muted);font-size:13px;padding:12px 0;">No unpinned notes.</div>';
  } catch (e) { showToast(e.message, 'error'); }
}

function _noteCard(n) {
  const updated = new Date(n.updated_at).toLocaleDateString('en-GB', { day:'numeric', month:'short', year:'numeric' });
  const preview = (n.content || '').substring(0, 120) + ((n.content || '').length > 120 ? '…' : '');
  return `
    <div class="card" style="cursor:default;position:relative;${n.is_pinned==1?'border-color:var(--accent);':''}">
      ${n.is_pinned==1 ? '<div style="position:absolute;top:14px;right:14px;font-size:16px;">📌</div>' : ''}
      <div style="font-weight:700;font-size:15px;margin-bottom:8px;padding-right:28px;">${escHtml(n.title)}</div>
      <div style="font-size:13px;color:var(--text-muted);line-height:1.6;min-height:40px;">${escHtml(preview) || '<em>No content</em>'}</div>
      <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
        <span style="font-size:11px;color:var(--text-dim);">📅 ${updated}</span>
        <div style="display:flex;gap:4px;">
          <button class="btn btn-ghost btn-sm" title="${n.is_pinned==1?'Unpin':'Pin'}" onclick="notes_togglePin(${n.id})">${n.is_pinned==1?'📌':'📍'}</button>
          <button class="btn btn-ghost btn-sm" onclick='notes_edit(${JSON.stringify(n).replace(/'/g,"&apos;")})'>✏️</button>
          <button class="btn btn-ghost btn-sm text-danger" onclick="notes_delete(${n.id})">🗑️</button>
        </div>
      </div>
    </div>`;
}

function notes_openModal() {
  document.getElementById('note-id').value           = '0';
  document.getElementById('note-modal-title').textContent = 'New Note';
  document.getElementById('note-title').value        = '';
  document.getElementById('note-content').value      = '';
  document.getElementById('note-pinned').checked     = false;
  openModal('modal-note');
}

function notes_edit(n) {
  document.getElementById('note-id').value           = n.id;
  document.getElementById('note-modal-title').textContent = 'Edit Note';
  document.getElementById('note-title').value        = n.title || '';
  document.getElementById('note-content').value      = n.content || '';
  document.getElementById('note-pinned').checked     = n.is_pinned == 1;
  openModal('modal-note');
}

async function notes_save() {
  const id = parseInt(document.getElementById('note-id').value || 0);
  const payload = {
    title:     document.getElementById('note-title').value.trim(),
    content:   document.getElementById('note-content').value.trim(),
    is_pinned: document.getElementById('note-pinned').checked ? 1 : 0,
  };
  if (!payload.title) { showToast('Title is required', 'warning'); return; }
  try {
    if (id) { payload.id = id; await api.put('api/notes.php', payload); }
    else    { await api.post('api/notes.php', payload); }
    closeModal('modal-note');
    showToast('Note saved ✓', 'success');
    notes_load();
  } catch (e) { showToast(e.message, 'error'); }
}

async function notes_togglePin(id) {
  try {
    await api.post('api/notes.php', { action: 'toggle_pin', id });
    notes_load();
  } catch (e) { showToast(e.message, 'error'); }
}

async function notes_delete(id) {
  if (!confirmDialog('Delete this note?')) return;
  try {
    await api.delete(`api/notes.php?id=${id}`);
    showToast('Note deleted', 'success');
    notes_load();
  } catch (e) { showToast(e.message, 'error'); }
}
