<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $ticker     = sanitizeInput($_POST['salary_ticker']     ?? '');
    $refTarget  = max(1, (int)($_POST['salary_ref_target'] ?? 10));
    $refBonus   = max(0, (float)($_POST['salary_ref_bonus'] ?? 0));
    $salaryEnabled = isset($_POST['salary_ref_enabled']);

    saveSetting('salary_ticker',      $ticker);
    saveSetting('salary_ref_target',  $refTarget);
    saveSetting('salary_ref_bonus',   $refBonus);
    saveSetting('salary_ref_enabled', $salaryEnabled ? '1' : '0');

    $success = 'Salary settings saved.';
}

$ticker     = getSetting('salary_ticker', 'Welcome to EarnZone! Complete tasks and earn daily rewards. Invite friends to earn bonus rewards!');
$refTarget  = (int)getSetting('salary_ref_target', 10);
$refBonus   = (float)getSetting('salary_ref_bonus', 500);
$salaryRefEnabled = getSetting('salary_ref_enabled', '1') === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Salary Settings – Admin</title>
<link rel="stylesheet" href="/assets/css/admin.css">
<style>
.sal-card{background:var(--admin-card);border:1px solid var(--admin-border);border-radius:14px;margin-bottom:20px;overflow:hidden;}
.sal-card-head{padding:14px 20px;border-bottom:1px solid var(--admin-border);display:flex;align-items:center;gap:10px;}
.sal-card-head h3{font-size:.95rem;font-weight:700;margin:0;color:var(--admin-text);}
.sal-card-body{padding:20px;}
.preview-ticker{background:linear-gradient(90deg,#0f172a,#1e293b);border:1px solid rgba(255,255,255,.08);border-radius:10px;padding:10px 16px;margin-top:10px;overflow:hidden;white-space:nowrap;}
.preview-ticker span{display:inline-block;animation:marqueePreview 18s linear infinite;font-size:.82rem;color:#38bdf8;}
@keyframes marqueePreview{0%{transform:translateX(100%)}100%{transform:translateX(-100%)}}
.ref-preview{background:rgba(99,102,241,.06);border:1px solid rgba(99,102,241,.2);border-radius:10px;padding:16px;margin-top:12px;}
.ref-bar-wrap{background:rgba(255,255,255,.06);border-radius:99px;height:10px;margin:8px 0;}
.ref-bar-fill{height:100%;border-radius:99px;background:linear-gradient(90deg,#6366f1,#a855f7);transition:width .3s;}
</style>
</head>
<body>
<div class="admin-layout">
<?php include __DIR__ . '/partials/sidebar.php'; ?>
<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:10px;">
      <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
      <h1>💵 Salary Settings</h1>
    </div>
  </div>
  <div class="admin-content">

    <?php if ($error):   ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>

    <form method="POST">
      <?= csrfField() ?>

      <!-- Ticker Message -->
      <div class="sal-card">
        <div class="sal-card-head">
          <svg viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2" width="18" height="18" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
          <h3>Scrolling Ticker Message</h3>
        </div>
        <div class="sal-card-body">
          <div class="form-group">
            <label>Ticker Text <span style="color:var(--admin-muted);font-weight:400;font-size:.8rem;">(shown scrolling on the Salary page)</span></label>
            <textarea name="salary_ticker" class="form-control" rows="3"
                      placeholder="Welcome to EarnZone! Complete tasks and earn daily rewards..."
                      oninput="updateTickerPreview(this.value)"><?= sanitize($ticker) ?></textarea>
          </div>
          <div>
            <div style="font-size:.78rem;color:var(--admin-muted);margin-bottom:4px;">Live Preview:</div>
            <div class="preview-ticker">
              <span id="ticker-preview"><?= sanitize($ticker) ?></span>
            </div>
          </div>
        </div>
      </div>

      <!-- Referral Bonus -->
      <div class="sal-card">
        <div class="sal-card-head">
          <svg viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2" width="18" height="18" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
          <h3>Referral Target Bonus</h3>
        </div>
        <div class="sal-card-body">
          <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin:0;">
              <input type="checkbox" name="salary_ref_enabled" <?= $salaryRefEnabled ? 'checked' : '' ?> style="width:18px;height:18px;accent-color:#6366f1;">
              <span>Enable referral target progress bar on Salary page</span>
            </label>
          </div>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
            <div class="form-group" style="margin:0">
              <label>Referral Target (no. of refers) <span style="color:#f87171">*</span></label>
              <input type="number" name="salary_ref_target" class="form-control"
                     value="<?= (int)$refTarget ?>" min="1" max="9999" step="1"
                     oninput="updateRefPreview()"
                     placeholder="10">
            </div>
            <div class="form-group" style="margin:0">
              <label>Bonus Amount (Rs) <span style="color:#f87171">*</span></label>
              <input type="number" name="salary_ref_bonus" class="form-control"
                     value="<?= htmlspecialchars((string)$refBonus) ?>" min="0" step="0.01"
                     oninput="updateRefPreview()"
                     placeholder="500">
            </div>
          </div>

          <div>
            <div style="font-size:.78rem;color:var(--admin-muted);margin-bottom:4px;">Progress Bar Preview (sample at 3 / target):</div>
            <div class="ref-preview">
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                <span style="font-size:.82rem;font-weight:600;color:#e2e8f0;">Referral Bonus Progress</span>
                <span style="font-size:.78rem;color:#a5b4fc;" id="ref-preview-pct">30%</span>
              </div>
              <div class="ref-bar-wrap">
                <div class="ref-bar-fill" id="ref-preview-bar" style="width:30%"></div>
              </div>
              <div style="display:flex;justify-content:space-between;font-size:.75rem;color:rgba(255,255,255,.5);margin-top:4px;">
                <span>3 referred</span>
                <span id="ref-preview-target">Target: <?= (int)$refTarget ?> refers</span>
              </div>
              <div style="margin-top:10px;padding:8px 12px;background:rgba(99,102,241,.15);border-radius:8px;font-size:.78rem;color:#a5b4fc;text-align:center;">
                Complete target → Earn <strong id="ref-preview-bonus">Rs <?= number_format($refBonus,0) ?></strong> bonus
              </div>
            </div>
          </div>
        </div>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;padding:14px;font-size:1rem;">
        💾 Save Salary Settings
      </button>
    </form>

  </div>
</div>
</div>

<script src="/assets/js/admin.js"></script>
<script>
function updateTickerPreview(v){
  document.getElementById('ticker-preview').textContent = v || 'Your ticker message will appear here...';
}
function updateRefPreview(){
  const target = parseInt(document.querySelector('[name=salary_ref_target]').value) || 10;
  const bonus  = parseFloat(document.querySelector('[name=salary_ref_bonus]').value) || 0;
  const sample = 3;
  const pct    = Math.min(100, Math.round(sample / target * 100));
  document.getElementById('ref-preview-pct').textContent   = pct + '%';
  document.getElementById('ref-preview-bar').style.width   = pct + '%';
  document.getElementById('ref-preview-target').textContent = 'Target: ' + target + ' refers';
  document.getElementById('ref-preview-bonus').textContent  = 'Rs ' + bonus.toLocaleString();
}
</script>
</body>
</html>
