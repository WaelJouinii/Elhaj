'use strict';
/* ── Backup JS ── */

async function init_backup() {
  await backup_load();
}

async function backup_load() {
  try {
    const { data } = await api.get('api/backup.php');
    const records = data.backups || [];
    
    // Update Stats
    document.getElementById('backup-count').textContent = records.length;
    
    if (records.length > 0) {
      const last = records[0];
      const d = new Date(last.created_at);
      document.getElementById('backup-last-time').textContent = `Last backup: ${d.toLocaleString()}`;
    } else {
      document.getElementById('backup-last-time').textContent = 'No backups found';
    }

    // Update Table
    const tbody = document.getElementById('backup-tbody');
    if (!tbody) return;
    
    if (!records.length) {
      tbody.innerHTML = `<tr><td colspan="6"><div class="empty-state" style="padding:40px 0;">
        <div class="empty-icon">💾</div><h3>No backups yet</h3>
        <p>Click the <strong>Create New Backup</strong> button to secure your data.</p></div></td></tr>`;
      return;
    }
    
    tbody.innerHTML = records.map(r => {
      const dt = new Date(r.created_at);
      const filename = r.file_path.split('/').pop();
      const statusBadge = r.status === 'completed' 
        ? '<span class="badge badge-success">Completed</span>'
        : `<span class="badge badge-warning">${escHtml(r.status)}</span>`;
        
      const fileStatus = r.exists 
        ? `<span style="font-weight:600;">${r.size}</span>`
        : `<span class="text-danger" style="font-size:12px;">File missing</span>`;
        
      return `
      <tr>
        <td style="font-weight:600;">
          <div>${dt.toLocaleDateString()}</div>
          <div style="font-size:11px;color:var(--text-muted);">${dt.toLocaleTimeString()}</div>
        </td>
        <td style="font-family:monospace;font-size:13px;color:var(--info);">${escHtml(filename)}</td>
        <td><span class="badge badge-muted" style="text-transform:capitalize;">${escHtml(r.type)}</span></td>
        <td>${statusBadge}</td>
        <td>${fileStatus}</td>
        <td>
          ${r.exists ? `<a href="${r.file_path}" download class="btn btn-ghost btn-sm" title="Download">⬇️</a>` : ''}
          <button class="btn btn-ghost btn-sm text-danger" title="Delete" onclick="backup_delete(${r.id})">🗑️</button>
        </td>
      </tr>`;
    }).join('');
    
  } catch (e) {
    showToast(e.message, 'error');
  }
}

async function backup_create() {
  const btn = document.getElementById('btn-create-backup');
  const ogHtml = btn.innerHTML;
  
  try {
    btn.innerHTML = '<span class="spinner" style="width:20px;height:20px;border-width:2px;margin-right:8px;"></span> Backing up...';
    btn.disabled = true;
    
    await api.post('api/backup.php', {});
    showToast('Database backup created successfully', 'success');
    await backup_load();
  } catch (e) {
    showToast(e.message, 'error');
  } finally {
    btn.innerHTML = ogHtml;
    btn.disabled = false;
  }
}

async function backup_delete(id) {
  if (!confirmDialog('Are you sure you want to delete this backup file? This cannot be undone.')) return;
  
  try {
    await api.delete(`api/backup.php?id=${id}`);
    showToast('Backup deleted', 'success');
    await backup_load();
  } catch (e) {
    showToast(e.message, 'error');
  }
}
