<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$user = currentUser();

/* Earnings */
$txns = array_filter(readJson('transactions'), fn($t) => $t['user_id'] === $user['id'] && $t['type'] === 'credit');
$txns = array_reverse(array_values($txns));
$thisMonth    = date('Y-m');
$monthlyEarned = array_sum(array_map(fn($t) => substr($t['created_at'],0,7)===$thisMonth ? $t['amount'] : 0, $txns));

/* Ticker */
$tickerText = getSetting('salary_ticker', 'Welcome to EarnZone! Complete tasks and earn daily rewards. Invite friends to earn bonus!');

/* Referral progress */
$refEnabled = getSetting('salary_ref_enabled', '1') === '1';
$refTarget  = (int)getSetting('salary_ref_target', 10);
$refBonus   = (float)getSetting('salary_ref_bonus', 500);

/* Count how many users were referred by this user */
$allUsers  = readJson('users');
$refCount  = count(array_filter($allUsers, fn($u) => ($u['referred_by'] ?? '') === ($user['referral_code'] ?? '')));
$refPct    = $refTarget > 0 ? min(100, round($refCount / $refTarget * 100)) : 0;
$refDone   = $refCount >= $refTarget;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Salary – <?= SITE_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<style>
/* Ticker */
.ticker-strip{
  background:linear-gradient(90deg,#0d1b3e,#0a1628);
  border-bottom:1px solid rgba(0,212,255,.15);
  overflow:hidden;white-space:nowrap;
  padding:8px 0;position:relative;
}
.ticker-strip::before,.ticker-strip::after{
  content:'';position:absolute;top:0;width:40px;height:100%;z-index:2;
}
.ticker-strip::before{left:0;background:linear-gradient(to right,#0d1b3e,transparent);}
.ticker-strip::after{right:0;background:linear-gradient(to left,#0d1b3e,transparent);}
.ticker-inner{display:inline-block;animation:tickerScroll 30s linear infinite;}
.ticker-inner span{color:#38bdf8;font-size:.78rem;font-weight:500;letter-spacing:.3px;}
.ticker-inner span::before{content:'📢 ';}
@keyframes tickerScroll{
  0%{transform:translateX(100vw)}
  100%{transform:translateX(-100%)}
}

/* Referral progress card */
.ref-progress-card{
  background:linear-gradient(135deg,rgba(99,102,241,.15),rgba(168,85,247,.08));
  border:1px solid rgba(99,102,241,.3);
  border-radius:16px;padding:18px 16px;margin:0 0 16px;
}
.ref-progress-title{font-size:.85rem;font-weight:700;color:#e2e8f0;margin-bottom:4px;display:flex;align-items:center;gap:8px;}
.ref-progress-sub{font-size:.72rem;color:rgba(255,255,255,.45);margin-bottom:12px;}
.ref-bar-wrap{background:rgba(255,255,255,.07);border-radius:99px;height:10px;margin-bottom:6px;overflow:hidden;}
.ref-bar-fill{
  height:100%;border-radius:99px;
  background:linear-gradient(90deg,#6366f1,#a855f7);
  transition:width 1s ease;position:relative;
}
.ref-bar-fill::after{
  content:'';position:absolute;right:0;top:0;width:6px;height:100%;
  background:rgba(255,255,255,.4);border-radius:99px;
  animation:barPulse 1.5s ease-in-out infinite;
}
@keyframes barPulse{0%,100%{opacity:.4}50%{opacity:1}}
.ref-stats{display:flex;justify-content:space-between;font-size:.72rem;color:rgba(255,255,255,.45);margin-bottom:12px;}
.ref-bonus-tag{
  background:rgba(99,102,241,.2);border:1px solid rgba(99,102,241,.35);
  border-radius:10px;padding:10px 14px;
  display:flex;align-items:center;justify-content:space-between;gap:10px;
}
.ref-bonus-label{font-size:.75rem;color:rgba(255,255,255,.5);}
.ref-bonus-val{font-size:1rem;font-weight:800;background:linear-gradient(90deg,#818cf8,#c084fc);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;}
.ref-done-badge{background:linear-gradient(90deg,#059669,#10b981);color:#fff;border-radius:8px;padding:10px 14px;text-align:center;font-size:.82rem;font-weight:700;}
</style>
</head>
<body data-page="salary">
<div class="page-wrapper">

    <!-- Scrolling Ticker -->
    <?php if ($tickerText): ?>
    <div class="ticker-strip">
      <div class="ticker-inner">
        <span><?= sanitize($tickerText) ?></span>
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
        <span><?= sanitize($tickerText) ?></span>
      </div>
    </div>
    <?php endif; ?>

    <div class="page-header">
        <a href="/dashboard.php" class="back-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
        </a>
        <h1>💵 Salary</h1>
    </div>

    <div style="padding:0 16px;">

        <!-- Monthly earnings card -->
        <div class="balance-card" style="margin-bottom:16px;">
            <div style="font-size:.85rem;color:rgba(255,255,255,.8);">This Month's Earnings</div>
            <div style="font-size:1.8rem;font-weight:800;margin-top:4px;"><?= formatCurrency($monthlyEarned) ?></div>
            <div style="font-size:.78rem;color:rgba(255,255,255,.6);margin-top:8px;">Daily Limit: <?= formatCurrency(MAX_DAILY_EARNINGS) ?>/day</div>
        </div>

        <!-- Referral Progress Bar -->
        <?php if ($refEnabled): ?>
        <div class="ref-progress-card">
            <div class="ref-progress-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="#a5b4fc" stroke-width="2" width="16" height="16" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                Referral Bonus Progress
            </div>
            <div class="ref-progress-sub">Refer <?= $refTarget ?> friends to unlock a bonus reward</div>

            <div class="ref-bar-wrap">
                <div class="ref-bar-fill" style="width:<?= $refPct ?>%"></div>
            </div>
            <div class="ref-stats">
                <span><?= $refCount ?> referred</span>
                <span><?= $refPct ?>% complete</span>
                <span>Target: <?= $refTarget ?></span>
            </div>

            <?php if ($refDone): ?>
            <div class="ref-done-badge">
                🎉 Target reached! Contact support to claim your Rs <?= number_format($refBonus, 0) ?> bonus!
            </div>
            <?php else: ?>
            <div class="ref-bonus-tag">
                <div>
                    <div class="ref-bonus-label">Reward on completion</div>
                    <div class="ref-bonus-val"><?= formatCurrency($refBonus) ?> Bonus</div>
                </div>
                <div style="font-size:.75rem;color:rgba(255,255,255,.4);text-align:right;">
                    <?= $refTarget - $refCount ?> more<br>to go
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    </div>

    <!-- Earning History -->
    <div style="padding:0 16px 80px;">
        <h3 style="font-size:.95rem;font-weight:700;margin-bottom:10px;">Earning History</h3>
        <?php if (empty($txns)): ?>
        <div class="empty-state">
            <div class="empty-icon">💰</div>
            <p>No earnings yet. Watch ads and complete tasks to earn!</p>
        </div>
        <?php else: foreach ($txns as $tx): ?>
        <div class="tx-row">
            <div class="tx-icon credit">💵</div>
            <div class="tx-desc">
                <div class="tx-title"><?= sanitize($tx['description'] ?? 'Credit') ?></div>
                <div class="tx-date"><?= sanitize(formatDate($tx['created_at'])) ?></div>
            </div>
            <div class="tx-amount credit">+<?= formatCurrency($tx['amount']) ?></div>
        </div>
        <?php endforeach; endif; ?>
    </div>

</div>

<?php include __DIR__ . '/partials/bottom_nav.php'; ?>
<script src="/assets/js/main.js"></script>
</body>
</html>
