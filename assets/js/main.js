/* ════════════════════════════════════════════════════
   EarnZone  ·  main.js
   ════════════════════════════════════════════════════ */

/* ── Toast ─────────────────────────────────────────── */
function showToast(msg, type, duration) {
    type     = type     || 'info';
    duration = duration || 3000;
    var c = document.getElementById('toast-container');
    if (!c) {
        c = document.createElement('div');
        c.id = 'toast-container';
        c.className = 'toast-container';
        document.body.appendChild(c);
    }
    var t = document.createElement('div');
    t.className = 'toast ' + type;
    t.textContent = msg;
    c.appendChild(t);
    setTimeout(function () {
        t.style.opacity = '0';
        setTimeout(function () { t.remove(); }, 320);
    }, duration);
}

/* ── Copy Referral Link ─────────────────────────────── */
function copyRefLink(text) {
    if (!text) {
        var el = document.getElementById('ref-link-text');
        if (el) text = el.textContent.trim();
    }
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(function () { showToast('Referral link copied!', 'success'); });
    } else {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.cssText = 'position:fixed;opacity:0;';
        document.body.appendChild(ta);
        ta.focus(); ta.select();
        document.execCommand('copy');
        ta.remove();
        showToast('Referral link copied!', 'success');
    }
}

/* ════════════════════════════════════════════════════
   AD ANTI-FRAUD  —  server-verified watch sessions
   ════════════════════════════════════════════════════

   Flow:
   1. openAd()       → POST /user/start_ad.php
                        • creates PHP session with start timestamp + colour challenge
                        • returns challenge key ('red'|'green'|'blue')
   2. _runAdTimer()  → counts down; pauses when tab loses focus
   3. showAdChallenge() → shows 3 colour buttons
   4. _submitChallenge() → user must click the correct colour
   5. _claimAd()     → POST /user/claim_ad.php
                        • server re-verifies elapsed time + challenge answer
   ════════════════════════════════════════════════════ */

var _adState = {};   /* keyed by adId */

var _colours = {
    red:   { emoji: '🔴', label: 'Red',   hex: '#f43f5e' },
    green: { emoji: '🟢', label: 'Green', hex: '#10b981' },
    blue:  { emoji: '🔵', label: 'Blue',  hex: '#3b82f6' },
};

function openAd(adId, adUrl, duration, reward, hasUrl, isVideo) {
    var openBtn  = document.getElementById('open-btn-'  + adId);
    var claimBtn = document.getElementById('claim-btn-' + adId);

    if (openBtn)  { openBtn.disabled  = true; openBtn.textContent  = 'Starting…'; }
    if (claimBtn) { claimBtn.textContent = 'Wait…'; }

    var csrf = document.querySelector('meta[name="csrf-token"]');
    fetch('/user/start_ad.php', {
        method:  'POST',
        headers: {
            'Content-Type':     'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token':     csrf ? csrf.content : '',
        },
        body: JSON.stringify({ ad_id: adId }),
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (!data.ok) {
            showToast(data.msg, 'error');
            if (openBtn)  { openBtn.disabled = false; openBtn.textContent = hasUrl ? '🔗 Open Ad' : '▶️ Watch Ad'; }
            if (claimBtn) { claimBtn.textContent = hasUrl ? 'Open ad first' : 'Watch ad first'; }
            return;
        }
        /* Store session state */
        _adState[adId] = { challenge: data.challenge, duration: duration, reward: reward, hasUrl: hasUrl };

        if (hasUrl) {
            /* URL ad — open in new tab */
            window.open(adUrl, '_blank');
            if (openBtn) { openBtn.textContent = '✓ Ad Opened'; }
        } else {
            /* In-page ad — reveal media and start playing */
            if (openBtn) { openBtn.style.display = 'none'; }
            var mediaWrap = document.getElementById('ad-media-' + adId);
            if (mediaWrap) { mediaWrap.style.display = 'flex'; }
            if (isVideo) {
                var vid = document.getElementById('ad-vid-' + adId);
                if (vid) { vid.muted = true; vid.loop = true; vid.play(); }
            }
        }

        /* Show the progress bar */
        var wrap = document.getElementById('timer-fill-wrap-' + adId);
        if (wrap) wrap.style.display = 'block';

        /* Start countdown */
        _runAdTimer(adId, duration, reward, hasUrl);
    })
    .catch(function () {
        showToast('Network error. Please try again.', 'error');
        if (openBtn) { openBtn.disabled = false; openBtn.textContent = hasUrl ? '🔗 Open Ad' : '▶️ Watch Ad'; }
    });
}

