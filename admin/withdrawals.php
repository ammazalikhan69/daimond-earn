<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = sanitizeInput($_POST['action'] ?? '');
    $wdId   = sanitizeInput($_POST['withdrawal_id'] ?? '');

    $wd = findById('withdrawals', $wdId);
    if ($wd) {
        if ($action === 'approve') {
            updateById('withdrawals', $wdId, ['status' => 'approved']);
            $success = 'Withdrawal approved.';
        } elseif ($action === 'reject' && ($wd['status']??'') === 'pending') {
            creditUser($wd['user_id'], $wd['amount'], 'Withdrawal rejected – refund');
            updateById('withdrawals', $wdId, ['status' => 'rejected']);
            $success = 'Withdrawal rejected and amount refunded.';
        }
    }
}

$filter  = sanitizeInput($_GET['filter'] ?? 'pending');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;

$filterFn = $filter !== 'all' ? fn($w) => ($w['status']??'') === $filter : null;
$pg = readJsonPaginated('withdrawals', $page, $perPage, $filterFn, 'desc');

// Build user map for current page only
$pageUserIds = array_unique(array_column($pg['items'], 'user_id'));
$usersById   = [];
foreach (readJson('users') as $u) {
    if (in_array($u['id'], $pageUserIds, true)) $usersById[$u['id']] = $u;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Withdrawals – Admin</title>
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
      <h1>Withdrawals</h1>
    </div>
  </div>
  <div class="admin-content">

    <?php if ($error):   ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>

    <div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap;">
      <a href="?filter=pending"  class="btn <?= $filter==='pending' ?'btn-primary':'btn-outline' ?> btn-sm">Pending</a>
      <a href="?filter=approved" class="btn <?= $filter==='approved'?'btn-success':'btn-outline' ?> btn-sm">Approved</a>
      <a href="?filter=rejected" class="btn <?= $filter==='rejected'?'btn-danger' :'btn-outline' ?> btn-sm">Rejected</a>
      <a href="?filter=all"      class="btn <?= $filter==='all'     ?'btn-warning':'btn-outline' ?> btn-sm">All</a>
    </div>

    <div class="admin-table-wrap">
      <div class="admin-table-header">
        <h3>Withdrawal Requests (<?= number_format($pg['total']) ?>)</h3>
        <span style="font-size:.78rem;color:var(--admin-muted);">
          <?php if ($pg['total']): ?>Showing <?= number_format($pg['from']) ?>–<?= number_format($pg['to']) ?><?php endif; ?>
        </span>
      </div>
      <table>
        <thead><tr><th>User</th><th>Amount</th><th>Method</th><th>Account</th><th>Status</th><th>Requested</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if (empty($pg['items'])): ?>
        <tr><td colspan="7" style="text-align:center;padding:20px;color:var(--admin-muted);">No withdrawals found.</td></tr>
        <?php else: foreach ($pg['items'] as $wd):
            $user = $usersById[$wd['user_id']] ?? null;
        ?>
        <tr>
          <td><strong><?= sanitize($user['username'] ?? 'Unknown') ?></strong></td>
          <td style="color:var(--admin-gold);font-weight:700;">Rs <?= number_format($wd['amount']) ?></td>
          <td><?= sanitize($wd['payment_method']??'') ?></td>
          <td style="font-family:monospace;font-size:.82rem;"><?= sanitize($wd['account_number']??'') ?></td>
          <td><span class="badge <?= match($wd['status']??'pending') { 'approved'=>'badge-success','rejected'=>'badge-danger',default=>'badge-warning' } ?>"><?= ucfirst(sanitize($wd['status']??'pending')) ?></span></td>
          <td style="font-size:.78rem;color:var(--admin-muted);"><?= date('d M Y H:i', strtotime($wd['created_at'])) ?></td>
          <td>
            <?php if (($wd['status']??'') === 'pending'): ?>
            <div class="table-actions">
              <form method="POST" style="display:inline;"><?= csrfField() ?>
                <input type="hidden" name="action" value="approve">
                <input type="hidden" name="withdrawal_id" value="<?= sanitize($wd['id']) ?>">
                <button type="submit" class="btn btn-success btn-sm">Approve</button>
              </form>
              <form method="POST" style="display:inline;"><?= csrfField() ?>
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="withdrawal_id" value="<?= sanitize($wd['id']) ?>">
                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Reject and refund?')">Reject</button>
              </form>
            </div>
            <?php endif; ?>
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
<script src="/assets/js/admin.js"></script>
</body>
</html>
