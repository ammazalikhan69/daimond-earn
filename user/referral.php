<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$user = currentUser();
$refUrl = SITE_URL . '/register.php?ref=' . $user['referral_code'];

$referrals   = readJson('referrals');
$myReferrals = array_values(array_filter($referrals, fn($r) => $r['referrer_id'] === $user['id']));

$users = readJson('users');
$usersById = [];
foreach ($users as $u) $usersById[$u['id']] = $u;

$totalReferralEarnings = 0;
$rewardedCount = 0;
$pendingCount  = 0;
foreach ($myReferrals as $r) {
    if (!empty($r['reward_paid'])) { $totalReferralEarnings += REFERRAL_REWARD; $rewardedCount++; }
    else $pendingCount++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Team – <?= SITE_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<style>
/* ── Hero Banner ────────────────────────── */
.ref-hero {
  margin: 14px 12px 0;
  border-radius: 24px;
  padding: 22px 18px 20px;
  background: linear-gradient(140deg, #1e3a8a 0%, #2563eb 45%, #0284c7 80%, #0891b2 100%);
  position: relative; overflow: hidden;
  box-shadow: 0 18px 48px rgba(37,99,235,.45), inset 0 1px 0 rgba(255,255,255,.18);
}
.ref-hero::before {
  content: ''; position: absolute;
  top: -70px; right: -70px;
  width: 230px; height: 230px; border-radius: 50%;
  background: radial-gradient(circle, rgba(255,255,255,.18) 0%, transparent 70%);
}
.ref-hero::after {
  content: ''; position: absolute;
  bottom: -55px; left: -40px;
  width: 200px; height: 200px; border-radius: 50%;
  background: radial-gradient(circle, rgba(0,212,255,.25) 0%, transparent 70%);
}
.ref-hero-inner { position: relative; z-index: 1; }
.ref-hero-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
.ref-hero-title { font-size: 1.25rem; font-weight: 800; color: #fff; letter-spacing: -.4px; margin-bottom: 5px; }
.ref-hero-sub { font-size: .79rem; color: rgba(255,255,255,.82); line-height: 1.55; max-width: 200px; }
.ref-avatar-stack { display: flex; align-items: center; flex-shrink: 0; }
.ref-avatar-stack img {
  width: 38px; height: 38px; border-radius: 50%;
  border: 2.5px solid rgba(255,255,255,.35);
  margin-left: -12px; object-fit: cover;
  box-shadow: 0 4px 14px rgba(0,0,0,.35);
  background: rgba(255,255,255,.12);
}
.ref-avatar-stack img:first-child { margin-left: 0; }
.ref-avatar-more {
  width: 38px; height: 38px; border-radius: 50%;
  border: 2.5px solid rgba(255,255,255,.35);
  margin-left: -12px; background: rgba(0,0,0,.35);
  display: flex; align-items: center; justify-content: center;
  font-size: .68rem; font-weight: 800; color: #fff;
}
/* Hero Stats Strip */
.ref-hero-stats {
  display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;
}
.ref-hero-stat {
  background: rgba(0,0,0,.25); border-radius: 14px;
  padding: 11px 10px; text-align: center;
  border: 1px solid rgba(255,255,255,.12);
  backdrop-filter: blur(6px);
}
.ref-hero-stat .sv { font-size: 1.18rem; font-weight: 800; color: #fff; line-height: 1.1; }
.ref-hero-stat .sl { font-size: .67rem; color: rgba(255,255,255,.72); margin-top: 3px; text-transform: uppercase; letter-spacing: .7px; }

/* ── Earn Per Referral Badge ─────────── */
.ref-earn-badge {
  margin: 14px 12px;
  display: flex; align-items: center; gap: 12px;
  padding: 13px 16px;
  background: linear-gradient(135deg, rgba(245,158,11,.15), rgba(245,158,11,.06));
  border: 1px solid rgba(245,158,11,.3); border-radius: 16px;
  box-shadow: 0 6px 22px rgba(245,158,11,.1);
}
.ref-earn-icon {
  width: 42px; height: 42px; border-radius: 12px; flex-shrink: 0;
  background: linear-gradient(135deg, #b45309, #f59e0b);
  display: flex; align-items: center; justify-content: center;
  font-size: 1.3rem;
  box-shadow: 0 6px 18px rgba(245,158,11,.4);
}
.ref-earn-text .amount { font-size: 1.15rem; font-weight: 800; color: #f59e0b; }
.ref-earn-text .desc { font-size: .78rem; color: var(--text-muted); margin-top: 2px; line-height: 1.4; }

/* ── Code Card ───────────────────────── */
.ref-code-card {
  margin: 0 12px 12px;
  border-radius: 20px; overflow: hidden;
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  box-shadow: 0 12px 36px rgba(0,0,0,.28);
}
.ref-code-head {
  padding: 14px 16px;
  border-bottom: 1px solid rgba(255,255,255,.05);
  display: flex; align-items: center; justify-content: space-between;
}
.ref-code-head-title { font-size: .88rem; font-weight: 800; display: flex; align-items: center; gap: 8px; }
.ref-code-body { padding: 16px; }
.ref-link-display {
  background: rgba(255,255,255,.04); border: 1.5px solid rgba(255,255,255,.1);
  border-radius: 12px; padding: 11px 14px;
  font-size: .78rem; color: var(--text-light); line-height: 1.6;
  word-break: break-all; margin-bottom: 12px;
  cursor: pointer; transition: background .2s;
}
.ref-link-display:hover { background: rgba(255,255,255,.07); }
.ref-code-display {
  display: flex; align-items: center; justify-content: space-between;
  background: linear-gradient(135deg, rgba(0,212,255,.1), rgba(37,99,235,.1));
  border: 1.5px solid rgba(0,212,255,.25); border-radius: 14px;
  padding: 13px 16px; margin-bottom: 14px; cursor: pointer;
  transition: all .2s;
}
.ref-code-display:hover { background: linear-gradient(135deg, rgba(0,212,255,.15), rgba(37,99,235,.15)); }
.ref-code-label { font-size: .68rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; }
.ref-code-value { font-size: 1.35rem; font-weight: 900; color: var(--accent-cyan); letter-spacing: 4px; font-family: monospace; }
.ref-code-copy-hint { font-size: .7rem; color: var(--text-muted); display: flex; align-items: center; gap: 4px; }
.ref-share-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.ref-share-btn {
  display: flex; align-items: center; justify-content: center; gap: 8px;
  padding: 12px; border-radius: 12px; font-size: .83rem; font-weight: 700;
  border: none; cursor: pointer; transition: all .18s; letter-spacing: .2px;
}
.ref-share-btn:active { transform: scale(.96); }
.ref-share-copy {
  background: linear-gradient(135deg, #2563eb, #1d4ed8);
  color: #fff; box-shadow: 0 6px 20px rgba(37,99,235,.4);
}
.ref-share-wa {
  background: linear-gradient(135deg, #128c7e, #25d366);
  color: #fff; box-shadow: 0 6px 20px rgba(37,211,102,.3);
}

/* ── How It Works ────────────────────── */
.how-it-works {
  margin: 0 12px 16px;
  border-radius: 18px; overflow: hidden;
  background: var(--bg-card); border: 1px solid var(--border-color);
}
.how-head {
  padding: 13px 16px;
  border-bottom: 1px solid rgba(255,255,255,.05);
  font-size: .88rem; font-weight: 800;
}
.how-steps { padding: 14px 16px; display: flex; flex-direction: column; gap: 14px; }
.how-step { display: flex; align-items: flex-start; gap: 12px; }
.how-step-num {
  width: 30px; height: 30px; border-radius: 50%; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  font-size: .75rem; font-weight: 800; color: #fff;
}
.how-step:nth-child(1) .how-step-num { background: linear-gradient(135deg,#2563eb,#1d4ed8); }
.how-step:nth-child(2) .how-step-num { background: linear-gradient(135deg,#059669,#10b981); }
.how-step:nth-child(3) .how-step-num { background: linear-gradient(135deg,#d97706,#f59e0b); }
.how-step-body .how-step-title { font-size: .86rem; font-weight: 700; margin-bottom: 3px; }
.how-step-body .how-step-desc { font-size: .76rem; color: var(--text-muted); line-height: 1.5; }

/* ── Team Members ────────────────────── */
.team-section-head {
  display: flex; align-items: center; justify-content: space-between;
  padding: 6px 12px 10px; gap: 10px;
}
.team-section-title {
  font-size: .72rem; font-weight: 800; color: var(--text-muted);
  text-transform: uppercase; letter-spacing: 1.4px;
}
.team-section-count {
  font-size: .72rem; color: var(--text-muted);
  background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.08);
  padding: 3px 9px; border-radius: 99px;
}
.team-list { padding: 0 12px; }
.team-member {
  display: flex; align-items: center; gap: 12px;
  padding: 13px 14px; border-radius: 16px;
  background: var(--glass-bg); border: 1px solid var(--glass-border);
  margin-bottom: 10px; backdrop-filter: blur(8px);
  box-shadow: 0 8px 24px rgba(0,0,0,.16);
  transition: transform .18s, box-shadow .18s;
}
.team-member:hover { transform: translateY(-1px); box-shadow: 0 12px 32px rgba(0,0,0,.24); }
.team-member-av {
  width: 50px; height: 50px; border-radius: 50%;
  overflow: hidden; flex-shrink: 0;
  border: 2px solid rgba(255,255,255,.14);
  box-shadow: 0 6px 18px rgba(0,0,0,.28);
  background: rgba(255,255,255,.05);
}
.team-member-av img { width: 100%; height: 100%; object-fit: cover; }
.team-member-body { flex: 1; min-width: 0; }
.team-member-name { font-size: .92rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.team-member-pills { display: flex; gap: 6px; margin-top: 5px; flex-wrap: wrap; }
.team-member-pill {
  font-size: .66rem; padding: 2px 7px; border-radius: 99px;
  background: rgba(255,255,255,.05); border: 1px solid rgba(255,255,255,.08);
  color: var(--text-muted);
}
.team-member-right { text-align: right; flex-shrink: 0; }
.team-member-amount { font-size: .9rem; font-weight: 800; color: #10b981; }
.team-member-amount.pending { color: var(--warning); }
.team-member-status { font-size: .65rem; margin-top: 4px; }
.team-member-status.ok { color: #10b981; }
.team-member-status.pend { color: var(--warning); }

/* ── Empty State ─────────────────────── */
.ref-empty {
  margin: 6px 12px 20px;
  padding: 32px 20px; text-align: center;
  border-radius: 20px; background: var(--glass-bg);
  border: 1px dashed rgba(255,255,255,.1);
}
.ref-empty-icon { font-size: 2.8rem; margin-bottom: 12px; }
.ref-empty-title { font-size: 1rem; font-weight: 700; margin-bottom: 8px; }
.ref-empty-desc { font-size: .82rem; color: var(--text-muted); line-height: 1.65; max-width: 260px; margin: 0 auto 18px; }
</style>
</head>
<body data-page="referral">
<div class="page-wrapper">

  <!-- Header -->
  <div class="page-header">
    <a href="/dashboard.php" class="back-btn">
      <svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
    </a>
    <h1>👥 My Team</h1>
  </div>

  <!-- Hero Banner -->
  <div class="ref-hero">
    <div class="ref-hero-inner">
      <div class="ref-hero-top">
        <div>
          <div class="ref-hero-title">My Network</div>
          <div class="ref-hero-sub">Grow your team, expand your network, and earn through every member you bring on board.</div>
        </div>
        <div class="ref-avatar-stack">
          <?php
          $preview = array_slice($myReferrals, 0, 3);
          foreach ($preview as $ref):
            $ru = $usersById[$ref['referred_id']] ?? null;
            if (!$ru) continue;
          ?>
          <img src="<?= getUserAvatar($ru) ?>" alt="">
          <?php endforeach;
          if (count($myReferrals) > 3): ?>
          <div class="ref-avatar-more">+<?= count($myReferrals) - 3 ?></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="ref-hero-stats">
        <div class="ref-hero-stat">
          <div class="sv"><?= count($myReferrals) ?></div>
          <div class="sl">Total</div>
        </div>
        <div class="ref-hero-stat">
          <div class="sv"><?= $rewardedCount ?></div>
          <div class="sl">Rewarded</div>
        </div>
        <div class="ref-hero-stat">
          <div class="sv"><?= formatCurrency($totalReferralEarnings) ?></div>
          <div class="sl">Earned</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Network Marketing Banner -->
  <div style="margin:14px 12px;padding:16px;border-radius:18px;background:linear-gradient(135deg,rgba(168,85,247,.14),rgba(37,99,235,.1));border:1px solid rgba(168,85,247,.25);display:flex;align-items:flex-start;gap:14px;">
    <div style="width:44px;height:44px;border-radius:13px;background:linear-gradient(135deg,#7c3aed,#a855f7);display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0;box-shadow:0 6px 18px rgba(168,85,247,.4);">🌐</div>
    <div>
      <div style="font-size:.9rem;font-weight:800;color:#c4b5fd;margin-bottom:4px;">Network Marketing</div>
      <div style="font-size:.77rem;color:rgba(255,255,255,.65);line-height:1.55;">Build your network, grow your team, and earn passively. The bigger your team, the higher your income — no ceiling on what you can earn.</div>
    </div>
  </div>

  <!-- Referral Code Card -->
  <div class="ref-code-card">
    <div class="ref-code-head">
      <div class="ref-code-head-title">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--accent-cyan)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg>
        Share &amp; Earn
      </div>
      <span class="badge badge-success" style="font-size:.65rem;">Active</span>
    </div>
    <div class="ref-code-body">
      <!-- Referral Link -->
      <div class="ref-link-display" id="ref-link-text" onclick="copyRefLink()"><?= sanitize($refUrl) ?></div>

      <!-- Code Display -->
      <div class="ref-code-display" onclick="copyRefLink('<?= sanitize($user['referral_code']) ?>')">
        <div>
          <div class="ref-code-label">Your Code</div>
          <div class="ref-code-value"><?= strtoupper(sanitize($user['referral_code'])) ?></div>
        </div>
        <div class="ref-code-copy-hint">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
          Tap to copy
        </div>
      </div>

      <!-- Share Buttons -->
      <div class="ref-share-row">
        <button class="ref-share-btn ref-share-copy" onclick="copyRefLink()">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
          Copy Link
        </button>
        <button class="ref-share-btn ref-share-wa" onclick="shareWhatsApp()">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
          WhatsApp
        </button>
      </div>
    </div>
  </div>

  <!-- How It Works -->
  <div class="how-it-works">
    <div class="how-head">🌐 How Network Marketing Works</div>
    <div class="how-steps">
      <div class="how-step">
        <div class="how-step-num">1</div>
        <div class="how-step-body">
          <div class="how-step-title">Share your link</div>
          <div class="how-step-desc">Promote your unique referral link on WhatsApp, Facebook, Instagram or anywhere online.</div>
        </div>
      </div>
      <div class="how-step">
        <div class="how-step-num">2</div>
        <div class="how-step-body">
          <div class="how-step-title">They join your team</div>
          <div class="how-step-desc">When someone registers through your link, they become part of your direct network.</div>
        </div>
      </div>
      <div class="how-step">
        <div class="how-step-num">3</div>
        <div class="how-step-body">
          <div class="how-step-title">Earn as your network grows</div>
          <div class="how-step-desc">You earn bonuses when your team members are active. More members = more earnings. No limit.</div>
        </div>
      </div>
      <div class="how-step">
        <div class="how-step-num" style="background:linear-gradient(135deg,#7c3aed,#a855f7);">4</div>
        <div class="how-step-body">
          <div class="how-step-title">Passive income</div>
          <div class="how-step-desc">Your network keeps earning for you 24/7 — even while you sleep. Keep recruiting to grow your income.</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Team Members -->
  <div style="height:16px;"></div>
  <div class="team-section-head">
    <div class="team-section-title">Team Members</div>
    <div class="team-section-count"><?= count($myReferrals) ?> total</div>
  </div>

  <div class="team-list">
    <?php if (empty($myReferrals)): ?>
    <div class="ref-empty">
      <div class="ref-empty-icon">🌱</div>
      <div class="ref-empty-title">Your team is empty</div>
      <div class="ref-empty-desc">Share your referral link or code above and start building your network. Every member who joins grows your earning potential.</div>
      <button class="btn btn-primary" onclick="copyRefLink()" style="width:100%;max-width:260px;margin:0 auto;display:block;">
        Copy My Referral Link
      </button>
    </div>
    <?php else:
      foreach ($myReferrals as $ref):
        $refUser = $usersById[$ref['referred_id']] ?? null;
        if (!$refUser) continue;
        $rewarded = !empty($ref['reward_paid']);
        $plan = $refUser['plan'] ?? 'Basic';
    ?>
    <div class="team-member">
      <div class="team-member-av">
        <img src="<?= getUserAvatar($refUser) ?>" alt="Avatar" loading="lazy">
      </div>
      <div class="team-member-body">
        <div class="team-member-name"><?= sanitize($refUser['username']) ?></div>
        <div class="team-member-pills">
          <span class="team-member-pill">📅 <?= date('d M Y', strtotime($refUser['created_at'])) ?></span>
          <span class="team-member-pill">⭐ <?= sanitize($plan) ?></span>
        </div>
      </div>
      <div class="team-member-right">
        <?php if ($rewarded): ?>
        <div class="badge badge-success" style="font-size:.7rem;">✓ Active</div>
        <?php else: ?>
        <div class="badge badge-warning" style="font-size:.7rem;">⏳ Pending</div>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; endif; ?>
  </div>

  <div style="height:88px;"></div>
</div>

<?php include __DIR__ . '/partials/bottom_nav.php'; ?>
<script src="/assets/js/main.js"></script>
<script>
function shareWhatsApp() {
  const link = document.getElementById('ref-link-text').textContent.trim();
  const msg  = encodeURIComponent(
    '💰 Join me on EarnZone and earn real money by watching ads & doing tasks!\n\nSign up here: ' + link
  );
  window.open('https://wa.me/?text=' + msg, '_blank');
}
</script>
</body>
</html>