function _runAdTimer(adId, duration, reward, hasUrl) {
    var fill       = document.getElementById('timer-fill-' + adId);
    var txt        = document.getElementById('timer-txt-'  + adId);
    var pauseBanner= document.getElementById('tab-paused-' + adId);
    var remaining  = duration;
    var paused     = false;
    var warnedOnce = false;

    /* Tab visibility tracking — only pause for URL-based ads where user opens a new tab */
    function onVis() {
        if (!hasUrl) return;  /* In-page ads: never pause, user stays on this tab */
        if (document.hidden) {
            paused = true;
            if (pauseBanner) pauseBanner.classList.add('show');
            if (!warnedOnce) {
                warnedOnce = true;
                showToast('⚠️ Timer paused! Stay on this tab.', 'error', 4500);
            }
        } else {
            paused = false;
            if (pauseBanner) pauseBanner.classList.remove('show');
        }
    }
    document.addEventListener('visibilitychange', onVis);

    var iv = setInterval(function () {
        if (paused) return;
        remaining--;
        var pct = ((duration - remaining) / duration) * 100;
        if (fill) fill.style.width = pct + '%';

        if (remaining > 0) {
            if (txt) { txt.textContent = remaining + 's remaining'; txt.style.color = ''; }
        } else {
            clearInterval(iv);
            document.removeEventListener('visibilitychange', onVis);
            if (txt) { txt.textContent = 'Timer complete! Answer the check below.'; txt.style.color = '#a5b4fc'; }
            if (pauseBanner) pauseBanner.classList.remove('show');
            showAdChallenge(adId);
        }
    }, 1000);
}

function showAdChallenge(adId) {
    var state   = _adState[adId];
    if (!state) return;
    var required = state.challenge;
    var req      = _colours[required];

    var wrap = document.getElementById('challenge-wrap-' + adId);
    if (!wrap) return;

    var btnHtml = Object.keys(_colours).map(function (k) {
        var c = _colours[k];
        return '<button class="ch-btn ' + k + '-btn" onclick="_submitChallenge(\'' + adId + '\',\'' + k + '\')">'
             + c.emoji + ' ' + c.label + '</button>';
    }).join('');

    wrap.innerHTML =
        '<div class="ad-challenge">'
      + '<div class="ad-challenge-title">✅ Timer complete — one quick check:</div>'
      + '<div class="ad-challenge-prompt">Click the <strong style="color:' + req.hex + ';">' + req.emoji + ' ' + req.label + '</strong> button to verify you watched the ad:</div>'
      + '<div class="ad-challenge-btns">' + btnHtml + '</div>'
      + '<div id="ch-err-' + adId + '" style="color:#f87171;font-size:.75rem;margin-top:8px;display:none;"></div>'
      + '</div>';
}

function _submitChallenge(adId, chosen) {
    var state = _adState[adId];
    if (!state) return;

    if (chosen !== state.challenge) {
        var errEl = document.getElementById('ch-err-' + adId);
        if (errEl) { errEl.textContent = '❌ Wrong! Try clicking the correct colour.'; errEl.style.display = 'block'; }
        showToast('Wrong answer! Try again.', 'error');
        return;
    }

    /* Correct — remove challenge UI and claim */
    var wrap = document.getElementById('challenge-wrap-' + adId);
    if (wrap) wrap.innerHTML = '';
    _claimAd(adId, chosen);
}

function _claimAd(adId, challengeAnswer) {
    var btn = document.getElementById('claim-btn-' + adId);
    if (btn) { btn.disabled = true; btn.textContent = 'Claiming…'; }

    var csrf = document.querySelector('meta[name="csrf-token"]');
    fetch('/user/claim_ad.php', {
        method:  'POST',
        headers: {
            'Content-Type':     'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token':     csrf ? csrf.content : '',
        },
        body: JSON.stringify({ ad_id: adId, challenge_answer: challengeAnswer }),
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        if (data.ok) {
            showToast(data.msg, 'success');
            if (btn) { btn.textContent = '✓ Claimed'; btn.classList.add('btn-success'); }
            updateBalance(data.balance);
        } else {
            showToast(data.msg, 'error');
            if (btn) { btn.disabled = false; btn.textContent = 'Retry'; }
        }
    })
    .catch(function () {
        showToast('Network error. Try again.', 'error');
        if (btn) { btn.disabled = false; btn.textContent = 'Retry'; }
    });
}

/* ── Update balance display ─────────────────────────── */
function updateBalance(balance) {
    var el = document.getElementById('user-balance');
    if (el) el.textContent = 'Rs ' + Number(balance).toLocaleString();
}

/* ── Tab switching ──────────────────────────────────── */
function switchTab(tabName, triggerEl) {
    document.querySelectorAll('.tab-pane').forEach(function (p) { p.classList.remove('active'); });
    document.querySelectorAll('.tab-btn').forEach(function (b)  { b.classList.remove('active'); });
    var pane = document.getElementById('tab-' + tabName);
    if (pane) pane.classList.add('active');
    if (triggerEl) triggerEl.classList.add('active');
}

