/* ── Sidebar Toggle with overlay ─────────────────── */
const sidebarToggle = document.getElementById('sidebar-toggle');
const sidebar = document.getElementById('admin-sidebar');

// Create overlay element
let overlay = document.getElementById('sidebar-overlay');
if (!overlay) {
    overlay = document.createElement('div');
    overlay.id = 'sidebar-overlay';
    overlay.className = 'sidebar-overlay';
    document.body.appendChild(overlay);
}

if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', (e) => {
        e.stopPropagation();
        sidebar.classList.toggle('open');
        overlay.classList.toggle('show');
    });
    overlay.addEventListener('click', () => {
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
    });
}

/* ── Modal helpers ──────────────────────────────── */
function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('show');
}
function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('show');
}
document.addEventListener('click', e => {
    if (e.target.classList.contains('modal-backdrop')) e.target.classList.remove('show');
});

/* ── Toast ──────────────────────────────────────── */
function showToast(msg, type = 'info') {
    // Remove existing toasts
    document.querySelectorAll('.admin-toast').forEach(t => t.remove());
    const t = document.createElement('div');
    t.className = 'admin-toast';
    t.style.cssText = `border-left-color:${type==='success'?'#10b981':type==='error'?'#f43f5e':'#2563eb'};`;
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(() => {
        t.style.transition = 'opacity .3s';
        t.style.opacity = '0';
        setTimeout(() => t.remove(), 350);
    }, 3000);
}

/* ── Confirm Delete ─────────────────────────────── */
function confirmDelete(msg, url) {
    if (confirm(msg || 'Are you sure?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url;
        const csrf = document.querySelector('meta[name="csrf-token"]');
        if (csrf) {
            const inp = document.createElement('input');
            inp.type = 'hidden'; inp.name = 'csrf_token'; inp.value = csrf.content;
            form.appendChild(inp);
        }
        const act = document.createElement('input');
        act.type = 'hidden'; act.name = 'action'; act.value = 'delete';
        form.appendChild(act);
        document.body.appendChild(form);
        form.submit();
    }
}

/* ── Quick approve/reject (AJAX) ────────────────── */
function quickAction(url, data) {
    const csrf = document.querySelector('meta[name="csrf-token"]');
    const body = new URLSearchParams({ ...data, csrf_token: csrf ? csrf.content : '' });
    fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: body.toString(),
    })
    .then(r => r.json())
    .then(res => {
        showToast(res.msg, res.ok ? 'success' : 'error');
        if (res.ok) setTimeout(() => location.reload(), 900);
    })
    .catch(() => showToast('Network error.', 'error'));
}

/* ── Edit modal populate ────────────────────────── */
function populateEditModal(modalId, fields) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    Object.entries(fields).forEach(([name, val]) => {
        const el = modal.querySelector(`[name="${name}"]`);
        if (el) el.value = val;
    });
    openModal(modalId);
}

/* ── Wrap all tables for responsive scrolling ───── */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.admin-table-wrap table').forEach(tbl => {
        if (!tbl.parentElement.classList.contains('table-responsive')) {
            const wrap = document.createElement('div');
            wrap.className = 'table-responsive';
            tbl.parentElement.insertBefore(wrap, tbl);
            wrap.appendChild(tbl);
        }
    });
});

/* ══════════════════════════════════════
   PAGE TRANSITION LOADER  (admin panel)
   ══════════════════════════════════════ */
(function () {
    function buildLoader() {
        const el = document.createElement('div');
        el.id = 'page-loader';
        el.innerHTML = '<div class="pl-bar"></div>'
                     + '<div class="pl-orbit"><div class="pl-dot"></div></div>'
                     + '<div class="pl-label">Loading…</div>';
        document.body.appendChild(el);
        return el;
    }

    let loader = null;
    let hideTimer = null;

    function showLoader() {
        if (!loader) loader = buildLoader();
        clearTimeout(hideTimer);
        loader.classList.add('active');
    }

    function hideLoader() {
        if (!loader) return;
        loader.classList.remove('active');
    }

    /* Hide when page is ready */
    window.addEventListener('pageshow', hideLoader);
    document.addEventListener('DOMContentLoaded', hideLoader);

    /* Show on any navigation away */
    window.addEventListener('beforeunload', () => {
        showLoader();
        hideTimer = setTimeout(hideLoader, 6000);
    });

    /* Internal link clicks */
    document.addEventListener('click', function (e) {
        const a = e.target.closest('a');
        if (!a) return;
        const href = a.getAttribute('href');
        if (!href) return;
        if (a.target === '_blank') return;
        if (href.startsWith('#') || href.startsWith('javascript') || href.startsWith('mailto')) return;
        if (a.hostname && a.hostname !== location.hostname) return;
        showLoader();
    });

    /* Form submissions that cause full-page navigation */
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (form.dataset.ajax) return;
        showLoader();
    });
})();
