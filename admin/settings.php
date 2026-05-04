<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $fields = [
        'site_name'                  => sanitizeInput($_POST['site_name'] ?? ''),
        'notice'                     => sanitizeInput($_POST['notice'] ?? ''),
        'whatsapp_number'            => sanitizeInput($_POST['whatsapp_number'] ?? ''),
        'whatsapp_group_1'           => sanitizeInput($_POST['whatsapp_group_1'] ?? ''),
        'whatsapp_group_2'           => sanitizeInput($_POST['whatsapp_group_2'] ?? ''),
        'telegram_link'              => sanitizeInput($_POST['telegram_link'] ?? ''),
        'email'                      => sanitizeInput($_POST['email'] ?? ''),
        'jazzcash_number'            => sanitizeInput($_POST['jazzcash_number'] ?? ''),
        'easypaisa_number'           => sanitizeInput($_POST['easypaisa_number'] ?? ''),
        'bank_name'                  => sanitizeInput($_POST['bank_name'] ?? ''),
        'bank_account'               => sanitizeInput($_POST['bank_account'] ?? ''),
        'usdt_wallet'                => sanitizeInput($_POST['usdt_wallet'] ?? ''),
        'min_deposit'                => max(1, (int)($_POST['min_deposit'] ?? 100)),
        'min_withdraw'               => max(1, (int)($_POST['min_withdraw'] ?? 100)),
        'withdraw_fee'               => max(0, (float)($_POST['withdraw_fee'] ?? 0)),
        'withdraw_fee_type'          => in_array($_POST['withdraw_fee_type'] ?? 'fixed', ['fixed','percent']) ? $_POST['withdraw_fee_type'] : 'fixed',
        'referral_reward'            => max(0, (float)($_POST['referral_reward'] ?? 50)),
        'referral_commission_percent'=> max(0, min(99, (float)($_POST['referral_commission_percent'] ?? 0))),
        'plan_duration_days'         => max(1, (int)($_POST['plan_duration_days'] ?? 30)),
        'maintenance_enabled'        => !empty($_POST['maintenance_enabled']),
        'maintenance_message'        => sanitizeInput($_POST['maintenance_message'] ?? ''),
    ];
    saveSettings($fields);
    $success = 'Settings saved successfully.';
}