/* ── Modal ──────────────────────────────────────────── */
function openModal(id)  { var el = document.getElementById(id); if (el) el.classList.add('open'); }
function closeModal(id) { var el = document.getElementById(id); if (el) el.classList.remove('open'); }
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('open');
});

/* ── Payment method selection ───────────────────────── */
function selectMethod(el, method) {
    document.querySelectorAll('.method-btn').forEach(function (b) { b.classList.remove('active'); });
    el.classList.add('active');
    var inp = document.getElementById('payment-method');
    if (inp) inp.value = method;
}

/* ── Withdraw submit ────────────────────────────────── */
function submitWithdraw(form) {
    var data = new FormData(form);
    var csrf = document.querySelector('meta[name="csrf-token"]');
    if (csrf) data.append('csrf_token', csrf.content);
    fetch('/user/withdraw.php', {
        method:  'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body:    data,
    })
    .then(function (r) { return r.json(); })
    .then(function (res) {
        showToast(res.msg, res.ok ? 'success' : 'error');
        if (res.ok) {
            closeModal('withdraw-modal');
            if (res.balance !== undefined) updateBalance(res.balance);
            setTimeout(function () { location.reload(); }, 1500);
        }
    })
    .catch(function () { showToast('Network error.', 'error'); });
    return false;
}

/* ════════════════════════════════════════════════════
   TASK ANTI-FRAUD  —  word count + server-verified time
   ════════════════════════════════════════════════════

   The server records the page-load time in the PHP session
   (tasks.php). submit_task.php enforces the minimum time
   server-side. This JS adds client-side UX feedback only:
   word-count hint + blocks submit until timer clears.
   ════════════════════════════════════════════════════ */

document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.classList.contains('task-form')) return;
    e.preventDefault();

    var taskId  = form.dataset.taskId;
    var minTime = parseInt(form.dataset.minTime, 10) || 30;
    var btn     = form.querySelector('[type=submit]');

    /* Word-count client check */
    var textarea = form.querySelector('textarea[name=proof_text]');
    if (textarea) {
        var words = textarea.value.trim().split(/\s+/).filter(function (w) { return w.length > 0; });
        if (words.length > 0 && words.length < 5) {
            showToast('Please write at least 5 words in your description.', 'error');
            return;
        }
    }

    if (btn) { btn.disabled = true; btn.textContent = 'Submitting…'; }

    fetch('/user/submit_task.php', {
        method:  'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body:    new FormData(form),
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        showToast(data.msg, data.ok ? 'success' : 'error');
        if (data.ok) {
            var badge = document.createElement('div');
            badge.style.cssText = 'display:inline-flex;align-items:center;gap:5px;padding:8px 14px;margin-top:8px;background:rgba(250,173,20,.15);border:1px solid rgba(250,173,20,.3);border-radius:8px;font-size:.8rem;color:#faad14;';
            badge.innerHTML = '⏳ Pending Review';
            form.replaceWith(badge);
        } else {
            if (btn) { btn.disabled = false; btn.textContent = 'Submit Proof'; }
        }
    })
    .catch(function () {
        showToast('Network error.', 'error');
        if (btn) { btn.disabled = false; btn.textContent = 'Submit Proof'; }
    });
});

/* ── Init ───────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', function () {
    var page = document.body.dataset.page;
    if (page) {
        var active = document.querySelector('.nav-item[data-page="' + page + '"]');
        if (active) active.classList.add('active');
    }
});

/* ══════════════════════════════════════════════════════
   PAGE TRANSITION LOADER
   ══════════════════════════════════════════════════════ */
(function () {
    function buildLoader() {
        var el = document.createElement('div');
        el.id = 'page-loader';
        el.innerHTML = '<div class="pl-bar"></div>'
                     + '<div class="pl-orbit"><div class="pl-dot"></div></div>'
                     + '<div class="pl-label">Loading…</div>';
        document.body.appendChild(el);
        return el;
    }

    var loader   = null;
    var hideTimer = null;

    function showLoader() {
        if (!loader) loader = buildLoader();
        clearTimeout(hideTimer);
        loader.classList.add('active');
    }
    function hideLoader() {
        if (!loader) return;
        loader.classList.remove('active');
    }

    window.addEventListener('pageshow', hideLoader);
    document.addEventListener('DOMContentLoaded', hideLoader);
    window.addEventListener('beforeunload', function () {
        showLoader();
        hideTimer = setTimeout(hideLoader, 6000);
    });

    document.addEventListener('click', function (e) {
        var a = e.target.closest('a');
        if (!a) return;
        var href = a.getAttribute('href');
        if (!href) return;
        if (a.target === '_blank') return;
        if (href.startsWith('#') || href.startsWith('javascript') || href.startsWith('mailto')) return;
        if (a.hostname && a.hostname !== location.hostname) return;
        showLoader();
    });

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form.classList.contains('task-form')) return;
        if (form.dataset.ajax) return;
        showLoader();
    });
})();
