<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/payment_helpers.php';
requireLogin();

$user = currentUser();
$csrf = generateCsrfToken();

$plans      = getPlans();
$payMethods = getEnabledPaymentMethods();

$anyOfferActive = !empty(array_filter($plans, fn($p) => !empty($p['offer_active']) && $p['price'] > 0));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Plan – <?= SITE_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<meta name="csrf-token" content="<?= sanitize($csrf) ?>">
<style>
.plan-card { border-radius:14px;border:1px solid var(--border-color);background:var(--bg-card);padding:18px;margin-bottom:12px;transition:border .2s; }
.plan-card.current { border-width:2px;border-color:var(--accent-cyan); }
.plan-card.has-offer { border-color:rgba(245,158,11,.4); }
.plan-badge { display:inline-block;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;padding:3px 8px;border-radius:20px;margin-left:6px;vertical-align:middle; }
.plan-feat { font-size:.8rem;color:var(--text-muted);padding:4px 0;display:flex;align-items:center;gap:6px; }
.plan-feat::before { content:'✓';color:#22c55e;font-weight:700;flex-shrink:0; }

/* Offer styles */
.discount-badge {
    display:inline-flex;align-items:center;
    background:linear-gradient(135deg,#dc2626,#ef4444);
    color:#fff;font-size:.65rem;font-weight:800;
    padding:3px 8px;border-radius:99px;
    box-shadow:0 4px 12px rgba(220,38,38,.4);
    letter-spacing:.3px;
}
.actual-price {
    font-size:.78rem;color:var(--text-muted);
    text-decoration:line-through;margin-right:4px;
}
.offer-banner {
    display:flex;align-items:center;gap:8px;
    padding:9px 12px;margin-bottom:10px;
    background:linear-gradient(135deg,rgba(245,158,11,.15),rgba(245,158,11,.06));
    border:1px solid rgba(245,158,11,.3);
    border-radius:10px;font-size:.78rem;color:#f59e0b;font-weight:600;
}
.offer-image {
    width:100%;border-radius:10px;margin-bottom:10px;
    border:1px solid rgba(245,158,11,.2);object-fit:cover;max-height:140px;display:block;
}
.offer-timer-row {
    display:flex;align-items:center;gap:5px;flex-wrap:wrap;margin-top:8px;
}
.offer-timer-block {
    background:rgba(0,0,0,.35);border:1px solid rgba(255,255,255,.1);
    border-radius:7px;padding:6px 9px;text-align:center;min-width:38px;
}
.offer-timer-val { font-size:1rem;font-weight:800;color:#fff;font-variant-numeric:tabular-nums;line-height:1; }
.offer-timer-lbl { font-size:.5rem;color:#a5b4fc;text-transform:uppercase;letter-spacing:.7px;margin-top:2px; }
.offer-timer-sep { font-size:1rem;font-weight:800;color:#fbbf24;line-height:1; }
</style>
</head>
<body data-page="plan">
<div class="page-wrapper">

    <div class="page-header">
        <a href="/dashboard.php" class="back-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
        </a>
        <h1>🗝️ Membership Plans</h1>
    </div>

    <div style="padding:12px 16px 80px;">

        <div class="alert alert-info" style="font-size:.8rem;margin-bottom:14px;">
            Current plan: <strong><?= sanitize($user['plan']) ?></strong> — Upgrade to unlock higher daily limits &amp; bigger rewards!
        </div>

        <?php if ($anyOfferActive): ?>
        <div style="display:flex;align-items:center;gap:8px;padding:10px 14px;background:linear-gradient(135deg,rgba(245,158,11,.14),rgba(245,158,11,.06));border:1px solid rgba(245,158,11,.3);border-radius:12px;margin-bottom:14px;font-size:.82rem;color:#f59e0b;font-weight:600;">
            🔥 Special offers are active on select plans below!
        </div>
        <?php endif; ?>

        <?php foreach ($plans as $plan):
            $isCurrent   = $plan['name'] === $user['plan'];
            $hasOffer    = !empty($plan['offer_active']);
            $hasDiscount = $hasOffer && ($plan['actual_price'] ?? 0) > $plan['price'] && $plan['price'] > 0;
            $discPct     = (float)($plan['discount_percent'] ?? 0);
        ?>
        <div class="plan-card <?= $isCurrent ? 'current' : ($hasOffer ? 'has-offer' : '') ?>">

            <?php if ($hasOffer && !empty($plan['offer_image'])): ?>
            <img src="<?= sanitize($plan['offer_image']) ?>" class="offer-image" alt="Offer">
            <?php endif; ?>

            <!-- Header -->
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <span style="font-size:1.5rem;"><?= $plan['emoji'] ?></span>
                    <div>
                        <span style="font-size:1rem;font-weight:700;color:var(--text-white);"><?= sanitize($plan['name']) ?></span>
                        <?php if ($isCurrent): ?>
                        <span class="plan-badge" style="background:rgba(0,212,255,.15);color:var(--accent-cyan);border:1px solid rgba(0,212,255,.3);">Active</span>
                        <?php endif; ?>
                        <?php if ($hasOffer): ?>
                        <span class="plan-badge" style="background:rgba(245,158,11,.15);color:#f59e0b;border:1px solid rgba(245,158,11,.3);">🔥 Offer</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="text-align:right;">
                    <?php if ($hasDiscount): ?>
                    <div style="display:flex;align-items:center;gap:6px;justify-content:flex-end;margin-bottom:3px;">
                        <span class="actual-price">Rs <?= number_format((float)$plan['actual_price']) ?></span>
                        <?php if ($discPct > 0): ?>
                        <span class="discount-badge"><?= (int)$discPct ?>% OFF</span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <div style="font-size:1.1rem;font-weight:800;color:<?= $plan['price']>0?'var(--gold)':'#22c55e' ?>;">
                        <?= $plan['price'] > 0 ? 'Rs ' . number_format($plan['price']) : 'Free' ?>
                    </div>
                    <?php if ($plan['price'] > 0): ?>
                    <div style="font-size:.7rem;color:var(--text-muted);">one-time</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Offer text + timer -->
            <?php if ($hasOffer && !empty($plan['offer_text'])): ?>
            <div class="offer-banner">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                <?= sanitize($plan['offer_text']) ?>
            </div>
            <?php endif; ?>

            <?php if ($hasOffer && !empty($plan['offer_timer'])): ?>
            <div class="offer-timer-row plan-offer-timer" data-end="<?= sanitize($plan['offer_timer']) ?>">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span style="font-size:.72rem;color:#f59e0b;font-weight:700;margin-right:4px;">Ends in:</span>
                <?php foreach (['days'=>'D','hrs'=>'H','min'=>'M','sec'=>'S'] as $cls=>$lbl): ?>
                <div class="offer-timer-block">
                    <div class="offer-timer-val offer-<?= $cls ?>">00</div>
                    <div class="offer-timer-lbl"><?= $lbl ?></div>
                </div>
                <?php if ($cls !== 'sec'): ?><span class="offer-timer-sep">:</span><?php endif; ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Stats strip -->
            <div style="display:flex;gap:10px;margin-bottom:10px;margin-top:<?= ($hasOffer && (!empty($plan['offer_text']) || !empty($plan['offer_timer']))) ? '10px' : '0' ?>;">
                <div style="flex:1;background:var(--bg-icon);border-radius:8px;padding:7px;text-align:center;">
                    <div style="font-size:.65rem;color:var(--text-muted);margin-bottom:2px;">Daily Limit</div>
                    <div style="font-size:.82rem;font-weight:700;color:var(--accent-cyan);">Rs <?= number_format($plan['daily_limit']) ?></div>
                </div>
                <div style="flex:1;background:var(--bg-icon);border-radius:8px;padding:7px;text-align:center;">
                    <div style="font-size:.65rem;color:var(--text-muted);margin-bottom:2px;">Ad Multiplier</div>
                    <div style="font-size:.82rem;font-weight:700;color:var(--gold);"><?= $plan['ad_reward_mult'] ?>×</div>
                </div>
            </div>

            <!-- Features -->
            <div style="margin-bottom:12px;">
                <?php foreach ($plan['features'] as $f): ?>
                <div class="plan-feat"><?= sanitize($f) ?></div>
                <?php endforeach; ?>
            </div>

            <!-- Action -->
            <?php if ($isCurrent): ?>
                <div style="display:flex;align-items:center;gap:8px;padding:10px;background:rgba(0,212,255,.08);border-radius:8px;border:1px solid rgba(0,212,255,.2);">
                    <span style="font-size:1.1rem;">✓</span>
                    <span style="font-size:.82rem;color:var(--accent-cyan);font-weight:600;">This is your current plan</span>
                </div>
            <?php elseif ($plan['price'] === 0): ?>
                <button class="btn btn-outline btn-sm" disabled style="opacity:.5;width:100%;">Free Plan</button>
            <?php else: ?>
                <button class="btn btn-primary btn-sm"
                        style="width:100%;<?= $hasOffer ? 'background:linear-gradient(135deg,#d97706,#f59e0b);box-shadow:0 6px 18px rgba(245,158,11,.4);' : '' ?>"
                        onclick="openUpgradeModal('<?= sanitize($plan['name']) ?>',<?= $plan['price'] ?>)">
                    <?= $hasOffer ? '🔥 ' : '' ?>Upgrade to <?= sanitize($plan['name']) ?> — Rs <?= number_format($plan['price']) ?>
                </button>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>

    </div>
</div>

<!-- Upgrade Modal -->
<div class="modal-overlay" id="upgrade-modal" style="display:none;position:fixed;inset:0;z-index:9000;background:rgba(0,0,0,.75);overflow-y:auto;">
    <div style="max-width:480px;margin:24px auto;padding:16px;">
        <div style="background:var(--bg-card);border:1px solid var(--border-color);border-radius:16px;padding:20px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                <div style="font-size:1rem;font-weight:700;" id="um-title">Upgrade Plan</div>
                <button onclick="closeUpgradeModal()" style="background:none;border:none;color:var(--text-muted);font-size:1.4rem;cursor:pointer;line-height:1;">&times;</button>
            </div>

            <div style="background:rgba(37,99,235,.12);border:1px solid rgba(37,99,235,.3);border-radius:10px;padding:14px;margin-bottom:16px;">
                <div style="font-size:.82rem;color:var(--text-muted);margin-bottom:6px;">Amount to pay:</div>
                <div id="um-amount" style="font-size:1.6rem;font-weight:800;color:var(--gold);"></div>
            </div>

            <div style="font-size:.82rem;color:var(--text-muted);margin-bottom:14px;line-height:1.6;">
                To activate your upgrade, please deposit the above amount using any payment method below.
                After sending, include your <strong style="color:var(--text-white);">username (<?= sanitize($user['username']) ?>)</strong>
                and the plan name in your payment note/reference.
            </div>

            <?php if (!empty($payMethods)): ?>
            <div style="margin-bottom:14px;">
                <div style="font-size:.8rem;font-weight:600;color:var(--text-white);margin-bottom:8px;">Payment Methods:</div>
                <?php foreach ($payMethods as $pm): ?>
                <div style="display:flex;align-items:center;gap:10px;padding:10px;background:var(--bg-icon);border-radius:8px;margin-bottom:6px;">
                    <?= pmLogoHtml($pm['logo_type'] ?? 'custom', $pm['name'], $pm['color'] ?? '#2563eb', 36) ?>
                    <div>
                        <div style="font-size:.82rem;font-weight:600;"><?= sanitize($pm['name']) ?></div>
                        <?php if (!empty($pm['account'])): ?>
                        <div style="font-size:.75rem;color:var(--text-muted);font-family:monospace;"><?= sanitize($pm['account']) ?></div>
                        <?php else: ?>
                        <div style="font-size:.74rem;color:var(--text-muted);font-style:italic;">See Deposit page for details</div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div style="font-size:.78rem;color:var(--text-muted);margin-bottom:14px;">
                After sending payment, click <strong style="color:var(--accent-cyan);">Submit Deposit</strong> below
                and enter your TXN ID. Your plan will be <strong style="color:var(--text-white);">auto-activated</strong> once the admin approves the deposit.
            </div>

            <div style="display:flex;gap:8px;">
                <button onclick="closeUpgradeModal()" class="btn btn-outline" style="flex:1;">Cancel</button>
                <a id="um-deposit-btn" href="/user/deposit.php" class="btn btn-primary" style="flex:1;text-align:center;text-decoration:none;">Submit Deposit →</a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/partials/bottom_nav.php'; ?>
<script src="/assets/js/main.js"></script>
<script>
function openUpgradeModal(planName, price) {
    document.getElementById('um-title').textContent = 'Upgrade to ' + planName + ' Plan';
    document.getElementById('um-amount').textContent = 'Rs ' + price.toLocaleString();
    document.getElementById('upgrade-modal').style.display = 'block';
    document.body.style.overflow = 'hidden';
    var btn = document.getElementById('um-deposit-btn');
    if (btn) btn.href = '/user/deposit.php?plan=' + encodeURIComponent(planName) + '&amount=' + price;
}
function closeUpgradeModal() {
    document.getElementById('upgrade-modal').style.display = 'none';
    document.body.style.overflow = '';
}
document.getElementById('upgrade-modal').addEventListener('click', function(e) {
    if (e.target === this) closeUpgradeModal();
});

// Offer countdown timers (per-plan)
document.querySelectorAll('.plan-offer-timer[data-end]').forEach(function(el) {
    function tick() {
        var end = new Date(el.dataset.end).getTime();
        var now = Date.now();
        var diff = Math.max(0, Math.floor((end - now) / 1000));
        if (diff <= 0) { el.style.opacity = '0.4'; return; }
        var d = Math.floor(diff / 86400);
        var h = Math.floor((diff % 86400) / 3600);
        var m = Math.floor((diff % 3600) / 60);
        var s = diff % 60;
        var pad = function(n) { return String(n).padStart(2,'0'); };
        el.querySelector('.offer-days').textContent = pad(d);
        el.querySelector('.offer-hrs').textContent  = pad(h);
        el.querySelector('.offer-min').textContent  = pad(m);
        el.querySelector('.offer-sec').textContent  = pad(s);
    }
    tick();
    setInterval(tick, 1000);
});
</script>
</body>
</html>
