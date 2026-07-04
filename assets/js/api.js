'use strict';

/* ============================================================
   Café Manager — API Fetch Wrapper
   ============================================================ */

const api = {
  async _request(method, url, body = null) {
    const opts = {
      method,
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    };
    if (body) opts.body = JSON.stringify(body);
    const res = await fetch(url, opts);
    const text = await res.text();
    let json;
    try { json = JSON.parse(text); } catch { throw new Error('Invalid JSON response'); }
    if (!res.ok || json.success === false) {
      throw new Error(json.error || `HTTP ${res.status}`);
    }
    return json;
  },
  get:    (url)       => api._request('GET',    url),
  post:   (url, body) => api._request('POST',   url, body),
  put:    (url, body) => api._request('PUT',    url, body),
  delete: (url)       => api._request('DELETE', url),
  postForm(url, formData) {
    return fetch(url, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: formData,
    }).then(async r => {
      const j = await r.json();
      if (j.success === false) throw new Error(j.error || 'Error');
      return j;
    });
  }
};
