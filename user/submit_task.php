<?php
require_once __DIR__ . '/../includes/config.php';
if (!isAjax()) { http_response_code(403); exit; }
requireLogin();
checkCsrf();

$taskId = sanitizeInput($_POST['task_id'] ?? '');
$user   = currentUser();

if (!$taskId) {
    jsonResponse(['ok' => false, 'msg' => 'Invalid task.']);
}

/* ── 2. Check task exists and is active ───────────────────────── */
$tasks = readJson('tasks');
$task  = null;
foreach ($tasks as $t) {
    if ($t['id'] === $taskId && ($t['status'] ?? '') === 'active') { $task = $t; break; }
}
if (!$task) {
    jsonResponse(['ok' => false, 'msg' => 'Task not found or inactive.']);
}

/* ── 3. Verify server-side task session (minimum time) ─────────
   tasks.php writes the session key at page-load time.
   This prevents users from submitting without reading the task.    */
$taskSession = $_SESSION['task_sessions'][$taskId] ?? null;

if (!$taskSession || ($taskSession['user_id'] ?? '') !== $user['id']) {
    jsonResponse(['ok' => false, 'msg' => 'Session expired. Please reload the tasks page and try again.']);
}

$minTime = max(20, (int)($task['min_time'] ?? 30));   // default 30 s, minimum 20 s
$elapsed = time() - (int)($taskSession['ts'] ?? 0);

if ($elapsed < $minTime) {
    $remaining = $minTime - $elapsed;
    jsonResponse(['ok' => false, 'msg' => "Please spend at least {$minTime} seconds on this task before submitting. ({$remaining}s remaining)"]);
}

/* ── 4. Check for duplicate pending/approved submission ─────────*/
$submissions = readJson('submissions');
foreach ($submissions as $s) {
    if ($s['user_id'] === $user['id']
        && $s['task_id'] === $taskId
        && in_array($s['status'], ['pending', 'approved'])) {
        jsonResponse(['ok' => false, 'msg' => 'You already submitted this task.']);
    }
}

/* ── 5. Save submission and auto-approve ──────────────────────── */
addRecord('submissions', [
    'user_id'    => $user['id'],
    'task_id'    => $taskId,
    'proof_text' => '',
    'proof_url'  => '',
    'proof_image'=> '',
    'status'     => 'approved',
    'time_spent' => $elapsed,
]);

creditUser($user['id'], $task['reward'], 'Task reward: ' . $task['title']);
logActivity($user['id'], 'task_submit', 'Completed task: ' . $task['title']);
jsonResponse(['ok' => true, 'msg' => 'Task completed! ' . formatCurrency($task['reward']) . ' has been added to your balance.']);
