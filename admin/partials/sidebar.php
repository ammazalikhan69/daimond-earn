<?php $cur = basename($_SERVER['PHP_SELF']); ?>
<aside class="admin-sidebar" id="admin-sidebar">
  <div class="sidebar-logo">
    🛡️ <?= getSetting('site_name', SITE_NAME) ?>
    <span>Admin Panel</span>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section-title">Overview</div>
    <a href="/admin/index.php" class="sidebar-link <?= $cur==='index.php'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
      Dashboard
    </a>
    <a href="/admin/db_health.php" class="sidebar-link <?= $cur==='db_health.php'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
      DB Health
    </a>

    <div class="nav-section-title">Manage</div>
    <a href="/admin/offers.php" class="sidebar-link <?= $cur==='offers.php'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
      Offers
      <?php
      $activeOfferCount = count(array_filter(readJson('offers'), fn($o) => !empty($o['active'])));
      if ($activeOfferCount > 0): ?>
      <span style="margin-left:auto;background:rgba(245,158,11,.8);color:#000;font-size:.62rem;font-weight:700;padding:1px 6px;border-radius:9px;min-width:18px;text-align:center;"><?= $activeOfferCount ?></span>
      <?php endif; ?>
    </a>
    <a href="/admin/plans.php" class="sidebar-link <?= $cur==='plans.php'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 21 12 17.77 5.82 21 7 14.14 2 9.27l6.91-1.01z"/></svg>
      Plans
    </a>
    <a href="/admin/security.php" class="sidebar-link <?= $cur==='security.php'?'active':'' ?>" style="position:relative">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
      Security
      <?php
      $secSum = getSecuritySummary();
      $secAlerts = count($secSum['flagged_users']) + count($secSum['suspicious_referrals']);
      if ($secAlerts > 0): ?>
      <span style="margin-left:auto;background:#f43f5e;color:#fff;font-size:.62rem;font-weight:700;padding:1px 6px;border-radius:9px;min-width:18px;text-align:center;"><?= $secAlerts ?></span>
      <?php endif; ?>
    </a>
    <a href="/admin/users.php" class="sidebar-link <?= $cur==='users.php'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
      Users
    </a>
    <a href="/admin/ads.php" class="sidebar-link <?= $cur==='ads.php'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/><polygon points="10 8 16 11 10 14 10 8" fill="currentColor" stroke="none"/></svg>
      Ads
    </a>
    <a href="/admin/tasks.php" class="sidebar-link <?= $cur==='tasks.php'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12l2 2 4-4"/></svg>
      Tasks
    </a>

    <div class="nav-section-title">Finance</div>
    <a href="/admin/payment_methods.php" class="sidebar-link <?= $cur==='payment_methods.php'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/><circle cx="6" cy="15" r="1" fill="currentColor"/><path d="M10 15h4"/></svg>
      Payment Methods
    </a>
    <a href="/admin/submissions.php" class="sidebar-link <?= $cur==='submissions.php'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><line x1="10" y1="9" x2="8" y2="9"/></svg>
      Submissions
    </a>
    <a href="/admin/withdrawals.php" class="sidebar-link <?= $cur==='withdrawals.php'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
      Withdrawals
    </a>
    <a href="/admin/deposits.php" class="sidebar-link <?= $cur==='deposits.php'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/><path d="M7 15h.01M11 15h2"/></svg>
      Deposits
    </a>
    <a href="/admin/transactions.php" class="sidebar-link <?= $cur==='transactions.php'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 16V4m0 0L3 8m4-4l4 4"/><path d="M17 8v12m0 0l4-4m-4 4l-4-4"/></svg>
      Transactions
    </a>

    <div class="nav-section-title">Support</div>
    <?php
    $chatUnread = array_sum(array_map(fn($c) => $c['unread_admin'] ?? 0, readJson('chats')));
    ?>
    <a href="/admin/chat.php" class="sidebar-link <?= $cur==='chat.php'?'active':'' ?>" style="position:relative">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
      Live Chat
      <?php if ($chatUnread > 0): ?>
      <span style="margin-left:auto;background:#f43f5e;color:#fff;font-size:.62rem;font-weight:700;padding:1px 6px;border-radius:9px;min-width:18px;text-align:center;"><?= $chatUnread ?></span>
      <?php endif; ?>
    </a>

    <div class="nav-section-title">Config</div>
    <a href="/admin/salary.php" class="sidebar-link <?= $cur==='salary.php'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/><circle cx="19" cy="5" r="3" fill="currentColor" stroke="none" opacity=".4"/></svg>
      Salary
    </a>
    <a href="/admin/settings.php" class="sidebar-link <?= $cur==='settings.php'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
      Settings
    </a>

    <div class="nav-section-title">Account</div>
    <a href="/admin/logout.php" class="sidebar-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Logout
    </a>
  </nav>
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="s-avatar"><?= strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)) ?></div>
      <div>
        <div class="s-name"><?= sanitize($_SESSION['admin_name'] ?? 'Admin') ?></div>
        <div class="s-role">Administrator</div>
      </div>
    </div>
  </div>
</aside>
