/**
 * HyperShorts — Global App JS
 * Shared utilities used across all pages.
 */

// ── Axios global config ──────────────────────────────────────
axios.defaults.withCredentials = true;

// Intercept 401 responses and redirect to login
axios.interceptors.response.use(
  response => response,
  error => {
    if (error.response && error.response.status === 401) {
      window.location.href = '/ai-voice/login';
    }
    return Promise.reject(error);
  }
);

// ── Format helpers ───────────────────────────────────────────

/**
 * Format bytes to human-readable string.
 * @param {number} bytes
 * @returns {string}
 */
function fmtBytes(bytes) {
  if (!bytes || bytes === 0) return '0 B';
  const units = ['B', 'KB', 'MB', 'GB', 'TB'];
  let i = 0;
  while (bytes >= 1024 && i < units.length - 1) {
    bytes /= 1024;
    i++;
  }
  return bytes.toFixed(1) + ' ' + units[i];
}

/**
 * Format seconds to M:SS string.
 * @param {number} seconds
 * @returns {string}
 */
function fmtDur(seconds) {
  if (!seconds || isNaN(seconds)) return '0:00';
  const s = Math.floor(seconds);
  const m = Math.floor(s / 60);
  const rem = s % 60;
  return m + ':' + String(rem).padStart(2, '0');
}

/**
 * Format a datetime string to Thai locale date.
 * @param {string} dtStr
 * @returns {string}
 */
function fmtDate(dtStr) {
  if (!dtStr) return '–';
  try {
    const d = new Date(dtStr);
    return d.toLocaleDateString('th-TH', {
      year:  'numeric',
      month: 'short',
      day:   'numeric',
    });
  } catch (e) {
    return dtStr;
  }
}

/**
 * Get Thai label for project status.
 * @param {string} status
 * @returns {string}
 */
function statusLabel(status) {
  const map = {
    uploaded:    'อัปโหลดแล้ว',
    analyzed:    'วิเคราะห์แล้ว',
    voice_ready: 'เลือกเสียงแล้ว',
    tts_done:    'สร้างเสียงแล้ว',
    merged:      'ผสานแล้ว',
    exported:    'Export แล้ว',
    failed:      'ล้มเหลว',
  };
  return map[status] || status;
}

// ── Toast notification ───────────────────────────────────────

/**
 * Show a Bootstrap-style floating toast notification.
 * @param {'success'|'error'|'warning'|'info'} type
 * @param {string} title
 * @param {string} [message]
 */
function showToast(type, title, message = '') {
  const icons = {
    success: '<i class="bi bi-check-circle-fill text-success"></i>',
    error:   '<i class="bi bi-x-circle-fill text-danger"></i>',
    warning: '<i class="bi bi-exclamation-triangle-fill text-warning"></i>',
    info:    '<i class="bi bi-info-circle-fill text-info"></i>',
  };

  const sanitizedTitle   = title   ? String(title).replace(/</g, '&lt;') : '';
  const sanitizedMessage = message ? String(message).replace(/</g, '&lt;') : '';

  const html = `
    <div class="toast show align-items-center border-0 mb-2"
         style="background:#1a1a2e;border:1px solid #1e1e35 !important;border-radius:12px;min-width:260px;max-width:380px;box-shadow:0 8px 24px rgba(0,0,0,.4);">
      <div class="d-flex align-items-start p-1">
        <div class="toast-body d-flex align-items-start gap-2 py-2">
          <span class="flex-shrink-0 mt-1" style="font-size:1rem;">${icons[type] || icons.info}</span>
          <div>
            <div class="fw-semibold" style="color:#e2e8f0;font-size:.875rem;">${sanitizedTitle}</div>
            ${sanitizedMessage ? `<div style="color:#94a3b8;font-size:.75rem;margin-top:2px;">${sanitizedMessage}</div>` : ''}
          </div>
        </div>
        <button type="button"
                class="btn-close btn-close-white ms-auto me-1 mt-2 flex-shrink-0"
                onclick="this.closest('.toast').remove()"
                style="font-size:.6rem;"></button>
      </div>
    </div>`;

  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id        = 'toast-container';
    container.className = 'position-fixed bottom-0 end-0 p-3';
    container.style.cssText = 'z-index:9999;pointer-events:none;';
    document.body.appendChild(container);
  }

  const wrapper = document.createElement('div');
  wrapper.innerHTML = html.trim();
  const toastEl = wrapper.firstChild;
  toastEl.style.pointerEvents = 'all';
  toastEl.style.animation = 'slideInRight .25s ease';
  container.appendChild(toastEl);

  // Auto-remove after 4 seconds
  setTimeout(() => {
    if (toastEl && toastEl.parentNode) {
      toastEl.style.opacity = '0';
      toastEl.style.transition = 'opacity .3s';
      setTimeout(() => toastEl.remove(), 300);
    }
  }, 4000);
}

// ── Toast slide-in animation ─────────────────────────────────
(function injectToastStyles() {
  if (document.getElementById('hs-toast-styles')) return;
  const style = document.createElement('style');
  style.id = 'hs-toast-styles';
  style.textContent = `
    @keyframes slideInRight {
      from { transform: translateX(100%); opacity: 0; }
      to   { transform: translateX(0);   opacity: 1; }
    }
  `;
  document.head.appendChild(style);
})();
