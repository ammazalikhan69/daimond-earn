<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/payment_helpers.php';
requireAdmin();

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action  = sanitizeInput($_POST['action'] ?? '');
    $methods = readJson('payment_methods');

    if ($action === 'add' || $action === 'edit') {
        $pmId    = sanitizeInput($_POST['pm_id'] ?? '');
        $name    = sanitizeInput($_POST['name']  ?? '');
        $type    = sanitizeInput($_POST['type']  ?? 'mobile_wallet');
        $account = sanitizeInput($_POST['account'] ?? '');
        $logo    = sanitizeInput($_POST['logo_type'] ?? 'custom');
        $color   = sanitizeInput($_POST['color'] ?? '#2563eb');
        $currency    = sanitizeInput($_POST['currency'] ?? 'PKR');
        $rate        = max(0, (float)($_POST['rate'] ?? 1));
        $min_amount  = max(0, (float)($_POST['min_amount'] ?? 0));
        $max_amount  = max(0, (float)($_POST['max_amount'] ?? 0));
        $fixed_ch    = max(0, (float)($_POST['fixed_charge'] ?? 0));
        $pct_ch      = max(0, (float)($_POST['percent_charge'] ?? 0));
        $unic_name   = sanitizeInput($_POST['unic_form_name'] ?? 'Transaction ID');
        $instr_raw   = $_POST['instructions_html'] ?? '';
        $instr_html  = strip_tags($instr_raw, '<b><i><u><strong><em><span><br><p><div>');
        $extra_raw   = $_POST['extra_fields_json'] ?? '[]';
        $extra_arr   = json_decode($extra_raw, true) ?: [];
        $extra_fields = array_values(array_map(fn($f) => [
            'label'    => sanitizeInput($f['label'] ?? ''),
            'required' => !empty($f['required']),
        ], array_filter($extra_arr, fn($f) => !empty(trim($f['label'] ?? '')))));
        $enabled = isset($_POST['enabled']);

        if (!$name) { $error = 'Gateway Name is required.'; }
        else {
            $validTypes = ['mobile_wallet','bank','crypto','other'];
            if (!in_array($type, $validTypes)) $type = 'other';
            $presets = array_keys(pmPresets());
            if (!in_array($logo, $presets)) $logo = 'custom';

            /* Logo image upload */
            $logoImage = sanitizeInput($_POST['existing_logo_image'] ?? '');
            if (!empty($_FILES['logo_image']['name'])) {
                $up = handleLogoUpload($_FILES['logo_image']);
                if (!$up['ok']) { $error = $up['msg']; }
                else { $logoImage = $up['path']; $logo = 'uploaded'; }
            }

            /* QR code upload */
            $qrCode = sanitizeInput($_POST['existing_qr_code'] ?? '');
            if (!$error && !empty($_FILES['qr_code']['name'])) {
                $qup = handleQrUpload($_FILES['qr_code']);
                if (!$qup['ok']) { $error = $qup['msg']; }
                else { $qrCode = $qup['path']; }
            }

            if (!$error) {
                $record = [
                    'name'          => $name,
                    'type'          => $type,
                    'account'       => $account,
                    'logo_type'     => $logo,
                    'logo_image'    => $logoImage,
                    'color'         => $color,
                    'currency'      => $currency,
                    'rate'          => $rate,
                    'min_amount'    => $min_amount,
                    'max_amount'    => $max_amount,
                    'fixed_charge'  => $fixed_ch,
                    'percent_charge'=> $pct_ch,
                    'qr_code'       => $qrCode,
                    'instructions'  => strip_tags($instr_html),
                    'instructions_html' => $instr_html,
                    'unic_form_name'=> $unic_name,
                    'extra_fields'  => $extra_fields,
                    'enabled'       => $enabled,
                ];

                if ($action === 'add') {
                    $maxOrder = empty($methods) ? 0 : (max(array_column($methods, 'order')) + 1);
                    $methods[] = array_merge($record, [
                        'id'         => 'pm_' . generateCode(8),
                        'order'      => $maxOrder,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                    $success = 'Payment method "' . $name . '" added.';
                } else {
                    foreach ($methods as &$m) {
                        if ($m['id'] === $pmId) {
                            foreach ($record as $k => $v) $m[$k] = $v;
                            break;
                        }
                    }
                    unset($m);
                    $success = 'Payment method "' . $name . '" updated.';
                }
                writeJson('payment_methods', $methods);
            }
        }

    } elseif ($action === 'delete') {
        $pmId    = sanitizeInput($_POST['pm_id'] ?? '');
        $methods = array_values(array_filter($methods, fn($m) => $m['id'] !== $pmId));
        writeJson('payment_methods', $methods);
        $success = 'Payment method deleted.';

    } elseif ($action === 'toggle') {
        $pmId = sanitizeInput($_POST['pm_id'] ?? '');
        foreach ($methods as &$m) {
            if ($m['id'] === $pmId) { $m['enabled'] = !($m['enabled'] ?? true); break; }
        }
        unset($m);
        writeJson('payment_methods', $methods);
        redirect('/admin/payment_methods.php');

    } elseif ($action === 'move') {
        $pmId = sanitizeInput($_POST['pm_id'] ?? '');
        $dir  = sanitizeInput($_POST['dir']   ?? '');
        usort($methods, fn($a,$b) => ($a['order']??0) <=> ($b['order']??0));
        $idx = null;
        foreach ($methods as $i => $m) { if ($m['id'] === $pmId) { $idx = $i; break; } }
        if ($idx !== null) {
            $swapIdx = $dir === 'up' ? $idx - 1 : $idx + 1;
            if (isset($methods[$swapIdx])) {
                [$methods[$idx]['order'], $methods[$swapIdx]['order']] =
                    [$methods[$swapIdx]['order'], $methods[$idx]['order']];
            }
        }
        writeJson('payment_methods', $methods);
        redirect('/admin/payment_methods.php');
    }
}

$methods = readJson('payment_methods');
usort($methods, fn($a,$b) => ($a['order']??0) <=> ($b['order']??0));
$presets = pmPresets();

$editData = null;
if (isset($_GET['edit'])) {
    foreach ($methods as $m) {
        if ($m['id'] === $_GET['edit']) { $editData = $m; break; }
    }
}
$showForm = $editData || $error || isset($_GET['add']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Payment Methods – Admin</title>
<link rel="stylesheet" href="/assets/css/admin.css">
<meta name="csrf-token" content="<?= sanitize(generateCsrfToken()) ?>">
<style>
/* Cards grid */
.pm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;margin-bottom:28px;}
.pm-card{background:var(--admin-card);border:1px solid var(--admin-border);border-radius:14px;padding:18px;display:flex;flex-direction:column;gap:14px;transition:box-shadow .2s;}
.pm-card:hover{box-shadow:0 4px 20px rgba(0,0,0,.3)}
.pm-card-header{display:flex;align-items:center;gap:12px}
.pm-card-info{flex:1;min-width:0}
.pm-card-name{font-size:.95rem;font-weight:700;color:var(--admin-text)}
.pm-card-type{font-size:.72rem;color:var(--admin-muted);margin-top:2px;text-transform:uppercase;letter-spacing:.5px}
.pm-card-account{background:rgba(255,255,255,.05);border-radius:8px;padding:10px 12px;font-size:.82rem;font-family:monospace;color:var(--admin-accent-cyan);word-break:break-all;min-height:32px;border:1px solid rgba(255,255,255,.07);}
.pm-card-account.empty{color:var(--admin-muted);font-family:inherit;font-style:italic}
.pm-card-actions{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.pm-status{display:inline-flex;align-items:center;gap:5px;font-size:.7rem;font-weight:600;padding:3px 9px;border-radius:20px;}
.pm-status.on{background:rgba(16,185,129,.15);color:var(--admin-success)}
.pm-status.off{background:rgba(239,68,68,.12);color:var(--admin-danger)}

/* Form panel */
.pm-form-panel{background:var(--admin-card);border:1px solid var(--admin-border);border-radius:14px;margin-bottom:28px;overflow:hidden;}
.pm-form-header{padding:18px 24px;border-bottom:1px solid var(--admin-border);display:flex;align-items:center;gap:10px;}
.pm-form-header h3{font-size:1rem;font-weight:700;margin:0;}
.pm-form-body{padding:24px;}

/* Section blocks */
.pm-section{border-radius:10px;margin-bottom:16px;overflow:hidden;}
.pm-section-head{padding:12px 16px;font-size:.85rem;font-weight:700;letter-spacing:.3px;background:linear-gradient(90deg,#4f46e5,#6366f1);color:#fff;}
.pm-section-body{background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.07);border-top:none;padding:16px;}

/* Big logo upload box */
.logo-big-box{
  width:100%;aspect-ratio:1/1;max-width:220px;margin:0 auto 16px;
  border:2px dashed rgba(99,102,241,.4);border-radius:14px;
  background:rgba(99,102,241,.05);display:flex;align-items:center;justify-content:center;
  cursor:pointer;position:relative;overflow:hidden;transition:all .2s;
}
.logo-big-box:hover{border-color:#6366f1;background:rgba(99,102,241,.12)}
.logo-big-box input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;}
.logo-big-box img{width:100%;height:100%;object-fit:contain;padding:8px;border-radius:14px;}
.logo-big-placeholder{text-align:center;color:rgba(255,255,255,.25);pointer-events:none;}
.logo-big-placeholder span{display:block;font-size:.75rem;margin-top:6px;}
.logo-big-edit-btn{position:absolute;bottom:10px;right:10px;width:32px;height:32px;border-radius:50%;background:#6366f1;display:flex;align-items:center;justify-content:center;pointer-events:none;}

/* Field with badge */
.field-with-badge{display:flex;align-items:center;gap:0;}
.field-with-badge input{flex:1;border-radius:8px 0 0 8px!important;}
.field-badge{background:rgba(99,102,241,.25);color:#a5b4fc;font-size:.78rem;font-weight:600;padding:0 12px;height:44px;display:flex;align-items:center;border-radius:0 8px 8px 0;border:1px solid rgba(255,255,255,.1);border-left:none;white-space:nowrap;}

/* QR upload */
.qr-upload-box{
  width:160px;height:160px;border:2px dashed rgba(99,102,241,.35);border-radius:12px;
  background:rgba(99,102,241,.04);display:flex;align-items:center;justify-content:center;
  cursor:pointer;position:relative;overflow:hidden;transition:all .2s;margin:0 auto;
}
.qr-upload-box:hover{border-color:#6366f1;background:rgba(99,102,241,.1)}
.qr-upload-box input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;}
.qr-upload-box img{width:100%;height:100%;object-fit:contain;padding:4px;}
.qr-placeholder{text-align:center;color:rgba(255,255,255,.25);font-size:.75rem;pointer-events:none;}
.qr-edit-btn{position:absolute;bottom:8px;right:8px;width:28px;height:28px;border-radius:50%;background:#6366f1;display:flex;align-items:center;justify-content:center;pointer-events:none;}

/* Rich text toolbar */
.rte-toolbar{display:flex;align-items:center;gap:4px;padding:8px 10px;background:rgba(255,255,255,.06);border-radius:8px 8px 0 0;border:1px solid rgba(255,255,255,.1);flex-wrap:wrap;}
.rte-btn{width:30px;height:28px;border:1px solid rgba(255,255,255,.15);border-radius:5px;background:rgba(255,255,255,.06);color:var(--admin-text);cursor:pointer;font-size:.82rem;font-weight:700;display:flex;align-items:center;justify-content:center;transition:all .15s;}
.rte-btn:hover{background:rgba(99,102,241,.25);border-color:#6366f1;}
.rte-btn.active{background:rgba(99,102,241,.35);border-color:#6366f1;color:#a5b4fc;}
.rte-select{height:28px;padding:0 8px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.15);border-radius:5px;color:var(--admin-text);font-size:.75rem;cursor:pointer;}
.rte-select option{background:#1e2533;color:#fff;}
.rte-divider{width:1px;height:20px;background:rgba(255,255,255,.12);margin:0 2px;}
.rte-content{min-height:100px;padding:10px 12px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.1);border-top:none;border-radius:0 0 8px 8px;color:var(--admin-text);font-size:.85rem;line-height:1.6;outline:none;resize:vertical;overflow:auto;}
.rte-content:focus{border-color:rgba(99,102,241,.5);}

/* Extra fields */
.extra-field-row{display:flex;align-items:center;gap:8px;margin-bottom:8px;background:rgba(255,255,255,.04);border-radius:8px;padding:8px 12px;border:1px solid rgba(255,255,255,.07);}
.extra-field-row input[type=text]{flex:1;background:transparent;border:none;color:var(--admin-text);font-size:.85rem;outline:none;}
.ef-remove{width:24px;height:24px;border-radius:50%;background:rgba(239,68,68,.15);border:none;color:#f87171;cursor:pointer;font-size:1rem;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.ef-remove:hover{background:rgba(239,68,68,.3);}

/* Logo preset grid (compact) */
.logo-preset-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(72px,1fr));gap:6px;margin-top:8px;}
.logo-opt{display:flex;flex-direction:column;align-items:center;gap:5px;padding:8px 4px;border-radius:8px;cursor:pointer;border:2px solid transparent;background:rgba(255,255,255,.04);transition:all .15s;}
.logo-opt:hover{background:rgba(255,255,255,.08)}
.logo-opt.selected{border-color:#6366f1;background:rgba(99,102,241,.15)}
.logo-opt-label{font-size:.6rem;color:var(--admin-muted);text-align:center;line-height:1.2}
</style>
</head>
<body>
<div class="admin-layout">
<?php include __DIR__ . '/partials/sidebar.php'; ?>
<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:10px;">
      <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
      <h1>Payment Methods</h1>
    </div>
    <div class="topbar-actions">
      <button class="btn btn-primary btn-sm" onclick="toggleAddForm()">+ Add Method</button>
    </div>
  </div>
  <div class="admin-content">

    <?php if ($error):   ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>

    <!-- ══ ADD / EDIT FORM ══════════════════════════════════════════════════ -->
    <div class="pm-form-panel" id="pm-form-panel" style="<?= $showForm ? '' : 'display:none' ?>">
      <div class="pm-form-header">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18" stroke-linecap="round" stroke-linejoin="round" style="color:#6366f1"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
        <h3><?= $editData ? 'Edit Payment Method' : 'Add New Payment Method' ?></h3>
      </div>
      <div class="pm-form-body">
      <form method="POST" enctype="multipart/form-data" id="pm-form">
        <?= csrfField() ?>
        <input type="hidden" name="action"               value="<?= $editData ? 'edit' : 'add' ?>">
        <input type="hidden" name="logo_type"            id="logo_type_input" value="<?= sanitize($editData['logo_type'] ?? 'custom') ?>">
        <input type="hidden" name="existing_logo_image"  value="<?= sanitize($editData['logo_image'] ?? '') ?>">
        <input type="hidden" name="existing_qr_code"     value="<?= sanitize($editData['qr_code'] ?? '') ?>">
        <input type="hidden" name="instructions_html"    id="instructions_html_input" value="<?= sanitize($editData['instructions_html'] ?? $editData['instructions'] ?? '') ?>">
        <input type="hidden" name="extra_fields_json"    id="extra_fields_json" value="<?= sanitize(json_encode($editData['extra_fields'] ?? [])) ?>">
        <?php if ($editData): ?>
        <input type="hidden" name="pm_id" value="<?= sanitize($editData['id']) ?>">
        <?php endif; ?>

        <!-- LOGO UPLOAD -->
        <div style="text-align:center;margin-bottom:20px;">
          <div class="logo-big-box" id="logo-big-box">
            <input type="file" name="logo_image" accept="image/*" id="logo-file-input" onchange="previewLogoBig(this)">
            <?php
              $hasLogo = false;
              if (!empty($editData['logo_image']) && file_exists(UPLOADS_PATH . '/' . $editData['logo_image'])):
                $hasLogo = true;
            ?>
            <img src="/uploads/<?= sanitize($editData['logo_image']) ?>" id="logo-big-img" alt="Logo">
            <?php elseif (!empty($editData['logo_type']) && $editData['logo_type'] !== 'custom'): ?>
              <div id="logo-big-preset-preview" style="display:flex;flex-direction:column;align-items:center;gap:6px;pointer-events:none;">
                <?= pmLogoHtml($editData['logo_type'] ?? 'custom', $editData['name'] ?? '', $editData['color'] ?? '#6366f1', 64) ?>
                <span style="font-size:.7rem;color:rgba(255,255,255,.4);">Selected preset</span>
              </div>
            <?php else: ?>
            <div class="logo-big-placeholder" id="logo-big-placeholder">
              <svg viewBox="0 0 48 48" fill="none" width="48" height="48"><rect x="4" y="8" width="40" height="32" rx="4" stroke="rgba(255,255,255,.2)" stroke-width="2"/><path d="M4 32l10-10 8 8 8-12 14 14" stroke="rgba(255,255,255,.2)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="16" cy="20" r="4" stroke="rgba(255,255,255,.2)" stroke-width="2"/></svg>
              <span>500 × 500</span>
            </div>
            <?php endif; ?>
            <div class="logo-big-edit-btn">
              <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" width="14" height="14"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            </div>
          </div>
          <div style="font-size:.72rem;color:var(--admin-muted);margin-top:4px;">Click to upload logo image (PNG/JPG/WebP)</div>
        </div>

        <!-- Gateway Name + Type -->
        <div class="form-group">
          <label>Gateway Name <span style="color:#f87171">*</span></label>
          <input type="text" name="name" class="form-control" value="<?= sanitize($editData['name'] ?? '') ?>" placeholder="e.g. JazzCash, EasyPaisa" required>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;">
          <div class="form-group" style="margin:0">
            <label>Currency <span style="color:#f87171">*</span></label>
            <input type="text" name="currency" class="form-control" value="<?= sanitize($editData['currency'] ?? 'PKR') ?>" placeholder="PKR">
          </div>
          <div class="form-group" style="margin:0">
            <label>Rate</label>
            <div class="field-with-badge">
              <input type="number" name="rate" class="form-control" value="<?= htmlspecialchars($editData['rate'] ?? '1') ?>" min="0" step="0.0001" placeholder="1">
              <div class="field-badge" style="font-size:.7rem;">= 1 <?= sanitize($editData['currency'] ?? 'PKR') ?></div>
            </div>
          </div>
        </div>

        <!-- Account -->
        <div class="form-group">
          <label>Account Number / Wallet Address</label>
          <input type="text" name="account" class="form-control" value="<?= sanitize($editData['account'] ?? '') ?>" placeholder="e.g. 0300-0000000 or TRC20 wallet address">
        </div>

        <!-- Range -->
        <div class="pm-section">
          <div class="pm-section-head">Range</div>
          <div class="pm-section-body">
            <div class="form-group" style="margin-bottom:12px;">
              <label>Minimum Amount <span style="color:#f87171">*</span></label>
              <div class="field-with-badge">
                <input type="number" name="min_amount" class="form-control" value="<?= htmlspecialchars($editData['min_amount'] ?? '100') ?>" min="0" step="1" placeholder="100">
                <div class="field-badge"><?= sanitize($editData['currency'] ?? 'PKR') ?></div>
              </div>
            </div>
            <div class="form-group" style="margin:0;">
              <label>Maximum Amount <span style="color:#f87171">*</span></label>
              <div class="field-with-badge">
                <input type="number" name="max_amount" class="form-control" value="<?= htmlspecialchars($editData['max_amount'] ?? '50000') ?>" min="0" step="1" placeholder="50000">
                <div class="field-badge"><?= sanitize($editData['currency'] ?? 'PKR') ?></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Charges -->
        <div class="pm-section">
          <div class="pm-section-head">Charges</div>
          <div class="pm-section-body">
            <div class="form-group" style="margin-bottom:12px;">
              <label>Fixed Charge <span style="color:#f87171">*</span></label>
              <div class="field-with-badge">
                <input type="number" name="fixed_charge" class="form-control" value="<?= htmlspecialchars($editData['fixed_charge'] ?? '0') ?>" min="0" step="0.01" placeholder="0">
                <div class="field-badge"><?= sanitize($editData['currency'] ?? 'PKR') ?></div>
              </div>
            </div>
            <div class="form-group" style="margin:0;">
              <label>Percent Charge <span style="color:#f87171">*</span></label>
              <div class="field-with-badge">
                <input type="number" name="percent_charge" class="form-control" value="<?= htmlspecialchars($editData['percent_charge'] ?? '0') ?>" min="0" max="100" step="0.01" placeholder="0">
                <div class="field-badge">%</div>
              </div>
            </div>
          </div>
        </div>

        <!-- QR Code -->
        <div class="pm-section">
          <div class="pm-section-head">Payment QR Code <span style="font-weight:400;opacity:.7">(Optional)</span></div>
          <div class="pm-section-body" style="text-align:center;">
            <div style="font-size:.78rem;color:var(--admin-muted);margin-bottom:10px;text-align:left;">QR Code Image</div>
            <div class="qr-upload-box" id="qr-upload-box">
              <input type="file" name="qr_code" accept="image/*" onchange="previewQr(this)">
              <?php if (!empty($editData['qr_code']) && file_exists(UPLOADS_PATH . '/' . $editData['qr_code'])): ?>
              <img src="/uploads/<?= sanitize($editData['qr_code']) ?>" id="qr-preview-img" alt="QR Code">
              <?php else: ?>
              <div class="qr-placeholder" id="qr-placeholder">
                <svg viewBox="0 0 24 24" fill="none" width="36" height="36" style="margin:0 auto 6px;display:block;"><rect x="3" y="3" width="7" height="7" rx="1" stroke="rgba(255,255,255,.2)" stroke-width="1.5"/><rect x="14" y="3" width="7" height="7" rx="1" stroke="rgba(255,255,255,.2)" stroke-width="1.5"/><rect x="3" y="14" width="7" height="7" rx="1" stroke="rgba(255,255,255,.2)" stroke-width="1.5"/><path d="M14 14h.01M18 14h.01M14 18h.01M18 18h.01M14 18h4" stroke="rgba(255,255,255,.2)" stroke-width="1.5" stroke-linecap="round"/></svg>
                Upload QR<br>Code
              </div>
              <?php endif; ?>
              <div class="qr-edit-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" width="12" height="12"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
              </div>
            </div>
            <div style="font-size:.72rem;color:var(--admin-muted);margin-top:8px;">Users will see this QR code on the deposit page</div>
          </div>
        </div>

        <!-- Deposit Instruction -->
        <div class="pm-section">
          <div class="pm-section-head">Deposit Instruction</div>
          <div class="pm-section-body">
            <div class="form-group" style="margin:0;">
              <label style="margin-bottom:8px;display:block;">Instructions</label>
              <div class="rte-toolbar">
                <button type="button" class="rte-btn" onclick="rteCmd('bold')" title="Bold"><b>B</b></button>
                <button type="button" class="rte-btn" onclick="rteCmd('italic')" title="Italic"><i>I</i></button>
                <button type="button" class="rte-btn" onclick="rteCmd('underline')" title="Underline"><u>U</u></button>
                <div class="rte-divider"></div>
                <select class="rte-select" onchange="rteFontSize(this.value)" title="Font Size">
                  <option value="">Font Size...</option>
                  <option value="1">Small</option>
                  <option value="3">Normal</option>
                  <option value="5">Large</option>
                  <option value="7">X-Large</option>
                </select>
                <select class="rte-select" onchange="rteFontFamily(this.value)" title="Font Family">
                  <option value="">Font Family...</option>
                  <option value="Arial,sans-serif">Arial</option>
                  <option value="Georgia,serif">Georgia</option>
                  <option value="'Courier New',monospace">Courier New</option>
                  <option value="Verdana,sans-serif">Verdana</option>
                </select>
              </div>
              <div class="rte-content" id="rte-content" contenteditable="true"
                   oninput="syncRteToInput()"><?= $editData['instructions_html'] ?? $editData['instructions'] ?? '' ?></div>
            </div>
          </div>
        </div>

        <!-- Unic Form -->
        <div class="pm-section">
          <div class="pm-section-head">User Data Only Unic Form</div>
          <div class="pm-section-body">
            <div class="form-group" style="margin:0;">
              <label>Unic Form Name <span style="color:#f87171">*</span></label>
              <input type="text" name="unic_form_name" class="form-control"
                     value="<?= sanitize($editData['unic_form_name'] ?? 'Transaction ID') ?>"
                     placeholder="Transaction ID">
            </div>
          </div>
        </div>

        <!-- Extra User Data Fields -->
        <div class="pm-section">
          <div class="pm-section-head" style="display:flex;align-items:center;justify-content:space-between;">
            <span>User Data</span>
            <button type="button" onclick="addExtraField()" style="background:rgba(255,255,255,.15);border:none;color:#fff;font-size:.75rem;padding:4px 12px;border-radius:6px;cursor:pointer;font-weight:600;">+ Add New</button>
          </div>
          <div class="pm-section-body">
            <div id="extra-fields-list">
              <?php
              $ef = $editData['extra_fields'] ?? [];
              if (empty($ef)):
              ?>
              <div id="ef-empty" style="color:var(--admin-muted);font-size:.82rem;text-align:center;padding:10px 0;">No extra user data fields added</div>
              <?php else: foreach ($ef as $i => $f): ?>
              <div class="extra-field-row" id="ef-row-<?= $i ?>">
                <input type="checkbox" title="Required" <?= !empty($f['required']) ? 'checked' : '' ?> onchange="updateExtraFieldRequired(<?= $i ?>, this.checked)" style="margin-right:4px;accent-color:#6366f1;">
                <input type="text" value="<?= sanitize($f['label']) ?>" placeholder="Field label" onchange="updateExtraFieldLabel(<?= $i ?>, this.value)" oninput="updateExtraFieldLabel(<?= $i ?>, this.value)">
                <span style="font-size:.7rem;color:var(--admin-muted)">req.</span>
                <button type="button" class="ef-remove" onclick="removeExtraField(<?= $i ?>)">×</button>
              </div>
              <?php endforeach; endif; ?>
            </div>
          </div>
        </div>

        <!-- Logo Preset Picker + Options -->
        <div class="pm-section">
          <div class="pm-section-head">Logo Preset (optional — overridden by uploaded image)</div>
          <div class="pm-section-body">
            <div class="logo-preset-grid" id="logo-grid">
              <?php foreach ($presets as $key => $p): ?>
              <div class="logo-opt <?= ($editData['logo_type'] ?? 'custom') === $key ? 'selected' : '' ?>"
                   onclick="selectLogoPreset('<?= $key ?>', this)">
                <?= pmLogoHtml($key, $p['label'], '#666', 32) ?>
                <span class="logo-opt-label"><?= sanitize($p['label']) ?></span>
              </div>
              <?php endforeach; ?>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:14px;">
              <div class="form-group" style="margin:0">
                <label>Type</label>
                <select name="type" class="form-control">
                  <?php foreach(['mobile_wallet'=>'Mobile Wallet','bank'=>'Bank Transfer','crypto'=>'Cryptocurrency','other'=>'Other'] as $v=>$l): ?>
                  <option value="<?= $v ?>" <?= ($editData['type']??'mobile_wallet')===$v?'selected':'' ?>><?= $l ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group" style="margin:0">
                <label>Accent Color</label>
                <input type="color" name="color" class="form-control" value="<?= sanitize($editData['color'] ?? '#6366f1') ?>" style="height:44px;padding:4px 8px;cursor:pointer;">
              </div>
            </div>
          </div>
        </div>

        <!-- Enabled -->
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;">
          <label style="display:flex;align-items:center;gap:10px;cursor:pointer;margin:0;">
            <input type="checkbox" name="enabled" <?= ($editData['enabled'] ?? true) ? 'checked' : '' ?> style="width:18px;height:18px;accent-color:#6366f1;">
            <span>Enabled (visible to users)</span>
          </label>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;padding:14px;font-size:1rem;">
          <?= $editData ? 'Save Changes' : 'Submit' ?>
        </button>
        <div style="text-align:center;margin-top:10px;">
          <a href="/admin/payment_methods.php" style="color:var(--admin-muted);font-size:.82rem;">Cancel</a>
        </div>
      </form>
      </div>
    </div>

    <!-- ══ METHOD CARDS ══════════════════════════════════════════════════════ -->
    <?php if (empty($methods)): ?>
    <div style="text-align:center;padding:40px;color:var(--admin-muted);">
      No payment methods yet. Click <strong>+ Add Method</strong> to get started.
    </div>
    <?php else: ?>
    <div class="pm-grid">
      <?php foreach ($methods as $m): ?>
      <div class="pm-card">
        <div class="pm-card-header">
          <?= pmLogoHtml($m['logo_type'] ?? 'custom', $m['name'], $m['color'] ?? '#6366f1', 48, $m['logo_image'] ?? '') ?>
          <div class="pm-card-info">
            <div class="pm-card-name"><?= sanitize($m['name']) ?></div>
            <div class="pm-card-type"><?= sanitize(pmTypeLabel($m['type'] ?? 'other')) ?></div>
            <?php if (!empty($m['currency'])): ?>
            <div style="font-size:.68rem;color:var(--admin-muted);"><?= sanitize($m['currency']) ?> · Min <?= sanitize((string)($m['min_amount'] ?? 0)) ?> · Max <?= sanitize((string)($m['max_amount'] ?? 0)) ?></div>
            <?php endif; ?>
          </div>
          <span class="pm-status <?= ($m['enabled']??true) ? 'on' : 'off' ?>">
            <?= ($m['enabled']??true) ? '● On' : '○ Off' ?>
          </span>
        </div>
        <div class="pm-card-account <?= empty($m['account']) ? 'empty' : '' ?>">
          <?= empty($m['account']) ? 'No account set' : sanitize($m['account']) ?>
        </div>
        <?php if (!empty($m['instructions'])): ?>
        <div style="font-size:.75rem;color:var(--admin-muted);line-height:1.5;border-top:1px solid rgba(255,255,255,.05);padding-top:10px;">
          <?= sanitize($m['instructions']) ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($m['qr_code']) && file_exists(UPLOADS_PATH . '/' . $m['qr_code'])): ?>
        <div style="border-top:1px solid rgba(255,255,255,.05);padding-top:10px;text-align:center;">
          <img src="/uploads/<?= sanitize($m['qr_code']) ?>" alt="QR" style="width:80px;height:80px;object-fit:contain;border-radius:8px;background:#fff;padding:4px;">
        </div>
        <?php endif; ?>
        <div class="pm-card-actions">
          <a href="/admin/payment_methods.php?edit=<?= urlencode($m['id']) ?>" class="btn btn-outline btn-sm">✏️ Edit</a>
          <form method="POST" style="display:inline;">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="pm_id"  value="<?= sanitize($m['id']) ?>">
            <button type="submit" class="btn btn-sm <?= ($m['enabled']??true) ? 'btn-warning' : 'btn-success' ?>">
              <?= ($m['enabled']??true) ? '⏸ Disable' : '▶ Enable' ?>
            </button>
          </form>
          <div style="display:flex;gap:4px;">
            <form method="POST" style="display:inline;">
              <?= csrfField() ?><input type="hidden" name="action" value="move">
              <input type="hidden" name="pm_id" value="<?= sanitize($m['id']) ?>">
              <input type="hidden" name="dir" value="up">
              <button type="submit" class="btn btn-outline btn-sm" title="Move up">↑</button>
            </form>
            <form method="POST" style="display:inline;">
              <?= csrfField() ?><input type="hidden" name="action" value="move">
              <input type="hidden" name="pm_id" value="<?= sanitize($m['id']) ?>">
              <input type="hidden" name="dir" value="down">
              <button type="submit" class="btn btn-outline btn-sm" title="Move down">↓</button>
            </form>
          </div>
          <form method="POST" style="display:inline;margin-left:auto;">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="pm_id"  value="<?= sanitize($m['id']) ?>">
            <button type="submit" class="btn btn-danger btn-sm"
                    onclick="return confirm('Delete &quot;<?= sanitize($m['name']) ?>&quot;?')">
              🗑 Delete
            </button>
          </form>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

  </div>
</div>
</div>

<script src="/assets/js/admin.js"></script>
<script>
/* ── Extra fields state ────────────────────────────────────── */
let extraFields = <?= json_encode($editData['extra_fields'] ?? []) ?>;

function renderExtraFields() {
  const list = document.getElementById('extra-fields-list');
  if (extraFields.length === 0) {
    list.innerHTML = '<div id="ef-empty" style="color:var(--admin-muted);font-size:.82rem;text-align:center;padding:10px 0;">No extra user data fields added</div>';
  } else {
    list.innerHTML = extraFields.map((f, i) => `
      <div class="extra-field-row" id="ef-row-${i}">
        <input type="checkbox" title="Required" ${f.required?'checked':''} onchange="updateExtraFieldRequired(${i},this.checked)" style="margin-right:4px;accent-color:#6366f1;">
        <input type="text" value="${escHtml(f.label)}" placeholder="Field label" oninput="updateExtraFieldLabel(${i},this.value)">
        <span style="font-size:.7rem;color:rgba(255,255,255,.4)">req.</span>
        <button type="button" class="ef-remove" onclick="removeExtraField(${i})">×</button>
      </div>`).join('');
  }
  syncExtraJson();
}
function escHtml(s){ return (s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
function addExtraField(){ extraFields.push({label:'',required:false}); renderExtraFields(); }
function removeExtraField(i){ extraFields.splice(i,1); renderExtraFields(); }
function updateExtraFieldLabel(i,v){ extraFields[i].label=v; syncExtraJson(); }
function updateExtraFieldRequired(i,v){ extraFields[i].required=v; syncExtraJson(); }
function syncExtraJson(){ document.getElementById('extra_fields_json').value=JSON.stringify(extraFields); }

/* ── Logo ──────────────────────────────────────────────────── */
function toggleAddForm(){
  const p=document.getElementById('pm-form-panel');
  if(p) p.style.display = p.style.display==='none' ? '' : 'none';
}
function selectLogoPreset(key, el){
  document.querySelectorAll('.logo-opt').forEach(o=>o.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('logo_type_input').value=key;
}
function previewLogoBig(input){
  if(!input.files[0]) return;
  const url=URL.createObjectURL(input.files[0]);
  const box=document.getElementById('logo-big-box');
  let img=document.getElementById('logo-big-img');
  if(!img){ img=document.createElement('img'); img.id='logo-big-img'; img.style.cssText='width:100%;height:100%;object-fit:contain;padding:8px;'; box.appendChild(img); }
  img.src=url;
  const ph=document.getElementById('logo-big-placeholder');
  if(ph) ph.style.display='none';
  const pp=document.getElementById('logo-big-preset-preview');
  if(pp) pp.style.display='none';
  document.getElementById('logo_type_input').value='uploaded';
  document.querySelectorAll('.logo-opt').forEach(o=>o.classList.remove('selected'));
}

/* ── QR ────────────────────────────────────────────────────── */
function previewQr(input){
  if(!input.files[0]) return;
  const url=URL.createObjectURL(input.files[0]);
  const box=document.getElementById('qr-upload-box');
  let img=document.getElementById('qr-preview-img');
  if(!img){ img=document.createElement('img'); img.id='qr-preview-img'; img.style.cssText='width:100%;height:100%;object-fit:contain;padding:4px;'; box.appendChild(img); }
  img.src=url;
  const ph=document.getElementById('qr-placeholder');
  if(ph) ph.style.display='none';
}

/* ── Rich text editor ──────────────────────────────────────── */
function rteCmd(cmd){ document.getElementById('rte-content').focus(); document.execCommand(cmd,false,null); syncRteToInput(); }
function rteFontSize(v){ if(!v) return; document.getElementById('rte-content').focus(); document.execCommand('fontSize',false,v); syncRteToInput(); }
function rteFontFamily(v){ if(!v) return; document.getElementById('rte-content').focus(); document.execCommand('fontName',false,v); syncRteToInput(); }
function syncRteToInput(){ document.getElementById('instructions_html_input').value=document.getElementById('rte-content').innerHTML; }

/* sync before submit */
document.getElementById('pm-form').addEventListener('submit', function(){
  syncRteToInput();
  syncExtraJson();
});
</script>
</body>
</html>
