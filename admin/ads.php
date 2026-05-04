<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/payment_helpers.php';
requireAdmin();

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = sanitizeInput($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'edit') {
        $title  = sanitizeInput($_POST['title']  ?? '');
        $rawUrl = trim($_POST['url'] ?? '');
        $url    = ($rawUrl && filter_var($rawUrl, FILTER_VALIDATE_URL)) ? $rawUrl : '';
        $reward = (float)($_POST['reward'] ?? 0);
        $timer  = (int)($_POST['timer']  ?? 15);
        $status = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';

        if (!$title || $reward <= 0 || $timer < 5) {
            $error = 'Please fill all required fields correctly (timer min 5s, reward > 0).';
        } else {

            /* ── Handle media upload ── */
            $mediaPath = sanitizeInput($_POST['existing_media'] ?? '');
            $mediaType = sanitizeInput($_POST['existing_media_type'] ?? '');
            if (!empty($_FILES['ad_media']['name'])) {
                $upload = handleAdMediaUpload($_FILES['ad_media']);
                if (!$upload['ok']) {
                    $error = $upload['msg'];
                } else {
                    $mediaPath = $upload['path'];
                    $mediaType = $upload['type'];
                }
            }

            if (!$error) {
                $record = [
                    'title'      => $title,
                    'url'        => $url,
                    'reward'     => $reward,
                    'timer'      => $timer,
                    'status'     => $status,
                    'media_path' => $mediaPath,
                    'media_type' => $mediaType,
                ];

                if ($action === 'create') {
                    addRecord('ads', $record);
                    $success = 'Ad "' . $title . '" created.';
                } else {
                    $adId = sanitizeInput($_POST['ad_id'] ?? '');
                    updateById('ads', $adId, $record);
                    $success = 'Ad "' . $title . '" updated.';
                }
            }
        }

    } elseif ($action === 'delete') {
        deleteById('ads', sanitizeInput($_POST['ad_id'] ?? ''));
        $success = 'Ad deleted.';
    }
}

$ads  = readJson('ads');
$csrf = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ads Management – Admin</title>
<link rel="stylesheet" href="/assets/css/admin.css">
<meta name="csrf-token" content="<?= sanitize($csrf) ?>">
<style>
.ad-thumb{
  width:52px;height:52px;border-radius:10px;object-fit:cover;
  flex-shrink:0;border:1px solid rgba(255,255,255,.1);
}
.ad-thumb-video{
  width:52px;height:52px;border-radius:10px;object-fit:cover;
  flex-shrink:0;border:1px solid rgba(255,255,255,.1);
}
.media-preview-wrap{
  margin-top:8px;border-radius:10px;overflow:hidden;
  border:1px solid rgba(255,255,255,.1);background:rgba(0,0,0,.2);
  display:none;
}
.media-preview-wrap.show{display:block;}
.media-preview-wrap img,.media-preview-wrap video{
  max-height:180px;width:100%;object-fit:contain;display:block;
}
.upload-drop-zone{
  border:2px dashed rgba(37,99,235,.4);border-radius:12px;
  padding:20px;text-align:center;cursor:pointer;
  background:rgba(37,99,235,.04);transition:all .2s;
  position:relative;
}
.upload-drop-zone:hover,.upload-drop-zone.drag{
  border-color:var(--admin-accent);background:rgba(37,99,235,.1);
}
.upload-drop-zone input[type=file]{
  position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;
}
.upload-drop-label{font-size:.82rem;color:var(--admin-muted);pointer-events:none;}
.upload-drop-label strong{color:var(--admin-accent);}
</style>
</head>
<body>
<div class="admin-layout">
<?php include __DIR__ . '/partials/sidebar.php'; ?>
<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:10px;">
      <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
      <h1>Ads Management</h1>
    </div>
    <div class="topbar-actions">
      <button class="btn btn-primary btn-sm" onclick="openModal('create-ad-modal')">+ New Ad</button>
    </div>
  </div>
  <div class="admin-content">

    <?php if ($error):   ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>

    <div class="admin-table-wrap">
      <div class="admin-table-header">
        <h3>All Ads (<?= count($ads) ?>)</h3>
        <span style="font-size:.78rem;color:var(--admin-muted);">Ads can include an image or video thumbnail shown to users.</span>
      </div>
      <table>
        <thead>
          <tr><th style="width:60px;">Media</th><th>Title</th><th>URL</th><th>Reward</th><th>Timer</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php if (empty($ads)): ?>
          <tr><td colspan="7" style="text-align:center;padding:28px;color:var(--admin-muted);">No ads yet. Click <strong>+ New Ad</strong> to create one.</td></tr>
        <?php else: foreach ($ads as $ad): ?>
          <tr>
            <td>
              <?php if (!empty($ad['media_path']) && file_exists(UPLOADS_PATH . '/' . $ad['media_path'])): ?>
                <?php if (($ad['media_type'] ?? '') === 'video'): ?>
                  <video class="ad-thumb-video" src="/uploads/<?= sanitize($ad['media_path']) ?>" muted></video>
                <?php else: ?>
                  <img class="ad-thumb" src="/uploads/<?= sanitize($ad['media_path']) ?>" alt="Ad media">
                <?php endif; ?>
              <?php else: ?>
                <div style="width:52px;height:52px;border-radius:10px;background:rgba(255,255,255,.05);border:1px dashed rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;font-size:1.2rem;color:rgba(255,255,255,.2);">📺</div>
              <?php endif; ?>
            </td>
            <td><strong><?= sanitize($ad['title']) ?></strong></td>
            <td>
              <?php if (!empty($ad['url'])): ?>
              <a href="<?= sanitize($ad['url']) ?>" target="_blank" style="color:var(--admin-cyan);font-size:.78rem;word-break:break-all;"><?= sanitize(strlen($ad['url']) > 36 ? substr($ad['url'],0,36).'…' : $ad['url']) ?></a>
              <?php else: ?>
              <span style="font-size:.74rem;color:rgba(255,255,255,.3);font-style:italic;">In-page only</span>
              <?php endif; ?>
            </td>
            <td style="color:var(--admin-gold);">Rs <?= number_format($ad['reward']) ?></td>
            <td><?= (int)$ad['timer'] ?>s</td>
            <td><span class="badge <?= ($ad['status']??'')==='active'?'badge-success':'badge-warning' ?>"><?= sanitize($ad['status']??'') ?></span></td>
            <td>
              <div class="table-actions">
                <button class="btn btn-outline btn-sm" onclick="openEditAdModal(<?= htmlspecialchars(json_encode($ad), ENT_QUOTES) ?>)">✏️ Edit</button>
                <form method="POST" style="display:inline;">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="ad_id"  value="<?= sanitize($ad['id']) ?>">
                  <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete this ad?')">🗑 Delete</button>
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

