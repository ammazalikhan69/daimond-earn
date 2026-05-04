<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();
$user  = currentUser();
$csrf  = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Live Support – <?= SITE_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<meta name="csrf-token" content="<?= sanitize($csrf) ?>">
<style>
.support-chat-wrap {
  display:flex;flex-direction:column;
  height:calc(100dvh - 56px - var(--bottom-nav-h, 65px));
  overflow:hidden;
}
.support-chat-header {
  display:flex;align-items:center;gap:12px;
  padding:12px 16px;flex-shrink:0;
  background:linear-gradient(135deg,#1e3a8a,#2563eb);
}
.support-agent-avatar {
  width:42px;height:42px;border-radius:50%;
  background:rgba(255,255,255,.2);
  display:flex;align-items:center;justify-content:center;
  font-size:1.3rem;border:2px solid rgba(255,255,255,.35);flex-shrink:0;
}
.support-agent-info { flex:1;min-width:0; }
.support-agent-name { font-size:.95rem;font-weight:700;color:#fff; }
.support-agent-status {
  font-size:.72rem;color:rgba(255,255,255,.8);
  display:flex;align-items:center;gap:5px;margin-top:2px;
}
.support-status-dot {
  width:7px;height:7px;background:#4ade80;border-radius:50%;
  animation:pulse-online 2s infinite;flex-shrink:0;
}
@keyframes pulse-online{0%,100%{opacity:1}50%{opacity:.5}}

.support-messages {
  flex:1;overflow-y:auto;overflow-x:hidden;
  padding:14px 14px 6px;display:flex;flex-direction:column;gap:10px;
  scrollbar-width:thin;scrollbar-color:rgba(255,255,255,.1) transparent;
}
.support-messages::-webkit-scrollbar{width:4px}
.support-messages::-webkit-scrollbar-thumb{background:rgba(255,255,255,.12);border-radius:4px}

.support-welcome {
  text-align:center;padding:20px 16px;
  color:var(--text-muted);font-size:.83rem;line-height:1.7;
  background:rgba(255,255,255,.03);border-radius:12px;border:1px solid rgba(255,255,255,.06);
}
.support-welcome .wave { font-size:1.8rem;display:block;margin-bottom:8px; }

.msg-bubble { max-width:80%;display:flex;flex-direction:column;gap:3px; }
.msg-bubble.user  { align-self:flex-end;align-items:flex-end; }
.msg-bubble.admin { align-self:flex-start;align-items:flex-start; }
.msg-text {
  padding:9px 14px;border-radius:16px;font-size:.84rem;line-height:1.5;word-break:break-word;
}
.msg-bubble.user  .msg-text {
  background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;
  border-bottom-right-radius:4px;
}
.msg-bubble.admin .msg-text {
  background:rgba(255,255,255,.09);color:var(--text-light);
  border-bottom-left-radius:4px;border:1px solid rgba(255,255,255,.08);
}
.msg-time { font-size:.65rem;color:var(--text-muted);padding:0 4px; }

.support-typing {
  display:none;align-items:center;gap:6px;padding:4px 14px;
  font-size:.74rem;color:var(--text-muted);flex-shrink:0;
}
.support-typing.show { display:flex; }
.typing-dot {
  width:5px;height:5px;background:var(--text-muted);border-radius:50%;
  animation:typing-bounce .8s infinite;
}
.typing-dot:nth-child(2){animation-delay:.15s}
.typing-dot:nth-child(3){animation-delay:.3s}
@keyframes typing-bounce{0%,80%,100%{transform:translateY(0)}40%{transform:translateY(-5px)}}

.support-resolved {
  text-align:center;padding:8px 16px;flex-shrink:0;
  font-size:.74rem;color:var(--success);
  border-top:1px solid rgba(255,255,255,.05);
  background:rgba(16,185,129,.08);display:none;
}
.support-input-area {
  display:flex;align-items:center;gap:8px;
  padding:10px 14px;flex-shrink:0;
  border-top:1px solid rgba(255,255,255,.07);
  background:var(--bg-card);
}
#support-input {
  flex:1;background:rgba(255,255,255,.07);border:1.5px solid rgba(255,255,255,.1);
  border-radius:22px;color:var(--text-white);padding:9px 16px;
  font-size:.84rem;font-family:inherit;outline:none;resize:none;line-height:1.4;
  transition:border-color .2s;
}
#support-input:focus { border-color:rgba(37,99,235,.6);background:rgba(37,99,235,.08); }
#support-input::placeholder { color:var(--text-muted); }
#support-send-btn {
  width:40px;height:40px;border-radius:50%;flex-shrink:0;
  background:linear-gradient(135deg,#2563eb,#1d4ed8);
  color:#fff;border:none;cursor:pointer;
  display:flex;align-items:center;justify-content:center;
  transition:all .18s;box-shadow:0 2px 12px rgba(37,99,235,.5);
}
#support-send-btn:hover  { transform:scale(1.08); }
#support-send-btn:disabled { opacity:.4;cursor:not-allowed;transform:none; }
</style>
</head>
<body data-page="support">
<div class="page-wrapper" style="display:flex;flex-direction:column;height:100dvh;overflow:hidden;">

  <!-- Page Header -->
  <div class="page-header" style="flex-shrink:0;">
    <a href="/dashboard.php" class="back-btn">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><path d="M15 18l-6-6 6-6"/></svg>
    </a>
    <h1>💬 Live Support</h1>
  </div>

  <!-- Chat Wrapper -->
  <div class="support-chat-wrap">

    <!-- Chat Header -->
    <div class="support-chat-header">
      <div class="support-agent-avatar">🛡️</div>
      <div class="support-agent-info">
        <div class="support-agent-name">Support Team</div>
        <div class="support-agent-status">
          <span class="support-status-dot"></span>
          Online – usually replies within minutes
        </div>
      </div>
    </div>

    <!-- Messages -->
    <div class="support-messages" id="support-messages">
      <div class="support-welcome" id="support-welcome">
        <span class="wave">👋</span>
        Hi <strong><?= sanitize($user['username']) ?></strong>! How can we help you?<br>
        <span style="font-size:.75rem;opacity:.7;">Type a message below to start a conversation.</span>
      </div>
    </div>

    <!-- Typing indicator -->
    <div class="support-typing" id="support-typing">
      <div class="typing-dot"></div><div class="typing-dot"></div><div class="typing-dot"></div>
      <span>Support is typing…</span>
    </div>

    <!-- Resolved notice -->
    <div class="support-resolved" id="support-resolved">
      ✓ This chat has been resolved. Send a new message to reopen.
    </div>

    <!-- Input Area -->
    <div class="support-input-area">
      <input type="text" id="support-input" placeholder="Type your message…"
             maxlength="500" autocomplete="off">
      <button id="support-send-btn" onclick="supportSend()">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
      </button>
    </div>
  </div>

</div>

<?php include __DIR__ . '/partials/bottom_nav.php'; ?>
<script src="/assets/js/main.js"></script>
<script>
(function(){
  let lastMsgTime = '';
  let pollTimer   = null;
  let unreadCount = 0;

  function timeStr(ts) {
    if (!ts) return '';
    const d = new Date(ts.replace(' ','T'));
    return d.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});
  }

  function scrollBottom() {
    const el = document.getElementById('support-messages');
    if (el) el.scrollTop = el.scrollHeight;
  }

  function renderMsg(msg) {
    const welcome = document.getElementById('support-welcome');
    if (welcome) welcome.style.display = 'none';

    const cont = document.getElementById('support-messages');
    if (!cont) return;
    if (document.querySelector('.msg-bubble[data-id="'+msg.id+'"]')) return;

    const wrap = document.createElement('div');
    wrap.className = 'msg-bubble ' + msg.sender;
    wrap.dataset.id = msg.id;

    const txt = document.createElement('div');
    txt.className = 'msg-text';
    txt.textContent = msg.text;

    const tm = document.createElement('div');
    tm.className = 'msg-time';
    tm.textContent = timeStr(msg.created_at);

    wrap.appendChild(txt);
    wrap.appendChild(tm);
    cont.appendChild(wrap);
    if (msg.created_at > lastMsgTime) lastMsgTime = msg.created_at;
  }

  function fetchMsgs(initial) {
    const url = '/user/chat_get.php' + (!initial && lastMsgTime ? '?after='+encodeURIComponent(lastMsgTime) : '');
    fetch(url, {headers:{'X-Requested-With':'XMLHttpRequest'}})
      .then(r=>r.json())
      .then(data=>{
        if (!data.ok) return;
        if (initial && data.total > 0) {
          fetch('/user/chat_get.php',{headers:{'X-Requested-With':'XMLHttpRequest'}})
            .then(r=>r.json())
            .then(d=>{
              if (d.ok && d.messages && d.messages.length) {
                d.messages.forEach(renderMsg);
                lastMsgTime = d.messages[d.messages.length-1].created_at;
                scrollBottom();
              }
            });
          return;
        }
        if (data.messages && data.messages.length) {
          data.messages.forEach(renderMsg);
          scrollBottom();
        }
        const resolved = document.getElementById('support-resolved');
        if (resolved) resolved.style.display = data.status === 'resolved' ? 'block' : 'none';
      }).catch(()=>{});
  }

  window.supportSend = function() {
    const inp = document.getElementById('support-input');
    const btn = document.getElementById('support-send-btn');
    if (!inp || !btn) return;
    const text = inp.value.trim();
    if (!text) return;
    btn.disabled = true; inp.disabled = true;
    const csrf = document.querySelector('meta[name="csrf-token"]');
    fetch('/user/chat_send.php',{
      method:'POST',
      headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-Token':csrf?csrf.content:''},
      body:JSON.stringify({text})
    })
    .then(r=>r.json())
    .then(d=>{ if (d.ok){ inp.value=''; renderMsg(d.message); scrollBottom(); } })
    .catch(()=>{})
    .finally(()=>{ btn.disabled=false; inp.disabled=false; inp.focus(); });
  };

  document.addEventListener('keydown', function(e){
    const inp = document.getElementById('support-input');
    if (e.target === inp && e.key === 'Enter' && !e.shiftKey){ e.preventDefault(); supportSend(); }
  });

  // Start polling
  fetchMsgs(true);
  pollTimer = setInterval(()=>fetchMsgs(false), 3000);
})();
</script>
</body>
</html>
