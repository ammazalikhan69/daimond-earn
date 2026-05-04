<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$chats = readJson('chats');
usort($chats, fn($a, $b) => $b['updated_at'] <=> $a['updated_at']);

$totalUnread = array_sum(array_map(fn($c) => $c['unread_admin'] ?? 0, $chats));
$openCount   = count(array_filter($chats, fn($c) => $c['status'] === 'open'));

$selectedId  = sanitizeInput($_GET['id'] ?? '');
$selectedChat = null;
if ($selectedId) {
    foreach ($chats as $c) {
        if ($c['id'] === $selectedId) { $selectedChat = $c; break; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Live Chat – <?= SITE_NAME ?></title>
<link rel="stylesheet" href="/assets/css/admin.css">
<meta name="csrf-token" content="<?= sanitize(generateCsrfToken()) ?>">
<style>
.chat-layout{display:grid;grid-template-columns:280px 1fr;gap:0;height:calc(100vh - 56px);overflow:hidden}
.chat-list-pane{
  border-right:1px solid var(--admin-border);overflow-y:auto;
  background:var(--admin-sidebar-bg);
}
.chat-list-header{padding:14px 16px;border-bottom:1px solid var(--admin-border);font-weight:700;font-size:.9rem;display:flex;align-items:center;justify-content:space-between;flex-shrink:0;position:sticky;top:0;background:var(--admin-sidebar-bg);z-index:2}
.chat-thread{
  padding:12px 16px;border-bottom:1px solid rgba(255,255,255,.04);cursor:pointer;
  transition:background .15s;display:block;
}
.chat-thread:hover{background:rgba(255,255,255,.04)}
.chat-thread.active{background:rgba(37,99,235,.14);border-left:3px solid var(--admin-accent)}
.ct-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:3px}
.ct-username{font-size:.84rem;font-weight:700;color:var(--admin-text)}
.ct-time{font-size:.67rem;color:var(--admin-muted)}
.ct-preview{font-size:.76rem;color:var(--admin-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ct-meta{display:flex;align-items:center;gap:6px;margin-top:4px}
.unread-dot{
  min-width:18px;height:18px;padding:0 5px;border-radius:9px;
  background:var(--admin-accent);color:#fff;font-size:.62rem;font-weight:700;
  display:inline-flex;align-items:center;justify-content:center;
}
/* Right pane */
.chat-detail-pane{display:flex;flex-direction:column;height:100%;overflow:hidden;background:var(--admin-bg)}
.chat-detail-header{
  padding:14px 20px;border-bottom:1px solid var(--admin-border);
  display:flex;align-items:center;justify-content:space-between;
  background:var(--admin-sidebar-bg);flex-shrink:0;
}
.chat-detail-header h3{font-size:.95rem;font-weight:700}
.chat-detail-meta{font-size:.75rem;color:var(--admin-muted);margin-top:2px}
.chat-detail-actions{display:flex;gap:8px}
/* Messages in admin */
.admin-chat-messages{
  flex:1;overflow-y:auto;overflow-x:hidden;
  padding:16px;display:flex;flex-direction:column;gap:10px;
  scrollbar-width:none;
}
.admin-chat-messages::-webkit-scrollbar{display:none}
.amsg-bubble{max-width:75%;display:flex;flex-direction:column;gap:2px}
.amsg-bubble.user{align-self:flex-start}
.amsg-bubble.admin{align-self:flex-end}
.amsg-text{padding:10px 14px;border-radius:14px;font-size:.84rem;line-height:1.55;word-break:break-word}
.amsg-bubble.user .amsg-text{background:rgba(255,255,255,.07);color:var(--admin-text);border-bottom-left-radius:4px;border:1px solid rgba(255,255,255,.06)}
.amsg-bubble.admin .amsg-text{background:linear-gradient(135deg,#1e3a8a,#2563eb);color:#fff;border-bottom-right-radius:4px}
.amsg-meta{font-size:.65rem;color:var(--admin-muted);padding:0 4px;display:flex;align-items:center;gap:6px}
.amsg-sender{font-weight:600}
/* Reply area */
.chat-reply-area{
  padding:14px 20px;border-top:1px solid var(--admin-border);
  background:var(--admin-sidebar-bg);flex-shrink:0;
}
.reply-row{display:flex;gap:10px;align-items:flex-end}
#admin-reply-input{
  flex:1;background:rgba(255,255,255,.06);border:1.5px solid var(--admin-border);
  border-radius:12px;color:var(--admin-text);padding:10px 14px;
  font-size:.85rem;font-family:inherit;resize:none;outline:none;
  transition:border-color .2s;min-height:44px;max-height:120px;line-height:1.5;
}
#admin-reply-input:focus{border-color:var(--admin-accent);background:rgba(37,99,235,.08)}
#admin-reply-input::placeholder{color:var(--admin-muted)}
/* Empty state */
.chat-empty{
  flex:1;display:flex;flex-direction:column;
  align-items:center;justify-content:center;
  color:var(--admin-muted);gap:10px;
}
.chat-empty svg{opacity:.3}
/* Mobile */
@media(max-width:768px){
  .chat-layout{grid-template-columns:1fr;height:auto}
  .chat-detail-pane{min-height:500px}
}
</style>
</head>
<body>
<div class="admin-layout">
<?php include __DIR__ . '/partials/sidebar.php'; ?>
<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:10px;">
      <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
      <h1>Live Chat
        <?php if ($totalUnread > 0): ?>
        <span class="badge badge-danger" style="font-size:.7rem;margin-left:6px;vertical-align:middle;"><?= $totalUnread ?> unread</span>
        <?php endif; ?>
      </h1>
    </div>
    <div class="topbar-actions">
      <span style="font-size:.8rem;color:var(--admin-muted);"><?= $openCount ?> open conversation<?= $openCount!=1?'s':'' ?></span>
    </div>
  </div>

  <div class="chat-layout">

    <!-- LEFT: Conversation list -->
    <div class="chat-list-pane">
      <div class="chat-list-header">
        Conversations
        <span class="badge badge-info"><?= count($chats) ?></span>
      </div>

      <?php if (empty($chats)): ?>
      <div style="padding:30px 16px;text-align:center;color:var(--admin-muted);font-size:.84rem;">
        No chats yet.<br>Users will appear here when they send a message.
      </div>
      <?php else: ?>
      <?php foreach ($chats as $chat): ?>
      <?php
        $lastMsg   = end($chat['messages']);
        $unread    = $chat['unread_admin'] ?? 0;
        $isActive  = $chat['id'] === $selectedId;
        $lastText  = $lastMsg ? htmlspecialchars(substr($lastMsg['text'], 0, 60), ENT_QUOTES) : '—';
        $lastTime  = $lastMsg ? date('d M, H:i', strtotime($lastMsg['created_at'])) : '';
      ?>
      <a href="/admin/chat.php?id=<?= urlencode($chat['id']) ?>"
         class="chat-thread <?= $isActive ? 'active' : '' ?>">
        <div class="ct-header">
          <span class="ct-username">
            <?= sanitize($chat['username']) ?>
            <?php if ($chat['status'] === 'resolved'): ?>
            <span class="badge badge-success" style="font-size:.58rem;margin-left:4px;">✓ Resolved</span>
            <?php endif; ?>
          </span>
          <span class="ct-time"><?= $lastTime ?></span>
        </div>
        <div class="ct-preview"><?= $lastText ?></div>
        <div class="ct-meta">
          <?php if ($unread > 0): ?>
          <span class="unread-dot"><?= $unread ?></span>
          <span style="font-size:.68rem;color:var(--admin-accent);">new message<?= $unread!=1?'s':'' ?></span>
          <?php endif; ?>
          <?php if ($chat['status'] === 'open'): ?>
          <span style="font-size:.67rem;color:var(--admin-success);">● Open</span>
          <?php endif; ?>
        </div>
      </a>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- RIGHT: Chat detail -->
    <div class="chat-detail-pane">
      <?php if ($selectedChat): ?>

      <!-- Mark unread as read -->
      <?php
      // Clear unread count for selected chat
      foreach ($chats as &$c) {
          if ($c['id'] === $selectedId) { $c['unread_admin'] = 0; break; }
      } unset($c);
      writeJson('chats', $chats);
      ?>

      <div class="chat-detail-header">
        <div>
          <h3>
            💬 <?= sanitize($selectedChat['username']) ?>
          </h3>
          <div class="chat-detail-meta">
            <?= count($selectedChat['messages']) ?> message<?= count($selectedChat['messages'])!=1?'s':'' ?>
            · Started <?= date('d M Y H:i', strtotime($selectedChat['created_at'])) ?>
            · Status: <strong style="color:<?= $selectedChat['status']==='open'?'var(--admin-success)':'var(--admin-muted)' ?>"><?= ucfirst($selectedChat['status']) ?></strong>
          </div>
        </div>
        <div class="chat-detail-actions">
          <?php if ($selectedChat['status'] === 'open'): ?>
          <button class="btn btn-sm btn-success" onclick="adminAction('resolve')">✓ Mark Resolved</button>
          <?php else: ?>
          <button class="btn btn-sm btn-outline" onclick="adminAction('reopen')">↺ Reopen</button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Messages -->
      <div class="admin-chat-messages" id="admin-chat-messages">
        <?php foreach ($selectedChat['messages'] as $msg): ?>
        <div class="amsg-bubble <?= sanitize($msg['sender']) ?>" data-id="<?= sanitize($msg['id']) ?>">
          <div class="amsg-text"><?= nl2br(sanitize($msg['text'])) ?></div>
          <div class="amsg-meta">
            <span class="amsg-sender"><?= $msg['sender'] === 'admin' ? '🛡️ Support' : '👤 ' . sanitize($selectedChat['username']) ?></span>
            <span><?= date('d M H:i', strtotime($msg['created_at'])) ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Reply area -->
      <?php if ($selectedChat['status'] === 'open'): ?>
      <div class="chat-reply-area">
        <div class="reply-row">
          <textarea id="admin-reply-input" placeholder="Type your reply… (Enter to send, Shift+Enter for new line)" rows="1" maxlength="2000"></textarea>
          <button class="btn btn-primary" id="admin-send-btn" onclick="adminReply()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
            Send
          </button>
        </div>
        <div style="margin-top:6px;font-size:.7rem;color:var(--admin-muted);">Press Enter to send · Shift+Enter for new line</div>
      </div>
      <?php else: ?>
      <div class="chat-reply-area" style="text-align:center;color:var(--admin-muted);font-size:.82rem;">
        This chat is resolved. <button class="btn btn-sm btn-outline" style="margin-left:8px;" onclick="adminAction('reopen')">Reopen to Reply</button>
      </div>
      <?php endif; ?>

      <?php else: ?>
      <!-- No chat selected -->
      <div class="chat-empty">
        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>
        </svg>
        <div style="font-size:.95rem;font-weight:600;color:var(--admin-text);">Select a conversation</div>
        <div style="font-size:.82rem;">Choose a chat from the list on the left to view and reply</div>
      </div>
      <?php endif; ?>
    </div>

  </div><!-- .chat-layout -->
</div><!-- .admin-main -->
</div><!-- .admin-layout -->

<script src="/assets/js/admin.js"></script>
<script>
const CHAT_ID   = <?= json_encode($selectedId) ?>;
let lastMsgTime = <?= json_encode($selectedChat ? end($selectedChat['messages'])['created_at'] ?? '' : '') ?>;

// Auto-scroll to bottom on load
window.addEventListener('DOMContentLoaded', () => {
  const msgs = document.getElementById('admin-chat-messages');
  if (msgs) msgs.scrollTop = msgs.scrollHeight;
  if (CHAT_ID) startAdminPolling();
});

// Poll for new messages from user
let adminPollTimer = null;
function startAdminPolling() {
  adminPollTimer = setInterval(adminFetchNew, 4000);
}
function adminFetchNew() {
  if (!CHAT_ID || !lastMsgTime) return;
  fetch('/admin/chat_get.php?chat_id=' + encodeURIComponent(CHAT_ID) + '&after=' + encodeURIComponent(lastMsgTime), {
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(r => r.json())
  .then(data => {
    if (!data.ok || !data.messages || !data.messages.length) return;
    const container = document.getElementById('admin-chat-messages');
    if (!container) return;
    data.messages.forEach(msg => {
      const existing = container.querySelector('[data-id="' + msg.id + '"]');
      if (!existing) {
        const bubble = document.createElement('div');
        bubble.className = 'amsg-bubble ' + msg.sender;
        bubble.dataset.id = msg.id;
        bubble.innerHTML = `<div class="amsg-text">${escHtml(msg.text)}</div>
          <div class="amsg-meta"><span class="amsg-sender">${msg.sender==='admin'?'🛡️ Support':'👤 User'}</span><span>${formatTime(msg.created_at)}</span></div>`;
        container.appendChild(bubble);
        if (msg.created_at > lastMsgTime) lastMsgTime = msg.created_at;
      }
    });
    container.scrollTop = container.scrollHeight;
  })
  .catch(() => {});
}

function escHtml(str) {
  return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function formatTime(ts) {
  if (!ts) return '';
  const d = new Date(ts.replace(' ','T'));
  return d.toLocaleDateString() + ' ' + d.toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'});
}

function adminReply() {
  const input = document.getElementById('admin-reply-input');
  const btn   = document.getElementById('admin-send-btn');
  const text  = input ? input.value.trim() : '';
  if (!text || !CHAT_ID) return;
  btn.disabled = true;
  btn.textContent = 'Sending…';

  const csrf = document.querySelector('meta[name="csrf-token"]');
  fetch('/admin/chat_reply.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf ? csrf.content : '' },
    body: JSON.stringify({ chat_id: CHAT_ID, text, action: 'reply' }),
  })
  .then(r => r.json())
  .then(data => {
    if (data.ok && data.message) {
      if (input) input.value = '';
      const container = document.getElementById('admin-chat-messages');
      if (container) {
        const bubble = document.createElement('div');
        bubble.className = 'amsg-bubble admin';
        bubble.dataset.id = data.message.id;
        bubble.innerHTML = `<div class="amsg-text">${escHtml(data.message.text)}</div>
          <div class="amsg-meta"><span class="amsg-sender">🛡️ Support</span><span>${formatTime(data.message.created_at)}</span></div>`;
        container.appendChild(bubble);
        container.scrollTop = container.scrollHeight;
        lastMsgTime = data.message.created_at;
      }
    }
  })
  .catch(() => {})
  .finally(() => {
    btn.disabled = false;
    btn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg> Send';
    if (input) input.focus();
  });
}

function adminAction(action) {
  if (!CHAT_ID) return;
  const csrf = document.querySelector('meta[name="csrf-token"]');
  fetch('/admin/chat_reply.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf ? csrf.content : '' },
    body: JSON.stringify({ chat_id: CHAT_ID, action }),
  })
  .then(r => r.json())
  .then(data => {
    if (data.ok) location.reload();
  });
}

// Enter to send
document.addEventListener('keydown', function(e) {
  const input = document.getElementById('admin-reply-input');
  if (e.target === input && e.key === 'Enter' && !e.shiftKey) {
    e.preventDefault();
    adminReply();
  }
});

// Auto-resize textarea
const replyInput = document.getElementById('admin-reply-input');
if (replyInput) {
  replyInput.addEventListener('input', function() {
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 120) + 'px';
  });
}
</script>
</body>
</html>
