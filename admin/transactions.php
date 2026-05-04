<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$filter  = sanitizeInput($_GET['filter'] ?? 'all');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;

// Use request cache — readJson('transactions') cached after first call
$allTx = readJson('transactions');
$totalCredit = 0.0;
$totalDebit  = 0.0;
foreach ($allTx as $t) {
    if ($t['type'] === 'credit') $totalCredit += $t['amount'];
    else $totalDebit += $t['amount'];
}

$filterFn = match($filter) {
    'credit' => fn($t) => ($t['type'] ?? '') === 'credit',
    'debit'  => fn($t) => ($t['type'] ?? '') === 'debit',
    default  => null,
};

$pg = readJsonPaginated('transactions', $page, $perPage, $filterFn, 'desc');

// Build lightweight user map for just the current page
$pageUserIds = array_unique(array_column($pg['items'], 'user_id'));
$usersById   = [];
if (!empty($pageUserIds)) {
    foreach (readJson('users') as $u) {
        if (in_array($u['id'], $pageUserIds, true)) {
            $usersById[$u['id']] = $u;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Transactions – Admin</title>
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
      <h1>All Transactions</h1>
    </div>
    <div class="topbar-actions">
      <span style="font-size:.82rem;color:var(--admin-muted);"><?= number_format($pg['total']) ?> records</span>
    </div>
  </div>
  <div class="admin-content">

    <div class="stats-grid" style="grid-template-columns:1fr 1fr;max-width:500px;margin-bottom:20px;">
      <div class="stat-card">
        <div class="sc-icon">⬆️</div>
        <div class="sc-label">Total Credits</div>
        <div class="sc-value" style="font-size:1.2rem;color:var(--admin-success);">Rs <?= number_format($totalCredit) ?></div>
      </div>
      <div class="stat-card">
        <div class="sc-icon">⬇️</div>
        <div class="sc-label">Total Debits</div>
        <div class="sc-value" style="font-size:1.2rem;color:var(--admin-danger);">Rs <?= number_format($totalDebit) ?></div>
      </div>
    </div>

    <div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap;">
      <a href="?filter=all"    class="btn <?= $filter==='all'   ?'btn-primary':'btn-outline' ?> btn-sm">All</a>
      <a href="?filter=credit" class="btn <?= $filter==='credit'?'btn-success':'btn-outline' ?> btn-sm">Credits</a>
      <a href="?filter=debit"  class="btn <?= $filter==='debit' ?'btn-danger' :'btn-outline' ?> btn-sm">Debits</a>
    </div>

    <div class="admin-table-wrap">
      <div class="admin-table-header">
        <h3>Transaction Log</h3>
        <span style="font-size:.78rem;color:var(--admin-muted);">
          Showing <?= number_format($pg['from']) ?>–<?= number_format($pg['to']) ?>
        </span>
      </div>
      <table>
        <thead><tr><th>User</th><th>Type</th><th>Amount</th><th>Description</th><th>Date</th></tr></thead>
        <tbody>
        <?php if (empty($pg['items'])): ?>
        <tr><td colspan="5" style="text-align:center;padding:20px;color:var(--admin-muted);">No transactions.</td></tr>
        <?php else: foreach ($pg['items'] as $tx):
            $user = $usersById[$tx['user_id']] ?? null;
        ?>
        <tr>
          <td><strong><?= sanitize($user['username'] ?? 'Unknown') ?></strong></td>
          <td>
            <span class="badge <?= ($tx['type']==='credit')?'badge-success':'badge-danger' ?>">
              <?= ($tx['type']==='credit') ? '⬆ Credit' : '⬇ Debit' ?>
            </span>
          </td>
          <td style="font-weight:700;color:<?= ($tx['type']==='credit')?'var(--admin-success)':'var(--admin-danger)' ?>;">
            <?= ($tx['type']==='credit')?'+':'-' ?>Rs <?= number_format($tx['amount']) ?>
          </td>
          <td style="color:var(--admin-muted);font-size:.82rem;"><?= sanitize($tx['description'] ?? '') ?></td>
          <td style="font-size:.78rem;color:var(--admin-muted);"><?= date('d M Y H:i', strtotime($tx['created_at'])) ?></td>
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