<!-- ═══ Create Ad Modal ═══ -->
<div class="modal-backdrop" id="create-ad-modal">
  <div class="modal-box" style="max-width:560px;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
      <h3 style="margin:0;">➕ New Ad</h3>
      <button type="button" onclick="closeModal('create-ad-modal')" style="background:none;border:none;color:var(--admin-muted);font-size:1.3rem;cursor:pointer;">✕</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="create">

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="form-group" style="grid-column:1/-1;">
          <label>Ad Title <span style="color:var(--admin-danger)">*</span></label>
          <input type="text" name="title" class="form-control" placeholder="e.g. Earn Rs 10 — Watch this product video" required>
        </div>
        <div class="form-group" style="grid-column:1/-1;">
          <label>Destination URL <span style="color:var(--admin-muted);font-weight:400;">(optional — leave blank to show ad in-page only)</span></label>
          <input type="url" name="url" class="form-control" placeholder="https://example.com/ad-page  (optional)">
        </div>
        <div class="form-group">
          <label>Reward (Rs) <span style="color:var(--admin-danger)">*</span></label>
          <input type="number" name="reward" class="form-control" min="1" step="0.01" placeholder="10" required>
        </div>
        <div class="form-group">
          <label>Watch Timer (seconds, min 5)</label>
          <input type="number" name="timer" class="form-control" min="5" max="300" value="30" required>
        </div>
        <div class="form-group">
          <label>Status</label>
          <select name="status" class="form-control">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
        <div class="form-group" style="grid-column:1/-1;">
          <label>Ad Media <span style="color:var(--admin-muted);font-weight:400;">(image or video thumbnail — optional)</span></label>
          <div class="upload-drop-zone" id="create-drop">
            <input type="file" name="ad_media" accept="image/*,video/mp4,video/webm"
                   onchange="previewAdMedia(this,'create-preview')">
            <div class="upload-drop-label">
              <div style="font-size:1.6rem;margin-bottom:6px;">🖼️</div>
              <div>Drop image or video here, or <strong>click to browse</strong></div>
              <div style="font-size:.72rem;margin-top:4px;">JPEG · PNG · GIF · WebP · MP4 · WebM · max 20 MB</div>
            </div>
          </div>
          <div class="media-preview-wrap" id="create-preview"></div>
        </div>
      </div>

      <div class="modal-footer" style="margin-top:16px;">
        <button type="button" class="btn btn-outline" onclick="closeModal('create-ad-modal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Create Ad</button>
      </div>
    </form>
  </div>
</div>