$s = readJson('settings');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Settings – Admin</title>
<link rel="stylesheet" href="/assets/css/admin.css">
<meta name="csrf-token" content="<?= sanitize(generateCsrfToken()) ?>">
</head>
<body>
<div class="admin-layout">
<?php include __DIR__ . '/partials/sidebar.php'; ?>
<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:10px;">
      <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
      <h1>Site Settings</h1>
    </div>
  </div>
  <div class="admin-content">

    <?php if ($error): ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>

    <form method="POST">
      <?= csrfField() ?>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

        <!-- General -->
        <div class="admin-table-wrap" style="padding:20px;">
          <h3 style="margin-bottom:18px;font-size:.95rem;">General</h3>
          <div class="form-group">
            <label>Site Name</label>
            <input type="text" name="site_name" class="form-control" value="<?= sanitize($s['site_name'] ?? 'EarnZone') ?>" required>
          </div>
          <div class="form-group">
            <label>Notice / Announcement</label>
            <textarea name="notice" class="form-control" rows="3" placeholder="Message shown on dashboard..."><?= sanitize($s['notice'] ?? '') ?></textarea>
          </div>
          <div class="form-group">
            <label>Minimum Deposit (Rs)</label>
            <input type="number" name="min_deposit" class="form-control" value="<?= (int)($s['min_deposit'] ?? 100) ?>" min="1">
          </div>
          <div class="form-group">
            <label>Minimum Withdrawal (Rs)</label>
            <input type="number" name="min_withdraw" class="form-control" value="<?= (int)($s['min_withdraw'] ?? 100) ?>" min="1">
          </div>
          <div class="form-group">
            <label>Referral Signup Reward (Rs)</label>
            <input type="number" name="referral_reward" class="form-control" value="<?= (float)($s['referral_reward'] ?? 50) ?>" min="0" step="1">
          </div>
          <div class="form-group">
            <label>Referral Commission on Plan Purchase (%)</label>
            <input type="number" name="referral_commission_percent" class="form-control" value="<?= (float)($s['referral_commission_percent'] ?? 0) ?>" min="0" max="99" step="0.01" placeholder="0 = disabled">
            <div style="font-size:.72rem;color:var(--admin-muted);margin-top:4px;">When a referred user purchases a plan, their referrer earns this % of the plan price. Set to 0 to disable.</div>
          </div>
          <div class="form-group">
            <label>Plan Duration (Days)</label>
            <input type="number" name="plan_duration_days" class="form-control" value="<?= (int)($s['plan_duration_days'] ?? 30) ?>" min="1" step="1">
            <div style="font-size:.72rem;color:var(--admin-muted);margin-top:4px;">How many days a paid plan stays active after approval.</div>
          </div>
        </div>

        <!-- Maintenance Mode -->
        <div class="admin-table-wrap" style="padding:20px;border:<?= !empty($s['maintenance_enabled']) ? '2px solid rgba(244,63,94,.4)' : '1px solid var(--admin-border)' ?>;">
          <h3 style="margin-bottom:6px;font-size:.95rem;color:<?= !empty($s['maintenance_enabled']) ? '#f43f5e' : 'inherit' ?>;">🔧 Maintenance Mode</h3>
          <p style="font-size:.78rem;color:var(--admin-muted);margin-bottom:18px;">When enabled, all logged-in users are redirected to the maintenance page. Admins are never blocked.</p>
          <?php if (!empty($s['maintenance_enabled'])): ?>
          <div style="background:rgba(244,63,94,.1);border:1px solid rgba(244,63,94,.3);border-radius:8px;padding:10px 14px;margin-bottom:14px;font-size:.82rem;color:#f43f5e;font-weight:600;">
            ⚠️ Maintenance mode is currently <strong>ENABLED</strong> — users cannot access the site.
          </div>
          <?php endif; ?>
          <div class="form-group">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
              <input type="checkbox" name="maintenance_enabled" <?= !empty($s['maintenance_enabled']) ? 'checked' : '' ?> style="width:16px;height:16px;">
              <span>Enable Maintenance Mode</span>
            </label>
          </div>
          <div class="form-group">
            <label>Maintenance Message</label>
            <textarea name="maintenance_message" class="form-control" rows="3" placeholder="We are performing scheduled maintenance. Back shortly!"><?= sanitize($s['maintenance_message'] ?? '') ?></textarea>
          </div>
        </div>

        <!-- Withdrawal Fees -->
        <div class="admin-table-wrap" style="padding:20px;">
          <h3 style="margin-bottom:6px;font-size:.95rem;">💸 Withdrawal Fees</h3>
          <p style="font-size:.78rem;color:var(--admin-muted);margin-bottom:18px;">Fee is charged on top of the withdrawal amount. Users must have (amount + fee) in their balance.</p>
          <div class="form-group">
            <label>Fee Type</label>
            <select name="withdraw_fee_type" class="form-control" onchange="updateFeeLabel(this.value)">
              <option value="fixed"   <?= ($s['withdraw_fee_type']??'fixed')==='fixed'   ? 'selected':'' ?>>Fixed Amount (Rs)</option>
              <option value="percent" <?= ($s['withdraw_fee_type']??'fixed')==='percent' ? 'selected':'' ?>>Percentage of Withdrawal (%)</option>
            </select>
          </div>
          <div class="form-group">
            <label id="fee-amount-label"><?= ($s['withdraw_fee_type']??'fixed')==='percent' ? 'Fee Percentage (%)' : 'Fee Amount (Rs)' ?></label>
            <input type="number" name="withdraw_fee" class="form-control"
                   value="<?= (float)($s['withdraw_fee'] ?? 0) ?>" min="0" step="0.01"
                   placeholder="0 = no fee">
            <div style="font-size:.74rem;color:var(--admin-muted);margin-top:4px;" id="fee-example">
              <?php
                $fee = (float)($s['withdraw_fee'] ?? 0);
                $ftype = $s['withdraw_fee_type'] ?? 'fixed';
                if ($fee > 0) {
                    $eg = $ftype === 'percent' ? round(500 * $fee / 100) : $fee;
                    echo "Example: on a Rs 500 withdrawal, fee = Rs {$eg}";
                }
              ?>
            </div>
          </div>
          <div style="background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.2);border-radius:8px;padding:10px 14px;font-size:.78rem;color:rgba(245,158,11,.85);">
            ⚠️ Set fee to <strong>0</strong> to disable withdrawal fees entirely.
          </div>
        </div>

        <!-- Contact -->
        <div class="admin-table-wrap" style="padding:20px;">
          <h3 style="margin-bottom:18px;font-size:.95rem;">Contact &amp; Social</h3>
          <div class="form-group">
            <label>WhatsApp Number</label>
            <input type="text" name="whatsapp_number" class="form-control" value="<?= sanitize($s['whatsapp_number'] ?? '') ?>" placeholder="+92300000000">
          </div>
          <div class="form-group">
            <label>WhatsApp Group 1 Link</label>
            <input type="url" name="whatsapp_group_1" class="form-control" value="<?= sanitize($s['whatsapp_group_1'] ?? '') ?>" placeholder="https://chat.whatsapp.com/...">
          </div>
          <div class="form-group">
            <label>WhatsApp Group 2 Link</label>
            <input type="url" name="whatsapp_group_2" class="form-control" value="<?= sanitize($s['whatsapp_group_2'] ?? '') ?>" placeholder="https://chat.whatsapp.com/...">
          </div>
          <div class="form-group">
            <label>Telegram Link</label>
            <input type="text" name="telegram_link" class="form-control" value="<?= sanitize($s['telegram_link'] ?? '') ?>" placeholder="https://t.me/...">
          </div>
          <div class="form-group">
            <label>Support Email</label>
            <input type="email" name="email" class="form-control" value="<?= sanitize($s['email'] ?? '') ?>">
          </div>
        </div>

        <!-- Payment -->
        <div class="admin-table-wrap" style="padding:20px;grid-column:1/-1;">
          <h3 style="margin-bottom:18px;font-size:.95rem;">Payment Methods</h3>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div class="form-group">
              <label>JazzCash Number</label>
              <input type="text" name="jazzcash_number" class="form-control" value="<?= sanitize($s['jazzcash_number'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>EasyPaisa Number</label>
              <input type="text" name="easypaisa_number" class="form-control" value="<?= sanitize($s['easypaisa_number'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Bank Name</label>
              <input type="text" name="bank_name" class="form-control" value="<?= sanitize($s['bank_name'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Bank Account Number</label>
              <input type="text" name="bank_account" class="form-control" value="<?= sanitize($s['bank_account'] ?? '') ?>">
            </div>
            <div class="form-group" style="grid-column:1/-1;">
              <label>USDT TRC20 Wallet Address</label>
              <input type="text" name="usdt_wallet" class="form-control" value="<?= sanitize($s['usdt_wallet'] ?? '') ?>" placeholder="TRC20 wallet address">
            </div>
          </div>
        </div>

      </div>
      <div style="margin-top:16px;">
        <button type="submit" class="btn btn-primary" style="width:auto;padding:10px 32px;">Save Settings</button>
      </div>
    </form>

  </div>
</div>
</div>
<script src="/assets/js/admin.js"></script>
<script>
function updateFeeLabel(type) {
    var lbl = document.getElementById('fee-amount-label');
    if (lbl) lbl.textContent = type === 'percent' ? 'Fee Percentage (%)' : 'Fee Amount (Rs)';
}
</script>
</body>
</html>
