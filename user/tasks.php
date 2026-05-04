<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$user  = currentUser();
$tasks = array_values(array_filter(readJson('tasks'), fn($t) => ($t['status'] ?? '') === 'active'));

$submissions = readJson('submissions');
$submittedIds = [];
foreach ($submissions as $s) {
    if ($s['user_id'] === $user['id']) {
        $submittedIds[$s['task_id']] = $s['status'];
    }
}

/*
 * ── Server-side task sessions ────────────────────────────────
 * Record the timestamp when a user loads the tasks page.
 * submit_task.php will verify that at least min_time seconds
 * have elapsed before accepting a submission.
 */
if (!isset($_SESSION['task_sessions'])) $_SESSION['task_sessions'] = [];
foreach ($tasks as $task) {
    $tid = $task['id'];
    if (!isset($_SESSION['task_sessions'][$tid])
        || ($_SESSION['task_sessions'][$tid]['user_id'] ?? '') !== $user['id']) {
        $_SESSION['task_sessions'][$tid] = [
            'ts'      => time(),
            'user_id' => $user['id'],
        ];
    }
}

$csrf = generateCsrfToken();

$catIcons = [
    'social'   => '📱',
    'review'   => '⭐',
    'referral' => '👥',
    'general'  => '📋',
    'video'    => '🎬',
    'survey'   => '📊',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tasks – <?= SITE_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<meta name="csrf-token" content="<?= sanitize($csrf) ?>">
<style>
.task-time-bar {
  height:3px; border-radius:2px; background:rgba(255,255,255,.08);
  overflow:hidden; margin:8px 0 4px;
}
.task-time-fill {
  height:100%; border-radius:2px;
  background:linear-gradient(90deg,#f59e0b,#10b981);
  transition:width .5s linear; width:0%;
}
.task-time-label {
  font-size:.7rem; color:var(--text-muted); margin-bottom:10px;
  display:flex; align-items:center; gap:5px;
}
.task-time-label.ready { color:#10b981; }
</style>
</head>
<body data-page="tasks">
<div class="page-wrapper">

    <div class="page-header">
        <a href="/dashboard.php" class="back-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
        </a>
        <h1>📋 Microtasks</h1>
    </div>

    <div style="padding:12px 16px 0;">
        <div class="alert alert-info" style="font-size:.8rem;">
            Read each task carefully and complete it. Once the reading timer finishes, click <strong>Submit Task</strong> to receive your reward.
        </div>
    </div>

    <div style="padding:8px 16px 80px;" id="tasks-container">
        <?php if (empty($tasks)): ?>
        <div class="empty-state">
            <div class="empty-icon">📭</div>
            <p>No tasks available right now.<br>Check back soon!</p>
        </div>
        <?php else: foreach ($tasks as $task):
            $status  = $submittedIds[$task['id']] ?? null;
            $cat     = $task['category'] ?? 'general';
            $catIcon = $catIcons[$cat] ?? '📋';
            $isSocial = in_array($cat, ['social','review','video']);
            $minTime  = max(20, (int)($task['min_time'] ?? 30));
        ?>
        <div class="task-card" id="task-card-<?= sanitize($task['id']) ?>">
            <div class="task-header">
                <div style="display:flex;align-items:center;gap:8px;flex:1;min-width:0;">
                    <span style="font-size:1.2rem;"><?= $catIcon ?></span>
                    <div class="task-title"><?= sanitize($task['title']) ?></div>
                </div>
                <div class="task-reward"><?= formatCurrency($task['reward']) ?></div>
            </div>

            <?php if ($cat): ?>
            <div style="margin-bottom:8px;">
                <span class="badge badge-info" style="font-size:.7rem;"><?= sanitize(ucfirst($cat)) ?></span>
                <span class="badge" style="font-size:.7rem;background:rgba(245,158,11,.15);color:#fbbf24;border:1px solid rgba(245,158,11,.3);">⏱ <?= $minTime ?>s read time</span>
            </div>
            <?php endif; ?>

            <div class="task-instructions"><?= nl2br(sanitize($task['instructions'])) ?></div>

            <?php if ($status === 'approved'): ?>
                <div class="badge badge-success" style="display:inline-flex;align-items:center;gap:5px;padding:8px 14px;margin-top:8px;">
                    ✓ Approved &amp; Rewarded
                </div>
            <?php elseif ($status === 'pending'): ?>
                <div class="task-status-badge" style="display:inline-flex;align-items:center;gap:5px;padding:8px 14px;margin-top:8px;background:rgba(250,173,20,.15);border:1px solid rgba(250,173,20,.3);border-radius:8px;font-size:.8rem;color:#faad14;">
                    ⏳ Pending Review
                </div>
            <?php elseif ($status === 'rejected'): ?>
                <div class="badge badge-danger" style="display:inline-flex;align-items:center;gap:5px;padding:8px 14px;margin-top:8px;">
                    ✗ Rejected – Resubmit below
                </div>
                <?php $status = null; ?>
            <?php endif; ?>

            <?php if (!$status): ?>
            <!-- Reading-time progress bar -->
            <div class="task-time-bar">
                <div class="task-time-fill" id="tbar-<?= sanitize($task['id']) ?>"></div>
            </div>
            <div class="task-time-label" id="tlabel-<?= sanitize($task['id']) ?>">
                ⏳ Reading timer — <?= $minTime ?>s required before submitting
            </div>

            <form class="task-form" style="margin-top:4px;"
                  data-task-id="<?= sanitize($task['id']) ?>"
                  data-min-time="<?= $minTime ?>">
                <?= csrfField() ?>
                <input type="hidden" name="task_id" value="<?= sanitize($task['id']) ?>">
                <button type="submit" class="btn btn-primary btn-sm task-submit-btn"
                        id="tsub-<?= sanitize($task['id']) ?>"
                        style="width:100%;" disabled>
                    ⏳ Wait <?= $minTime ?>s…
                </button>
            </form>
            <?php endif; ?>
        </div>
        <?php endforeach; endif; ?>
    </div>

</div>

<?php include __DIR__ . '/partials/bottom_nav.php'; ?>
<script src="/assets/js/main.js"></script>
<script>
/* ── Task reading-time countdown (client-side UI only) ─────────
   The server-side check in submit_task.php is the real gate.
   This JS just shows progress and unlocks the button for UX.    */
(function initTaskTimers() {
    var pageLoad = Date.now();

    document.querySelectorAll('.task-form').forEach(function(form) {
        var taskId  = form.dataset.taskId;
        var minMs   = (parseInt(form.dataset.minTime, 10) || 30) * 1000;
        var fill    = document.getElementById('tbar-'   + taskId);
        var label   = document.getElementById('tlabel-' + taskId);
        var submitBtn = document.getElementById('tsub-' + taskId);

        function tick() {
            var elapsed = Date.now() - pageLoad;
            var pct     = Math.min(100, (elapsed / minMs) * 100);
            if (fill)  fill.style.width = pct + '%';

            if (elapsed >= minMs) {
                if (submitBtn && submitBtn.disabled) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = '✅ Submit Task';
                }
                if (label) {
                    label.textContent = '✓ Ready to submit';
                    label.className   = 'task-time-label ready';
                }
            } else {
                var remaining = Math.ceil((minMs - elapsed) / 1000);
                if (submitBtn) submitBtn.textContent = '⏳ Wait ' + remaining + 's…';
                setTimeout(tick, 500);
            }
        }
        tick();
    });
})();
</script>
</body>
</html>
