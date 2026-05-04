<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = sanitizeInput($_POST['action'] ?? '');
    $userId = sanitizeInput($_POST['user_id'] ?? '');

    if ($action === 'ban') {
        updateById('users', $userId, ['status' => 'banned']);
        $success = 'User banned successfully.';
    } elseif ($action === 'unban') {
        updateById('users', $userId, ['status' => 'active']);
        $success = 'User unbanned.';
    } elseif ($action === 'edit_balance') {
        $amount = (float)($_POST['amount'] ?? 0);
        $type   = sanitizeInput($_POST['type'] ?? 'credit');
        $note   = sanitizeInput($_POST['note'] ?? 'Admin adjustment');
        if ($amount > 0) {
            $type === 'credit' ? creditUser($userId, $amount, $note) : debitUser($userId, $amount, $note);
            $success = 'Balance updated.';
        } else {
            $error = 'Amount must be greater than 0.';
        }
    } elseif ($action === 'change_plan') {
        $plan = sanitizeInput($_POST['plan'] ?? 'Basic');
        if (in_array($plan, ['Basic','Silver','Gold','Prime'])) {
            updateById('users', $userId, ['plan' => $plan]);
            $success = 'User plan updated to ' . $plan . '.';
        }
    } elseif ($action === 'delete') {
        deleteById('users', $userId);
        $success = 'User deleted.';
    } elseif ($action === 'reset_password') {
        $newPass = sanitizeInput($_POST['new_password'] ?? '');
        if (strlen($newPass) >= 6) {
            updateById('users', $userId, ['password' => password_hash($newPass, PASSWORD_DEFAULT)]);
            $success = 'Password reset successfully.';
        } else {
            $error = 'Password must be at least 6 characters.';
        }
    }
}

