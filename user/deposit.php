<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/payment_helpers.php';
requireLogin();

$user        = currentUser();
$csrf        = generateCsrfToken();
$methods     = getEnabledPaymentMethods();
$deposits    = array_filter(readJson('deposits'), fn($d) => $d['user_id'] === $user['id']);
$deposits    = array_reverse(array_values($deposits));
$minDeposit  = (float)getSetting('min_deposit', 100);
$firstMethod = $methods[0] ?? null;

$planUpgradeTo = sanitizeInput($_GET['plan']   ?? '');
$prefillAmount = (int)($_GET['amount'] ?? 0);
$validPlans    = ['Silver','Gold','Prime'];
if ($planUpgradeTo && !in_array($planUpgradeTo, $validPlans)) { $planUpgradeTo=''; $prefillAmount=0; }
$planColors = ['Silver'=>'#94a3b8','Gold'=>'#f59e0b','Prime'=>'#a855f7'];

$methodsJs = json_encode(array_map(fn($m) => [
    'id'            => $m['id'],
    'name'          => $m['name'],
    'account'       => $m['account'] ?? '',
    'instructions'  => $m['instructions'] ?? '',
    'type'          => pmTypeLabel($m['type'] ?? 'other'),
    'min_amount'    => (float)($m['min_amount'] ?? 0),
    'max_amount'    => (float)($m['max_amount'] ?? 0),
    'unic_form_name'=> $m['unic_form_name'] ?? 'Transaction ID',
    'extra_fields'  => $m['extra_fields'] ?? [],
    'has_qr'        => !empty($m['qr_code']) && file_exists(UPLOADS_PATH . '/' . $m['qr_code']),
], $methods));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Deposit – <?= SITE_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<meta name="csrf-token" content="<?= sanitize($csrf) ?>">
<style>
/* ═══ WIZARD ══════════════════════════════════════════ */
.wiz-step { display:none; animation:wIn .28s ease; }
.wiz-step.active { display:block; }
@keyframes wIn { from{opacity:0;transform:translateY(10px)} to{opacity:1;transform:translateY(0)} }