<!-- ═══ Edit Ad Modal ═══ -->
<div class="modal-backdrop" id="edit-ad-modal">
  <div class="modal-box" style="max-width:560px;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
      <h3 style="margin:0;">✏️ Edit Ad</h3>
      <button type="button" onclick="closeModal('edit-ad-modal')" style="background:none;border:none;color:var(--admin-muted);font-size:1.3rem;cursor:pointer;">✕</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
      <?= csrfField() ?>
      <input type="hidden" name="action"            value="edit">
      <input type="hidden" name="ad_id"             id="edit-ad-id">
      <input type="hidden" name="existing_media"    id="edit-existing-media">
      <input type="hidden" name="existing_media_type" id="edit-existing-media-type">

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
        <div class="form-group" style="grid-column:1/-1;">
          <label>Ad Title <span style="color:var(--admin-danger)">*</span></label>
          <input type="text" name="title" id="edit-ad-title" class="form-control" required>
        </div>
        <div class="form-group" style="grid-column:1/-1;">
          <label>Destination URL <span style="color:var(--admin-muted);font-weight:400;">(optional)</span></label>
          <input type="url" name="url" id="edit-ad-url" class="form-control" placeholder="https://example.com/ad-page  (optional)">
        </div>
        <div class="form-group">
          <label>Reward (Rs)</label>
          <input type="number" name="reward" id="edit-ad-reward" class="form-control" min="1" step="0.01" required>
        </div>
        <div class="form-group">
          <label>Watch Timer (seconds)</label>
          <input type="number" name="timer" id="edit-ad-timer" class="form-control" min="5" max="300" required>
        </div>
        <div class="form-group">
          <label>Status</label>
          <select name="status" id="edit-ad-status" class="form-control">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
        <div class="form-group" style="grid-column:1/-1;">
          <label>Replace Ad Media <span style="color:var(--admin-muted);font-weight:400;">(leave empty to keep current)</span></label>
          <!-- Current media preview -->
          <div id="edit-current-media" class="media-preview-wrap" style="margin-bottom:8px;"></div>
          <div class="upload-drop-zone" id="edit-drop">
            <input type="file" name="ad_media" accept="image/*,video/mp4,video/webm"
                   onchange="previewAdMedia(this,'edit-new-preview')">
            <div class="upload-drop-label">
              <div style="font-size:1.4rem;margin-bottom:4px;">🔄</div>
              <div>Drop new image/video, or <strong>click to replace</strong></div>
              <div style="font-size:.72rem;margin-top:4px;">JPEG · PNG · GIF · WebP · MP4 · WebM · max 20 MB</div>
            </div>
          </div>
          <div class="media-preview-wrap" id="edit-new-preview"></div>
        </div>
      </div>

      <div class="modal-footer" style="margin-top:16px;">
        <button type="button" class="btn btn-outline" onclick="closeModal('edit-ad-modal')">Cancel</button>
        <button type="submit" class="btn btn-primary">💾 Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script src="/assets/js/admin.js"></script>
<script>
function openEditAdModal(ad) {
    document.getElementById('edit-ad-id').value             = ad.id;
    document.getElementById('edit-ad-title').value          = ad.title;
    document.getElementById('edit-ad-url').value            = ad.url;
    document.getElementById('edit-ad-reward').value         = ad.reward;
    document.getElementById('edit-ad-timer').value          = ad.timer;
    document.getElementById('edit-ad-status').value         = ad.status || 'active';
    document.getElementById('edit-existing-media').value    = ad.media_path || '';
    document.getElementById('edit-existing-media-type').value = ad.media_type || '';

    // Show current media
    const cur = document.getElementById('edit-current-media');
    cur.innerHTML = '';
    if (ad.media_path) {
        cur.classList.add('show');
        if (ad.media_type === 'video') {
            cur.innerHTML = '<video src="/uploads/' + ad.media_path + '" controls style="max-height:140px;width:100%;"></video>'
                          + '<div style="font-size:.72rem;color:var(--admin-muted);padding:6px 8px;">Current video — upload a new file to replace</div>';
        } else {
            cur.innerHTML = '<img src="/uploads/' + ad.media_path + '" style="max-height:140px;width:100%;object-fit:contain;">'
                          + '<div style="font-size:.72rem;color:var(--admin-muted);padding:6px 8px;">Current image — upload a new file to replace</div>';
        }
    } else {
        cur.classList.remove('show');
    }

    // Clear new preview
    const np = document.getElementById('edit-new-preview');
    np.classList.remove('show');
    np.innerHTML = '';

    openModal('edit-ad-modal');
}

function previewAdMedia(input, previewId) {
    const wrap = document.getElementById(previewId);
    if (!wrap || !input.files[0]) return;
    const file = input.files[0];
    const url  = URL.createObjectURL(file);
    wrap.classList.add('show');
    if (file.type.startsWith('video/')) {
        wrap.innerHTML = '<video src="' + url + '" controls style="max-height:180px;width:100%;"></video>'
                       + '<div style="font-size:.72rem;color:var(--admin-muted);padding:6px 8px;">📹 ' + file.name + ' (' + (file.size/1024/1024).toFixed(1) + ' MB)</div>';
    } else {
        wrap.innerHTML = '<img src="' + url + '" style="max-height:180px;width:100%;object-fit:contain;">'
                       + '<div style="font-size:.72rem;color:var(--admin-muted);padding:6px 8px;">🖼 ' + file.name + ' (' + (file.size/1024).toFixed(0) + ' KB)</div>';
    }
}

// Drag-over visual
document.querySelectorAll('.upload-drop-zone').forEach(function(zone) {
    zone.addEventListener('dragover', function(e) { e.preventDefault(); zone.classList.add('drag'); });
    zone.addEventListener('dragleave', function()   { zone.classList.remove('drag'); });
    zone.addEventListener('drop',     function()    { zone.classList.remove('drag'); });
});
</script>
</body>
</html>
