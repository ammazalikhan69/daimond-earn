<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();

$user = currentUser();
if (!$user) { logoutUser(); redirect('/login.php'); }

$referralEarnings = 0;
$referrals = readJson('referrals');
foreach ($referrals as $ref) {
    if ($ref['referrer_id'] === $user['id'] && !empty($ref['reward_paid'])) {
        $referralEarnings += REFERRAL_REWARD;
    }
}

// Get referrer username
$referrerUsername = '';
if (!empty($user['referred_by'])) {
    $referrer = findById('users', $user['referred_by']);
    $referrerUsername = $referrer ? ('@' . $referrer['username']) : '';
}

$refUrl      = SITE_URL . '/register.php?ref=' . $user['referral_code'];
$dailyEarned = getDailyEarnings($user['id']);
$progress    = MAX_DAILY_EARNINGS > 0 ? min(100, round(($dailyEarned / MAX_DAILY_EARNINGS) * 100)) : 0;
$csrf        = generateCsrfToken();

$notice       = getSetting('notice', '');
$wa1Link      = getSetting('whatsapp_group_1', '#');
$wa2Link      = getSetting('whatsapp_group_2', '#');
$activeOffers = getActiveOffers();

// Plan expiry countdown
$planExpiresAt = $user['plan_expires_at'] ?? '';
$planExpirySec = ($planExpiresAt && $user['plan'] !== 'Basic') ? max(0, strtotime($planExpiresAt) - time()) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Dashboard – <?= SITE_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<meta name="csrf-token" content="<?= sanitize($csrf) ?>">
</head>
<body data-page="home">
<div class="page-wrapper">

  <!-- Top Bar -->
  <div class="top-bar">
    <div class="logo">
      <span>💰</span>
      <span><?= SITE_NAME ?></span>
    </div>
    <button class="notif-btn" onclick="showToast('No new notifications','info')">
      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
        <path d="M13.73 21a2 2 0 01-3.46 0"/>
      </svg>
      <span class="notif-dot"></span>
    </button>
  </div>

  <?php if ($notice): ?>
  <div style="margin:0 12px 10px;">
    <div class="alert alert-info" style="font-size:.8rem;margin-bottom:0;padding:9px 13px;">
      <span>📢</span><span><?= sanitize($notice) ?></span>
    </div>
  </div>
  <?php endif; ?>

  <?php foreach ($activeOffers as $offer): ?>
  <div class="offer-card" style="margin:0 12px 10px;border-radius:16px;overflow:hidden;background:linear-gradient(135deg,rgba(99,102,241,.18),rgba(37,99,235,.12));border:1px solid rgba(99,102,241,.3);box-shadow:0 8px 24px rgba(0,0,0,.2);">
    <div style="padding:14px 16px;">
      <div style="font-size:.85rem;color:#e2e8f0;line-height:1.6;margin-bottom:<?= !empty($offer['timer_end']) ? '10px' : '0' ?>;"><?= nl2br(sanitize($offer['message'])) ?></div>
      <?php if (!empty($offer['timer_end'])): ?>
      <div class="offer-timer" data-timer-end="<?= sanitize($offer['timer_end']) ?>"
           style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
        <?php foreach (['days'=>'Days','hrs'=>'Hrs','min'=>'Min','sec'=>'Sec'] as $cls=>$lbl): ?>
        <div style="background:rgba(0,0,0,.3);border-radius:8px;padding:7px 10px;text-align:center;min-width:42px;border:1px solid rgba(255,255,255,.1);">
          <div style="font-size:1.1rem;font-weight:800;color:#fff;font-variant-numeric:tabular-nums;line-height:1;" class="offer-<?= $cls ?>">00</div>
          <div style="font-size:.55rem;color:#a5b4fc;text-transform:uppercase;letter-spacing:.7px;margin-top:2px;"><?= $lbl ?></div>
        </div>
        <?php if ($cls !== 'sec'): ?><span style="font-size:1.1rem;font-weight:800;color:#fbbf24;line-height:1;">:</span><?php endif; ?>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <?php if (!empty($offer['poster_url'])): ?>
    <div><img src="<?= sanitize($offer['poster_url']) ?>" alt="Offer" style="width:100%;display:block;max-height:180px;object-fit:cover;"></div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>

  <!-- Balance Card -->
  <div class="balance-card">
    <div class="balance-card-inner">
      <div class="balance-left">
        <div class="balance-label">Total Balance</div>
        <div class="balance-amount" id="user-balance"><?= formatCurrency($user['balance']) ?></div>
        <div class="referral-badge">
          <div class="ref-label">Referred by</div>
          <div class="ref-username"><?= $referrerUsername ?: 'Direct Join' ?></div>
          <?php if ($referralEarnings > 0): ?>
          <div class="ref-amount">Referral earnings: <?= formatCurrency($referralEarnings) ?></div>
          <?php endif; ?>
        </div>
      </div>
      <div class="balance-right">
        <div class="username-tag"><?= sanitize($user['username']) ?></div>
        <div class="avatar-wrap">
          <img src="<?= getUserAvatar($user) ?>" alt="Avatar" width="44" height="44" style="border-radius:50%;object-fit:cover;background:rgba(255,255,255,.1);">
          <div class="avatar-online"></div>
        </div>
        <div class="user-info-tag">
          <div class="full-name"><?= sanitize($user['username']) ?></div>
          <div class="status-badge">
            <span class="check-icon">✓</span>
            <span class="status-text"><?= $user['verified'] ? 'Verified' : 'Pending' ?></span>
          </div>
          <div class="plan-badge">⭐ <?= sanitize($user['plan']) ?></div>
          <?php if ($planExpirySec > 0): ?>
          <div id="plan-expiry-countdown" data-expires="<?= (int)strtotime($planExpiresAt) ?>"
               style="font-size:.65rem;color:#f59e0b;margin-top:3px;font-weight:600;">
            ⏳ Loading…
          </div>
          <?php elseif ($planExpiresAt && $user['plan'] !== 'Basic'): ?>
          <div style="font-size:.65rem;color:#f43f5e;margin-top:3px;font-weight:600;">⚠️ Plan expired</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Referral Box -->
  <div class="referral-box">
    <div style="min-width:0;flex:1">
      <div class="ref-box-label">🔗 My Referral Link</div>
      <div class="ref-box-link" id="ref-link-text"><?= sanitize(str_replace(['https://','http://'], '', $refUrl)) ?></div>
    </div>
    <button class="copy-btn" onclick="copyRefLink('<?= htmlspecialchars($refUrl, ENT_QUOTES) ?>')">COPY</button>
  </div>

  <!-- Stats Row -->
  <div class="stats-row">
    <div class="stat-item">
      <div class="stat-icon-wrap">
        <!-- Ads: animated bar chart with play dot -->
        <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
          <rect x="2"  y="19" width="6" height="11" rx="2" fill="#3b82f6" opacity=".5"/>
          <rect x="10" y="13" width="6" height="17" rx="2" fill="#3b82f6" opacity=".75"/>
          <rect x="18" y="7"  width="6" height="23" rx="2" fill="#3b82f6"/>
          <circle cx="27" cy="7" r="3.5" fill="#60a5fa"/>
          <path d="M26 5.8l2.5 1.2-2.5 1.2V5.8z" fill="#fff"/>
        </svg>
      </div>
      <div class="stat-val"><?= number_format($user['ads_watched']) ?></div>
      <div class="stat-lbl">Ads Watched</div>
    </div>
    <div class="stat-item">
      <div class="stat-icon-wrap">
        <!-- Tasks: clipboard check -->
        <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
          <rect x="5" y="6" width="18" height="22" rx="3" fill="#f59e0b" opacity=".2"/>
          <rect x="5" y="6" width="18" height="22" rx="3" stroke="#f59e0b" stroke-width="1.5"/>
          <rect x="10" y="3" width="8" height="5" rx="1.5" fill="#f59e0b"/>
          <path d="M10 16l3 3 6-6" stroke="#f59e0b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
      </div>
      <div class="stat-val"><?= number_format($user['tasks_completed']) ?></div>
      <div class="stat-lbl">Tasks Done</div>
    </div>
    <div class="stat-item">
      <div class="stat-icon-wrap">
        <!-- Earnings: coin stack with sparkle -->
        <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
          <ellipse cx="16" cy="24" rx="9" ry="3" fill="#10b981" opacity=".3"/>
          <ellipse cx="16" cy="20" rx="9" ry="3" fill="#10b981" opacity=".5"/>
          <ellipse cx="16" cy="16" rx="9" ry="3" fill="#10b981" opacity=".8"/>
          <ellipse cx="16" cy="12" rx="9" ry="3" fill="#10b981"/>
          <path d="M24 7l1.5-2M26 10l2-.5M24 13l1.5 1.5" stroke="#6ee7b7" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
      </div>
      <div class="stat-val"><?= formatCurrency($user['total_earned']) ?></div>
      <div class="stat-lbl">Total Earned</div>
    </div>
  </div>

  <div class="divider"></div>

  <!-- MY ACCOUNT -->
  <div class="section-title">My Account</div>
  <div class="icon-grid">

    <!-- Salary: Coin with dollar/rupee -->
    <a href="/user/salary.php" class="icon-item">
      <div class="icon-box ib-teal">
        <svg viewBox="0 0 24 24" fill="none">
          <circle cx="12" cy="12" r="7" stroke="#4ade80" stroke-width="1.6"/>
          <circle cx="12" cy="12" r="4.5" stroke="#4ade80" stroke-width="1.2" stroke-dasharray="2 1.5" opacity=".5"/>
          <path d="M12 7.5v9M10 9.5c0-1.1 1-1.8 2-1.8s2 .8 2 1.8-1 1.5-2 1.5-2 .8-2 1.8 1 1.8 2 1.8 2-.8 2-1.8" stroke="#4ade80" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
      </div>
      <span class="icon-label">Salary</span>
    </a>

    <!-- Deposit History: Credit card + clock -->
    <a href="/user/deposit.php" class="icon-item">
      <div class="icon-box ib-navy">
        <svg viewBox="0 0 24 24" fill="none">
          <rect x="2" y="6" width="14" height="9" rx="2" stroke="#60a5fa" stroke-width="1.5"/>
          <path d="M2 10h14" stroke="#60a5fa" stroke-width="1.5"/>
          <path d="M5 13.5h3" stroke="#60a5fa" stroke-width="1.5" stroke-linecap="round"/>
          <circle cx="18.5" cy="15.5" r="3.5" stroke="#60a5fa" stroke-width="1.4"/>
          <path d="M18.5 13.8v1.7l1 1" stroke="#60a5fa" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
      </div>
      <span class="icon-label">Deposit</span>
    </a>

    <!-- Withdraw: Wallet with arrow out -->
    <a href="/user/wallet.php" class="icon-item">
      <div class="icon-box ib-slate">
        <svg viewBox="0 0 24 24" fill="none">
          <path d="M3 7h12a2 2 0 012 2v6a2 2 0 01-2 2H3V7z" stroke="#34d399" stroke-width="1.5"/>
          <path d="M17 10h2a2 2 0 010 4h-2" stroke="#34d399" stroke-width="1.5"/>
          <circle cx="11" cy="13" r="1.2" fill="#34d399"/>
          <path d="M20 7V5M22 5h-4M21 3l-1 2" stroke="#34d399" stroke-width="1.4" stroke-linecap="round"/>
        </svg>
      </div>
      <span class="icon-label">Withdraw</span>
    </a>

    <!-- Transactions: Two-way arrows -->
    <a href="/user/transactions.php" class="icon-item">
      <div class="icon-box ib-purple">
        <svg viewBox="0 0 24 24" fill="none">
          <path d="M7 4L3 8l4 4" stroke="#c084fc" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M3 8h12a3 3 0 013 3" stroke="#c084fc" stroke-width="1.6" stroke-linecap="round"/>
          <path d="M17 20l4-4-4-4" stroke="#c084fc" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M21 16H9a3 3 0 01-3-3" stroke="#c084fc" stroke-width="1.6" stroke-linecap="round"/>
        </svg>
      </div>
      <span class="icon-label">History</span>
    </a>

    <!-- My Plan: Diamond/gem -->
    <a href="/user/plan.php" class="icon-item">
      <div class="icon-box ib-maroon">
        <svg viewBox="0 0 24 24" fill="none">
          <path d="M6 3h12l4 5.5L12 21 2 8.5 6 3z" stroke="#fb7185" stroke-width="1.5" stroke-linejoin="round"/>
          <path d="M2 8.5h20M6 3l3 5.5M18 3l-3 5.5M9 8.5L12 21M15 8.5L12 21" stroke="#fb7185" stroke-width="1.2" stroke-linejoin="round" opacity=".65"/>
        </svg>
      </div>
      <span class="icon-label">My Plan</span>
    </a>

    <!-- My Team: Network nodes -->
    <a href="/user/referral.php" class="icon-item">
      <div class="icon-box ib-dkblue">
        <svg viewBox="0 0 24 24" fill="none">
          <circle cx="12" cy="5" r="2.5" stroke="#a5b4fc" stroke-width="1.5" fill="#a5b4fc" fill-opacity=".2"/>
          <circle cx="5"  cy="17" r="2.5" stroke="#a5b4fc" stroke-width="1.5" fill="#a5b4fc" fill-opacity=".2"/>
          <circle cx="19" cy="17" r="2.5" stroke="#a5b4fc" stroke-width="1.5" fill="#a5b4fc" fill-opacity=".2"/>
          <path d="M12 7.5V11.5M10 11.5L5 14.5M14 11.5l5 3" stroke="#a5b4fc" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
      </div>
      <span class="icon-label">My Team</span>
    </a>

    <!-- Admin Contact: Headset -->
    <a href="/user/support.php" class="icon-item">
      <div class="icon-box ib-forest">
        <svg viewBox="0 0 24 24" fill="none">
          <path d="M3 11.5A9 9 0 0121 11.5" stroke="#34d399" stroke-width="1.5" stroke-linecap="round"/>
          <rect x="2" y="11" width="3" height="6" rx="1.5" stroke="#34d399" stroke-width="1.5"/>
          <rect x="19" y="11" width="3" height="6" rx="1.5" stroke="#34d399" stroke-width="1.5"/>
          <path d="M21 17c0 2.5-2 4-5 4H13" stroke="#34d399" stroke-width="1.5" stroke-linecap="round"/>
          <rect x="11" y="19" width="4" height="2.5" rx="1.2" fill="#34d399"/>
        </svg>
      </div>
      <span class="icon-label">Support</span>
    </a>

    <!-- Tasks: Checklist with star -->
    <a href="/user/tasks.php" class="icon-item">
      <div class="icon-box ib-green">
        <svg viewBox="0 0 24 24" fill="none">
          <rect x="4" y="3" width="13" height="18" rx="2" stroke="#86efac" stroke-width="1.5"/>
          <path d="M9 3h6v3H9z" fill="#86efac" opacity=".5" stroke="#86efac" stroke-width="1.2"/>
          <path d="M8 11l2.5 2.5 4.5-4.5" stroke="#86efac" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M8 16h5" stroke="#86efac" stroke-width="1.4" stroke-linecap="round"/>
          <path d="M19 6l.6 1.3 1.4.2-1 1 .2 1.4L19 9.3l-1.2.6.2-1.4-1-1 1.4-.2z" fill="#fbbf24" stroke="#fbbf24" stroke-width=".5"/>
        </svg>
      </div>
      <span class="icon-label">Tasks</span>
    </a>

  </div>

  <div class="divider"></div>

  <!-- COMMUNITY -->
  <div class="section-title">Community</div>
  <div class="icon-grid three-col">

    <!-- Watch Ads: Film clapperboard with play -->
    <a href="/user/ads.php" class="icon-item">
      <div class="icon-box ib-navy">
        <svg viewBox="0 0 24 24" fill="none">
          <rect x="2" y="5" width="20" height="15" rx="2.5" stroke="#60a5fa" stroke-width="1.5"/>
          <path d="M2 9.5h20" stroke="#60a5fa" stroke-width="1.5"/>
          <path d="M7 5V9.5M12 5V9.5M17 5V9.5" stroke="#60a5fa" stroke-width="1.5" stroke-linecap="round"/>
          <path d="M9.5 13l4.5 2.5-4.5 2.5V13z" fill="#60a5fa"/>
        </svg>
      </div>
      <span class="icon-label">Watch Ads</span>
    </a>

    <!-- WhatsApp Group -->
    <a href="<?= sanitize($wa1Link) ?>" target="_blank" class="icon-item">
      <div class="icon-box ib-forest">
        <svg viewBox="0 0 24 24" fill="none">
          <path d="M17 10a5 5 0 11-10 0 5 5 0 0110 0z" stroke="#4ade80" stroke-width="1.4"/>
          <path d="M3 21c0-3.3 2.7-6 6-6h6c3.3 0 6 2.7 6 6" stroke="#4ade80" stroke-width="1.4" stroke-linecap="round"/>
          <circle cx="19" cy="8" r="3" fill="none" stroke="#4ade80" stroke-width="1.3"/>
          <path d="M22 13.5c.6.6 1 1.4 1 2.5" stroke="#4ade80" stroke-width="1.3" stroke-linecap="round"/>
        </svg>
      </div>
      <span class="icon-label">WA Group</span>
    </a>

    <!-- WhatsApp Channel -->
    <a href="<?= sanitize($wa2Link) ?>" target="_blank" class="icon-item">
      <div class="icon-box ib-blue2">
        <svg viewBox="0 0 24 24" fill="none">
          <path d="M12 3C7 3 3 6.6 3 11c0 2.2 1 4.2 2.7 5.6L5 20l3.7-1.2C9.7 19.6 10.8 20 12 20c5 0 9-3.6 9-9s-4-8-9-8z" stroke="#38bdf8" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M8 11h.01M12 11h.01M16 11h.01" stroke="#38bdf8" stroke-width="2" stroke-linecap="round"/>
        </svg>
      </div>
      <span class="icon-label">WA Channel</span>
    </a>

  </div>

  <!-- Earnings Card -->
  <div class="earnings-card">
    <div class="earn-item">
      <div class="earn-lbl">Today</div>
      <div class="earn-val gold"><?= formatCurrency($dailyEarned) ?></div>
    </div>
    <div class="earn-item">
      <div class="earn-lbl">Daily Limit</div>
      <div class="earn-val white"><?= formatCurrency(MAX_DAILY_EARNINGS) ?></div>
    </div>
    <div class="earn-item">
      <div class="earn-lbl">Progress</div>
      <div class="earn-val cyan"><?= $progress ?>%</div>
    </div>
  </div>

  <!-- Daily progress bar -->
  <div style="margin:0 12px 14px;">
    <div class="timer-bar" style="height:8px;border-radius:6px;">
      <div class="timer-fill" style="width:<?= $progress ?>%;border-radius:6px;"></div>
    </div>
    <div style="display:flex;justify-content:space-between;margin-top:5px;">
      <span style="font-size:.68rem;color:var(--text-muted);">Earned today: <?= formatCurrency($dailyEarned) ?></span>
      <span style="font-size:.68rem;color:var(--text-muted);"><?= $progress ?>% of daily limit</span>
    </div>
  </div>

  <!-- Footer Totals -->
  <div class="footer-totals">
    <div class="ft-item">
      <div class="ft-lbl">Total Earned</div>
      <div class="ft-val" style="color:var(--gold)"><?= formatCurrency($user['total_earned']) ?></div>
    </div>
    <div class="ft-item">
      <div class="ft-lbl">Ads Watched</div>
      <div class="ft-val"><?= number_format($user['ads_watched']) ?></div>
    </div>
    <div class="ft-item">
      <div class="ft-lbl">Tasks Done</div>
      <div class="ft-val"><?= number_format($user['tasks_completed']) ?></div>
    </div>
  </div>

