<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = sanitizeInput($_POST['action'] ?? '');
    $depId  = sanitizeInput($_POST['deposit_id'] ?? '');

    $dep = findById('deposits', $depId);
    if ($dep) {
        if ($action === 'approve' && ($dep['status'] ?? '') === 'pending') {
            creditUser($dep['user_id'], $dep['amount'], 'Deposit approved via ' . $dep['payment_method']);
            updateById('deposits', $depId, ['status' => 'approved', 'reviewed_at' => date('Y-m-d H:i:s')]);
            $success = 'Deposit approved and Rs ' . number_format($dep['amount']) . ' credited to user.';
            // Auto-activate plan upgrade if this deposit was tagged for one
            $planTarget = $dep['plan_upgrade_to'] ?? '';
            $validPlans = ['Silver', 'Gold', 'Prime'];
            if ($planTarget && in_array($planTarget, $validPlans)) {
                $depUser = findById('users', $dep['user_id']);
                $planOrder = ['Basic' => 0, 'Silver' => 1, 'Gold' => 2, 'Prime' => 3];
                $currentRank = $planOrder[$depUser['plan'] ?? 'Basic'] ?? 0;
                $targetRank  = $planOrder[$planTarget] ?? 0;
                if ($targetRank > $currentRank) {
                    $durationDays = max(1, (int)getSetting('plan_duration_days', 30));
                    $expiresAt    = date('Y-m-d H:i:s', strtotime("+{$durationDays} days"));
                    updateById('users', $dep['user_id'], [
                        'plan'           => $planTarget,
                        'plan_expires_at'=> $expiresAt,
                    ]);
                    $success .= ' Plan upgraded to <strong>' . htmlspecialchars($planTarget) . '</strong> (expires ' . date('d M Y', strtotime($expiresAt)) . ').';

                    // ── Referral commission on plan purchase ──────────────────
                    $commPct = (float)getSetting('referral_commission_percent', 0);
                    if ($commPct > 0 && !empty($depUser['referred_by'])) {
                        $referrer = findById('users', $depUser['referred_by']);
                        if ($referrer && ($referrer['status'] ?? '') === 'active') {
                            // Commission = plan_price * commPct / 100
                            $planData   = getPlanByName($planTarget);
                            $planPrice  = $planData ? (float)$planData['price'] : $dep['amount'];
                            $commission = round($planPrice * $commPct / 100, 2);
                            if ($commission > 0) {
                                creditUser($referrer['id'], $commission, 'Referral commission: ' . sanitizeInput($depUser['username'] ?? '') . ' purchased ' . $planTarget . ' plan');
                                $success .= ' Referral commission of Rs ' . number_format($commission) . ' paid to <strong>' . htmlspecialchars($referrer['username']) . '</strong>.';
                            }
                        }
                    }
                }
            }
        } elseif ($action === 'reject' && ($dep['status'] ?? '') === 'pending') {
            updateById('deposits', $depId, ['status' => 'rejected', 'reviewed_at' => date('Y-m-d H:i:s')]);
            $success = 'Deposit request rejected.';
        }
    }
}

$deposits = array_reverse(readJson('deposits'));
$users = readJson('users');
$usersById = [];
foreach ($users as $u) $usersById[$u['id']] = $u;

$filter = sanitizeInput($_GET['filter'] ?? 'pending');
if ($filter !== 'all') {
    $deposits = array_filter($deposits, fn($d) => ($d['status'] ?? '') === $filter);
}

$allDeposits = readJson('deposits');
$pendingCount  = count(array_filter($allDeposits, fn($d) => ($d['status']??'') === 'pending'));
$approvedTotal = array_sum(array_map(fn($d) => ($d['status']??'')==='approved' ? $d['amount'] : 0, $allDeposits));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Deposits – Admin</title>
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
      <h1>Deposit Requests</h1>
    </div>
  </div>
  <div class="admin-content">

    <?php if ($error): ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>

    <div class="stats-grid" style="grid-template-columns:1fr 1fr;max-width:500px;margin-bottom:20px;">
      <div class="stat-card">
        <div class="sc-icon">⏳</div>
        <div class="sc-label">Pending Deposits</div>
        <div class="sc-value"><?= $pendingCount ?></div>
      </div>
      <div class="stat-card">
        <div class="sc-icon">✅</div>
        <div class="sc-label">Total Approved</div>
        <div class="sc-value" style="font-size:1.2rem;color:var(--admin-success);">Rs <?= number_format($approvedTotal) ?></div>
      </div>
    </div>

    <div style="display:flex;gap:8px;margin-bottom:16px;">
      <a href="?filter=pending"  class="btn <?= $filter==='pending' ?'btn-primary':'btn-outline' ?> btn-sm">Pending</a>
      <a href="?filter=approved" class="btn <?= $filter==='approved'?'btn-success':'btn-outline' ?> btn-sm">Approved</a>
      <a href="?filter=rejected" class="btn <?= $filter==='rejected'?'btn-danger' :'btn-outline' ?> btn-sm">Rejected</a>
      <a href="?filter=all"      class="btn <?= $filter==='all'     ?'btn-warning':'btn-outline' ?> btn-sm">All</a>
    </div>

    <div class="admin-table-wrap">
      <div class="admin-table-header"><h3>Deposit Requests</h3></div>
      <table>
        <thead>
          <tr><th>User</th><th>Amount</th><th>Method</th><th>Transaction ID</th><th>Plan Upgrade</th><th>Status</th><th>Submitted</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php if (empty($deposits)): ?>
        <tr><td colspan="8" style="text-align:center;padding:20px;color:var(--admin-muted);">No deposit requests found.</td></tr>
        <?php else: foreach ($deposits as $dep):
            $user = $usersById[$dep['user_id']] ?? null;
        ?>
        <tr>
          <td><strong><?= sanitize($user['username'] ?? 'Unknown') ?></strong></td>
          <td style="color:var(--admin-gold);font-weight:700;">Rs <?= number_format($dep['amount']) ?></td>
          <td><?= sanitize($dep['payment_method'] ?? '') ?></td>
          <td style="font-family:monospace;font-size:.82rem;"><?= sanitize($dep['txn_id'] ?? '') ?></td>
          <td>
            <?php if (!empty($dep['plan_upgrade_to'])): ?>
            <span class="badge badge-info">⬆ <?= sanitize($dep['plan_upgrade_to']) ?></span>
            <?php else: ?>
            <span style="color:var(--admin-muted);font-size:.78rem;">—</span>
            <?php endif; ?>
          </td>
          <td>
            <span class="badge <?= match($dep['status']??'pending') { 'approved'=>'badge-success','rejected'=>'badge-danger',default=>'badge-warning' } ?>">
              <?= ucfirst(sanitize($dep['status'] ?? 'pending')) ?>
            </span>
          </td>
          <td style="font-size:.78rem;color:var(--admin-muted);"><?= date('d M Y H:i', strtotime($dep['created_at'])) ?></td>
          <td>
            <?php if (($dep['status'] ?? '') === 'pending'): ?>
            <div class="table-actions">
              <form method="POST" style="display:inline;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="approve">
                <input type="hidden" name="deposit_id" value="<?= sanitize($dep['id']) ?>">
                <button type="submit" class="btn btn-success btn-sm">✓ Approve</button>
              </form>
              <form method="POST" style="display:inline;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="deposit_id" value="<?= sanitize($dep['id']) ?>">
                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Reject this deposit request?')">✗ Reject</button>
              </form>
            </div>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</div>
<script src="/assets/js/admin.js"></script>
</body>
</html>
