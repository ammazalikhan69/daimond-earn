<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$users        = readJson('users');
$ads          = readJson('ads');
$tasks        = readJson('tasks');
$submissions  = readJson('submissions');
$withdrawals  = readJson('withdrawals');
$deposits     = readJson('deposits');
$transactions = readJson('transactions');
$referrals    = readJson('referrals');

$totalUsers      = count($users);
$activeUsers     = count(array_filter($users, fn($u) => ($u['status'] ?? '') === 'active'));
$bannedUsers     = $totalUsers - $activeUsers;
$totalAds        = count(array_filter($ads,  fn($a) => ($a['status'] ?? '') === 'active'));
$totalTasks      = count(array_filter($tasks, fn($t) => ($t['status'] ?? '') === 'active'));
$pendingSubs     = count(array_filter($submissions, fn($s) => ($s['status'] ?? '') === 'pending'));
$pendingWithd    = count(array_filter($withdrawals, fn($w) => ($w['status'] ?? '') === 'pending'));
$pendingDeps     = count(array_filter($deposits,    fn($d) => ($d['status'] ?? '') === 'pending'));
$totalCredit     = array_sum(array_map(fn($t) => $t['type']==='credit' ? $t['amount'] : 0, $transactions));
$totalDebit      = array_sum(array_map(fn($t) => $t['type']==='debit'  ? $t['amount'] : 0, $transactions));
$totalWithdrawn  = array_sum(array_map(fn($w) => ($w['status']==='approved') ? $w['amount'] : 0, $withdrawals));
$totalDeposited  = array_sum(array_map(fn($d) => ($d['status']==='approved') ? $d['amount'] : 0, $deposits));
$totalReferrals  = count($referrals);

$recentUsers = array_slice(array_reverse($users), 0, 6);

// Today's stats — using Pakistan Standard Time (PKT = UTC+5)
$pktOffset = 5 * 3600;
$todayPkt  = gmdate('Y-m-d', time() + $pktOffset);
$today     = date('Y-m-d');  // server local (kept for backward compat)
$todayCredits = array_sum(array_map(fn($t) => ($t['type']==='credit' && substr($t['created_at'],0,10)===$today) ? $t['amount'] : 0, $transactions));
$todayUsers   = count(array_filter($users, fn($u) => substr($u['created_at'],0,10)===$today));

