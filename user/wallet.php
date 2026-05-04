<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/payment_helpers.php';
requireLogin();

$user        = currentUser();
$csrf        = generateCsrfToken();
$payMethods  = getEnabledPaymentMethods();
$withdrawals = array_filter(readJson('withdrawals'), fn($w) => $w['user_id'] === $user['id']);
$withdrawals = array_reverse(array_values($withdrawals));

$totalWithdrawn = array_sum(array_map(fn($w) => $w['status']==='approved' ? ($w['amount'] ?? 0) : 0, $withdrawals));
$totalPending   = array_sum(array_map(fn($w) => $w['status']==='pending'  ? ($w['amount'] ?? 0) : 0, $withdrawals));

/* ── Fee settings ── */
$feeType     = getSetting('withdraw_fee_type', 'fixed');
$feeValue    = (float)getSetting('withdraw_fee', 0);
$minWithdraw = max(1, (float)getSetting('min_withdraw', MIN_WITHDRAW));
$balance     = (float)$user['balance'];

$methodsJs = json_encode(array_map(fn($m) => [
    'id'          => $m['id'],
    'name'        => $m['name'],
    'instructions'=> $m['instructions'] ?? '',
    'logo_type'   => $m['logo_type'] ?? 'custom',
    'color'       => $m['color'] ?? '#2563eb',
], $payMethods));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Wallet – <?= SITE_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<meta name="csrf-token" content="<?= sanitize($csrf) ?>">
<style>
/* ═══ WIZARD ══════════════════════════════════════ */
.wiz-step { display:none; animation:wIn .28s ease; }
.wiz-step.active { display:block; }
@keyframes wIn { from{opacity:0;transform:translateY(10px)} to{opacity:1;transform:translateY(0)} }

