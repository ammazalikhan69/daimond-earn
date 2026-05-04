<?php $cur = basename($_SERVER['PHP_SELF']); ?>
<nav class="bottom-nav">
  <a href="/user/salary.php" class="nav-item <?= $cur==='salary.php'?'active':'' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <circle cx="12" cy="12" r="9"/><line x1="12" y1="7" x2="12" y2="9"/>
      <path d="M9.5 9.5C10 8.5 11 8 12 8c1.5 0 2.5 1 2.5 2 0 2.5-5 2.5-5 5 0 1 .5 2 2.5 2 1.5 0 2.5-.8 3-2"/>
      <line x1="12" y1="15" x2="12" y2="17"/>
    </svg>
    <span class="nav-label">Salary</span>
  </a>
  <a href="/user/deposit.php" class="nav-item <?= $cur==='deposit.php'?'active':'' ?>">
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
    <span class="nav-label">Home</span>
  </a>
  <a href="/user/plan.php" class="nav-item <?= $cur==='plan.php'?'active':'' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 21 12 17.77 5.82 21 7 14.14 2 9.27l6.91-1.01z"/>
    </svg>
    <span class="nav-label">Plan</span>
  </a>
  <a href="/user/profile.php" class="nav-item <?= $cur==='profile.php'?'active':'' ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>
    </svg>
    <span class="nav-label">Profile</span>
  </a>
</nav>

<?php include __DIR__ . '/live_support.php'; ?>
