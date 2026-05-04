<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = sanitizeInput($_POST['action'] ?? '');

    if ($action === 'add') {
        $message  = sanitizeInput($_POST['message'] ?? '');
        $timerEnd = sanitizeInput($_POST['timer_end'] ?? '');
        $active   = !empty($_POST['active']);

        if (!$message) {
            $error = 'Offer message is required.';
        } else {
            $posterUrl = '';
            if (!empty($_FILES['poster']['name'])) {
                $uDir = UPLOADS_PATH . '/offers';
                if (!is_dir($uDir)) mkdir($uDir, 0755, true);
                $v = validateImageUpload($_FILES['poster']);
                if (!$v['ok']) {
                    $error = $v['msg'];
                } else {
                    $ext       = pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION);
                    $fname     = 'offer_' . generateCode(10) . '.' . strtolower($ext);
                    move_uploaded_file($_FILES['poster']['tmp_name'], $uDir . '/' . $fname);
                    $posterUrl = '/uploads/offers/' . $fname;
                }
            }

            if (!$error) {
                $offers   = readJson('offers');
                $offers[] = [
                    'id'         => generateId(),
                    'message'    => $message,
                    'timer_end'  => $timerEnd,
                    'poster_url' => $posterUrl,
                    'active'     => $active,
                    'created_at' => date('Y-m-d H:i:s'),
                ];
                writeJson('offers', $offers);
                $success = 'Offer added successfully.';
            }
        }

    } elseif ($action === 'toggle') {
        $offerId = sanitizeInput($_POST['offer_id'] ?? '');
        $offers  = readJson('offers');
        foreach ($offers as &$o) {
            if ($o['id'] === $offerId) {
                $o['active'] = !($o['active'] ?? false);
                break;
            }
        }
        unset($o);
        writeJson('offers', $offers);
        $success = 'Offer status updated.';

    } elseif ($action === 'delete') {
        $offerId = sanitizeInput($_POST['offer_id'] ?? '');
        $offers  = array_values(array_filter(readJson('offers'), fn($o) => $o['id'] !== $offerId));
        writeJson('offers', $offers);
        $success = 'Offer deleted.';
    }
}

$offers = array_reverse(readJson('offers'));
$showForm = !empty($_GET['add']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Offers – Admin</title>
<link rel="stylesheet" href="/assets/css/admin.css">
<meta name="csrf-token" content="<?= sanitize(generateCsrfToken()) ?>">
<style>
.offer-row-msg { max-width:260px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.offer-thumb { width:64px; height:40px; object-fit:cover; border-radius:6px; border:1px solid rgba(255,255,255,.08); }
.add-form { background:var(--admin-card); border:1px solid var(--admin-border); border-radius:12px; padding:20px; margin-bottom:24px; }
</style>
</head>
<body>
<div class="admin-layout">
<?php include __DIR__ . '/partials/sidebar.php'; ?>
<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:10px;">
      <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
      <h1>Offers / Announcements</h1>
    </div>
    <div class="topbar-actions">
      <button class="btn btn-primary btn-sm" onclick="toggleForm()">+ Add New Offer</button>
    </div>
  </div>
  <div class="admin-content">

    <?php if ($error): ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>

    <!-- Add Offer Form -->
    <div class="add-form" id="add-form" style="display:<?= $showForm ? 'block' : 'none' ?>;">
      <h3 style="margin-bottom:16px;font-size:.95rem;">➕ New Offer</h3>
      <form method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="add">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
          <div class="form-group" style="grid-column:1/-1;">
            <label>Offer Message <span style="color:#f43f5e">*</span></label>
            <textarea name="message" class="form-control" rows="3" placeholder="Write your announcement or offer message here..." required></textarea>
            <div style="font-size:.72rem;color:var(--admin-muted);margin-top:4px;">Supports multi-line text. Shown to all logged-in users on their dashboard.</div>
          </div>
          <div class="form-group">
            <label>Countdown Timer End (optional)</label>
            <input type="datetime-local" name="timer_end" class="form-control">
            <div style="font-size:.72rem;color:var(--admin-muted);margin-top:4px;">Leave blank for no countdown timer.</div>
          </div>
          <div class="form-group">
            <label>Poster / Banner Image (optional)</label>
            <input type="file" name="poster" class="form-control" accept="image/*" onchange="previewPoster(this)">
            <img id="poster-preview" src="" alt="" style="margin-top:8px;max-width:200px;border-radius:8px;display:none;">
          </div>
          <div class="form-group" style="grid-column:1/-1;">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
              <input type="checkbox" name="active" checked style="width:16px;height:16px;">
              <span>Active immediately (visible on user dashboard)</span>
            </label>
          </div>
        </div>
        <div style="display:flex;gap:8px;margin-top:4px;">
          <button type="submit" class="btn btn-primary">Save Offer</button>
          <button type="button" class="btn btn-outline" onclick="toggleForm()">Cancel</button>
        </div>
      </form>
    </div>

    <!-- Offers Table -->
    <div class="admin-table-wrap">
      <div class="admin-table-header">
        <h3>All Offers (<?= count($offers) ?>)</h3>
        <span style="font-size:.78rem;color:var(--admin-muted);">Active offers appear on the user dashboard</span>
      </div>
      <table>
        <thead>
          <tr><th>#</th><th>Message</th><th>Timer End</th><th>Poster</th><th>Status</th><th>Created</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if (empty($offers)): ?>
          <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--admin-muted);">No offers yet. Click "Add New Offer" to create one.</td></tr>
          <?php else: foreach ($offers as $o): ?>
          <tr>
            <td style="color:var(--admin-muted);font-size:.78rem;"><?= substr($o['id'], 0, 8) ?>…</td>
            <td><div class="offer-row-msg"><?= sanitize($o['message']) ?></div></td>
            <td style="font-size:.78rem;">
              <?php if (!empty($o['timer_end'])): ?>
                <?= sanitize($o['timer_end']) ?>
              <?php else: ?>
                <span style="color:var(--admin-muted);">No timer</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if (!empty($o['poster_url'])): ?>
                <img src="<?= sanitize($o['poster_url']) ?>" class="offer-thumb" alt="">
              <?php else: ?>
                <span style="color:var(--admin-muted);font-size:.78rem;">—</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if (!empty($o['active'])): ?>
                <span class="badge badge-success">Active</span>
              <?php else: ?>
                <span class="badge badge-warning">Inactive</span>
              <?php endif; ?>
            </td>
            <td style="font-size:.78rem;color:var(--admin-muted);"><?= date('d M Y, H:i', strtotime($o['created_at'])) ?></td>
            <td>
              <div class="table-actions">
                <form method="POST" style="display:inline;">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="offer_id" value="<?= sanitize($o['id']) ?>">
                  <button type="submit" class="btn btn-outline btn-sm"><?= !empty($o['active']) ? 'Disable' : 'Enable' ?></button>
                </form>
                <form method="POST" style="display:inline;">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="offer_id" value="<?= sanitize($o['id']) ?>">
                  <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete this offer?')">Delete</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</div>
<script src="/assets/js/admin.js"></script>
<script>
function toggleForm() {
    var f = document.getElementById('add-form');
    f.style.display = f.style.display === 'none' ? 'block' : 'none';
}
function previewPoster(input) {
    var img = document.getElementById('poster-preview');
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) { img.src = e.target.result; img.style.display = 'block'; };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
</body>
</html>
