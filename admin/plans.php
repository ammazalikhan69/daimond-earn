<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $planId = sanitizeInput($_POST['plan_id'] ?? '');
    $plans  = getPlans();

    foreach ($plans as &$plan) {
        if ($plan['id'] === $planId) {
            $plan['offer_active']    = !empty($_POST['offer_active']);
            $plan['offer_text']      = sanitizeInput($_POST['offer_text'] ?? '');
            $plan['offer_timer']     = sanitizeInput($_POST['offer_timer'] ?? '');
            $plan['actual_price']    = max(0, (float)($_POST['actual_price'] ?? 0));
            $plan['discount_percent']= max(0, min(99, (float)($_POST['discount_percent'] ?? 0)));

            if (!empty($_FILES['offer_image']['name'])) {
                $uDir = UPLOADS_PATH . '/plans';
                if (!is_dir($uDir)) mkdir($uDir, 0755, true);
                $v = validateImageUpload($_FILES['offer_image']);
                if (!$v['ok']) {
                    $error = $v['msg'];
                } else {
                    $ext   = pathinfo($_FILES['offer_image']['name'], PATHINFO_EXTENSION);
                    $fname = 'plan_' . $planId . '_' . generateCode(6) . '.' . strtolower($ext);
                    move_uploaded_file($_FILES['offer_image']['tmp_name'], $uDir . '/' . $fname);
                    $plan['offer_image'] = '/uploads/plans/' . $fname;
                }
            }
            break;
        }
    }
    unset($plan);

    if (!$error) {
        savePlans($plans);
        $success = 'Plan offer settings saved.';
    }
}