</div>

<!-- Bottom Nav -->
<nav class="bottom-nav">
  <a href="/user/salary.php" class="nav-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <circle cx="12" cy="12" r="9"/><line x1="12" y1="7" x2="12" y2="9"/>
      <path d="M9.5 9.5C10 8.5 11 8 12 8c1.5 0 2.5 1 2.5 2 0 2.5-5 2.5-5 5 0 1 .5 2 2.5 2 1.5 0 2.5-.8 3-2"/>
      <line x1="12" y1="15" x2="12" y2="17"/>
    </svg>
    <span class="nav-label">Salary</span>
  </a>
  <a href="/user/deposit.php" class="nav-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <rect x="2" y="5" width="20" height="14" rx="2.5"/><line x1="2" y1="10" x2="22" y2="10"/>
      <path d="M7 15h2M13 15h4"/>
    </svg>
    <span class="nav-label">Deposit</span>
  </a>
  <a href="/dashboard.php" class="nav-item">
    <div class="nav-home-btn">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>
      </svg>
    </div>
    <span class="nav-label" style="color:var(--accent-cyan);font-weight:700;">Home</span>
  </a>
  <a href="/user/plan.php" class="nav-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 21 12 17.77 5.82 21 7 14.14 2 9.27l6.91-1.01z"/>
    </svg>
    <span class="nav-label">Plan</span>
  </a>
  <a href="/user/profile.php" class="nav-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>
    </svg>
    <span class="nav-label">Profile</span>
  </a>