// Deposit stats
$todayDepositAmt   = 0;
$todayDepositCount = 0;
foreach ($deposits as $d) {
    // Convert deposit timestamp to PKT
    $dDate = gmdate('Y-m-d', strtotime($d['created_at'] ?? '') + $pktOffset);
    if ($dDate === $todayPkt) {
        $todayDepositCount++;
        if (($d['status'] ?? '') === 'approved') $todayDepositAmt += (float)$d['amount'];
    }
}
$overallDepositAmt   = $totalDeposited;  // approved only (already computed)
$overallDepositCount = count($deposits);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard – <?= SITE_NAME ?></title>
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
      <h1>Dashboard</h1>
    </div>
    <div class="topbar-actions">
      <span style="font-size:.82rem;color:var(--admin-muted);">Welcome back, <strong><?= sanitize($_SESSION['admin_name'] ?? 'Admin') ?></strong></span>
    </div>
  </div>

  <div class="admin-content">

    <!-- Today's summary -->
    <div style="background:linear-gradient(135deg,rgba(30,111,255,.18),rgba(0,212,255,.08));border:1px solid rgba(30,111,255,.3);border-radius:12px;padding:16px 20px;margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
      <div>
        <div style="font-size:.75rem;color:var(--admin-muted);text-transform:uppercase;letter-spacing:.8px;margin-bottom:4px;">Today's Summary</div>
        <div style="font-size:.92rem;color:var(--admin-text);">
          <strong style="color:var(--admin-success);">Rs <?= number_format($todayCredits) ?></strong> credited today &nbsp;·&nbsp;
          <strong style="color:var(--admin-cyan);"><?= $todayUsers ?></strong> new user<?= $todayUsers!=1?'s':'' ?> today
        </div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <?php if ($pendingSubs > 0): ?>
        <a href="/admin/submissions.php" class="btn btn-warning btn-sm">⏳ <?= $pendingSubs ?> Submissions</a>
        <?php endif; ?>
        <?php if ($pendingWithd > 0): ?>
        <a href="/admin/withdrawals.php" class="btn btn-primary btn-sm">💸 <?= $pendingWithd ?> Withdrawals</a>
        <?php endif; ?>
        <?php if ($pendingDeps > 0): ?>
        <a href="/admin/deposits.php" class="btn btn-success btn-sm">💰 <?= $pendingDeps ?> Deposits</a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="sc-icon">👥</div>
        <div class="sc-label">Total Users</div>
        <div class="sc-value"><?= $totalUsers ?></div>
        <div class="sc-delta"><?= $activeUsers ?> active · <?= $bannedUsers ?> banned</div>
      </div>
      <div class="stat-card">
        <div class="sc-icon">📺</div>
        <div class="sc-label">Active Ads</div>
        <div class="sc-value"><?= $totalAds ?></div>
        <div class="sc-delta"><?= count($ads) - $totalAds ?> inactive</div>
      </div>
      <div class="stat-card">
        <div class="sc-icon">📋</div>
        <div class="sc-label">Active Tasks</div>
        <div class="sc-value"><?= $totalTasks ?></div>
        <div class="sc-delta"><?= $pendingSubs ?> pending submissions</div>
      </div>
      <div class="stat-card">
        <div class="sc-icon">💸</div>
        <div class="sc-label">Pending Withdrawals</div>
        <div class="sc-value" style="color:<?= $pendingWithd>0?'var(--admin-warning)':'inherit' ?>"><?= $pendingWithd ?></div>
        <div class="sc-delta" style="color:var(--admin-danger);">Rs <?= number_format($totalWithdrawn) ?> paid out</div>
      </div>
      <div class="stat-card">
        <div class="sc-icon">💰</div>
        <div class="sc-label">Total Credited</div>
        <div class="sc-value" style="font-size:1.2rem;color:var(--admin-success);">Rs <?= number_format($totalCredit) ?></div>
        <div class="sc-delta">across <?= count($transactions) ?> transactions</div>
      </div>
      <div class="stat-card">
        <div class="sc-icon">🤝</div>
        <div class="sc-label">Referrals</div>
        <div class="sc-value"><?= $totalReferrals ?></div>
        <div class="sc-delta"><?= count(array_filter($referrals, fn($r) => !empty($r['reward_paid']))) ?> rewarded</div>
      </div>
    </div>

    <!-- Deposit Overview -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:18px;">
      <div class="stat-card" style="text-align:center;border:1px solid rgba(16,185,129,.25);background:rgba(16,185,129,.06);">
        <div style="font-size:1.4rem;margin-bottom:6px;">📅</div>
        <div style="font-size:.68rem;color:var(--admin-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">Today's Deposits (PKT)</div>
        <div style="font-size:1.5rem;font-weight:800;color:var(--admin-success);">Rs <?= number_format($todayDepositAmt) ?></div>
        <div style="font-size:.74rem;color:var(--admin-muted);margin-top:4px;"><?= $todayDepositCount ?> request<?= $todayDepositCount!=1?'s':'' ?> received</div>
        <div style="font-size:.68rem;color:rgba(255,255,255,.25);margin-top:2px;"><?= gmdate('d M Y', time()+$pktOffset) ?> (PKT)</div>
      </div>
      <div class="stat-card" style="text-align:center;border:1px solid rgba(37,99,235,.25);background:rgba(37,99,235,.06);">
        <div style="font-size:1.4rem;margin-bottom:6px;">💰</div>
        <div style="font-size:.68rem;color:var(--admin-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">Overall Deposits</div>
        <div style="font-size:1.5rem;font-weight:800;color:var(--admin-cyan);">Rs <?= number_format($overallDepositAmt) ?></div>
        <div style="font-size:.74rem;color:var(--admin-muted);margin-top:4px;"><?= $overallDepositCount ?> total request<?= $overallDepositCount!=1?'s':'' ?></div>
        <div style="font-size:.68rem;color:rgba(255,255,255,.25);margin-top:2px;">All time · approved only</div>
      </div>
    </div>

    <!-- Finance Overview -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;margin-bottom:24px;">
      <div class="stat-card" style="text-align:center;">
        <div style="font-size:.72rem;color:var(--admin-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">Total Deposits Approved</div>
        <div style="font-size:1.4rem;font-weight:800;color:var(--admin-success);">Rs <?= number_format($totalDeposited) ?></div>
      </div>
      <div class="stat-card" style="text-align:center;">
        <div style="font-size:.72rem;color:var(--admin-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">Total Withdrawals Paid</div>
        <div style="font-size:1.4rem;font-weight:800;color:var(--admin-danger);">Rs <?= number_format($totalWithdrawn) ?></div>
      </div>
      <div class="stat-card" style="text-align:center;">
        <div style="font-size:.72rem;color:var(--admin-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">Net Balance (Credited – Debited)</div>
        <div style="font-size:1.4rem;font-weight:800;color:var(--admin-gold);">Rs <?= number_format($totalCredit - $totalDebit) ?></div>
      </div>
    </div>

    <!-- Recent Users -->
    <div class="admin-table-wrap">
      <div class="admin-table-header">
        <h3>Recent Members</h3>
        <a href="/admin/users.php" class="btn btn-outline btn-sm">View All</a>
      </div>
      <table>
        <thead><tr><th>Username</th><th>Email</th><th>Balance</th><th>Earned</th><th>Plan</th><th>Status</th><th>Joined</th></tr></thead>
        <tbody>
        <?php if (empty($recentUsers)): ?>
        <tr><td colspan="7" style="text-align:center;color:var(--admin-muted);padding:20px;">No users yet.</td></tr>
        <?php else: foreach ($recentUsers as $u): ?>
        <tr>
          <td><strong><?= sanitize($u['username']) ?></strong></td>
          <td style="color:var(--admin-muted);font-size:.78rem;"><?= sanitize($u['email']) ?></td>
          <td style="color:var(--admin-gold);">Rs <?= number_format($u['balance'] ?? 0) ?></td>
          <td style="color:var(--admin-success);">Rs <?= number_format($u['total_earned'] ?? 0) ?></td>
          <td><span class="badge badge-info"><?= sanitize($u['plan'] ?? 'Basic') ?></span></td>
          <td><span class="badge <?= ($u['status']??'active')==='active'?'badge-success':'badge-danger' ?>"><?= sanitize($u['status'] ?? 'active') ?></span></td>
          <td style="color:var(--admin-muted);font-size:.75rem;"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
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
