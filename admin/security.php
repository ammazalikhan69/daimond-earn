<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$success = $error = '';

/* ── POST actions (clear flag / mark safe) ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = sanitizeInput($_POST['action'] ?? '');
    $uid    = sanitizeInput($_POST['user_id'] ?? '');
    $rid    = sanitizeInput($_POST['ref_id']  ?? '');

    if ($action === 'clear_flag' && $uid) {
        clearUserFlag($uid);
        $success = 'Flag cleared for user.';
    } elseif ($action === 'ban_user' && $uid) {
        updateById('users', $uid, ['status' => 'banned', 'flagged' => true]);
        $success = 'User banned.';
    } elseif ($action === 'clear_referral' && $rid) {
        $refs = readJson('referrals');
        foreach ($refs as &$r) {
            if ($r['id'] === $rid) { $r['suspicious'] = false; $r['fraud_reasons'] = []; break; }
        }
        unset($r);
        writeJson('referrals', $refs);
        $success = 'Referral cleared as safe.';
    } elseif ($action === 'block_referral' && $rid) {
        $refs = readJson('referrals');
        foreach ($refs as &$r) {
            if ($r['id'] === $rid) { $r['reward_paid'] = false; $r['suspicious'] = true; break; }
        }
        unset($r);
        writeJson('referrals', $refs);
        $success = 'Referral blocked permanently.';
    }
}

$sum          = getSecuritySummary();
$flaggedUsers = $sum['flagged_users'];
$suspRefs     = $sum['suspicious_referrals'];
$usersById    = $sum['users_by_id'];

/* ── Stats ── */
$allUsers   = readJson('users');
$allRefs    = readJson('referrals');
$totalUsers = count($allUsers);
$totalRefs  = count($allRefs);
$paidRefs   = count(array_filter($allRefs, fn($r) => !empty($r['reward_paid'])));
$suspCount  = count($suspRefs);
$flagCount  = count($flaggedUsers);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Security – Admin</title>
<link rel="stylesheet" href="/assets/css/admin.css">
<style>
.sec-stat-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:14px; margin-bottom:24px; }
.sec-stat {
  background:var(--admin-surface); border:1px solid var(--admin-border);
  border-radius:10px; padding:16px 18px;
}
.sec-stat .sv { font-size:1.75rem; font-weight:800; line-height:1; }
.sec-stat .sl { font-size:.75rem; color:var(--admin-muted); margin-top:6px; text-transform:uppercase; letter-spacing:.5px; }
.sec-stat.danger .sv { color:#f43f5e; }
.sec-stat.warn .sv   { color:#f59e0b; }
.sec-stat.ok .sv     { color:#10b981; }

.sec-section-title {
  font-size:.72rem; font-weight:700; color:var(--admin-muted);
  text-transform:uppercase; letter-spacing:1.2px;
  margin:24px 0 10px; display:flex; align-items:center; gap:8px;
}
.sec-section-title::after { content:''; flex:1; height:1px; background:var(--admin-border); }

.flag-row {
  background:var(--admin-surface); border:1px solid var(--admin-border);
  border-radius:10px; padding:14px 16px; margin-bottom:10px;
  display:flex; align-items:flex-start; justify-content:space-between; gap:12px;
}
.flag-row:has(.danger-border) { border-left:3px solid #f43f5e; }
.flag-info { flex:1; min-width:0; }
.flag-username { font-size:.95rem; font-weight:700; margin-bottom:4px; }
.flag-meta { font-size:.75rem; color:var(--admin-muted); line-height:1.6; }
.flag-reasons { display:flex; gap:6px; flex-wrap:wrap; margin-top:6px; }
.flag-reason-badge {
  background:rgba(244,63,94,.12); border:1px solid rgba(244,63,94,.25);
  color:#f87171; font-size:.68rem; font-weight:700;
  padding:2px 8px; border-radius:99px; letter-spacing:.3px;
}
.flag-actions { display:flex; gap:6px; flex-shrink:0; flex-direction:column; }

.ref-fraud-row {
  background:var(--admin-surface); border:1px solid var(--admin-border);
  border-left:3px solid #f59e0b;
  border-radius:10px; padding:14px 16px; margin-bottom:10px;
}
.ref-fraud-users { display:flex; align-items:center; gap:8px; margin-bottom:6px; font-size:.88rem; font-weight:700; }
.ref-fraud-meta { font-size:.75rem; color:var(--admin-muted); line-height:1.7; }
.ref-fraud-reasons { display:flex; gap:6px; flex-wrap:wrap; margin-top:6px; }
.ref-fraud-reason {
  background:rgba(245,158,11,.12); border:1px solid rgba(245,158,11,.25);
  color:#fbbf24; font-size:.68rem; font-weight:700;
  padding:2px 8px; border-radius:99px;
}
.empty-state {
  text-align:center; padding:40px 20px; color:var(--admin-muted);
  font-size:.88rem;
}
.empty-icon { font-size:2rem; margin-bottom:8px; }
</style>
<meta name="csrf-token" content="<?= sanitize(generateCsrfToken()) ?>">
</head>
<body>
<div class="admin-layout">
<?php include __DIR__ . '/partials/sidebar.php'; ?>
<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:10px;">
      <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
      <h1>🛡️ Security Center</h1>
    </div>
  </div>
  <div class="admin-content">

    <?php if ($error):   ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>

    <!-- ── Stats ── -->
    <div class="sec-stat-grid">
      <div class="sec-stat <?= $flagCount > 0 ? 'danger' : 'ok' ?>">
        <div class="sv"><?= $flagCount ?></div>
        <div class="sl">Flagged Users</div>
      </div>
      <div class="sec-stat <?= $suspCount > 0 ? 'warn' : 'ok' ?>">
        <div class="sv"><?= $suspCount ?></div>
        <div class="sl">Suspicious Referrals</div>
      </div>
      <div class="sec-stat ok">
        <div class="sv"><?= $paidRefs ?></div>
        <div class="sl">Referrals Paid</div>
      </div>
      <div class="sec-stat">
        <div class="sv"><?= $totalUsers ?></div>
        <div class="sl">Total Users</div>
      </div>
    </div>

    <!-- ── About the Protections ── -->
    <div style="background:rgba(37,99,235,.06);border:1px solid rgba(37,99,235,.2);border-radius:10px;padding:14px 18px;margin-bottom:20px;font-size:.82rem;color:var(--admin-text);line-height:1.8;">
      <strong style="color:var(--admin-cyan);">Active Protections</strong><br>
      🔒 <strong>No multiple accounts per device</strong> — device fingerprint (canvas + browser signals) checked on every registration. Blocked automatically.<br>
      🌐 <strong>IP account limit</strong> — max <?= MAX_ACCOUNTS_PER_IP ?> accounts from the same IP address. New registrations are blocked beyond this limit.<br>
      🚫 <strong>Fake referral blocking</strong> — if the referrer and referred share the same IP or device, the referral is marked suspicious and the bonus is <em>not</em> paid.
    </div>

    <!-- ── Flagged Users ── -->
    <div class="sec-section-title">⚠️ Flagged Accounts (<?= $flagCount ?>)</div>

    <?php if (empty($flaggedUsers)): ?>
    <div class="empty-state">
      <div class="empty-icon">✅</div>
      No flagged accounts — everything looks clean.
    </div>
    <?php else: foreach ($flaggedUsers as $fu):
      $reasons = $fu['flag_reasons'] ?? [];
    ?>
    <div class="flag-row">
      <div class="flag-info">
        <div class="flag-username">
          <?= sanitize($fu['username']) ?>
          <?php if (($fu['status'] ?? '') === 'banned'): ?>
          <span class="badge badge-danger" style="font-size:.65rem;vertical-align:middle;">Banned</span>
          <?php endif; ?>
        </div>
        <div class="flag-meta">
          📧 <?= sanitize($fu['email']) ?> &nbsp;|&nbsp;
          🌐 IP: <?= sanitize($fu['reg_ip'] ?? 'unknown') ?> &nbsp;|&nbsp;
          📅 Registered: <?= sanitize(substr($fu['created_at'] ?? '', 0, 10)) ?>
          <?php if (!empty($fu['device_fp'])): ?>
          <br>🖥️ Device FP: <code style="font-size:.7rem;color:var(--admin-cyan);"><?= sanitize($fu['device_fp']) ?></code>
          <?php endif; ?>
          <?php if (!empty($fu['flagged_at'])): ?>
          <br>🚩 Flagged: <?= sanitize($fu['flagged_at']) ?>
          <?php endif; ?>
        </div>
        <?php if ($reasons): ?>
        <div class="flag-reasons">
          <?php foreach ($reasons as $r): ?>
          <span class="flag-reason-badge"><?= sanitize(str_replace('_',' ',$r)) ?></span>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <div class="flag-actions">
        <form method="POST">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="clear_flag">
          <input type="hidden" name="user_id" value="<?= sanitize($fu['id']) ?>">
          <button type="submit" class="btn btn-success btn-sm" title="Mark as safe and clear flag">✓ Clear</button>
        </form>
        <?php if (($fu['status'] ?? '') !== 'banned'): ?>
        <form method="POST">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="ban_user">
          <input type="hidden" name="user_id" value="<?= sanitize($fu['id']) ?>">
          <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Ban this user?')">⊘ Ban</button>
        </form>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; endif; ?>

    <!-- ── Suspicious Referrals ── -->
    <div class="sec-section-title">🚩 Suspicious Referrals (<?= $suspCount ?>)</div>

    <?php if (empty($suspRefs)): ?>
    <div class="empty-state">
      <div class="empty-icon">✅</div>
      No suspicious referrals detected.
    </div>
    <?php else: foreach ($suspRefs as $ref):
      $referrer = $usersById[$ref['referrer_id']] ?? null;
      $referred = $usersById[$ref['referred_id']] ?? null;
      $reasons  = $ref['fraud_reasons'] ?? [];
    ?>
    <div class="ref-fraud-row">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;">
        <div style="flex:1;">
          <div class="ref-fraud-users">
            <span><?= sanitize($referrer['username'] ?? 'Unknown') ?></span>
            <span style="color:var(--admin-muted);">→ referred →</span>
            <span><?= sanitize($referred['username'] ?? 'Unknown') ?></span>
          </div>
          <div class="ref-fraud-meta">
            🌐 Referrer IP: <?= sanitize($referrer['reg_ip'] ?? '?') ?> &nbsp;|&nbsp;
               Referred IP: <?= sanitize($ref['ref_ip'] ?? '?') ?><br>
            🖥️ Referrer FP: <code style="font-size:.7rem;"><?= sanitize(substr($referrer['device_fp'] ?? '', 0, 20)) ?>…</code>&nbsp;|&nbsp;
               Referred FP: <code style="font-size:.7rem;"><?= sanitize(substr($ref['ref_device_fp'] ?? '', 0, 20)) ?>…</code><br>
            📅 <?= sanitize(substr($ref['created_at'] ?? '', 0, 10)) ?> &nbsp;|&nbsp;
            Reward: <?= !empty($ref['reward_paid']) ? '<span style="color:#10b981;">✓ Paid</span>' : '<span style="color:#f59e0b;">⏳ Held</span>' ?>
          </div>
          <div class="ref-fraud-reasons">
            <?php foreach ($reasons as $r): ?>
            <span class="ref-fraud-reason"><?= sanitize(str_replace('_',' ', $r)) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
        <div style="display:flex;gap:6px;flex-direction:column;flex-shrink:0;">
          <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="clear_referral">
            <input type="hidden" name="ref_id" value="<?= sanitize($ref['id'] ?? '') ?>">
            <button type="submit" class="btn btn-success btn-sm">✓ Safe</button>
          </form>
          <?php if (empty($ref['reward_paid'])): ?>
          <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="block_referral">
            <input type="hidden" name="ref_id" value="<?= sanitize($ref['id'] ?? '') ?>">
            <button type="submit" class="btn btn-danger btn-sm">⊘ Block</button>
          </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; endif; ?>

    <div style="height:24px;"></div>
  </div>
</div>
</div>
<script src="/assets/js/admin.js"></script>
</body>
</html>