</nav>

<?php include __DIR__ . '/user/partials/live_support.php'; ?>
<script src="/assets/js/main.js"></script>
<script>
// ── Offer countdown timers ─────────────────────────────
document.querySelectorAll('.offer-timer[data-timer-end]').forEach(function(el) {
    function tick() {
        var end  = new Date(el.dataset.timerEnd).getTime();
        var diff = Math.max(0, Math.floor((end - Date.now()) / 1000));
        if (diff <= 0) { el.style.opacity = '0.4'; return; }
        var d = Math.floor(diff / 86400);
        var h = Math.floor((diff % 86400) / 3600);
        var m = Math.floor((diff % 3600) / 60);
        var s = diff % 60;
        var pad = function(n) { return String(n).padStart(2, '0'); };
        var days = el.querySelector('.offer-days');
        var hrs  = el.querySelector('.offer-hrs');
        var min  = el.querySelector('.offer-min');
        var sec  = el.querySelector('.offer-sec');
        if (days) days.textContent = pad(d);
        if (hrs)  hrs.textContent  = pad(h);
        if (min)  min.textContent  = pad(m);
        if (sec)  sec.textContent  = pad(s);
    }
    tick();
    setInterval(tick, 1000);
});

// ── Plan expiry countdown ──────────────────────────────
var pec = document.getElementById('plan-expiry-countdown');
if (pec) {
    var expiresTs = parseInt(pec.dataset.expires, 10) * 1000;
    function tickExpiry() {
        var diff = Math.max(0, Math.floor((expiresTs - Date.now()) / 1000));
        if (diff <= 0) { pec.textContent = '⚠️ Plan expired'; pec.style.color = '#f43f5e'; return; }
        var d = Math.floor(diff / 86400);
        var h = Math.floor((diff % 86400) / 3600);
        var m = Math.floor((diff % 3600) / 60);
        var s = diff % 60;
        var pad = function(n) { return String(n).padStart(2, '0'); };
        if (d > 0) {
            pec.textContent = '⏳ ' + d + 'd ' + pad(h) + 'h ' + pad(m) + 'm left';
        } else {
            pec.textContent = '⏳ ' + pad(h) + ':' + pad(m) + ':' + pad(s) + ' left';
        }
    }
    tickExpiry();
    setInterval(tickExpiry, 1000);
}
</script>
</body>
</html>