$search  = sanitizeInput($_GET['search'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;

$filter = $search
    ? fn($u) => stripos($u['username'] ?? '', $search) !== false || stripos($u['email'] ?? '', $search) !== false
    : null;

$pg    = readJsonPaginated('users', $page, $perPage, $filter, 'desc');
$users = $pg['items'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Users – Admin</title>
<link rel="stylesheet" href="/assets/css/admin.css">
<meta name="csrf-token" content="<?= sanitize(generateCsrfToken()) ?>">
</head>
<body>
<div class="admin-layout">
<?php include __DIR__ . '/partials/sidebar.php'; ?>
<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:10px;">
      <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
      <h1>Users</h1>
    </div>
    <div class="topbar-actions">
      <span style="font-size:.82rem;color:var(--admin-muted);"><?= number_format($pg['total']) ?> total users</span>
    </div>
  </div>
  <div class="admin-content">

    <?php if ($error):   ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>

    <!-- Search -->
    <form method="GET" style="margin-bottom:16px;display:flex;gap:8px;">
      <input type="text" name="search" class="form-control" placeholder="Search by username or email…"
             value="<?= sanitize($search) ?>" style="max-width:300px;">
      <button type="submit" class="btn btn-primary" style="width:auto;">Search</button>
      <?php if ($search): ?><a href="/admin/users.php" class="btn btn-outline">Clear</a><?php endif; ?>
    </form>

    <div class="admin-table-wrap">
      <div class="admin-table-header">
        <h3>All Users (<?= number_format($pg['total']) ?>)</h3>
        <span style="font-size:.78rem;color:var(--admin-muted);">
          Showing <?= number_format($pg['from']) ?>–<?= number_format($pg['to']) ?>
        </span>
      </div>
      <table>
        <thead>
          <tr><th>Username</th><th>Email</th><th>Balance</th><th>Earned</th><th>Plan</th><th>Ads/Tasks</th><th>Status</th><th>Joined</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php if (empty($users)): ?>
        <tr><td colspan="9" style="text-align:center;padding:20px;color:var(--admin-muted);">No users found.</td></tr>
        <?php else: foreach ($users as $u): ?>
        <tr>
          <td>
            <strong><?= sanitize($u['username']) ?></strong>
            <div style="font-size:.7rem;color:var(--admin-muted);font-family:monospace;"><?= sanitize(substr($u['id'],0,8)) ?>…</div>
          </td>
          <td style="color:var(--admin-muted);font-size:.8rem;"><?= sanitize($u['email']) ?></td>
          <td style="color:var(--admin-gold);font-weight:700;">Rs <?= number_format($u['balance'] ?? 0) ?></td>
          <td style="color:var(--admin-success);">Rs <?= number_format($u['total_earned'] ?? 0) ?></td>
          <td><span class="badge badge-info"><?= sanitize($u['plan'] ?? 'Basic') ?></span></td>
          <td style="font-size:.78rem;color:var(--admin-muted);"><?= ($u['ads_watched']??0) ?> / <?= ($u['tasks_completed']??0) ?></td>
          <td><span class="badge <?= ($u['status']??'active')==='active'?'badge-success':'badge-danger' ?>"><?= sanitize($u['status'] ?? 'active') ?></span></td>
          <td style="font-size:.75rem;color:var(--admin-muted);"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
          <td>
            <div class="table-actions" style="flex-wrap:wrap;gap:4px;">
              <button class="btn btn-primary btn-sm" onclick="openBalanceModal('<?= sanitize($u['id']) ?>','<?= sanitize($u['username']) ?>')">Balance</button>
              <button class="btn btn-outline btn-sm" onclick="openPlanModal('<?= sanitize($u['id']) ?>','<?= sanitize($u['username']) ?>','<?= sanitize($u['plan']??'Basic') ?>')">Plan</button>
              <button class="btn btn-outline btn-sm" onclick="openResetModal('<?= sanitize($u['id']) ?>','<?= sanitize($u['username']) ?>')">Reset PW</button>
              <?php if (($u['status']??'active') === 'active'): ?>
              <form method="POST" style="display:inline;"><?= csrfField() ?>
                <input type="hidden" name="action" value="ban">
                <input type="hidden" name="user_id" value="<?= sanitize($u['id']) ?>">
                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Ban <?= sanitize($u['username']) ?>?')">Ban</button>
              </form>
              <?php else: ?>
              <form method="POST" style="display:inline;"><?= csrfField() ?>
                <input type="hidden" name="action" value="unban">
                <input type="hidden" name="user_id" value="<?= sanitize($u['id']) ?>">
                <button type="submit" class="btn btn-success btn-sm">Unban</button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?= paginationHtml($pg) ?>

  </div>
</div>
</div>

<!-- Balance Modal -->
<div class="modal-backdrop" id="balance-modal">
  <div class="modal-box">
    <h3>Edit Balance</h3>
    <form method="POST"><?= csrfField() ?>
      <input type="hidden" name="action" value="edit_balance">
      <input type="hidden" name="user_id" id="bm-uid">
      <div class="form-group"><label>User: <strong id="bm-uname" style="color:var(--admin-cyan);"></strong></label></div>
      <div class="form-group">
        <label>Type</label>
        <select name="type" class="form-control">
          <option value="credit">➕ Credit (Add)</option>
          <option value="debit">➖ Debit (Remove)</option>
        </select>
      </div>
      <div class="form-group">
        <label>Amount (Rs)</label>
        <input type="number" name="amount" class="form-control" min="1" step="1" required>
      </div>
      <div class="form-group">
        <label>Note / Reason</label>
        <input type="text" name="note" class="form-control" value="Admin adjustment" placeholder="Reason for change">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('balance-modal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Update Balance</button>
      </div>
    </form>
  </div>
</div>

<!-- Plan Modal -->
<div class="modal-backdrop" id="plan-modal">
  <div class="modal-box">
    <h3>Change User Plan</h3>
    <form method="POST"><?= csrfField() ?>
      <input type="hidden" name="action" value="change_plan">
      <input type="hidden" name="user_id" id="pm-uid">
      <div class="form-group"><label>User: <strong id="pm-uname" style="color:var(--admin-cyan);"></strong></label></div>
      <div class="form-group">
        <label>Plan</label>
        <select name="plan" id="pm-plan" class="form-control">
          <option value="Basic">Basic (Free)</option>
          <option value="Silver">Silver</option>
          <option value="Gold">Gold</option>
          <option value="Prime">Prime</option>
        </select>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('plan-modal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Update Plan</button>
      </div>
    </form>
  </div>
</div>

<!-- Reset Password Modal -->
<div class="modal-backdrop" id="reset-modal">
  <div class="modal-box">
    <h3>Reset Password</h3>
    <form method="POST"><?= csrfField() ?>
      <input type="hidden" name="action" value="reset_password">
      <input type="hidden" name="user_id" id="rm-uid">
      <div class="form-group"><label>User: <strong id="rm-uname" style="color:var(--admin-cyan);"></strong></label></div>
      <div class="form-group">
        <label>New Password (min 6 chars)</label>
        <input type="text" name="new_password" class="form-control" placeholder="Enter new password" minlength="6" required>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('reset-modal')">Cancel</button>
        <button type="submit" class="btn btn-danger">Reset Password</button>
      </div>
    </form>
  </div>
</div>

<script src="/assets/js/admin.js"></script>
<script>
function openBalanceModal(id, name) {
  document.getElementById('bm-uid').value = id;
  document.getElementById('bm-uname').textContent = name;
  openModal('balance-modal');
}
function openPlanModal(id, name, plan) {
  document.getElementById('pm-uid').value = id;
  document.getElementById('pm-uname').textContent = name;
  document.getElementById('pm-plan').value = plan;
  openModal('plan-modal');
}
function openResetModal(id, name) {
  document.getElementById('rm-uid').value = id;
  document.getElementById('rm-uname').textContent = name;
  openModal('reset-modal');
}
</script>
</body>
</html>