/* Step bar */
.step-bar { display:flex; align-items:center; margin-bottom:22px; }
.step-node { display:flex; flex-direction:column; align-items:center; gap:5px; flex:1; position:relative; }
.step-node::after { content:''; position:absolute; top:14px; left:50%; width:100%; height:2px; background:rgba(255,255,255,.1); z-index:0; transition:background .4s; }
.step-node:last-child::after { display:none; }
.step-node.done::after { background:rgba(16,185,129,.4); }
.step-dot { width:28px; height:28px; border-radius:50%; z-index:1; display:flex; align-items:center; justify-content:center; font-size:.72rem; font-weight:800; border:2px solid rgba(255,255,255,.12); background:rgba(255,255,255,.05); color:rgba(255,255,255,.3); transition:all .3s; }
.step-dot.active { background:var(--accent); border-color:var(--accent); color:#fff; box-shadow:0 0 14px rgba(37,99,235,.5); }
.step-dot.done   { background:rgba(16,185,129,.2); border-color:#10b981; color:#10b981; }
.step-lbl { font-size:.6rem; color:rgba(255,255,255,.3); text-align:center; letter-spacing:.3px; transition:color .3s; }
.step-lbl.active { color:var(--accent-cyan); font-weight:700; }

/* Hero */
.dep-hero {
  background:linear-gradient(135deg,#0f1f3e 0%,#1a2f5a 55%,#0a1628 100%);
  border:1px solid rgba(37,99,235,.3); border-radius:20px;
  padding:20px 20px 16px; margin-bottom:20px; position:relative; overflow:hidden;
}
.dep-hero::before { content:''; position:absolute; top:-40px; right:-40px; width:120px; height:120px; border-radius:50%; background:radial-gradient(circle,rgba(37,99,235,.3) 0%,transparent 70%); }
.dh-label { font-size:.68rem; font-weight:600; letter-spacing:1px; text-transform:uppercase; color:rgba(255,255,255,.4); margin-bottom:3px; }
.dh-bal   { font-size:1.9rem; font-weight:800; color:#fff; letter-spacing:-.5px; line-height:1; }
.dh-bal span { font-size:.9rem; font-weight:500; color:rgba(255,255,255,.4); margin-right:3px; }

/* Method grid */
.dm-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.dm-card {
  display:flex; flex-direction:column; align-items:center;
  padding:16px 10px 14px; border-radius:18px; cursor:pointer; transition:all .24s;
  border:2px solid rgba(255,255,255,.09); background:rgba(255,255,255,.03);
}
.dm-card:hover { border-color:rgba(37,99,235,.45); background:rgba(37,99,235,.06); transform:translateY(-2px); }
.dm-card.active {
  border-color:var(--accent-cyan);
  background:linear-gradient(160deg,rgba(37,99,235,.12),rgba(0,212,255,.07));
  box-shadow:0 0 20px rgba(0,212,255,.18);
}
/* Large logo box */
.dm-logo-box {
  width:82px; height:82px; border-radius:16px;
  background:#fff; display:flex; align-items:center; justify-content:center;
  margin-bottom:10px; overflow:hidden;
  box-shadow:0 6px 22px rgba(0,0,0,.3);
  border:1px solid rgba(255,255,255,.15);
  flex-shrink:0;
}
.dm-logo-box img  { width:100%; height:100%; object-fit:contain; display:block; }
.dm-logo-box span { font-size:2rem; line-height:1; }
/* Method name */
.dm-card-name {
  font-size:.82rem; font-weight:800; color:rgba(255,255,255,.75);
  text-align:center; margin-bottom:10px; line-height:1.25;
  letter-spacing:-.1px;
}
.dm-card.active .dm-card-name { color:#fff; }
/* Deposit Now button inside card */
.dm-dep-btn {
  width:100%; padding:8px 0; border-radius:10px; border:none; cursor:pointer;
  font-size:.76rem; font-weight:800; letter-spacing:.2px;
  background:linear-gradient(135deg,#1d4ed8,#3b82f6);
  color:#fff; transition:all .2s;
  box-shadow:0 3px 10px rgba(37,99,235,.35);
}
.dm-card.active .dm-dep-btn {
  background:linear-gradient(135deg,var(--accent-cyan),#2563eb);
  box-shadow:0 4px 14px rgba(0,212,255,.3);
}
.dm-dep-btn:hover { filter:brightness(1.1); transform:translateY(-1px); }

/* Amount chips */
.amount-chips { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px; }
.amount-chip {
  padding:7px 14px; border-radius:20px; border:1.5px solid rgba(255,255,255,.12);
  background:rgba(255,255,255,.04); font-size:.78rem; font-weight:700;
  color:rgba(255,255,255,.55); cursor:pointer; transition:all .18s;
}
.amount-chip:hover { border-color:var(--accent); color:#fff; background:rgba(37,99,235,.08); }
.amount-chip.active { border-color:var(--accent); background:rgba(37,99,235,.18); color:#fff; box-shadow:0 0 8px rgba(37,99,235,.3); }

/* Step 2 — account info card */
.acct-panel { border-radius:16px; overflow:hidden; border:1px solid rgba(255,255,255,.08); background:rgba(255,255,255,.03); margin-bottom:16px; }
.acct-panel-top { display:flex; align-items:center; gap:12px; padding:14px 16px; border-bottom:1px solid rgba(255,255,255,.06); }
.acct-num-row { display:flex; align-items:center; gap:10px; padding:14px 16px; background:rgba(0,0,0,.2); }
.acct-num { flex:1; font-size:1.1rem; font-weight:800; color:var(--accent-cyan); font-family:monospace; letter-spacing:.5px; word-break:break-all; }
.copy-btn {
  flex-shrink:0; display:flex; align-items:center; gap:5px;
  background:rgba(37,99,235,.2); border:1px solid rgba(37,99,235,.4); color:#93c5fd;
  border-radius:10px; padding:9px 14px; font-size:.76rem; font-weight:700; cursor:pointer; transition:all .2s;
}
.copy-btn:hover { background:rgba(37,99,235,.4); }
.copy-btn.copied { background:rgba(16,185,129,.2); border-color:#10b981; color:#6ee7b7; }
.acct-instr { padding:12px 16px; font-size:.77rem; color:rgba(255,255,255,.5); line-height:1.65; border-top:1px solid rgba(255,255,255,.05); background:rgba(0,212,255,.03); }

/* Step 3 — fraud warning */
.fraud-warn {
  display:flex; align-items:flex-start; gap:12px; padding:14px 16px;
  border-radius:14px; margin-bottom:16px;
  background:rgba(239,68,68,.1); border:1.5px solid rgba(239,68,68,.4);
  animation:pulse-warn 2s ease-in-out infinite alternate;
}
@keyframes pulse-warn { from{border-color:rgba(239,68,68,.3)} to{border-color:rgba(239,68,68,.7)} }
.fraud-warn-icon { font-size:1.6rem; flex-shrink:0; }
.fraud-warn-text { font-size:.78rem; line-height:1.6; }
.fraud-warn-text strong { display:block; font-size:.84rem; color:#fca5a5; margin-bottom:3px; }

/* Screenshot upload zone */
.ss-drop-zone {
  border:2px dashed rgba(37,99,235,.35); border-radius:14px;
  padding:20px 16px; text-align:center; cursor:pointer;
  background:rgba(37,99,235,.04); transition:all .22s; position:relative;
}
.ss-drop-zone:hover, .ss-drop-zone.drag { border-color:var(--accent); background:rgba(37,99,235,.1); }
.ss-drop-zone input[type=file] { position:absolute; inset:0; opacity:0; cursor:pointer; width:100%; height:100%; }
.ss-drop-label { font-size:.8rem; color:rgba(255,255,255,.45); pointer-events:none; }
.ss-drop-label strong { color:var(--accent-cyan); }
.ss-preview { margin-top:10px; border-radius:10px; overflow:hidden; border:1px solid rgba(255,255,255,.1); display:none; }
.ss-preview img { width:100%; max-height:180px; object-fit:contain; display:block; }

/* Summary bar */
.dep-summary { display:flex; align-items:center; gap:10px; padding:12px 14px; border-radius:12px; background:rgba(37,99,235,.08); border:1px solid rgba(37,99,235,.2); margin-bottom:14px; flex-wrap:wrap; }
.dep-sum-item { display:flex; align-items:center; gap:6px; font-size:.8rem; }
.dep-sum-sep { color:rgba(255,255,255,.2); }

/* Nav buttons */
.wiz-nav { display:flex; gap:10px; margin-top:18px; }
.btn-back { flex:0 0 auto; padding:13px 18px; border-radius:14px; border:1.5px solid rgba(255,255,255,.12); background:transparent; color:rgba(255,255,255,.5); font-size:.85rem; font-weight:700; cursor:pointer; transition:all .2s; }
.btn-back:hover { border-color:rgba(255,255,255,.3); color:#fff; }
.btn-next {
  flex:1; padding:14px; border-radius:14px; border:none;
  background:linear-gradient(135deg,#1d4ed8,#3b82f6); color:#fff; font-size:.95rem; font-weight:800;
  cursor:pointer; box-shadow:0 4px 18px rgba(37,99,235,.35); transition:all .25s; position:relative; overflow:hidden;
}
.btn-next::before { content:''; position:absolute; inset:0; background:linear-gradient(135deg,rgba(255,255,255,.12) 0%,transparent 60%); }
.btn-next:hover { transform:translateY(-2px); box-shadow:0 8px 28px rgba(37,99,235,.5); }
.btn-next:disabled { opacity:.45; cursor:not-allowed; transform:none; }

/* Section label */
.d-sec { font-size:.68rem; font-weight:700; letter-spacing:.8px; text-transform:uppercase; color:rgba(255,255,255,.3); margin:18px 0 10px; display:flex; align-items:center; gap:8px; }
.d-sec::after { content:''; flex:1; height:1px; background:rgba(255,255,255,.06); }

/* History rows */
.dep-row { display:flex; align-items:center; gap:12px; padding:13px 16px; border-radius:14px; margin-bottom:8px; background:rgba(255,255,255,.03); border:1px solid rgba(255,255,255,.05); transition:background .2s; }
.dep-row:hover { background:rgba(255,255,255,.05); }
.dep-row-desc  { flex:1; min-width:0; }
.dep-row-meth  { font-size:.84rem; font-weight:700; color:#e0e0ff; }
.dep-row-txn   { font-size:.68rem; font-family:monospace; color:rgba(255,255,255,.3); margin-top:2px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.dep-row-date  { font-size:.66rem; color:rgba(255,255,255,.3); margin-top:1px; }
.dep-row-right { text-align:right; flex-shrink:0; }
.dep-row-amt   { font-size:.9rem; font-weight:800; color:#34d399; }
</style>
</head>
<body data-page="deposit">
<div class="page-wrapper">

  <div class="page-header">
    <a href="/dashboard.php" class="back-btn">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><path d="M15 18l-6-6 6-6"/></svg>
    </a>
    <h1>💳 Add Funds</h1>
  </div>

  <div style="padding:0 16px 20px;">

    <!-- Balance hero -->
    <div class="dep-hero">
      <div class="dh-label">Available Balance</div>
      <div class="dh-bal"><span>Rs</span><?= number_format($user['balance'],0) ?></div>
    </div>

    <?php if ($planUpgradeTo): ?>
    <div style="display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:14px;margin-bottom:16px;background:<?= sanitize($planColors[$planUpgradeTo]??'#a855f7') ?>11;border:1px solid <?= sanitize($planColors[$planUpgradeTo]??'#a855f7') ?>33;">
      <div style="font-size:1.4rem;">⬆️</div>
      <div>
        <div style="font-size:.82rem;font-weight:700;color:<?= sanitize($planColors[$planUpgradeTo]??'#c084fc') ?>;">Upgrading to <?= sanitize($planUpgradeTo) ?> Plan</div>
        <div style="font-size:.72rem;color:rgba(255,255,255,.4);margin-top:2px;">Auto-activated once deposit is approved.</div>
      </div>
    </div>
    <?php endif; ?>

    <?php if (empty($methods)): ?>
    <div class="alert alert-info" style="text-align:center;">No payment methods available. Contact support.</div>
    <?php else: ?>

    <!-- Step bar -->
    <div class="step-bar">
      <?php foreach (['Method','Amount','Confirm'] as $i => $lbl): ?>
      <div class="step-node <?= $i===0?'active':'' ?>" id="dsn-<?= $i+1 ?>">
        <div class="step-dot <?= $i===0?'active':'' ?>" id="dsd-<?= $i+1 ?>"><?= $i+1 ?></div>
        <div class="step-lbl <?= $i===0?'active':'' ?>" id="dsl-<?= $i+1 ?>"><?= $lbl ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- ══ STEP 1 — Choose Method ══ -->
    <div class="wiz-step active" id="d-step-1">
      <div class="d-sec">Choose Payment Method</div>
      <div class="dm-grid">
        <?php foreach ($methods as $i => $m): ?>
        <div class="dm-card <?= $i===0?'active':'' ?>"
             onclick="dSelectMethod('<?= sanitize($m['id']) ?>','<?= sanitize($m['name']) ?>',this)">
          <?php
            $logoType  = $m['logo_type'] ?? 'custom';
            $logoImage = $m['logo_image'] ?? '';
            $mName     = sanitize($m['name']);
            // 1. Admin-uploaded logo
            $uploadedLogoPath = '';
            if ($logoImage) {
              if (file_exists(UPLOADS_PATH . '/pm-logos/' . $logoImage))
                $uploadedLogoPath = '/uploads/pm-logos/' . sanitize($logoImage);
              elseif (file_exists(UPLOADS_PATH . '/' . $logoImage))
                $uploadedLogoPath = '/uploads/' . sanitize($logoImage);
            }
            // 2. Bundled preset logo (keyed by logo_type)
            $presets = pmPresets();
            $preset  = $presets[$logoType] ?? null;
            $presetLogoUrl = ($preset && !empty($preset['logo_img']))
              ? PM_LOGO_WEB_PATH . $preset['logo_img'] : '';
            $presetExists = $presetLogoUrl && file_exists(PM_LOGO_DISK_PATH . $preset['logo_img']);
          ?>
          <div class="dm-logo-box">
            <?php if ($uploadedLogoPath): ?>
              <img src="<?= $uploadedLogoPath ?>" alt="<?= $mName ?>">
            <?php elseif ($presetExists): ?>
              <img src="<?= sanitize($presetLogoUrl) ?>" alt="<?= $mName ?>">
            <?php else: ?>
              <span style="font-size:1.6rem;font-weight:900;color:#1e3a8a;"><?= mb_strtoupper(mb_substr($m['name'],0,1)) ?></span>
            <?php endif; ?>
          </div>
          <div class="dm-card-name"><?= $mName ?></div>
          <button type="button" class="dm-dep-btn">Deposit Now</button>
        </div>
        <?php endforeach; ?>
      </div>
      <input type="hidden" id="d-method-id"   value="<?= sanitize($firstMethod['id']   ?? '') ?>">
      <input type="hidden" id="d-method-name" value="<?= sanitize($firstMethod['name'] ?? '') ?>">
      <div class="wiz-nav">
        <button class="btn-next" onclick="dGoStep(2)">Next: Enter Amount &rarr;</button>
      </div>
    </div>

    <!-- ══ STEP 2 — Amount ══ -->
    <div class="wiz-step" id="d-step-2">

      <!-- Account info for selected method -->
      <?php foreach ($methods as $m): ?>
      <div id="d-acct-<?= sanitize($m['id']) ?>" style="display:none;">
        <div class="d-sec" style="margin-top:0;">Send Payment To</div>
        <div class="acct-panel">
          <div class="acct-panel-top">
            <?= pmLogoHtml($m['logo_type']??'custom',$m['name'],$m['color']??'#2563eb',38,$m['logo_image']??'') ?>
            <div>
              <div style="font-size:.68rem;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.4px;">Account</div>
              <div style="font-size:.9rem;font-weight:700;color:#fff;"><?= sanitize($m['name']) ?></div>
            </div>
            <?php if (!empty($m['min_amount']) || !empty($m['max_amount'])): ?>
            <div style="margin-left:auto;text-align:right;">
              <?php if (!empty($m['min_amount'])): ?><div style="font-size:.65rem;color:rgba(255,255,255,.35);">Min: Rs <?= number_format((float)$m['min_amount'],0) ?></div><?php endif; ?>
              <?php if (!empty($m['max_amount'])): ?><div style="font-size:.65rem;color:rgba(255,255,255,.35);">Max: Rs <?= number_format((float)$m['max_amount'],0) ?></div><?php endif; ?>
            </div>
            <?php endif; ?>
          </div>
          <?php if (!empty($m['account'])): ?>
          <div class="acct-num-row">
            <div class="acct-num" id="d-acct-num-<?= sanitize($m['id']) ?>"><?= sanitize($m['account']) ?></div>
            <button type="button" class="copy-btn" onclick="dCopyAcct('<?= sanitize($m['id']) ?>',this)">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
              Copy
            </button>
          </div>
          <?php else: ?>
          <div style="padding:12px 16px;font-size:.82rem;color:rgba(255,255,255,.35);">Contact admin for account details.</div>
          <?php endif; ?>
          <?php
            $instr = !empty($m['instructions_html']) ? $m['instructions_html'] : (sanitize($m['instructions'] ?? ''));
            if ($instr):
          ?>
          <div class="acct-instr">ℹ️&nbsp; <?= $instr ?></div>
          <?php endif; ?>
          <?php if (!empty($m['qr_code']) && file_exists(UPLOADS_PATH . '/' . $m['qr_code'])): ?>
          <div style="text-align:center;padding:14px 16px;border-top:1px solid rgba(255,255,255,.05);">
            <div style="font-size:.72rem;color:rgba(255,255,255,.35);margin-bottom:8px;">Scan QR Code to Pay</div>
            <img src="/uploads/<?= sanitize($m['qr_code']) ?>" alt="QR Code"
                 style="width:140px;height:140px;object-fit:contain;background:#fff;padding:6px;border-radius:10px;display:inline-block;">
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>

      <div class="d-sec">Deposit Amount</div>
      <div class="amount-chips">
        <?php foreach ([500,1000,2000,5000] as $p): ?>
        <div class="amount-chip <?= $prefillAmount===$p?'active':'' ?>" onclick="dSetAmount(<?= $p ?>,this)">Rs <?= number_format($p) ?></div>
        <?php endforeach; ?>
        <div class="amount-chip" onclick="document.getElementById('d-amount').focus()">Custom</div>
      </div>
      <div class="form-group">
        <input type="number" id="d-amount" class="form-control"
               placeholder="Min Rs <?= (int)$minDeposit ?>"
               min="<?= (int)$minDeposit ?>" step="1"
               value="<?= $prefillAmount>0?$prefillAmount:'' ?>"
               oninput="dClearChips()"
               style="font-size:1.1rem;font-weight:700;padding:14px 16px;">
        <div style="font-size:.72rem;color:var(--text-muted);margin-top:4px;">Minimum: Rs <?= number_format((int)$minDeposit) ?></div>
      </div>

      <div class="wiz-nav">
        <button class="btn-back" onclick="dGoStep(1)">&larr; Back</button>
        <button class="btn-next" onclick="dGoStep(3)">Next: Confirm &rarr;</button>
      </div>
    </div>

    <!-- ══ STEP 3 — Confirm ══ -->
    <div class="wiz-step" id="d-step-3">

      <!-- ⚠️ Fraud warning -->
      <div class="fraud-warn">
        <div class="fraud-warn-icon">🚫</div>
        <div class="fraud-warn-text">
          <strong>Fake payment = Instant ban</strong>
          Submitting false transaction IDs, edited screenshots, or fraudulent payment proof will result in an <strong>immediate permanent account ban</strong> and legal action. All submissions are verified manually.
        </div>
      </div>

      <!-- Mini summary of method + amount -->
      <div class="dep-summary" id="d-summary">
        <div class="dep-sum-item">
          <span style="font-size:.75rem;color:rgba(255,255,255,.4);">Method</span>
          <span style="font-weight:700;color:#fff;" id="d-sum-method">—</span>
        </div>
        <div class="dep-sum-sep">·</div>
        <div class="dep-sum-item">
          <span style="font-size:.75rem;color:rgba(255,255,255,.4);">Amount</span>
          <span style="font-weight:700;color:#34d399;" id="d-sum-amount">—</span>
        </div>
      </div>

      <?php if ($planUpgradeTo): ?>
      <input type="hidden" id="d-plan" value="<?= sanitize($planUpgradeTo) ?>">
      <?php endif; ?>

      <!-- TXN ID (label changes per method) -->
      <div class="d-sec" style="margin-top:0;">Transaction Proof</div>
      <div class="form-group">
        <label style="font-size:.78rem;" id="d-txn-label">Transaction ID <span style="color:#f87171;">*</span></label>
        <input type="text" id="d-txnid" class="form-control"
               placeholder="e.g. T2506123456 or REF-9874321"
               style="padding:13px 16px;font-family:monospace;letter-spacing:.3px;">
        <div style="font-size:.72rem;color:var(--text-muted);margin-top:4px;">Found in your payment app under transaction history.</div>
      </div>

      <!-- Extra user data fields (rendered dynamically by JS) -->
      <div id="d-extra-fields"></div>

      <!-- Screenshot upload -->
      <div class="form-group">
        <label style="font-size:.78rem;">Payment Screenshot <span style="font-size:.68rem;color:rgba(255,255,255,.35);">(optional but recommended)</span></label>
        <div class="ss-drop-zone" id="d-drop">
          <input type="file" id="d-screenshot" name="screenshot" accept="image/*"
                 onchange="dPreviewScreenshot(this)">
          <div class="ss-drop-label">
            <div style="font-size:1.8rem;margin-bottom:6px;">📸</div>
            <div>Drop your screenshot here or <strong>tap to browse</strong></div>
            <div style="font-size:.7rem;margin-top:4px;color:rgba(255,255,255,.3);">JPEG · PNG · WebP · max 5 MB</div>
          </div>
        </div>
        <div class="ss-preview" id="d-ss-preview">
          <img id="d-ss-img" src="" alt="Screenshot">
          <div style="font-size:.72rem;color:rgba(255,255,255,.4);padding:6px 10px;" id="d-ss-name"></div>
        </div>
      </div>

      <div id="d-msg"></div>
      <div class="wiz-nav">
        <button class="btn-back" onclick="dGoStep(2)">&larr; Back</button>
        <button class="btn-next" id="d-submit-btn" onclick="dSubmit()">✅ Submit Deposit Request</button>
      </div>
    </div>

    <?php endif; ?>

    <!-- Deposit History -->
    <div class="d-sec" style="margin-top:30px;">Deposit History</div>
    <?php if (empty($deposits)): ?>
    <div style="text-align:center;padding:24px;border-radius:14px;background:rgba(255,255,255,.02);border:1px dashed rgba(255,255,255,.07);">
      <div style="font-size:1.8rem;margin-bottom:6px;">📋</div>
      <div style="font-size:.82rem;color:rgba(255,255,255,.35);">No deposit requests yet</div>
    </div>
    <?php else: ?>
    <?php foreach ($deposits as $dep):
      $pm = null; foreach ($methods as $m2) { if ($m2['name']===$dep['payment_method']) { $pm=$m2; break; } }
      $bc = match($dep['status']??'pending'){'approved'=>'badge-success','rejected'=>'badge-danger',default=>'badge-warning'};
      $si = match($dep['status']??'pending'){'approved'=>'✓','rejected'=>'✕',default=>'⏳'};
    ?>
    <div class="dep-row">
      <div style="width:38px;height:38px;flex-shrink:0;">
        <?php if ($pm): echo pmLogoHtml($pm['logo_type']??'custom',$pm['name'],$pm['color']??'#2563eb',38,$pm['logo_image']??''); else: ?>
        <div style="width:38px;height:38px;border-radius:10px;background:rgba(37,99,235,.1);display:flex;align-items:center;justify-content:center;">💳</div>
        <?php endif; ?>
      </div>
      <div class="dep-row-desc">
        <div class="dep-row-meth"><?= sanitize($dep['payment_method']??'—') ?></div>
        <div class="dep-row-txn">TXN: <?= sanitize($dep['txn_id']??'—') ?></div>
        <div class="dep-row-date"><?= sanitize(formatDate($dep['created_at'])) ?></div>
      </div>
      <div class="dep-row-right">
        <div class="dep-row-amt">+Rs <?= number_format($dep['amount']) ?></div>
        <div class="badge <?= $bc ?>" style="margin-top:3px;font-size:.65rem;"><?= $si ?> <?= ucfirst(sanitize($dep['status']??'pending')) ?></div>
        <?php if (!empty($dep['plan_upgrade_to'])): ?><div style="font-size:.64rem;color:rgba(168,85,247,.8);margin-top:2px;">⬆ <?= sanitize($dep['plan_upgrade_to']) ?></div><?php endif; ?>
        <?php if (!empty($dep['screenshot'])): ?>
        <div style="font-size:.62rem;color:rgba(0,212,255,.6);margin-top:2px;">📸 screenshot attached</div>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

  </div>
  <div style="height:90px;"></div>
</div>

<?php include __DIR__ . '/partials/bottom_nav.php'; ?>
<script src="/assets/js/main.js"></script>
<script>
const D_METHODS = <?= $methodsJs ?>;
const D_MIN     = <?= (int)$minDeposit ?>;
var _dMethodId   = '<?= sanitize($firstMethod['id'] ?? '') ?>';
var _dMethodName = '<?= sanitize($firstMethod['name'] ?? '') ?>';
var _dStep       = 1;

function _dGetMethod() {
    return D_METHODS.find(function(m){ return m.id === _dMethodId; }) || null;
}

/* ── Step bar ── */
function _dUpdateBar(n) {
    [1,2,3].forEach(function(i) {
        var dot = document.getElementById('dsd-' + i);
        var lbl = document.getElementById('dsl-' + i);
        var nd  = document.getElementById('dsn-' + i);
        if (!dot) return;
        dot.classList.remove('active','done');
        lbl.classList.remove('active');
        nd.classList.remove('done');
        if (i < n)      { dot.classList.add('done'); dot.textContent = '✓'; nd.classList.add('done'); }
        else if (i===n) { dot.classList.add('active'); dot.textContent = i; lbl.classList.add('active'); }
        else            { dot.textContent = i; }
    });
}

/* ── Navigate ── */
function dGoStep(n) {
    var pm = _dGetMethod();
    if (n === 3) {
        var amt = parseFloat(document.getElementById('d-amount').value) || 0;
        var minAmt = (pm && pm.min_amount > 0) ? pm.min_amount : D_MIN;
        var maxAmt = (pm && pm.max_amount > 0) ? pm.max_amount : 0;
        if (amt < minAmt) { showToast('Minimum deposit for this method is Rs ' + minAmt.toLocaleString() + '.', 'error'); return; }
        if (maxAmt > 0 && amt > maxAmt) { showToast('Maximum deposit for this method is Rs ' + maxAmt.toLocaleString() + '.', 'error'); return; }
        /* Populate summary */
        var sm = document.getElementById('d-sum-method');
        var sa = document.getElementById('d-sum-amount');
        if (sm) sm.textContent = _dMethodName;
        if (sa) sa.textContent = 'Rs ' + Math.round(amt).toLocaleString();
        /* Update TXN label */
        var lbl = document.getElementById('d-txn-label');
        if (lbl && pm && pm.unic_form_name) {
            lbl.innerHTML = pm.unic_form_name + ' <span style="color:#f87171">*</span>';
        }
        /* Render extra fields */
        _dRenderExtraFields(pm ? (pm.extra_fields || []) : []);
    }
    document.querySelectorAll('.wiz-step').forEach(function(s) { s.classList.remove('active'); });
    var t = document.getElementById('d-step-' + n);
    if (t) t.classList.add('active');
    _dStep = n;
    _dUpdateBar(n);
    if (n === 2) {
        document.querySelectorAll('[id^="d-acct-"]').forEach(function(el) { el.style.display = 'none'; });
        var ap = document.getElementById('d-acct-' + _dMethodId);
        if (ap) ap.style.display = 'block';
    }
    window.scrollTo(0, 0);
}

/* ── Render extra fields ── */
function _dRenderExtraFields(fields) {
    var wrap = document.getElementById('d-extra-fields');
    if (!wrap) return;
    if (!fields || fields.length === 0) { wrap.innerHTML = ''; return; }
    var html = '';
    fields.forEach(function(f, i) {
        html += '<div class="form-group">'
             + '<label style="font-size:.78rem;">' + escHtmlDep(f.label)
             + (f.required ? ' <span style="color:#f87171">*</span>' : ' <span style="font-size:.68rem;color:rgba(255,255,255,.3)">(optional)</span>')
             + '</label>'
             + '<input type="text" class="form-control d-extra-field" data-idx="' + i + '" data-label="' + escHtmlDep(f.label) + '" data-req="' + (f.required?'1':'0') + '"'
             + ' placeholder="Enter ' + escHtmlDep(f.label) + '"'
             + ' style="padding:13px 16px;">'
             + '</div>';
    });
    wrap.innerHTML = html;
}
function escHtmlDep(s){ return (s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

/* ── Method selection ── */
function dSelectMethod(id, name, el) {
    document.querySelectorAll('.dm-card').forEach(function(c) { c.classList.remove('active'); });
    el.classList.add('active');
    _dMethodId   = id;
    _dMethodName = name;
    document.getElementById('d-method-id').value   = id;
    document.getElementById('d-method-name').value = name;
}

/* ── Amount chips ── */
function dSetAmount(val, el) {
    document.querySelectorAll('.amount-chip').forEach(function(c) { c.classList.remove('active'); });
    el.classList.add('active');
    document.getElementById('d-amount').value = val;
}
function dClearChips() {
    document.querySelectorAll('.amount-chip').forEach(function(c) { c.classList.remove('active'); });
}

/* ── Copy account number ── */
function dCopyAcct(pmId, btn) {
    var el = document.getElementById('d-acct-num-' + pmId);
    if (!el) return;
    navigator.clipboard.writeText(el.textContent.trim()).then(function() {
        btn.innerHTML = '✓ Copied!'; btn.classList.add('copied');
        setTimeout(function() {
            btn.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg> Copy';
            btn.classList.remove('copied');
        }, 2200);
    });
}

/* ── Screenshot preview ── */
function dPreviewScreenshot(input) {
    if (!input.files[0]) return;
    var file = input.files[0];
    var url  = URL.createObjectURL(file);
    var prev = document.getElementById('d-ss-preview');
    var img  = document.getElementById('d-ss-img');
    var nm   = document.getElementById('d-ss-name');
    if (prev) prev.style.display = 'block';
    if (img)  img.src = url;
    if (nm)   nm.textContent = '📷 ' + file.name + ' (' + (file.size/1024).toFixed(0) + ' KB)';
}

/* ── Drag-over effect ── */
var dz = document.getElementById('d-drop');
if (dz) {
    dz.addEventListener('dragover', function(e) { e.preventDefault(); dz.classList.add('drag'); });
    dz.addEventListener('dragleave', function() { dz.classList.remove('drag'); });
    dz.addEventListener('drop',     function() { dz.classList.remove('drag'); });
}

/* ── Submit ── */
function dSubmit() {
    var btn   = document.getElementById('d-submit-btn');
    var msg   = document.getElementById('d-msg');
    var csrf  = document.querySelector('meta[name="csrf-token"]');
    var txnId = document.getElementById('d-txnid').value.trim();
    var amt   = document.getElementById('d-amount').value;
    var pm    = _dGetMethod();

    if (!txnId) { showToast('Please enter ' + (pm&&pm.unic_form_name?pm.unic_form_name:'Transaction ID') + '.', 'error'); return; }
    if (!amt || parseFloat(amt) < D_MIN) { showToast('Invalid amount — please go back and try again.', 'error'); return; }

    /* Validate required extra fields */
    var extraInputs = document.querySelectorAll('.d-extra-field');
    var extraData = {};
    var missingField = '';
    extraInputs.forEach(function(inp) {
        var val = inp.value.trim();
        if (inp.dataset.req === '1' && !val) { missingField = missingField || inp.dataset.label; }
        extraData[inp.dataset.label] = val;
    });
    if (missingField) { showToast(missingField + ' is required.', 'error'); return; }

    btn.disabled = true; btn.textContent = '⏳ Submitting…';
    msg.innerHTML = '';

    var fd = new FormData();
    fd.append('amount',         amt);
    fd.append('payment_method', _dMethodName);
    fd.append('txn_id',         txnId);
    fd.append('csrf_token',     csrf ? csrf.content : '');
    if (Object.keys(extraData).length > 0) fd.append('extra_data', JSON.stringify(extraData));

    var ssFile = document.getElementById('d-screenshot');
    if (ssFile && ssFile.files[0]) fd.append('screenshot', ssFile.files[0]);

    var planEl = document.getElementById('d-plan');
    if (planEl) fd.append('plan_upgrade_to', planEl.value);

    fetch('/user/request_deposit.php', {
        method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: fd
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res.ok) {
            msg.innerHTML = '<div class="alert alert-success">' + res.msg + '</div>';
            btn.textContent = '✓ Submitted!';
            setTimeout(function() { location.reload(); }, 2200);
        } else {
            msg.innerHTML = '<div class="alert alert-danger">' + res.msg + '</div>';
            btn.disabled = false; btn.textContent = '✅ Submit Deposit Request';
        }
    })
    .catch(function() {
        msg.innerHTML = '<div class="alert alert-danger">Network error. Please try again.</div>';
        btn.disabled = false; btn.textContent = '✅ Submit Deposit Request';
    });
}

/* Init prefill */
<?php if ($prefillAmount > 0): ?>
(function() {
    document.querySelectorAll('.amount-chip').forEach(function(c) {
        if (c.textContent.replace(/[^0-9]/g,'') === '<?= $prefillAmount ?>') c.classList.add('active');
    });
})();
<?php endif; ?>
</script>
</body>
</html>
