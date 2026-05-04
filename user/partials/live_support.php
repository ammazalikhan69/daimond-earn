<?php
$csrfToken = generateCsrfToken();
$currentUserId = $_SESSION['user_id'] ?? '';
?>
<style>
/* ── Live Chat FAB ─────────────────────────── */
.support-fab{
  position:fixed;bottom:calc(var(--bottom-nav-h) + 14px);right:16px;
  width:50px;height:50px;border-radius:50%;
  background:linear-gradient(135deg,#2563eb,#1d4ed8);
  color:#fff;display:flex;align-items:center;justify-content:center;
  z-index:199;box-shadow:0 4px 20px rgba(37,99,235,.6);
  cursor:pointer;border:none;transition:all .25s;
}
.support-fab:hover{transform:scale(1.08);box-shadow:0 6px 28px rgba(37,99,235,.75)}
.support-fab svg{width:22px;height:22px}
.support-badge{
  position:absolute;top:-3px;right:-3px;
  min-width:18px;height:18px;padding:0 4px;
  background:var(--danger);color:#fff;
  border-radius:9px;font-size:.65rem;font-weight:700;
  border:2px solid var(--bg-primary);
  display:none;align-items:center;justify-content:center;line-height:1;
}
/* ── Chat Panel ─────────────────────────────── */
.chat-panel{
  position:fixed;
  bottom:calc(var(--bottom-nav-h) + 70px);right:12px;
  width:300px;height:420px;
  background:var(--bg-card);
  border:1px solid rgba(255,255,255,.1);border-radius:18px;
  display:flex;flex-direction:column;overflow:hidden;
  z-index:198;box-shadow:0 16px 48px rgba(0,0,0,.7);
  transform:scale(.85) translateY(24px);
  transform-origin:bottom right;
  opacity:0;pointer-events:none;
  transition:all .28s cubic-bezier(.34,1.4,.64,1);
}
.chat-panel.open{opacity:1;pointer-events:all;transform:scale(1) translateY(0)}
@media(max-width:480px){
  .chat-panel{right:0;left:0;bottom:var(--bottom-nav-h);border-radius:18px 18px 0 0;width:100%;height:420px}
}
/* ── Chat Header ─────────────────────────────── */
.chat-header{
  display:flex;align-items:center;gap:10px;
  padding:12px 14px;
  background:linear-gradient(135deg,#1e3a8a,#2563eb);
  flex-shrink:0;
}
.chat-agent-avatar{
  width:36px;height:36px;border-radius:50%;
  background:rgba(255,255,255,.2);
  display:flex;align-items:center;justify-content:center;
  font-size:1.1rem;flex-shrink:0;
  border:2px solid rgba(255,255,255,.3);
}
.chat-agent-info{flex:1;min-width:0}
.chat-agent-name{font-size:.85rem;font-weight:700;color:#fff}
.chat-agent-status{font-size:.68rem;color:rgba(255,255,255,.75);display:flex;align-items:center;gap:4px;margin-top:1px}
.chat-status-dot{width:7px;height:7px;background:#4ade80;border-radius:50%;animation:pulse-online 2s infinite}
.chat-close{
  background:rgba(255,255,255,.15);border:none;color:#fff;
  width:28px;height:28px;border-radius:50%;cursor:pointer;
  display:flex;align-items:center;justify-content:center;
  font-size:.95rem;transition:background .18s;flex-shrink:0;
}
.chat-close:hover{background:rgba(255,255,255,.3)}
/* ── Messages area ───────────────────────────── */
.chat-messages{
  flex:1;overflow-y:auto;overflow-x:hidden;
  padding:12px 12px 4px;display:flex;flex-direction:column;gap:8px;
  scrollbar-width:none;
}
.chat-messages::-webkit-scrollbar{display:none}
.chat-welcome{
  text-align:center;padding:16px 10px;
  color:var(--text-muted);font-size:.8rem;line-height:1.6;
}
.chat-welcome .chat-wave{font-size:1.6rem;display:block;margin-bottom:6px}
.msg-bubble{
  max-width:80%;display:flex;flex-direction:column;gap:2px;
}
.msg-bubble.user{align-self:flex-end;align-items:flex-end}
.msg-bubble.admin{align-self:flex-start;align-items:flex-start}
.msg-text{
  padding:8px 12px;border-radius:14px;font-size:.82rem;line-height:1.5;word-break:break-word;
}
.msg-bubble.user .msg-text{
  background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;
  border-bottom-right-radius:4px;
}
.msg-bubble.admin .msg-text{
  background:rgba(255,255,255,.08);color:var(--text-light);
  border-bottom-left-radius:4px;border:1px solid rgba(255,255,255,.07);
}
.msg-time{font-size:.62rem;color:var(--text-muted);padding:0 4px}
.chat-typing{
  display:none;align-items:center;gap:5px;padding:4px 0;
  font-size:.72rem;color:var(--text-muted);
}
.chat-typing.show{display:flex}
.typing-dot{
  width:5px;height:5px;background:var(--text-muted);border-radius:50%;
  animation:typing-bounce .8s infinite;
}
.typing-dot:nth-child(2){animation-delay:.15s}
.typing-dot:nth-child(3){animation-delay:.3s}
@keyframes typing-bounce{0%,80%,100%{transform:translateY(0)}40%{transform:translateY(-5px)}}
/* ── Chat Input ──────────────────────────────── */
.chat-input-area{
  display:flex;align-items:center;gap:8px;
  padding:10px 12px;border-top:1px solid rgba(255,255,255,.06);
  flex-shrink:0;background:var(--bg-card);
}
#chat-input{
  flex:1;background:rgba(255,255,255,.07);border:1.5px solid rgba(255,255,255,.1);
  border-radius:20px;color:var(--text-white);padding:8px 14px;
  font-size:.82rem;font-family:inherit;transition:border-color .2s;
  resize:none;outline:none;line-height:1.4;
}
#chat-input:focus{border-color:rgba(37,99,235,.6);background:rgba(37,99,235,.1)}
#chat-input::placeholder{color:var(--text-muted)}
#chat-send-btn{
  width:36px;height:36px;border-radius:50%;flex-shrink:0;
  background:linear-gradient(135deg,#2563eb,#1d4ed8);
  color:#fff;border:none;cursor:pointer;
  display:flex;align-items:center;justify-content:center;
  transition:all .18s;box-shadow:0 2px 10px rgba(37,99,235,.5);
}
#chat-send-btn:hover{transform:scale(1.08)}
#chat-send-btn:disabled{opacity:.4;cursor:not-allowed;transform:none}
/* ── Resolved notice ─────────────────────────── */
.chat-resolved-notice{
  text-align:center;padding:8px 14px;
  font-size:.72rem;color:var(--success);
  border-top:1px solid rgba(255,255,255,.05);
  background:rgba(16,185,129,.07);
}
</style>

<!-- Chat Panel -->
<div class="chat-panel" id="chat-panel">
  <!-- Header -->
  <div class="chat-header">
    <div class="chat-agent-avatar">🛡️</div>
    <div class="chat-agent-info">
      <div class="chat-agent-name">Support Team</div>
      <div class="chat-agent-status"><span class="chat-status-dot"></span> Online – usually fast</div>
    </div>
    <button class="chat-close" onclick="toggleChat()">✕</button>
  </div>

  <!-- Messages -->
  <div class="chat-messages" id="chat-messages">
    <div class="chat-welcome" id="chat-welcome">
      <span class="chat-wave">👋</span>
      Hi <strong><?= sanitize($_SESSION['username'] ?? 'there') ?></strong>! How can we help you today?<br>
      <span style="font-size:.72rem;margin-top:4px;display:inline-block;opacity:.7;">Type a message below to start chatting.</span>
    </div>
  </div>

  <!-- Typing indicator -->
  <div class="chat-typing" id="chat-typing">
    <div class="typing-dot"></div><div class="typing-dot"></div><div class="typing-dot"></div>
    <span>Support is typing…</span>
  </div>

  <!-- Resolved notice (shown when status = resolved) -->
  <div class="chat-resolved-notice" id="chat-resolved-notice" style="display:none">
    ✓ This chat has been resolved. You can still send a new message.
  </div>

  <!-- Input -->
  <div class="chat-input-area">
    <input type="text" id="chat-input" placeholder="Type a message…" maxlength="500" autocomplete="off">
    <button id="chat-send-btn" onclick="sendChatMessage()">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
    </button>
  </div>
</div>

<script>
(function() {
  let chatOpen    = false;
  let lastMsgTime = '';
  let pollTimer   = null;
  let unreadCount = 0;
  let chatStatus  = null;
  let prevTotal   = 0;

  window.toggleChat = function() {
    chatOpen = !chatOpen;
    const panel = document.getElementById('chat-panel');
    if (panel) panel.classList.toggle('open', chatOpen);
    if (chatOpen) {
      clearBadge();
      scrollToBottom();
      // Load existing messages on first open
      if (lastMsgTime === '') fetchMessages(true);
      startPolling();
    } else {
      stopPolling();
    }
  };

  function scrollToBottom() {
    const msgs = document.getElementById('chat-messages');
    if (msgs) msgs.scrollTop = msgs.scrollHeight;
  }

  function startPolling() {
    stopPolling();
    pollTimer = setInterval(() => fetchMessages(false), 3000);
  }
  function stopPolling() {
    if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
  }

  function clearBadge() {
    unreadCount = 0;
    const badge = document.getElementById('chat-badge');
    if (badge) badge.style.display = 'none';
  }
  function showBadge(n) {
    const badge = document.getElementById('chat-badge');
    if (badge) {
      badge.textContent = n > 9 ? '9+' : n;
      badge.style.display = 'flex';
    }
  }

  function timeStr(ts) {
    if (!ts) return '';
    const d = new Date(ts.replace(' ', 'T'));
    return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }

  function renderMessage(msg, append) {
    const welcome = document.getElementById('chat-welcome');
    if (welcome) welcome.style.display = 'none';

    const container = document.getElementById('chat-messages');
    if (!container) return;

    const bubble = document.createElement('div');
    bubble.className = 'msg-bubble ' + msg.sender;
    bubble.dataset.id = msg.id;

    const text = document.createElement('div');
    text.className = 'msg-text';
    text.textContent = msg.text;

    const time = document.createElement('div');
    time.className = 'msg-time';
    time.textContent = timeStr(msg.created_at);

    bubble.appendChild(text);
    bubble.appendChild(time);
    container.appendChild(bubble);

    if (msg.created_at > lastMsgTime) lastMsgTime = msg.created_at;
  }

  function fetchMessages(initial) {
    const url = '/user/chat_get.php' + ((!initial && lastMsgTime) ? '?after=' + encodeURIComponent(lastMsgTime) : '');
    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(r => r.json())
      .then(data => {
        if (!data.ok) return;

        // On initial load, render all messages
        if (initial && data.total > 0) {
          // Fetch all without after filter
          fetch('/user/chat_get.php', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(d => {
              if (d.ok && d.messages && d.messages.length) {
                d.messages.forEach(m => renderMessage(m));
                scrollToBottom();
                // Set lastMsgTime to latest
                lastMsgTime = d.messages[d.messages.length - 1].created_at;
              }
            });
          return;
        }

        if (data.messages && data.messages.length) {
          data.messages.forEach(msg => {
            // Only add if not already rendered
            const existing = document.querySelector('.msg-bubble[data-id="' + msg.id + '"]');
            if (!existing) {
              renderMessage(msg);
              if (msg.sender === 'admin' && !chatOpen) {
                unreadCount++;
                showBadge(unreadCount);
              }
            }
          });
          scrollToBottom();
        }

        // Handle status
        if (data.status === 'resolved') {
          const notice = document.getElementById('chat-resolved-notice');
          if (notice) notice.style.display = 'block';
        } else {
          const notice = document.getElementById('chat-resolved-notice');
          if (notice) notice.style.display = 'none';
        }
      })
      .catch(() => {});
  }

  window.sendChatMessage = function() {
    const input = document.getElementById('chat-input');
    const btn   = document.getElementById('chat-send-btn');
    if (!input || !btn) return;
    const text = input.value.trim();
    if (!text) return;

    btn.disabled = true;
    input.disabled = true;

    const csrf = document.querySelector('meta[name="csrf-token"]');
    fetch('/user/chat_send.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-Token': csrf ? csrf.content : '',
      },
      body: JSON.stringify({ text }),
    })
    .then(r => r.json())
    .then(data => {
      if (data.ok) {
        input.value = '';
        renderMessage(data.message);
        scrollToBottom();
      }
    })
    .catch(() => {})
    .finally(() => {
      btn.disabled  = false;
      input.disabled = false;
      input.focus();
    });
  };

  // Send on Enter
  document.addEventListener('keydown', function(e) {
    const input = document.getElementById('chat-input');
    if (e.target === input && e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      window.sendChatMessage();
    }
  });

  // Close panel if clicked outside
  document.addEventListener('click', function(e) {
    const panel = document.getElementById('chat-panel');
    const fab   = document.getElementById('support-fab');
    if (chatOpen && panel && !panel.contains(e.target) && fab && !fab.contains(e.target)) {
      chatOpen = false;
      panel.classList.remove('open');
      stopPolling();
    }
  });

  // Poll even when closed (to show unread badge)
  setInterval(() => {
    if (!chatOpen && lastMsgTime !== '') fetchMessages(false);
  }, 10000);

})();
</script>
