<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$user    = currentUser();
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$filterFn = fn($t) => $t['user_id'] === $user['id'];
$pg = readJsonPaginated('transactions', $page, $perPage, $filterFn, 'desc');
$txns = $pg['items'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Transactions – <?= SITE_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<style>
.pg-user-bar {
    display:flex;align-items:center;justify-content:space-between;
    padding:12px 16px;background:rgba(255,255,255,.04);
    border-top:1px solid rgba(255,255,255,.07);
    flex-wrap:wrap;gap:8px;
}
.pg-user-bar a {
    color:var(--accent-cyan);font-size:.82rem;padding:5px 14px;
    border:1px solid rgba(0,212,255,.35);border-radius:20px;text-decoration:none;
    transition:background .2s;
}
.pg-user-bar a:hover { background:rgba(0,212,255,.12); }
.pg-user-bar a.active { background:rgba(0,212,255,.2);border-color:var(--accent-cyan); }
.pg-user-bar .pg-info { font-size:.78rem;color:rgba(255,255,255,.4); }
</style>
</head>
<body data-page="transactions">
<div class="page-wrapper">

    <div class="page-header">
        <a href="/dashboard.php" class="back-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
        </a>
        <h1>📊 Transaction History</h1>
    </div>

    <div style="padding:12px 16px 4px;">
        <div style="font-size:.78rem;color:rgba(255,255,255,.4);">
            <?php if ($pg['total'] > 0): ?>
                Showing <?= $pg['from'] ?>–<?= $pg['to'] ?> of <?= number_format($pg['total']) ?> transactions
            <?php endif; ?>
        </div>
    </div>

    <div style="padding:4px 16px 80px;">
        <?php if (empty($txns)): ?>
        <div class="empty-state">
            <div class="empty-icon">📋</div>
            <p>No transactions yet. Start earning by watching ads!</p>
        </div>
        <?php else: foreach ($txns as $tx): ?>
        <div class="tx-row">
            <div class="tx-icon <?= $tx['type'] === 'credit' ? 'credit' : 'debit' ?>">
                <?= $tx['type'] === 'credit' ? '⬆️' : '⬇️' ?>
            </div>
            <div class="tx-desc">
                <div class="tx-title"><?= sanitize($tx['description'] ?? 'Transaction') ?></div>
                <div class="tx-date"><?= sanitize(formatDate($tx['created_at'])) ?></div>
            </div>
            <div class="tx-amount <?= $tx['type'] === 'credit' ? 'credit' : 'debit' ?>">
                <?= $tx['type'] === 'credit' ? '+' : '–' ?><?= formatCurrency($tx['amount']) ?>
            </div>
        </div>
        <?php endforeach; endif; ?>

        <!-- Pagination -->
        <?php if ($pg['pages'] > 1): ?>
        <div class="pg-user-bar">
            <span class="pg-info">Page <?= $pg['page'] ?> of <?= $pg['pages'] ?></span>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <?php if ($pg['page'] > 1): ?>
                <a href="?page=<?= $pg['page'] - 1 ?>">← Prev</a>
                <?php endif; ?>
                <?php
                $window = 2;
                for ($i = max(1, $pg['page']-$window); $i <= min($pg['pages'], $pg['page']+$window); $i++):
                ?>
                <a href="?page=<?= $i ?>" <?= $i===$pg['page']?'class="active"':'' ?>><?= $i ?></a>
                <?php endfor; ?>
                <?php if ($pg['page'] < $pg['pages']): ?>
                <a href="?page=<?= $pg['page'] + 1 ?>">Next →</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

</div>

<?php include __DIR__ . '/partials/bottom_nav.php'; ?>
<script src="/assets/js/main.js"></script>
</body>
</html>