$plans = getPlans();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Plans – Admin</title>
<link rel="stylesheet" href="/assets/css/admin.css">
<meta name="csrf-token" content="<?= sanitize(generateCsrfToken()) ?>">
<style>
.plan-admin-card {
    background: var(--admin-card);
    border: 1px solid var(--admin-border);
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
}
.plan-admin-card.offer-on { border-color: rgba(245,158,11,.4); }
.plan-name-row {
    display: flex; align-items: center; gap: 10px;
    margin-bottom: 16px;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--admin-border);
}
.plan-emoji { font-size: 1.5rem; }
.plan-offer-badge {
    display: inline-block; font-size: .68rem; font-weight: 700;
    padding: 2px 8px; border-radius: 99px;
    background: rgba(245,158,11,.15); color: #f59e0b;
    border: 1px solid rgba(245,158,11,.3);
}
.plan-price-tag { font-size: 1.1rem; font-weight: 800; margin-left: auto; }
.offer-thumb { width: 72px; height: 48px; object-fit: cover; border-radius: 6px; border: 1px solid var(--admin-border); margin-top: 6px; }
</style>
</head>
<body>
<div class="admin-layout">
<?php include __DIR__ . '/partials/sidebar.php'; ?>
<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:10px;">
      <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
      <h1>Membership Plans</h1>
    </div>
  </div>
  <div class="admin-content">

    <?php if ($error): ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>

    <div style="background:rgba(37,99,235,.08);border:1px solid rgba(37,99,235,.2);border-radius:10px;padding:12px 16px;margin-bottom:20px;font-size:.82rem;color:var(--admin-muted);">
      💡 Per-plan offers (discount badge, offer text, countdown timer, offer image) are shown on the user's <strong>Plans page</strong>. Enable an offer to display it to users.
    </div>

    <?php foreach ($plans as $plan):
        $hasOffer = !empty($plan['offer_active']);
    ?>
    <div class="plan-admin-card <?= $hasOffer ? 'offer-on' : '' ?>">
      <div class="plan-name-row">
        <span class="plan-emoji"><?= $plan['emoji'] ?></span>
        <div>
          <strong style="font-size:1rem;"><?= sanitize($plan['name']) ?> Plan</strong>
          <?php if ($hasOffer): ?>
          <span class="plan-offer-badge">🔥 Offer Active</span>
          <?php endif; ?>
        </div>
        <span class="plan-price-tag" style="color:<?= $plan['price'] > 0 ? '#f59e0b' : '#22c55e' ?>;">
          <?= $plan['price'] > 0 ? 'Rs ' . number_format($plan['price']) : 'Free' ?>
        </span>
      </div>

      <form method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="plan_id" value="<?= sanitize($plan['id']) ?>">

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">

          <div class="form-group" style="grid-column:1/-1;">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:.85rem;">
              <input type="checkbox" name="offer_active" <?= !empty($plan['offer_active']) ? 'checked' : '' ?> style="width:16px;height:16px;">
              <span><strong>Enable Offer</strong> — display offer details to users on this plan</span>
            </label>
          </div>

          <div class="form-group">
            <label style="font-size:.8rem;">Offer Label Text</label>
            <input type="text" name="offer_text" class="form-control" value="<?= sanitize($plan['offer_text'] ?? '') ?>" placeholder="e.g. Limited Time: 30% OFF!">
            <div style="font-size:.7rem;color:var(--admin-muted);margin-top:3px;">Shown as a yellow banner under the plan card.</div>
          </div>

          <div class="form-group">
            <label style="font-size:.8rem;">Offer Countdown Timer End</label>
            <input type="datetime-local" name="offer_timer" class="form-control" value="<?= sanitize($plan['offer_timer'] ?? '') ?>">
            <div style="font-size:.7rem;color:var(--admin-muted);margin-top:3px;">Leave blank for no countdown.</div>
          </div>

          <div class="form-group">
            <label style="font-size:.8rem;">Original / Actual Price (Rs) — for strikethrough</label>
            <input type="number" name="actual_price" class="form-control" value="<?= (float)($plan['actual_price'] ?? 0) ?>" min="0" step="1" placeholder="0 = no strikethrough">
            <div style="font-size:.7rem;color:var(--admin-muted);margin-top:3px;">Set higher than plan price to show original price crossed out.</div>
          </div>

          <div class="form-group">
            <label style="font-size:.8rem;">Discount Percentage (%)</label>
            <input type="number" name="discount_percent" class="form-control" value="<?= (float)($plan['discount_percent'] ?? 0) ?>" min="0" max="99" step="1" placeholder="e.g. 30">
            <div style="font-size:.7rem;color:var(--admin-muted);margin-top:3px;">Shows a "X% OFF" badge on the plan card.</div>
          </div>

          <div class="form-group" style="grid-column:1/-1;">
            <label style="font-size:.8rem;">Offer Image / Banner (optional)</label>
            <?php if (!empty($plan['offer_image'])): ?>
            <div style="margin-bottom:8px;">
              <img src="<?= sanitize($plan['offer_image']) ?>" class="offer-thumb" alt="Current offer image">
              <span style="font-size:.72rem;color:var(--admin-muted);margin-left:8px;">Current image — upload new to replace</span>
            </div>
            <?php endif; ?>
            <input type="file" name="offer_image" class="form-control" accept="image/*" onchange="previewImg(this,'prev-<?= sanitize($plan['id']) ?>')">
            <img id="prev-<?= sanitize($plan['id']) ?>" src="" alt="" style="margin-top:8px;max-width:160px;border-radius:6px;display:none;">
          </div>

        </div>
        <div style="margin-top:8px;">
          <button type="submit" class="btn btn-primary btn-sm">Save <?= sanitize($plan['name']) ?> Offer</button>
        </div>
      </form>
    </div>
    <?php endforeach; ?>

  </div>
</div>
</div>
<script src="/assets/js/admin.js"></script>
<script>
function previewImg(input, previewId) {
    var img = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        var r = new FileReader();
        r.onload = function(e) { img.src = e.target.result; img.style.display = 'block'; };
        r.readAsDataURL(input.files[0]);
    }
}
</script>
</body>
</html>