.step-bar { display:flex; align-items:center; margin-bottom:22px; }
.step-node { display:flex; flex-direction:column; align-items:center; gap:5px; flex:1; position:relative; }
.step-node::after { content:''; position:absolute; top:14px; left:50%; width:100%; height:2px; background:rgba(255,255,255,.1); z-index:0; transition:background .4s; }
.step-node:last-child::after { display:none; }
.step-node.done::after { background:rgba(16,185,129,.4); }
.step-dot { width:28px; height:28px; border-radius:50%; z-index:1; display:flex; align-items:center; justify-content:center; font-size:.72rem; font-weight:800; border:2px solid rgba(255,255,255,.12); background:rgba(255,255,255,.05); color:rgba(255,255,255,.3); transition:all .3s; }
.step-dot.active { background:#ef4444; border-color:#ef4444; color:#fff; box-shadow:0 0 14px rgba(239,68,68,.45); }
.step-dot.done   { background:rgba(16,185,129,.2); border-color:#10b981; color:#10b981; }
.step-lbl { font-size:.6rem; color:rgba(255,255,255,.3); text-align:center; letter-spacing:.3px; transition:color .3s; }
.step-lbl.active { color:#fca5a5; font-weight:700; }

/* Hero */
.wallet-hero {
  background:linear-gradient(135deg,#1a0a2e 0%,#2d1060 55%,#150820 100%);
  border:1px solid rgba(139,92,246,.3); border-radius:20px;
  padding:20px 20px 16px; margin-bottom:20px; position:relative; overflow:hidden;
}
.wallet-hero::before { content:''; position:absolute; top:-40px; right:-40px; width:120px; height:120px; border-radius:50%; background:radial-gradient(circle,rgba(139,92,246,.3) 0%,transparent 70%); }
.wh-label { font-size:.68rem; font-weight:600; letter-spacing:1px; text-transform:uppercase; color:rgba(255,255,255,.4); margin-bottom:3px; }
.wh-bal   { font-size:1.9rem; font-weight:800; color:#fff; letter-spacing:-.5px; line-height:1; }
.wh-bal span { font-size:.9rem; font-weight:500; color:rgba(255,255,255,.4); margin-right:3px; }

/* Stats row */
.wallet-stats { display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px; margin-bottom:20px; }
.wstat { background:rgba(255,255,255,.03); border:1px solid rgba(255,255,255,.06); border-radius:14px; padding:12px 10px; text-align:center; }
.wstat-lbl { font-size:.62rem; color:rgba(255,255,255,.35); text-transform:uppercase; letter-spacing:.4px; margin-bottom:4px; }
.wstat-val { font-size:.88rem; font-weight:800; color:#e0e0ff; }

/* Method cards */
.wm-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.wm-card {
  display:flex; align-items:center; gap:10px; padding:14px 12px; border-radius:14px;
  border:2px solid rgba(255,255,255,.08); background:rgba(255,255,255,.03);
  cursor:pointer; transition:all .22s;
}
.wm-card:hover { border-color:rgba(239,68,68,.4); background:rgba(239,68,68,.05); }
.wm-card.active { border-color:#ef4444; background:rgba(239,68,68,.1); box-shadow:0 0 14px rgba(239,68,68,.2); }
.wm-card-name { font-size:.8rem; font-weight:700; color:rgba(255,255,255,.7); line-height:1.2; }
.wm-card.active .wm-card-name { color:#fff; }

/* Amount chips */
.amount-chips { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px; }
.amount-chip {
  padding:7px 14px; border-radius:20px; border:1.5px solid rgba(255,255,255,.12);
  background:rgba(255,255,255,.04); font-size:.78rem; font-weight:700;
  color:rgba(255,255,255,.55); cursor:pointer; transition:all .18s;
}
.amount-chip:hover { border-color:#ef4444; color:#fff; background:rgba(239,68,68,.08); }
.amount-chip.active { border-color:#ef4444; background:rgba(239,68,68,.15); color:#fff; box-shadow:0 0 8px rgba(239,68,68,.25); }

/* Fee breakdown card */
.fee-card {
  border-radius:14px; border:1px solid rgba(255,255,255,.08);
  background:rgba(0,0,0,.2); overflow:hidden; margin-bottom:12px;
}
.fee-row { display:flex; align-items:center; justify-content:space-between; padding:11px 14px; border-bottom:1px solid rgba(255,255,255,.05); }
.fee-row:last-child { border-bottom:none; }
.fee-row-label { font-size:.78rem; color:rgba(255,255,255,.45); display:flex; align-items:center; gap:6px; }
.fee-row-value { font-size:.85rem; font-weight:700; color:#e0e0ff; }
.fee-row.total  { background:rgba(239,68,68,.06); }
.fee-row.total .fee-row-label { color:rgba(255,255,255,.6); font-weight:600; }
.fee-row.total .fee-row-value { font-size:.95rem; color:#fca5a5; }
.fee-row.receive .fee-row-value { color:#34d399; }

/* Balance check */
.bal-check { font-size:.77rem; padding:9px 12px; border-radius:10px; margin-top:4px; font-weight:600; }
.bal-check.ok   { background:rgba(16,185,129,.1); color:#6ee7b7; border:1px solid rgba(16,185,129,.2); }
.bal-check.fail { background:rgba(239,68,68,.1);  color:#fca5a5; border:1px solid rgba(239,68,68,.2); }

/* Summary card */
.w-summary {
  border-radius:14px; border:1px solid rgba(255,255,255,.08);
  background:rgba(255,255,255,.03); overflow:hidden; margin-bottom:16px;
}
.w-summary-row { display:flex; align-items:center; justify-content:space-between; padding:10px 14px; border-bottom:1px solid rgba(255,255,255,.05); font-size:.82rem; }
.w-summary-row:last-child { border-bottom:none; }
.w-summary-row .k { color:rgba(255,255,255,.4); }
.w-summary-row .v { font-weight:700; color:#e0e0ff; }
.w-summary-row.highlight { background:rgba(239,68,68,.05); }
.w-summary-row.highlight .v { color:#fca5a5; font-size:.88rem; }

/* Nav buttons */
.wiz-nav { display:flex; gap:10px; margin-top:18px; }
.btn-wiz-back { flex:0 0 auto; padding:13px 18px; border-radius:14px; border:1.5px solid rgba(255,255,255,.12); background:transparent; color:rgba(255,255,255,.5); font-size:.85rem; font-weight:700; cursor:pointer; transition:all .2s; }
.btn-wiz-back:hover { border-color:rgba(255,255,255,.3); color:#fff; }
.btn-wiz-next { flex:1; padding:14px; border-radius:14px; border:none; background:linear-gradient(135deg,#b91c1c,#ef4444); color:#fff; font-size:.95rem; font-weight:800; cursor:pointer; box-shadow:0 4px 18px rgba(239,68,68,.3); transition:all .25s; position:relative; overflow:hidden; }
.btn-wiz-next::before { content:''; position:absolute; inset:0; background:linear-gradient(135deg,rgba(255,255,255,.12) 0%,transparent 60%); }
.btn-wiz-next:hover { transform:translateY(-2px); box-shadow:0 8px 28px rgba(239,68,68,.45); }
.btn-wiz-next:disabled { opacity:.45; cursor:not-allowed; transform:none; }

/* Section label */
.w-sec { font-size:.68rem; font-weight:700; letter-spacing:.8px; text-transform:uppercase; color:rgba(255,255,255,.3); margin:18px 0 10px; display:flex; align-items:center; gap:8px; }
.w-sec::after { content:''; flex:1; height:1px; background:rgba(255,255,255,.06); }

/* History rows */
.w-hist-row { display:flex; align-items:center; gap:12px; padding:13px 16px; border-radius:14px; margin-bottom:8px; background:rgba(255,255,255,.03); border:1px solid rgba(255,255,255,.05); }
.w-hist-desc { flex:1; min-width:0; }
.w-hist-meth { font-size:.84rem; font-weight:700; color:#e0e0ff; }
.w-hist-acct { font-size:.7rem; font-family:monospace; color:rgba(255,255,255,.35); margin-top:2px; }
.w-hist-date { font-size:.66rem; color:rgba(255,255,255,.3); margin-top:1px; }
.w-hist-right { text-align:right; flex-shrink:0; }
.w-hist-amt  { font-size:.9rem; font-weight:800; color:#f87171; }
</style>
</head>
<body data-page="wallet">
<div class="page-wrapper">

  <div class="page-header">
    <a href="/dashboard.php" class="back-btn">
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
    </a>
    <h1>💸 My Wallet</h1>
  </div>

  <div style="padding:0 16px 20px;">

    <!-- Hero balance -->
    <div class="wallet-hero">
      <div class="wh-label">Available Balance</div>
      <div class="wh-bal" id="user-balance"><span>Rs</span><?= number_format($balance, 0) ?></div>
    </div>

    <!-- Stats -->
    <div class="wallet-stats">
      <div class="wstat">
        <div class="wstat-lbl">Earned</div>
        <div class="wstat-val">Rs <?= number_format($user['total_earned'] ?? 0) ?></div>
      </div>
      <div class="wstat">
        <div class="wstat-lbl">Withdrawn</div>
        <div class="wstat-val">Rs <?= number_format($totalWithdrawn) ?></div>
      </div>
      <div class="wstat">
        <div class="wstat-lbl">Pending</div>
        <div class="wstat-val">Rs <?= number_format($totalPending) ?></div>
      </div>
    </div>

    <?php if (empty($payMethods)): ?>
    <div class="alert alert-info" style="text-align:center;margin-bottom:20px;">
      No payment methods available. Contact admin.
    </div>
    <?php else: ?>

    <!-- Step bar -->
    <div class="step-bar">
      <?php foreach (['Method','Amount','Confirm'] as $i => $lbl): ?>
      <div class="step-node <?= $i===0?'active':'' ?>" id="wsn-<?= $i+1 ?>">
        <div class="step-dot <?= $i===0?'active':'' ?>" id="wsd-<?= $i+1 ?>"><?= $i+1 ?></div>
        <div class="step-lbl <?= $i===0?'active':'' ?>" id="wsl-<?= $i+1 ?>"><?= $lbl ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- ══ STEP 1 — Select Method ══ -->
    <div class="wiz-step active" id="w-step-1">
      <div class="w-sec">Choose Receiving Method</div>
      <div class="wm-grid">
        <?php foreach ($payMethods as $i => $pm): ?>
        <div class="wm-card <?= $i===0?'active':'' ?>"
             onclick="wSelectMethod('<?= sanitize($pm['id']) ?>','<?= sanitize($pm['name']) ?>',this)">
          <?= pmLogoHtml($pm['logo_type']??'custom', $pm['name'], $pm['color']??'#2563eb', 36, $pm['logo_image']??'') ?>
          <div class="wm-card-name"><?= sanitize($pm['name']) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <input type="hidden" id="w-method-id"   value="<?= sanitize($payMethods[0]['id']   ?? '') ?>">
      <input type="hidden" id="w-method-name" value="<?= sanitize($payMethods[0]['name'] ?? '') ?>">
      <div class="wiz-nav">
        <button class="btn-wiz-next" onclick="wGoStep(2)">Next: Enter Amount &rarr;</button>
      </div>
    </div>

    <!-- ══ STEP 2 — Amount + Fee Calculator ══ -->
    <div class="wiz-step" id="w-step-2">
      <div class="w-sec">Withdrawal Amount</div>

      <div class="amount-chips">
        <?php foreach ([200,500,1000,2000,5000] as $p): ?>
        <div class="amount-chip" onclick="wSetAmount(<?= $p ?>,this)">Rs <?= number_format($p) ?></div>
        <?php endforeach; ?>
        <div class="amount-chip" onclick="document.getElementById('w-amount').focus()">Custom</div>
      </div>

      <div class="form-group">
        <input type="number" id="w-amount" class="form-control"
               placeholder="Min Rs <?= (int)$minWithdraw ?>"
               min="<?= (int)$minWithdraw ?>" step="1"
               oninput="wCalcFee()" style="font-size:1.1rem;font-weight:700;padding:14px 16px;">
        <div style="font-size:.72rem;color:var(--text-muted);margin-top:4px;">Minimum: Rs <?= number_format((int)$minWithdraw) ?> · Balance: Rs <?= number_format($balance, 0) ?></div>
      </div>

      <!-- Fee breakdown -->
      <div class="fee-card" id="w-fee-card" style="display:none;">
        <div class="fee-row receive">
          <div class="fee-row-label">💰 You will receive</div>
          <div class="fee-row-value" id="w-display-receive">—</div>
        </div>
        <?php if ($feeValue > 0): ?>
        <div class="fee-row">
          <div class="fee-row-label">
            ⚡ Processing fee
            <span style="font-size:.68rem;color:rgba(255,255,255,.3);">(<?= $feeType==='percent' ? number_format($feeValue,1).'%' : 'flat' ?>)</span>
          </div>
          <div class="fee-row-value" id="w-display-fee">—</div>
        </div>
        <div class="fee-row total">
          <div class="fee-row-label">📤 Total deducted from balance</div>
          <div class="fee-row-value" id="w-display-total">—</div>
        </div>
        <?php endif; ?>
      </div>

      <div id="w-bal-check" class="bal-check" style="display:none;"></div>

      <div class="wiz-nav">
        <button class="btn-wiz-back" onclick="wGoStep(1)">&larr; Back</button>
        <button class="btn-wiz-next" id="w-next-2" onclick="wGoStep(3)" disabled>Next: Account Details &rarr;</button>
      </div>
    </div>

    <!-- ══ STEP 3 — Account + Confirm ══ -->
    <div class="wiz-step" id="w-step-3">
      <div class="w-sec">Your Receiving Account</div>

      <div id="w-method-hint" style="font-size:.78rem;color:rgba(255,255,255,.45);margin-bottom:12px;padding:10px 12px;border-radius:10px;background:rgba(0,212,255,.04);border:1px solid rgba(0,212,255,.1);display:none;"></div>

      <div class="form-group">
        <label style="font-size:.78rem;" id="w-acct-label">Your Account / Wallet Number</label>
        <input type="text" id="w-account" class="form-control"
               placeholder="Enter the number where funds will be sent"
               style="padding:13px 16px;">
      </div>

      <!-- Withdrawal summary -->
      <div class="w-sec">Withdrawal Summary</div>
      <div class="w-summary">
        <div class="w-summary-row">
          <span class="k">Method</span>
          <span class="v" id="ws-method">—</span>
        </div>
        <div class="w-summary-row">
          <span class="k">You receive</span>
          <span class="v" style="color:#34d399;" id="ws-receive">—</span>
        </div>
        <?php if ($feeValue > 0): ?>
        <div class="w-summary-row">
          <span class="k">Processing fee</span>
          <span class="v" style="color:#fbbf24;" id="ws-fee">—</span>
        </div>
        <?php endif; ?>
        <div class="w-summary-row highlight">
          <span class="k">Total from balance</span>
          <span class="v" id="ws-total">—</span>
        </div>
        <div class="w-summary-row">
          <span class="k">Balance after</span>
          <span class="v" id="ws-after">—</span>
        </div>
      </div>

      <div id="w-msg"></div>
      <div class="wiz-nav">
        <button class="btn-wiz-back" onclick="wGoStep(2)">&larr; Back</button>
        <button class="btn-wiz-next" id="w-submit-btn" onclick="wSubmit()">✅ Confirm Withdrawal</button>
      </div>
    </div>

    <?php endif; ?>

    <!-- Withdrawal History -->
    <div class="w-sec" style="margin-top:28px;">Withdrawal History</div>
    <?php if (empty($withdrawals)): ?>
    <div style="text-align:center;padding:24px;border-radius:14px;background:rgba(255,255,255,.02);border:1px dashed rgba(255,255,255,.07);">
      <div style="font-size:1.8rem;margin-bottom:6px;">📋</div>
      <div style="font-size:.82rem;color:rgba(255,255,255,.35);">No withdrawals yet</div>
    </div>
    <?php else: ?>
    <?php foreach ($withdrawals as $w):
      $bc = match($w['status']??'pending'){'approved'=>'badge-success','rejected'=>'badge-danger',default=>'badge-warning'};
      $si = match($w['status']??'pending'){'approved'=>'✓','rejected'=>'✕',default=>'⏳'};
      $fee = (float)($w['fee'] ?? 0);
    ?>
    <div class="w-hist-row">
      <div style="width:38px;height:38px;border-radius:12px;background:rgba(239,68,68,.12);display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0;">💸</div>
      <div class="w-hist-desc">
        <div class="w-hist-meth"><?= sanitize($w['payment_method']??'—') ?></div>
        <div class="w-hist-acct"><?= sanitize($w['account_number']??'—') ?></div>
        <div class="w-hist-date"><?= sanitize(formatDate($w['created_at'])) ?></div>
      </div>
      <div class="w-hist-right">
        <div class="w-hist-amt">–Rs <?= number_format($w['amount']) ?></div>
        <?php if ($fee > 0): ?><div style="font-size:.65rem;color:rgba(255,255,255,.3);margin-top:1px;">+Rs <?= number_format($fee) ?> fee</div><?php endif; ?>
        <div class="badge <?= $bc ?>" style="margin-top:3px;font-size:.65rem;"><?= $si ?> <?= ucfirst(sanitize($w['status']??'pending')) ?></div>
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
const W_METHODS   = <?= $methodsJs ?>;
const W_FEE_TYPE  = '<?= $feeType ?>';
const W_FEE_VAL   = <?= $feeValue ?>;
const W_MIN       = <?= (int)$minWithdraw ?>;
const W_BALANCE   = <?= $balance ?>;

var _wStep = 1;
var _wAmount = 0, _wFee = 0, _wTotal = 0;

function _wUpdateBar(n) {
    [1,2,3].forEach(function(i) {
        var dot = document.getElementById('wsd-' + i);
        var lbl = document.getElementById('wsl-' + i);
        var nd  = document.getElementById('wsn-' + i);
        if (!dot) return;
        dot.classList.remove('active','done');
        lbl.classList.remove('active');
        nd.classList.remove('done');
        if (i < n)      { dot.classList.add('done'); dot.textContent = '✓'; nd.classList.add('done'); }
        else if (i===n) { dot.classList.add('active'); dot.textContent = i; lbl.classList.add('active'); }
        else            { dot.textContent = i; }
    });
}

function wGoStep(n) {
    // Validate before advancing
    if (n === 3) {
        var amt = parseFloat(document.getElementById('w-amount').value) || 0;
        if (amt < W_MIN) { showToast('Enter a valid amount (min Rs ' + W_MIN + ').', 'error'); return; }
        if (_wTotal > W_BALANCE) { showToast('Insufficient balance.', 'error'); return; }
        _wPopulateSummary();
    }
    document.querySelectorAll('.wiz-step').forEach(function(s) { s.classList.remove('active'); });
    var t = document.getElementById('w-step-' + n);
    if (t) t.classList.add('active');
    _wStep = n; _wUpdateBar(n);
    window.scrollTo(0, 0);
}

function wSelectMethod(id, name, el) {
    document.querySelectorAll('.wm-card').forEach(function(c) { c.classList.remove('active'); });
    el.classList.add('active');
    document.getElementById('w-method-id').value   = id;
    document.getElementById('w-method-name').value = name;
}

function wSetAmount(val, el) {
    document.querySelectorAll('.amount-chip').forEach(function(c) { c.classList.remove('active'); });
    el.classList.add('active');
    document.getElementById('w-amount').value = val;
    wCalcFee();
}

function wCalcFee() {
    document.querySelectorAll('.amount-chip').forEach(function(c) { c.classList.remove('active'); });
    var amt = parseFloat(document.getElementById('w-amount').value) || 0;
    var fee = W_FEE_TYPE === 'percent' ? Math.ceil(amt * W_FEE_VAL / 100) : W_FEE_VAL;
    var total = amt + fee;
    _wAmount = amt; _wFee = fee; _wTotal = total;

    var feeCard   = document.getElementById('w-fee-card');
    var balCheck  = document.getElementById('w-bal-check');
    var nextBtn   = document.getElementById('w-next-2');

    if (amt > 0) {
        if (feeCard) feeCard.style.display = 'block';
        var recvEl  = document.getElementById('w-display-receive');
        var feeEl   = document.getElementById('w-display-fee');
        var totEl   = document.getElementById('w-display-total');
        if (recvEl) recvEl.textContent = 'Rs ' + Math.round(amt).toLocaleString();
        if (feeEl)  feeEl.textContent  = fee > 0 ? 'Rs ' + Math.round(fee).toLocaleString() : 'Free';
        if (totEl)  totEl.textContent  = 'Rs ' + Math.round(total).toLocaleString();

        var ok = total <= W_BALANCE && amt >= W_MIN;
        if (balCheck) {
            balCheck.style.display = 'block';
            balCheck.className = 'bal-check ' + (ok ? 'ok' : 'fail');
            if (ok) {
                balCheck.textContent = '✓ Balance sufficient — Rs ' + Math.round(W_BALANCE).toLocaleString() + ' available';
            } else if (amt < W_MIN) {
                balCheck.textContent = '✗ Minimum withdrawal is Rs ' + W_MIN.toLocaleString();
            } else {
                var shortfall = total - W_BALANCE;
                balCheck.textContent = '✗ Need Rs ' + Math.round(shortfall).toLocaleString() + ' more (balance: Rs ' + Math.round(W_BALANCE).toLocaleString() + ')';
            }
        }
        if (nextBtn) nextBtn.disabled = !ok;
    } else {
        if (feeCard)  feeCard.style.display  = 'none';
        if (balCheck) balCheck.style.display = 'none';
        if (nextBtn)  nextBtn.disabled = true;
    }
}

function _wPopulateSummary() {
    var method = document.getElementById('w-method-name').value;
    var hint   = '';
    W_METHODS.forEach(function(m) {
        if (m.id === document.getElementById('w-method-id').value) hint = m.instructions || '';
    });

    // Show method hint if exists
    var hintEl = document.getElementById('w-method-hint');
    if (hintEl && hint) { hintEl.textContent = 'ℹ️  ' + hint; hintEl.style.display='block'; }
    else if (hintEl) hintEl.style.display = 'none';

    var setTxt = function(id, txt) { var el=document.getElementById(id); if(el) el.textContent=txt; };
    setTxt('ws-method',  method);
    setTxt('ws-receive', 'Rs ' + Math.round(_wAmount).toLocaleString());
    setTxt('ws-fee',     _wFee > 0 ? 'Rs ' + Math.round(_wFee).toLocaleString() : 'None');
    setTxt('ws-total',   'Rs ' + Math.round(_wTotal).toLocaleString());
    setTxt('ws-after',   'Rs ' + Math.round(W_BALANCE - _wTotal).toLocaleString());
}

function wSubmit() {
    var btn  = document.getElementById('w-submit-btn');
    var msg  = document.getElementById('w-msg');
    var acct = document.getElementById('w-account').value.trim();
    var csrf = document.querySelector('meta[name="csrf-token"]');

    if (!acct) { showToast('Please enter your account / wallet number.', 'error'); return; }

    btn.disabled = true; btn.textContent = '⏳ Processing…';
    msg.innerHTML = '';

    var fd = new FormData();
    fd.append('amount',         _wAmount);
    fd.append('payment_method', document.getElementById('w-method-name').value);
    fd.append('account_number', acct);
    fd.append('csrf_token',     csrf ? csrf.content : '');

    fetch('/user/withdraw.php', {
        method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: fd
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res.ok) {
            msg.innerHTML = '<div class="alert alert-success">' + res.msg + '</div>';
            btn.textContent = '✓ Submitted!';
            // Update balance display
            if (res.balance !== undefined) {
                var balEl = document.getElementById('user-balance');
                if (balEl) balEl.innerHTML = '<span>Rs</span>' + Math.round(res.balance).toLocaleString();
            }
            setTimeout(function() { location.reload(); }, 2500);
        } else {
            msg.innerHTML = '<div class="alert alert-danger">' + res.msg + '</div>';
            btn.disabled = false; btn.textContent = '✅ Confirm Withdrawal';
        }
    })
    .catch(function() {
        msg.innerHTML = '<div class="alert alert-danger">Network error. Please try again.</div>';
        btn.disabled = false; btn.textContent = '✅ Confirm Withdrawal';
    });
}

// Init fee calc on load
wCalcFee();
</script>
</body>
</html>
