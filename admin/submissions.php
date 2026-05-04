<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = sanitizeInput($_POST['action'] ?? '');
    $subId  = sanitizeInput($_POST['submission_id'] ?? '');

    $sub = findById('submissions', $subId);
    if ($sub) {
        if ($action === 'approve') {
            $task = findById('tasks', $sub['task_id']);
            if ($task) {
                creditUser($sub['user_id'], $task['reward'], 'Task reward: ' . $task['title']);
                $users = readJson('users');
                foreach ($users as &$u) {
                    if ($u['id'] === $sub['user_id']) { $u['tasks_completed'] = ($u['tasks_completed'] ?? 0) + 1; break; }
                }
                unset($u);
                writeJson('users', $users);

                payReferralRewardIfValid($sub['user_id']);
            }
            updateById('submissions', $subId, ['status' => 'approved']);
            $success = 'Submission approved and reward credited.';
        } elseif ($action === 'reject') {
            updateById('submissions', $subId, ['status' => 'rejected']);
            $success = 'Submission rejected.';
        }
    }
}

$filter  = sanitizeInput($_GET['filter'] ?? 'pending');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$filterFn = $filter !== 'all' ? fn($s) => ($s['status']??'') === $filter : null;
$pg = readJsonPaginated('submissions', $page, $perPage, $filterFn, 'desc');

// Build lookup maps for current page only
$pageUserIds = array_unique(array_column($pg['items'], 'user_id'));
$pageTaskIds = array_unique(array_column($pg['items'], 'task_id'));
$usersById   = [];
$tasksById   = [];
foreach (readJson('users')  as $u) { if (in_array($u['id'], $pageUserIds, true)) $usersById[$u['id']] = $u; }
foreach (readJson('tasks')  as $t) { if (in_array($t['id'], $pageTaskIds, true)) $tasksById[$t['id']] = $t; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Submissions – Admin</title>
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
      <h1>Task Submissions</h1>
    </div>
    <div class="topbar-actions">
      <span style="font-size:.82rem;color:var(--admin-muted);"><?= number_format($pg['total']) ?> submissions</span>
    </div>
  </div>
  <div class="admin-content">

    <?php if ($error):   ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>

    <div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap;">
      <a href="?filter=pending"  class="btn <?= $filter==='pending' ?'btn-primary':'btn-outline' ?> btn-sm">Pending</a>
      <a href="?filter=approved" class="btn <?= $filter==='approved'?'btn-success':'btn-outline' ?> btn-sm">Approved</a>
      <a href="?filter=rejected" class="btn <?= $filter==='rejected'?'btn-danger' :'btn-outline' ?> btn-sm">Rejected</a>
      <a href="?filter=all"      class="btn <?= $filter==='all'     ?'btn-warning':'btn-outline' ?> btn-sm">All</a>
    </div>

    <div class="admin-table-wrap">
      <div class="admin-table-header">
        <h3>Submissions</h3>
        <span style="font-size:.78rem;color:var(--admin-muted);">
          <?php if ($pg['total']): ?>Showing <?= number_format($pg['from']) ?>–<?= number_format($pg['to']) ?> of <?= number_format($pg['total']) ?><?php endif; ?>
        </span>
      </div>
      <?php if (empty($pg['items'])): ?>
      <div style="text-align:center;padding:30px;color:var(--admin-muted);">No submissions found.</div>
      <?php else: foreach ($pg['items'] as $sub):
          $user = $usersById[$sub['user_id']] ?? null;
          $task = $tasksById[$sub['task_id']] ?? null;
          if (!$user || !$task) continue;
      ?>
      <div style="border-bottom:1px solid var(--admin-border);padding:16px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px;">
          <div>
            <div style="font-size:.92rem;font-weight:600;"><?= sanitize($task['title']) ?></div>
            <div style="font-size:.78rem;color:var(--admin-muted);">by <strong><?= sanitize($user['username']) ?></strong> · <?= sanitize(formatDate($sub['created_at'])) ?></div>
          </div>
          <div>
            <span class="badge <?= match($sub['status']??'pending') { 'approved'=>'badge-success', 'rejected'=>'badge-danger', default=>'badge-warning' } ?>"><?= ucfirst(sanitize($sub['status']??'pending')) ?></span>
            <div style="color:var(--admin-gold);font-size:.82rem;text-align:right;margin-top:4px;">Rs <?= number_format($task['reward']) ?></div>
          </div>
        </div>
        <?php if (!empty($sub['proof_url'])): ?>
        <div style="margin-bottom:8px;">
          <span style="font-size:.72rem;color:var(--admin-muted);text-transform:uppercase;letter-spacing:.5px;">Link Proof</span>
          <a href="<?= sanitize($sub['proof_url']) ?>" target="_blank" rel="noopener" style="display:block;margin-top:3px;font-size:.82rem;color:var(--admin-cyan);word-break:break-all;"><?= sanitize($sub['proof_url']) ?></a>
        </div>
        <?php endif; ?>
        <?php if (!empty($sub['proof_text'])): ?>
        <div style="background:rgba(255,255,255,.03);border:1px solid var(--admin-border);border-radius:6px;padding:10px;font-size:.82rem;color:var(--admin-text);margin-bottom:8px;">
          <?= sanitize($sub['proof_text']) ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($sub['proof_image'])): ?>
        <div style="margin-bottom:8px;">
          <a href="/uploads/<?= sanitize($sub['proof_image']) ?>" target="_blank">
            <img src="/uploads/<?= sanitize($sub['proof_image']) ?>" style="max-width:200px;max-height:150px;border-radius:6px;border:1px solid var(--admin-border);" alt="Proof">
          </a>
        </div>
        <?php endif; ?>
        <?php if (($sub['status']??'') === 'pending'): ?>
        <div style="display:flex;gap:8px;">
          <form method="POST" style="display:inline;"><?= csrfField() ?>
            <input type="hidden" name="action" value="approve">
            <input type="hidden" name="submission_id" value="<?= sanitize($sub['id']) ?>">
            <button type="submit" class="btn btn-success btn-sm">✓ Approve</button>
          </form>
          <form method="POST" style="display:inline;"><?= csrfField() ?>
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="submission_id" value="<?= sanitize($sub['id']) ?>">
            <button type="submit" class="btn btn-danger btn-sm">✗ Reject</button>
          </form>
        </div>
        <?php endif; ?>
      </div>
      <?php endforeach; endif; ?>
    </div>
    <?= paginationHtml($pg) ?>

  </div>
</div>
</div>
<script src="/assets/js/admin.js"></script>
</body>
</html>
